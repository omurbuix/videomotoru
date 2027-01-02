<?php
// Ekranlar.
declare(strict_types=1);

const IKONLAR = [
    'ev' => '<path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-5v-6h-4v6H5a1 1 0 0 1-1-1z"/>',
    'kisiler' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-4 3-6 6.500-6s6 2 6.500 6M16 4.800a3.500 3.500 0 0 1 0 6.400M18 14.500c2 .8 3.200 2.700 3.500 5.500"/>',
    'kisi' => '<circle cx="12" cy="8" r="4"/><path d="M4.500 20.500c.7-4.200 3.500-6.500 7.500-6.500s6.800 2.300 7.500 6.500"/>',
    'cikis' => '<path d="M14 4H6a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h8M10 12h11M17.500 8.500L21 12l-3.500 3.500"/>',
    'nabiz' => '<path d="M3 12h4l2.500-7 5 14 2.500-7h4"/>',
    'pano' => '<rect x="3.500" y="4" width="4.500" height="16" rx="1.500"/><rect x="9.800" y="4" width="4.500" height="10" rx="1.500"/><rect x="16" y="4" width="4.500" height="13" rx="1.500"/>',
    'ayar' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    'arti' => '<path d="M12 5v14M5 12h14"/>',
    'goz' => '<path d="M2 12s3.600-6.500 10-6.500S22 12 22 12s-3.600 6.500-10 6.500S2 12 2 12z"/><circle cx="12" cy="12" r="2.800"/>',
    'begeni' => '<path d="M7 11l4-8c1.600 0 2.600 1 2.600 2.600V9H19a2 2 0 0 1 2 2.300l-1.200 7A2 2 0 0 1 17.800 20H7zM7 11H3v9h4"/>',
    'yorum' => '<path d="M4 5h16v11H11l-5 4v-4H4z"/>',
    'video' => '<rect x="3" y="5" width="18" height="14" rx="2.500"/><path d="M10 9l5 3-5 3z"/>',
    'depo' => '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v12c0 1.700 3.600 3 8 3s8-1.300 8-3V6M4 12c0 1.700 3.600 3 8 3s8-1.300 8-3"/>',
    'yenile' => '<path d="M20 11a8 8 0 0 0-14.300-4L4 9M4 4v5h5M4 13a8 8 0 0 0 14.300 4L20 15M20 20v-5h-5"/>',
    'indir' => '<path d="M12 4v11M7.500 11L12 15.500 16.500 11M4 20h16"/>',
    'yukle' => '<path d="M12 16V5M7.500 9.500L12 5l4.500 4.500M4 20h16"/>',
    'dis' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    'ara' => '<circle cx="11" cy="11" r="6.500"/><path d="M16 16l4.500 4.500"/>',
    'kalem' => '<path d="M4 20l1-4.500L16.500 4 20 7.500 8.500 19z"/>',
    'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    'ay' => '<path d="M20 14.500A8 8 0 0 1 9.500 4a8 8 0 1 0 10.500 10.500z"/>',
    'artis' => '<path d="M4 16l6-6 4 4 6-7M14.500 7H20v5.500"/>',
    'azalis' => '<path d="M4 8l6 6 4-4 6 7M14.500 17H20v-5.500"/>',
    'saat' => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7.500V12l3 2"/>',
    'roket' => '<path d="M5 15c-1 1-1.500 4-1.500 4s3-.5 4-1.500M9 15l-3-3c1.500-5 5.500-8.500 13-8.500C19 11 15.500 15 10.500 16.500zM13.500 9.500h.01"/>',
    'onay' => '<circle cx="12" cy="12" r="8.500"/><path d="M8.500 12.300l2.400 2.400 4.700-5"/>',
    'ileri' => '<path d="M9.500 5L16 12l-6.500 7"/>',
    'seri' => '<rect x="3.500" y="8.500" width="17" height="12" rx="2.200"/><path d="M6 5.500h12M8 2.700h8M10.500 12l4 2.500-4 2.500z"/>',
    'para' => '<rect x="3" y="6" width="18" height="12" rx="2.200"/><circle cx="12" cy="12" r="2.700"/><path d="M6.300 9.300h.01M17.700 14.700h.01"/>',
    'grafik' => '<path d="M4 4v14.500a1.500 1.500 0 0 0 1.500 1.500H20"/><path d="M8 15l3.500-4.500 3 2.500L20 7"/>',
    'yildiz' => '<path d="M12 4l1.800 5.200L19 11l-5.200 1.800L12 18l-1.800-5.200L5 11l5.200-1.800z"/><path d="M19 16.500v4M17 18.500h4"/>',
    'zil' => '<path d="M6.500 10a5.500 5.500 0 0 1 11 0c0 4.500 2 6 2 6h-15s2-1.500 2-6z"/><path d="M10 19a2.200 2.200 0 0 0 4 0"/>',
    'takvim' => '<rect x="3.500" y="5" width="17" height="15.500" rx="2.500"/><path d="M3.500 10h17M8 3v4M16 3v4"/>',
    'liste' => '<rect x="3.500" y="4.500" width="17" height="6" rx="1.800"/><rect x="3.500" y="13.500" width="17" height="6" rx="1.800"/><path d="M7 7.500h.01M7 16.500h.01"/>',
    'oynat' => '<circle cx="12" cy="12" r="8.500"/><path d="M10.300 9l4.700 3-4.700 3z"/>',
    'resim' => '<rect x="3.500" y="4.500" width="17" height="15" rx="2.500"/><path d="M4 16.500l5-5 4 4 2.500-2.500 5 4.500"/><circle cx="15.500" cy="9" r="1.200"/>',
    'kilit' => '<rect x="4.500" y="10.500" width="15" height="10" rx="2.500"/><path d="M8 10.500V8a4 4 0 0 1 8 0v2.500M12 14.500v2"/>',
    'geri' => '<path d="M14.500 5L8 12l6.500 7"/>',
];
function ikon(string $ad): string { return '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">' . IKONLAR[$ad] . '</svg>'; }

/** 48.210 → 48,2 B, 1.284.530 → 1,3 Mn */
function kisa(mixed $n): string
{
    if ($n === null) return '–';
    $yaz = fn(float $x, string $e) => str_replace(',0', '', number_format($x, $x < 100 ? 1 : 0, ',', '.')) . " $e";
    return match (true) { $n >= 999500000 => $yaz($n / 1e9, 'Mr'), $n >= 999500 => $yaz($n / 1e6, 'Mn'), $n >= 10000 => $yaz($n / 1e3, 'B'), default => sayi($n) };
}

/** Hata alan formda yazılanları geri getirir. */
function eski(string $islem, string $k, string $v = ''): string
{
    static $e = null;
    if ($e === null) { $e = $_SESSION['eski'] ?? []; unset($_SESSION['eski']); }
    return h(($e['islem'] ?? '') === $islem && is_string($e[$k] ?? null) ? $e[$k] : $v);
}
function avatar(array $c): string
{
    // Resmi gelmemiş kanala adından sabit bir renk verilir.
    return '<span class="avatar" aria-hidden="true" style="--ton:' . (crc32($c['ad']) % 360) . '">' . (!empty($c['yt_resim']) ? '<img src="' . h($c['yt_resim']) . '" alt="" referrerpolicy="no-referrer">' : harf($c['ad'])) . '</span>';
}

function logo(int $b = 34): string { return '<svg class="logo-cizim" viewBox="0 0 34 34" width="' . $b . '" height="' . $b . '" aria-hidden="true"><rect width="34" height="34" rx="10"/><path d="M13.500 11.300c0-1 1.100-1.600 1.900-1.100l8.300 5.300c.8.500.8 1.600 0 2.100l-8.300 5.300c-.8.500-1.900-.1-1.900-1.100z"/></svg>'; }

/** @param array $yol Üst çubuktaki konum: [[ad, adres], ...] */
function ust(string $baslik, string $aktif = '', bool $tazele = false, array $yol = []): void
{
    $k = ($GLOBALS['KAPI'] ?? false) ? null : ben();
    if ($k) $kanallar = sorgu('SELECT k.*, (SELECT COUNT(*) FROM videolar v WHERE v.kanal_id=k.id) adet FROM kanallar k WHERE k.kullanici_id=? ORDER BY k.ad', [$k['id']])->fetchAll();
    $bayat = $tazele && sistem('yt_anahtar') !== '' && deger('SELECT COUNT(*) FROM kanallar WHERE kullanici_id=? AND (yt_zaman IS NULL OR yt_zaman < NOW() - INTERVAL ' . YT_BAYAT . ' SECOND)', [$k['id']]);
    $m = fn(string $ad) => $aktif === $ad ? 'aria-current="page"' : '';
    $s = fn(string $d) => "assets/$d?v=" . filemtime(KOK . "/assets/$d"); ?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf" content="<?= h($_SESSION['csrf']) ?>">
<title><?= h($baslik) ?> | <?= h(ayar('site_adi')) ?></title>
<link rel="icon" href="assets/ikon.svg">
<script src="<?= $s('tema.js') ?>"></script>
<link rel="stylesheet" href="<?= $s('stil.css') ?>">
<?php if (($_GET['s'] ?? '') === 'dogrulama'): ?><script src="<?= $s('qrcode.js') ?>" defer></script>
<?php endif ?><script src="<?= $s('uygulama.js') ?>" defer></script>
</head>
<body class="<?= $k ? 'icerde' : 'disarda' ?>" <?= $bayat ? 'data-bayat' : '' ?><?= $k && !empty($GLOBALS['SURPRIZ_ACIK']) ? ' data-surpriz' : '' ?>>
<?php if ($k):
        $menu = function (string $url, string $ad, string $ikon, string $isaret, int $say = 0, string $kim = '') use ($m) {
            echo '<a data-m="' . h($isaret) . '"' . (preg_match('/^k\d+$/', $isaret) ? ' title="' . h($ad) . '"' : '') . ' href="' . h($url) . '" data-ipucu="' . h($ad) . '" aria-label="' . h($ad) . '" ' . $m($isaret) . '>' . $ikon . '<span>' . ($ad === 'Genel bakış' ? 'Genel<span class="genis"> bakış</span>' : h($ad)) . ($kim === '' ? '' : '<small>' . h($kim) . '</small>') . '</span>' . ($say ? '<em>' . ($say > 99 ? '99+' : $say) . '</em>' : '') . '</a>';
        }; ?>
<aside class="yan">
  <a class="logo" href="index.php" aria-label="<?= h(ayar('site_adi')) ?>"><?= logo() ?><b><?= h(ayar('site_adi')) ?></b></a>
  <nav aria-label="Ana menü"><?php
    $menu('index.php', 'Genel bakış', ikon('ev'), 'kanallar');
    $menu('index.php?s=analiz', 'Analiz', ikon('grafik'), 'analiz');
    $menu('index.php?s=kapaklar', 'Kapaklar', ikon('resim'), 'kapaklar');
    $menu('index.php?s=pano', 'Film panosu', ikon('pano'), 'pano');
    $menu('index.php?s=klipler', '4K sırası', ikon('video'), 'klipler');
    $menu('index.php?s=takvim', 'Takvim', ikon('takvim'), 'takvim');
    $menu('index.php?s=yorumlar', 'Yorumlar', ikon('yorum'), 'yorumlar', bekleyen_yorum($k['id']));
    $menu('index.php?s=seriler', 'Seriler', ikon('seri'), 'seriler');
    $menu('index.php?s=kazanc', 'Kazanç', ikon('para'), 'kazanc');
    $menu('index.php?s=rakipler', 'Rakipler', ikon('goz'), 'rakipler');
    if (deger('SELECT COUNT(*) FROM ekip WHERE kullanici_id=?', [$k['id']])) $menu('index.php?s=ekip', 'Ekip işlerim', ikon('kisiler'), 'ekip');
    $menu('index.php?s=lig', 'Ekip ligi', ikon('yildiz'), 'lig');
    $menu('index.php?s=karne', 'Aylık karne', ikon('nabiz'), 'karne');
    $menu('index.php?s=paylasim', 'Paylaşım', ikon('kisiler'), 'paylasim');
    $menu('index.php?s=claude', 'Claude', ikon('yildiz'), 'claude');
    if ($k['yonetici']) $menu('index.php?s=kanallar', 'Tüm kanallar', ikon('liste'), 'tum');
    if ($k['yonetici']) $menu('index.php?s=kullanicilar', 'Yönetim', ikon('kisiler'), 'kullanicilar');
    $menu('index.php?s=hesap', 'Hesabım', ikon('kisi'), 'hesap'); ?><button type="button" class="daha" data-ac="d-daha"><?= ikon('menu') ?><span>Daha</span></button></nav>
  <nav class="yan-kanallar" aria-label="Kanallarım"><p>Kanallarım</p><?php foreach (array_slice($kanallar, 0, 7) as $c) $menu('index.php?s=kanal&id=' . $c['id'], $c['ad'], avatar($c), 'k' . $c['id']); foreach (surpriz_kilitli() as $g) $menu('index.php?s=surpriz&id=' . $g, SURPRIZ, surpriz_resim(), 'g' . $g); $menu('index.php?s=kanal-ekle', 'Kanal ekle', ikon('arti'), 'kanal-ekle');
    if ($pay = array_filter(gorulen_kanallar(), fn($c) => $c['paylasilan'])): ?><p>Paylaşılanlar</p><?php foreach (array_slice($pay, 0, 8) as $c) $menu('index.php?s=kanal&id=' . $c['id'], $c['ad'], avatar($c), 'k' . $c['id'], 0, $c['sahip']); if (count($pay) > 8) $menu('index.php?s=paylasim', 'Hepsini gör', ikon('liste'), 'paylasim'); endif ?></nav>
  <form method="post"><?= csrf() ?><button name="islem" value="cikis" data-ipucu="Çıkış yap" aria-label="Çıkış yap"><?= ikon('cikis') ?><span>Çıkış yap</span></button></form>
</aside>
<div class="govde">
<header class="cubuk">
  <nav class="yol" aria-label="Konum"><a class="site" href="index.php"><?= h(ayar('site_adi')) ?></a><?php foreach ($yol as [$ad, $url]) echo '<i aria-hidden="true">/</i><a href="' . h($url) . '">' . h($ad) . '</a>' ?><i aria-hidden="true">/</i><b><?= h($baslik) ?></b></nav>
  <button class="arama" data-palet><?= ikon('ara') ?><span>Film ya da kanal ara</span><kbd>Ctrl K</kbd></button>
  <?php if ($aktif === '' || $aktif[0] !== 'k' || !is_numeric(substr($aktif, 1))): ?><button class="ana" data-ac="ekle"><?= ikon('arti') ?><span>Film ekle</span></button><?php endif ?>
  <?php $yeni = okunmamis(); ?><a class="simge zil" href="index.php?s=bildirimler" aria-label="Bildirimler<?= $yeni ? ", $yeni yeni" : '' ?>" title="Bildirimler"><?= ikon('zil') ?><?php if ($yeni): ?><i><?= min(99, $yeni) ?></i><?php endif ?></a>
  <button class="simge" data-tema-dugme aria-label="Açık ya da koyu tema" title="Açık ya da koyu tema"><?= ikon('ay') ?></button>
  <button class="simge" data-ac="d-gorunum" aria-label="Görünüm ayarları" title="Görünüm ayarları"><?= ikon('ayar') ?></button>
  <a class="kisi" href="index.php?s=hesap" aria-label="Hesabım" title="<?= h($k['ad']) ?>"><?= avatar($k) ?></a>
</header>
<dialog id="d-gorunum"><div class="form"><div><h2>Görünüm</h2><p class="soluk">Seçimlerin bu cihazda hatırlanır.</p></div>
  <div><h3>Panel rengi</h3><div class="renkler" role="group" aria-label="Panel rengi"><?php foreach (['mercan' => 'Mercan', 'mavi' => 'Mavi', 'yesil' => 'Yeşil', 'mor' => 'Mor', 'zeytin' => 'Zeytin'] as $a => $b): ?><button type="button" data-renk-sec="<?= $a ?>" aria-pressed="false"><i data-renk="<?= $a ?>"></i><?= $b ?></button><?php endforeach ?></div></div>
  <div class="gr-menu"><h3>Menü nerede dursun?</h3><div class="gr-sec" role="group" aria-label="Menü yeri"><button type="button" data-gorunum="menu" data-deger="" aria-pressed="true"><i class="g-yazili"></i>Solda, yazılı</button><button type="button" data-gorunum="menu" data-deger="dar" aria-pressed="false"><i class="g-dar"></i>Solda, dar</button><button type="button" data-gorunum="menu" data-deger="ust" aria-pressed="false"><i class="g-ust"></i>Üstte</button></div></div>
  <div><h3>Sıklık</h3><div class="secim" role="group" aria-label="Sıklık"><button type="button" data-gorunum="sik" data-deger="" aria-pressed="true">Rahat</button><button type="button" data-gorunum="sik" data-deger="sik" aria-pressed="false">Sıkı</button></div></div>
  <div class="dugmeler sag"><button type="button" class="ana" data-kapat>Tamam</button></div></div></dialog>
<dialog id="d-daha"><h2>Menü</h2><div class="secenek daha-liste"><?php foreach (array_filter([['kapaklar', 'Kapaklar', 'resim'], ['pano', 'Film panosu', 'pano'], ['klipler', '4K sırası', 'video'], ['kanal-ekle', 'Kanal ekle', 'arti'], ['seriler', 'Seriler', 'seri'], ['kazanc', 'Kazanç', 'para'], ['rakipler', 'Rakipler', 'goz'], ['ekip', 'Ekip işlerim', 'kisiler'], ['lig', 'Ekip ligi', 'yildiz'], ['karne', 'Aylık karne', 'nabiz'], ['paylasim', 'Paylaşım', 'kisiler'], ['claude', 'Claude', 'yildiz'], ['bildirimler', 'Bildirimler', 'zil'], $k['yonetici'] ? ['kanallar', 'Tüm kanallar', 'liste'] : null, $k['yonetici'] ? ['kullanicilar', 'Yönetim', 'kisiler'] : null, ['hesap', 'Hesabım', 'kisi']]) as [$a, $b, $i]) echo '<a href="index.php?s=' . $a . '">' . ikon($i) . '<b>' . $b . '</b></a>' ?></div><form method="post" class="dugmeler"><?= csrf() ?><button name="islem" value="cikis"><?= ikon('cikis') ?>Çıkış yap</button><button type="button" data-kapat>Kapat</button></form></dialog>
<dialog id="palet" aria-label="Ara"><label class="ara"><?= ikon('ara') ?><input type="search" placeholder="Film, kanal ya da sayfa ara" aria-label="Ara" autocomplete="off"></label><div id="palet-liste"></div></dialog>
<dialog id="ekle">
  <h2><?= $kanallar ? 'Hangi kanala eklensin?' : 'Önce bir kanal ekle' ?></h2>
  <?php if ($kanallar): ?><div class="secenek"><?php foreach ($kanallar as $c): ?><a href="index.php?s=video&kanal=<?= $c['id'] ?>"><?= avatar($c) ?><b><?= h($c['ad']) ?></b><small><?= $c['adet'] ?> film</small></a><?php endforeach ?></div>
  <?php else: ?><p class="soluk">Filmler YouTube kanallarının altında durur.</p><?php endif ?>
  <div class="dugmeler"><button type="button" data-kapat>Vazgeç</button><a class="dugme<?= $kanallar ? '' : ' ana' ?>" href="index.php?s=kanal-ekle"><?= ikon('arti') ?><?= $kanallar ? 'Yeni kanal ekle' : 'Kanal ekle' ?></a></div>
</dialog>
<?php endif ?>
<main><?php if ($k) { surpriz_serit(); bagla_serit($kanallar); } ?>
<?php foreach (['mesaj' => 'status', 'hata' => 'alert'] as $t => $rol) {
        if (!empty($_SESSION[$t])) echo "<p class=\"bildirim b-$t\" role=\"$rol\">" . h($_SESSION[$t]) . '</p>';
        unset($_SESSION[$t]);
    }
}
function alt(): void { echo '</main>' . (ben() && !($GLOBALS['KAPI'] ?? false) ? '</div>' : '') . "\n</body>\n</html>"; }

/* ---------- Giriş ---------- */

function kapi_ust(string $baslik, string $alt): void
{
    ust($baslik); ?>
<p class="marka"><?= logo(40) . h(ayar('site_adi')) ?></p>
<?php if (($GLOBALS['KAPI'] ?? false) && ben() && ben()['kur']) kur_cizgisi('guvenlik') ?>
<div class="panel kapi"><h1><?= h($baslik) ?></h1><p class="soluk"><?= h($alt) ?></p>
<?php }
function s_giris(): void
{
    kapi_ust('Giriş yap', 'E-posta adresin ve şifrenle devam et.'); ?>
  <form method="post" action="index.php" class="form"><?= csrf() ?>
    <label>E-posta<input type="email" name="eposta" value="<?= eski('giris', 'eposta') ?>" autocomplete="username" required autofocus></label>
    <label>Şifre<input type="password" name="sifre" autocomplete="current-password" required></label>
    <button class="ana" name="islem" value="giris">Giriş yap</button>
  </form>
</div>
<?php if (sistem('kayit_acik') === '1'): ?><p class="soluk">Hesabın yok mu? <a href="index.php?s=kayit">Üye ol</a></p><?php endif;
    echo '<p class="soluk">YouTube kanallarının filmlerini saklama, planlama ve yönetme paneli. <a href="gizlilik.php">Gizlilik politikası</a></p>';
    alt();
}
function s_kayit(): void
{
    kapi_ust('Üye ol', 'Kanallarını ekle, filmlerini tek yerde tut.'); ?>
  <form method="post" class="form"><?= csrf() ?>
    <label>Ad<input name="ad" value="<?= eski('kayit', 'ad') ?>" maxlength="80" autocomplete="name" required autofocus></label>
    <label>E-posta<input type="email" name="eposta" value="<?= eski('kayit', 'eposta') ?>" autocomplete="username" required></label>
    <label>Şifre<input type="password" name="sifre" minlength="8" autocomplete="new-password" required><small>En az 8 karakter</small></label>
    <button class="ana" name="islem" value="kayit">Üye ol</button>
  </form>
</div>
<p class="soluk">Zaten üye misin? <a href="index.php">Giriş yap</a></p>
<?php alt();
}

/* ---------- Ortak parçalar ---------- */

function kapak_url(array $v): string
{
    if ($v['kapak']) return 'index.php?s=medya&t=kapak&id=' . $v['id'] . '&v=' . substr($v['kapak'], 0, 8);
    return $v['link'] && ($y = yt_video_id($v['link'])) ? "https://i.ytimg.com/vi/$y/mqdefault.jpg" : '';
}
function rozet(string $durum): string { return "<span class=\"rozet $durum\">" . DURUMLAR[$durum] . '</span>'; }

/** Kanalların son 7 gündeki toplam artışı. En az bir gün önceki kayıt yoksa boş döner. */
function artis(array $kanallar, string $alan): string
{
    $fark = 0; $gun = 0;
    foreach ($kanallar as $c) {
        $e = satir("SELECT gun, $alan x FROM kanal_gun WHERE kanal_id=? AND $alan IS NOT NULL AND gun < CURDATE() AND gun >= CURDATE() - INTERVAL 7 DAY ORDER BY gun LIMIT 1", [$c['id']]);
        if (!$e || $c[$alan] === null) continue;
        $fark += $c[$alan] - $e['x'];
        $gun = max($gun, (int)round((strtotime('today') - strtotime($e['gun'])) / 86400));
    }
    if (!$gun) return '';
    $y = $fark > 0 ? 'arti' : ($fark < 0 ? 'eksi' : 'duz');
    return "<p class=\"artis\"><span class=\"$y\">" . ($fark ? ikon($fark > 0 ? 'artis' : 'azalis') : '') . ($fark > 0 ? '+' : ($fark < 0 ? '−' : '')) . sayi(abs($fark)) . "</span> son $gun günde</p>";
}
function kutu(string $ikon, string $ad, string $deger, string $alt = ''): void
{
    echo '<div class="kutu"><dt>' . $ad . ikon($ikon) . "</dt><dd>$deger</dd>$alt</div>";
}

/** Günlük izlenme: art arda iki kaydın farkı, aradaki günlere eşit dağıtılır. */
function gunluk(array $kanallar): array
{
    $t = [];
    foreach ($kanallar as $c) {
        $o = null;
        foreach (sorgu('SELECT gun, izlenme FROM kanal_gun WHERE kanal_id=? AND izlenme IS NOT NULL AND gun >= CURDATE() - INTERVAL 91 DAY ORDER BY gun', [$c['id']]) as $g) {
            if ($o) {
                $n = (int)round((strtotime($g['gun']) - strtotime($o['gun'])) / 86400);
                for ($i = 0; $i < $n; $i++) {
                    $d = date('Y-m-d', strtotime($g['gun'] . " -$i day"));
                    $t[$d] = ($t[$d] ?? 0) + max(0, $g['izlenme'] - $o['izlenme']) / $n;
                }
            }
            $o = $g;
        }
    }
    ksort($t);
    return array_map(fn($d, $x) => [$d, (int)round($x)], array_keys($t), $t);
}
function grafik(array $kanallar): void
{
    if (sistem('yt_anahtar') === '') return;
    $g = gunluk($kanallar); ?>
<section class="panel grafik">
  <div class="panel-ust"><div><h2>Günlük izlenme</h2><p class="soluk" id="grafik-ozet"><?= count($g) < 2 ? 'Sayılar her gün kaydedilir' : '' ?></p></div>
  <?php if (count($g) >= 2): ?><div class="secim" role="group" aria-label="Süre"><button data-gun="7" aria-pressed="false">7 gün</button><button data-gun="30" aria-pressed="true">30 gün</button><button data-gun="90" aria-pressed="false">90 gün</button></div><?php endif ?></div>
  <?php if (count($g) >= 2): ?><div id="grafik" data-veri="<?= h(json_encode($g)) ?>"></div>
  <?php else: ?><p class="grafik-bos soluk">Grafik için en az üç günlük kayıt gerekiyor. Birkaç gün içinde burada çizilecek.</p><?php endif ?>
</section>
<?php }

/** Film başına son 7 gündeki izlenme artışı: [id => artış] */
function video_artisi(array $idler): array
{
    if (!$idler) return [];
    $o = [];
    foreach (array_chunk($idler, 500) as $p) {
        $yer = implode(',', array_fill(0, count($p), '?'));
        foreach (sorgu("SELECT video_id, MAX(izlenme) - MIN(izlenme) x FROM video_gun WHERE gun >= CURDATE() - INTERVAL 7 DAY AND video_id IN ($yer) GROUP BY video_id", $p) as $g) $o[$g['video_id']] = (int)$g['x'];
    }
    return $o;
}
function video_tablosu(array $l, bool $kanalli = false): void
{
    $artis = video_artisi(array_column($l, 'id'));
    $b = fn(string $ad, string $sinif = '') => "<th scope=\"col\" class=\"$sinif\"><button>$ad</button></th>"; ?>
<div class="tablo"><table>
  <thead><tr><?= $b('Film') . $b('Durum', 'd-durum') . $b('İzlenme', 's') . $b('Beğeni', 's d-ek') . $b('Yorum', 's d-ek') . $b('Yayın tarihi', 'd-ek') ?><th scope="col" class="d-is"><span class="gizli">İşlemler</span></th></tr></thead>
  <tbody id="videolar">
<?php foreach ($l as $v): $u = kapak_url($v); $s = 'index.php?s=video&id=' . $v['id']; ?>
  <tr data-durum="<?= $v['durum'] ?>" data-ad="<?= h(mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $v['baslik']))) ?>">
    <td data-d="<?= $v['sira'] ?>"><div class="v">
      <a class="kare" href="<?= $s ?>" tabindex="-1" aria-hidden="true"><?= $u ? '<img src="' . h($u) . '" alt="" loading="lazy">' : ikon('video') ?><?php if ($v['sure']): ?><span><?= sure($v['sure']) ?></span><?php endif ?></a>
      <div><a class="ad" href="<?= $s ?>"><?= h($v['baslik']) ?></a>
      <p class="soluk"><?= $kanalli ? h($v['kanal_ad']) : 'Film ' . $v['sira'] ?><span class="nokta"></span><?= $v['dosya'] ? boyut($v['boyut']) : ($v['yuk_boyut'] ? '<span class="eksik">Yükleme yarım kaldı</span>' : ($v['link'] ? "YouTube'da" : '<span class="eksik">Dosya yok</span>')) ?></p></div></div></td>
    <td class="d-durum" data-d="<?= $v['durum'] ?>"><?= rozet($v['durum']) ?></td>
    <td class="s" data-d="<?= $v['izlenme'] ?? -1 ?>"><?= sayi($v['izlenme']) ?><?php if (!empty($artis[$v['id']])): ?><small class="arti" title="Son 7 günde">+<?= kisa($artis[$v['id']]) ?></small><?php endif ?></td>
    <td class="s d-ek" data-d="<?= $v['begeni'] ?? -1 ?>"><?= sayi($v['begeni']) ?></td>
    <td class="s d-ek" data-d="<?= $v['yorum'] ?? -1 ?>"><?= sayi($v['yorum']) ?></td>
    <td class="d-ek" data-d="<?= $v['yayin_tarihi'] ?>"><?= $v['yayin_tarihi'] ? date('d.m.Y', strtotime($v['yayin_tarihi'])) : '–' ?></td>
    <td class="d-is"><div>
      <?php if ($v['link']): ?><a class="simge" href="<?= h($v['link']) ?>" target="_blank" rel="noopener" aria-label="YouTube'da aç: <?= h($v['baslik']) ?>" title="YouTube'da aç"><?= ikon('dis') ?></a><?php endif ?>
      <?php if ($v['dosya']): ?><a class="simge" href="index.php?s=medya&t=video&id=<?= $v['id'] ?>&indir=1" aria-label="İndir: <?= h($v['baslik']) ?>" title="İndir"><?= ikon('indir') ?></a><?php endif ?>
    </div></td>
  </tr>
<?php endforeach ?>
  </tbody>
</table></div>
<?php }

function kanal_dialog(array $k): void
{ ?>
<dialog id="kanal-form" <?= eski('kanal_kaydet', 'link') !== '' ? 'data-hemen' : '' ?>>
  <form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?? 0 ?>">
    <div><h2><?= $k ? 'Kanalı düzenle' : 'YouTube kanalı ekle' ?></h2><p class="soluk">Abone ve izlenme sayıları bu linkten çekilir.</p></div>
    <label>Kanal adı<input name="ad" value="<?= eski('kanal_kaydet', 'ad', $k['ad'] ?? '') ?>" maxlength="120" required autofocus></label>
    <label>Kanal linki<input name="link" value="<?= eski('kanal_kaydet', 'link', $k['link'] ?? '') ?>" placeholder="https://www.youtube.com/@kanaladi" maxlength="300" required></label>
    <label>Notlar<textarea name="notlar" rows="3" maxlength="2000"><?= eski('kanal_kaydet', 'notlar', $k['notlar'] ?? '') ?></textarea></label>
    <label class="onay"><input type="checkbox" name="pk_acik" <?= !empty($k['pk_acik']) ? 'checked' : '' ?>> Bu kanalda para kazanma zaten açık</label>
    <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="kanal_kaydet">Kanalı kaydet</button></div>
  </form>
  <?php if ($k && yt_gonderim_acik()): ?><hr>
  <form method="post" class="dosya-satir"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>">
    <p><b>YouTube hesabı</b><small><?= $k['yt_yetki'] !== '' ? 'Hesap bağlı' : 'Hesap bağlı değil' ?></small></p>
    <?php if ($k['yt_yetki'] !== ''): ?><button name="islem" value="yt_ayir">Bağlantıyı kaldır</button><?php else: ?><a class="dugme" href="index.php?s=kanal-ekle&kanal=<?= $k['id'] ?>">YouTube hesabını bağla</a><?php endif ?></form><?php endif ?>
</dialog>
<?php }
function yt_uyari(): void
{
    if (sistem('yt_anahtar') !== '') return;
    echo '<p class="bildirim b-bilgi">' . (ben()['yonetici']
        ? 'Abone ve izlenme sayılarının gelmesi için <a href="index.php?s=yardim">YouTube bağlantısını kur</a>. Resimli anlatımı var, 5 dakika sürer.'
        : 'Abone ve izlenme sayıları, yönetici YouTube bağlantısını kurunca burada görünecek.') . '</p>';
}
function tazele_dugme(): void
{
    if (sistem('yt_anahtar') !== '') echo '<button data-tazele>' . ikon('yenile') . '<span>Sayıları güncelle</span></button>';
}

/* ---------- Genel bakış ---------- */

/** Filmin üretim hattındaki yeri. */
function asama(array $v): string { return $v['durum'] === 'yayinda' ? 'yayinda' : ($v['dosya'] ? $v['durum'] : 'dosyasiz'); }

function uretim_hatti(array $videolar): void
{
    $asamalar = ['dosyasiz' => ['Dosya bekliyor', 'yukle'], 'taslak' => ['Taslak', 'kalem'], 'hazir' => ['Yayına hazır', 'roket'], 'yayinda' => ['Yayında', 'onay']];
    $g = array_fill_keys(array_keys($asamalar), []);
    foreach ($videolar as $v) $g[asama($v)][] = $v;
    ?>
<section class="panel hat ozet">
  <div class="panel-ust"><div><h2>Üretim hattı</h2><p class="soluk">Filmlerin şu an hangi aşamada</p></div><a class="soluk" href="index.php?s=pano">Panoyu aç</a></div>
  <div class="asamalar">
  <?php foreach ($asamalar as $a => [$ad, $ikon]): ?>
    <div class="asama <?= $a ?>">
      <div class="asama-ust"><span class="karo"><?= ikon($ikon) ?><b><?= count($g[$a]) ?></b></span></div>
      <h3><?= $ad ?></h3>
    </div>
  <?php endforeach ?>
  </div>
</section>
<?php }
/** Kullanıcıdan bir adım bekleyen filmler. */
function bekleyenler(array $videolar): array
{
    $l = [];
    foreach ($videolar as $v) {
        $is = match (true) {
            $v['yuk_boyut'] > 0 => [0, 'Yükleme yarım kaldı, devam et', 'yukle'],
            $v['oto_hata'] !== '' => [1, 'Gönderilemedi, yeni gün seç', 'takvim'],
            $v['durum'] === 'hazir' && $v['dosya'] !== '' && $v['link'] === '' && !($v['oto'] && $v['yayin_tarihi']) => [1, 'YouTube\'da yayınla', 'roket'],
            $v['durum'] === 'yayinda' && $v['link'] === '' => [2, 'YouTube linkini ekle', 'dis'],
            $v['dosya'] === '' && $v['durum'] !== 'yayinda' && empty($v['kaynak_video']) => [3, 'Video dosyasını yükle', 'yukle'],
            default => null,
        };
        if ($is) $l[] = [$v, ...$is];
    }
    usort($l, fn($a, $b) => $a[1] <=> $b[1]);
    return $l;
}

/** Kanalların para kazanma şartlarına ne kadar kaldığı. */
function kazanc_karti(array $kanallar, bool $benim = true): void
{
    $l = array_filter($kanallar, fn($k) => !$k['pk_acik'] && $k['abone'] !== null);
    if (!$l) return;
    $cubuk = function (string $ad, ?int $var, int $hedef): void { $y = min(100, (int)$var / $hedef * 100); ?>
    <div class="pkc"><p><span><?= $ad ?></span><b><?= $var === null ? '–' : sayi($var) ?> / <?= sayi($hedef) ?></b></p><progress max="100" value="<?= round($y, 1) ?>" aria-label="<?= $ad ?>, hedefin yüzde <?= floor($y) ?> kadarı" <?= $y >= 100 ? 'class="dolu"' : '' ?>></progress></div>
<?php }; ?>
<section class="panel"><div class="panel-ust"><div><h2>Para kazanma yolu</h2><p class="soluk"><?= sayi(PK_ABONE) ?> abone ve son 12 ayda <?= sayi(pk_saat()) ?> saat izlenme gerekiyor</p></div></div>
<?php if (date('Y-m-d') < PK_YENI_GUN): $g = (int)ceil((strtotime(PK_YENI_GUN) - time()) / 86400); ?><p class="bildirim b-bilgi yol-not"><b>1 Şubat 2027'de saat şartı 8.000'e çıkıyor.</b> 4.000 saatle başvurmak için <?= $g ?> gün var.</p><?php endif ?>
<ul class="yollar"><?php foreach ($l as $k): $z = kazanc($k); ?>
  <li><?php if (count($kanallar) > 1): ?><a class="yol-ad" href="index.php?s=kanal&id=<?= $k['id'] ?>"><?= avatar($k) ?><?= h($k['ad']) ?></a><?php endif ?>
    <p class="yol-yazi<?= $z['tamam'] ? ' arti' : '' ?>"><?= $z['yazi'] ?></p>
    <?php $sd = $z['saat'] !== null; $hiz = $sd ? (int)$k['dk_ay'] / 60 / 28 * 30 : max(0, (abone_hizi($k['id']) ?? 0) * 30); $var = $sd ? $z['saat'] : (int)$k['abone']; $hd = $sd ? $z['hedef'] : PK_ABONE; ?>
    <div class="yol-g"><?php gosterge($var, $hiz, $hd, 'hedef ' . sayi($hd) . ($sd ? ' saat' : ' abone')) ?>
      <dl class="uc-kutu"><div><dt><i class="n1"></i>Şu an</dt><dd><?= sayi($var) ?></dd></div><div><dt><i class="n2"></i>30 günde</dt><dd>+<?= sayi($hiz) ?></dd></div><div><dt><i class="n3"></i>Kalan</dt><dd><?= sayi(max(0, $hd - $var)) ?></dd></div></dl></div>
    <?php $sd ? $cubuk('Abone', (int)$k['abone'], PK_ABONE) : null ?>
    <?php if ($z['tamam']): ?><a class="dugme" href="https://studio.youtube.com/channel/<?= h($k['yt_id']) ?>/monetization" target="_blank" rel="noopener"><?= ikon('dis') ?>YouTube Studio'da başvur</a><?php endif ?>
    <?php if ($z['tahmin']): ?><p class="soluk"><?= $z['tahmin'] ?></p><?php endif ?>
    <?php if ($k['analiz_hata']): ?><p class="hata"><?= h($k['analiz_hata']) ?></p>
    <?php elseif ($z['saat'] === null): ?><p class="soluk"><?php if ($k['yt_yetki'] !== ''): ?>İzlenme saati birazdan gelir.<?php elseif (!$benim): ?>İzlenme saati, kanalın sahibi YouTube hesabını bağlayınca görünür.<?php elseif (yt_gonderim_acik()): ?>YouTube izlenme saatini yalnızca kanalın sahibine verir. Görmek için hesabını bağla.<?php elseif (ben()['yonetici']): ?>YouTube izlenme saatini yalnızca kanalın sahibine verir. <a href="index.php?s=yardim-gonder">Resimli anlatımla kur</a>, sonra kanalını bağla.<?php else: ?>İzlenme saati, yönetici kurulumu tamamlayınca görünecek.<?php endif ?></p>
      <?php if ($benim && $k['yt_yetki'] === '' && yt_gonderim_acik()): ?><a class="dugme" href="index.php?s=kanal-ekle&kanal=<?= $k['id'] ?>"><?= ikon('dis') ?>YouTube hesabını bağla</a><?php endif ?>
    <?php endif ?></li>
<?php endforeach ?></ul>
<p class="soluk yol-son">Saatler yaklaşıktır, gizli ve liste dışı videolar da içinde olabilir. Kesin sayı YouTube Studio'nun Kazanç sayfasında. Shorts izlenmesi bu saatlere sayılmaz.</p></section>
<?php }
/** Paneldeki bütün kanalların toplamı. Aynı YouTube kanalı iki kişide varsa bir kez sayılır. */
function topluluk(): void
{
    $t = satir("SELECT COUNT(*) kanal, SUM(x) izlenme FROM (SELECT MAX(izlenme) x FROM kanallar WHERE izlenme IS NOT NULL GROUP BY IF(yt_id='', CONCAT('k', id), yt_id)) q");
    if (!$t || !$t['izlenme']) return;
    $f = (int)deger("SELECT COUNT(*) FROM videolar WHERE durum='yayinda'"); ?>
<section class="topluluk"><p><?= h(ayar('site_adi')) ?> kullananlar toplam</p><strong data-say="<?= (int)$t['izlenme'] ?>"><?= sayi($t['izlenme']) ?></strong><p>kez izlendi</p>
<span><?= sayi($t['kanal']) ?> kanal, <?= sayi($f) ?> yayında film</span></section>
<?php }
/** Yatay çubuklu sıralama. Satır: [ad, değer, adres, kapak ya da ''] */
function cubuklar(array $l, string $on = '', ?callable $yaz = null): void
{
    $enb = max(1, ...array_column($l, 1)); 
    $tepe = $l ? max(array_column($l, 1)) : 0; ?>
<ol class="cubuklar"><?php foreach ($l as [$ad, $x, $url, $kapak]): ?>
  <li<?= $x === $tepe ? ' class="en"' : '' ?>><<?= $e = $url === '' ? 'div' : 'a' ?><?= $url === '' ? '' : ' href="' . h($url) . '"' ?>><?php if ($kapak !== null): ?><span class="kare"><?= $kapak ? '<img src="' . h($kapak) . '" alt="" loading="lazy">' : ikon('video') ?></span><?php endif ?><span class="cb"><span><b><?= h($ad) ?></b><em><?= $on . ($yaz ? $yaz($x) : sayi($x)) ?></em></span><i style="width:<?= max(1, round($x / $enb * 100, 1)) ?>%"></i></span></<?= $e ?>></li>
<?php endforeach ?></ol>
<?php }
function istatistikler(array $kanallar, array $videolar, bool $ana = true): void
{
    $film = fn(array $v, int $x) => [$v['baslik'], $x, 'index.php?s=video&id=' . $v['id'], kapak_url($v)];
    $cok = array_filter($videolar, fn($v) => $v['izlenme'] > 0);
    usort($cok, fn($a, $b) => $b['izlenme'] <=> $a['izlenme']);
    $artis = array_filter(video_artisi(array_column($videolar, 'id')));
    arsort($artis);
    $id = array_column($videolar, null, 'id');
    $pay = array_filter($kanallar, fn($k) => $k['izlenme'] > 0);
    // Son 12 ayda yayınlanan film sayısı
    $ay = [];
    for ($i = 11; $i >= 0; $i--) $ay[date('Y-m', strtotime("first day of -$i month"))] = 0;
    foreach ($videolar as $v) if ($v['durum'] === 'yayinda' && $v['yayin_tarihi'] && isset($ay[$a = substr($v['yayin_tarihi'], 0, 7)])) $ay[$a]++;
    $kisa = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara']; ?>
<?php if ($ana): ?><div class="dortlu"><?php endif ?>
<?php if ($ana && $cok): ?><section class="panel"><div class="panel-ust"><div><h2>En çok izlenenler</h2><p class="soluk">Tüm zamanlar</p></div></div><?php cubuklar(array_map(fn($v) => $film($v, $v['izlenme']), array_slice($cok, 0, 5))) ?></section><?php endif ?>
<?php if ($ana && $artis): ?><section class="panel"><div class="panel-ust"><div><h2>Bu hafta yükselenler</h2><p class="soluk">Son 7 günde kazandığı izlenme</p></div></div><?php cubuklar(array_map(fn($i) => $film($id[$i], $artis[$i]), array_slice(array_keys($artis), 0, 5)), '+') ?></section><?php endif ?>
<?php $uzun = array_filter($videolar, fn($v) => $v['ort_sure'] > 0 && $v['izlenme'] >= 50); usort($uzun, fn($a, $b) => $b['ort_sure'] <=> $a['ort_sure']);
if (!$ana && $uzun): ?><section class="panel"><div class="panel-ust"><div><h2>En uzun izletenler</h2><p class="soluk">Bir izleyicinin ortalama izleme süresi</p></div></div><?php cubuklar(array_map(fn($v) => $film($v, $v['ort_sure']), array_slice($uzun, 0, 5)), '', fn($x) => sure($x)) ?></section><?php endif ?>
<?php if (!$ana && count($pay) > 1): ?><section class="panel"><div class="panel-ust"><div><h2>Kanallara göre izlenme</h2><p class="soluk">Toplam izlenme</p></div></div><?php cubuklar(array_map(fn($k) => [$k['ad'], $k['izlenme'], 'index.php?s=kanal&id=' . $k['id'], null], array_slice($pay, 0, 8))) ?></section><?php endif ?>
<?php if (!$ana && array_sum($ay)): $enb = max($ay); ?><section class="panel"><div class="panel-ust"><div><h2>Yayın temposu</h2><p class="soluk">Son 12 ayda <?= array_sum($ay) ?> film yayınlandı</p></div></div>
  <ul class="aylar"><?php foreach ($ay as $a => $x): $ad = $kisa[(int)substr($a, 5) - 1]; ?><li><b><?= $x ?: '' ?></b><i style="height:<?= $x ? max(4, round($x / $enb * 100)) : 0 ?>%"></i><span><?= $ad ?></span></li><?php endforeach ?></ul></section><?php endif ?>
<?php if ($ana): ?></div><?php endif ?>
<?php }

/** Yönetici: bütün kullanıcıların kanalları. */
function s_tum_kanallar(): void
{
    $uyeler = sorgu('SELECT u.id, u.ad, COUNT(k.id) n FROM kullanicilar u JOIN kanallar k ON k.kullanici_id=u.id GROUP BY u.id, u.ad ORDER BY u.ad')->fetchAll();
    $uye = (int)($_GET['uye'] ?? 0);
    $l = sorgu('SELECT k.*, u.ad sahip, (SELECT COUNT(*) FROM videolar v WHERE v.kanal_id=k.id) adet FROM kanallar k JOIN kullanicilar u ON u.id=k.kullanici_id WHERE ? IN (0, u.id) ORDER BY k.izlenme DESC, k.ad', [$uye])->fetchAll();
    $top = fn(string $a) => array_filter(array_column($l, $a), 'is_int') ? array_sum(array_column($l, $a)) : null;
    ust('Tüm kanallar', 'tum'); ?>
<div class="baslik"><div><h1>Tüm kanallar</h1><p class="soluk">Bütün kullanıcıların kanalları. Başkalarının kanallarını görürsün, değişikliği sahibi yapar.</p></div><?php if ($uye): ?><a class="dugme" href="index.php?s=uye&id=<?= $uye ?>"><?= ikon('kisi') ?>Kullanıcı sayfası</a><?php endif ?></div>
<?php if (count($uyeler) > 1): ?><nav class="sekme" aria-label="Kullanıcı"><a href="index.php?s=kanallar" <?= $uye ? '' : 'aria-current="page"' ?>>Herkes <small><?= array_sum(array_column($uyeler, 'n')) ?></small></a><?php foreach ($uyeler as $x): ?><a href="index.php?s=kanallar&uye=<?= $x['id'] ?>" <?= $uye === $x['id'] ? 'aria-current="page"' : '' ?>><?= h($x['ad']) ?> <small><?= $x['n'] ?></small></a><?php endforeach ?></nav><?php endif ?>
<dl class="kutular"><?php kutu('goz', 'Toplam izlenme', sayi($top('izlenme'))); kutu('kisiler', 'Toplam abone', sayi($top('abone'))); kutu('liste', 'Kanal', (string)count($l)); kutu('video', 'Film', sayi(array_sum(array_column($l, 'adet')))) ?></dl>
<?php if (!$l): ?><div class="panel bos"><?= ikon('liste') ?><h2>Henüz kanal yok</h2><p class="soluk">Kullanıcılar kanal ekledikçe burada görünür.</p></div><?php else: grafik($l); ?>
<section class="panel"><div class="panel-ust arac"><h2>Kanallar</h2><label class="ara"><?= ikon('ara') ?><input type="search" id="ara" placeholder="Kanal ya da kullanıcı ara" aria-label="Kanal ya da kullanıcı ara"></label></div>
<div class="tablo"><table><thead><tr><th scope="col"><button>Kanal</button></th><th scope="col" class="d-ek"><button>Kullanıcı</button></th><th scope="col" class="s"><button>İzlenme</button></th><th scope="col" class="s d-ek"><button>Abone</button></th><th scope="col" class="s d-ek"><button>Film</button></th><th scope="col" class="d-is"><span class="gizli">İşlemler</span></th></tr></thead><tbody id="videolar">
<?php foreach ($l as $c): ?><tr data-durum="" data-ad="<?= h(mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $c['ad'] . ' ' . $c['sahip']))) ?>">
  <td data-d="<?= h($c['ad']) ?>"><div class="v"><?= avatar($c) ?><div><a class="ad" href="index.php?s=kanal&id=<?= $c['id'] ?>"><?= h($c['ad']) ?></a><p class="soluk"><?= h(rawurldecode(preg_replace('~^https?://(www\.)?youtube\.com/~', '', $c['link']))) ?></p></div></div></td>
  <td class="d-ek" data-d="<?= h($c['sahip']) ?>"><a href="index.php?s=uye&id=<?= $c['kullanici_id'] ?>"><?= h($c['sahip']) ?></a></td><td class="s" data-d="<?= $c['izlenme'] ?? -1 ?>"><?= sayi($c['izlenme']) ?></td><td class="s d-ek" data-d="<?= $c['abone'] ?? -1 ?>"><?= sayi($c['abone']) ?></td><td class="s d-ek" data-d="<?= $c['adet'] ?>"><?= $c['adet'] ?></td>
  <td class="d-is"><div><a class="simge" href="<?= h($c['link']) ?>" target="_blank" rel="noopener" aria-label="YouTube'da aç: <?= h($c['ad']) ?>" title="YouTube'da aç"><?= ikon('dis') ?></a></div></td></tr>
<?php endforeach ?></tbody></table></div><p class="soluk ic" id="sonuc-yok" role="status" hidden>Aramana uyan kanal yok.</p></section>
<?php endif;
    alt();
}

function s_kanallar(): void
{
    $kanallar = sorgu("SELECT k.*, (SELECT COUNT(*) FROM videolar v WHERE v.kanal_id=k.id) adet FROM kanallar k WHERE k.kullanici_id=? ORDER BY k.izlenme DESC, k.ad", [ben()['id']])->fetchAll();
    $videolar = sorgu('SELECT v.*, k.ad kanal_ad, k.oto FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? ORDER BY v.id DESC', [ben()['id']])->fetchAll();
    $topla = fn(string $a) => array_filter(array_column($kanallar, $a), 'is_int') ? array_sum(array_column($kanallar, $a)) : null;
    $asama = array_count_values(array_map('asama', $videolar)) + ['hazir' => 0, 'yayinda' => 0];
    $bekleyen = bekleyenler($videolar);
    $saat = (int)date('G');
    $selam = $saat >= 5 && $saat < 12 ? 'Günaydın' : ($saat >= 12 && $saat < 18 ? 'İyi günler' : 'İyi akşamlar');
    $gun = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'][(int)date('w')];
    $ay = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'][(int)date('n') - 1];
    $asama['hazir'] -= count(array_filter($videolar, fn($v) => asama($v) === 'hazir' && $v['link'] !== '')); // YouTube'da sırada bekleyenler
    $durum = !$kanallar ? 'İlk kanalını ekleyelim.' : ($asama['hazir'] ? $asama['hazir'] . ' filmin yayına hazır.' : ($bekleyen ? count($bekleyen) . ' film senden bir adım bekliyor.' : (($n = count(oneriler($kanallar, $videolar))) ? "Sana $n önerim var." : 'Bekleyen işin yok.')));
    ust('Genel bakış', 'kanallar', true); ?>
<div class="karsilama">
  <div><p class="soluk"><?= date('j') . " $ay $gun" ?></p>
  <h1><?= $selam ?>, <?= h(explode(' ', ben()['ad'])[0]) ?>. <br><?= $durum ?></h1></div>
  <?php if ($kanallar): ?><div class="dugmeler"><?php tazele_dugme(); aktar_dugme() ?><a class="dugme ana" href="index.php?s=kanal-ekle"><?= ikon('arti') ?>Kanal ekle</a></div><?php endif ?>
</div>
<?php baslangic_karti($kanallar, $videolar);
    if (!$kanallar): if (ben()['baslangic']): ?>
<div class="panel bos"><?= ikon('video') ?><h2>YouTube kanalını ekle</h2><p class="soluk">Gmail'inle aktar ya da linkini yapıştır. Videoların kapaklarıyla birlikte kendiliğinden gelir.</p><div class="dugmeler"><?php aktar_dugme() ?><a class="dugme ana" href="index.php?s=kanal-ekle"><?= ikon('arti') ?>Kanal ekle</a></div></div><?php endif ?>
<?php else: yt_uyari(); ?>
<?php $oneri = oneriler($kanallar, $videolar);
    merkez($kanallar, $videolar, $bekleyen, $oneri);
    merkez_rakamlar($kanallar, $videolar); ?>
<?php $pk = (bool)array_filter($kanallar, fn($x) => !$x['pk_acik'] && $x['abone'] !== null); ?>
<div class="ust-iki<?= $pk ? '' : ' tek' ?>"><?php kazanc_karti($kanallar); ?><div class="sutun"><?php if (!akis_karti($kanallar, $videolar)) grafik($kanallar) ?></div></div>
<?php if ($oneri): ?><div class="panel-ust ara-ust"><h2>Sana öneriler</h2><a class="soluk" href="index.php?s=analiz">Hepsi Analiz'de</a></div><?php oneri_kartlari(array_slice($oneri, 0, 3)); endif ?>
<div class="ikiye">
  <div class="sutun"><?php nabiz_karti($kanallar, $videolar);
    if (count(akis_verisi($kanallar, $videolar)) >= 8) grafik($kanallar);
    uretim_hatti($videolar) ?></div>
  <div class="sutun">
  <?php topluluk();
    yaklasanlar($videolar);
    canli_karti() ?>
  </div>
</div>
<?php istatistikler($kanallar, $videolar);
        if ($videolar): ?>
<section class="panel">
  <div class="panel-ust"><h2>Son eklenen filmler</h2></div>
  <?php video_tablosu(array_slice($videolar, 0, 6), true) ?>
</section>
<?php endif;
    endif;
    if ($kanallar): ?><script src="assets/grafikler.js?v=<?= filemtime(KOK . '/assets/grafikler.js') ?>" defer></script>
<div class="alt-cubuk"><button type="button" data-palet-ac><?= ikon('ara') ?>Film, kanal ya da sayfa ara<kbd>Ctrl K</kbd></button><a class="dugme ana" href="index.php?s=analiz"><?= ikon('yildiz') ?>Yapılacaklar<?php if (!empty($oneri)): ?> <em><?= count($oneri) ?></em><?php endif ?></a></div><?php endif;
    alt();
}

/* ---------- Kanal ---------- */

function s_kanal(array $c): void
{
    $l = sorgu('SELECT * FROM videolar WHERE kanal_id=? ORDER BY sira DESC, id DESC', [$c['id']])->fetchAll();
    $say = array_count_values(array_column($l, 'durum'));
    $benim = $c['kullanici_id'] === ben()['id'];
    $sahip = $benim ? null : satir('SELECT ad FROM kullanicilar WHERE id=?', [$c['kullanici_id']]);
    $pay = !$benim && ekip_izler($c['id']); // Yönetici de olsa paylaşılan kanalı paylaşılmış olarak görür
    ust($c['ad'], $benim || $pay ? 'k' . $c['id'] : 'tum', $benim, $benim ? [] : ($pay ? [['Paylaşım', 'index.php?s=paylasim']] : [['Tüm kanallar', 'index.php?s=kanallar'], [$sahip['ad'], 'index.php?s=uye&id=' . $c['kullanici_id']]])); if ($benim) istek_serit($c) ?>
<div class="baslik">
  <div class="kimlik"><?= avatar($c) ?><div><h1><?= h($c['ad']) ?></h1><a href="<?= h($c['link']) ?>" target="_blank" rel="noopener"><?= h(rawurldecode(preg_replace('~^https?://(www\.)?~', '', $c['link']))) . ikon('dis') ?></a></div></div>
  <?php if ($pay): ?><div class="dugmeler"><span class="soluk"><?= h($sahip['ad']) ?> seninle paylaştı</span><a class="dugme" href="index.php?s=kapaklar&kanal=<?= $c['id'] ?>"><?= ikon('resim') ?>Kapaklar</a><a class="dugme ana" href="index.php?s=analiz&kanal=<?= $c['id'] ?>"><?= ikon('grafik') ?>Analiz</a></div><?php elseif (!$benim): ?><a class="dugme" href="index.php?s=uye&id=<?= $c['kullanici_id'] ?>"><?= ikon('kisi') ?><?= h($sahip['ad']) ?> kullanıcısının kanalı</a><?php else: ?>
  <div class="dugmeler"><?php tazele_dugme() ?><button data-ac="kanal-form"><?= ikon('kalem') ?>Düzenle</button><a class="dugme" href="index.php?s=toplu&kanal=<?= $c['id'] ?>"><?= ikon('yukle') ?>Toplu yükle</a><a class="dugme ana" href="index.php?s=video&kanal=<?= $c['id'] ?>"><?= ikon('arti') ?>Film ekle</a></div><?php endif ?>
</div>
<?php if ($c['notlar']): ?><p class="not"><?= nl2br(h($c['notlar'])) ?></p><?php endif;
    yt_uyari();
    if ($c['yt_hata']): ?><p class="bildirim b-hata"><?= h($c['yt_hata']) ?></p><?php endif;
    if ($benim) otomasyon_karti($c) ?>
<dl class="kutular">
  <?php kutu('goz', 'İzlenme', sayi($c['izlenme']), artis([$c], 'izlenme'));
    kutu('kisiler', 'Abone', sayi($c['abone']), artis([$c], 'abone'));
    kutu('video', 'Film', (string)count($l), '<p class="artis">' . ($say['yayinda'] ?? 0) . ' tanesi yayında</p>');
    kutu('depo', 'Depolama', boyut(array_sum(array_column($l, 'boyut'))), '<p class="artis">bu kanalın filmleri</p>'); ?>
</dl>
<?php if ($c['ort_sure'] !== null): ?><dl class="kutular uclu"><?php kutu('oynat', 'Ortalama izlenme', sure((int)$c['ort_sure']), '<p class="artis">videoların %' . sayi($c['ort_yuzde']) . ' kadarı</p>'); kutu('goz', 'İzlenme saati', sayi(intdiv((int)$c['dk_yil'], 60)), '<p class="artis">son 12 ay</p>'); kutu('goz', 'İzlenme saati', sayi(intdiv((int)$c['dk_ay'], 60)), '<p class="artis">son 28 gün</p>') ?></dl><?php endif;
    if ($benim) plan_seridi($c);
    kazanc_karti([$c], $benim);
    grafik([$c]) ?>
<section class="panel">
<?php if (!$l): ?>
  <div class="bos"><?= ikon('yukle') ?><h2>Bu kanalda henüz film yok</h2><p class="soluk">Dosyayı seçip başlığını yazman yeterli. Link ve açıklamayı sonra da ekleyebilirsin. YouTube'daki videoların kendiliğinden gelir.</p><?php if ($benim): ?><a class="dugme ana" href="index.php?s=video&kanal=<?= $c['id'] ?>"><?= ikon('arti') ?>Film ekle</a><?php endif ?></div>
<?php else: ?>
  <div class="panel-ust arac"><h2>Filmler</h2>
    <div class="secim" role="group" aria-label="Duruma göre göster">
      <button data-suz="" aria-pressed="true">Hepsi <small><?= count($l) ?></small></button><?php foreach (DURUMLAR as $a => $b) if (isset($say[$a])) echo "<button data-suz=\"$a\" aria-pressed=\"false\">$b <small>{$say[$a]}</small></button>" ?>
    </div>
    <label class="ara"><?= ikon('ara') ?><input type="search" id="ara" placeholder="Film ara" aria-label="Film ara"></label>
  </div>
  <?php video_tablosu($l) ?>
  <p class="soluk ic" id="sonuc-yok" role="status" hidden>Aramana uyan film yok.</p>
<?php endif ?>
</section>
<footer class="son">
  <p class="soluk"><?php if ($c['yt_zaman']): ?>Sayılar <?= date('d.m.Y H:i', strtotime($c['yt_zaman'])) ?> itibarıyla. YouTube abone sayısını yuvarlayarak verir.<?php endif ?></p>
  <?php if ($benim): ?><form method="post" data-onay="“<?= h($c['ad']) ?>” kanalı ve içindeki <?= count($l) ?> film bu panelden kalıcı olarak silinecek. YouTube'daki kanalın etkilenmez." data-onay-dugme="Kanalı sil">
    <?= csrf() ?><input type="hidden" name="islem" value="kanal_sil"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="sil">Kanalı sil</button>
  </form><?php surpriz_dugme($c); endif ?>
</footer>
<?php if ($benim) { kanal_dialog($c); otomasyon_dialoglari($c); if ($c['yt_yetki'] !== '') oto_dialog($c); }
    alt();
}

/* ---------- Video ---------- */

function yt_oynatici(array $v): void
{
    if ($y = yt_video_id($v['link'])) echo '<iframe class="yt" src="https://www.youtube-nocookie.com/embed/' . $y . '" title="' . h($v['baslik']) . '" allow="fullscreen; picture-in-picture; encrypted-media" allowfullscreen loading="lazy"></iframe>';
}
function yt_gonder_paneli(array $v): void
{
    $g = satir('SELECT * FROM yt_gonderim WHERE video_id=?', [$v['id']]);
    if ($v['link'] !== '') {
        if (!$g) return; ?>
    <section class="panel ic"><h2>YouTube'a gönderildi</h2>
      <p class="soluk"><?= $g['gizlilik'] === 'zamanla' ? 'Yayın zamanı: ' . date('d.m.Y H:i', strtotime($g['yayin'])) : ['public' => 'Herkese açık yayınlandı.', 'unlisted' => 'Yalnızca linki bilenler görebilir.', 'private' => 'Gizli yüklendi, yalnızca sen görebilirsin.'][$g['gizlilik']] ?></p>
      <?php if ($g['uyari']): ?><p class="bildirim b-hata"><?= h($g['uyari']) ?></p><?php endif ?>
      <a class="dugme" href="<?= h($v['link']) ?>" target="_blank" rel="noopener"><?= ikon('dis') ?>YouTube'da aç</a></section>
<?php   return;
    }
    if (!$v['dosya']) return;
    $k = satir('SELECT * FROM kanallar WHERE id=?', [$v['kanal_id']]);
    $yarim = $g && $g['oturum'] !== '' && $g['dosya'] === $v['dosya'];
    $sirada = $k['oto'] && $k['yt_yetki'] !== '' && $v['durum'] === 'hazir' && $v['yayin_tarihi'] && $v['oto_hata'] === ''; ?>
    <section class="panel ic" id="yt-panel" <?= $yarim ? 'data-yarim' : '' ?>><h2>YouTube'a gönder</h2>
    <?php if (!yt_gonderim_acik()): ?>
      <p class="soluk"><?= ben()['yonetici'] ? 'Filmi buradan tek tuşla YouTube\'a göndermek için bir kerelik kurulum gerekiyor.' : 'Yönetici kurulumu tamamlayınca filmi buradan YouTube\'a gönderebileceksin.' ?></p>
      <?php if (ben()['yonetici']): ?><a class="dugme" href="index.php?s=yardim-gonder">Resimli anlatımı aç</a><?php endif ?>
    <?php elseif ($k['yt_yetki'] === ''): ?>
      <p class="soluk"><?= h($k['ad']) ?> kanalının Google hesabıyla bir kere izin ver, sonra filmlerini buradan gönder.</p>
      <button form="yt-bagla-f"><?= ikon('dis') ?>YouTube hesabını bağla</button>
    <?php else: ?>
      <div id="yt-hazir"><p class="soluk"><?= $yarim ? 'Gönderim %' . floor($g['konum'] / max(1, $g['toplam']) * 100) . ' noktasında yarım kaldı.' : ($sirada ? 'Kendiliğinden gönderilecek. Yayın: ' . date('d.m.Y H:i', yayin_saati($k, $v['yayin_tarihi'])) . '. Beklemeden şimdi de gönderebilirsin.' : ($k['oto'] ? 'Yayın tarihi seçip durumu "Yayına hazır" yaparsan kendiliğinden gider.' : 'Başlık, açıklama, etiketler ve kapak buradan alınır.')) ?></p><?php if ($v['oto_hata']): ?><p class="bildirim b-hata"><?= h($v['oto_hata']) ?></p><?php endif ?>
        <div class="dugmeler"><button type="button" class="ana" <?= $yarim ? 'id="yt-devam"' : 'data-ac="yt-gonder"' ?>><?= $yarim ? 'Kaldığı yerden devam et' : 'YouTube\'a gönder' ?></button><?php if ($yarim): ?><button type="button" data-yt-iptal>Gönderimi iptal et</button><?php endif ?></div></div>
      <div id="yt-ilerleme" hidden><p class="yuk-ust"><b>YouTube'a gönderiliyor</b><b id="yt-yuzde">%0</b></p><progress id="yt-cubuk" max="100" value="0" aria-label="YouTube'a gönderme ilerlemesi"></progress>
        <p id="yt-bilgi" role="status"></p><div class="dugmeler"><button type="button" id="yt-tekrar" hidden>Tekrar dene</button><button type="button" data-yt-iptal>Gönderimi iptal et</button></div></div>
    <?php endif ?></section>
<?php }
function yt_gonder_dialog(array $v): void
{
    if (!$v['dosya'] || $v['link'] !== '' || !yt_gonderim_acik()) return; ?>
<form method="post" id="yt-bagla-f" hidden><?= csrf() ?><input type="hidden" name="islem" value="yt_bagla"><input type="hidden" name="id" value="<?= $v['kanal_id'] ?>"><input type="hidden" name="video" value="<?= $v['id'] ?>"></form>
<dialog id="yt-gonder"><form class="form" id="yt-form">
  <div><h2>YouTube'a gönder</h2><p class="soluk"><?= h($v['kanal_ad']) ?> kanalına, <?= boyut($v['boyut']) ?></p></div>
  <label>Kimler görebilsin?<select name="gizlilik" id="yt-gizlilik"><option value="private">Gizli, yalnızca ben</option><option value="unlisted">Liste dışı, linki bilenler</option><option value="public">Herkese açık, hemen yayınla</option><option value="zamanla">Herkese açık, ileri tarihte</option></select></label>
  <label id="yt-zaman" hidden>Yayın zamanı<input type="datetime-local" name="zaman" value="<?= h(($v['yayin_tarihi'] && $v['yayin_tarihi'] > date('Y-m-d') ? $v['yayin_tarihi'] : date('Y-m-d', time() + 86400)) . 'T18:00') ?>"></label>
  <label>Çocuklara özel mi?<select name="cocuk" required><option value="">Seç</option><option value="1">Evet, çocuklar için yapıldı</option><option value="0">Hayır</option></select><small>YouTube bunu her videoda soruyor. Çocuklar için olanlarda yorumlar kapanır.</small></label>
  <label>Kategori<select name="kategori"><?php foreach (YT_KATEGORILER as $a => $b): ?><option value="<?= $a ?>"><?= $b ?></option><?php endforeach ?></select></label>
  <label class="onay"><input type="checkbox" name="yapay"> Gerçekçi görünen yapay zekâ görüntüsü ya da sesi var</label>
  <label class="onay"><input type="checkbox" name="bildir" checked> Abonelere bildirim gitsin</label>
  <p class="hata" id="yt-hata" role="alert"></p>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana">Göndermeye başla</button></div>
</form></dialog>
<?php }
/** Yöneticinin başkasının filmine salt okunur bakışı. */
function s_video_izle(array $v): void
{
    ust($v['baslik'], ekip_izler($v['kanal_id']) ? 'k' . $v['kanal_id'] : 'tum', false, [...(ben()['yonetici'] ? [['Tüm kanallar', 'index.php?s=kanallar']] : []), [$v['kanal_ad'], 'index.php?s=kanal&id=' . $v['kanal_id']]]); ?>
<div class="baslik"><h1><?= h($v['baslik']) ?></h1><div class="dugmeler"><?= rozet($v['durum']) ?><?php if ($v['link']): ?><a class="dugme" href="<?= h($v['link']) ?>" target="_blank" rel="noopener"><?= ikon('dis') ?>YouTube'da aç</a><?php endif ?></div></div>
<?php if ($v['izlenme'] !== null): ?><dl class="kutular<?= isset($v['ort_sure']) ? '' : ' uclu' ?>"><?php kutu('goz', 'İzlenme', sayi($v['izlenme'])); kutu('begeni', 'Beğeni', sayi($v['begeni'])); kutu('yorum', 'Yorum', sayi($v['yorum'])); if (isset($v['ort_sure'])) kutu('oynat', 'Ortalama izlenme', sure((int)$v['ort_sure']), '<p class="artis">filmin %' . sayi($v['ort_yuzde']) . ' kadarı</p>') ?></dl><?php endif ?>
<div class="video-sayfa"><section class="panel">
  <?php if ($v['dosya'] && !(!ben()['yonetici'] && yalniz_izler($v['kanal_id']))): ?><video controls preload="metadata" src="index.php?s=medya&t=video&id=<?= $v['id'] ?>" poster="<?= h(kapak_url($v)) ?>"></video><?php elseif ($v['link']): yt_oynatici($v); else: ?><p class="soluk ic">Bu filmin dosyası henüz yüklenmemiş.</p><?php endif ?>
</section><section class="panel ic"><h2>Açıklama</h2><p class="soluk"><?= $v['aciklama'] === '' ? 'Açıklama yazılmamış.' : nl2br(h($v['aciklama'])) ?></p></section></div>
<?php if ($v['link'] === '') secenek_paneli($v); not_paneli($v); film_veri_paneli($v); ?>
<script src="assets/grafikler.js?v=<?= filemtime(KOK . '/assets/grafikler.js') ?>" defer></script>
<?php alt();
}

function s_video(): void
{
    if (isset($_GET['id'])) {
        $v = video_oku((int)$_GET['id']);
        $yard = $v['kullanici_id'] !== ben()['id'];
        if ($yard && (!ekip_yetkili($v['kanal_id'], 'yukle') || $v['link'] !== '' || $v['durum'] === 'yayinda')) { s_video_izle($v); return; }
    } else {
        $yard = !deger('SELECT 1 FROM kanallar WHERE id=? AND kullanici_id=?', [(int)($_GET['kanal'] ?? 0), ben()['id']]) && ekip_yetkili((int)($_GET['kanal'] ?? 0), 'yukle');
        $c = $yard ? satir('SELECT * FROM kanallar WHERE id=?', [(int)$_GET['kanal']]) : kanalim((int)($_GET['kanal'] ?? 0));
        $gun = is_string($_GET['gun'] ?? null) && preg_match('/^20\d\d-\d\d-\d\d$/', $_GET['gun']) ? $_GET['gun'] : '';
        $v = ['id' => 0, 'kanal_id' => $c['id'], 'kanal_ad' => $c['ad'], 'durum' => 'taslak', 'boyut' => 0, 'yuk_boyut' => 0, 'sure' => null, 'izlenme' => null,
            'sira' => 1 + (int)deger('SELECT MAX(sira) FROM videolar WHERE kanal_id=?', [$c['id']])]
            + ['yayin_tarihi' => $gun, 'kaynak_video' => null, 'dosya_silindi' => null]
            + array_fill_keys(['baslik', 'aciklama', 'etiketler', 'link', 'notlar', 'dosya', 'dosya_adi', 'kapak', 'yuk_ad'], '');
    }
    $kanallar = sorgu('SELECT id, ad FROM kanallar WHERE kullanici_id=? ORDER BY ad', [ben()['id']])->fetchAll();
    $seriler = sorgu('SELECT id, ad FROM seriler WHERE kanal_id=? ORDER BY ad', [$v['kanal_id']])->fetchAll();
    $url = 'index.php?s=medya&t=video&id=' . $v['id'] . '&v=' . substr($v['dosya'], 0, 8);
    $kapak = kapak_url($v);
    ust($v['baslik'] ?: 'Film ekle', $yard ? 'ekip' : 'k' . $v['kanal_id'], false, $yard ? [['Ekip işlerim', 'index.php?s=ekip']] : [[$v['kanal_ad'], 'index.php?s=kanal&id=' . $v['kanal_id']]]); ?>
<form id="video-form" autocomplete="off">
<input type="hidden" name="id" value="<?= $v['id'] ?>">
<div class="baslik yapisik">
  <h1 id="sayfa-baslik"><?= $v['id'] ? h($v['baslik']) : 'Film ekle' ?></h1>
  <div class="dugmeler"><span id="kayit-durum" role="status"></span><button class="ana">Kaydet</button></div>
</div>
<?php if ($v['izlenme'] !== null): ?>
<dl class="kutular<?= isset($v['ort_sure']) ? '' : ' uclu' ?>"><?php kutu('goz', 'İzlenme', sayi($v['izlenme'])); kutu('begeni', 'Beğeni', sayi($v['begeni'])); kutu('yorum', 'Yorum', sayi($v['yorum'])); if (isset($v['ort_sure'])) kutu('oynat', 'Ortalama izlenme', sure((int)$v['ort_sure']), '<p class="artis">filmin %' . sayi($v['ort_yuzde']) . ' kadarı</p>') ?></dl>
<?php endif ?>
<div class="video-sayfa" id="video" data-id="<?= $v['id'] ?>">
  <div class="sutun">
    <section class="panel form ic">
      <h2>Bilgiler</h2>
      <label>Başlık<input name="baslik" value="<?= h($v['baslik']) ?>" maxlength="200" data-sinir="100" required></label>
      <label>Açıklama<textarea name="aciklama" rows="8" maxlength="5000" data-sinir="5000"><?= h($v['aciklama']) ?></textarea></label>
      <label>Etiketler<input name="etiketler" value="<?= h($v['etiketler']) ?>" placeholder="çizgi film, orman, macera" maxlength="500"><small>Virgülle ayır</small></label>
    </section>
    <section class="panel form ic">
      <h2>Yayın</h2>
      <?php if ($yard): ?><input type="hidden" name="link" value=""><input type="hidden" name="durum" value="<?= $v['durum'] ?>"><input type="hidden" name="kanal_id" value="<?= $v['kanal_id'] ?>"><input type="hidden" name="sira" value="<?= $v['sira'] ?>">
      <label>Yayın tarihi önerin<input type="date" name="yayin_tarihi" value="<?= h($v['yayin_tarihi']) ?>"><small>Yayınlamayı kanal sahibi yapar</small></label>
      <?php else: ?>
      <label>YouTube video linki<input name="link" value="<?= h($v['link']) ?>" placeholder="https://youtu.be/..." maxlength="300"><small>İzlenme, beğeni ve yorum sayıları bu linkten gelir</small></label>
      <div class="ikili">
        <label>Durum<select name="durum"><?php foreach (DURUMLAR as $a => $b): ?><option value="<?= $a ?>" <?= $a === $v['durum'] ? 'selected' : '' ?>><?= $b ?></option><?php endforeach ?></select></label>
        <label>Yayın tarihi<input type="date" name="yayin_tarihi" value="<?= h($v['yayin_tarihi']) ?>"></label>
        <label>Kanal<select name="kanal_id"><?php foreach ($kanallar as $c): ?><option value="<?= $c['id'] ?>" <?= $c['id'] === $v['kanal_id'] ? 'selected' : '' ?>><?= h($c['ad']) ?></option><?php endforeach ?></select></label>
        <label>Film no<input type="number" name="sira" min="1" max="99999" value="<?= $v['sira'] ?>"></label>
        <?php if ($seriler): ?><label>Seri<select name="seri_id"><option value="0">Seride değil</option><?php foreach ($seriler as $x): ?><option value="<?= $x['id'] ?>" <?= $x['id'] === ($v['seri_id'] ?? null) ? 'selected' : '' ?>><?= h($x['ad']) ?></option><?php endforeach ?></select></label>
        <label>Bölüm no<input type="number" name="bolum" min="1" max="9999" value="<?= $v['bolum'] ?? '' ?>" placeholder="Kendiliğinden"></label><?php endif ?>
      </div>
      <?php endif ?>
      <label>Notlar<textarea name="notlar" rows="3" maxlength="5000"><?= h($v['notlar']) ?></textarea><small><?= $yard ? 'Kanal sahibi de görür' : 'Yalnızca sen ve ekibin görür' ?></small></label>
    </section>
  </div>
  <div class="sutun">
    <section class="panel">
      <?php if ($v['dosya']): ?><video controls preload="metadata" src="<?= h($url) ?>" <?= $kapak ? 'poster="' . h($kapak) . '"' : '' ?>></video><?php else: yt_oynatici($v); endif ?>
      <div class="ic">
        <h2>Video dosyası</h2>
        <?php if ($v['dosya']): ?><div class="dosya-satir"><p><b><?= h($v['dosya_adi']) ?></b><small><?= boyut($v['boyut']) ?><?= $v['sure'] ? ', ' . sure($v['sure']) : '' ?></small></p><a class="dugme" href="<?= h($url) ?>&indir=1"><?= ikon('indir') ?>İndir</a></div><?php endif ?>
        <div class="birak<?= $v['dosya'] ? ' kucuk' : '' ?>" id="birak">
          <div id="sec">
            <?php if ($v['yuk_boyut']): ?><?= ikon('yukle') ?><h3>Yükleme yarım kaldı</h3><p><?= h($v['yuk_ad']) ?> dosyasını tekrar seç, kaldığı yerden devam etsin.</p>
            <?php elseif (!empty($v['dosya_silindi'])): ?><p>Film YouTube'da yayında olduğu için dosyası <?= date('d.m.Y', strtotime($v['dosya_silindi'])) ?> günü depodan silindi.</p>
            <?php elseif ($v['dosya']): ?><p>Yeni sürümü yüklersen eskisinin yerine geçer.</p>
            <?php else: ?><?= ikon('yukle') ?><h3>Videoyu buraya sürükle</h3><p>MP4, MOV, MKV, WEBM ya da AVI. 3 GB ve üstü olabilir.</p><?php endif ?>
            <input type="file" id="dosya" accept=".mp4,.m4v,.mov,.mkv,.webm,.avi" class="gizli"><label for="dosya" class="dugme"><?= $v['dosya'] ? 'Dosyayı değiştir' : 'Dosya seç' ?></label>
          </div>
          <div id="ilerleme" hidden>
            <p class="yuk-ust"><b id="yuk-ad"></b><b id="yuzde">%0</b></p>
            <progress id="cubuk" max="100" value="0" aria-label="Yükleme ilerlemesi"></progress>
            <p id="yuk-bilgi" role="status"></p>
            <div class="dugmeler"><button type="button" id="duraklat">Duraklat</button><button type="button" id="iptal">Yüklemeyi iptal et</button></div>
          </div>
        </div>
      </div>
    </section>
    <?php if ($v['id'] && $v['durum'] !== 'yayinda' && $v['link'] === ''): $hz = hazirlik($v); ?><section class="panel ic"><div class="hazir-ust"><?= halka((int)round(array_sum($hz) / count($hz) * 100)) ?><h2>Yayına hazırlık</h2></div><ul class="hazir-liste"><?php foreach ($hz as $a => $t): ?><li class="<?= $t ? 'tamam' : '' ?>"><?= $t ? ikon('onay') : '<i></i>' ?><?= HAZIRLIK[$a] ?></li><?php endforeach ?></ul></section><?php endif ?>
    <?php if ($v['id'] && !$yard && (panelden_yayin() || $v['link'] !== '' || deger("SELECT 1 FROM yt_gonderim WHERE video_id=? AND oturum<>''", [$v['id']]))) yt_gonder_paneli($v); elseif ($v['id'] && !$yard) paket_paneli($v) ?>
    <section class="panel ic">
      <h2>Kapak</h2>
      <span class="kare buyuk"><?= ikon('video') ?><img id="kapak" src="<?= h($kapak) ?>" alt="Kapak görseli" <?= $kapak ? '' : 'hidden' ?>></span>
      <div class="dosya-satir"><p class="soluk">Videodan otomatik alınır.</p><span><input type="file" id="kapak-dosya" accept="image/*" class="gizli"><label for="kapak-dosya" class="dugme">Kendi kapağını seç</label></span></div>
    </section>
  </div>
</div>
<?php secenek_paneli($v) ?>
<div id="kayit-cubuk" hidden><span>Kaydedilmemiş değişiklik var</span><button class="ana">Kaydet</button></div>
</form>
<?php if ($v['id'] && $v['durum'] !== 'yayinda' && $v['link'] === '') klip_paneli($v);
    if ($v['id']) not_paneli($v);
    if ($v['id'] && !$yard): yaris_paneli($v); film_veri_paneli($v); tutma_paneli($v); ceviri_paneli($v); yt_gonder_dialog($v); ?>
<script src="assets/grafikler.js?v=<?= filemtime(KOK . '/assets/grafikler.js') ?>" defer></script>
<footer class="son"><p class="soluk">Silersen dosya da gider, YouTube'daki video kalır.</p>
<form method="post" class="tehlike" data-onay="“<?= h($v['baslik']) ?>” ve dosyası bu panelden kalıcı olarak silinecek. YouTube'daki video etkilenmez." data-onay-dugme="Filmi sil">
  <?= csrf() ?><input type="hidden" name="islem" value="video_sil"><input type="hidden" name="id" value="<?= $v['id'] ?>"><button class="sil">Filmi sil</button>
</form></footer>
<?php endif;
    alt();
}

/* ---------- Hesap ve yönetim ---------- */

function s_hesap(): void
{
    $k = ben();
    ust('Hesabım', 'hesap'); ?>
<div class="baslik"><h1>Hesabım</h1></div>
<section class="panel form ic dar"><h2>Panel rengi</h2><div class="renkler" role="group" aria-label="Panel rengi"><?php foreach (['mercan' => 'Mercan', 'mavi' => 'Mavi', 'yesil' => 'Yeşil', 'mor' => 'Mor', 'zeytin' => 'Zeytin'] as $a => $b): ?><button type="button" data-renk-sec="<?= $a ?>" aria-pressed="false"><i data-renk="<?= $a ?>"></i><?= $b ?></button><?php endforeach ?></div></section>
<form method="post" class="panel form ic dar"><?= csrf() ?>
  <h2>Bilgilerin</h2>
  <label>Ad<input name="ad" value="<?= h($k['ad']) ?>" maxlength="80" required></label>
  <label>E-posta<input value="<?= h($k['eposta']) ?>" autocomplete="username" disabled></label>
  <hr>
  <h2>Şifreni değiştir</h2>
  <label>Mevcut şifre<input type="password" name="eski" autocomplete="current-password"></label>
  <label>Yeni şifre<input type="password" name="yeni" minlength="8" autocomplete="new-password"><small>Değiştirmeyeceksen boş bırak</small></label>
  <div class="dugmeler sag"><button class="ana" name="islem" value="hesap">Kaydet</button></div>
</form>
<?php hesap_guvenlik($k); cihaz_karti() ?>
<?php if ($k['baslangic']): ?><form method="post"><?= csrf() ?><button name="islem" value="baslangic_goster">Başlangıç adımlarını yeniden göster</button></form><?php endif ?>
<form method="post"><?= csrf() ?><button name="islem" value="cikis"><?= ikon('cikis') ?>Çıkış yap</button></form>
<?php alt();
}

function s_kullanicilar(): void
{
    $l = sorgu('SELECT u.*, (SELECT COUNT(*) FROM kanallar k WHERE k.kullanici_id=u.id) kanal,
        (SELECT COUNT(*) FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=u.id) video FROM kullanicilar u ORDER BY u.id')->fetchAll();
    ust('Yönetim', 'kullanicilar'); ?>
<div class="baslik"><h1>Yönetim</h1><a class="dugme" href="index.php?s=kur&adim=kanal"><?= ikon('goz') ?>Yeni üye ekranını gör</a><a class="dugme mobil" href="index.php?s=kanallar"><?= ikon('liste') ?>Tüm kanallar</a><button class="ana" data-ac="k-yeni"><?= ikon('arti') ?>Kullanıcı ekle</button></div>
<section class="panel">
<div class="panel-ust"><h2>Kullanıcılar</h2></div>
<div class="tablo"><table>
  <thead><tr><th scope="col">Kullanıcı</th><th scope="col" class="d-durum">Durum</th><th scope="col" class="s d-ek">Kanal</th><th scope="col" class="s d-ek">Film</th><th scope="col" class="s d-ek">Depolama</th><th scope="col" class="d-is"><span class="gizli">İşlemler</span></th></tr></thead>
  <tbody>
<?php foreach ($l as $u): $kendim = $u['id'] === ben()['id']; ?>
  <tr>
    <td><div class="v"><?= avatar($u) ?><div><a class="ad" href="index.php?s=uye&id=<?= $u['id'] ?>"><?= h($u['ad']) ?></a><p class="soluk"><?= h($u['eposta']) ?></p></div></div></td>
    <td class="d-durum"><span class="rozet <?= $u['yonetici'] ? 'hazir' : ($u['aktif'] ? 'yayinda' : 'taslak') ?>"><?= $u['yonetici'] ? 'Yönetici' : ($u['aktif'] ? 'Üye' : 'Kapalı') ?></span></td>
    <td class="s d-ek"><?= $u['kanal'] ?></td><td class="s d-ek"><?= $u['video'] ?></td>
    <td class="s d-ek"><?= boyut(kullanim($u['id'])) ?> / <?= $u['kota_gb'] ? $u['kota_gb'] . ' GB' : 'sınırsız' ?></td>
    <td class="d-is"><div><a class="dugme" href="index.php?s=uye&id=<?= $u['id'] ?>">Kanallarını gör</a><button data-ac="k-<?= $u['id'] ?>">Düzenle</button></div></td>
  </tr>
<?php endforeach ?>
  </tbody>
</table></div></section>
<form method="post" class="ayarlar" id="youtube" autocomplete="off"><?= csrf() ?>
  <section class="panel form ic">
    <h2>YouTube bağlantısı</h2>
    <label>YouTube API anahtarı<input type="password" name="yt_anahtar" maxlength="200" autocomplete="new-password" placeholder="<?= sistem('yt_anahtar') !== '' ? 'Kayıtlı, değiştirmek için yenisini yapıştır' : 'Anahtarı buraya yapıştır' ?>"><small>Bütün kullanıcıların kanalları için tek anahtar yeter</small></label>
    <a class="dugme" href="index.php?s=yardim"><?= ikon('video') ?>Resimli anlatım: anahtar nasıl alınır?</a>
    <a class="dugme" href="index.php?s=yardim-gonder"><?= ikon('yukle') ?>YouTube hesabı bağlamayı kur</a>
  </section>
  <section class="panel form ic">
    <h2>Üyelik</h2>
    <label class="onay"><input type="checkbox" name="kayit_acik" <?= sistem('kayit_acik') === '1' ? 'checked' : '' ?>> İsteyen kendisi üye olabilsin</label>
    <label class="onay"><input type="checkbox" name="panelden_yayin" <?= panelden_yayin() ? 'checked' : '' ?>> Filmler panelden YouTube'a gönderilebilsin</label>
    <label>Yeni üyenin depolama kotası (GB)<input type="number" name="varsayilan_kota" min="0" max="100000" value="<?= h(sistem('varsayilan_kota', '30')) ?>"><small>0 yazarsan sınırsız olur</small></label>
  </section>
  <div class="dugmeler sag"><button class="ana" name="islem" value="sistem_ayar">Ayarları kaydet</button></div>
</form>
<?php yonetim_iletisim() ?>
<?php foreach ($l as $u): $kendim = $u['id'] === ben()['id']; ?>
<dialog id="k-<?= $u['id'] ?>">
  <form method="post" class="form" id="kf-<?= $u['id'] ?>"><?= csrf() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
    <div><h2><?= h($u['ad']) ?></h2><p class="soluk"><?= h($u['eposta']) ?></p></div>
    <label>Ad<input name="ad" value="<?= h($u['ad']) ?>" maxlength="80" required></label>
    <label>Depolama kotası (GB)<input type="number" name="kota" min="0" max="100000" value="<?= $u['kota_gb'] ?>"><small>0 yazarsan sınırsız olur</small></label>
    <label>Yeni şifre<input type="password" name="sifre" minlength="8" autocomplete="new-password"><small>Değiştirmeyeceksen boş bırak</small></label>
    <?php if (!$kendim): ?><label class="onay"><input type="checkbox" name="aktif" <?= $u['aktif'] ? 'checked' : '' ?>> Giriş yapabilsin</label><?php endif ?>
    <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="kullanici_duzenle">Kaydet</button></div>
  </form>
  <?php if (!$kendim): ?><hr>
  <?php if (iki_var($u)): ?><form method="post" data-onay="<?= h($u['ad']) ?> bir sonraki girişinde doğrulamayı yeniden kuracak. Bunu yalnızca telefonunu kaybettiğinden eminsen yap." data-onay-dugme="Doğrulamayı sıfırla"><?= csrf() ?><input type="hidden" name="islem" value="iki_sifirla"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button>Giriş doğrulamasını sıfırla</button></form><?php endif ?>
  <form method="post" data-onay="<?= h($u['ad']) ?> ve <?= $u['video'] ?> videosu kalıcı olarak silinecek. Geri alınamaz." data-onay-dugme="Kullanıcıyı sil"><?= csrf() ?><input type="hidden" name="islem" value="kullanici_sil"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="sil">Kullanıcıyı sil</button></form>
  <?php endif ?>
</dialog>
<?php endforeach ?>
<dialog id="k-yeni" <?= eski('kullanici_ekle', 'eposta') !== '' ? 'data-hemen' : '' ?>>
  <form method="post" class="form"><?= csrf() ?>
    <h2>Kullanıcı ekle</h2>
    <label>Ad<input name="ad" value="<?= eski('kullanici_ekle', 'ad') ?>" maxlength="80" required autofocus></label>
    <label>E-posta<input type="email" name="eposta" value="<?= eski('kullanici_ekle', 'eposta') ?>" autocomplete="off" required></label>
    <label>Şifre<input type="password" name="sifre" minlength="8" autocomplete="new-password" required><small>En az 8 karakter. Kullanıcı sonra değiştirebilir.</small></label>
    <label>Depolama kotası (GB)<input type="number" name="kota" min="0" max="100000" value="<?= h(sistem('varsayilan_kota', '30')) ?>"><small>0 yazarsan sınırsız olur</small></label>
    <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="kullanici_ekle">Kullanıcıyı ekle</button></div>
  </form>
</dialog>
<?php alt();
}

/** Hızlı arama penceresinin listesi. */
function s_ara(): never
{
    $l = [];
    foreach (sorgu('SELECT * FROM kanallar WHERE kullanici_id=? ORDER BY ad', [ben()['id']]) as $c) $l[] = ['g' => 'Kanallar', 'ad' => $c['ad'], 'alt' => $c['abone'] === null ? '' : sayi($c['abone']) . ' abone', 'u' => 'index.php?s=kanal&id=' . $c['id'], 'k' => $c['yt_resim']];
    foreach (sorgu('SELECT v.*, k.ad kanal_ad FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? ORDER BY v.id DESC LIMIT 1000', [ben()['id']]) as $v) $l[] = ['g' => 'Filmler', 'ad' => $v['baslik'], 'alt' => $v['kanal_ad'], 'u' => 'index.php?s=video&id=' . $v['id'], 'k' => kapak_url($v)];
    $l[] = ['g' => 'Sayfalar', 'ad' => 'Kapaklar', 'alt' => '', 'u' => 'index.php?s=kapaklar', 'k' => ''];
    $l[] = ['g' => 'Sayfalar', 'ad' => 'Film panosu', 'alt' => '', 'u' => 'index.php?s=pano', 'k' => ''];
    $l[] = ['g' => 'Sayfalar', 'ad' => 'Claude bağlantısı', 'alt' => '', 'u' => 'index.php?s=claude', 'k' => ''];
    $l[] = ['g' => 'Sayfalar', 'ad' => 'Kanal ekle', 'alt' => '', 'u' => 'index.php?s=kanal-ekle', 'k' => ''];
    if (ben()['yonetici']) $l[] = ['g' => 'Sayfalar', 'ad' => 'Yönetim', 'alt' => '', 'u' => 'index.php?s=kullanicilar', 'k' => ''];
    $l[] = ['g' => 'Sayfalar', 'ad' => 'Hesabım', 'alt' => '', 'u' => 'index.php?s=hesap', 'k' => ''];
    json($l);
}

/* ---------- YouTube bağlantısı rehberi ---------- */

/** Google ekranını temsil eden sade çizim. $ic yalnızca aşağıdaki sabit parçalardan oluşur. */
function ekran(string $ic, string $adres = 'console.cloud.google.com'): string
{
    return '<div class="ekran" aria-hidden="true"><div class="ekran-ust"><i></i><i></i><i></i><span>' . $adres . '</span></div><div class="ekran-ic">' . $ic . '</div></div>';
}
function s_yardim_gonder(): void
{
    $dis = fn(string $u, string $ad) => '<a class="dugme" href="' . $u . '" target="_blank" rel="noopener">' . $ad . ikon('dis') . '</a>';
    $adres = yt_donus_adresi();
    $adimlar = [
        ['YouTube Analytics API\'yi aç', 'Üstte <b>film-deposu</b> projesinin seçili olduğuna bak ve <b>Etkinleştir</b>\'e (Enable) bas. İzlenme saati ve ortalama izlenme buradan gelir.',
            $dis('https://console.cloud.google.com/apis/library/youtubeanalytics.googleapis.com', 'YouTube Analytics API sayfası'),
            '<div class="e-bar"><b>☰</b><span class="e-kutu">film-deposu ▾</span></div><div class="e-urun"><span class="e-logo"></span><div><b>YouTube Analytics API</b><small>Google</small><span class="e-dugme bas"><em>1</em>Etkinleştir</span></div></div>'],
        ['İzin ekranını hazırla', 'Üstte <b>film-deposu</b> projesinin seçili olduğuna bak ve <b>Başlayın</b>\'a (Get started) bas. Uygulama adına <b>Film Deposu</b> yaz, e-postanı seç. Kitle sorusunda <b>Harici</b>\'yi (External) işaretle ve bitir.',
            $dis('https://console.cloud.google.com/auth/overview', 'İzin ekranı sayfası'),
            '<div class="e-kart"><small>Uygulama adı</small><span class="e-alan bas"><em>1</em>Film Deposu</span><small>Kitle</small><span class="e-sec">Dahili</span><span class="e-sec dolu bas"><em>2</em>Harici</span><span class="e-dugme bas"><em>3</em>Oluştur</span></div>'],
        ['Uygulamayı yayınla', '<b>Kitle</b> (Audience) sayfasında <b>Uygulamayı yayınla</b>\'ya (Publish app) bas. Bunu atlarsan Google izni 7 günde bir keser ve kanalları her hafta yeniden bağlaman gerekir.',
            $dis('https://console.cloud.google.com/auth/audience', 'Kitle sayfası'),
            '<div class="e-kart"><small>Yayınlanma durumu</small><b>Test</b><span class="e-dugme bas"><em>1</em>Uygulamayı yayınla</span></div>'],
        ['İstemci oluştur', '<b>İstemci oluştur</b>\'a (Create client) bas, türünü <b>Web uygulaması</b> seç. <b>Yetkilendirilen yönlendirme URI\'leri</b> bölümüne aşağıdaki adresi aynen yapıştır ve <b>Oluştur</b>\'a bas.<span class="kopyala"><code>' . h($adres) . '</code><button type="button" data-kopya="' . h($adres) . '">Kopyala</button></span>',
            $dis('https://console.cloud.google.com/auth/clients', 'İstemciler sayfası'),
            '<div class="e-kart"><small>Uygulama türü</small><span class="e-alan bas"><em>1</em>Web uygulaması</span><small>Yetkilendirilen yönlendirme URI\'leri</small><span class="e-alan bas"><em>2</em>' . h($adres) . '</span><span class="e-dugme bas"><em>3</em>Oluştur</span></div>'],
    ];
    ust('YouTube hesabı bağlama', 'kullanicilar', false, [['Yönetim', 'index.php?s=kullanicilar']]); ?>
<div class="karsilama"><div><h1>YouTube hesabı bağlama</h1><p class="soluk">İzlenme saatleri gelsin ve filmler panelden YouTube'a gitsin diye bir kere yapılır. Önce <a href="index.php?s=yardim">API anahtarını</a> almış olman gerekir.</p></div>
<?php if (yt_gonderim_acik()): ?><span class="rozet yayinda">Kurulu</span><?php endif ?></div>
<ol class="adimlar">
<?php foreach ($adimlar as $i => [$ad, $metin, $dugme, $cizim]): ?>
  <li class="panel"><div class="adim-yazi"><span class="adim-no"><?= $i + 1 ?></span><h2><?= $ad ?></h2><p><?= $metin ?></p><?= $dugme ?></div><?= ekran($cizim) ?></li>
<?php endforeach ?>
  <li class="panel son-adim"><div class="adim-yazi"><span class="adim-no">5</span><h2>Buraya yapıştır</h2><p>Google'ın verdiği iki bilgiyi gir. Gizli anahtar burada şifreli saklanır, kimseyle paylaşma.</p></div>
    <form method="post" class="form" autocomplete="off"><?= csrf() ?>
      <label>İstemci kimliği<input name="yt_istemci" maxlength="200" placeholder="...apps.googleusercontent.com" value="<?= h(sistem('yt_istemci')) ?>" required></label>
      <label>İstemci gizli anahtarı<input type="password" name="yt_gizli" maxlength="200" autocomplete="new-password" placeholder="GOCSPX-..." required></label>
      <button class="ana" name="islem" value="yt_istemci">Kaydet</button>
    </form></li>
</ol>
<section class="panel ic takilirsan"><h2>Sonra ne olacak?</h2>
  <dl><dt>Kanalı bağla</dt><dd>Kanal sayfasında Düzenle'ye basıp "YouTube hesabını bağla"yı seç. Kanalın sahibi olan Google hesabıyla giriş yap ve bütün izinleri işaretle.</dd>
  <dt>"Google bu uygulamayı doğrulamadı" uyarısı</dt><dd>Uygulama sana ait olduğu için normaldir. Gelişmiş'e (Advanced), sonra "Film Deposu uygulamasına git"e bas.</dd>
  <dt>"redirect_uri_mismatch" hatası</dt><dd>4. adımdaki adres eksik ya da farklı yapıştırılmıştır.</dd></dl>
  <p class="soluk">Resimler sadeleştirilmiş çizimdir. Google ekranlarının yeri ve adı biraz farklı olabilir.</p></section>
<?php alt();
}
function s_yardim(): void
{
    $dis = fn(string $u, string $ad) => '<a class="dugme" href="' . $u . '" target="_blank" rel="noopener">' . $ad . ikon('dis') . '</a>';
    $adimlar = [
        ['Google\'da proje aç', 'Gmail hesabınla giriş yap. Sol üstteki proje kutusuna tıkla, <b>Yeni proje</b> (New project) de. Adına <b>film-deposu</b> yaz ve <b>Oluştur</b>\'a (Create) bas. Sonra aynı kutudan bu projeyi seç.',
            $dis('https://console.cloud.google.com/projectcreate', 'Proje açma sayfası'),
            '<div class="e-bar"><b>☰</b><span class="e-kutu bas"><em>1</em>Proje seç ▾</span></div><div class="e-kart"><b>Yeni proje</b><small>Proje adı</small><span class="e-alan bas"><em>2</em>film-deposu</span><span class="e-dugme bas"><em>3</em>Oluştur</span></div>'],
        ['YouTube Data API v3\'ü aç', 'Üstte <b>film-deposu</b> projesinin seçili olduğuna bak. Sonra mavi <b>Etkinleştir</b> (Enable) düğmesine bas ve sayfanın değişmesini bekle.',
            $dis('https://console.cloud.google.com/apis/library/youtube.googleapis.com', 'YouTube Data API sayfası'),
            '<div class="e-bar"><b>☰</b><span class="e-kutu">film-deposu ▾</span></div><div class="e-urun"><span class="e-logo"></span><div><b>YouTube Data API v3</b><small>Google</small><span class="e-dugme bas"><em>1</em>Etkinleştir</span></div></div>'],
        ['API anahtarını oluştur', 'Üstteki <b>Kimlik bilgisi oluştur</b> (Create credentials) düğmesine bas ve açılan listeden <b>API anahtarı</b> (API key) seçeneğini seç.',
            $dis('https://console.cloud.google.com/apis/credentials', 'Kimlik bilgileri sayfası'),
            '<div class="e-bar"><b>Kimlik bilgileri</b><span class="e-dugme bas"><em>1</em>+ Kimlik bilgisi oluştur</span></div><div class="e-menu"><span class="bas"><em>2</em>API anahtarı</span><span>OAuth istemci kimliği</span><span>Hizmet hesabı</span></div>'],
        ['Anahtarı YouTube ile sınırla', '<b>API kısıtlamaları</b> (API restrictions) bölümünde <b>Anahtarı kısıtla</b>\'yı (Restrict key) seç, listeden yalnızca <b>YouTube Data API v3</b>\'ü işaretle ve kaydet. <b>Uygulama kısıtlamaları</b> bölümünü <b>Yok</b> (None) bırak.', '',
            '<div class="e-kart"><small>Uygulama kısıtlamaları</small><span class="e-sec dolu">Yok</span><small>API kısıtlamaları</small><span class="e-sec">Anahtarı kısıtlama</span><span class="e-sec dolu bas"><em>1</em>Anahtarı kısıtla</span><span class="e-sec kare-s dolu bas"><em>2</em>YouTube Data API v3</span><span class="e-dugme bas"><em>3</em>Kaydet</span></div>'],
        ['Anahtarı kopyala', '<b>AIza</b> ile başlayan uzun yazının yanındaki kopyala simgesine bas. Bu anahtarı kimseyle paylaşma.', '',
            '<div class="e-kart"><b>API anahtarı oluşturuldu</b><small>API anahtarın</small><span class="e-alan">AIza••••••••••••••••<span class="e-kopya bas"><em>1</em>⧉</span></span></div>'],
    ];
    ust('YouTube bağlantısı', 'kullanicilar', false, [['Yönetim', 'index.php?s=kullanicilar']]); ?>
<div class="karsilama"><div><h1>YouTube bağlantısı</h1><p class="soluk">Abone ve izlenme sayıları için Google'dan ücretsiz bir anahtar alacaksın. Bir kere yapman yeterli.</p></div>
<?php if (sistem('yt_anahtar') !== ''): ?><span class="rozet yayinda">Anahtar kayıtlı</span><?php endif ?></div>
<ol class="adimlar">
<?php foreach ($adimlar as $i => [$ad, $metin, $dugme, $cizim]): ?>
  <li class="panel"><div class="adim-yazi"><span class="adim-no"><?= $i + 1 ?></span><h2><?= $ad ?></h2><p><?= $metin ?></p><?= $dugme ?></div><?= ekran($cizim) ?></li>
<?php endforeach ?>
  <li class="panel son-adim"><div class="adim-yazi"><span class="adim-no">6</span><h2>Buraya yapıştır</h2><p>Panel anahtarı hemen dener ve çalışıp çalışmadığını söyler.</p></div>
    <form method="post" class="form" autocomplete="off"><?= csrf() ?>
      <label>YouTube API anahtarı<input type="password" name="yt_anahtar" maxlength="200" autocomplete="new-password" placeholder="AIza..." required></label>
      <button class="ana" name="islem" value="yt_anahtar">Kaydet ve dene</button>
    </form></li>
</ol>
<section class="panel ic takilirsan"><h2>Takılırsan</h2>
  <dl><dt>"Anahtar kabul edilmedi"</dt><dd>Anahtar eksik kopyalanmıştır ya da 4. adımda YouTube Data API v3 seçilmemiştir.</dd>
  <dt>"YouTube Data API v3 açılmamış"</dt><dd>2. adım atlanmıştır ya da başka bir projede yapılmıştır. Üstteki proje adına bak.</dd>
  <dt>Kanal sayıları gelmiyor</dt><dd>Kanal linkini https://www.youtube.com/@kanaladi biçiminde gir.</dd></dl>
  <p class="soluk">Resimler sadeleştirilmiş çizimdir. Google ekranlarının yeri ve adı biraz farklı olabilir.</p></section>
<?php alt();
}
