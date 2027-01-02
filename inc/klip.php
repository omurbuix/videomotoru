<?php
// 4K sırası: klipler panele gelir, kanal sahibinin bilgisayarındaki program sırayla 4K yapar, sonuç panele döner.
// Hangi motorun çalıştığını panel bilmez; motor programın içinde ayrı bir parçadır, yalnızca adını bildirir.
declare(strict_types=1);

const KLIP_EN = 2 * 1024 * 1024 * 1024;  // Tek klibin en büyük boyutu
const KLIP_CANLI = 180;                  // Bu kadar saniye ses vermeyen bilgisayar kapalı sayılır
const KLIP_HAZIRLIK = 15;                // Her klibe indirme ve birleştirme için eklenen saniye
const KLIP_KAYNAK_GUN = 7;               // 4K olmuş klibin ilk hali bu kadar gün durur
const KLIP_SONUC_GUN = 30;               // İndirilmiş 4K klip bu kadar gün durur
const KLIP_TARZ = ['gercekci' => 'Gerçekçi görüntü', 'cizgi' => 'Çizgi film, animasyon'];

/* ---------- Sahiplik ---------- */

/** Klip ekleyip indirebilen: kanalın sahibi ya da yükleme görevlisi. */
function klibim(int $id): array
{
    $k = satir('SELECT * FROM klipler WHERE id=?', [$id]) ?? throw new Hata('Klip bulunamadı.');
    klip_filmim($k['video_id']);
    return $k;
}
function klip_filmim(int $film): array
{
    $v = satir('SELECT v.*, k.ad kanal_ad, k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.id=?', [$film]);
    if (!$v || ($v['kullanici_id'] !== ben()['id'] && !ekip_yetkili($v['kanal_id'], 'yukle'))) throw new Hata('Video bulunamadı.');
    return $v;
}
function klip_dosya(string $ad): string
{
    $d = depo('klip');
    if (!is_dir($d) && !@mkdir($d, 0750, true) && !is_dir($d)) throw new Hata('Depo klasörüne yazılamıyor.');
    return $d . ($ad === '' ? '' : '/' . $ad);
}
function klip_sil_dosya(string ...$l): void { foreach ($l as $x) if ($x !== '' && is_file($f = klip_dosya($x))) @unlink($f); }
function klip_dosyalari(array $k): array { return array_filter([$k['kaynak'], $k['sonuc'], $k['karsi'], $k['id'] . '.part', $k['id'] . '.sonuc']); }

/* ---------- Dosya alma ---------- */

/** Yüklemeyi açar ya da aynı dosyanın kaldığı yeri döner. Numara verilmezse sıradaki numara kullanılır. */
function klip_ac(array $v, string $ad, int $boyut, ?int $no = null, string $tarz = 'gercekci', array $olcu = []): array
{
    $ad = mb_substr(basename(str_replace('\\', '/', $ad)), -200);
    if (!isset(UZANTILAR[strtolower(pathinfo($ad, PATHINFO_EXTENSION))])) throw new Hata('Bu dosya türü desteklenmiyor. MP4, MOV, MKV, WEBM ya da AVI seç.');
    if ($boyut < 1) throw new Hata('Klip boş görünüyor.');
    if ($boyut > KLIP_EN) throw new Hata('Bir klip en fazla 2 GB olabilir.');
    if (!isset(KLIP_TARZ[$tarz])) $tarz = 'gercekci';
    $bos = @disk_free_space(depo());
    if ($bos !== false && $bos < $boyut * 8 + .3 * GB) throw new Hata('Sunucuda 4K klip için yeterli yer yok.');
    $no ??= (int)deger('SELECT COALESCE(MAX(no),0)+1 FROM klipler WHERE video_id=?', [$v['id']]);
    if ($no < 1 || $no > 300) throw new Hata('Klip numarası 1 ile 300 arasında olmalı.');
    $k = satir('SELECT * FROM klipler WHERE video_id=? AND no=?', [$v['id'], $no]);
    if ($k && $k['durum'] === 'yukleniyor' && $k['boyut'] === $boyut && $k['ad'] === $ad && is_file($f = klip_dosya($k['id'] . '.part'))) { clearstatcache(); return ['id' => $k['id'], 'no' => $no, 'konum' => filesize($f), 'parca' => parca_boyutu()]; }
    // Aynı numaraya yeni klip gelirse eskisinin yerine geçer; süren işlem kendi kendine durur.
    if ($k) { klip_sil_dosya(...klip_dosyalari($k)); sorgu('DELETE FROM klipler WHERE id=?', [$k['id']]); }
    $sure = (float)($olcu['sure'] ?? 0); $fps = 24.0;
    sorgu("INSERT INTO klipler (video_id,no,ad,tarz,durum,boyut,en,boy,kare,ekleyen,olusma) VALUES (?,?,?,?,'yukleniyor',?,?,?,?,?,?)", [$v['id'], $no, $ad, $tarz, $boyut, ($olcu['en'] ?? 0) ?: null, ($olcu['boy'] ?? 0) ?: null, $sure > 0 ? (int)round($sure * $fps) : null, ben()['id'], date('Y-m-d H:i:s')]);
    $id = (int)db()->lastInsertId();
    if (@file_put_contents(klip_dosya($id . '.part'), '') === false) throw new Hata('Depo klasörüne yazılamıyor.');
    return ['id' => $id, 'no' => $no, 'konum' => 0, 'parca' => parca_boyutu()];
}
/** Gelen parçayı ekler, biten klibi sıraya koyar. */
function klip_parca(array $k): never
{
    if ($k['durum'] !== 'yukleniyor') json(['tamam' => true, 'konum' => $k['boyut'], 'bitti' => true]);
    $f = klip_dosya($k['id'] . '.part');
    $konum = parca_ekle($f, $k['boyut'], (int)($_GET['konum'] ?? -1));
    if ($konum < $k['boyut']) json(['tamam' => true, 'konum' => $konum]);
    if (!video_mu($f)) { klip_sil_dosya($k['id'] . '.part'); sorgu('DELETE FROM klipler WHERE id=?', [$k['id']]); throw new Hata('Bu dosya açılabilir bir video değil.'); }
    $ad = bin2hex(random_bytes(20)) . '.dat';
    if (!rename($f, klip_dosya($ad))) throw new Hata('Klip depoya taşınamadı.');
    sorgu("UPDATE klipler SET kaynak=?, durum='bekliyor', sira=? WHERE id=?", [$ad, (int)(microtime(true) * 1000), $k['id']]);
    json(['tamam' => true, 'konum' => $konum, 'bitti' => true]);
}
/** Uzantıya güvenilmez, dosyanın başına bakılır. */
function video_mu(string $f): bool
{
    $b = (string)@file_get_contents($f, false, null, 0, 16);
    return in_array(substr($b, 4, 4), ['ftyp', 'moov', 'mdat', 'free', 'wide', 'skip'], true) || str_starts_with($b, "\x1A\x45\xDF\xA3") || (str_starts_with($b, 'RIFF') && substr($b, 8, 3) === 'AVI');
}

/* ---------- Sıra ve süre ---------- */

/** Klibin iş büyüklüğü: milyon piksel x kare. Bilinmiyorsa biten kliplerin ortalaması. */
function klip_is(array $k, ?float $ort): ?float { return $k['en'] && $k['boy'] && $k['kare'] ? $k['en'] * $k['boy'] * $k['kare'] / 1e6 : $ort; }
/**
 * Bir hesabın sırası. Klip numarası => önündeki klip sayısı ve tahmini bitiş saniyesi (hız henüz ölçülmediyse null).
 * @return array{klip: array<int,array{onde:int,bitis:?int}>, pc: list<array>, acik: bool}
 */
function klip_sirasi(int $sahip): array
{
    static $b = [];
    if (isset($b[$sahip])) return $b[$sahip];
    $pc = sorgu('SELECT * FROM isciler WHERE kullanici_id=? ORDER BY son DESC', [$sahip])->fetchAll();
    foreach ($pc as &$p) $p['acik'] = $p['son'] && strtotime($p['son']) > time() - KLIP_CANLI;
    unset($p);
    // Sayılar gizli kanalı da içerir ama adı hiçbir yere yazılmaz; yoksa sıra yanlış görünür.
    $l = surpriz_ham(fn() => sorgu("SELECT q.* FROM klipler q JOIN videolar v ON v.id=q.video_id JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? AND q.durum IN ('isleniyor','bekliyor') ORDER BY q.durum='isleniyor' DESC, q.sira, q.id", [$sahip])->fetchAll());
    $ort = surpriz_ham(fn() => deger("SELECT AVG(en*boy*kare/1000000) FROM (SELECT q.en, q.boy, q.kare FROM klipler q JOIN videolar v ON v.id=q.video_id JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? AND q.durum='bitti' AND q.kare>0 ORDER BY q.id DESC LIMIT 20) x", [$sahip]));
    $calisan = array_values(array_filter($pc, fn($p) => $p['acik'] && !$p['duraklat'] && $p['hazir'])) ?: array_slice($pc, 0, 1);
    $hat = array_map(fn($p) => ['id' => $p['id'], 'an' => 0.0, 'hiz' => json_decode($p['hiz'], true) ?: []], $calisan);
    $o = [];
    foreach ($l as $i => $k) {
        $is = klip_is($k, $ort === null ? null : (float)$ort);
        $h = 0;
        foreach ($hat as $j => $x) if ($k['durum'] === 'isleniyor' ? $x['id'] === $k['isci_id'] : $x['an'] < $hat[$h]['an']) $h = $j;
        $hiz = $hat ? ($hat[$h]['hiz'][$k['tarz']] ?? null) : null;
        $sn = $k['durum'] === 'isleniyor' && $k['kalan'] !== null ? (float)$k['kalan'] : ($is && $hiz ? $is / $hiz + KLIP_HAZIRLIK : null);
        if ($hat) $hat[$h]['an'] = $sn === null ? INF : $hat[$h]['an'] + $sn;
        $o[$k['id']] = ['onde' => $i, 'bitis' => $hat && $hat[$h]['an'] !== INF ? (int)round($hat[$h]['an']) : null];
    }
    return $b[$sahip] = ['klip' => $o, 'pc' => $pc, 'ses' => (bool)array_filter($pc, fn($p) => $p['acik']), 'acik' => (bool)array_filter($pc, fn($p) => $p['acik'] && !$p['duraklat'] && $p['hazir'])];
}
function klip_sure(int $s): string { return $s < 50 ? 'bir dakikadan az' : ($s < 5400 ? 'yaklaşık ' . max(1, (int)round($s / 60)) . ' dakika' : 'yaklaşık ' . number_format($s / 3600, 1, ',', '.') . ' saat'); }
/** Panelde ve Claude'da aynı cümle görünür. */
function klip_yazisi(array $k, int $sahip): string
{
    $s = klip_sirasi($sahip);
    $x = $s['klip'][$k['id']] ?? ['onde' => 0, 'bitis' => null];
    return match ($k['durum']) {
        'yukleniyor' => 'Panele yükleniyor',
        'hata' => $k['hata'] ?: '4K yapılamadı',
        'bitti' => '4K hazır' . ($k['islem_sn'] ? ', ' . sure($k['islem_sn']) . ' sürdü' : ''),
        'isleniyor' => ($k['asama'] === 'gonder' ? '4K bitti, panele dönüyor' : '4K\'ya alındı') . ', %' . (int)$k['yuzde'] . ($k['kalan'] !== null ? ', kalan ' . klip_sure((int)$k['kalan']) : ', süre hesaplanıyor') . (!$s['ses'] ? '. Bilgisayar şu an kapalı' : ''),
        default => ($x['onde'] ? "Önünde {$x['onde']} klip var" : 'Sırada ilk') . (!$s['pc'] ? '. 4K bilgisayarı henüz eklenmemiş' : (!$s['ses'] ? '. 4K bilgisayarı kapalı, açılınca başlar' : (!$s['acik'] ? '. 4K bilgisayarı hazır değil ya da duraklatılmış' : ($x['bitis'] !== null ? ', ' . klip_sure($x['bitis']) . ' sonra hazır' : ', süre ilk klipten sonra belli olur')))),
    };
}

/* ---------- Paneldeki işlemler ---------- */

function i_klip_ac(): never
{
    $v = klip_filmim((int)($_POST['film'] ?? 0));
    json(['tamam' => true] + klip_ac($v, metin('dosya_adi', 255, true, 'Dosya adı'), (int)($_POST['boyut'] ?? 0), null, metin('tarz', 12), ['en' => min(16000, max(0, (int)($_POST['en'] ?? 0))), 'boy' => min(16000, max(0, (int)($_POST['boy'] ?? 0))), 'sure' => min(36000, max(0, (float)($_POST['sure'] ?? 0)))]));
}
function i_klip_parca(): never { $k = klibim((int)($_GET['id'] ?? 0)); session_write_close(); klip_parca($k); }
function i_klip_is(): never
{
    $k = klibim((int)($_POST['id'] ?? 0));
    $yap = $_POST['yap'] ?? '';
    if ($yap === 'sil') { klip_sil_dosya(...klip_dosyalari($k)); sorgu('DELETE FROM klipler WHERE id=?', [$k['id']]); }
    elseif ($yap === 'one') {
        if ($k['durum'] !== 'bekliyor') throw new Hata('Yalnızca bekleyen klip öne alınır.');
        $sahip = (int)deger('SELECT k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.id=?', [$k['video_id']]);
        $ilk = surpriz_ham(fn() => deger("SELECT MIN(q.sira) FROM klipler q JOIN videolar v ON v.id=q.video_id JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? AND q.durum='bekliyor'", [$sahip]));
        sorgu('UPDATE klipler SET sira=? WHERE id=?', [(int)$ilk - 1, $k['id']]);
    } elseif ($yap === 'yeniden') {
        if (!in_array($k['durum'], ['hata', 'bitti'], true)) throw new Hata('Bu klip zaten sırada.');
        if (!$k['kaynak'] || !is_file(klip_dosya($k['kaynak']))) throw new Hata('Klibin ilk hali silinmiş. Yeniden yükle.');
        klip_sil_dosya($k['sonuc'], $k['id'] . '.sonuc');
        sorgu("UPDATE klipler SET durum='bekliyor', sonuc='', sonuc_boyut=0, yuzde=0, kalan=NULL, hata='', deneme=0, bitti=NULL, indirildi=NULL, islem='', sira=? WHERE id=?", [(int)(microtime(true) * 1000), $k['id']]);
    } else throw new Hata('Bilinmeyen işlem.');
    json(['tamam' => true]);
}
/** Karşılaştırma için klibin başka bir programdan çıkmış hali (ör. Topaz). */
function i_klip_karsi(): never
{
    $k = klibim((int)($_GET['id'] ?? 0));
    session_write_close();
    $t = (int)($_GET['boyut'] ?? 0);
    if ($t < 1 || $t > KLIP_EN) throw new Hata('Dosya en fazla 2 GB olabilir.');
    $f = klip_dosya($k['id'] . '.karsi');
    if ((int)($_GET['konum'] ?? 0) === 0) file_put_contents($f, '');
    $konum = parca_ekle($f, $t, (int)($_GET['konum'] ?? -1));
    if ($konum < $t) json(['tamam' => true, 'konum' => $konum]);
    if (!video_mu($f)) { unlink($f); throw new Hata('Bu dosya açılabilir bir video değil.'); }
    $ad = bin2hex(random_bytes(20)) . '.dat';
    rename($f, klip_dosya($ad));
    klip_sil_dosya($k['karsi']);
    sorgu('UPDATE klipler SET karsi=? WHERE id=?', [$ad, $k['id']]);
    json(['tamam' => true, 'konum' => $konum, 'bitti' => true]);
}
function klip_medya(): never
{
    $k = klibim((int)($_GET['id'] ?? 0));
    session_write_close();
    $h = in_array($_GET['h'] ?? '', ['kaynak', 'sonuc', 'karsi'], true) ? $_GET['h'] : 'sonuc';
    if (!$k[$h] || !is_file($f = klip_dosya($k[$h]))) { http_response_code(404); exit('Dosya bulunamadı.'); }
    dosya_yolla($f, $h === 'sonuc' ? 'video/mp4' : (UZANTILAR[strtolower(pathinfo($k['ad'], PATHINFO_EXTENSION))] ?? 'video/mp4'), isset($_GET['indir']) ? "klip{$k['no']}" . ($h === 'sonuc' ? '.mp4' : '.' . pathinfo($k['ad'], PATHINFO_EXTENSION)) : '', isset($_GET['indir']) && $h === 'sonuc' ? fn() => sorgu('UPDATE klipler SET indirildi=COALESCE(indirildi,?) WHERE id=?', [date('Y-m-d H:i:s'), $k['id']]) : null);
}

/* ---------- Bilgisayar ekleme ---------- */

function i_isci_kod(): never
{
    sorgu('DELETE FROM isci_kod WHERE kullanici_id=? OR bitis<?', [ben()['id'], date('Y-m-d H:i:s')]);
    $h = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $kod = '';
    for ($i = 0; $i < 8; $i++) $kod .= $h[random_int(0, 31)];
    sorgu('INSERT INTO isci_kod (ozet,kullanici_id,bitis) VALUES (?,?,?)', [hash('sha256', $kod), ben()['id'], date('Y-m-d H:i:s', time() + 900)]);
    json(['tamam' => true, 'kod' => substr($kod, 0, 4) . ' ' . substr($kod, 4)]);
}
function i_isci_is(): never
{
    $p = satir('SELECT * FROM isciler WHERE id=? AND kullanici_id=?', [(int)($_POST['id'] ?? 0), ben()['id']]) ?? throw new Hata('Bilgisayar bulunamadı.');
    if (($_POST['yap'] ?? '') === 'durdur') { sorgu('UPDATE isciler SET duraklat=1-duraklat WHERE id=?', [$p['id']]); git('index.php?s=klipler', $p['duraklat'] ? 'Sıra yeniden çalışıyor.' : 'Süren klip bitince yeni klip alınmayacak.'); }
    sorgu("UPDATE klipler SET durum='bekliyor', isci_id=NULL, islem='', yuzde=0, kalan=NULL WHERE isci_id=? AND durum='isleniyor'", [$p['id']]);
    sorgu('DELETE FROM isciler WHERE id=?', [$p['id']]);
    git('index.php?s=klipler', $p['ad'] . ' kaldırıldı.');
}

/* ---------- Bilgisayardaki programın konuştuğu uçlar (isci.php) ---------- */

function isci_tani(): array
{
    $a = (string)($_SERVER['HTTP_X_ISCI'] ?? '');
    $p = preg_match('/^fi_[0-9a-f]{48}$/', $a) ? satir('SELECT p.* FROM isciler p JOIN kullanicilar u ON u.id=p.kullanici_id AND u.aktif=1 WHERE p.ozet=?', [hash('sha256', $a)]) : null;
    return $p ?? throw new Hata('Bu bilgisayar panelden kaldırılmış. Yeni kodla bağla.', 401);
}
/** Paneldeki kısa kodla bir kez eşleşir, kalıcı anahtarı alır. */
function isci_esles(): array
{
    $ip = hash('sha256', 'isci|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    if ((int)deger('SELECT COUNT(*) FROM isci_deneme WHERE ip=? AND zaman>?', [$ip, date('Y-m-d H:i:s', time() - 900)]) >= 10) throw new Hata('Çok fazla deneme yapıldı. 15 dakika sonra tekrar dene.', 429);
    $k = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', metin('kod', 20)));
    $r = satir('SELECT * FROM isci_kod WHERE ozet=? AND bitis>?', [hash('sha256', $k), date('Y-m-d H:i:s')]);
    if (!$r) { sorgu('INSERT INTO isci_deneme (ip,zaman) VALUES (?,?)', [$ip, date('Y-m-d H:i:s')]); throw new Hata('Kod yanlış ya da süresi dolmuş. Panelden yeni kod al.'); }
    if (!sorgu('DELETE FROM isci_kod WHERE ozet=?', [$r['ozet']])->rowCount()) throw new Hata('Bu kod az önce kullanıldı.');
    $a = 'fi_' . bin2hex(random_bytes(24));
    $ad = metin('ad', 60) ?: 'Bilgisayar';
    sorgu('INSERT INTO isciler (kullanici_id,ad,ozet,olusma,son) VALUES (?,?,?,?,?)', [$r['kullanici_id'], $ad, hash('sha256', $a), date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
    bildir((int)$r['kullanici_id'], 'isci-' . db()->lastInsertId(), '4K bilgisayarı eklendi', $ad . ' artık kliplerini 4K yapabilir. Bunu sen yapmadıysan 4K sırası sayfasından hemen kaldır.', 'index.php?s=klipler');
    return ['anahtar' => $a, 'hesap' => (string)deger('SELECT ad FROM kullanicilar WHERE id=?', [$r['kullanici_id']])];
}
function isci_nabiz(array $p): array
{
    sorgu('UPDATE isciler SET son=?, surum=?, gpu=?, motor=?, hazir=?, mesaj=? WHERE id=?', [date('Y-m-d H:i:s'), metin('surum', 20), metin('gpu', 120), metin('motor', 60), ($_POST['hazir'] ?? '') === '1' ? 1 : 0, mb_substr(metin('mesaj', 400), 0, 200), $p['id']]);
    return ['duraklat' => (bool)$p['duraklat'], 'bekleyen' => (int)deger("SELECT COUNT(*) FROM klipler q JOIN videolar v ON v.id=q.video_id JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? AND q.durum='bekliyor'", [$p['kullanici_id']]), 'yeni_surum' => isci_surumu()];
}
function isci_surumu(): string { return is_file($f = KOK . '/indir/4k-surum.txt') ? trim((string)file_get_contents($f)) : ''; }
/** Uzun süre ses vermeyen bilgisayarın klibi sıraya geri döner. */
function klip_kurtar(): void
{
    sorgu("UPDATE klipler q LEFT JOIN isciler p ON p.id=q.isci_id SET q.durum='bekliyor', q.isci_id=NULL, q.islem='', q.yuzde=0, q.kalan=NULL WHERE q.durum='isleniyor' AND (p.id IS NULL OR p.son < ?)", [date('Y-m-d H:i:s', time() - 7200)]);
}
function isci_al(array $p): array
{
    sorgu('UPDATE isciler SET son=? WHERE id=?', [date('Y-m-d H:i:s'), $p['id']]);
    if (!deger("SELECT GET_LOCK('klip_al', 10)")) return ['klip' => null];
    try {
        klip_kurtar();
        $sart = 'FROM klipler q JOIN videolar v ON v.id=q.video_id JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=?';
        // Program yarıda kapandıysa kendi klibine baştan başlar.
        $k = satir("SELECT q.*, v.baslik, k.gizli $sart AND q.durum='isleniyor' AND q.isci_id=? LIMIT 1", [$p['kullanici_id'], $p['id']]);
        if (!$k && $p['duraklat']) return ['klip' => null];
        $k ??= satir("SELECT q.*, v.baslik, k.gizli $sart AND q.durum='bekliyor' ORDER BY q.sira, q.id LIMIT 1", [$p['kullanici_id']]);
        if (!$k) return ['klip' => null];
        if (!is_file(klip_dosya($k['kaynak']))) { sorgu("UPDATE klipler SET durum='hata', hata='Klibin dosyası bulunamadı. Yeniden yükle.' WHERE id=?", [$k['id']]); return ['klip' => null, 'tekrar' => true]; }
        if ($k['deneme'] >= 3) { sorgu("UPDATE klipler SET durum='hata', hata='Üç kez denendi, olmadı.' WHERE id=?", [$k['id']]); return ['klip' => null, 'tekrar' => true]; }
        $is = bin2hex(random_bytes(8));
        klip_sil_dosya($k['id'] . '.sonuc');
        sorgu("UPDATE klipler SET durum='isleniyor', isci_id=?, islem=?, yuzde=0, kalan=NULL, asama='indir', hata='', basla=?, deneme=deneme+1 WHERE id=?", [$p['id'], $is, date('Y-m-d H:i:s'), $k['id']]);
        return ['klip' => ['id' => $k['id'], 'is' => $is, 'no' => $k['no'], 'tarz' => $k['tarz'], 'boyut' => $k['boyut'], 'uzanti' => strtolower(pathinfo($k['ad'], PATHINFO_EXTENSION)), 'film' => $k['gizli'] ? 'Gizli kanal' : $k['baslik'], 'parca' => parca_boyutu()]];
    } finally { deger("SELECT RELEASE_LOCK('klip_al')"); }
}
/** İş hâlâ bu bilgisayarda mı? İptal edildiyse ya da başkasına geçtiyse null. */
function isci_klip(array $p): ?array
{
    return satir("SELECT * FROM klipler WHERE id=? AND isci_id=? AND islem=? AND durum='isleniyor'", [(int)($_REQUEST['id'] ?? 0), $p['id'], is_string($_REQUEST['is'] ?? null) ? $_REQUEST['is'] : '']);
}
function isci_ilerleme(array $p): array
{
    sorgu('UPDATE isciler SET son=? WHERE id=?', [date('Y-m-d H:i:s'), $p['id']]);
    if (!$k = isci_klip($p)) return ['devam' => false];
    $n = fn(string $a, int $en) => isset($_POST[$a]) && is_numeric($_POST[$a]) ? max(0, min($en, (int)$_POST[$a])) : null;
    sorgu('UPDATE klipler SET yuzde=?, kalan=?, asama=?, en=COALESCE(?,en), boy=COALESCE(?,boy), kare=COALESCE(?,kare) WHERE id=?', [max(0, min(100, (float)($_POST['yuzde'] ?? 0))), $n('kalan', 864000), in_array($_POST['asama'] ?? '', ['indir', 'isle', 'gonder'], true) ? $_POST['asama'] : 'isle', $n('en', 16000), $n('boy', 16000), $n('kare', 5000000), $k['id']]);
    return ['devam' => true];
}
function isci_hata(array $p): array
{
    if (!$k = isci_klip($p)) return [];
    $kalici = ($_POST['kalici'] ?? '') === '1' || $k['deneme'] >= 3;
    sorgu("UPDATE klipler SET durum=?, hata=?, isci_id=NULL, islem='', yuzde=0, kalan=NULL, sira=IF(?, sira, ?) WHERE id=?", [$kalici ? 'hata' : 'bekliyor', mb_substr(metin('mesaj', 1000), 0, 250), $kalici ? 1 : 0, (int)(microtime(true) * 1000), $k['id']]);
    if ($kalici) { $v = satir('SELECT v.*, k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.id=?', [$k['video_id']]); bildir((int)$v['kullanici_id'], 'kliphata-' . $k['id'] . '-' . time(), 'Klip ' . $k['no'] . ' 4K yapılamadı', '“' . $v['baslik'] . '”: ' . mb_substr(metin('mesaj', 1000), 0, 200), 'index.php?s=video&id=' . $v['id'] . '#klipler'); }
    return [];
}
/** 4K klibi parça parça alır. Son parçada özet tutmazsa baştan istenir. */
function isci_sonuc(array $p): array
{
    sorgu('UPDATE isciler SET son=? WHERE id=?', [date('Y-m-d H:i:s'), $p['id']]);
    if (!$k = isci_klip($p)) return ['devam' => false];
    $t = (int)($_POST['toplam'] ?? 0);
    if ($t < 1 || $t > 20 * GB) throw new Hata('Dosya boyutu geçersiz.');
    $f = klip_dosya($k['id'] . '.sonuc');
    if (!is_file($f)) file_put_contents($f, '');
    $konum = parca_ekle($f, $t, (int)($_POST['konum'] ?? -1));
    sorgu("UPDATE klipler SET asama='gonder' WHERE id=?", [$k['id']]);
    if ($konum < $t) return ['devam' => true, 'konum' => $konum];
    if (!hash_equals(hash_file('sha256', $f), (string)($_POST['ozet'] ?? '')) || !video_mu($f)) { unlink($f); throw new Hata('Dosya yolda bozuldu, baştan gönder.', 410); }
    $ad = bin2hex(random_bytes(20)) . '.dat';
    if (!rename($f, klip_dosya($ad))) throw new Hata('Depoya yazılamıyor.');
    $sn = max(1, (int)($_POST['islem_sn'] ?? 0));
    sorgu("UPDATE klipler SET durum='bitti', sonuc=?, sonuc_boyut=?, yuzde=100, kalan=0, bitti=?, islem_sn=?, motor=?, islem='' WHERE id=?", [$ad, $t, date('Y-m-d H:i:s'), $sn, metin('motor', 60), $k['id']]);
    // Hız son kliplere ağırlık vererek öğrenilir; her tarzın hızı ayrıdır.
    if ($is = klip_is($k, null)) { $h = json_decode($p['hiz'], true) ?: []; $y = $is / $sn; $h[$k['tarz']] = round(isset($h[$k['tarz']]) ? $h[$k['tarz']] * .6 + $y * .4 : $y, 4); sorgu('UPDATE isciler SET hiz=? WHERE id=?', [json_encode($h), $p['id']]); }
    $v = satir('SELECT v.*, k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.id=?', [$k['video_id']]);
    if (!deger("SELECT COUNT(*) FROM klipler WHERE video_id=? AND durum IN ('bekliyor','isleniyor','yukleniyor')", [$k['video_id']])) { $n = (int)deger("SELECT COUNT(*) FROM klipler WHERE video_id=? AND durum='bitti'", [$k['video_id']]); bildir((int)$v['kullanici_id'], 'klipbitti-' . $k['video_id'] . '-' . $k['id'], $n . ' klip 4K oldu', '“' . $v['baslik'] . '” filminin klipleri hazır. Claude artık Film Deposu klasörüne indirebilir.', 'index.php?s=video&id=' . $v['id'] . '#klipler'); }
    return ['devam' => true, 'konum' => $konum, 'bitti' => true];
}
/** Zamanlanmış: biten işin artıkları temizlenir. İndirilmemiş 4K klip silinmez. */
function klip_temizle(): void
{
    klip_kurtar();
    $g = fn(int $n) => date('Y-m-d H:i:s', time() - $n * 86400);
    foreach (sorgu("SELECT * FROM klipler WHERE durum='bitti' AND kaynak<>'' AND bitti<?", [$g(KLIP_KAYNAK_GUN)])->fetchAll() as $k) { klip_sil_dosya($k['kaynak'], $k['karsi']); sorgu("UPDATE klipler SET kaynak='', karsi='' WHERE id=?", [$k['id']]); }
    foreach (sorgu("SELECT * FROM klipler WHERE (durum='bitti' AND indirildi IS NOT NULL AND indirildi<?) OR (durum='yukleniyor' AND olusma<?)", [$g(KLIP_SONUC_GUN), $g(2)])->fetchAll() as $k) { klip_sil_dosya(...klip_dosyalari($k)); sorgu('DELETE FROM klipler WHERE id=?', [$k['id']]); }
    sorgu('DELETE FROM isci_deneme WHERE zaman<?', [$g(1)]);
}

/* ---------- Claude araçları ---------- */

function bilet_kes(array $b): string { return rtrim(strtr(sir_kapat(json_encode($b)), '+/', '-_'), '='); }
function bilet_ac(): array
{
    $b = is_string($_GET['b'] ?? null) ? $_GET['b'] : '';
    $b = json_decode(sir_ac(str_pad(strtr($b, '-_', '+/'), (int)ceil(strlen($b) / 4) * 4, '=')), true);
    if (!is_array($b) || count($b) !== 4 || $b[3] < time()) throw new Hata('Adresin süresi dolmuş. Yenisini iste.', 403);
    if (!api_tani('a.id=?', [$b[1]])) throw new Hata('Bu anahtar silinmiş.', 403);
    return $b;
}
function parca_komutu(string $u, int $boyut, int $konum, int $parca): string
{
    return 'F="DOSYA"; U="' . $u . '"; S=' . $boyut . '; K=' . $konum . '; H=0; while [ "$K" -lt "$S" ] && [ "$H" -lt 6 ]; do R=$(tail -c +$((K+1)) "$F" | head -c ' . $parca . ' | curl -sS --connect-timeout 20 --max-time 600 -F "d=@-;filename=p" "$U&konum=$K"); Y=$(printf %s "$R" | sed -n \'s/.*"konum":\([0-9]*\).*/\1/p\'); if [ -n "$Y" ] && [ "$Y" -gt "$K" ]; then K=$Y; H=0; else H=$((H+1)); echo "$R"; [ -n "$Y" ] && K=$Y; sleep $((H*2)); fi; done; echo "$K / $S"';
}
function a_klip_gonder(array $a): array
{
    $v = api_film($a['film_id']);
    if ($a['klip_no'] < 1) throw new Hata('Klip numarası 1\'den başlar.');
    $k = klip_ac($v, $a['dosya_adi'], $a['boyut'], $a['klip_no'], $a['tarz'], ['en' => max(0, min(16000, $a['en'] ?? 0)), 'boy' => max(0, min(16000, $a['boy'] ?? 0)), 'sure' => max(0, min(36000, $a['sure_sn'] ?? 0))]);
    api_yaz('klip', $v['id']);
    return ['klip_no' => $k['no'], 'konum' => $k['konum'], 'komut' => parca_komutu(api_site() . '/yukle.php?b=' . bilet_kes([$k['id'], $GLOBALS['API_ANAHTAR']['id'], 'klip', time() + API_BILET]), $a['boyut'], $k['konum'], $k['parca']),
        'not' => 'DOSYA yerine klibin yolunu yaz ve bash ile çalıştır. Yarıda kalırsa bu aracı aynı bilgilerle yeniden çağır. Son satırdaki iki sayı eşitse klip 4K sırasına girmiştir; klip_durum ile izle.'];
}
function a_klip_durum(array $a): array
{
    $v = api_film($a['film_id']);
    $l = sorgu('SELECT * FROM klipler WHERE video_id=? ORDER BY no', [$v['id']])->fetchAll();
    $s = klip_sirasi((int)$v['kullanici_id']);
    $b = count(array_filter($l, fn($k) => $k['durum'] === 'bitti'));
    $inecek = array_values(array_map(fn($k) => $k['no'], array_filter($l, fn($k) => $k['durum'] === 'bitti' && !$k['indirildi'])));
    return ['klipler' => array_map(fn($k) => ['klip_no' => $k['no'], 'durum' => $k['durum'], 'aciklama' => klip_yazisi($k, (int)$v['kullanici_id'])] + ($k['durum'] === 'isleniyor' ? ['yuzde' => (int)$k['yuzde']] : []) + ($k['durum'] === 'bekliyor' ? ['onundeki_klip' => $s['klip'][$k['id']]['onde'] ?? 0] : []) + ($k['durum'] === 'bitti' ? ['indirildi' => $k['indirildi'] !== null] : []), $l),
        'biten' => $b, 'toplam' => count($l), 'bilgisayar_acik' => $s['acik'],
        'sonra' => $inecek ? 'klip_indir ile şu klipleri indir: ' . implode(', ', $inecek) : (!$l ? 'Bu filmde klip yok.' : ($b === count($l) ? 'Bütün klipler indirildi.' : ($s['acik'] ? 'Kullanıcıya durumu söyle. Bir iki dakika sonra yeniden bak.' : ($s['pc'] ? '4K bilgisayarı kapalı ya da duraklatılmış.' : '4K bilgisayarı panele eklenmemiş.') . ' Kullanıcıya söyle, bekleyerek sormaya devam etme.')))];
}
function a_klip_indir(array $a): array
{
    $v = api_film($a['film_id']);
    $l = array_values(array_filter(sorgu("SELECT * FROM klipler WHERE video_id=? AND durum='bitti' ORDER BY no", [$v['id']])->fetchAll(), fn($k) => isset($a['klip_no']) ? $k['no'] === $a['klip_no'] : !$k['indirildi']));
    if (!$l) throw new Hata('İndirilecek hazır klip yok. klip_durum ile sıraya bak.');
    $o = array_map(fn($k) => ['klip_no' => $k['no'], 'dosya' => "Film Deposu/klip{$k['no']}.mp4", 'boyut' => $k['sonuc_boyut'], 'adres' => api_site() . '/yukle.php?b=' . bilet_kes([$k['id'], $GLOBALS['API_ANAHTAR']['id'], 'indir', time() + API_BILET])], array_slice($l, 0, 40));
    return ['klipler' => $o,
        'komut' => 'mkdir -p "Film Deposu"' . implode('', array_map(fn($k) => ' && curl -fL --connect-timeout 20 --retry 4 -o "' . $k['dosya'] . '.part" "' . $k['adres'] . '" && mv -f "' . $k['dosya'] . '.part" "' . $k['dosya'] . '"', $o)) . ' && ls -l "Film Deposu"',
        'powershell' => 'New-Item -ItemType Directory -Force "Film Deposu" | Out-Null; ' . implode('; ', array_map(fn($k) => 'curl.exe -fL --connect-timeout 20 --retry 4 -o "' . $k['dosya'] . '.part" "' . $k['adres'] . '"; if ($?) { Move-Item -Force "' . $k['dosya'] . '.part" "' . $k['dosya'] . '" }', $o)),
        'not' => 'Komutu filmin kendi klasöründe çalıştır. Boyutlar tutuyorsa klip tamamdır. Kurguda 4K olan bu klipleri kullan.'];
}
