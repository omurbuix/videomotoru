<?php
// Kanala yardımcı ekleme. Yardımcı yayınlayamaz, silemez, kanal ayarlarını, kazancı ve Claude linklerini göremez.
declare(strict_types=1);

const EKIP_YETKI = ['izle' => ['İstatistikleri görür', 'Kanalın filmlerini ve sayılarını görür, hiçbir şeyi değiştiremez'], 'yukle' => ['Film yükler', 'Film ekler, dosya ve kapak yükler, bilgileri yazar'], 'yorum' => ['Yorumlara bakar', 'Yorumları görür ve cevaplar'], 'hepsi' => ['İkisi de', 'Film yükler ve yorumları cevaplar']];

/** Kanal bu kişiyle yalnızca görmesi için paylaşılmış mı? */
function ekip_izler(int $kanal): bool { return (bool)deger("SELECT COUNT(*) FROM ekip WHERE kanal_id=? AND kullanici_id=? AND yetki='izle'", [$kanal, ben()['id']]); }
function ekip_yetkili(int $kanal, string $is): bool { return (bool)deger("SELECT COUNT(*) FROM ekip WHERE kanal_id=? AND kullanici_id=? AND yetki IN (?, 'hepsi')", [$kanal, ben()['id'], $is]); }
/** Yazma izni: filmin sahibi ya da yükleme yetkili yardımcı. Yayına gitmiş filme yardımcı dokunamaz. */
function videom_ekip(int $id): array
{
    $v = satir('SELECT v.*, k.ad kanal_ad, k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.id=?', [$id]);
    if ($v && $v['kullanici_id'] === ben()['id']) return $v;
    if (!$v || !ekip_yetkili($v['kanal_id'], 'yukle')) throw new Hata('Video bulunamadı.');
    if ($v['link'] !== '' || $v['durum'] === 'yayinda') throw new Hata('Bu film YouTube\'a gitmiş, artık yalnızca kanal sahibi değiştirebilir.');
    if (satir("SELECT video_id FROM yt_gonderim WHERE video_id=? AND oturum<>''", [$id])) throw new Hata('Bu film şu an YouTube\'a gönderiliyor.');
    return $v;
}
/** Yorum yetkisi olan kanalların numaraları: kendi kanalları ve yardımcı olduğu kanallar. */
function yorum_kanallari(int $kid): string
{
    $l = sorgu("SELECT id FROM kanallar WHERE kullanici_id=? UNION SELECT kanal_id FROM ekip WHERE kullanici_id=? AND yetki IN ('yorum','hepsi')", [$kid, $kid])->fetchAll(PDO::FETCH_COLUMN);
    return $l ? implode(',', array_map('intval', $l)) : '0';
}
function i_ekip_ekle(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    $e = eposta_al();
    $y = $_POST['yetki'] ?? '';
    if (!is_string($y) || !isset(EKIP_YETKI[$y])) throw new Hata('Yardımcının ne yapacağını seç.');
    $iz = 'ekip' . ben()['id'];
    if (deger("SELECT COUNT(*) FROM denemeler WHERE ip=? AND tur='ekip' AND zaman > NOW() - INTERVAL 1 HOUR", [$iz]) >= 10) throw new Hata('Çok fazla deneme yaptın. Bir saat sonra tekrar dene.');
    sorgu("INSERT INTO denemeler (ip,tur) VALUES (?,'ekip')", [$iz]);
    $u = satir('SELECT id, ad FROM kullanicilar WHERE eposta=? AND aktif=1', [$e]) ?? throw new Hata('Bu e-postayla üye yok. Önce panele üye olsun, sonra ekle.');
    if ($u['id'] === ben()['id']) throw new Hata('Kanal zaten senin.');
    if (deger('SELECT COUNT(*) FROM ekip WHERE kanal_id=?', [$k['id']]) >= 10) throw new Hata('Bir kanala en fazla 10 yardımcı eklenir.');
    sorgu('REPLACE INTO ekip (kanal_id,kullanici_id,yetki,olusma) VALUES (?,?,?,?)', [$k['id'], $u['id'], $y, date('Y-m-d H:i:s')]);
    bildir($u['id'], 'ekip-' . $k['id'] . '-' . time(), $y === 'izle' ? $k['ad'] . ' seninle paylaşıldı' : $k['ad'] . ' ekibine eklendin', $y === 'izle' ? ben()['ad'] . ' kanalın istatistiklerini seninle paylaştı.' : ben()['ad'] . ' seni ekledi. Görevin: ' . EKIP_YETKI[$y][1] . '.', $y === 'izle' ? 'index.php?s=kanal&id=' . $k['id'] : 'index.php?s=ekip');
    sorgu('DELETE FROM kanal_istek WHERE kanal_id=? AND kullanici_id=?', [$k['id'], $u['id']]);
    git('index.php?s=kanal&id=' . $k['id'], $u['ad'] . ($y === 'izle' ? ' artık kanalın istatistiklerini görebilir.' : ' ekibe eklendi.'));
}
/* ---------- Kanalı başkasına gösterme isteği ---------- */

/** Aynı YouTube kanalını hesabına bağlamış başka üye. Gizli kanalın varlığı da söylenmez. */
function bagli_sahip(string $yt): ?array
{
    return surpriz_ham(fn() => satir("SELECT k.id, k.ad, k.kullanici_id FROM kanallar k JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1 WHERE k.yt_id=? AND k.kullanici_id<>? AND k.yt_yetki<>'' AND k.gizli=0 ORDER BY k.id LIMIT 1", [$yt, ben()['id']]));
}
function i_kanal_istek(): never
{
    $yt = metin('yt', 40);
    if (!preg_match('/^UC[\w-]{22}$/', $yt)) throw new Hata('Önce kanalını bul.');
    $k = bagli_sahip($yt) ?? throw new Hata('Bu kanal panelde başka bir hesaba bağlı değil.');
    if (deger('SELECT COUNT(*) FROM ekip WHERE kanal_id=? AND kullanici_id=?', [$k['id'], ben()['id']])) throw new Hata('Bu kanal zaten seninle paylaşılmış. Menüde görebilirsin.');
    $e = satir('SELECT * FROM kanal_istek WHERE kanal_id=? AND kullanici_id=?', [$k['id'], ben()['id']]);
    if ($e && $e['durum'] === 'bekliyor') throw new Hata('İsteğin zaten gönderildi, kanal sahibinin onayı bekleniyor.');
    if ($e && strtotime($e['zaman']) > time() - 86400 * 30) throw new Hata('Kanal sahibi isteğini kabul etmemişti. Kendisiyle görüşmen iyi olur.');
    if (deger("SELECT COUNT(*) FROM kanal_istek WHERE kullanici_id=? AND zaman>?", [ben()['id'], date('Y-m-d H:i:s', time() - 86400)]) >= 10) throw new Hata('Bugün çok fazla istek gönderdin. Yarın tekrar dene.');
    sorgu("REPLACE INTO kanal_istek (kanal_id,kullanici_id,durum,zaman) VALUES (?,?,'bekliyor',?)", [$k['id'], ben()['id'], date('Y-m-d H:i:s')]);
    bildir((int)$k['kullanici_id'], 'istek-' . $k['id'] . '-' . ben()['id'] . '-' . time(), $k['ad'] . ' için izleme isteği', ben()['ad'] . ' (' . ben()['eposta'] . ') bu kanalın istatistiklerini görmek istiyor. Onaylamak ya da reddetmek için kanalı aç.', 'index.php?s=kanal&id=' . $k['id']);
    json(['tamam' => true, 'mesaj' => 'İstek gönderildi. Kanal sahibi onaylayınca haber vereceğiz.']);
}
function i_istek_cevap(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    $uye = (int)($_POST['uye'] ?? 0);
    $u = satir("SELECT u.id, u.ad FROM kanal_istek i JOIN kullanicilar u ON u.id=i.kullanici_id WHERE i.kanal_id=? AND i.kullanici_id=? AND i.durum='bekliyor'", [$k['id'], $uye]) ?? throw new Hata('Bu istek artık yok.');
    if (($_POST['cevap'] ?? '') !== 'evet') {
        sorgu("UPDATE kanal_istek SET durum='red', zaman=? WHERE kanal_id=? AND kullanici_id=?", [date('Y-m-d H:i:s'), $k['id'], $uye]);
        bildir($uye, 'istekred-' . $k['id'] . '-' . time(), 'İzleme isteğin kabul edilmedi', $k['ad'] . ' kanalının sahibi isteğini onaylamadı.', 'index.php');
        git('index.php?s=kanal&id=' . $k['id'], 'İstek reddedildi.');
    }
    if (deger('SELECT COUNT(*) FROM ekip WHERE kanal_id=?', [$k['id']]) >= 10) throw new Hata('Bir kanala en fazla 10 kişi eklenir. Önce ekipten birini çıkar.');
    sorgu("INSERT IGNORE INTO ekip (kanal_id,kullanici_id,yetki,olusma) VALUES (?,?,'izle',?)", [$k['id'], $uye, date('Y-m-d H:i:s')]);
    sorgu('DELETE FROM kanal_istek WHERE kanal_id=? AND kullanici_id=?', [$k['id'], $uye]);
    bildir($uye, 'istekok-' . $k['id'] . '-' . time(), $k['ad'] . ' seninle paylaşıldı', 'İsteğin onaylandı. Kanalın istatistiklerini artık görebilirsin.', 'index.php?s=kanal&id=' . $k['id']);
    git('index.php?s=kanal&id=' . $k['id'], $u['ad'] . ' artık kanalın istatistiklerini görebilir. İstediğin zaman Paylaş ve ekip\'ten çıkarabilirsin.');
}
/** Sahibin kanal sayfasında bekleyen istekler. */
function istek_serit(array $k): void
{
    foreach (sorgu("SELECT u.id, u.ad, u.eposta FROM kanal_istek i JOIN kullanicilar u ON u.id=i.kullanici_id WHERE i.kanal_id=? AND i.durum='bekliyor' ORDER BY i.zaman", [$k['id']])->fetchAll() as $u): ?>
<form method="post" class="panel istek"><?= csrf() ?><input type="hidden" name="islem" value="istek_cevap"><input type="hidden" name="id" value="<?= $k['id'] ?>"><input type="hidden" name="uye" value="<?= $u['id'] ?>"><?= avatar(['ad' => $u['ad'], 'yt_resim' => '']) ?><p><b><?= h($u['ad']) ?> bu kanalı görmek istiyor</b><span class="soluk"><?= h($u['eposta']) ?>. Onaylarsan filmleri ve istatistikleri görür, hiçbir şeyi değiştiremez, kazancını göremez.</span></p><div class="dugmeler"><button name="cevap" value="hayir">Reddet</button><button class="ana" name="cevap" value="evet">Onayla</button></div></form>
<?php endforeach;
}
function i_ekip_sil(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    sorgu('DELETE FROM ekip WHERE kanal_id=? AND kullanici_id=?', [$k['id'], (int)($_POST['uye'] ?? 0)]);
    git('index.php?s=kanal&id=' . $k['id'], 'Çıkarıldı, kanala artık giremez.');
}
function i_ekip_ayril(): never { sorgu('DELETE FROM ekip WHERE kanal_id=? AND kullanici_id=?', [(int)($_POST['id'] ?? 0), ben()['id']]); git('index.php', 'Ekipten ayrıldın.'); }
function ekip_dialog(array $k): void
{
    $l = sorgu('SELECT e.*, u.ad, u.eposta FROM ekip e JOIN kullanicilar u ON u.id=e.kullanici_id WHERE e.kanal_id=? ORDER BY u.ad', [$k['id']])->fetchAll(); ?>
<dialog id="d-ekip"><div class="form"><div><h2>Paylaş ve ekip</h2><p class="soluk">Eklediğin kişi yayınlayamaz, silemez, kazancını ve ayarlarını göremez. Yüklediği filmi sen onaylayıp yayınlarsın.</p></div>
  <?php if ($l): ?><ul class="ek-liste"><?php foreach ($l as $e): ?><li><?= avatar(['ad' => $e['ad'], 'yt_resim' => '']) ?><span><b><?= h($e['ad']) ?></b><small class="soluk"><?= h($e['eposta']) ?>, <?= mb_strtolower(EKIP_YETKI[$e['yetki']][0]) ?></small></span><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>"><input type="hidden" name="uye" value="<?= $e['kullanici_id'] ?>"><button class="sil" name="islem" value="ekip_sil">Çıkar</button></form></li><?php endforeach ?></ul><?php endif ?>
  <form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>"><label>Kişinin e-postası<input type="email" name="eposta" maxlength="190" required><small>Panele üye olduğu e-posta</small></label>
  <label>Ne yapabilsin?<select name="yetki"><?php foreach (EKIP_YETKI as $a => [$b, $c]): ?><option value="<?= $a ?>"><?= $b ?>: <?= mb_strtolower($c) ?></option><?php endforeach ?></select></label>
  <div class="dugmeler sag"><button type="button" data-kapat>Kapat</button><button class="ana" name="islem" value="ekip_ekle">Ekle</button></div></form></div></dialog>
<?php }
/** Yardımcının ekranı: yetkili olduğu kanallar ve hazırlanan filmler. */
function s_ekip(): void
{
    $l = sorgu('SELECT e.yetki, k.id, k.ad, k.yt_resim, k.plan, k.oto_saat, k.oto, k.yt_yetki, u.ad sahip FROM ekip e JOIN kanallar k ON k.id=e.kanal_id JOIN kullanicilar u ON u.id=k.kullanici_id WHERE e.kullanici_id=? ORDER BY k.ad', [ben()['id']])->fetchAll();
    ust('Ekip işlerim', 'ekip'); ?>
<div class="baslik"><div><h1>Ekip işlerim</h1><p class="soluk">Yardımcı olduğun ve seninle paylaşılan kanallar. Yayınlamayı kanal sahibi yapar.</p></div></div>
<?php if (!$l): ?><div class="panel bos"><?= ikon('kisiler') ?><h2>Şu an bir ekipte değilsin</h2><p class="soluk">Kanal sahibi seni e-postanla ekleyince burada görünür.</p></div><?php endif;
    foreach ($l as $k): $yuk = in_array($k['yetki'], ['yukle', 'hepsi'], true); $f = $yuk ? sorgu("SELECT * FROM videolar WHERE kanal_id=? AND durum<>'yayinda' AND link='' ORDER BY COALESCE(yayin_tarihi,'2999-01-01'), id DESC LIMIT 30", [$k['id']])->fetchAll() : []; ?>
<section class="panel"><div class="panel-ust"><div class="kimlik"><?= avatar($k) ?><div><h2><?= h($k['ad']) ?></h2><p class="soluk"><?= h($k['sahip']) ?> kullanıcısının kanalı. Görevin: <?= mb_strtolower(EKIP_YETKI[$k['yetki']][1]) ?></p></div></div><div class="dugmeler"><?php if ($k['yetki'] === 'izle'): ?><a class="dugme ana" href="index.php?s=kanal&id=<?= $k['id'] ?>"><?= ikon('grafik') ?>İstatistikleri aç</a><?php elseif ($k['yetki'] !== 'yukle'): ?><a class="dugme" href="index.php?s=yorumlar&kanal=<?= $k['id'] ?>"><?= ikon('yorum') ?>Yorumlar</a><?php endif; if ($yuk): ?><a class="dugme ana" href="index.php?s=video&kanal=<?= $k['id'] ?>"><?= ikon('arti') ?>Film ekle</a><?php endif ?></div></div>
<?php if ($yuk): if (!$f): ?><p class="soluk ic">Hazırlanan film yok.</p><?php else: ?><ul class="isler"><?php foreach ($f as $v): $e = array_search(false, hazirlik($v), true); ?><li><a href="index.php?s=video&id=<?= $v['id'] ?>"><?= halka((int)round(array_sum(hazirlik($v)) / 6 * 100)) ?><span><b><?= h($v['baslik']) ?></b><small><?= ($v['yayin_tarihi'] ? gun_adi($v['yayin_tarihi']) . ', ' : '') . ($e ? 'eksik: ' . mb_strtolower(HAZIRLIK[$e]) : 'bilgileri tamam') ?></small></span><?= ikon('ileri') ?></a></li><?php endforeach ?></ul><?php endif; endif ?>
<form method="post" class="ic" data-onay="<?= h($k['ad']) ?> ekibinden ayrılacaksın." data-onay-dugme="Ayrıl"><?= csrf() ?><input type="hidden" name="islem" value="ekip_ayril"><input type="hidden" name="id" value="<?= $k['id'] ?>"><button class="yalin">Ekipten ayrıl</button></form></section>
<?php endforeach;
    alt();
}
