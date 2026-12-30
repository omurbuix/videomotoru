<?php
// Hesap paylaşma: üye bütün kanallarını seçtiği üyelere yalnızca görmeleri için açar. Kimse başkasının kanalına yükleyemez.
declare(strict_types=1);

/** Bu kişinin yalnızca görebildiği kanalların koşulu (kanallar tablosunun takma adı: $t). */
function izlenen_sql(string $t = 'k'): string
{
    $i = (int)ben()['id'];
    return "($t.id IN (SELECT kanal_id FROM ekip WHERE kullanici_id=$i AND yetki='izle') OR $t.kullanici_id IN (SELECT sahip_id FROM hesap_paylas WHERE kullanici_id=$i))";
}
/** Başkasının kanalını görebiliyor mu? */
function ekip_izler(int $kanal): bool
{
    return (bool)deger('SELECT COUNT(*) FROM kanallar k WHERE k.id=? AND k.kullanici_id<>? AND ' . izlenen_sql(), [$kanal, ben()['id']]);
}
/** Yalnızca görebiliyor, film yükleme görevi yok. */
function yalniz_izler(int $kanal): bool { return ekip_izler($kanal) && !ekip_yetkili($kanal, 'yukle'); }

/** Kendi kanalları ve kendisiyle paylaşılanlar. Aynı kanal kendisinde de varsa bir kez gelir. */
function gorulen_kanallar(): array
{
    $kid = ben()['id'];
    $l = array_map(fn($k) => ['paylasilan' => $k['kullanici_id'] !== $kid] + $k, sorgu('SELECT k.*, u.ad sahip FROM kanallar k JOIN kullanicilar u ON u.id=k.kullanici_id WHERE k.kullanici_id=? OR ' . izlenen_sql() . ' ORDER BY k.kullanici_id=? DESC, k.izlenme DESC, k.ad', [$kid, $kid])->fetchAll());
    $var = [];
    return array_values(array_filter($l, function ($k) use (&$var) {
        if (!$k['paylasilan']) { if ($k['yt_id'] !== '') $var[$k['yt_id']] = 1; return true; }
        if ($k['yt_id'] === '') return true;
        if (isset($var[$k['yt_id']])) return false;
        return $var[$k['yt_id']] = true;
    }));
}
/** Aynı YouTube kanalını daha önce eklemiş üye. Gizli kanalın varlığı söylenmez. */
function kanal_sahibi(string $yt): ?array
{
    return $yt === '' ? null : surpriz_ham(fn() => satir("SELECT k.id, k.ad, k.kullanici_id, k.yt_yetki, u.ad sahip FROM kanallar k JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1 WHERE k.yt_id=? AND k.kullanici_id<>? AND k.gizli=0 ORDER BY k.yt_yetki<>'' DESC, k.id LIMIT 1", [$yt, ben()['id']]));
}
function diger_uyeler(): array { return sorgu('SELECT id, ad, eposta FROM kullanicilar WHERE aktif=1 AND id<>? ORDER BY ad', [ben()['id']])->fetchAll(); }
/** Girişte paylaşma ekranı gösterilsin mi? Panelde başka üye yoksa sormanın anlamı yok. */
function paylasim_bekler(): bool { return !ben()['paylas_tamam'] && deger('SELECT COUNT(*) FROM kullanicilar WHERE aktif=1 AND id<>?', [ben()['id']]); }

function i_hesap_paylas(): never
{
    $ben = ben()['id'];
    $sec = array_map('intval', is_array($_POST['kim'] ?? null) ? array_filter($_POST['kim'], 'is_scalar') : []);
    $sec = array_values(array_intersect(array_map('intval', array_column(diger_uyeler(), 'id')), $sec));
    $eski = array_map('intval', sorgu('SELECT kullanici_id FROM hesap_paylas WHERE sahip_id=?', [$ben])->fetchAll(PDO::FETCH_COLUMN));
    foreach (array_diff($eski, $sec) as $x) sorgu('DELETE FROM hesap_paylas WHERE sahip_id=? AND kullanici_id=?', [$ben, $x]);
    foreach (array_diff($sec, $eski) as $x) {
        sorgu('INSERT IGNORE INTO hesap_paylas (sahip_id,kullanici_id,olusma) VALUES (?,?,?)', [$ben, $x, date('Y-m-d H:i:s')]);
        bildir($x, 'hp-' . $ben . '-' . date('Ymd'), ben()['ad'] . ' hesabını seninle paylaştı', 'Kanallarının istatistiklerini, kapaklarını ve takvimini artık görebilirsin.', 'index.php?s=paylasim');
    }
    sorgu('UPDATE kullanicilar SET paylas_tamam=1, paylas_yeni=? WHERE id=?', [isset($_POST['yeni']) ? 1 : 0, $ben]);
    git(($_POST['don'] ?? '') === 'ilk' ? 'index.php' : 'index.php?s=paylasim', $sec ? 'Kanalların ' . count($sec) . ' kişiyle paylaşıldı.' : 'Kanallarını şu an kimseyle paylaşmıyorsun.');
}
/** Yeni açılan hesaba, "sonradan gelenlerle de paylaş" diyenlerin kanalları açılır. */
function yeni_uyeye_paylas(int $id): void
{
    sorgu('INSERT IGNORE INTO hesap_paylas (sahip_id,kullanici_id,olusma) SELECT id, ?, ? FROM kullanicilar WHERE paylas_yeni=1 AND aktif=1 AND id<>?', [$id, date('Y-m-d H:i:s'), $id]);
}
function eposta_ort(string $e): string { [$a, $b] = explode('@', $e, 2) + ['', '']; return mb_substr($a, 0, 2) . '•••@' . $b; }
function paylas_formu(bool $ilk): void
{
    $var = array_map('intval', sorgu('SELECT kullanici_id FROM hesap_paylas WHERE sahip_id=?', [ben()['id']])->fetchAll(PDO::FETCH_COLUMN)); ?>
<form method="post" class="form pay-form"><?= csrf() ?><input type="hidden" name="don" value="<?= $ilk ? 'ilk' : '' ?>">
  <ul class="pay-kim"><?php foreach (diger_uyeler() as $u): ?><li><label><input type="checkbox" name="kim[]" value="<?= $u['id'] ?>" <?= $ilk || in_array($u['id'], $var, true) ? 'checked' : '' ?>><?= avatar(['ad' => $u['ad'], 'yt_resim' => '']) ?><span><b><?= h($u['ad']) ?></b><small class="soluk"><?= h(eposta_ort($u['eposta'])) ?></small></span></label></li><?php endforeach ?></ul>
  <label class="onay"><input type="checkbox" name="yeni" <?= ben()['paylas_yeni'] ? 'checked' : '' ?>> Sonradan üye olanlarla da kendiliğinden paylaş</label>
  <ul class="pay-ne"><li class="var"><?= ikon('onay') ?>İstatistikleri, kapakları, filmleri ve takvimi görürler</li><li><?= ikon('kilit') ?>Film yükleyemez, hiçbir şeyi değiştiremezler</li><li><?= ikon('kilit') ?>Kazancını, yorumlarını ve film dosyalarını göremezler</li></ul>
  <button class="ana buyuk" name="islem" value="hesap_paylas"><?= $ilk ? 'Paylaş ve devam et' : 'Kaydet' ?></button></form>
<?php }
function s_paylas_ilk(): void
{
    kapi_modu();
    ust('Hesabını paylaş'); ?>
<div class="kur"><p class="marka"><?= logo(38) . h(ayar('site_adi')) ?></p>
<section class="panel kur-kart"><h1>Hesabını paylaş</h1><p class="soluk">Kanallarını kimler görsün? Herkes seçili geliyor, istemediğinin işaretini kaldır. Sonra Paylaşım sayfasından değiştirebilirsin.</p><?php paylas_formu(true) ?></section>
<?php cikis_satiri() ?></div>
<?php alt();
}
function s_paylasim(): void
{
    $g = [];
    foreach (gorulen_kanallar() as $k) if ($k['paylasilan']) $g[$k['kullanici_id']][] = $k;
    ust('Paylaşım', 'paylasim'); ?>
<div class="baslik"><div><h1>Paylaşım</h1><p class="soluk">Kim kimin kanalını görüyor?</p></div></div>
<?php if ($g): foreach ($g as $l): ?><section class="panel"><div class="panel-ust"><div class="kimlik"><?= avatar(['ad' => $l[0]['sahip'], 'yt_resim' => '']) ?><div><h2><?= h($l[0]['sahip']) ?></h2><p class="soluk"><?= count($l) ?> kanalını seninle paylaşıyor</p></div></div></div>
<ul class="pay-kanal"><?php foreach ($l as $k): ?><li><a href="index.php?s=kanal&id=<?= $k['id'] ?>"><?= avatar($k) ?><span><b><?= h($k['ad']) ?></b><small class="soluk"><?= $k['izlenme'] === null ? 'Sayılar bekleniyor' : sayi($k['izlenme']) . ' izlenme, ' . sayi((int)$k['abone']) . ' abone' ?></small></span></a><a class="dugme" href="index.php?s=analiz&kanal=<?= $k['id'] ?>"><?= ikon('grafik') ?>Analiz</a></li><?php endforeach ?></ul></section>
<?php endforeach; else: ?><div class="panel bos"><?= ikon('kisiler') ?><h2>Seninle paylaşılan kanal yok</h2><p class="soluk">Diğer üyeler hesabını paylaşınca kanalları burada görünür.</p></div><?php endif ?>
<section class="panel ic"><h2>Senin kanallarını kimler görüyor?</h2><?php if (diger_uyeler()) paylas_formu(false); else echo '<p class="soluk">Panelde senden başka üye yok.</p>' ?></section>
<?php alt();
}
/** YouTube'a bağlı olmayan kanal varken her sayfanın üstünde durur. */
function bagla_serit(array $kanallar): void
{
    if (!yt_gonderim_acik() || in_array($_GET['s'] ?? '', ['kanal-ekle', 'kur'], true)) return;
    $l = array_values(array_filter($kanallar, fn($k) => $k['yt_yetki'] === ''));
    if (!$l) return; ?>
<div class="bagla-serit"><?= ikon('dis') ?><p><b><?= count($l) === 1 ? h($l[0]['ad']) . ' YouTube hesabına bağlı değil' : count($l) . ' kanalın YouTube hesabına bağlı değil' ?></b><span>İzlenme saati, ülkeler, kapak tıklamaları ve kazanç hesabı bağlayınca gelir.</span></p><div class="dugmeler"><?php foreach (array_slice($l, 0, 3) as $k): ?><a class="dugme ana" href="index.php?s=kanal-ekle&kanal=<?= $k['id'] ?>"><?= count($l) === 1 ? 'Şimdi bağla' : h(mb_strimwidth($k['ad'], 0, 26, '…')) . ' bağla' ?></a><?php endforeach ?></div></div>
<?php }
