<?php
// İlk 24 saat alarmı ve yayındaki filmlerin dosya temizliği.
declare(strict_types=1);

/** Yayından yaklaşık 24 saat sonra izlenmeyi kanalın önceki filmleriyle karşılaştırır. */
function alarm24(): void
{
    foreach (sorgu("SELECT v.*, k.ad kanal_ad, k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.durum='yayinda' AND v.link<>'' AND v.gun1 IS NULL AND v.izlenme IS NOT NULL AND v.yayin_an BETWEEN ? AND ?", [date('Y-m-d H:i:s', time() - 30 * 3600), date('Y-m-d H:i:s', time() - 23 * 3600)])->fetchAll() as $v) {
        sorgu('UPDATE videolar SET gun1=? WHERE id=?', [$v['izlenme'], $v['id']]);
        $o = array_map('intval', sorgu('SELECT gun1 FROM videolar WHERE kanal_id=? AND id<>? AND gun1 IS NOT NULL ORDER BY yayin_an DESC LIMIT 10', [$v['kanal_id'], $v['id']])->fetchAll(PDO::FETCH_COLUMN));
        if (count($o) < 3) continue;
        sort($o);
        $orta = $o[intdiv(count($o), 2)];
        $n = (int)$v['izlenme'];
        if (abs($n - $orta) < 20) continue;
        $u = 'index.php?s=video&id=' . $v['id'];
        $m = 'İlk 24 saatte ' . sayi($n) . ' izlenme aldı. Bu kanalda normali ' . sayi($orta) . '.';
        if ($n >= $orta * 1.5) bildir($v['kullanici_id'], 'gun1-' . $v['id'], $v['kanal_ad'] . ': “' . $v['baslik'] . '” tuttu! 🚀', $m . ' Benzer konuda yeni film düşünebilirsin.', $u);
        elseif ($n <= $orta * .6) bildir($v['kullanici_id'], 'gun1-' . $v['id'], $v['kanal_ad'] . ': “' . $v['baslik'] . '” zayıf başladı', $m . ' Kapağı ve başlığı değiştirmek için en iyi zaman şimdi.', $u);
    }
}
const TEMIZLE_GUN = [0 => 'Kapalı', 3 => '3 gün sonra', 7 => '1 hafta sonra', 30 => '1 ay sonra'];
/** Yalnızca YouTube'un işleyip herkese açık gösterdiği filmin dosyasını siler. */
function depo_temizle(): void
{
    if (sistem('yt_anahtar') === '') return;
    $l = [];
    foreach (sorgu("SELECT v.*, k.kullanici_id, k.ad kanal_ad FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.temizle>0 AND v.dosya<>'' AND v.durum='yayinda' AND v.link<>'' AND v.yuk_boyut=0 AND v.yayin_an IS NOT NULL AND v.yayin_an < DATE_SUB(?, INTERVAL k.temizle DAY) LIMIT 50", [date('Y-m-d H:i:s')])->fetchAll() as $v) if (($y = yt_video_id($v['link'])) !== '') $l[$y] = $v;
    if (!$l) return;
    try { $g = array_column(yt_istek('videos', ['part' => 'status,contentDetails', 'id' => implode(',', array_keys($l)), 'maxResults' => 50]), null, 'id'); } catch (Hata $e) { error_log('Depo temizliği: ' . $e->getMessage()); return; }
    $ozet = [];
    foreach ($l as $y => $v) {
        $s = $g[$y]['status'] ?? null;
        if (!$s || ($s['uploadStatus'] ?? '') !== 'processed' || ($s['privacyStatus'] ?? '') !== 'public') continue;
        // Kısalmış ya da başka bir videoya bağlı film silinmez.
        $sure = yt_sure($g[$y]['contentDetails']['duration'] ?? '');
        if ($v['sure'] && $sure && abs($v['sure'] - $sure) > 5) continue;
        sorgu("UPDATE videolar SET dosya='', boyut=0, dosya_silindi=? WHERE id=?", [date('Y-m-d H:i:s'), $v['id']]);
        if (is_file($f = depo('video/' . $v['dosya']))) unlink($f);
        $ozet[$v['kullanici_id']][] = $v;
    }
    foreach ($ozet as $kid => $x) bildir($kid, 'temizlik-' . date('Y-m-d-H'), boyut(array_sum(array_column($x, 'boyut'))) . ' yer açıldı', count($x) . ' filmin dosyası silindi, hepsi YouTube\'da yayında: ' . mb_strimwidth(implode(', ', array_column($x, 'baslik')), 0, 300, '…'), 'index.php?s=pano');
}
function i_temizle_ayar(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    $g = (int)($_POST['gun'] ?? 0);
    if (!isset(TEMIZLE_GUN[$g])) throw new Hata('Seçim geçerli değil.');
    if ($g && !isset($_POST['anladim']) && !$k['temizle']) throw new Hata('Dosyaların kalıcı olarak silineceğini onayla.');
    sorgu('UPDATE kanallar SET temizle=? WHERE id=?', [$g, $k['id']]);
    git('index.php?s=kanal&id=' . $k['id'], $g ? 'Depo temizliği açık: dosyalar yayından ' . TEMIZLE_GUN[$g] . ' silinecek.' : 'Depo temizliği kapalı, dosyalar silinmez.');
}

/* ---------- Kanal sayfasındaki otomasyon kutuları ---------- */

function otomasyon_karti(array $k): void
{
    $p = plan_oku($k);
    $dil = array_filter(explode(',', $k['ceviri']));
    $ekip = (int)deger('SELECT COUNT(*) FROM ekip WHERE kanal_id=?', [$k['id']]);
    $yer = (int)deger("SELECT COALESCE(SUM(boyut),0) FROM videolar WHERE kanal_id=? AND durum='yayinda' AND link<>''", [$k['id']]);
    $bagli = $k['yt_yetki'] !== '';
    $l = [
        ['d-plan', 'takvim', 'sari', 'Yayın planı', $p ? 'Haftada ' . count($p) . ' film' : 'Gün ve saat seç', (bool)$p],
        !panelden_yayin() ? null : [$bagli ? 'd-oto' : '', 'roket', 'mor', 'Otomatik gönderim', !$bagli ? 'Önce hesabı bağla' : ($k['oto'] ? 'Açık' : 'Kapalı'), $bagli && $k['oto']],
        ['d-ceviri', 'dis', 'mavi', 'Çeviri', $dil ? count($dil) . ' dile çevriliyor' : 'Kapalı', (bool)$dil],
        ['d-temizle', 'depo', 'yesil', 'Depo temizliği', $k['temizle'] ? TEMIZLE_GUN[$k['temizle']] : 'Kapalı' . ($yer ? ', ' . boyut($yer) . ' açılabilir' : ''), (bool)$k['temizle']],
        ['d-ekip', 'kisiler', 'turuncu', 'Paylaş ve ekip', $ekip ? "$ekip kişi" : 'Yalnızca sen', $ekip > 0]]; $l = array_filter($l); ?>
<section class="ot-dizi" aria-label="Otomasyon"><?php foreach ($l as [$d, $ik, $renk, $ad, $m, $ac]): ?><<?= $d ? 'button type="button" data-ac="' . $d . '"' : 'a href="index.php?s=kanal-ekle&kanal=' . $k['id'] . '"' ?> class="ot r-<?= $renk ?>"><span class="ib r-<?= $renk ?>"><?= ikon($ik) ?></span><span><b><?= $ad ?></b><small><?= h($m) ?></small></span><i class="<?= $ac ? 'acik' : '' ?>"></i></<?= $d ? 'button' : 'a' ?>><?php endforeach ?></section>
<?php }
function otomasyon_dialoglari(array $k): void
{
    plan_dialog($k);
    ekip_dialog($k);
    $dil = explode(',', $k['ceviri']); ?>
<dialog id="d-ceviri"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>"><div><h2>Kendiliğinden çeviri</h2><p class="soluk">Yeni filmin başlığı ve açıklaması seçtiğin dillere çevrilip YouTube'a eklenir. En fazla 6 dil. Filmin kendi başlığı değişmez.</p></div>
  <?php if (!yz_acik()): ?><p class="bildirim b-uyari">Kendiliğinden çeviri için yapay zekâ anahtarı gerekiyor<?= ben()['yonetici'] ? ', <a href="index.php?s=kullanicilar">Yönetim</a> sayfasından ekleyebilirsin' : ', yönetici ekleyince çalışır' ?>. Şimdiden dilleri seçebilirsin.</p><?php endif ?>
  <div class="cv-yz"><?php foreach (CEVIRI_DIL as $a => $b): ?><label class="onay"><input type="checkbox" name="dil[]" value="<?= $a ?>" <?= in_array($a, $dil, true) ? 'checked' : '' ?>> <?= $b ?></label><?php endforeach ?></div>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="ceviri_ayar">Kaydet</button></div></form></dialog>
<dialog id="d-temizle"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>"><div><h2>Depo temizliği</h2><p class="soluk">Film YouTube'da herkese açık yayınlandıktan sonra buradaki video dosyası silinir. Başlık, kapak ve sayılar panelde kalır.</p></div>
  <label>Dosya ne zaman silinsin?<select name="gun"><?php foreach (TEMIZLE_GUN as $a => $b): ?><option value="<?= $a ?>" <?= (int)$k['temizle'] === $a ? 'selected' : '' ?>><?= $a ? "Yayından $b" : 'Silinmesin' ?></option><?php endforeach ?></select></label>
  <p class="bildirim b-uyari">Silinen dosya geri gelmez. YouTube'dan indirilen kopya daha düşük kalitede olur. Orijinali önemliyse başka yerde de sakla.</p>
  <?php if (!$k['temizle']): ?><label class="onay"><input type="checkbox" name="anladim"> Dosyaların kalıcı olarak silineceğini biliyorum</label><?php endif ?>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="temizle_ayar">Kaydet</button></div></form></dialog>
<?php }
