<?php
// 4K sırası ekranları: genel sıra, filmin klipleri ve yan yana karşılaştırma.
declare(strict_types=1);

function klip_satiri(array $k, int $sahip, bool $film = false): void
{
    $benim = $sahip === ben()['id'];
    $d = ['yukleniyor' => 'taslak', 'bekliyor' => 'hazir', 'isleniyor' => 'isleniyor', 'bitti' => 'yayinda', 'hata' => 'hatali'][$k['durum']]; ?>
<li class="kl-<?= $k['durum'] ?>"><span class="kl-no"><?= $k['no'] ?></span><div class="kl-ad"><b><?= $film ? h($k['baslik']) . ', klip ' : 'Klip ' ?><?= $k['no'] ?></b><small><?= h(klip_yazisi($k, $sahip)) ?></small>
<?php if ($k['durum'] === 'isleniyor'): ?><span class="kl-cubuk" role="progressbar" aria-valuenow="<?= (int)$k['yuzde'] ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Klip <?= $k['no'] ?>"><i style="width:<?= max(2, round((float)$k['yuzde'], 1)) ?>%"></i></span><?php endif ?></div>
<span class="rozet kl-r <?= $d ?>"><?= ['yukleniyor' => 'Yükleniyor', 'bekliyor' => 'Sırada', 'isleniyor' => '4K yapılıyor', 'bitti' => '4K hazır', 'hata' => 'Olmadı'][$k['durum']] ?></span>
<div class="dugmeler"><?php if ($k['durum'] === 'bitti'): ?><a class="dugme" href="index.php?s=klip-karsi&id=<?= $k['id'] ?>">Karşılaştır</a><a class="dugme ana" href="index.php?s=medya&t=klip&id=<?= $k['id'] ?>&indir=1"><?= ikon('indir') ?>İndir</a><?php endif;
    if ($k['durum'] === 'bekliyor' && (klip_sirasi($sahip)['klip'][$k['id']]['onde'] ?? 0) > 1): ?><button type="button" data-klip-is="one" data-id="<?= $k['id'] ?>">Öne al</button><?php endif;
    if ($k['durum'] === 'hata'): ?><button type="button" data-klip-is="yeniden" data-id="<?= $k['id'] ?>">Yeniden dene</button><?php endif ?><button type="button" class="yalin" data-klip-is="sil" data-id="<?= $k['id'] ?>">Sil</button></div></li>
<?php }
function klip_kosulu(): string
{
    $i = (int)ben()['id'];
    return "(k.kullanici_id=$i OR k.id IN (SELECT kanal_id FROM ekip WHERE kullanici_id=$i AND yetki IN ('yukle','hepsi')))";
}
function klip_listesi(?array $film = null): void
{
    if ($film) $l = sorgu('SELECT q.*, v.baslik, k.kullanici_id FROM klipler q JOIN videolar v ON v.id=q.video_id JOIN kanallar k ON k.id=v.kanal_id WHERE q.video_id=? ORDER BY q.no', [$film['id']])->fetchAll();
    else $l = sorgu("SELECT q.*, v.baslik, k.kullanici_id FROM klipler q JOIN videolar v ON v.id=q.video_id JOIN kanallar k ON k.id=v.kanal_id WHERE " . klip_kosulu() . " AND q.durum IN ('isleniyor','bekliyor','yukleniyor','hata') ORDER BY FIELD(q.durum,'isleniyor','bekliyor','yukleniyor','hata'), q.sira, q.id LIMIT 200")->fetchAll();
    $canli = (bool)array_filter($l, fn($k) => in_array($k['durum'], ['isleniyor', 'bekliyor', 'yukleniyor'], true)); ?>
<div data-canli="<?= $canli ? 1 : 0 ?>"><?php if (!$film) pc_karti();
    if ($film && $l): $s = klip_sirasi((int)$film['kullanici_id']); $b = count(array_filter($l, fn($k) => $k['durum'] === 'bitti')); $son = array_filter(array_map(fn($k) => $s['klip'][$k['id']]['bitis'] ?? null, $l), fn($x) => $x !== null); ?><p class="kl-ozet"><b><?= $b ?> / <?= count($l) ?> klip 4K</b><span class="soluk"><?= $b === count($l) ? 'Hepsi hazır' : ($son && $s['acik'] ? 'Hepsi ' . klip_sure(max($son)) . ' sonra biter' : '') ?></span></p><?php endif;
    if (!$film): ?><section class="panel"><div class="panel-ust"><div><h2>Sıra</h2><p class="soluk"><?= ($n = count(array_filter($l, fn($k) => $k['durum'] === 'bekliyor'))) ? $n . ' klip bekliyor' : 'Bekleyen klip yok' ?></p></div></div><?php endif;
    if ($l): ?><ul class="kl"><?php foreach ($l as $k) klip_satiri($k, (int)$k['kullanici_id'], !$film) ?></ul><?php elseif (!$film): ?><p class="soluk ic">Claude onayladığın klibi gönderince ya da filmin sayfasından klip ekleyince burada görünür.</p><?php endif;
    if (!$film): ?></section><?php $bit = sorgu('SELECT q.*, v.baslik, k.kullanici_id FROM klipler q JOIN videolar v ON v.id=q.video_id JOIN kanallar k ON k.id=v.kanal_id WHERE ' . klip_kosulu() . " AND q.durum='bitti' ORDER BY q.bitti DESC LIMIT 12")->fetchAll(); if ($bit): ?><section class="panel"><div class="panel-ust"><div><h2>Son bitenler</h2><p class="soluk">İndirilen klip <?= KLIP_SONUC_GUN ?> gün sonra panelden silinir, indirilmeyen durur</p></div></div><ul class="kl"><?php foreach ($bit as $k) klip_satiri($k, (int)$k['kullanici_id'], true) ?></ul></section><?php endif; endif ?></div>
<?php }
function pc_karti(): void
{
    $s = klip_sirasi(ben()['id']); ?>
<section class="panel pc-k"><?php if (!$s['pc']): ?><div class="panel-ust"><div><h2>4K bilgisayarını ekle</h2><p class="soluk">Programı ekran kartı olan bilgisayara kur, kodu yaz. Gerisini kendi yapar.</p></div><button type="button" class="ana" data-ac="d-pc"><?= ikon('arti') ?>Bilgisayar ekle</button></div>
<?php else: foreach ($s['pc'] as $p): $iyi = $p['acik'] && $p['hazir'] && !$p['duraklat']; ?><div class="pc-s"><span class="pc-n <?= $iyi ? 'acik' : '' ?>"></span><div><b><?= h($p['ad']) ?></b><small class="soluk"><?= h(implode(', ', array_filter([$p['gpu'], $p['motor'] !== '' ? 'Motor: ' . $p['motor'] : '']))) ?></small><small><?= !$p['acik'] ? 'Kapalı, son görülme ' . once((string)$p['son']) . '. Açılınca sıra kaldığı yerden sürer.' : ($p['duraklat'] ? 'Duraklatıldı' : ($p['hazir'] ? 'Çalışıyor' : ($p['mesaj'] !== '' ? h($p['mesaj']) : 'Hazırlanıyor'))) ?></small></div>
<form method="post" class="dugmeler"><?= csrf() ?><input type="hidden" name="islem" value="isci_is"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button name="yap" value="durdur"><?= $p['duraklat'] ? 'Sürdür' : 'Duraklat' ?></button><button class="yalin" name="yap" value="sil">Kaldır</button></form></div><?php endforeach ?><p class="pc-ek"><button type="button" class="yalin" data-ac="d-pc">Başka bilgisayar ekle</button></p><?php endif ?></section>
<?php }
function s_klipler(): void
{
    ust('4K sırası', 'klipler'); ?>
<div class="baslik"><div><h1>4K sırası</h1><p class="soluk">Kanallarının klipleri kendi bilgisayarında sırayla 4K yapılır</p></div></div>
<div data-klipler="0"><?php klip_listesi() ?></div>
<dialog id="d-pc"><div class="form"><div><h2>4K bilgisayarı ekle</h2><p class="soluk">Ekran kartı olan Windows bilgisayarda yap.</p></div>
<ol class="pc-ad"><li><div><b>Programı indir ve aç</b><?php if (isci_surumu() !== ''): ?><div class="dugmeler"><a class="dugme ana" href="indir/FilmDeposu4K.exe" download><?= ikon('indir') ?>Windows programı</a></div><small class="soluk">Sürüm <?= h(isci_surumu()) ?></small><?php else: ?><small class="soluk">Program hazırlanıyor, birazdan burada olacak.</small><?php endif ?></div></li>
<li><div><b>Bu kodu programa yaz</b><output id="pc-kod">–</output><div class="dugmeler"><button type="button" id="pc-kod-al">Kod al</button></div><small class="soluk">15 dakika geçerli, bir kez kullanılır.</small></div></li></ol><p class="hata" id="pc-hata" role="alert"></p><div class="dugmeler sag"><button type="button" data-kapat>Kapat</button></div></div></dialog>
<script src="assets/klip.js?v=<?= filemtime(KOK . '/assets/klip.js') ?>" defer></script>
<?php alt();
}
/** Yalnızca listenin içi; sayfa birkaç saniyede bir bunu tazeler. */
function s_klip_liste(): never
{
    $f = (int)($_GET['film'] ?? 0);
    klip_listesi($f ? klip_filmim($f) : null);
    exit;
}
function klip_paneli(array $v): void
{ ?>
<section class="panel" id="klipler"><div class="panel-ust"><div><h2>4K klipler</h2><p class="soluk">Klipleri ekle, kendi bilgisayarında 4K olsun. Claude bitenleri "Film Deposu" klasörüne klip1, klip2 diye indirir.</p></div><a class="dugme" href="index.php?s=klipler">Bütün sıra</a></div>
<div data-klipler="<?= $v['id'] ?>"><?php klip_listesi($v) ?></div>
<div class="kl-ekle"><select id="kl-tarz" aria-label="Görüntü türü"><?php foreach (KLIP_TARZ as $a => $b): ?><option value="<?= $a ?>"><?= $b ?></option><?php endforeach ?></select><input type="file" id="kl-dosya" class="gizli" accept="video/*,.mkv,.avi" multiple><label class="dugme" for="kl-dosya"><?= ikon('yukle') ?>Klip ekle</label><span class="soluk" id="kl-durum" role="status"></span></div></section>
<script src="assets/klip.js?v=<?= filemtime(KOK . '/assets/klip.js') ?>" defer></script>
<?php }
function s_klip_karsi(): void
{
    $k = klibim((int)($_GET['id'] ?? 0));
    $v = klip_filmim($k['video_id']);
    if ($k['durum'] !== 'bitti') throw new Hata('Bu klip henüz 4K olmadı.');
    $l = array_filter(['kaynak' => $k['kaynak'] !== '' ? 'İlk hali' : '', 'sonuc' => '4K: ' . ($k['motor'] ?: 'panel'), 'karsi' => $k['karsi'] !== '' ? 'Senin eklediğin' : '']);
    $sol = isset($l['karsi']) ? 'karsi' : (isset($l['kaynak']) ? 'kaynak' : 'sonuc');
    ust('Karşılaştır', '', false, [[$v['baslik'], 'index.php?s=video&id=' . $v['id'] . '#klipler']]); ?>
<div class="baslik"><div><h1>Klip <?= $k['no'] ?>, yan yana</h1><p class="soluk">Çizgiyi sürükle. Yakınlaştırınca ayrıntı farkı daha iyi görünür.</p></div><div class="dugmeler"><button type="button" data-yakin aria-pressed="false">Yakınlaştır</button></div></div>
<section class="panel ks" data-adres="index.php?s=medya&t=klip&id=<?= $k['id'] ?>&h=" data-id="<?= $k['id'] ?>"><div class="ks-sec"><label>Solda<select id="ks-sol"><?php foreach ($l as $a => $b): ?><option value="<?= $a ?>" <?= $a === $sol ? 'selected' : '' ?>><?= h($b) ?></option><?php endforeach ?></select></label><label>Sağda<select id="ks-sag"><?php foreach ($l as $a => $b): ?><option value="<?= $a ?>" <?= $a === 'sonuc' ? 'selected' : '' ?>><?= h($b) ?></option><?php endforeach ?></select></label></div>
<div class="ks-alan"><div class="ks-ic"><video id="ks-b" muted loop playsinline></video><div class="ks-sol"><video id="ks-a" muted loop playsinline></video></div></div><i></i><input type="range" min="0" max="100" step="0.1" value="50" aria-label="Karşılaştırma çizgisi"></div>
<div class="dugmeler"><button type="button" class="ana" data-oynat>Oynat</button><input type="file" id="ks-dosya" class="gizli" accept="video/*"><label class="dugme" for="ks-dosya"><?= ikon('yukle') ?>Topaz'lı halini ekle</label><span class="soluk" id="ks-durum" role="status"></span></div></section>
<script src="assets/klip.js?v=<?= filemtime(KOK . '/assets/klip.js') ?>" defer></script>
<?php alt();
}
