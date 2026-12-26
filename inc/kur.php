<?php
// Yeni üyenin kurulum ekranı: kanalı bul, bağla, filmler gelsin, bildirimleri aç.
declare(strict_types=1);

const KUR_ADIM = ['guvenlik' => 'Güvenlik', 'kanal' => 'Kanal', 'bagla' => 'Bağlantı', 'film' => 'Filmler', 'bitti' => 'Hazır'];
function kur_cizgisi(string $simdi): void
{
    $s = array_search($simdi, array_keys(KUR_ADIM), true); ?>
<ol class="kur-cizgi" aria-label="Kurulum adımları"><?php foreach (array_values(KUR_ADIM) as $i => $ad): ?><li class="<?= $i < $s ? 'tamam' : ($i === $s ? 'simdi' : '') ?>" <?= $i === $s ? 'aria-current="step"' : '' ?>><i></i><span><?= $ad ?></span></li><?php endforeach ?></ol>
<?php }

/** Kanal linki, @ad, kanal adı ya da kanaldaki bir videonun linkinden kanalı bulur. */
function yt_kanal_bul(string $g): array
{
    if (sistem('yt_anahtar') === '') throw new Hata('Yönetici YouTube bağlantısını henüz kurmamış. Biraz sonra tekrar dene.');
    $g = trim($g);
    if ($g === '') throw new Hata('Kanal linkini yapıştır.');
    $p = null;
    if (preg_match('~^@?[\p{L}\p{N}._\-]{3,60}$~u', $g) && !str_contains($g, '.com')) $p = ['forHandle' => '@' . ltrim($g, '@')];
    else {
        $l = youtube_link($g, true);
        $yol = rawurldecode((string)parse_url($l, PHP_URL_PATH));
        if (preg_match('~/channel/(UC[\w-]{22})~', $yol, $m)) $p = ['id' => $m[1]];
        elseif (preg_match('~/@([^/]+)~u', $yol, $m)) $p = ['forHandle' => '@' . $m[1]];
        elseif (preg_match('~/user/([^/]+)~u', $yol, $m)) $p = ['forUsername' => $m[1]];
        elseif (($v = yt_video_id($l)) !== '' && ($o = yt_istek('videos', ['part' => 'snippet', 'id' => $v])) && !empty($o[0]['snippet']['channelId'])) $p = ['id' => $o[0]['snippet']['channelId']];
        elseif (preg_match('~/(?:c/)?([^/]+)/?$~u', $yol, $m)) $p = ['forHandle' => '@' . $m[1]];
    }
    $k = $p ? (yt_istek('channels', ['part' => 'snippet,statistics'] + $p)[0] ?? null) : null;
    if (!$k) throw new Hata('Bu linkte kanal bulamadım. YouTube\'da kanalını açıp adres çubuğundaki linki yapıştır.');
    $r = (string)($k['snippet']['thumbnails']['medium']['url'] ?? $k['snippet']['thumbnails']['default']['url'] ?? '');
    return ['id' => $k['id'], 'ad' => mb_substr((string)($k['snippet']['title'] ?? 'Kanalım'), 0, 120), 'resim' => preg_match('~^https://[\w.\-]+\.(ggpht|googleusercontent)\.com/~', $r) ? $r : '',
        'link' => 'https://www.youtube.com/' . (preg_match('/^@[\p{L}\p{N}._\-]+$/u', $k['snippet']['customUrl'] ?? '') ? $k['snippet']['customUrl'] : 'channel/' . $k['id']),
        'abone' => empty($k['statistics']['hiddenSubscriberCount']) ? (int)($k['statistics']['subscriberCount'] ?? 0) : null, 'video' => (int)($k['statistics']['videoCount'] ?? 0)];
}
function i_kur_bak(): never
{
    // Her arama ortak günlük kotadan yer.
    $iz = 'u' . ben()['id'];
    if (deger("SELECT COUNT(*) FROM denemeler WHERE ip=? AND tur='kurbak' AND zaman > NOW() - INTERVAL 15 MINUTE", [$iz]) >= 15) throw new Hata('Çok fazla arama yaptın. 15 dakika sonra tekrar dene.');
    sorgu("INSERT INTO denemeler (ip,tur) VALUES (?,'kurbak')", [$iz]);
    $k = yt_kanal_bul(metin('link', 300));
    json(['tamam' => true, 'id' => $k['id'], 'ad' => $k['ad'], 'resim' => $k['resim'], 'bilgi' => ($k['abone'] === null ? '' : sayi($k['abone']) . ' abone, ') . sayi($k['video']) . ' video']);
}
function i_kur_ekle(): never
{
    $yt = metin('yt', 40);
    if (!preg_match('/^UC[\w-]{22}$/', $yt)) throw new Hata('Önce kanalını bul.');
    $var = satir('SELECT id FROM kanallar WHERE kullanici_id=? AND yt_id=?', [ben()['id'], $yt]);
    if (!$var) {
        $k = yt_kanal_bul('https://www.youtube.com/channel/' . $yt);
        sorgu("INSERT INTO kanallar (kullanici_id,ad,link,notlar,yt_id,yt_resim,abone) VALUES (?,?,?,'',?,?,?)", [ben()['id'], $k['ad'], $k['link'], $k['id'], $k['resim'], $k['abone']]);
        $var = ['id' => (int)db()->lastInsertId()];
    }
    json(['tamam' => true, 'git' => 'index.php?s=kur&adim=bagla&kanal=' . $var['id']]);
}
function i_kur_bitir(): never { sorgu('UPDATE kullanicilar SET kur=0 WHERE id=?', [ben()['id']]); git(($_POST['yon'] ?? '') === 'yukle' && ($k = deger('SELECT MIN(id) FROM kanallar WHERE kullanici_id=?', [ben()['id']])) ? 'index.php?s=toplu&kanal=' . $k : 'index.php'); }

function kur_gec(string $yazi = 'Şimdilik geç, panele gir'): void { ?><form method="post"><?= csrf() ?><button class="yalin" name="islem" value="kur_bitir"><?= h($yazi) ?></button></form><?php }
function s_kur(): void
{
    $kanallar = sorgu('SELECT * FROM kanallar WHERE kullanici_id=? ORDER BY id', [ben()['id']])->fetchAll();
    $adim = is_string($_GET['adim'] ?? null) && isset(KUR_ADIM[$_GET['adim']]) ? $_GET['adim'] : '';
    $kid = (int)($_GET['kanal'] ?? 0);
    $k = array_values(array_filter($kanallar, fn($x) => $x['id'] === $kid))[0] ?? ($kanallar ? end($kanallar) : null);
    $bagli = $k && $k['yt_yetki'] !== '' && $k['yt_kapsam'] >= 2;
    if ($adim === '' || $adim === 'guvenlik') $adim = !$k ? 'kanal' : (!$bagli && yt_gonderim_acik() ? 'bagla' : 'film');
    if (!$k) $adim = 'kanal';
    if ($adim === 'bagla' && ($bagli || !yt_gonderim_acik())) $adim = 'film';
    kapi_modu();
    $baslik = ['kanal' => 'Kanalını bulalım', 'bagla' => 'Kanalını bağla', 'film' => $bagli ? 'Kanalın bağlandı' : 'Filmlerin geliyor', 'bitti' => 'Her şey hazır'][$adim];
    ust($baslik); ?>
<div class="kur"><p class="marka"><?= logo(38) . h(ayar('site_adi')) ?></p><?php kur_cizgisi($adim);
    if ($adim === 'kanal'): ?>
<section class="panel kur-kart"><h1><?= $kanallar ? 'Bir kanal daha ekleyelim' : 'Hoş geldin ' . h(explode(' ', ben()['ad'])[0]) . ', kanalını bulalım' ?></h1>
  <p class="soluk">YouTube kanalının linkini ya da @adını yapıştır. Kanaldaki herhangi bir videonun linki de olur.</p>
  <form id="kur-bul" class="kur-bul"><label class="gizli" for="kur-link">Kanal linki</label><input id="kur-link" name="link" placeholder="https://www.youtube.com/@kanaladin" maxlength="300" autocomplete="off" autofocus><button class="ana">Kanalı bul</button></form>
  <p class="hata" id="kur-hata" role="alert"></p>
  <div id="kur-sonuc" class="kur-sonuc" hidden><span class="avatar" id="kur-resim"></span><div><b id="kur-ad"></b><small class="soluk" id="kur-bilgi"></small></div><button type="button" class="ana" id="kur-evet">Evet, bu benim kanalım</button></div>
  <details class="kur-yardim"><summary>Linki nerede bulurum?</summary><p>YouTube'u aç, sağ üstteki profil resmine bas, <b>Kanalınızı görüntüleyin</b>'i seç. Açılan sayfanın adresini kopyalayıp buraya yapıştır.</p></details></section>
<?php kur_gec(); elseif ($adim === 'bagla'): ?>
<section class="panel kur-kart genis"><div class="kimlik"><?= avatar($k) ?><div><h1><?= h($k['ad']) ?> kanalını bağla</h1><p class="soluk">Google senden izin isteyecek. Aşağıdaki üç ekranı göreceksin, sırayla geç.</p></div></div>
  <ol class="kur-ekranlar">
    <li><h2><span>1</span>Kanalın Gmail'ini seç</h2><?= ekran('<div class="e-kart"><b>Hesap seçin</b><span class="e-alan">baska.hesap@gmail.com</span><span class="e-alan bas"><em>1</em>' . h(mb_strimwidth($k['ad'], 0, 24, '…')) . ' kanalının Gmail\'i</span><small>Başka bir hesap kullan</small></div>', 'accounts.google.com') ?><p>Kanalı açtığın Gmail olmalı. Kanala sonradan yönetici eklenen mail genelde çalışmaz.</p></li>
    <li><h2><span>2</span>Uyarıyı geç</h2><?= ekran('<div class="e-kart"><b>Google bu uygulamayı doğrulamadı</b><span class="e-link bas"><em>1</em>Gelişmiş</span><span class="e-link bas"><em>2</em>… git (güvenli değil)</span></div>', 'accounts.google.com') ?><p>Google paneli henüz incelemediği için bu yazı çıkar. Paneli kuran kişiyi tanıyorsan <b>Gelişmiş</b>'e, sonra alttaki linke bas.</p></li>
    <li><h2><span>3</span>Bütün kutuları işaretle</h2><?= ekran('<div class="e-kart"><b>Erişim istiyor</b><span class="e-grup bas"><em>1</em><span class="e-sec kare-s dolu">Videolarını yönet</span><span class="e-sec kare-s dolu">İstatistiklerini gör</span><span class="e-sec kare-s dolu">Gelirini gör</span></span><span class="e-dugme bas"><em>2</em>Devam</span></div>', 'accounts.google.com') ?><p>Bir kutu bile boş kalırsa bağlanmaz. Sonra <b>Devam</b>'a bas, buraya geri dönersin.</p></li>
  </ol>
  <div class="kur-izin"><p><b>Panel bu izinle ne yapar?</b> Videolarını, istatistiklerini ve tahmini gelirini sana gösterir. Sen istediğinde film yükler, listelerini düzenler, yorumlara cevap yazar. İzni istediğin an kanal sayfasından kaldırabilirsin. <a href="gizlilik.php" target="_blank" rel="noopener">Gizlilik politikası</a></p>
  <form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>"><input type="hidden" name="kur" value="1"><button class="ana buyuk" name="islem" value="yt_bagla">Google'a git ve bağla<?= ikon('ileri') ?></button></form></div></section>
<p><a class="soluk" href="index.php?s=kur&adim=film&kanal=<?= $k['id'] ?>">Bağlamadan devam et</a></p>
<?php elseif ($adim === 'film'):
        $l = sorgu('SELECT * FROM videolar WHERE kanal_id=? ORDER BY sira DESC, id DESC', [$k['id']])->fetchAll();
        $bekle = !$k['yt_zaman']; ?>
<section class="panel kur-kart genis" <?= $bekle ? 'id="kur-bekle"' : '' ?>><h1><?= $bekle ? 'Videoların geliyor' : ($l ? sayi(count($l)) . ' videon panelde' : 'Kanalın hazır') ?></h1>
  <p class="soluk"><?= $bekle ? 'Başlıklar, kapaklar ve izlenmeler YouTube\'dan alınıyor. Yarım dakika sürebilir.' : ($l ? 'Yeni yüklediklerin de saatte bir kendiliğinden eklenecek.' : 'Bu kanalda herkese açık video yok. İlk filmini buradan yükleyebilirsin.') ?></p>
  <?php if ($k['yt_hata'] && !$bekle): ?><p class="bildirim b-hata"><?= h($k['yt_hata']) ?></p><?php endif ?>
  <?php if ($bekle): ?><div class="kur-kapaklar bos-k" aria-hidden="true"><?= str_repeat('<span class="kare"></span>', 8) ?></div><p class="hata" id="kur-hata" role="alert"></p>
  <?php elseif ($l): ?><div class="kur-kapaklar"><?php foreach (array_slice($l, 0, 8) as $v): $u = kapak_url($v); ?><figure><span class="kare"><?= $u ? '<img src="' . h($u) . '" alt="">' : ikon('video') ?></span><figcaption><?= h($v['baslik']) ?></figcaption></figure><?php endforeach ?></div><?php endif ?>
  <div class="dugmeler sag"><a class="dugme" href="index.php?s=kur&adim=kanal">Başka kanal ekle</a><a class="dugme ana<?= $bekle ? ' pasif' : '' ?>" id="kur-ileri" href="index.php?s=kur&adim=bitti">Devam et</a></div></section>
<?php else:
        $bag = array_filter($kanallar, fn($x) => $x['yt_yetki'] !== ''); $tg = tg_acik() && ben()['tg_id'] === ''; ?>
<section class="panel kur-kart"><span class="kur-tamam"><?= ikon('onay') ?></span><h1>Her şey hazır</h1>
  <p class="soluk"><?= count($kanallar) ?> kanalın eklendi, <?= count($bag) ?> tanesi bağlı.</p>
  <?php if (count($bag) < count($kanallar) && yt_gonderim_acik()): ?><p class="bildirim b-uyari">Bağlı olmayan kanalda izlenme saati, kazanç ve yorum cevaplama açılmaz. <a href="index.php?s=kur&adim=bagla&kanal=<?= array_values(array_filter($kanallar, fn($x) => $x['yt_yetki'] === ''))[0]['id'] ?>">Şimdi bağla</a></p><?php endif ?>
  <?php if ($tg): ?><form method="post" class="kur-tg"><?= csrf() ?><input type="hidden" name="kur" value="1"><div><b>Bildirimler telefonuna gelsin mi?</b><small class="soluk">Yeni sorular, para kazanma adımları ve haftalık özet Telegram'dan gelir.</small></div><button name="islem" value="tg_anahtar">Telegram'ı bağla</button></form><?php elseif (ben()['tg_id'] !== ''): ?><p class="soluk">Telegram bildirimlerin açık.</p><?php endif ?>
  <form method="post" class="form"><?= csrf() ?><input type="hidden" name="islem" value="kur_bitir"><button class="ana buyuk" name="yon" value="panel">Panele gir</button><button name="yon" value="yukle"><?= ikon('yukle') ?>İlk filmimi yükleyeyim</button></form></section>
<?php endif ?></div>
<script src="assets/kur.js?v=<?= filemtime(KOK . '/assets/kur.js') ?>" defer></script>
<?php alt();
}
