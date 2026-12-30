<?php
// Analiz sayfası, film izlenme eğrisi ve verilere göre öneriler.
declare(strict_types=1);

const TRAFIK = ['YT_SEARCH' => 'YouTube araması', 'RELATED_VIDEO' => 'Önerilen videolar', 'SUBSCRIBER' => 'Ana sayfa ve abonelikler', 'YT_CHANNEL' => 'Kanal sayfası', 'PLAYLIST' => 'Oynatma listeleri', 'EXT_URL' => 'Başka siteler', 'NO_LINK_OTHER' => 'Doğrudan', 'NO_LINK_EMBEDDED' => 'Başka sitede gömülü', 'NOTIFICATION' => 'Bildirimler', 'END_SCREEN' => 'Bitiş ekranı', 'SHORTS' => 'Shorts akışı', 'ADVERTISING' => 'Reklam', 'YT_OTHER_PAGE' => 'Diğer YouTube sayfaları', 'HASHTAGS' => 'Etiket sayfaları'];
const CIHAZ = ['MOBILE' => 'Telefon', 'DESKTOP' => 'Bilgisayar', 'TV' => 'Televizyon', 'TABLET' => 'Tablet', 'GAME_CONSOLE' => 'Oyun konsolu'];

function analiz_yaz(int $kanal, string $tur, array $v): void { sorgu('REPLACE INTO kanal_analiz (kanal_id,tur,veri,zaman) VALUES (?,?,?,?)', [$kanal, $tur, json_encode($v, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s')]); }
function yt_detay(array $k): void
{
    $ay = date('Y-m-d', strtotime('-27 days'));
    $uc = date('Y-m-d', strtotime('-89 days'));
    foreach ([
        'trafik' => ['startDate' => $ay, 'metrics' => 'views', 'dimensions' => 'insightTrafficSourceType', 'sort' => '-views'],
        'cihaz' => ['startDate' => $ay, 'metrics' => 'views', 'dimensions' => 'deviceType', 'sort' => '-views'],
        'yas' => ['startDate' => $uc, 'metrics' => 'viewerPercentage', 'dimensions' => 'ageGroup,gender'],
        'arama' => ['startDate' => $uc, 'metrics' => 'views', 'dimensions' => 'insightTrafficSourceDetail', 'filters' => 'insightTrafficSourceType==YT_SEARCH', 'sort' => '-views', 'maxResults' => 15],
        'gun' => ['startDate' => $uc, 'metrics' => 'views,estimatedMinutesWatched,subscribersGained,subscribersLost', 'dimensions' => 'day', 'sort' => 'day'],
    ] as $tur => $p) {
        try { analiz_yaz($k['id'], $tur, yt_analiz_istek($k, $p)); } catch (Hata $e) { if ($e->getCode() === 503) throw $e; }
    }
}
/** Seçilen kanalların kayıtlı verisini tek listede toplar: [ad => toplam] */
function analiz_topla(array $kanallar, string $tur, string $ad, string $olcu): array
{
    if (!$kanallar) return [];
    $t = [];
    foreach (sorgu('SELECT veri FROM kanal_analiz WHERE tur=? AND kanal_id IN (' . implode(',', array_fill(0, count($kanallar), '?')) . ')', [$tur, ...array_column($kanallar, 'id')]) as $r)
        foreach (json_decode($r['veri'], true) ?: [] as $x) $t[$x[$ad]] = ($t[$x[$ad]] ?? 0) + $x[$olcu];
    arsort($t);
    return $t;
}

/** Filmde izleyicinin nerede kaldığı. Günde bir kez sorulur. */
function i_tutma(): never
{
    $v = videom((int)($_POST['id'] ?? 0));
    session_write_close();
    $r = satir('SELECT * FROM video_analiz WHERE video_id=?', [$v['id']]);
    if (!$r || strtotime($r['zaman']) < time() - 86400) {
        $k = satir('SELECT * FROM kanallar WHERE id=?', [$v['kanal_id']]);
        $l = yt_analiz_istek($k, ['startDate' => $v['yayin_an'] ? date('Y-m-d', strtotime($v['yayin_an']) - 86400) : '2015-01-01', 'metrics' => 'audienceWatchRatio,relativeRetentionPerformance', 'dimensions' => 'elapsedVideoTimeRatio', 'filters' => 'video==' . yt_video_id($v['link'])]);
        $r = ['veri' => json_encode(array_map(fn($x) => [round((float)$x['elapsedVideoTimeRatio'], 3), round((float)$x['audienceWatchRatio'], 4), round((float)$x['relativeRetentionPerformance'], 3)], $l))];
        sorgu('REPLACE INTO video_analiz (video_id,veri,zaman) VALUES (?,?,?)', [$v['id'], $r['veri'], date('Y-m-d H:i:s')]);
    }
    $l = json_decode($r['veri'], true) ?: [];
    json(['tamam' => true, 'egri' => $l, 'yorum' => tutma_yorumu($l, (int)$v['sure']), 'shorts' => shorts_yeri($l, (int)$v['sure'])]);
}
/** Kısa videoya en uygun 45 saniyelik bölümler: benzerlerine göre iyi tutan ya da geri sarılan yerler. */
function shorts_yeri(array $l, int $sure): array
{
    $n = count($l);
    if ($n < 20 || $sure < 180) return [];
    $en = 45;
    $w = max(2, (int)round($en / $sure * $n));
    $p = [];
    for ($i = (int)ceil($n * .04); $i + $w < $n * .96; $i++) {
        $d = array_slice($l, $i, $w);
        $p[$i] = array_sum(array_column($d, 2)) / $w + 4 * max(0, max(array_column($d, 1)) - $d[0][1]);
    }
    arsort($p);
    $o = [];
    foreach ($p as $i => $x) {
        $b = (int)round($l[$i][0] * $sure);
        if (array_filter($o, fn($y) => abs($y[0] - $b) < $en * 1.5)) continue;
        $o[] = [$b, min($sure, $b + $en)];
        if (count($o) === 3) break;
    }
    return $o;
}
function tutma_yorumu(array $l, int $sure): array
{
    if (count($l) < 20 || !$sure) return [];
    $o = [];
    $an = fn(float $oran) => sure((int)round($oran * $sure));
    $i30 = min(count($l) - 1, (int)ceil(30 / $sure * count($l)));
    $o[] = 'İzleyenlerin %' . sayi($l[$i30][1] * 100) . ' kadarı ilk 30 saniyeyi geçmiş.' . ($l[$i30][1] < .55 ? ' Giriş uzun geliyor olabilir, filme daha hızlı gir.' : '');
    // Baştaki doğal düşüş sayılmaz; sonrasındaki en sert kayıp aranır.
    $en = [0, 0];
    $b = max($i30 + 4, (int)ceil(60 / $sure * count($l)) + 3, 12);
    for ($i = $b; $i < count($l) - 8; $i++) if (($d = $l[$i - 3][1] - $l[$i][1]) > $en[0]) $en = [$d, $i];
    if ($en[0] >= .04) $o[] = 'En çok izleyici ' . $an($l[$en[1] - 3][0]) . ' ile ' . $an($l[$en[1]][0]) . ' arasında ayrılmış. O sahneye bir bak.';
    for ($i = $b, $c = [0, 0]; $i < count($l); $i++) if (($d = $l[$i][1] - $l[$i - 3][1]) > $c[0]) $c = [$d, $i];
    if ($c[0] >= .03) $o[] = $an($l[$c[1]][0]) . ' civarı geri sarılıp yeniden izlenmiş. Kapakta ya da kısa videoda bu sahneyi kullanabilirsin.';
    $r = array_sum(array_column($l, 2)) / count($l);
    $o[] = $r >= .55 ? 'Benzer uzunluktaki videolara göre izleyiciyi daha iyi tutuyor.' : ($r <= .4 ? 'Benzer uzunluktaki videolara göre izleyici daha erken ayrılıyor.' : 'Benzer uzunluktaki videolarla aynı düzeyde tutuyor.');
    return $o;
}
function tutma_paneli(array $v): void
{
    if ($v['link'] === '' || $v['izlenme'] < 30) return;
    if (!deger("SELECT 1 FROM kanallar WHERE id=? AND yt_yetki<>''", [$v['kanal_id']])) return; ?>
<section class="panel" id="tutma-panel" data-film="<?= $v['id'] ?>" data-sure="<?= (int)$v['sure'] ?>" data-yt="<?= yt_video_id($v['link']) ?>" data-dosya="<?= $v['dosya'] ? h('index.php?s=medya&t=video&id=' . $v['id']) : '' ?>"><div class="panel-ust"><div><h2>İzleyici nerede ayrılıyor?</h2><p class="soluk">Filmin her anında kalan izleyici oranı</p></div></div><div id="tutma" class="grafik-kutu" role="img" aria-label="İzleyici tutma eğrisi"><p class="soluk">Yükleniyor</p></div><ul id="tutma-yorum" class="notlar"></ul></section>
<script src="assets/shorts.js?v=<?= filemtime(KOK . '/assets/shorts.js') ?>" defer></script>
<?php }

/* ---------- Öneriler ---------- */

/** Filmin izlenmesini yakın tarihli 10 filmin ortancasına böler: 1 = normal */
function film_puanlari(array $videolar): array
{
    $p = [];
    $g = [];
    foreach ($videolar as $v) if ($v['durum'] === 'yayinda' && $v['izlenme'] !== null && $v['yayin_tarihi'] && $v['yayin_tarihi'] <= date('Y-m-d', time() - 7 * 86400) && (int)$v['sure'] > 180) $g[$v['kanal_id']][] = $v;
    foreach ($g as $l) {
        if (count($l) < 6) continue;
        usort($l, fn($a, $b) => $a['yayin_tarihi'] <=> $b['yayin_tarihi']);
        foreach ($l as $i => $v) $p[$v['id']] = $v['izlenme'] / max(1, ortanca(array_column(array_slice($l, max(0, min($i - 5, count($l) - 11)), 11), 'izlenme')));
    }
    return $p;
}
/** Verilerden çıkan yapılacaklar. Satır: [önem, ikon, başlık, açıklama, adres, düğme] */
function oneriler(array $kanallar, array $videolar): array
{
    $o = [];
    $id = array_column($videolar, null, 'id');
    $u = fn(array $v) => 'index.php?s=video&id=' . $v['id'];
    $puan = film_puanlari($videolar);
    $yeni = array_filter($puan, fn($p, $i) => $id[$i]['yayin_tarihi'] >= date('Y-m-d', strtotime('-120 days')), ARRAY_FILTER_USE_BOTH);

    if (($n = bekleyen_yorum(ben()['id'])) >= 1) {
        $s = (int)deger("SELECT COUNT(*) FROM yorumlar y JOIN kanallar k ON k.id=y.kanal_id WHERE k.kullanici_id=? AND y.cevaplandi=0 AND y.gizli=0 AND y.tur='soru'", [ben()['id']]);
        $o[] = [$s ? 85 : 50, 'yorum', $s ? "$s soru cevap bekliyor" : "$n yorum cevap bekliyor", 'Cevap alan izleyici geri gelir. Taslaklar hazır, bakıp gönder.', 'index.php?s=yorumlar' . ($s ? '&tur=soru' : ''), 'Cevapla'];
    }
    foreach ($kanallar as $k) {
        $t = array_values(array_unique(array_filter(array_map(fn($v) => $v['kanal_id'] === $k['id'] && $v['durum'] === 'yayinda' ? $v['yayin_tarihi'] : null, $videolar))));
        rsort($t);
        if (count($t) >= 5) {
            $ara = [];
            for ($i = 0; $i < min(10, count($t) - 1); $i++) $ara[] = (strtotime($t[$i]) - strtotime($t[$i + 1])) / 86400;
            $nor = max(1, (int)round(ortanca($ara)));
            $gec = (int)floor((time() - strtotime($t[0])) / 86400);
            $plan = array_filter($videolar, fn($v) => $v['kanal_id'] === $k['id'] && $v['durum'] !== 'yayinda' && $v['yayin_tarihi'] >= date('Y-m-d'));
            if ($gec > $nor * 1.6 + 1 && !$plan) $o[] = [90, 'takvim', "{$k['ad']} $gec gündür boş", "Normalde " . ($nor === 1 ? 'her gün' : "$nor günde bir") . ' yayınlıyorsun. Sıraya film koy, izlenme düşmesin.', 'index.php?s=takvim', 'Takvimi aç'];
        }
        if (!$k['pk_acik'] && $k['abone'] !== null) { $z = kazanc($k); if ($z['tamam']) $o[] = [100, 'para', "{$k['ad']} para kazanmaya hazır", 'Şartlar tamamlanmış görünüyor, YouTube Studio\'dan başvur.', 'index.php?s=kazanc', 'Bak']; }
        $e = en_iyi_saat($k);
        if (!empty($e['oneri']) && abs(strtotime('2000-01-01 ' . $e['oneri']) - strtotime('2000-01-01 ' . $k['oto_saat'])) > 3600) $o[] = [45, 'saat', "{$k['ad']} için {$e['oneri']} daha iyi", 'O saatlerde yayınlanan filmler ilk haftada %' . $e['saat'][$e['eniyi_saat']]['yuzde'] . ' daha çok izlenmiş.', 'index.php?s=takvim', 'Saatlere bak'];
    }
    // İyi tutan ama az görülen film: sorun içerikte değil, kapakta.
    $yz = array_filter(array_map(fn($v) => $v['ort_yuzde'] !== null ? (float)$v['ort_yuzde'] : null, $videolar), 'is_float');
    $orta = count($yz) >= 8 ? ortanca(array_values($yz)) : null;
    asort($yeni);
    $n = 0;
    foreach ($yeni as $i => $p) {
        if ($p >= .6 || $n >= 2) break;
        $v = $id[$i];
        $iyi = $orta && $v['ort_yuzde'] !== null && $v['ort_yuzde'] >= $orta;
        $o[] = [$iyi ? 80 : 60, 'video', '“' . mb_strimwidth($v['baslik'], 0, 44, '…') . '” beklenenin altında', 'Benzer filmlerinden %' . round((1 - $p) * 100) . ' az izlenmiş.' . ($iyi ? ' İzleyen sonuna kadar kalıyor, yani film iyi: kapağı ve başlığı değiştir.' : ' Kapağı ve başlığı değiştirmeyi dene.'), $u($v), 'Filme git'];
        $n++;
    }
    arsort($yeni);
    if ($yeni && reset($yeni) >= 1.8) { $v = $id[array_key_first($yeni)]; $o[] = [70, 'roket', '“' . mb_strimwidth($v['baslik'], 0, 44, '…') . '” çok tuttu', 'Benzer filmlerinden ' . number_format(reset($yeni), 1, ',', '.') . ' kat çok izlenmiş. Devamını ya da benzerini çek.', $u($v), 'Filme git']; }
    if ($orta) foreach ($videolar as $v) if (($puan[$v['id']] ?? 0) >= 1.3 && $v['ort_yuzde'] !== null && $v['ort_yuzde'] < $orta * .65) { $o[] = [55, 'oynat', '“' . mb_strimwidth($v['baslik'], 0, 44, '…') . '” erken bırakılıyor', 'Çok tıklanıyor ama ortalama %' . sayi($v['ort_yuzde']) . ' izleniyor. İzlenme eğrisinde hangi sahnede ayrıldıklarına bak.', $u($v), 'Eğriye bak']; break; }
    foreach ([kapak_ozet($videolar)] as $kz) { $kz = array_filter($kz, fn($x) => $x['k'] !== null && $x['k'] <= .75); uasort($kz, fn($a, $b) => $b['g'] * ($b['ort'] - $b['o']) <=> $a['g'] * ($a['ort'] - $a['o'])); if ($kz) { $x = reset($kz); $v = $id[array_key_first($kz)]; $o[] = [82, 'resim', '“' . mb_strimwidth($v['baslik'], 0, 44, '…') . '” kapağını değiştir', sayi($x['g']) . ' kez gösterilmiş ama ' . yuzde($x['o']) . ' tıklanmış, kanal ortalaman ' . yuzde($x['ort']) . '.', 'index.php?s=kapaklar&sira=kotu', 'Kapaklara bak']; } }
    $sr = sorgu('SELECT s.id, s.ad, COUNT(*) n, AVG(v.izlenme) o, MAX(v.yayin_tarihi) son FROM seriler s JOIN kanallar k ON k.id=s.kanal_id JOIN videolar v ON v.seri_id=s.id AND v.izlenme>0 WHERE k.kullanici_id=? GROUP BY s.id, s.ad HAVING n>=3 ORDER BY o DESC', [ben()['id']])->fetchAll();
    if (count($sr) > 1 && $sr[0]['son'] < date('Y-m-d', strtotime('-14 days'))) $o[] = [65, 'seri', "“{$sr[0]['ad']}” serisine yeni bölüm", 'Bölüm başına ' . kisa((int)$sr[0]['o']) . ' izlenmeyle en güçlü serin ve son bölüm ' . date('d.m', strtotime($sr[0]['son'])) . ' tarihinde.', 'index.php?s=seri&id=' . $sr[0]['id'], 'Seriye git'];
    $bos = array_filter($videolar, fn($v) => $v['durum'] === 'yayinda' && mb_strlen($v['aciklama']) < 40);
    if (count($bos) >= 3) $o[] = [35, 'kalem', count($bos) . ' filmin açıklaması yok gibi', 'Açıklama, filmin aramada çıkmasına yardım eder. En çok izlenenden başla.', $u(array_reduce($bos, fn($a, $b) => !$a || $b['izlenme'] > $a['izlenme'] ? $b : $a)), 'İlkini aç'];
    usort($o, fn($a, $b) => $b[0] <=> $a[0]);
    return $o;
}
function oneri_kartlari(array $l): void
{
    if (!$l) return; ?>
<section class="oneriler" aria-label="Öneriler"><?php foreach ($l as [, $ikon, $ad, $metin, $url, $dugme]): ?><article class="panel oneri"><span class="karo-k"><?= ikon($ikon) ?></span><h3><?= h($ad) ?></h3><p class="soluk"><?= h($metin) ?></p><a class="dugme" href="<?= h($url) ?>"><?= h($dugme) ?></a></article><?php endforeach ?></section>
<?php }

/* ---------- Analiz sayfası ---------- */

function yatay(array $t, int $en = 8, ?callable $ad = null): void
{
    $top = array_sum($t) ?: 1;
    cubuklar(array_map(fn($k, $x) => [$ad ? $ad((string)$k) : (string)$k, $x, '', null], array_keys(array_slice($t, 0, $en, true)), array_slice($t, 0, $en)), '', fn($x) => '%' . number_format($x / $top * 100, $x / $top < .095 ? 1 : 0, ',', '.'));
}
function s_analiz(): void
{
    $hepsi = gorulen_kanallar();
    $sec = (int)($_GET['kanal'] ?? 0);
    $kanallar = $sec ? array_values(array_filter($hepsi, fn($k) => $k['id'] === $sec)) : array_values(array_filter($hepsi, fn($k) => !$k['paylasilan']));
    $bizim = !array_filter($kanallar, fn($k) => $k['paylasilan']);
    $idler = array_column($kanallar, 'id') ?: [0];
    $videolar = sorgu('SELECT v.*, k.ad kanal_ad FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.id IN (' . implode(',', array_fill(0, count($idler), '?')) . ') ORDER BY v.id DESC', $idler)->fetchAll();
    ust('Analiz', 'analiz', true); ?>
<div class="baslik"><h1>Analiz</h1><div class="dugmeler"><?php if (count($hepsi) > 1): ?><select id="a-kanal" aria-label="Kanal"><option value="index.php?s=analiz">Bütün kanallar</option><?php foreach ($hepsi as $k): ?><option value="index.php?s=analiz&kanal=<?= $k['id'] ?>" <?= $k['id'] === $sec ? 'selected' : '' ?>><?= h($k['ad'] . ($k['paylasilan'] ? ' (' . $k['sahip'] . ')' : '')) ?></option><?php endforeach ?></select><?php endif;
    if ($hepsi) tazele_dugme() ?></div></div>
<?php if (!$hepsi): ?><div class="panel bos"><?= ikon('grafik') ?><h2>Önce kanalını ekle</h2><p class="soluk">Grafikler kanalındaki filmlerden çizilir.</p></div><?php alt(); return; endif;
    $g = gunluk($kanallar);
    $hafta = fn(int $a, int $b) => array_sum(array_column(array_slice($g, -$b, $b - $a), 1));
    $bu = $hafta(0, 7);
    $gecen = count($g) >= 14 ? $hafta(7, 14) : 0;
    $yy = array_filter($videolar, fn($v) => $v['durum'] === 'yayinda' && $v['izlenme'] > 0);
    $kars = fn($y, $e) => $e ? sprintf('<p class="artis"><span class="%s">%+d%%</span> önceki 7 güne göre</p>', $y >= $e ? 'arti' : 'eksi', round(($y / $e - 1) * 100)) : ''; ?>
<dl class="kutular"><?php kutu('goz', 'Son 7 gün izlenme', sayi($bu), $kars($bu, $gecen)); kutu('video', 'Film başına izlenme', $yy ? sayi((int)ortanca(array_column($yy, 'izlenme'))) : '–', '<p class="artis">ortanca film</p>');
    $be = array_sum(array_column($yy, 'begeni')); $iz = array_sum(array_column($yy, 'izlenme')); kutu('begeni', 'Beğeni oranı', $iz ? '%' . number_format($be / $iz * 100, 1, ',', '.') : '–', '<p class="artis">izleyenlerin beğenmesi</p>');
    $os = array_filter(array_column($yy, 'ort_yuzde'), fn($x) => $x !== null); kutu('oynat', 'Ortalama izlenen kısım', $os ? '%' . sayi(array_sum($os) / count($os)) : '–') ?></dl>
<?php son48_karti($videolar); $o = $bizim ? oneriler($kanallar, $videolar) : []; if ($o): ?><h2 class="ara-baslik">Şimdi ne yapmalı?</h2><?php oneri_kartlari(array_slice($o, 0, 6)); endif;
    grafik($kanallar);
    akis_karti($kanallar, $videolar);
    nabiz_karti($kanallar, $videolar);
    // Film haritası
    $baglanti = count($os) >= 5;
    $n = array_values(array_filter(array_slice(array_values($yy), 0, 200), fn($v) => $baglanti ? $v['ort_yuzde'] !== null : $v['begeni'] !== null));
    if (count($n) >= 5): $veri = array_map(fn($v) => ['a' => $v['baslik'], 'x' => $v['izlenme'], 'y' => $baglanti ? (float)$v['ort_yuzde'] : round($v['begeni'] / $v['izlenme'] * 100, 2), 'u' => 'index.php?s=video&id=' . $v['id'], 'k' => kapak_url($v)], $n); ?>
<section class="panel"><div class="panel-ust"><div><h2>Film haritası</h2><p class="soluk">Her nokta bir film. Sağa gittikçe çok izlenen, yukarı gittikçe <?= $baglanti ? 'daha uzun izletilen' : 'daha çok beğenilen' ?></p></div></div>
  <div class="grafik-kutu harita" id="harita" data-y="<?= $baglanti ? 'izlenen kısım' : 'beğeni oranı' ?>" data-veri="<?= h(json_encode($veri, JSON_UNESCAPED_UNICODE)) ?>"></div>
  <p class="soluk yol-son">Sol üstteki filmler iyi ama az görülmüş: kapağını ve başlığını yenile. Sağ alttakiler çok tıklanmış ama <?= $baglanti ? 'erken bırakılmış' : 'az beğenilmiş' ?>.</p></section><?php endif ?>
<div class="dortlu">
<?php istatistikler($kanallar, $videolar, false); $gun = analiz_topla($kanallar, 'gun', 'day', 'subscribersGained'); $kay = analiz_topla($kanallar, 'gun', 'day', 'subscribersLost');
    if ($gun) { $h = []; foreach ($gun as $d => $x) { $p = date('Y-m-d', strtotime('monday this week', strtotime($d))); $h[$p][0] = ($h[$p][0] ?? 0) + $x; $h[$p][1] = ($h[$p][1] ?? 0) + ($kay[$d] ?? 0); } ksort($h); $ma = max(1, ...array_values(array_column($h, 0))); $mb = max(1, ...array_values(array_column($h, 1))); ?>
<section class="panel"><div class="panel-ust"><div><h2>Gelen ve giden abone</h2><p class="soluk">Son 90 günde +<?= sayi(array_sum($gun)) ?> geldi, -<?= sayi(array_sum($kay)) ?> gitti</p></div></div><ul class="iki-yon" style="--sira:<?= $ma ?>fr <?= $mb ?>fr"><?php foreach ($h as $d => [$a, $b]): ?><li title="<?= date('d.m', strtotime($d)) ?> haftası: +<?= $a ?>, -<?= $b ?>"><span><i class="gelen" style="height:<?= round($a / $ma * 100) ?>%"></i></span><span><i class="giden" style="height:<?= round($b / $mb * 100) ?>%"></i></span></li><?php endforeach ?></ul><p class="gosterge"><span><i class="gelen"></i>Gelen</span><span><i class="giden"></i>Giden</span></p></section><?php }
    if ($t = analiz_topla($kanallar, 'trafik', 'insightTrafficSourceType', 'views')): ?><section class="panel"><div class="panel-ust"><div><h2>İzleyici nereden geliyor?</h2><p class="soluk">Son 28 gün</p></div></div><?php yatay($t, 7, fn($x) => TRAFIK[$x] ?? 'Diğer') ?></section><?php endif;
    if ($t = analiz_topla($kanallar, 'arama', 'insightTrafficSourceDetail', 'views')): ?><section class="panel"><div class="panel-ust"><div><h2>Seni bu kelimelerle buluyorlar</h2><p class="soluk">Yeni filmlerin başlığında ve etiketinde kullan</p></div></div><?php cubuklar(array_map(fn($k, $x) => [(string)$k, $x, '', null], array_keys(array_slice($t, 0, 10, true)), array_slice($t, 0, 10))) ?></section><?php endif;
    if ($t = analiz_topla($kanallar, 'cihaz', 'deviceType', 'views')): ?><section class="panel"><div class="panel-ust"><div><h2>Ne üzerinden izliyorlar?</h2><p class="soluk">Son 28 gün</p></div></div><?php yatay($t, 5, fn($x) => CIHAZ[$x] ?? 'Diğer') ?></section><?php endif;
    if (count($kanallar) === 1 && ($r = deger("SELECT veri FROM kanal_analiz WHERE kanal_id=? AND tur='yas'", [$kanallar[0]['id']])) && ($r = json_decode($r, true))) { $y = []; foreach ($r as $x) $y[$x['ageGroup']] = ($y[$x['ageGroup']] ?? 0) + $x['viewerPercentage']; ksort($y); $kd = array_sum(array_column(array_filter($r, fn($x) => $x['gender'] === 'female'), 'viewerPercentage')); ?>
<section class="panel"><div class="panel-ust"><div><h2>İzleyicinin yaşı</h2><p class="soluk">%<?= sayi($kd) ?> kadın, son 90 gün. Yalnızca hesabıyla giriş yapanlar</p></div></div><?php cubuklar(array_map(fn($a, $x) => [str_replace(['age', '65-'], ['', '65 ve üstü'], $a), $x, '', null], array_keys($y), $y), '', fn($x) => '%' . sayi($x)) ?></section><?php }
    veri_kartlari($kanallar, $videolar, $bizim);
    // Uzunluk ve izlenme
    $puan = film_puanlari($videolar);
    $dil = ['5 dakikadan kısa' => [0, 300], '5–10 dakika' => [300, 600], '10–15 dakika' => [600, 900], '15–20 dakika' => [900, 1200], '20 dakikadan uzun' => [1200, 1e9]];
    $u = [];
    foreach ($videolar as $v) if (isset($puan[$v['id']])) foreach ($dil as $ad => [$a, $b]) if ($v['sure'] >= $a && $v['sure'] < $b) $u[$ad][] = $puan[$v['id']];
    $u = array_filter($u, fn($x) => count($x) >= 3);
    if (count($u) > 1): $s = []; foreach (array_keys($dil) as $ad) if (isset($u[$ad])) $s[] = [$ad . ', ' . count($u[$ad]) . ' film', ortanca($u[$ad]), '', null]; ?><section class="panel"><div class="panel-ust"><div><h2>Hangi uzunluk daha çok izleniyor?</h2><p class="soluk">%100, kanalının normal filmi demek</p></div></div><?php cubuklar($s, '', fn($x) => '%' . sayi($x * 100)) ?></section><?php endif ?>
</div>
<?php // Yayın haritası
    $m = [];
    foreach ($videolar as $v) if ($v['yayin_an'] && $v['durum'] === 'yayinda') { $s = intdiv((int)date('G', strtotime($v['yayin_an'])), 3); $d = (int)date('N', strtotime($v['yayin_an'])); $m[$d][$s][0] = ($m[$d][$s][0] ?? 0) + 1; if (isset($puan[$v['id']])) $m[$d][$s][1][] = $puan[$v['id']]; }
    if (count($yy) >= 10 && $m): ?><section class="panel"><div class="panel-ust"><div><h2>Yayın günü ve saati haritası</h2><p class="soluk">Koyu kareler, kanalının normalinden çok izlenen yayınlar. İçindeki sayı film adedi</p></div></div><div class="tablo"><table class="isi"><thead><tr><th scope="col"><span class="gizli">Gün</span></th><?php for ($s = 0; $s < 8; $s++) printf('<th scope="col">%02d–%02d</th>', $s * 3, $s * 3 + 3) ?></tr></thead><tbody><?php foreach (HAFTA as $d => $ad): ?><tr><th scope="row"><?= $ad ?></th><?php for ($s = 0; $s < 8; $s++): $x = $m[$d][$s] ?? null; $p = !empty($x[1]) ? ortanca($x[1]) : null; $k = $p === null ? 0 : max(6, min(100, (int)round(($p - .5) * 70))); ?><td<?= $x ? ' style="--k:' . $k . '%" class="dolu' . ($k > 78 ? ' koyu' : '') . '" title="' . $ad . ' ' . sprintf('%02d–%02d', $s * 3, $s * 3 + 3) . ': ' . $x[0] . ' film' . ($p !== null ? ', normalin %' . round($p * 100) . ' kadarı' : '') . '"' : '' ?>><?= $x ? $x[0] : '' ?></td><?php endfor ?></tr><?php endforeach ?></tbody></table></div></section><?php endif;
    if (!array_filter($kanallar, fn($k) => $k['yt_yetki'] !== '')): ?><section class="panel ic kilit"><span class="karo-k"><?= ikon('grafik') ?></span><div><h2>Kanalını bağla, 5 grafik daha açılsın</h2><p class="soluk">İzleyicinin nereden geldiği, seni hangi kelimelerle bulduğu, yaşı, cihazı ve gelen giden aboneler. YouTube bunları yalnızca kanalın sahibine verir.</p></div><?php if (yt_gonderim_acik()): ?><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $kanallar[0]['id'] ?? 0 ?>"><button class="ana" name="islem" value="yt_bagla">YouTube hesabını bağla</button></form><?php elseif (ben()['yonetici']): ?><a class="dugme ana" href="index.php?s=yardim-gonder">Resimli anlatım</a><?php endif ?></section><?php endif ?>
<script src="assets/grafikler.js?v=<?= filemtime(KOK . '/assets/grafikler.js') ?>" defer></script>
<?php alt();
}
