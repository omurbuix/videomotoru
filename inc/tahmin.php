<?php
// RPM / CPM ve "kaç izlenmeye kaç ₺" hesabı.
declare(strict_types=1);

// 1.000 izlenmede kanala kalan ortalama dolar. Kaynak: Dynamoi, 2026 ülke tablosu (tahmini piyasa ortalaması).
const RPM_ULKE = ['US' => 4.42, 'CH' => 3.82, 'NO' => 3.79, 'AU' => 3.78, 'DK' => 3.61, 'NZ' => 3.54, 'CA' => 3.51, 'SG' => 3.24, 'GB' => 3.19, 'IE' => 2.99, 'SE' => 2.9, 'NL' => 2.82, 'AT' => 2.79, 'DE' => 2.68, 'HK' => 2.57, 'BE' => 2.57, 'FI' => 2.51, 'JP' => 2.5, 'KR' => 2.32, 'FR' => 2.25, 'AE' => 2.14,
    'TW' => 1.96, 'ES' => 1.93, 'IT' => 1.93, 'PR' => 1.89, 'IL' => 1.84, 'CY' => 1.72, 'QA' => 1.56, 'PL' => 1.5, 'GR' => 1.44, 'CZ' => 1.35, 'KW' => 1.33, 'SA' => 1.32, 'PT' => 1.19, 'CL' => 1.0, 'HU' => .99, 'BG' => .77, 'MX' => .77, 'RO' => .77, 'MY' => .68, 'TR' => .68, 'CO' => .62, 'PE' => .57, 'TH' => .54, 'PH' => .49, 'UA' => .47, 'VN' => .38, 'ID' => .34, 'NG' => .3];
const RPM_DIGER = .45;
const RPM_COCUK = .14; // Çocuklara özel kanal ortancası 0,33 $, eğlence kanalı 2,43 $ (AIR Media-Tech, 300 kanal, 2026)

/** 1 dolar kaç ₺? Önce YouTube'un kendi hesabından, yoksa Merkez Bankası'ndan. */
function dolar_kuru(): ?float
{
    $r = satir('SELECT SUM(tl) t, SUM(usd) u FROM kazanc_gun WHERE gun >= CURDATE() - INTERVAL 45 DAY');
    if ($r && $r['u'] > 1) return $r['t'] / $r['u'];
    $k = json_decode(sistem('dolar', ''), true) ?: ['x' => 0, 'z' => 0];
    if (time() - $k['z'] > 43200) {
        $c = curl_init(ayar('kur_adres') ?: 'https://www.tcmb.gov.tr/kurlar/today.xml');
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5]);
        $x = curl_exec($c);
        if (is_string($x) && preg_match('~CurrencyCode="USD".*?<ForexBuying>([\d.]+)</ForexBuying>~s', $x, $m) && (float)$m[1] > 1) $k['x'] = (float)$m[1];
        $k['z'] = $k['x'] ? time() : time() - 39600; // Alınamazsa bir saat sonra yeniden denenir
        sistem_yaz('dolar', json_encode($k));
    }
    return $k['x'] ?: null;
}
function reklam_ham(array $kanallar, string $tur): array
{
    $l = [];
    foreach ($kanallar as $k) foreach (json_decode((string)deger('SELECT veri FROM kanal_analiz WHERE kanal_id=? AND tur=?', [$k['id'], $tur]), true) ?: [] as $x) $l[] = $x;
    return $l;
}
/** Son 28 günün izleyicisine göre 1.000 izlenmenin değeri (dolar): düşük, orta, yüksek. */
function rpm_tahmin(array $k): ?array
{
    $u = analiz_topla([$k], 'ulke', 'country', 'views');
    $top = array_sum($u);
    if ($top < 1) return null;
    $gercek = reklam_ham([$k], 'reklam')[0] ?? null;
    $l = [];
    $r = 0;
    foreach ($u as $a => $x) { $o = RPM_ULKE[$a] ?? RPM_DIGER; $l[$a] = [$x / $top, $o]; $r += $x / $top * $o; }
    if ($k['pk_acik'] && $gercek && $gercek['views'] >= 1000 && $gercek['estimatedRevenue'] > 0) { $g = $gercek['estimatedRevenue'] / $gercek['views'] * 1000; return ['rpm' => $g, 'alt' => .8, 'ust' => 1.2, 'ulke' => $l, 'izl' => (int)$top, 'gercek' => true]; }
    return ['rpm' => $r, 'alt' => .5, 'ust' => 1.5, 'ulke' => $l, 'izl' => (int)$top, 'gercek' => false];
}
/** Para kazanma açılınca ne kadar gelir? */
function tahmin_karti(array $kanallar, ?array $tek = null): void
{
    $kur = dolar_kuru();
    $v = [];
    foreach ($kanallar as $k) if ($t = rpm_tahmin($k)) $v[] = ['id' => $k['id'], 'ad' => $k['ad'], 'cocuk' => $k['oto_cocuk'] === 1, 'pk' => (bool)$k['pk_acik']] + $t;
    $bagsiz = array_filter($kanallar, fn($k) => $k['yt_yetki'] === '');
    if (!$v && !$bagsiz) { if ($kanallar): ?><section class="panel ic"><h2>PK açılınca ne kazanırsın?</h2><p class="soluk">İzleyicilerinin ülkeleri birkaç saat içinde YouTube'dan gelince burada hesaplanacak.</p></section><?php endif; return; }
    if (!$v): ?><section class="panel ic th-bagla"><h2>PK açılınca ne kazanırsın?</h2><p class="soluk">Bunu hesaplamak için izleyicilerinin hangi ülkelerden olduğunu bilmemiz gerekiyor. Kanalını bağlayınca kendiliğinden gelir.</p><?php if (yt_gonderim_acik()): ?><p><a class="dugme ana" href="index.php?s=kanal-ekle&kanal=<?= reset($bagsiz)['id'] ?>">Kanalını bağla</a></p><?php endif ?></section><?php return; endif;
    usort($v, fn($a, $b) => $b['izl'] <=> $a['izl']);
    foreach ($v as &$x) { $x['ulkeler'] = []; foreach (array_slice($x['ulke'], 0, 6, true) as $a => [$pay, $rpm]) $x['ulkeler'][] = [ULKE[$a] ?? $a, round($pay * 100, 1), $rpm]; unset($x['ulke']); }
    unset($x); ?>
<section class="panel tahmin" id="tahmin" data-kur="<?= $kur ? round($kur, 4) : '' ?>" data-cocuk="<?= RPM_COCUK ?>" data-veri="<?= h(json_encode($v, JSON_UNESCAPED_UNICODE)) ?>">
<div class="panel-ust"><div><h2>Kaç izlenmeye ne kazanırsın?</h2><p class="soluk" id="th-alt">Şu anki izleyicilerinin ülkelerine göre</p></div><?php if (count($v) > 1): ?><select id="th-kanal" aria-label="Kanal"><?php foreach ($v as $i => $x): ?><option value="<?= $i ?>"><?= h($x['ad']) ?></option><?php endforeach ?></select><?php endif ?></div>
<div class="th-ana"><div><p class="soluk">Bugünkü tempoyla ayda</p><strong id="th-ay">–</strong><p class="soluk" id="th-ay-alt"></p></div><div><p class="soluk">1.000 izlenmede</p><strong id="th-rpm">–</strong><p class="soluk" id="th-rpm-alt"></p></div></div>
<div class="th-hesap"><label>İzlenme<input id="th-izl" inputmode="numeric" value="100.000" autocomplete="off"></label><output id="th-son" for="th-izl"></output></div>
<div class="th-hesap"><label>Ayda kazanmak istediğin (₺)<input id="th-hedef" inputmode="numeric" value="10.000" autocomplete="off"></label><output id="th-gerek" for="th-hedef"></output></div>
<div class="tablo"><table><thead><tr><th scope="col">İzlenme</th><th scope="col" class="s">En az</th><th scope="col" class="s">Ortalama</th><th scope="col" class="s">En çok</th></tr></thead><tbody id="th-tablo"></tbody></table></div>
<h3>İzleyicin nereden, ne kadar değerli?</h3><ul id="th-ulke" class="th-ulke"></ul>
<label class="onay"><input type="checkbox" id="th-cocuk"> Videolarım "çocuklara özel" (kişiye özel reklam çıkmaz, kazanç çok düşer)</label>
<p class="soluk yol-son" id="th-not"></p></section>
<script src="assets/tahmin.js?v=<?= filemtime(KOK . '/assets/tahmin.js') ?>" defer></script>
<?php }
/** Para kazanan kanallarda gerçek RPM ve CPM. $p: tl ya da usd. */
function rpm_karti(array $kanallar, string $p, array $gunler): void
{
    $r = ['views' => 0, 'estimatedRevenue' => 0, 'monetizedPlaybacks' => 0, 'adImpressions' => 0];
    $c = $pb = 0;
    foreach (reklam_ham($kanallar, 'reklam') as $x) { foreach ($r as $a => $_) $r[$a] += (float)($x[$a] ?? 0); $c += ($x['cpm'] ?? 0) * ($x['adImpressions'] ?? 0); $pb += ($x['playbackBasedCpm'] ?? 0) * ($x['monetizedPlaybacks'] ?? 0); }
    if (!$r['views'] || !$r['estimatedRevenue']) return;
    $kur = $p === 'tl' ? dolar_kuru() : 1.0;
    if (!$kur) { $p = 'usd'; $kur = 1.0; }
    $y = fn(float $x) => para($x * $kur, $p);
    $u = [];
    foreach (reklam_ham($kanallar, 'reklam_ulke') as $x) { $u[$x['country']][0] = ($u[$x['country']][0] ?? 0) + $x['views']; $u[$x['country']][1] = ($u[$x['country']][1] ?? 0) + $x['estimatedRevenue']; }
    $u = array_map(fn($x) => $x[1] / $x[0] * 1000, array_filter($u, fn($x) => $x[0] >= 200 && $x[1] > 0));
    arsort($u);
    $ay = [];
    foreach ($gunler as $g) { $a = substr($g['gun'], 0, 7); $ay[$a][0] = ($ay[$a][0] ?? 0) + $g['tutar']; $ay[$a][1] = ($ay[$a][1] ?? 0) + $g['izlenme']; }
    ksort($ay);
    $ay = array_slice(array_map(fn($x) => $x[1] ? $x[0] / $x[1] * 1000 : 0, $ay), -12, null, true); $enb = $ay ? (max($ay) ?: 1) : 1; ?>
<h2 class="ara-baslik">RPM ve CPM</h2>
<dl class="kutular"><?php kutu('para', 'RPM', $y($r['estimatedRevenue'] / $r['views'] * 1000), '<p class="artis">1.000 izlenmede sana kalan</p>'); kutu('grafik', 'CPM', $r['adImpressions'] && $c ? $y($c / $r['adImpressions']) : '–', '<p class="artis">1.000 reklam için ödenen</p>'); kutu('oynat', 'Oynatma CPM', $r['monetizedPlaybacks'] && $pb ? $y($pb / $r['monetizedPlaybacks']) : '–', '<p class="artis">1.000 reklamlı izlenmede ödenen</p>'); kutu('goz', 'Reklamlı izlenme', yuzde($r['monetizedPlaybacks'] / $r['views'] * 100), '<p class="artis">izlenmelerin reklam çıkan kısmı</p>') ?></dl>
<div class="dortlu"><?php if (count($ay) > 1): ?><section class="panel"><div class="panel-ust"><div><h2>Aylara göre RPM</h2><p class="soluk">1.000 izlenmede kazandığın</p></div></div><ul class="aylar uzun"><?php foreach ($ay as $a => $x): ?><li><b><?= $x ? ($p === 'tl' ? '₺' : '$') . number_format($x, $x < 10 ? 1 : 0, ',', '.') : '' ?></b><i style="height:<?= $x ? max(3, round($x / $enb * 100)) : 0 ?>%"></i><span><?= mb_substr(AYLAR[(int)substr((string)$a, 5) - 1], 0, 3) ?></span></li><?php endforeach ?></ul></section><?php endif;
    if ($u): ?><section class="panel"><div class="panel-ust"><div><h2>Hangi ülke daha çok kazandırıyor?</h2><p class="soluk">1.000 izlenmede, son 28 gün</p></div></div><?php cubuklar(array_map(fn($a, $x) => [ULKE[$a] ?? $a, $x, '', null], array_keys(array_slice($u, 0, 8, true)), array_slice($u, 0, 8)), '', $y) ?></section><?php endif ?></div>
<?php }
