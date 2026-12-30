<?php
// Kazanç ekranı ve en iyi yayın saati.
declare(strict_types=1);

const HAFTA = [1 => 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
const DILIMLER = ['Gece' => [0, 6], 'Sabah' => [6, 12], 'Öğleden sonra' => [12, 17], 'Akşamüstü' => [17, 20], 'Akşam' => [20, 24]];

/** Gelir verisini alır. Para kazanma kapalıysa YouTube reddeder, bu hata sayılmaz. */
function yt_gelir(array $k): void
{
    if (!$k['yt_kapsam']) return;
    $ilk = !deger('SELECT COUNT(*) FROM kazanc_gun WHERE kanal_id=?', [$k['id']]);
    // YouTube ay sonunda düzeltme yaptığı için son 65 gün her seferinde yeniden yazılır.
    $bas = date('Y-m-d', strtotime($ilk ? '-364 days' : '-65 days'));
    $yil = date('Y-m-d', strtotime('-364 days'));
    $film = [];
    foreach (sorgu("SELECT id, link FROM videolar WHERE kanal_id=? AND link<>''", [$k['id']]) as $v) $film[yt_video_id($v['link'])][] = $v['id'];
    try {
        $gun = [];
        $toplam = 0;
        foreach (['usd' => 'USD', 'tl' => 'TRY'] as $s => $p) {
            foreach (yt_analiz_istek($k, ['startDate' => $bas, 'metrics' => 'estimatedRevenue,views', 'dimensions' => 'day', 'sort' => 'day', 'currency' => $p]) as $r) { $gun[$r['day']][$s] = (float)$r['estimatedRevenue']; $gun[$r['day']]['izl'] = (int)$r['views']; $toplam += (float)$r['estimatedRevenue']; }
        }
        foreach ($gun as $g => $r) sorgu('REPLACE INTO kazanc_gun (kanal_id,gun,usd,tl,izlenme) VALUES (?,?,?,?,?)', [$k['id'], $g, $r['usd'] ?? 0, $r['tl'] ?? 0, $r['izl']]);
        if ($toplam > 0) {
            foreach (['usd' => 'USD', 'tl' => 'TRY'] as $s => $p)
                foreach (yt_analiz_istek($k, ['startDate' => $yil, 'metrics' => 'estimatedRevenue,views', 'dimensions' => 'video', 'sort' => '-estimatedRevenue', 'maxResults' => 200, 'currency' => $p]) as $r)
                    foreach ($film[$r['video']] ?? [] as $i) sorgu("UPDATE videolar SET gelir_$s=? WHERE id=?", [(float)$r['estimatedRevenue'], $i]);
            sorgu('UPDATE kanallar SET pk_acik=1 WHERE id=?', [$k['id']]);
        }
    } catch (Hata $e) {
        if ($e->getCode() === 503) throw $e;
    }
}
/** Filmlerin yayından sonraki ilk 8 gündeki izlenmesini birer kez alır; saat karşılaştırması bununla yapılır. */
function yt_ilk_hafta(array $k): void
{
    $l = sorgu("SELECT id, link, yayin_an FROM videolar WHERE kanal_id=? AND link<>'' AND yayin_an IS NOT NULL AND yayin_an < NOW() - INTERVAL 11 DAY AND ilk_hafta IS NULL AND COALESCE(sure,999) > 180 ORDER BY yayin_an DESC LIMIT 25", [$k['id']])->fetchAll();
    $varolan = (int)deger('SELECT COUNT(*) FROM videolar WHERE kanal_id=? AND ilk_hafta IS NOT NULL', [$k['id']]);
    foreach (array_slice($l, 0, max(0, 150 - $varolan)) as $v) {
        $t = strtotime($v['yayin_an']);
        $r = yt_analiz_istek($k, ['startDate' => date('Y-m-d', $t - 86400), 'endDate' => date('Y-m-d', $t + 7 * 86400), 'metrics' => 'views', 'filters' => 'video==' . yt_video_id($v['link'])]);
        sorgu('UPDATE videolar SET ilk_hafta=? WHERE id=?', [(int)($r[0]['views'] ?? 0), $v['id']]);
    }
}

function para(float $x, string $p): string
{
    $s = number_format($x, abs($x) < 100 ? 2 : 0, ',', '.');
    return $p === 'tl' ? "₺$s" : "$$s";
}
function ortanca(array $l): float { $l = array_map('floatval', $l); sort($l); $n = count($l); return $n % 2 ? $l[intdiv($n, 2)] : ($l[$n / 2 - 1] + $l[$n / 2]) / 2; }
/** Hangi gün ve saatte yayınlanan filmler ilk haftada daha çok izlenmiş? */
function en_iyi_saat(array $k): ?array
{
    $l = sorgu('SELECT yayin_an, ilk_hafta FROM videolar WHERE kanal_id=? AND ilk_hafta>0 AND yayin_an IS NOT NULL ORDER BY yayin_an', [$k['id']])->fetchAll();
    if (count($l) < 10) return ['adet' => count($l)];
    // Kanal büyüdükçe izlenme de artar; her film, yakın tarihli 10 filmle kıyaslanır.
    $puan = [];
    foreach ($l as $i => $v) {
        $cevre = array_column(array_slice($l, max(0, min($i - 5, count($l) - 11)), 11), 'ilk_hafta');
        $puan[] = [strtotime($v['yayin_an']), $v['ilk_hafta'] / max(1, ortanca($cevre))];
    }
    $grupla = function (callable $ad) use ($puan): array {
        $g = [];
        foreach ($puan as [$t, $p]) $g[$ad($t)][] = $p;
        return array_map(fn($x) => ['n' => count($x), 'yuzde' => (int)round((ortanca($x) - 1) * 100)], $g);
    };
    $dilim = function (int $t): string { $s = (int)date('G', $t); foreach (DILIMLER as $ad => [$a, $b]) if ($s >= $a && $s < $b) return $ad; return 'Gece'; };
    $gun = $grupla(fn($t) => (int)date('N', $t));
    $saat = $grupla($dilim);
    // Az örnekle öneri yapılmaz; fark küçükse de "belirgin değil" denir.
    $sec = function (array $g): ?string { $a = array_filter($g, fn($x) => $x['n'] >= 3); if (count($a) < 2) return null; uasort($a, fn($x, $y) => $y['yuzde'] <=> $x['yuzde']); $i = array_key_first($a); return $a[$i]['yuzde'] >= 10 ? (string)$i : null; };
    $s = $sec($saat);
    $oneri = '';
    if ($s) {
        $dk = array_map(fn($x) => (int)date('G', $x[0]) * 60 + (int)date('i', $x[0]), array_filter($puan, fn($x) => $dilim($x[0]) === $s));
        $m = (int)(round(ortanca($dk) / 30) * 30) % 1440;
        $oneri = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    }
    return ['adet' => count($l), 'gun' => $gun, 'saat' => $saat, 'eniyi_gun' => $sec($gun), 'eniyi_saat' => $s, 'oneri' => $oneri];
}
function i_saat_uygula(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    $e = en_iyi_saat($k);
    if (empty($e['oneri'])) throw new Hata('Bu kanal için belirgin bir saat yok.');
    sorgu('UPDATE kanallar SET oto_saat=? WHERE id=?', [$e['oneri'], $k['id']]);
    git('index.php?s=takvim', $k['ad'] . ' için otomatik yayın saati ' . $e['oneri'] . ' oldu.');
}
function saat_karti(array $k): void
{
    $e = en_iyi_saat($k); ?>
<section class="panel"><div class="panel-ust"><div><h2>En iyi yayın saati</h2><p class="soluk"><?= h($k['ad']) ?></p></div></div>
<?php if (!isset($e['gun'])): ?><p class="soluk ic saat-bos"><?php if ($k['yt_yetki'] === ''): ?>Kanalın YouTube hesabı bağlanınca geçmiş filmlerinden hesaplanır.<?php else: ?>Hesaplamak için en az 10 film gerekiyor, şu an <?= $e['adet'] ?> filmin ilk hafta verisi var. Veriler her gün biraz daha gelir.<?php endif ?></p>
<?php else:
        $cizgi = function (array $sira, array $g, ?string $iyi): void { ?><ul class="saatler"><?php foreach ($sira as $i => $ad): $x = $g[$i] ?? null; ?><li class="<?= (string)$i === $iyi ? 'iyi' : '' ?><?= !$x || $x['n'] < 3 ? ' az' : '' ?>"><span><?= $ad ?></span><i><b style="<?= !$x ? 'width:0' : ($x['yuzde'] >= 0 ? 'left:50%;width:' . min(50, $x['yuzde'] / 2) . '%' : 'right:50%;width:' . min(50, -$x['yuzde'] / 2) . '%') ?>"></b></i><em><?= $x ? sprintf('%+d%%', $x['yuzde']) : '–' ?></em><small><?= $x['n'] ?? 0 ?> film</small></li><?php endforeach ?></ul><?php }; ?>
<p class="saat-oneri"><?php if ($e['eniyi_gun'] || $e['eniyi_saat']): ?><?= $e['eniyi_gun'] ? HAFTA[(int)$e['eniyi_gun']] : '' ?><?= $e['eniyi_gun'] && $e['eniyi_saat'] ? ', ' : '' ?><?= $e['oneri'] ? 'saat ' . $e['oneri'] . ' civarı' : '' ?><?php else: ?>Günler ve saatler arasında belirgin fark yok<?php endif ?></p>
<div class="saat-iki"><?php $cizgi(HAFTA, $e['gun'], $e['eniyi_gun']); $cizgi(array_combine(array_keys(DILIMLER), array_map(fn($a) => $a . ' <small class="soluk">' . implode('–', array_map(fn($x) => sprintf('%02d', $x), DILIMLER[$a])) . '</small>', array_keys(DILIMLER))), $e['saat'], $e['eniyi_saat']) ?></div>
<?php if ($e['oneri'] && $k['yt_yetki'] !== '' && $k['oto_saat'] !== $e['oneri']): ?><form method="post" class="ic saat-uygula"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>"><button name="islem" value="saat_uygula"><?= ikon('saat') ?>Otomatik yayın saatini <?= $e['oneri'] ?> yap</button></form><?php endif ?>
<p class="soluk yol-son"><?= $e['adet'] ?> filmin ilk haftası, yakın tarihli filmlerle kıyaslandı. Bu bir eğilim, garanti değil. 3 filmden az olanlar öneriye katılmaz.</p><?php endif ?></section>
<?php }

function s_kazanc(): void
{
    $p = ($_GET['para'] ?? $_COOKIE['para'] ?? 'tl') === 'usd' ? 'usd' : 'tl';
    if (isset($_GET['para'])) setcookie('para', $p, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
    $kanallar = sorgu('SELECT * FROM kanallar WHERE kullanici_id=? ORDER BY izlenme DESC, ad', [ben()['id']])->fetchAll();
    $g = sorgu("SELECT g.kanal_id, g.gun, g.$p tutar, g.izlenme FROM kazanc_gun g JOIN kanallar k ON k.id=g.kanal_id WHERE k.kullanici_id=? ORDER BY g.gun", [ben()['id']])->fetchAll();
    $top = fn(callable $f, string $a = 'tutar') => array_sum(array_column(array_filter($g, $f), $a));
    $bu = date('Y-m');
    $gecen = date('Y-m', strtotime('first day of -1 month'));
    $yb = date('Y-m-d', strtotime('-364 days'));
    $yil = $top(fn($r) => $r['gun'] >= $yb);
    $izl = $top(fn($r) => $r['gun'] >= $yb, 'izlenme');
    ust('Kazanç', 'kazanc', true); ?>
<div class="baslik"><h1>Kazanç</h1><?php if ($yil > 0): ?><div class="secim" role="group" aria-label="Para birimi"><a href="index.php?s=kazanc&para=tl" <?= $p === 'tl' ? 'aria-current="true"' : '' ?>>₺ TL</a><a href="index.php?s=kazanc&para=usd" <?= $p === 'usd' ? 'aria-current="true"' : '' ?>>$ Dolar</a></div><?php endif ?></div>
<?php if ($yil > 0):
        $ay = [];
        for ($i = 11; $i >= 0; $i--) $ay[date('Y-m', strtotime("first day of -$i month"))] = 0.0;
        foreach ($g as $r) if (isset($ay[$a = substr($r['gun'], 0, 7)])) $ay[$a] += $r['tutar'];
        $enb = max($ay) ?: 1;
        $bg = $top(fn($r) => substr($r['gun'], 0, 7) === $gecen);
        $son = max(array_column($g, 'gun')); ?>
<dl class="kutular"><?php kutu('para', 'Bu ay', para($top(fn($r) => substr($r['gun'], 0, 7) === $bu), $p), '<p class="artis">' . date('d.m', strtotime($son)) . ' tarihine kadar</p>'); kutu('takvim', 'Geçen ay', para($bg, $p)); kutu('para', 'Son 12 ay', para($yil, $p)); kutu('goz', 'RPM', $izl ? para($yil / $izl * 1000, $p) : '–', '<p class="artis">1.000 izlenmede, 12 ay ortalaması</p>') ?></dl>
<section class="panel"><div class="panel-ust"><div><h2>Aylara göre</h2><p class="soluk">Tahmini kazanç</p></div></div><ul class="aylar uzun"><?php foreach ($ay as $a => $x): ?><li><b><?= $x > 0 ? ($p === 'tl' ? '₺' : '$') . ($x < 1000 ? sayi($x) : kisa($x)) : '' ?></b><i style="height:<?= $x > 0 ? max(3, round($x / $enb * 100)) : 0 ?>%"></i><span><?= mb_substr(AYLAR[(int)substr($a, 5) - 1], 0, 3) ?></span></li><?php endforeach ?></ul></section>
<div class="dortlu"><?php
        $f = sorgu("SELECT v.*, v.gelir_$p tutar FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? AND v.gelir_$p>0 ORDER BY v.gelir_$p DESC LIMIT 10", [ben()['id']])->fetchAll();
        if ($f): ?><section class="panel"><div class="panel-ust"><div><h2>En çok kazandıran filmler</h2><p class="soluk">Son 12 ay</p></div></div><?php cubuklar(array_map(fn($v) => [$v['baslik'], (float)$v['tutar'], 'index.php?s=video&id=' . $v['id'], kapak_url($v)], $f), '', fn($x) => para((float)$x, $p)) ?></section><?php endif;
        $kt = [];
        foreach ($kanallar as $k) if (($x = $top(fn($r) => $r['kanal_id'] === $k['id'] && $r['gun'] >= $yb)) > 0) $kt[] = [$k['ad'], $x, 'index.php?s=kanal&id=' . $k['id'], null];
        usort($kt, fn($a, $b) => $b[1] <=> $a[1]);
        if ($kt): ?><section class="panel"><div class="panel-ust"><div><h2>Kanallara göre</h2><p class="soluk">Son 12 ay</p></div></div><?php cubuklar($kt, '', fn($x) => para((float)$x, $p)) ?></section><?php endif ?></div>
<p class="soluk">Tutarlar YouTube'un tahminidir, ay sonunda düzeltilir ve birkaç gün geriden gelir. Hesabına yatacak kesin tutar AdSense'te. Bu sayfayı yalnızca sen görürsün.</p>
<?php elseif (!$kanallar): ?><div class="panel bos"><?= ikon('para') ?><h2>Önce kanalını ekle</h2><p class="soluk">Kazancın kanal kanal, film film burada görünecek.</p></div>
<?php else:
        $bagsiz = array_filter($kanallar, fn($k) => $k['yt_yetki'] === '');
        $eski = array_filter($kanallar, fn($k) => $k['yt_yetki'] !== '' && !$k['yt_kapsam']); ?>
<div class="panel bos"><?= ikon('para') ?><h2>Henüz kazanç verisi yok</h2><p class="soluk"><?php if ($eski): ?>Kazancı görmek için yeni bir izin gerekiyor. <?= h(implode(', ', array_column($eski, 'ad'))) ?> kanalının bağlantısını Düzenle'den kaldırıp yeniden bağla.<?php elseif (count($bagsiz) === count($kanallar)): ?>YouTube kazancı yalnızca kanalın sahibine gösterir. Kanalını bağlayınca burada görünür.<?php else: ?>Para kazanma açılan kanalların kazancı birkaç gün içinde burada görünür.<?php endif ?></p>
<?php if ($bagsiz && yt_gonderim_acik()): ?><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= reset($bagsiz)['id'] ?>"><button class="ana" name="islem" value="yt_bagla"><?= h(reset($bagsiz)['ad']) ?> kanalını bağla</button></form><?php elseif ($bagsiz && ben()['yonetici']): ?><a class="dugme ana" href="index.php?s=yardim-gonder">Resimli anlatımla kur</a><?php endif ?></div>
<?php endif;
    if ($yil > 0) rpm_karti($kanallar, $p, $g);
    tahmin_karti($kanallar);
    gider_karti($p, $g);
    kazanc_karti($kanallar);
    alt();
}
