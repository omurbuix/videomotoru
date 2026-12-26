<?php
// Seriler: filmleri bölüm bölüm toplar, istenirse YouTube oynatma listesiyle eşler.
declare(strict_types=1);

const LISTE_GUNLUK = 100; // Her ekleme YouTube'un ortak günlük kotasından yer; diğer sayılar aksamasın diye sınırlı.

function serim(int $id): array
{
    return satir('SELECT s.*, k.ad kanal_ad, k.yt_yetki, k.yt_kapsam FROM seriler s JOIN kanallar k ON k.id=s.kanal_id WHERE s.id=? AND k.kullanici_id=?', [$id, ben()['id']]) ?? throw new Hata('Seri bulunamadı.');
}
/** Başlıktan bölüm numarası: "3. Bölüm", "Bölüm 3", "#3" ya da sondaki sayı. */
function bolum_bul(string $b): ?int
{
    foreach (['/(\d{1,4})\s*\.?\s*b[öo]l[üu]m/iu', '/b[öo]l[üu]m\s*[:#.\-]?\s*(\d{1,4})/iu', '/#\s*(\d{1,4})\b/u', '/\s(\d{1,3})\s*$/u'] as $d) if (preg_match($d, $b, $m) && (int)$m[1] > 0) return (int)$m[1];
    return null;
}
function seri_filmleri(int $id): array { return sorgu('SELECT v.*, k.ad kanal_ad FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.seri_id=? ORDER BY v.bolum IS NULL, v.bolum, v.sira', [$id])->fetchAll(); }
function sonraki_bolum(int $id): int { return 1 + (int)deger('SELECT MAX(bolum) FROM videolar WHERE seri_id=?', [$id]); }

/** Filmi seriye koyar ya da çıkarır. Panelin eklediği liste kaydı da YouTube'dan kaldırılır. */
function seri_ata(array $v, ?int $seri, ?int $bolum): void
{
    if (($v['seri_id'] ?? null) !== $seri && ($v['seri_oge'] ?? '') !== '' && $v['seri_oge'] !== 'var') {
        try { yt_yetkili((int)$v['kanal_id'], 'DELETE', 'playlistItems', ['id' => $v['seri_oge']]); } catch (Hata $e) { error_log('Listeden çıkarılamadı: ' . $e->getMessage()); }
    }
    // seri_oge önce yazılır: MySQL sütunları soldan sağa günceller.
    sorgu('UPDATE videolar SET seri_oge=IF(seri_id<=>?, seri_oge, \'\'), seri_id=?, bolum=? WHERE id=?', [$seri, $seri, $seri ? $bolum : null, $v['id']]);
}
function i_seri_kaydet(): never
{
    $id = (int)($_POST['id'] ?? 0);
    $ad = metin('ad', 120, true, 'Seri adı');
    if (preg_match('/[<>]/', $ad)) throw new Hata('Seri adında < ve > kullanılamaz.');
    $link = metin('liste', 300);
    $liste = '';
    if ($link !== '' && !preg_match('/(?:[?&]list=|^)(PL[\w-]{10,60})(?:&|$)/', $link, $m)) throw new Hata('Bu bir oynatma listesi linki değil. YouTube\'da listeyi açıp adresini yapıştır.');
    if ($link !== '') $liste = $m[1];
    if ($id) {
        $s = serim($id);
        if ($link === '') $liste = $s['yt_liste'];
        if ($liste !== $s['yt_liste']) sorgu("UPDATE videolar SET seri_oge='' WHERE seri_id=?", [$id]);
        sorgu("UPDATE seriler SET ad=?, yt=?, yt_liste=?, hata='' WHERE id=?", [$ad, isset($_POST['yt']) ? 1 : 0, $liste, $id]);
        git('index.php?s=seri&id=' . $id, 'Seri kaydedildi.');
    }
    $k = kanalim((int)($_POST['kanal'] ?? 0));
    sorgu('INSERT INTO seriler (kanal_id,ad,yt,yt_liste) VALUES (?,?,?,?)', [$k['id'], $ad, isset($_POST['yt']) ? 1 : 0, $liste]);
    $id = (int)db()->lastInsertId();
    $n = 0;
    if (isset($_POST['bul'])) {
        $kucuk = fn(string $x) => mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $x));
        foreach (sorgu('SELECT * FROM videolar WHERE kanal_id=? AND seri_id IS NULL ORDER BY sira', [$k['id']])->fetchAll() as $v)
            if (str_contains($kucuk($v['baslik']), $kucuk($ad))) { seri_ata($v, $id, bolum_bul($v['baslik']) ?? sonraki_bolum($id)); $n++; }
    }
    git('index.php?s=seri&id=' . $id, 'Seri oluşturuldu' . ($n ? ", $n film eklendi. Bölüm numaralarına bir göz at." : '.'));
}
function i_seri_sil(): never
{
    $s = serim((int)($_POST['id'] ?? 0));
    sorgu('DELETE FROM seriler WHERE id=?', [$s['id']]);
    git('index.php?s=seriler', 'Seri silindi. Filmler ve YouTube\'daki liste yerinde duruyor.');
}
function i_seri_ekle(): never
{
    $s = serim((int)($_POST['id'] ?? 0));
    $l = array_map('intval', is_array($_POST['film'] ?? null) ? $_POST['film'] : []);
    if (!$l) throw new Hata('Önce film seç.');
    foreach (sorgu('SELECT * FROM videolar WHERE kanal_id=? AND seri_id IS NULL AND id IN (' . implode(',', array_fill(0, count($l), '?')) . ') ORDER BY sira', [$s['kanal_id'], ...$l])->fetchAll() as $v) seri_ata($v, $s['id'], bolum_bul($v['baslik']) ?? sonraki_bolum($s['id']));
    git('index.php?s=seri&id=' . $s['id'], 'Filmler seriye eklendi.');
}
function i_seri_bolumler(): never
{
    $s = serim((int)($_POST['id'] ?? 0));
    $b = is_array($_POST['bolum'] ?? null) ? $_POST['bolum'] : [];
    $cik = is_array($_POST['cikar'] ?? null) ? $_POST['cikar'] : [];
    foreach (seri_filmleri($s['id']) as $v) {
        if (isset($cik[$v['id']])) { seri_ata($v, null, null); continue; }
        $n = $b[$v['id']] ?? '';
        if (is_string($n)) sorgu('UPDATE videolar SET bolum=? WHERE id=?', [ctype_digit($n) && (int)$n > 0 && (int)$n < 10000 ? (int)$n : null, $v['id']]);
    }
    git('index.php?s=seri&id=' . $s['id'], 'Bölümler kaydedildi.');
}
function i_seri_esitle(): never
{
    $s = serim((int)($_POST['id'] ?? 0));
    session_write_close();
    set_time_limit(180);
    try { $n = seri_esitle($s, 25); } finally { session_start(); } // Hata mesajı da oturuma yazılabilsin
    $kalan = (int)deger("SELECT COUNT(*) FROM videolar WHERE seri_id=? AND link<>'' AND seri_oge=''", [$s['id']]);
    git('index.php?s=seri&id=' . $s['id'], $n ? "$n film YouTube listesine eklendi." . ($kalan ? " Kalan $kalan film kendiliğinden eklenecek." : '') : 'YouTube listesi güncel.');
}

/** Kanal sahibinin izniyle YouTube Data API isteği. */
function yt_yetkili(int $kanal, string $yontem, string $uc, array $p, ?array $govde = null): array
{
    [$d, $j] = google($yontem, (ayar('yt_api') ?: 'https://www.googleapis.com/youtube/v3') . "/$uc?" . http_build_query($p), ['Authorization: Bearer ' . yt_erisim($kanal), 'Content-Type: application/json'], $govde === null ? ($yontem === 'GET' ? null : '') : json_encode($govde, JSON_UNESCAPED_UNICODE));
    if ($d >= 200 && $d < 300) return $j;
    $neden = $j['error']['errors'][0]['reason'] ?? '';
    if (in_array($neden, ['quotaExceeded', 'dailyLimitExceeded', 'rateLimitExceeded'], true)) throw new Hata('YouTube\'un günlük sınırı doldu. Yarın kendiliğinden devam eder.', 429);
    throw new Hata($d === 403 && in_array($neden, ['insufficientPermissions', 'forbidden', ''], true) ? 'Oynatma listesi için izin eksik. Kanalın bağlantısını kaldırıp yeniden bağla.' : ($neden === 'playlistNotFound' || $d === 404 ? 'Oynatma listesi YouTube\'da bulunamadı.' : ($neden === 'manualSortRequired' ? 'manualSortRequired' : ($d === 0 || $d >= 500 ? 'YouTube\'a ulaşılamadı.' : yt_gonder_hatasi($d, $j)))), $d === 0 || $d >= 500 ? 503 : $d);
}
/** Eksik bölümleri YouTube listesine ekler, liste yoksa açar. Eklenen sayısını döner. */
function seri_esitle(array $s, int $en = 20): int
{
    if (!$s['yt']) throw new Hata('Bu seride YouTube listesi kapalı.');
    if ($s['yt_yetki'] === '') throw new Hata('Önce kanalın YouTube hesabını bağla.');
    if (!$s['yt_kapsam']) throw new Hata('Oynatma listesi için yeni bir izin gerekiyor. Kanalın bağlantısını kaldırıp yeniden bağla.');
    if (!deger('SELECT GET_LOCK(?, 2)', ['film_seri_' . $s['id']])) throw new Hata('Liste şu an güncelleniyor.', 503);
    $n = 0;
    try {
        $l = array_values(array_filter(seri_filmleri($s['id']), fn($v) => yt_video_id($v['link']) !== ''));
        if (!array_filter($l, fn($v) => $v['seri_oge'] === '')) return 0;
        [$gun, $say] = explode(':', sistem('liste_kota', ':0')) + ['', '0'];
        $say = $gun === date('Y-m-d') ? (int)$say : 0;
        $s['yt_liste'] = (string)deger('SELECT yt_liste FROM seriler WHERE id=?', [$s['id']]);
        if ($s['yt_liste'] === '') {
            if ($say >= LISTE_GUNLUK) return 0;
            $j = yt_yetkili($s['kanal_id'], 'POST', 'playlists', ['part' => 'snippet,status'], ['snippet' => ['title' => $s['ad']], 'status' => ['privacyStatus' => 'public']]);
            $s['yt_liste'] = (string)($j['id'] ?? '');
            if ($s['yt_liste'] === '') throw new Hata('YouTube listeyi oluşturmadı.');
            sorgu('UPDATE seriler SET yt_liste=? WHERE id=?', [$s['yt_liste'], $s['id']]);
            sistem_yaz('liste_kota', date('Y-m-d') . ':' . ++$say);
            $mevcut = [];
        } else {
            $mevcut = [];
            for ($sayfa = '', $i = 0; $i < 20; $i++) {
                $j = yt_yetkili($s['kanal_id'], 'GET', 'playlistItems', ['part' => 'contentDetails', 'playlistId' => $s['yt_liste'], 'maxResults' => 50] + ($sayfa ? ['pageToken' => $sayfa] : []));
                foreach ($j['items'] ?? [] as $o) $mevcut[] = $o['contentDetails']['videoId'] ?? '';
                if (!$sayfa = $j['nextPageToken'] ?? '') break;
            }
        }
        $sirasi = [];
        foreach ($l as $i => $v) $sirasi[yt_video_id($v['link'])] = $i;
        foreach ($l as $i => $v) {
            if ($v['seri_oge'] !== '') continue;
            $id = yt_video_id($v['link']);
            if (in_array($id, $mevcut, true)) { sorgu("UPDATE videolar SET seri_oge='var' WHERE id=?", [$v['id']]); continue; }
            if ($n >= $en || $say >= LISTE_GUNLUK) break;
            // Bölüm sırası bozulmasın: kendinden sonraki ilk bölümün önüne konur.
            $yer = null;
            foreach ($mevcut as $m => $x) if (isset($sirasi[$x]) && $sirasi[$x] > $i) { $yer = $m; break; }
            $g = ['playlistId' => $s['yt_liste'], 'resourceId' => ['kind' => 'youtube#video', 'videoId' => $id]];
            try { $j = yt_yetkili($s['kanal_id'], 'POST', 'playlistItems', ['part' => 'snippet'], ['snippet' => $g + ($yer === null ? [] : ['position' => $yer])]); }
            catch (Hata $e) { if ($e->getMessage() !== 'manualSortRequired') throw $e; $yer = null; $j = yt_yetkili($s['kanal_id'], 'POST', 'playlistItems', ['part' => 'snippet'], ['snippet' => $g]); }
            sorgu('UPDATE videolar SET seri_oge=? WHERE id=?', [(string)($j['id'] ?? '') ?: 'var', $v['id']]);
            array_splice($mevcut, $yer ?? count($mevcut), 0, [$id]);
            sistem_yaz('liste_kota', date('Y-m-d') . ':' . ++$say);
            $n++;
        }
        sorgu("UPDATE seriler SET hata='' WHERE id=?", [$s['id']]);
        return $n;
    } catch (Hata $e) {
        if (!in_array($e->getCode(), [503, 429], true)) sorgu('UPDATE seriler SET hata=? WHERE id=?', [mb_substr($e->getMessage(), 0, 250), $s['id']]);
        throw $e;
    } finally {
        deger('SELECT RELEASE_LOCK(?)', ['film_seri_' . $s['id']]);
    }
}
/** Zamanlanmış görev: listesi eksik kalan serileri tamamlar. */
function serileri_esitle(?int $kanal = null): void
{
    foreach (sorgu("SELECT s.*, k.yt_yetki, k.yt_kapsam FROM seriler s JOIN kanallar k ON k.id=s.kanal_id WHERE s.yt=1 AND s.hata='' AND k.yt_yetki<>'' AND k.yt_kapsam>=1 AND (? IS NULL OR k.id=?)
        AND EXISTS (SELECT 1 FROM videolar v WHERE v.seri_id=s.id AND v.link<>'' AND v.seri_oge='')", [$kanal, $kanal])->fetchAll() as $s) {
        try { seri_esitle($s); } catch (Hata $e) { error_log("Seri {$s['id']}: " . $e->getMessage()); }
    }
}

/* ---------- Ekranlar ---------- */

function seri_dialog(array $kanallar, ?array $s = null): void
{ ?>
<dialog id="d-seri"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $s['id'] ?? 0 ?>"><h2><?= $s ? 'Seriyi düzenle' : 'Yeni seri' ?></h2>
  <label>Seri adı<input name="ad" value="<?= h($s['ad'] ?? '') ?>" maxlength="120" placeholder="Orman Bekçisi" required autofocus></label>
  <?php if (!$s): ?><label>Kanal<select name="kanal"><?php foreach ($kanallar as $k): ?><option value="<?= $k['id'] ?>"><?= h($k['ad']) ?></option><?php endforeach ?></select></label>
  <label class="onay"><input type="checkbox" name="bul" checked> Başlığında bu ad geçen filmleri kendiliğinden ekle</label><?php endif ?>
  <label class="onay"><input type="checkbox" name="yt" <?= !$s || $s['yt'] ? 'checked' : '' ?>> YouTube'da oynatma listesi olsun</label>
  <label>Var olan oynatma listesinin linki<input name="liste" maxlength="300" value="<?= !empty($s['yt_liste']) ? 'https://www.youtube.com/playlist?list=' . h($s['yt_liste']) : '' ?>" placeholder="Boş bırakırsan yeni liste açılır"></label>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="seri_kaydet"><?= $s ? 'Kaydet' : 'Seriyi oluştur' ?></button></div></form></dialog>
<?php }
function s_seriler(): void
{
    $kanallar = sorgu('SELECT * FROM kanallar WHERE kullanici_id=? ORDER BY ad', [ben()['id']])->fetchAll();
    $l = sorgu('SELECT s.*, k.ad kanal_ad, t.adet, t.izlenme FROM seriler s JOIN kanallar k ON k.id=s.kanal_id LEFT JOIN (SELECT seri_id, COUNT(*) adet, SUM(izlenme) izlenme FROM videolar WHERE seri_id IS NOT NULL GROUP BY seri_id) t ON t.seri_id=s.id WHERE k.kullanici_id=? ORDER BY t.izlenme DESC, s.ad', [ben()['id']])->fetchAll();
    ust('Seriler', 'seriler'); ?>
<div class="baslik"><div><h1>Seriler</h1><p class="soluk">Bölümleri bir araya topla, izleyici sonraki bölüme geçsin.</p></div><?php if ($kanallar && $l): ?><button class="ana" data-ac="d-seri"><?= ikon('arti') ?>Yeni seri</button><?php endif ?></div>
<?php if (!$l): ?><div class="panel bos"><?= ikon('seri') ?><h2>Henüz serin yok</h2><p class="soluk">Seri adını yaz, başlığında o ad geçen filmler kendiliğinden toplansın.</p><?php if ($kanallar): ?><button class="ana" data-ac="d-seri"><?= ikon('arti') ?>Yeni seri</button><?php endif ?></div>
<?php else: ?><ul class="seri-kartlar"><?php foreach ($l as $s): $f = array_slice(seri_filmleri($s['id']), 0, 3); ?><li><a class="panel" href="index.php?s=seri&id=<?= $s['id'] ?>">
  <span class="yigin"><?php foreach (array_reverse($f ?: [null]) as $v): $u = $v ? kapak_url($v) : ''; ?><span class="kare"><?= $u ? '<img src="' . h($u) . '" alt="" loading="lazy">' : ikon('video') ?></span><?php endforeach ?></span>
  <b><?= h($s['ad']) ?></b><small class="soluk"><?= h($s['kanal_ad']) ?></small><span class="seri-say"><span><b><?= (int)$s['adet'] ?></b> bölüm</span><span><b><?= kisa($s['izlenme']) ?></b> izlenme</span></span></a></li><?php endforeach ?></ul><?php endif;
    if ($kanallar) seri_dialog($kanallar);
    alt();
}
function s_seri(): void
{
    $s = serim((int)($_GET['id'] ?? 0));
    $l = seri_filmleri($s['id']);
    $no = array_filter(array_column($l, 'bolum'));
    $eksik = $no ? array_slice(array_diff(range(1, min(500, max($no))), $no), 0, 12) : [];
    $cift = array_keys(array_filter(array_count_values($no), fn($n) => $n > 1));
    $bosta = sorgu('SELECT id, baslik, kapak, link FROM videolar WHERE kanal_id=? AND seri_id IS NULL ORDER BY sira DESC LIMIT 300', [$s['kanal_id']])->fetchAll();
    $izli = array_values(array_filter($l, fn($v) => $v['izlenme'] > 0 && $v['bolum']));
    ust($s['ad'], 'seriler', false, [['Seriler', 'index.php?s=seriler']]); ?>
<div class="baslik"><div><h1><?= h($s['ad']) ?></h1><p class="soluk"><?= h($s['kanal_ad']) ?></p></div><div class="dugmeler"><button data-ac="d-seri"><?= ikon('kalem') ?>Düzenle</button>
  <?php if ($s['yt_liste']): ?><a class="dugme" href="https://www.youtube.com/playlist?list=<?= h($s['yt_liste']) ?>" target="_blank" rel="noopener"><?= ikon('dis') ?>YouTube listesi</a><?php endif ?>
  <?php if ($bosta): ?><button class="ana" data-ac="d-ekle"><?= ikon('arti') ?>Film ekle</button><?php endif ?></div></div>
<?php if ($s['hata']): ?><p class="bildirim b-hata"><?= h($s['hata']) ?></p><?php endif ?>
<?php if ($eksik): ?><p class="bildirim b-uyari">Eksik bölüm: <?= implode(', ', $eksik) ?></p><?php endif ?>
<?php if ($cift): ?><p class="bildirim b-uyari">Aynı numara iki filmde: <?= implode(', ', $cift) ?></p><?php endif ?>
<?php if ($l): $dk = array_sum(array_column($l, 'dk')); $os = array_filter(array_column($l, 'ort_sure')); ?>
<dl class="kutular"><?php kutu('seri', 'Bölüm', (string)count($l)); kutu('goz', 'Toplam izlenme', sayi(array_sum(array_column($l, 'izlenme')))); kutu('saat', 'İzlenme saati', $dk ? sayi(intdiv((int)$dk, 60)) : '–', '<p class="artis">son 12 ay</p>'); kutu('oynat', 'Ortalama izlenme', $os ? sure((int)round(array_sum($os) / count($os))) : '–') ?></dl>
<div class="<?= count($izli) > 1 ? 'seri-iki' : '' ?>">
<form method="post" class="panel"><?= csrf() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><div class="panel-ust"><h2>Bölümler</h2><?php if ($s['yt'] && $s['yt_yetki'] !== ''): ?><button name="islem" value="seri_esitle" formnovalidate><?= ikon('yenile') ?>YouTube listesini güncelle</button><?php endif ?></div>
  <ul class="bolumler"><?php foreach ($l as $v): $u = kapak_url($v); ?><li><label class="gizli" for="b<?= $v['id'] ?>">Bölüm numarası</label><input id="b<?= $v['id'] ?>" name="bolum[<?= $v['id'] ?>]" value="<?= $v['bolum'] ?>" inputmode="numeric" maxlength="4" placeholder="–"><span class="kare"><?= $u ? '<img src="' . h($u) . '" alt="" loading="lazy">' : ikon('video') ?></span><span class="b-ad"><a href="index.php?s=video&id=<?= $v['id'] ?>"><?= h($v['baslik']) ?></a><small class="soluk"><?= $v['izlenme'] === null ? DURUMLAR[$v['durum']] : sayi($v['izlenme']) . ' izlenme' ?><?= $v['seri_oge'] !== '' ? ', listede' : '' ?></small></span><label class="cikar"><input type="checkbox" name="cikar[<?= $v['id'] ?>]"> Çıkar</label></li><?php endforeach ?></ul>
  <div class="dugmeler sag ic"><button class="ana" name="islem" value="seri_bolumler">Bölümleri kaydet</button></div></form>
<?php if (count($izli) > 1): $ilk = $izli[0]['izlenme']; $son = end($izli)['izlenme']; ?><section class="panel"><div class="panel-ust"><div><h2>Bölümden bölüme izlenme</h2><p class="soluk"><?= $son > $ilk ? 'Son bölüm, ilk bölümden çok izlenmiş' : 'Son bölüm, ilk bölümün %' . sayi($son / $ilk * 100) . ' kadarı izlenmiş' ?></p></div></div><?php cubuklar(array_map(fn($v) => [$v['bolum'] . '. bölüm', $v['izlenme'], 'index.php?s=video&id=' . $v['id'], null], array_slice($izli, 0, 30))) ?></section><?php endif ?>
</div>
<?php else: ?><div class="panel bos"><?= ikon('seri') ?><h2>Bu seride film yok</h2><p class="soluk">Kanaldaki filmlerden seç, bölüm numaraları başlıktan bulunur.</p></div><?php endif;
    if ($s['yt'] && $s['yt_yetki'] === ''): ?><p class="soluk">YouTube oynatma listesi, kanalın YouTube hesabı bağlanınca açılır.</p><?php endif ?>
<footer class="son"><p class="soluk">Silersen filmler ve YouTube'daki liste yerinde kalır.</p><form method="post" data-onay="“<?= h($s['ad']) ?>” serisi panelden silinecek. Filmler silinmez." data-onay-dugme="Seriyi sil"><?= csrf() ?><input type="hidden" name="islem" value="seri_sil"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="sil">Seriyi sil</button></form></footer>
<?php if ($bosta): ?><dialog id="d-ekle"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><h2>Film ekle</h2><div class="sec-liste"><?php foreach ($bosta as $v): ?><label class="onay"><input type="checkbox" name="film[]" value="<?= $v['id'] ?>"> <?= h($v['baslik']) ?></label><?php endforeach ?></div>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="seri_ekle">Seçilenleri ekle</button></div></form></dialog><?php endif;
    seri_dialog([], $s);
    alt();
}
