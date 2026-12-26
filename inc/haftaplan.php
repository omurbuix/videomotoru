<?php
// Kanalın haftalık yayın planı: hangi gün, saat kaçta. Hazır olmayan yayın için önceden uyarır.
declare(strict_types=1);

const PLAN_UYARI = [12 => '12 saat önce', 24 => '1 gün önce', 48 => '2 gün önce', 72 => '3 gün önce'];

/** Haftanın günü => saat. Pazartesi 1, Pazar 7. */
function plan_oku(array $k): array
{
    $o = [];
    foreach (json_decode((string)($k['plan'] ?? ''), true) ?: [] as $g => $s) if ((int)$g >= 1 && (int)$g <= 7 && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$s)) $o[(int)$g] = $s;
    ksort($o);
    return $o;
}
function plan_saati(array $k, string $gun): string { return plan_oku($k)[(int)date('N', strtotime($gun))] ?? (($k['oto_saat'] ?? '') ?: '18:00'); }
/** Önümüzdeki yayın yuvaları: [gün, saat, zaman, film ya da null] */
function plan_yuvalari(array $k, int $gun = 28): array
{
    $p = plan_oku($k);
    if (!$p) return [];
    $film = [];
    foreach (sorgu("SELECT v.*, EXISTS(SELECT 1 FROM yt_gonderim g WHERE g.video_id=v.id AND g.oturum<>'') gidiyor FROM videolar v WHERE v.kanal_id=? AND v.yayin_tarihi BETWEEN ? AND ? ORDER BY v.link='' , v.durum", [$k['id'], date('Y-m-d'), date('Y-m-d', strtotime("+$gun days"))]) as $v) $film[$v['yayin_tarihi']] ??= $v;
    $o = [];
    for ($i = 0; $i <= $gun; $i++) {
        $t = strtotime("+$i days", strtotime('today'));
        $g = date('Y-m-d', $t);
        if (!isset($p[(int)date('N', $t)])) continue;
        $z = strtotime($g . ' ' . $p[(int)date('N', $t)]);
        if ($z > time()) $o[] = [$g, $p[(int)date('N', $t)], $z, $film[$g] ?? null];
    }
    return $o;
}
/** Yayın yuvasındaki eksik; sorun yoksa boş metin. */
function plan_eksigi(array $k, ?array $v): string
{
    if (!$v) return 'Bu gün için film yok';
    if ($v['link'] !== '' || $v['durum'] === 'yayinda' || !empty($v['gidiyor'])) return '';
    if ($v['dosya'] === '') return $v['yuk_boyut'] ? 'Video dosyasının yüklemesi yarım' : 'Video dosyası yüklenmemiş';
    if ($v['kapak'] === '' && $v['yt_kapak'] === '') return 'Kapak yok';
    if ($v['oto_hata'] !== '') return $v['oto_hata'];
    if ($v['durum'] !== 'hazir') return 'Film "Yayına hazır" yapılmamış';
    if (!$k['oto']) return 'Film hazır ama otomatik gönderim kapalı, elle göndermelisin';
    return $k['yt_yetki'] === '' ? 'YouTube hesabı bağlı değil' : '';
}
function gun_adi(string $g): string { $f = (int)round((strtotime($g) - strtotime('today')) / 86400); return $f === 0 ? 'Bugün' : ($f === 1 ? 'Yarın' : date('j', strtotime($g)) . ' ' . AYLAR[(int)date('n', strtotime($g)) - 1] . ' ' . GUNLER[(int)date('N', strtotime($g)) - 1]); }
/** Zamanlanmış görev: süresi yaklaşan ve hazır olmayan yayınları bildirir. Eksik değişirse yeniden uyarır. */
function plan_uyar(): void
{
    foreach (sorgu("SELECT k.* FROM kanallar k JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1 WHERE k.plan<>''")->fetchAll() as $k) foreach (plan_yuvalari($k, 4) as [$g, $s, $z, $v]) {
        if ($z > time() + $k['plan_uyari'] * 3600 || ($e = plan_eksigi($k, $v)) === '') continue;
        bildir($k['kullanici_id'], 'plan-' . $k['id'] . '-' . $g . '-' . substr(md5($e), 0, 6), $k['ad'] . ': ' . gun_adi($g) . ' ' . $s . ' yayını hazır değil', ($v ? '“' . $v['baslik'] . '”: ' : '') . $e . '.', $v ? 'index.php?s=video&id=' . $v['id'] : 'index.php?s=takvim');
        // Son 6 saatte bir kez daha hatırlatılır.
        if ($z < time() + 21600) bildir($k['kullanici_id'], 'plan6-' . $k['id'] . '-' . $g, 'Son hatırlatma: ' . $k['ad'] . ' ' . $s, ($v ? '“' . $v['baslik'] . '”: ' : '') . $e . '.', $v ? 'index.php?s=video&id=' . $v['id'] : 'index.php?s=takvim');
    }
}
/** Tarihi olmayan filmleri sırayla plandaki boş günlere yerleştirir. */
function plan_diz(array $k): int
{
    $l = sorgu("SELECT id FROM videolar WHERE kanal_id=? AND yayin_tarihi IS NULL AND durum<>'yayinda' AND link='' AND dosya<>'' ORDER BY durum='hazir' DESC, sira, id", [$k['id']])->fetchAll(PDO::FETCH_COLUMN);
    $n = 0;
    foreach (plan_yuvalari($k, 180) as [$g, , $z, $v]) {
        if (!isset($l[$n])) break;
        if ($v || $z < time() + 3600) continue;
        sorgu("UPDATE videolar SET yayin_tarihi=?, oto_hata='' WHERE id=?", [$g, $l[$n++]]);
    }
    return $n;
}
function i_plan(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    $p = [];
    foreach (range(1, 7) as $g) if (isset($_POST["g$g"])) {
        $s = metin("s$g", 5);
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s)) throw new Hata(GUNLER[$g - 1] . ' için saat seç.');
        $p[$g] = $s;
    }
    $u = (int)($_POST['uyari'] ?? 24);
    if (!isset(PLAN_UYARI[$u])) throw new Hata('Uyarı süresi geçerli değil.');
    sorgu('UPDATE kanallar SET plan=?, plan_uyari=? WHERE id=?', [$p ? json_encode($p) : '', $u, $k['id']]);
    $n = $p && isset($_POST['diz']) ? plan_diz(kanalim($k['id'])) : 0;
    git('index.php?s=kanal&id=' . $k['id'], $p ? 'Plan kaydedildi: haftada ' . count($p) . ' film.' . ($n ? " $n film boş günlere yerleşti." : '') : 'Yayın planı kaldırıldı.');
}
function i_plan_diz(): never
{
    $k = kanalim((int)($_POST['kanal'] ?? 0));
    if (!plan_oku($k)) throw new Hata('Bu kanalın yayın planı yok. Önce kanal sayfasından planını kur.');
    $n = plan_diz($k);
    git('index.php?s=takvim', $n ? "$n film plandaki boş günlere yerleşti." : 'Dosyası yüklenmiş, tarihi olmayan film bulunamadı.');
}
function plan_dialog(array $k): void
{
    $p = plan_oku($k); ?>
<dialog id="d-plan"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>"><div><h2>Haftalık yayın planı</h2><p class="soluk">Film çıkacak günleri seç, saatini yaz. Saatler Türkiye saati.</p></div>
  <div class="dugmeler pl-hazir" role="group" aria-label="Hazır planlar"><?php foreach (['Haftada 1' => '5', 'Haftada 3' => '1,3,5', 'Hafta içi' => '1,2,3,4,5', 'Her gün' => '1,2,3,4,5,6,7'] as $a => $b): ?><button type="button" data-plan="<?= $b ?>"><?= $a ?></button><?php endforeach ?></div>
  <ul class="pl-gun"><?php foreach (GUNLER as $i => $g): $n = $i + 1; ?><li><label class="onay"><input type="checkbox" name="g<?= $n ?>" <?= isset($p[$n]) ? 'checked' : '' ?>> <?= $g ?></label><input type="time" name="s<?= $n ?>" value="<?= h($p[$n] ?? ($k['oto_saat'] ?: '18:00')) ?>" aria-label="<?= $g ?> saati"></li><?php endforeach ?></ul>
  <label>Film hazır değilse ne zaman uyarayım?<select name="uyari"><?php foreach (PLAN_UYARI as $a => $b): ?><option value="<?= $a ?>" <?= (int)$k['plan_uyari'] === $a ? 'selected' : '' ?>><?= $b ?></option><?php endforeach ?></select><small>Panelden, Telegram ve e-postadan. Son 6 saatte bir kez daha hatırlatılır</small></label>
  <label class="onay"><input type="checkbox" name="diz" checked> Dosyası hazır, tarihi olmayan filmleri boş günlere yerleştir</label>
  <?php if (!$k['oto']): ?><p class="bildirim b-bilgi">Filmlerin bu saatlerde kendiliğinden çıkması için Otomatik gönderim'i de aç.</p><?php endif ?>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="plan">Planı kaydet</button></div></form></dialog>
<?php }
/** Kanal sayfasında sıradaki yuvalar */
function plan_seridi(array $k): void
{
    $l = array_slice(plan_yuvalari($k, 35), 0, 7);
    if (!$l) return; ?>
<section class="panel"><div class="panel-ust"><div class="pb"><span class="ib r-sari"><?= ikon('takvim') ?></span><div><h2>Sıradaki yayınlar</h2><p class="soluk">Haftada <?= count(plan_oku($k)) ?> film</p></div></div><a class="soluk" href="index.php?s=takvim">Takvim</a></div>
<ol class="pl-serit"><?php foreach ($l as [$g, $s, , $v]): $e = plan_eksigi($k, $v); $u = $v ? kapak_url($v) : ''; ?><li class="<?= $e === '' ? 'tamam' : ($v ? 'eksik' : 'yok') ?>"><p><b><?= gun_adi($g) ?></b><small><?= $s ?></small></p><a href="<?= $v ? 'index.php?s=video&id=' . $v['id'] : 'index.php?s=video&kanal=' . $k['id'] . '&gun=' . $g ?>"><span class="kare"><?= $u ? '<img src="' . h($u) . '" alt="">' : ikon($v ? 'video' : 'arti') ?></span><b><?= h($v['baslik'] ?? 'Film ekle') ?></b></a><small><?= $e === '' ? 'Hazır' : h($e) ?></small></li><?php endforeach ?></ol></section>
<?php }
