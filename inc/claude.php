<?php
// Claude bağlantısı ekranı: her kanalın kendi sohbet linki.
declare(strict_types=1);

const API_ISLER = ['ekledi' => 'Yeni film açtı', 'duzenledi' => 'Bilgileri düzenledi', 'dosya' => 'Video yüklemeye başladı', 'linkten' => 'Videoyu linkten aldı', 'kapak' => 'Kapağı koydu', 'gonderdi' => 'YouTube\'a gönderdi'];

function i_api_ac(): never
{
    $kanal = (int)($_POST['kanal'] ?? 0);
    $k = $kanal ? kanalim($kanal) : null;
    if (deger('SELECT COUNT(*) FROM api_anahtar WHERE kullanici_id=?', [ben()['id']]) >= 30) throw new Hata('En fazla 30 linkin olabilir. Kullanmadıklarını sil.');
    if (!$kanal && !deger('SELECT COUNT(*) FROM kanallar WHERE kullanici_id=?', [ben()['id']])) throw new Hata('Önce bir kanal ekle.');
    $gun = (int)($_POST['gun'] ?? 30);
    if (!in_array($gun, [0, 1, 30], true)) throw new Hata('Süre geçerli değil.');
    $a = api_anahtar_ac(ben()['id'], $kanal ?: null, isset($_POST['yayin']), $gun);
    $ad = $k ? $k['ad'] : 'Bütün kanallar';
    bildir(ben()['id'], 'api-' . substr(hash('sha256', $a), 0, 16), 'Yeni Claude linki oluşturuldu', $ad . ' için bir link açıldı. Sen açmadıysan Claude sayfasından sil ve şifreni değiştir.', 'index.php?s=claude');
    git('index.php?s=claude', $ad . ' linki hazır. Mesajı kopyala ve Claude\'da yeni bir sohbete yapıştır.');
}
function i_api_sil(): never
{
    $s = sorgu('DELETE FROM api_anahtar WHERE id=? AND kullanici_id=?', [(int)($_POST['id'] ?? 0), ben()['id']]);
    if (!$s->rowCount()) throw new Hata('Link bulunamadı.');
    git('index.php?s=claude', 'Link silindi. Bu linkle artık girilemez.');
}
function s_claude(): void
{
    $kanallar = sorgu('SELECT * FROM kanallar WHERE kullanici_id=? ORDER BY ad', [ben()['id']])->fetchAll();
    $anahtar = [];
    foreach (sorgu('SELECT * FROM api_anahtar WHERE kullanici_id=? ORDER BY id DESC', [ben()['id']]) as $a) $anahtar[(int)$a['kanal_id']][] = $a;
    $son = sorgu('SELECT r.*, v.baslik, k.ad kanal_ad FROM api_kayit r LEFT JOIN videolar v ON v.id=r.video_id LEFT JOIN kanallar k ON k.id=v.kanal_id WHERE r.kullanici_id=? ORDER BY r.id DESC LIMIT 15', [ben()['id']])->fetchAll();
    $satirlar = $kanallar;
    if (count($kanallar) > 1) $satirlar[] = ['id' => 0, 'ad' => 'Bütün kanallar', 'yt_resim' => '', 'yt_yetki' => 'x'];
    ust('Claude', 'claude'); ?>
<div class="baslik"><div><h1>Claude ile yönet</h1><p class="soluk">Kanalının linkini sohbete yapıştır. Claude o sohbette yalnızca o kanalı görür, başkasının kanalıyla karışmaz.</p></div></div>
<section class="panel cl-anahtar"><div class="panel-ust"><div><h2>Kanal linklerin</h2><p class="soluk">Mesajı kopyala, Claude'da yeni sohbete yapıştır. Her kanal için ayrı sohbet aç.</p></div></div>
<?php if (!$kanallar): ?><div class="bos"><p class="soluk">Önce bir kanal ekle, sonra linkini buradan oluşturursun.</p><a class="dugme ana" href="index.php?s=kanal-ekle"><?= ikon('arti') ?>Kanal ekle</a></div>
<?php else: ?><ul><?php foreach ($satirlar as $k): ?><li><div class="cl-kanal"><?= $k['id'] ? avatar($k) : '<span class="karo-k">' . ikon('liste') . '</span>' ?><div><b><?= h($k['ad']) ?></b><small class="soluk"><?= !$k['id'] ? 'Tek sohbette ' . count($kanallar) . ' kanalını birden yönet' : ($k['yt_yetki'] !== '' ? 'YouTube hesabı bağlı' : 'YouTube hesabı bağlı değil, Claude yayınlayamaz') ?></small></div>
    <button type="button" data-ac="cl-<?= $k['id'] ?>"><?= ikon('arti') ?>Link oluştur</button></div>
  <?php foreach ($anahtar[$k['id']] ?? [] as $a): ?><div class="cl-satir"><span><code>••••<?= h($a['son4']) ?></code><small class="soluk"><?= $a['yayin'] ? 'Ekler ve yayınlar' : 'Ekler, yayınlayamaz' ?></small></span><small class="soluk"><?= $a['bitis'] && $a['bitis'] < date('Y-m-d H:i:s') ? 'Süresi doldu' : (($a['son'] ? 'Son kullanım ' . once($a['son']) : 'Henüz kullanılmadı') . ($a['bitis'] ? ', ' . date('d.m.Y', strtotime($a['bitis'])) . ' tarihine kadar' : ', süresiz')) ?></small>
    <span class="dugmeler"><?php if (($acik = sir_ac($a['kapali'])) !== '' && (!$a['bitis'] || $a['bitis'] > date('Y-m-d H:i:s'))): ?><button type="button" class="ana" data-kopya="<?= h('Bu sohbette yalnızca ' . ($k['id'] ? $k['ad'] . ' kanalımı' : 'kendi kanallarımı') . ' yöneteceğiz. Kanalın linki: ' . api_adresi($acik)) ?>">Mesajı kopyala</button><?php endif ?><button type="button" class="sil" data-ac="cs-<?= $a['id'] ?>">Sil</button></span></div>
    <dialog id="cs-<?= $a['id'] ?>"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><div><h2>••••<?= h($a['son4']) ?> silinsin mi?</h2><p class="soluk">Bu linki kullanan sohbetler panele bir daha giremez. Filmlerine bir şey olmaz.</p></div><div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="sil" name="islem" value="api_sil">Linki sil</button></div></form></dialog><?php endforeach ?>
  <dialog id="cl-<?= $k['id'] ?>"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="kanal" value="<?= $k['id'] ?>"><div><h2><?= h($k['ad']) ?> için sohbet linki</h2><p class="soluk">Claude bu linkle film ekler, bilgilerini düzenler, dosya ve kapak yükler. Film silemez.</p></div>
    <label class="onay"><input type="checkbox" name="yayin" checked> YouTube'a gönderip yayınlayabilsin</label>
    <label>Ne kadar geçerli olsun?<select name="gun"><option value="1">1 gün</option><option value="30" selected>30 gün</option><option value="0">Ben silene kadar</option></select></label><div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="api_ac">Linki oluştur</button></div></form></dialog></li><?php endforeach ?></ul><?php endif ?></section>
<section class="panel cl-yeni"><div><h2>Claude hesabına bir kere ekle</h2><p class="soluk">Aynı Claude hesabını kaç kişi kullanırsa kullansın bir kişinin yapması yeterli. Bu adreste şifre yok, kanal linki olmadan hiçbir şey açmaz.</p></div>
  <div class="cl-link"><code><?= h(api_adresi('ortak')) ?></code><button type="button" data-kopya="<?= h(api_adresi('ortak')) ?>">Adresi kopyala</button></div>
  <ol class="kur-ekranlar">
    <li><h2><span>1</span>Bağlayıcıyı ekle</h2><?= ekran('<div class="e-kart"><b>Özel bağlayıcı ekle</b><small>Ad</small><span class="e-alan">Film Deposu</span><small>Sunucu adresi</small><span class="e-alan bas"><em>1</em>Adresi yapıştır</span><span class="e-dugme bas"><em>2</em>Ekle</span></div>', 'claude.ai') ?><p>Claude'da <b>Özelleştir</b> (Customize), <b>Bağlayıcılar</b> (Connectors), <b>Özel bağlayıcı ekle</b> (Add custom connector). Giriş sorulursa <b>Giriş yok</b>'u (No sign-in) seç.</p></li>
    <li><h2><span>2</span>Kanal mesajını yapıştır</h2><?= ekran('<div class="e-kart"><small>Yeni sohbet</small><span class="e-alan bas"><em>1</em>Bu sohbette yalnızca kendi kanalımı yöneteceğiz. Kanalın linki...</span><span class="e-dugme bas"><em>2</em>Gönder</span></div>', 'claude.ai') ?><p>Yukarıdan kanalının mesajını kopyala, yeni sohbetin ilk mesajı olarak gönder.</p></li>
    <li><h2><span>3</span>Kanal adına bak, devam et</h2><?= ekran('<div class="e-kart"><small>Claude</small><span class="e-alan bas"><em>1</em>Kanalını açtım. Ne yapalım?</span><small>Sen</small><span class="e-alan">Cuma 18:00\'de yayınlanacak filmi ekle</span></div>', 'claude.ai') ?><p>Claude önce kanalın adını söyler. Doğruysa isteğini yaz. Araç izni sorarsa okuyup onayla.</p></li>
  </ol>
  <p class="bildirim b-uyari">Aynı Claude hesabını kullananlar birbirinin sohbetlerini açabilir, yani linkini de görebilir. Yalnızca güvendiğin kişilerle paylaş. Şüphelenirsen linki sil, anında kapanır.</p></section>
<div class="ikiye">
<section class="panel ic cl-ornek"><h2>Claude'a şöyle yazabilirsin</h2><ul>
  <li>Bu videoyu kanalıma ekle, başlık ve açıklamayı önceki filmlerimin tarzında yaz, cuma 18:00'de yayınla.</li>
  <li>Şu Drive linkindeki filmi al, kapak olarak bu fotoğrafı koy, gizli olarak YouTube'a gönder.</li>
  <li>Önümüzdeki iki haftanın boş günlerini bul, taslaktaki filmleri sırayla yerleştir.</li></ul>
  <h3>Video nasıl gidiyor?</h3><p class="soluk">Claude'un kendi hazırladığı ya da sohbete eklediğin dosyayı Claude yükler. Bunun için Claude'da <b>Ayarlar, Yetenekler</b> bölümünde ağ erişimi açık ve <b><?= h((string)parse_url(api_site(), PHP_URL_HOST)) ?></b> izinli olmalı.</p>
  <p class="soluk">Sohbete sığmayan büyük filmi Google Drive'a koyup paylaşım linkini ver ya da panelden kendin yükle. Kalanını Claude tamamlar.</p></section>
<section class="panel"><div class="panel-ust"><h2>Claude'un yaptıkları</h2></div><?php if (!$son): ?><p class="soluk ic">Claude bir şey yaptığında burada görünür.</p><?php else: ?><ul class="isler"><?php foreach ($son as $r): ?><li><a href="<?= $r['baslik'] !== null ? 'index.php?s=video&id=' . $r['video_id'] : 'index.php?s=claude' ?>"><span class="karo-k"><?= ikon(['gonderdi' => 'roket', 'ekledi' => 'arti', 'duzenledi' => 'kalem'][$r['islem']] ?? 'yukle') ?></span><span><b><?= h(API_ISLER[$r['islem']] ?? $r['islem']) ?></b><small><?= h((string)$r['baslik']) ?>, <?= once($r['zaman']) ?></small></span><?= ikon('ileri') ?></a></li><?php endforeach ?></ul><?php endif ?></section></div>
<?php alt();
}
