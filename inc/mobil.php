<?php
// Telefon uygulamasının konuştuğu bağlantı: cihaz girişi, ekranların verisi ve izin verilen işlemler.
declare(strict_types=1);

const MOBIL_SURE = 90; // Bu kadar gün açılmayan cihazın girişi düşer
/** Uygulamadan çağrılabilen işlemler. Yönetim, şifre ve ödeme ayarları bilerek yok. */
const MOBIL_ISLEM = ['video_kaydet', 'video_sil', 'kapak', 'yukle_basla', 'yukle_parca', 'yukle_iptal', 'yt_basla', 'yt_surdur', 'yt_iptal', 'yorum_cevap', 'yorum_gec', 'istatistik', 'oto_ayar', 'oto_yorum', 'surpriz_ac', 'surpriz_kilitle'];

/** Yayındaki APK'nın sürümü. Dosyayı, APK siteye konduktan sonra derleme akışı yazar; böylece hazır olmayan sürüm duyurulmaz. */
function mobil_surum(): array
{
    $j = json_decode((string)@file_get_contents(KOK . '/indir/surum.json'), true);
    return is_array($j) && is_int($j['surum'] ?? null) ? $j : ['surum' => 1, 'ad' => '1.0', 'yenilik' => '', 'ozet' => '', 'boyut' => 0];
}

/* ---------- Giriş ---------- */

function mobil_giris(): array
{
    deneme_siniri('giris', 10);
    $k = satir('SELECT * FROM kullanicilar WHERE eposta=?', [mb_strtolower(metin('eposta', 190))]);
    $s = is_string($_POST['sifre'] ?? null) ? $_POST['sifre'] : '';
    $tamam = password_verify($s, $k['sifre'] ?? '$2y$10$' . str_repeat('a', 53));
    if (!$k || !$tamam) { deneme_yaz('giris'); throw new Hata('E-posta ya da şifre yanlış.'); }
    if (!$k['aktif']) throw new Hata('Hesabın kapatılmış. Yöneticiyle görüş.');
    if (!iki_var($k)) {
        if (sistem('iki_zorunlu', '1') === '1') throw new Hata('Önce panele tarayıcıdan girip giriş doğrulamasını kur, sonra buradan gir.');
        return mobil_cihaz_ac($k);
    }
    $_SESSION['iki'] = ['kid' => $k['id'], 'iz' => sifre_izi($k['sifre']), 'zaman' => time()];
    $not = '';
    if ($k['iki_sir'] === '') try { tg_kod_yolla($k); } catch (Hata $e) { $not = $e->getMessage() . ' Yedek kodlarından birini kullanabilirsin.'; }
    return ['kod_gerek' => true, 'telegram' => $k['iki_sir'] === '', 'not' => $not, 'bilet' => mobil_bilet()];
}
/** Yarım kalan giriş telefonda şifreli durur; sunucudan başkası içini okuyamaz ve değiştiremez. */
function mobil_bilet(): string { return base64_encode(sir_kapat(json_encode(['m' => 'giris', 'iki' => $_SESSION['iki']]))); }
function mobil_bilet_oku(): array
{
    $b = json_decode(sir_ac((string)base64_decode(metin('bilet', 2000))), true);
    if (!is_array($b) || ($b['m'] ?? '') !== 'giris') throw new Hata('Girişin zaman aşımına uğradı. Tekrar giriş yap.');
    $_SESSION['iki'] = $b['iki'];
    return iki_bekleyen() ?? throw new Hata('Girişin zaman aşımına uğradı. Tekrar giriş yap.');
}
function mobil_kod(): array { $k = mobil_bilet_oku(); iki_dogrula($k); return mobil_cihaz_ac($k); }
function mobil_kod_yolla(): array { tg_kod_yolla(mobil_bilet_oku()); return ['bilet' => mobil_bilet()]; }
function mobil_cihaz_ac(array $k): array
{
    $a = 'cz_' . bin2hex(random_bytes(24));
    $ad = metin('cihaz', 60) ?: 'Android telefon';
    sorgu('INSERT INTO cihazlar (kullanici_id,ozet,ad,iz,olusma,son) VALUES (?,?,?,?,?,?)', [$k['id'], hash('sha256', $a), $ad, sifre_izi($k['sifre']), $z = date('Y-m-d H:i:s'), $z]);
    sorgu('UPDATE kullanicilar SET son_giris=? WHERE id=?', [$z, $k['id']]);
    bildir((int)$k['id'], 'cihaz-' . substr(hash('sha256', $a), 0, 16), 'Telefon uygulamasından giriş yapıldı', $ad . '. Sen yapmadıysan Hesabım sayfasından bu cihazı çıkar ve şifreni değiştir.', 'index.php?s=hesap');
    return ['anahtar' => $a, 'ad' => $k['ad']];
}
/** Cihaz anahtarını tanır. Şifre değişince ya da hesap kapanınca bütün cihazlar düşer. */
function mobil_tani(): array
{
    $a = $_SERVER['HTTP_X_CIHAZ'] ?? '';
    $c = is_string($a) && preg_match('/^cz_[0-9a-f]{48}$/', $a) ? satir('SELECT * FROM cihazlar WHERE ozet=? AND son>?', [hash('sha256', $a), date('Y-m-d H:i:s', time() - 86400 * MOBIL_SURE)]) : null;
    $k = $c ? satir('SELECT * FROM kullanicilar WHERE id=? AND aktif=1', [$c['kullanici_id']]) : null;
    if (!$k || !hash_equals(sifre_izi($k['sifre']), $c['iz'])) throw new Hata('Oturumun kapanmış. Tekrar giriş yap.', 401);
    $GLOBALS['API_BEN'] = $k;
    if (iki_eksik()) throw new Hata('Önce panele tarayıcıdan girip giriş doğrulamasını kur.', 401);
    if (strtotime($c['son']) < time() - 300) sorgu('UPDATE cihazlar SET son=? WHERE id=?', [date('Y-m-d H:i:s'), $c['id']]);
    // Sürpriz Kanal kilidi her cihazda ayrıdır.
    $_SESSION['surpriz'] = json_decode($c['surpriz'], true) ?: [];
    register_shutdown_function(function () use ($c) {
        $y = json_encode((object)($_SESSION['surpriz'] ?? []));
        if ($y !== $c['surpriz']) try { sorgu('UPDATE cihazlar SET surpriz=? WHERE id=?', [$y, $c['id']]); } catch (Throwable $e) { error_log((string)$e); }
    });
    return $c;
}

/* ---------- Ekranlar ---------- */

function mobil_kapak(array $v): string
{
    if (!empty($v['kapak'])) return 'mobil.php?i=medya&t=kapak&id=' . $v['id'] . '&v=' . substr($v['kapak'], 0, 8);
    return ($y = yt_video_id($v['link'])) ? 'https://i.ytimg.com/vi/' . $y . '/mqdefault.jpg' : '';
}
function mobil_film(array $v): array
{
    return ['id' => (int)$v['id'], 'kanal_id' => (int)$v['kanal_id'], 'kanal' => $v['kanal_ad'] ?? '', 'baslik' => $v['baslik'], 'durum' => $v['durum'], 'asama' => asama($v), 'tarih' => (string)$v['yayin_tarihi'],
        'kapak' => mobil_kapak($v), 'link' => $v['link'], 'izlenme' => $v['izlenme'], 'begeni' => $v['begeni'], 'yorum' => $v['yorum'], 'boyut' => (int)$v['boyut'], 'sure' => $v['sure'], 'dosya' => $v['dosya'] !== '', 'oto_hata' => $v['oto_hata']];
}
function mobil_kanal(array $k): array
{
    $g = array_column(array_slice(gunluk([$k]), -7), 1);
    return ['id' => (int)$k['id'], 'ad' => $k['ad'], 'resim' => $k['yt_resim'], 'link' => $k['link'], 'abone' => $k['abone'], 'izlenme' => $k['izlenme'], 'hafta' => array_sum($g), 'bagli' => $k['yt_yetki'] !== '', 'gizli' => (bool)$k['gizli'], 'kilitli' => false];
}
function mobil_kanallar(): array
{
    $l = array_map('mobil_kanal', sorgu('SELECT * FROM kanallar WHERE kullanici_id=? ORDER BY izlenme DESC, ad', [ben()['id']])->fetchAll());
    foreach (surpriz_kilitli() as $id) $l[] = ['id' => $id, 'ad' => SURPRIZ, 'resim' => '', 'link' => '', 'abone' => null, 'izlenme' => null, 'hafta' => 0, 'bagli' => false, 'gizli' => true, 'kilitli' => true];
    return $l;
}
function mobil_ortak(): array
{
    return ['bildirim' => okunmamis(), 'yorum' => bekleyen_yorum((int)ben()['id']), 'isler' => akis_liste([]), 'surpriz_acik' => !empty($GLOBALS['SURPRIZ_ACIK'])];
}
function mobil_ozet(): array
{
    $kid = ben()['id'];
    $kanallar = sorgu('SELECT * FROM kanallar WHERE kullanici_id=?', [$kid])->fetchAll();
    $filmler = sorgu('SELECT v.*, k.ad kanal_ad, k.oto, k.oto_saat, k.plan FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? ORDER BY v.id DESC', [$kid])->fetchAll();
    $top = fn(string $a) => array_filter(array_column($kanallar, $a), 'is_int') ? array_sum(array_column($kanallar, $a)) : null;
    $gun = array_slice(gunluk($kanallar), -28);
    $sira = array_values(array_filter($filmler, fn($v) => $v['durum'] !== 'yayinda' && $v['yayin_tarihi'] >= date('Y-m-d')));
    usort($sira, fn($a, $b) => $a['yayin_tarihi'] <=> $b['yayin_tarihi']);
    $is = array_map(fn($x) => ['film' => mobil_film($x[0]), 'metin' => $x[2]], array_slice($b = bekleyenler($filmler), 0, 6));
    return mobil_ortak() + ['ad' => ben()['ad'], 'izlenme' => $top('izlenme'), 'abone' => $top('abone'), 'film' => count($filmler), 'hafta' => array_sum(array_column(array_slice($gun, -7), 1)), 'onceki' => array_sum(array_column(array_slice($gun, -14, 7), 1)),
        'gunluk' => array_map(fn($g) => ['gun' => (string)$g[0], 'n' => (int)$g[1]], $gun), 'kanallar' => mobil_kanallar(), 'bekleyen' => $is, 'bekleyen_say' => count($b),
        'sirada' => array_map(fn($v) => mobil_film($v) + ['an' => yayin_saati($v, $v['yayin_tarihi'])], array_slice($sira, 0, 5)), 'surum' => mobil_surum()['surum']];
}
function mobil_filmler(): array
{
    $sart = 'k.kullanici_id=?';
    $p = [ben()['id']];
    if ($k = (int)($_GET['kanal'] ?? 0)) { $sart .= ' AND k.id=?'; $p[] = $k; }
    $d = is_string($_GET['durum'] ?? null) ? $_GET['durum'] : '';
    if (isset(DURUMLAR[$d])) { $sart .= ' AND v.durum=?'; $p[] = $d; }
    $q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
    if ($q !== '') { $sart .= ' AND v.baslik LIKE ?'; $p[] = '%' . addcslashes($q, '%_\\') . '%'; }
    $bas = max(0, (int)($_GET['bas'] ?? 0));
    $l = sorgu("SELECT v.*, k.ad kanal_ad FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE $sart ORDER BY v.durum='yayinda', v.yayin_tarihi IS NULL, IF(v.durum='yayinda', NULL, v.yayin_tarihi), v.yayin_tarihi DESC, v.id DESC LIMIT 41 OFFSET $bas", $p)->fetchAll();
    return ['filmler' => array_map('mobil_film', array_slice($l, 0, 40)), 'daha' => count($l) > 40];
}
function mobil_film_ayrinti(): array
{
    $v = videom((int)($_GET['id'] ?? 0));
    $k = kanalim((int)$v['kanal_id']);
    $g = satir('SELECT * FROM yt_gonderim WHERE video_id=?', [$v['id']]);
    $f = depo('yarim/' . $v['id'] . '.part');
    return mobil_film($v) + ['aciklama' => $v['aciklama'], 'etiketler' => $v['etiketler'], 'notlar' => $v['notlar'], 'sira' => (int)$v['sira'], 'dosya_adi' => $v['dosya_adi'], 'yarim' => (int)$v['yuk_boyut'], 'yarim_gelen' => $v['yuk_boyut'] && is_file($f) ? filesize($f) : 0,
        'bagli' => $k['yt_yetki'] !== '', 'kategori' => (string)($k['oto_kat'] ?: '1'), 'cocuk' => $k['oto_cocuk'], 'yapay' => (bool)$k['oto_yapay'], 'saat' => date('H:i', yayin_saati($v + ['oto_saat' => $k['oto_saat'], 'plan' => $k['plan']], $v['yayin_tarihi'] ?: date('Y-m-d'))),
        'gonderim' => $g && $g['oturum'] !== '' ? ['konum' => (int)$g['konum'], 'toplam' => (int)$g['toplam']] : null, 'gonderim_uyari' => $g['uyari'] ?? '', 'yayin_zamani' => $g && $g['yayin'] && $g['gizlilik'] === 'zamanla' ? substr($g['yayin'], 0, 16) : '',
        'kategoriler' => array_map(fn($a, $b) => ['id' => (string)$a, 'ad' => $b], array_keys(YT_KATEGORILER), YT_KATEGORILER)];
}
function mobil_yorumlar(): array
{
    $kid = (int)ben()['id'];
    $izin = yorum_kanallari($kid);
    $kanal = (int)($_GET['kanal'] ?? 0);
    $tur = is_string($_GET['tur'] ?? null) ? $_GET['tur'] : '';
    $bas = max(0, (int)($_GET['bas'] ?? 0));
    $sart = "k.id IN ($izin)" . ($kanal ? " AND k.id=$kanal" : '');
    $say = ['' => 0];
    foreach (sorgu("SELECT y.tur, COUNT(*) n FROM yorumlar y JOIN kanallar k ON k.id=y.kanal_id WHERE $sart AND y.cevaplandi=0 AND y.gizli=0 GROUP BY y.tur") as $r) { $say[$r['tur']] = (int)$r['n']; if ($r['tur'] !== 'spam') $say[''] += $r['n']; }
    $ek = $tur === 'cevaplanan' ? "y.cevaplandi=1 AND y.cevap<>''" : 'y.cevaplandi=0 AND y.gizli=0 AND ' . (isset(YORUM_TUR[$tur]) ? "y.tur='$tur'" : "y.tur<>'spam'");
    $l = sorgu("SELECT y.*, k.ad kanal_ad, k.yt_yetki, k.yt_kapsam, v.baslik film FROM yorumlar y JOIN kanallar k ON k.id=y.kanal_id LEFT JOIN videolar v ON v.id=y.video_id WHERE $sart AND $ek ORDER BY y.zaman DESC, y.id DESC LIMIT 31 OFFSET $bas")->fetchAll();
    $dil = array_count_values(array_filter(array_map(fn($y) => yorum_dili($y['metin']), $l), fn($d) => $d !== '' && $d !== 'diger'));
    arsort($dil);
    $var = array_key_first($dil) ?? 'tr';
    $sablon = sablonlar($kid);
    $o = [];
    foreach (array_slice($l, 0, 30) as $y) {
        [$t, $anlam, $d] = $y['cevaplandi'] || $y['tur'] === 'spam' ? ['', '', ''] : yorum_taslagi($y, $sablon, $var, ben()['y_uslup']);
        $o[] = ['id' => (int)$y['id'], 'yazar' => $y['yazar'], 'resim' => $y['resim'], 'metin' => $y['metin'], 'once' => once($y['zaman']), 'begeni' => (int)$y['begeni'], 'tur' => $y['tur'], 'tur_ad' => YORUM_TUR[$y['tur']] ?? '', 'kanal' => $y['kanal_ad'], 'film' => (string)$y['film'],
            'taslak' => $t, 'anlam' => $anlam, 'dil' => DILLER[$d] ?? '', 'cevap' => $y['cevaplandi'] ? $y['cevap'] : '', 'oto' => (bool)$y['oto'], 'bagli' => $y['yt_yetki'] !== '' && $y['yt_kapsam'] >= 2,
            'yt' => 'https://www.youtube.com/watch?v=' . rawurlencode($y['video_yt']) . '&lc=' . rawurlencode($y['yt'])];
    }
    $turler = [['id' => '', 'ad' => 'Bekleyen', 'n' => $say['']]];
    foreach (YORUM_TUR as $a => $b) if (!empty($say[$a])) $turler[] = ['id' => $a, 'ad' => $b, 'n' => $say[$a]];
    $turler[] = ['id' => 'cevaplanan', 'ad' => 'Cevaplanan', 'n' => 0];
    $u = ben();
    return ['yorumlar' => $o, 'daha' => count($l) > 30, 'turler' => $turler, 'oto' => ['acik' => (bool)$u['y_oto'], 'sure' => (int)$u['y_sure'], 'uslup' => $u['y_uslup'], 'kapsam' => $u['y_kapsam'], 'ornek' => (string)$u['y_ornek'],
        'sureler' => array_map(fn($a, $b) => ['id' => (string)$a, 'ad' => $b], array_keys(OTO_SURE), OTO_SURE), 'usluplar' => array_map(fn($a, $b) => ['id' => $a, 'ad' => $b[0], 'not' => $b[1]], array_keys(USLUPLAR), USLUPLAR), 'kapsamlar' => array_map(fn($a, $b) => ['id' => $a, 'ad' => $b[0]], array_keys(OTO_KAPSAM), OTO_KAPSAM)]];
}
function mobil_kanal_ayrinti(): array
{
    $k = kanalim((int)($_GET['id'] ?? 0));
    $say = sorgu('SELECT durum, COUNT(*) n FROM videolar WHERE kanal_id=? GROUP BY durum', [$k['id']])->fetchAll(PDO::FETCH_KEY_PAIR);
    $z = !$k['pk_acik'] && $k['abone'] !== null ? kazanc($k) : null;
    $f = sorgu('SELECT v.*, k.ad kanal_ad FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.id=? ORDER BY v.izlenme IS NULL, v.izlenme DESC LIMIT 5', [$k['id']])->fetchAll();
    return mobil_kanal($k) + ['say' => (object)$say, 'gunluk' => array_map(fn($g) => ['gun' => (string)$g[0], 'n' => (int)$g[1]], array_slice(gunluk([$k]), -28)), 'kazanc' => $z['yazi'] ?? '', 'hata' => $k['yt_hata'], 'en_iyi' => array_map('mobil_film', array_values(array_filter($f, fn($v) => $v['izlenme'] !== null))),
        'oto' => (bool)$k['oto'], 'oto_saat' => $k['oto_saat'], 'oto_kat' => (string)$k['oto_kat'], 'oto_cocuk' => $k['oto_cocuk'], 'oto_yapay' => (bool)$k['oto_yapay'], 'guncel' => $k['yt_zaman'] ? date('d.m.Y H:i', strtotime($k['yt_zaman'])) : ''];
}
function mobil_bildirimler(): array
{
    $kid = (int)ben()['id'];
    $sonra = (int)($_GET['sonra'] ?? -1);
    // Telefonun arka planda sorduğu yeni bildirimler okunmuş sayılmaz ve kilit ekranında gizli kanalın adı yazmaz.
    $l = $sonra >= 0 ? sorgu('SELECT * FROM bildirimler WHERE kullanici_id=? AND id>? AND okundu=0 ORDER BY id DESC LIMIT 10', [$kid, $sonra])->fetchAll() : sorgu('SELECT * FROM bildirimler WHERE kullanici_id=? ORDER BY id DESC LIMIT 60', [$kid])->fetchAll();
    if ($sonra < 0) sorgu('UPDATE bildirimler SET okundu=1 WHERE kullanici_id=? AND okundu=0', [$kid]);
    return ['son' => (int)deger('SELECT COALESCE(MAX(id),0) FROM bildirimler WHERE kullanici_id=?', [$kid]), 'bildirimler' => array_map(function ($b) use ($kid, $sonra) {
        $b = surpriz_ort($b, $kid, $sonra >= 0);
        return ['id' => (int)$b['id'], 'baslik' => $b['baslik'], 'metin' => $b['metin'], 'url' => $b['url'], 'once' => once($b['zaman']), 'yeni' => !$b['okundu']];
    }, $l)];
}
/** Hesabım sayfasında panele girmiş telefonlar. */
function cihaz_karti(): void
{
    $l = sorgu('SELECT * FROM cihazlar WHERE kullanici_id=? ORDER BY son DESC', [ben()['id']])->fetchAll(); ?>
<section class="panel form ic dar" id="uygulama"><div><h2>Telefon uygulaması</h2><p class="soluk">Filmleri, yorumları ve yayınları Android telefonundan yönet.</p></div>
  <?php if ($l): ?><ul class="ek-liste"><?php foreach ($l as $c): ?><li><?= avatar(['ad' => $c['ad'], 'yt_resim' => '']) ?><span><b><?= h($c['ad']) ?></b><small class="soluk">Son kullanım: <?= once($c['son']) ?></small></span><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button name="islem" value="cihaz_sil">Çıkar</button></form></li><?php endforeach ?></ul><?php endif ?>
  <div class="dugmeler"><a class="dugme" href="uygulama.php"><?= ikon('indir') ?>Android uygulamasını indir</a></div></section>
<?php }
function i_cihaz_sil(): never { sorgu('DELETE FROM cihazlar WHERE id=? AND kullanici_id=?', [(int)($_POST['id'] ?? 0), ben()['id']]); git('index.php?s=hesap#uygulama', 'Cihaz çıkarıldı. O telefonda yeniden giriş gerekir.'); }
