<?php
// Ekip: haftalık lig, ortak hedef, başarı kopyası ve filmlere bırakılan notlar.
declare(strict_types=1);

const HEDEF_TUR = ['izlenme' => 'izlenme', 'abone' => 'yeni abone', 'film' => 'yayınlanan film'];

/** Kanalın iki tarih arasındaki artışı. Kayıt yoksa null. */
function kanal_artis(int $kanal, string $bas, string $bit, string $ne = 'izlenme'): ?int
{
    $s = $ne === 'abone' ? 'abone' : 'izlenme';
    $b = deger("SELECT $s FROM kanal_gun WHERE kanal_id=? AND $s IS NOT NULL AND gun<=? ORDER BY gun DESC LIMIT 1", [$kanal, $bas]) ?? deger("SELECT $s FROM kanal_gun WHERE kanal_id=? AND $s IS NOT NULL AND gun>? AND gun<=? ORDER BY gun LIMIT 1", [$kanal, $bas, $bit]);
    $e = deger("SELECT $s FROM kanal_gun WHERE kanal_id=? AND $s IS NOT NULL AND gun<=? ORDER BY gun DESC LIMIT 1", [$kanal, $bit]);
    return $b === null || $e === null ? null : (int)$e - (int)$b;
}
/** Bütün üyelerin toplam ilerlemesi. Gizli kanal sayılmaz, aynı kanal iki kez sayılmaz. */
function hedef_ilerleme(array $h): int
{
    $bit = min($h['bit'], date('Y-m-d'));
    $l = sorgu("SELECT MIN(k.id) id FROM kanallar k JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1 WHERE k.gizli=0 GROUP BY IF(k.yt_id='', CONCAT('k', k.id), k.yt_id)")->fetchAll(PDO::FETCH_COLUMN);
    $t = 0;
    foreach ($l as $id) $t += $h['tur'] === 'film' ? (int)deger("SELECT COUNT(*) FROM videolar WHERE kanal_id=? AND durum='yayinda' AND yayin_tarihi BETWEEN ? AND ?", [$id, $h['bas'], $bit]) : max(0, (int)kanal_artis((int)$id, date('Y-m-d', strtotime($h['bas'] . ' -1 day')), $bit, $h['tur']));
    return $t;
}
function acik_hedef(): ?array { return satir('SELECT h.*, u.ad acan_ad FROM hedefler h LEFT JOIN kullanicilar u ON u.id=h.acan WHERE h.bit>=? ORDER BY h.id DESC LIMIT 1', [date('Y-m-d', time() - 3 * 86400)]); }
function i_hedef_koy(): never
{
    $tur = $_POST['tur'] ?? '';
    if (!is_string($tur) || !isset(HEDEF_TUR[$tur])) throw new Hata('Hedefin türünü seç.');
    $n = (int)preg_replace('/\D/', '', metin('hedef', 20));
    if ($n < 1 || $n > 10 ** 11) throw new Hata('Hedefi sayı olarak yaz.');
    $gun = in_array($_POST['sure'] ?? '', ['hafta', 'ay', '30'], true) ? $_POST['sure'] : 'ay';
    $bit = match ($gun) { 'hafta' => date('Y-m-d', strtotime('+6 days')), '30' => date('Y-m-d', strtotime('+29 days')), default => date('Y-m-t') };
    $bas = $gun === 'ay' ? date('Y-m-01') : date('Y-m-d');
    if (($h = acik_hedef()) && !$h['tamam'] && $h['bit'] >= date('Y-m-d') && $h['acan'] !== ben()['id'] && !ben()['yonetici']) throw new Hata('Süren bir hedef var. Onu yalnızca koyan kişi ya da yönetici değiştirebilir.');
    sorgu('DELETE FROM hedefler WHERE tamam IS NULL');
    sorgu('INSERT INTO hedefler (tur,hedef,bas,bit,acan) VALUES (?,?,?,?,?)', [$tur, $n, $bas, $bit, ben()['id']]);
    foreach (sorgu('SELECT id FROM kullanicilar WHERE aktif=1 AND id<>?', [ben()['id']])->fetchAll(PDO::FETCH_COLUMN) as $u) bildir((int)$u, 'hedef-' . $tur . '-' . date('YmdHi'), 'Yeni ortak hedef: ' . sayi($n) . ' ' . HEDEF_TUR[$tur], ben()['ad'] . ' hedefi koydu. Son gün ' . date('d.m.Y', strtotime($bit)) . '.', 'index.php?s=lig');
    git('index.php?s=lig', 'Hedef konuldu.');
}
function hedef_bak(): void
{
    $h = acik_hedef();
    if (!$h || $h['tamam'] || hedef_ilerleme($h) < $h['hedef']) return;
    sorgu('UPDATE hedefler SET tamam=? WHERE id=?', [date('Y-m-d H:i:s'), $h['id']]);
    foreach (sorgu('SELECT id FROM kullanicilar WHERE aktif=1')->fetchAll(PDO::FETCH_COLUMN) as $u) bildir((int)$u, 'hedefoldu-' . $h['id'], 'Hedefe ulaştınız! 🎉', 'Hep birlikte ' . sayi($h['hedef']) . ' ' . HEDEF_TUR[$h['tur']] . '. Yeni hedefi koyma zamanı.', 'index.php?s=lig');
}
function hedef_karti(): void
{
    $h = acik_hedef(); ?>
<section class="panel hedef"><?php if ($h): $x = hedef_ilerleme($h); $y = min(100, $x / $h['hedef'] * 100); $kal = max(0, (int)ceil((strtotime($h['bit'] . ' 23:59') - time()) / 86400)); $gec = max(1, (int)floor((time() - strtotime($h['bas'])) / 86400) + 1); $top = max(1, (int)round((strtotime($h['bit']) - strtotime($h['bas'])) / 86400) + 1); ?>
<div class="panel-ust"><div><h2>Ortak hedef: <?= sayi($h['hedef']) . ' ' . HEDEF_TUR[$h['tur']] ?></h2><p class="soluk"><?= $h['tamam'] ? 'Tamamlandı, helal olsun' : ($kal ? "$kal gün kaldı" : 'Süre doldu') ?><?= $h['acan_ad'] ? '. ' . h($h['acan_ad']) . ' koydu' : '' ?></p></div><button type="button" data-ac="d-hedef">Yeni hedef</button></div>
<div class="hd-cubuk<?= $y >= 100 ? ' dolu' : '' ?>" role="progressbar" aria-valuenow="<?= floor($y) ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Ortak hedef"><i style="width:<?= round($y, 1) ?>%"></i></div>
<p class="hd-alt"><b><?= sayi($x) ?></b><span class="soluk"><?php if ($y >= 100) echo 'Hedef geçildi'; elseif (!$kal) echo '%' . floor($y) . ' tamamlandı'; else { $son = $x / $gec * $top; echo $son >= $h['hedef'] ? 'Bu tempoyla yetişiyor' : 'Yetişmek için günde ' . sayi(ceil(($h['hedef'] - $x) / $kal)) . ' gerekiyor, şu an ' . sayi($x / $gec); } ?></span><b>%<?= floor($y) ?></b></p>
<?php else: ?><div class="panel-ust"><div><h2>Ortak hedef koyun</h2><p class="soluk">Bütün kanalların toplamı bir çubukta dolar, tamamlanınca herkese haber gider.</p></div><button type="button" class="ana" data-ac="d-hedef">Hedef koy</button></div><?php endif ?></section>
<dialog id="d-hedef"><form method="post" class="form"><?= csrf() ?><div><h2>Ortak hedef</h2><p class="soluk">Üyelerin bütün kanalları birlikte sayılır.</p></div>
<label>Neyi sayalım?<select name="tur"><option value="izlenme">İzlenme</option><option value="abone">Yeni abone</option><option value="film">Yayınlanan film</option></select></label><label>Kaç olsun?<input name="hedef" inputmode="numeric" placeholder="1.000.000" required maxlength="15"></label>
<label>Ne kadar sürsün?<select name="sure"><option value="ay">Bu ay sonuna kadar</option><option value="hafta">7 gün</option><option value="30">30 gün</option></select></label>
<div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="hedef_koy">Hedefi koy</button></div></form></dialog>
<?php }

/* ---------- Lig ---------- */

function s_lig(): void
{
    $sira = in_array($_GET['sira'] ?? '', ['abone', 'buyume'], true) ? $_GET['sira'] : 'izlenme';
    $bug = date('Y-m-d'); $h1 = date('Y-m-d', strtotime('-7 days')); $h2 = date('Y-m-d', strtotime('-14 days'));
    $kanallar = array_values(array_filter(gorulen_kanallar(), fn($k) => !$k['gizli']));
    $l = [];
    foreach ($kanallar as $k) {
        $a = max(0, (int)kanal_artis($k['id'], $h1, $bug)); $b = kanal_artis($k['id'], $h2, $h1);
        $l[] = ['k' => $k, 'izlenme' => $a, 'abone' => (int)kanal_artis($k['id'], $h1, $bug, 'abone'), 'buyume' => $b >= 50 ? round(($a / $b - 1) * 100) : null, 'film' => (int)deger("SELECT COUNT(*) FROM videolar WHERE kanal_id=? AND durum='yayinda' AND yayin_tarihi>?", [$k['id'], $h1])];
    }
    usort($l, fn($x, $y) => ($y[$sira] ?? -INF) <=> ($x[$sira] ?? -INF) ?: $y['izlenme'] <=> $x['izlenme']);
    $kisi = [];
    foreach ($l as $x) { $kisi[$x['k']['sahip']] ??= ['izlenme' => 0, 'abone' => 0, 'film' => 0]; foreach (['izlenme', 'abone', 'film'] as $a) $kisi[$x['k']['sahip']][$a] += $x[$a]; }
    uasort($kisi, fn($x, $y) => $y['izlenme'] <=> $x['izlenme']);
    $id = array_column($kanallar, 'id') ?: [0];
    $f = satir('SELECT v.*, k.ad kanal_ad, u.ad sahip, x.izlenme-y.izlenme artis FROM videolar v JOIN kanallar k ON k.id=v.kanal_id JOIN kullanicilar u ON u.id=k.kullanici_id JOIN video_gun x ON x.video_id=v.id AND x.gun=(SELECT MAX(gun) FROM video_gun a WHERE a.video_id=v.id) JOIN video_gun y ON y.video_id=v.id AND y.gun=(SELECT MIN(gun) FROM video_gun b WHERE b.video_id=v.id AND b.gun>=?) WHERE k.id IN (' . implode(',', $id) . ') ORDER BY artis DESC LIMIT 1', [$h1]);
    ust('Ekip ligi', 'lig', true); ?>
<div class="baslik"><div><h1>Ekip ligi</h1><p class="soluk">Son 7 gün. Seninle paylaşılan kanallar da yarışır.</p></div></div>
<?php hedef_karti();
    if (count($kisi) > 1): $e = max(1, max(array_column($kisi, 'izlenme'))); $i = 0; ?><section class="kursu" aria-label="Üyeler"><?php foreach (array_slice($kisi, 0, 5, true) as $ad => $x): $i++; ?><article class="panel sira-<?= $i ?>"><span class="ku-no"><?= $i ?></span><?= avatar(['ad' => $ad, 'yt_resim' => '']) ?><b><?= h($ad) ?></b><strong><?= sayi($x['izlenme']) ?></strong><small class="soluk"><?= sprintf('%+d', $x['abone']) ?> abone, <?= $x['film'] ?> film</small><i style="width:<?= round($x['izlenme'] / $e * 100) ?>%"></i></article><?php endforeach ?></section><?php endif;
    if ($f && $f['artis'] > 0): ?><section class="panel hafta-film"><span class="kare"><img src="<?= h(kapak_url($f)) ?>" alt=""></span><div><p class="soluk">Haftanın filmi</p><h2><a href="index.php?s=video&id=<?= $f['id'] ?>"><?= h($f['baslik']) ?></a></h2><p><b><?= sayi($f['artis']) ?></b> izlenme aldı. <?= h($f['kanal_ad']) ?>, <?= h($f['sahip']) ?></p></div></section><?php endif ?>
<section class="panel"><div class="panel-ust arac"><h2>Kanallar</h2><div class="secim" role="group" aria-label="Sıralama"><?php foreach (['izlenme' => 'İzlenme', 'abone' => 'Abone', 'buyume' => 'Büyüme'] as $a => $b): ?><a href="index.php?s=lig&sira=<?= $a ?>" <?= $sira === $a ? 'aria-current="true"' : '' ?>><?= $b ?></a><?php endforeach ?></div></div>
<?php if (!$l): ?><p class="soluk ic">Kanal eklenince sıralama burada başlar.</p><?php else: ?><div class="tablo"><table><thead><tr><th scope="col">Sıra</th><th scope="col">Kanal</th><th scope="col" class="s">İzlenme</th><th scope="col" class="s d-ek">Abone</th><th scope="col" class="s d-ek">Önceki haftaya göre</th><th scope="col" class="s d-ek">Film</th></tr></thead><tbody>
<?php foreach ($l as $i => $x): $k = $x['k']; ?><tr><td><span class="ku-no k<?= $i + 1 ?>"><?= $i + 1 ?></span></td><td><div class="v"><?= avatar($k) ?><div><a class="ad" href="index.php?s=kanal&id=<?= $k['id'] ?>"><?= h($k['ad']) ?></a><p class="soluk"><?= h($k['sahip']) ?></p></div></div></td><td class="s"><b><?= sayi($x['izlenme']) ?></b></td><td class="s d-ek"><?= sprintf('%+d', $x['abone']) ?></td><td class="s d-ek"><?= $x['buyume'] === null ? '–' : '<span class="' . ($x['buyume'] >= 0 ? 'arti' : 'eksi') . '">' . sprintf('%+d%%', $x['buyume']) . '</span>' ?></td><td class="s d-ek"><?= $x['film'] ?></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></section>
<?php basari_kopyasi($kanallar);
    alt();
}

/* ---------- Başarı kopyası ---------- */

/** Tutan filmin kanalın diğer filmlerinden ayrılan yanları. */
function basari_nedenleri(array $v, array $l): array
{
    $n = [];
    $sure = array_filter(array_column($l, 'sure'), fn($x) => (int)$x > 180);
    if (count($sure) >= 5 && $v['sure']) { $o = ortanca(array_values($sure)); $y = $v['sure'] / $o; if ($y >= 1.25 || $y <= .75) $n[] = ['saat', 'Süresi ' . sure((int)$v['sure']) . ', kanaldaki filmlerden ' . ($y > 1 ? 'uzun' : 'kısa')]; }
    if (preg_match('/\?/', $v['baslik'])) $n[] = ['kalem', 'Başlık bir soru soruyor'];
    elseif (preg_match('/\d/', $v['baslik'])) $n[] = ['kalem', 'Başlıkta sayı var'];
    $g = array_intersect_key(kelime_gucu($v['kanal_id'], 0), array_flip(kelimeler($v['baslik'])));
    if ($g) { arsort($g); if (reset($g) >= 1.3) $n[] = ['ara', 'Konusu tutuyor: “' . array_key_first($g) . '” geçen filmler ' . number_format(reset($g), 1, ',', '.') . ' kat izleniyor']; }
    if ($v['yayin_an']) $n[] = ['takvim', GUNLER[(int)date('N', strtotime($v['yayin_an'])) - 1] . ' günü saat ' . date('H:i', strtotime($v['yayin_an'])) . '\'de yayınlanmış'];
    if ($v['kapak'] && is_file(depo('kapak/' . $v['kapak'])) && ($o = kapak_olc(depo('kapak/' . $v['kapak'])))) { $s = array_filter([$o['renk'] >= 42 ? 'canlı renkli' : '', $o['kars'] >= 55 ? 'güçlü karşıtlıklı' : '', $o['kalabalik'] < 14 ? 'sade' : '', $o['isik'] < 70 ? 'karanlık' : '']); if ($s) $n[] = ['resim', 'Kapağı ' . implode(', ', $s)]; }
    $y = array_filter(array_column($l, 'ort_yuzde'), fn($x) => $x !== null);
    if ($v['ort_yuzde'] !== null && count($y) >= 5 && $v['ort_yuzde'] >= ortanca(array_values($y)) * 1.12) $n[] = ['oynat', 'İzleyen kalıyor: ortalama %' . sayi($v['ort_yuzde']) . ' izleniyor'];
    $k = kapak_ozet($l)[$v['id']] ?? null;
    if ($k && $k['k'] !== null && $k['k'] >= 1.15) $n[] = ['goz', 'Kapağı ' . yuzde($k['o']) . ' tıklanıyor, kanal ortalaması ' . yuzde($k['ort'])];
    return $n;
}
function basari_kopyasi(array $kanallar): void
{
    if (!$kanallar) return;
    $l = sorgu('SELECT v.*, k.ad kanal_ad, u.ad sahip FROM videolar v JOIN kanallar k ON k.id=v.kanal_id JOIN kullanicilar u ON u.id=k.kullanici_id WHERE k.id IN (' . implode(',', array_column($kanallar, 'id')) . ") AND v.durum='yayinda'")->fetchAll();
    $p = array_filter(film_puanlari($l), fn($x) => $x >= 1.5);
    $id = array_column($l, null, 'id');
    $p = array_filter($p, fn($x, $i) => $id[$i]['yayin_tarihi'] >= date('Y-m-d', strtotime('-120 days')), ARRAY_FILTER_USE_BOTH);
    arsort($p); ?>
<h2 class="ara-baslik">Tutan filmlerden kopya çek</h2>
<?php if (!$p): ?><div class="panel ic"><p class="soluk">Bir film kanalının olağanının en az 1,5 katı izlenince farkları burada çıkar. Karşılaştırma için kanalda 6 film ve filmin yayınından 7 gün geçmesi gerekiyor.</p></div><?php return; endif ?>
<div class="kopya"><?php foreach (array_slice($p, 0, 6, true) as $i => $x): $v = $id[$i]; $n = basari_nedenleri($v, array_filter($l, fn($a) => $a['kanal_id'] === $v['kanal_id'])); ?>
<article class="panel"><a class="kare" href="index.php?s=video&id=<?= $i ?>"><img src="<?= h(kapak_url($v)) ?>" alt="" loading="lazy"><em><?= number_format($x, 1, ',', '.') ?> kat</em></a><div><h3><a href="index.php?s=video&id=<?= $i ?>"><?= h($v['baslik']) ?></a></h3><p class="soluk"><?= h($v['kanal_ad']) ?>, <?= h($v['sahip']) ?></p>
<ul><?php foreach (array_slice($n, 0, 5) as [$ik, $m]): ?><li><?= ikon($ik) ?><?= h($m) ?></li><?php endforeach ?></ul>
<button type="button" data-kopya="<?= h('“' . $v['baslik'] . '” filmi kanalının olağanından ' . number_format($x, 1, ',', '.') . " kat çok izlendi. Öne çıkan yanları:\n- " . implode("\n- ", array_column($n, 1)) . "\n\nBenim kanalım için bu yanları kullanan, aynısı olmayan 5 yeni film fikri ver. Her biri için 3 başlık ve bir kapak tarifi yaz.") ?>"><?= ikon('yildiz') ?>Claude için kopyala</button></div></article><?php endforeach ?></div>
<p class="soluk">Bunlar filmin diğerlerinden farklı yanları. Başarının kesin nedeni olmayabilir, denemek için ipucu.</p>
<?php }

/* ---------- Filmlere not ---------- */

function i_film_not(): never
{
    $v = video_oku((int)($_POST['id'] ?? 0));
    $m = metin('metin', 500, true, 'Not');
    if (deger('SELECT COUNT(*) FROM film_not WHERE kullanici_id=? AND zaman>?', [ben()['id'], date('Y-m-d H:i:s', time() - 3600)]) >= 40) throw new Hata('Bir saatte çok fazla not yazdın. Biraz sonra devam et.');
    sorgu('INSERT INTO film_not (video_id,kullanici_id,metin,zaman) VALUES (?,?,?,?)', [$v['id'], ben()['id'], $m, date('Y-m-d H:i:s')]);
    $n = (int)db()->lastInsertId();
    $kim = [(int)$v['kullanici_id'], ...array_map('intval', sorgu('SELECT DISTINCT kullanici_id FROM film_not WHERE video_id=?', [$v['id']])->fetchAll(PDO::FETCH_COLUMN))];
    foreach (array_unique($kim) as $u) if ($u !== ben()['id']) bildir($u, 'not-' . $n, ben()['ad'] . ': “' . mb_strimwidth($v['baslik'], 0, 50, '…') . '” için not', $m, 'index.php?s=video&id=' . $v['id'] . '#notlar');
    git('index.php?s=video&id=' . $v['id'] . '#notlar', 'Not eklendi.');
}
function i_film_not_is(): never
{
    $n = satir('SELECT * FROM film_not WHERE id=?', [(int)($_POST['not'] ?? 0)]) ?? throw new Hata('Bu not artık yok.');
    $v = video_oku($n['video_id']);
    $sahip = $v['kullanici_id'] === ben()['id'];
    if (($_POST['yap'] ?? '') === 'sil') { if (!$sahip && $n['kullanici_id'] !== ben()['id']) throw new Hata('Yalnızca kendi notunu silebilirsin.'); sorgu('DELETE FROM film_not WHERE id=?', [$n['id']]); }
    else { if (!$sahip) throw new Hata('Notu yalnızca film sahibi kapatabilir.'); sorgu('UPDATE film_not SET tamam=1-tamam WHERE id=?', [$n['id']]); }
    git('index.php?s=video&id=' . $v['id'] . '#notlar');
}
function not_paneli(array $v): void
{
    $l = sorgu('SELECT n.*, u.ad FROM film_not n JOIN kullanicilar u ON u.id=n.kullanici_id WHERE n.video_id=? ORDER BY n.tamam, n.id DESC LIMIT 60', [$v['id']])->fetchAll();
    $sahip = $v['kullanici_id'] === ben()['id']; ?>
<section class="panel ic f-not" id="notlar"><h2>Ekipten notlar<?php if ($a = count(array_filter($l, fn($n) => !$n['tamam']))): ?> <span class="sayac"><?= $a ?></span><?php endif ?></h2>
<form method="post" class="sc-ekle"><?= csrf() ?><input type="hidden" name="id" value="<?= $v['id'] ?>"><input name="metin" maxlength="500" required placeholder="Kapakta yüz daha büyük olsun gibi…" aria-label="Not"><button name="islem" value="film_not">Not bırak</button></form>
<?php if ($l): ?><ul><?php foreach ($l as $n): ?><li class="<?= $n['tamam'] ? 'tamam' : '' ?>"><?= avatar(['ad' => $n['ad'], 'yt_resim' => '']) ?><div><p><b><?= h($n['ad']) ?></b> <small class="soluk"><?= date('d.m H:i', strtotime($n['zaman'])) ?></small></p><p><?= nl2br(h($n['metin'])) ?></p></div><form method="post"><?= csrf() ?><input type="hidden" name="islem" value="film_not_is"><input type="hidden" name="not" value="<?= $n['id'] ?>"><?php if ($sahip): ?><button name="yap" value="tamam"><?= $n['tamam'] ? 'Geri aç' : 'Yapıldı' ?></button><?php endif; if ($sahip || $n['kullanici_id'] === ben()['id']): ?><button class="yalin" name="yap" value="sil">Sil</button><?php endif ?></form></li><?php endforeach ?></ul><?php endif ?></section>
<?php }
