<?php
// Büyük görseller: hedef göstergesi, film akışı, film nabzı ve hazırlık halkası.
declare(strict_types=1);

const HAZIRLIK = ['dosya' => 'Video dosyası', 'kapak' => 'Kapak', 'baslik' => 'Başlık en fazla 100 harf', 'aciklama' => 'Açıklama', 'etiket' => 'Etiketler', 'tarih' => 'Yayın tarihi'];
function hazirlik(array $v): array
{
    return ['dosya' => $v['dosya'] !== '', 'kapak' => $v['kapak'] !== '', 'baslik' => $v['baslik'] !== '' && mb_strlen($v['baslik']) <= 100, 'aciklama' => mb_strlen($v['aciklama']) >= 40, 'etiket' => trim($v['etiketler']) !== '', 'tarih' => !empty($v['yayin_tarihi'])];
}
function halka(int $y): string { return '<span class="halka' . ($y >= 100 ? ' tam' : '') . '" style="--y:' . $y . '" role="img" aria-label="Yüzde ' . $y . ' hazır"><b>' . $y . '</b></span>'; }

/** Yarım daire gösterge: dolu kısım, bu tempoyla 30 günde gelecek kısım, kalan. */
function gosterge(float $var, float $gelecek, float $hedef, string $alt): void
{
    $a = min(100, $var / $hedef * 100);
    $b = min(100, ($var + $gelecek) / $hedef * 100);
    $yol = 'M20 110 A90 90 0 0 1 200 110'; ?>
<svg class="gosterge-y" viewBox="0 0 220 124" role="img" aria-label="Hedefin yüzde <?= floor($a) ?> kadarı tamam"><defs><pattern id="tarama" width="7" height="7" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="7" height="7" class="tz"/><rect width="3.500" height="7" class="tc"/></pattern></defs>
<path d="<?= $yol ?>" class="g-bos"/><?php if ($b > $a): ?><path d="<?= $yol ?>" class="g-gelecek" pathLength="100" stroke-dasharray="<?= round($b, 1) ?> 200"/><?php endif; if ($a > 0): ?><path d="<?= $yol ?>" class="g-dolu" pathLength="100" stroke-dasharray="<?= round($a, 1) ?> 200"/><?php endif ?>
<text x="110" y="92" class="g-sayi">%<?= floor($a) ?></text><text x="110" y="112" class="g-alt"><?= h($alt) ?></text></svg>
<?php }

/** Filmler hangi seriden, hangi uzunluktan geliyor ve nasıl sonuçlanıyor? */
function akis_verisi(array $kanallar, array $videolar): array
{
    $puan = film_puanlari($videolar);
    $seri = array_column(sorgu('SELECT s.id, s.ad FROM seriler s JOIN kanallar k ON k.id=s.kanal_id WHERE k.kullanici_id=?', [ben()['id']])->fetchAll(), 'ad', 'id');
    $kanalAd = array_column($kanallar, 'ad', 'id');
    $cok = count($kanallar) > 1;
    $o = [];
    foreach ($videolar as $v) {
        if (!isset($puan[$v['id']])) continue;
        $d = (int)$v['sure'] / 60;
        $o[] = [$seri[$v['seri_id'] ?? 0] ?? ($cok ? $kanalAd[$v['kanal_id']] : 'Serisiz filmler'), $d < 10 ? '10 dakikadan kısa' : ($d < 12.5 ? '10–12 dakika' : ($d < 15 ? '12–15 dakika' : '15 dakikadan uzun')), ($p = $puan[$v['id']]) >= 1.25 ? 'Çok izlendi' : ($p >= .75 ? 'Normal' : 'Az izlendi'), (int)$v['izlenme']];
    }
    return $o;
}
function akis_karti(array $kanallar, array $videolar): bool
{
    $l = akis_verisi($kanallar, $videolar);
    if (count($l) < 8) return false;
    $tut = [];
    foreach ($l as $x) { $tut[$x[0]][0] = ($tut[$x[0]][0] ?? 0) + 1; $tut[$x[0]][1] = ($tut[$x[0]][1] ?? 0) + ($x[2] === 'Çok izlendi' ? 1 : 0); }
    $a = array_filter($tut, fn($x) => $x[0] >= 3);
    uasort($a, fn($x, $y) => $y[1] / $y[0] <=> $x[1] / $x[0]);
    $iyi = array_key_first($a);
    $n = count(array_filter($l, fn($x) => $x[2] === 'Çok izlendi')); ?>
<section class="panel akis-panel"><div class="panel-ust"><div><h2>Film akışı</h2><p class="soluk">Filmler nereden geliyor, ne uzunlukta ve sonuç ne oluyor</p></div><div class="secim" role="group" aria-label="Ölçü"><button data-akis="1" aria-pressed="true">İzlenme</button><button data-akis="0" aria-pressed="false">Film</button></div></div>
<dl class="mini"><div><dt>Tutan film</dt><dd>%<?= round($n / count($l) * 100) ?></dd><small><?= count($l) ?> filmin <?= $n ?> tanesi</small></div><?php if ($iyi !== null && $tut[$iyi][1]): ?><div><dt>En güçlü kaynak</dt><dd><?= h(mb_strimwidth((string)$iyi, 0, 26, '…')) ?></dd><small><?= $tut[$iyi][0] ?> filmin <?= $tut[$iyi][1] ?> tanesi tuttu</small></div><?php endif ?></dl>
<div class="akis-kap"><div id="akis" data-veri="<?= h(json_encode($l, JSON_UNESCAPED_UNICODE)) ?>"></div></div></section>
<?php return true;
}

/** Son 60 günün filmleri: sağa gittikçe eskiyor, büyük baloncuk son 7 günde daha çok izleniyor. */
function nabiz_karti(array $kanallar, array $videolar): bool
{
    $seri = array_column(sorgu('SELECT s.id, s.ad FROM seriler s JOIN kanallar k ON k.id=s.kanal_id WHERE k.kullanici_id=?', [ben()['id']])->fetchAll(), 'ad', 'id');
    $ka = array_column($kanallar, 'ad', 'id');
    $gun = fn(array $v) => (int)floor((strtotime(date('Y-m-d')) - strtotime($v['yayin_tarihi'])) / 86400);
    $s = [];
    $son = [];
    foreach ($videolar as $v) {
        if ($v['durum'] !== 'yayinda' || !$v['yayin_tarihi'] || ($g = $gun($v)) < 0) continue;
        $ad = $seri[$v['seri_id'] ?? 0] ?? $ka[$v['kanal_id']] ?? $v['kanal_ad'];
        $son[$ad] = min($son[$ad] ?? 9999, $g);
        if ($g <= 60) $s[$ad][] = $v + ['gun' => $g];
    }
    if (count($s, COUNT_RECURSIVE) - count($s) < 4) return false;
    uasort($s, fn($a, $b) => count($b) <=> count($a));
    $s = array_slice($s, 0, 5, true);
    $artis = array_filter(video_artisi(array_column(array_merge(...array_values($s)), 'id')));
    $deger = fn($v) => $artis ? ($artis[$v['id']] ?? 0) : (int)$v['izlenme'];
    $enb = max(1, ...array_map($deger, array_merge(...array_values($s)))); ?>
<section class="panel nabiz-panel"><div class="panel-ust"><div><h2>Film nabzı</h2><p class="soluk">Her baloncuk bir film. Büyük olan <?= $artis ? 'son 7 günde' : 'toplamda' ?> daha çok izlenmiş</p></div><a class="soluk" href="index.php?s=takvim">Takvimi aç</a></div>
<div class="nabiz"><div class="n-eski" aria-hidden="true"></div><?php foreach ($s as $ad => $l): usort($l, fn($a, $b) => $a['gun'] <=> $b['gun']); $onceki = [-99, 0]; ?>
<div class="n-serit"><p><b><?= h((string)$ad) ?></b><small><?= count($l) ?> film<?= $son[$ad] > 14 ? '' : ', son yayın ' . ($son[$ad] === 0 ? 'bugün' : $son[$ad] . ' gün önce') ?></small><?php if ($son[$ad] > 14): ?><em>Yeni bölüm zamanı</em><?php endif ?></p><div class="n-alan"><?php foreach ($l as $v): $r = (int)round(26 + 26 * sqrt($deger($v) / $enb)); $x = $v['gun'] / 60 * 100; $kat = $x - $onceki[0] < 6 ? ($onceki[1] + 1) % 3 : 0; $onceki = [$x, $kat]; ?><a href="index.php?s=video&id=<?= $v['id'] ?>" class="<?= $deger($v) >= $enb * .5 ? 'sicak' : ($v['gun'] > 30 ? 'soguk' : '') ?>" style="left:<?= round($x, 1) ?>%;width:<?= $r ?>px;height:<?= $r ?>px;top:<?= [50, 30, 70][$kat] ?>%" title="<?= h($v['baslik'] . ': ' . sayi($deger($v)) . ($artis ? ' izlenme, son 7 gün' : ' izlenme') . ', ' . ($v['gun'] ? $v['gun'] . ' gün önce yayınlandı' : 'bugün yayınlandı')) ?>"><?= $v['bolum'] ?: harf($v['baslik']) ?></a><?php endforeach ?></div></div><?php endforeach ?>
<div class="n-eksen" aria-hidden="true"><span></span><p><?php foreach (['Bugün', '15 gün', '30 gün', 'Eskiyenler', '60 gün'] as $e) echo "<span>$e</span>" ?></p></div></div></section>
<?php return true;
}
