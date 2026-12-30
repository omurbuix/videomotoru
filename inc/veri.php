<?php
// Kapak tıklamaları, son 48 saat ve YouTube'un ek raporları.
declare(strict_types=1);

const KAPAK_AZ = 300; // Bundan az gösterimde tıklama oranı bir şey söylemez
const KAYNAK_AD = ['ANNOTATION' => 'Video içi linkler', 'END_SCREEN' => 'Bitiş ekranı', 'NOTIFICATION' => 'Bildirimler', 'SHORTS' => 'Shorts akışı', 'HASHTAGS' => 'Etiket sayfaları', 'NO_LINK_EMBEDDED' => 'Sitelere gömülü', 'YT_OTHER_PAGE' => 'YouTube\'un diğer sayfaları', 'YT_PLAYLIST_PAGE' => 'Oynatma listesi sayfası'];
const PAYLASIM = ['WHATS_APP' => 'WhatsApp', 'FACEBOOK' => 'Facebook', 'FACEBOOK_MESSENGER' => 'Messenger', 'COPY_PASTE' => 'Link kopyalama', 'TWITTER' => 'X', 'TELEGRAM' => 'Telegram', 'INSTAGRAM' => 'Instagram', 'GMAIL' => 'Gmail', 'MAIL' => 'E-posta', 'EMBED' => 'Siteye gömme', 'REDDIT' => 'Reddit', 'PINTEREST' => 'Pinterest', 'TEXT_MESSAGE' => 'SMS', 'ANDROID_MESSAGING' => 'SMS', 'DISCORD' => 'Discord', 'LINKEDIN' => 'LinkedIn', 'VIBER' => 'Viber', 'LINE' => 'LINE', 'OTHER' => 'Diğer', 'UNKNOWN' => 'Diğer'];
const ULKE = ['US' => 'ABD', 'GB' => 'Birleşik Krallık', 'CA' => 'Kanada', 'AU' => 'Avustralya', 'IN' => 'Hindistan', 'TR' => 'Türkiye', 'DE' => 'Almanya', 'FR' => 'Fransa', 'ES' => 'İspanya', 'IT' => 'İtalya', 'NL' => 'Hollanda', 'BE' => 'Belçika', 'SE' => 'İsveç', 'NO' => 'Norveç', 'DK' => 'Danimarka', 'FI' => 'Finlandiya', 'IE' => 'İrlanda', 'NZ' => 'Yeni Zelanda', 'ZA' => 'Güney Afrika', 'PH' => 'Filipinler', 'ID' => 'Endonezya', 'MY' => 'Malezya', 'SG' => 'Singapur', 'PK' => 'Pakistan', 'BD' => 'Bangladeş', 'NG' => 'Nijerya', 'KE' => 'Kenya', 'GH' => 'Gana', 'BR' => 'Brezilya', 'MX' => 'Meksika', 'AR' => 'Arjantin', 'CO' => 'Kolombiya', 'CL' => 'Şili', 'PE' => 'Peru', 'RU' => 'Rusya', 'UA' => 'Ukrayna', 'PL' => 'Polonya', 'RO' => 'Romanya', 'GR' => 'Yunanistan', 'PT' => 'Portekiz', 'AT' => 'Avusturya', 'CH' => 'İsviçre', 'CZ' => 'Çekya', 'HU' => 'Macaristan', 'BG' => 'Bulgaristan', 'AZ' => 'Azerbaycan', 'KZ' => 'Kazakistan', 'SA' => 'Suudi Arabistan', 'AE' => 'BAE', 'EG' => 'Mısır', 'IQ' => 'Irak', 'IR' => 'İran', 'IL' => 'İsrail', 'MA' => 'Fas', 'DZ' => 'Cezayir', 'JP' => 'Japonya', 'KR' => 'Güney Kore', 'VN' => 'Vietnam', 'TH' => 'Tayland', 'TW' => 'Tayvan', 'HK' => 'Hong Kong', 'LK' => 'Sri Lanka', 'NP' => 'Nepal', 'JM' => 'Jamaika', 'TT' => 'Trinidad ve Tobago', 'ZZ' => 'Bilinmiyor'];
function yuzde(float $x): string { return '%' . number_format($x, $x < 10 ? 1 : 0, ',', '.'); }
function kaynak_adi(string $k): string { return TRAFIK[$k] ?? KAYNAK_AD[$k] ?? 'Diğer'; }

/* ---------- Son 48 saat: saatlik sayımların farkı ---------- */

/** Bir saatlik dilimlere bölünmüş izlenme. Sayım aralığı saat başına denk gelmediğinden artış, süreye göre dağıtılır. */
function son48(array $videolar): array
{
    $saat = [];
    $son = intdiv(time(), 3600) * 3600;
    for ($i = 47; $i >= 0; $i--) $saat[$son - $i * 3600] = 0.0;
    $bas = array_key_first($saat);
    $film = [];
    $ilk = null;
    $yayin = array_column($videolar, 'yayin_an', 'id');
    if ($videolar) {
        $once = null;
        $ekle = function (int $id, int $t0, int $t1, float $n) use (&$saat, &$film, $bas) {
            if ($n <= 0 || $t1 <= $t0) return;
            for ($s = intdiv(max($t0, $bas), 3600) * 3600; $s < $t1; $s += 3600) {
                $p = $n * (min($t1, $s + 3600) - max($t0, $s)) / ($t1 - $t0);
                if ($p <= 0 || !isset($saat[$s])) continue;
                $saat[$s] += $p;
                $film[$id] = ($film[$id] ?? 0) + $p;
            }
        };
        foreach (sorgu('SELECT video_id, an, izlenme FROM video_saat WHERE video_id IN (' . implode(',', array_map('intval', array_column($videolar, 'id'))) . ') AND an>=? ORDER BY video_id, an', [date('Y-m-d H:i:s', $bas - 10800)]) as $r) {
            $r['t'] = strtotime($r['an']);
            if ($once && $once['video_id'] === $r['video_id']) { $ekle($r['video_id'], $once['t'], $r['t'], $r['izlenme'] - $once['izlenme']); $ilk = min($ilk ?? $once['t'], $once['t']); }
            elseif (($y = $yayin[$r['video_id']] ?? null) && strtotime($y) > $bas) $ekle($r['video_id'], strtotime($y), $r['t'], (float)$r['izlenme']); // Bu sürede yayınlanan film sıfırdan başlar
            $once = $r;
        }
    }
    arsort($film);
    return ['saat' => $saat, 'film' => $film, 'ilk' => $ilk];
}
function son48_karti(array $videolar, bool $tek = false): void
{
    $v48 = son48(array_filter($videolar, fn($v) => $v['durum'] === 'yayinda' && $v['link'] !== ''));
    $s = $v48['saat'];
    $tur = fn($x) => (int)round($x);
    $top = $tur(array_sum($s));
    $gun = $tur(array_sum(array_slice($s, 24, null, true)));
    $once = $tur(array_sum(array_slice($s, 0, 24, true)));
    $dolu = $v48['ilk'] !== null && $v48['ilk'] <= array_key_first($s) + 7200;
    $enb = max(1, ...array_values($s)); ?>
<section class="panel s48"><div class="panel-ust"><div><h2>Son 48 saat</h2><p class="soluk">Saat saat izlenme<?= $v48['ilk'] !== null && !$dolu ? ', kayıt ' . date('d.m H:i', $v48['ilk']) . '\'da başladı' : '' ?></p></div><p class="s48-sayi"><b data-s48><?= $v48['ilk'] === null ? '–' : sayi($top) ?></b><span class="soluk" data-s48-alt><?= $dolu && $once ? 'son 24 saat ' . sayi($gun) . ', önceki 24 saat ' . sayi($once) : 'izlenme' ?></span></p></div>
<?php if ($v48['ilk'] === null): ?><p class="soluk ic">Kayıt yeni başladı. İlk çubuklar bir iki saat içinde görünür, grafik 48 saatte tamamlanır.</p><?php else: ?>
<div class="s48-g" role="img" aria-label="Son 48 saatte toplam <?= sayi($top) ?> izlenme"><?php foreach ($s as $t => $n): $bos = $t + 3600 <= $v48['ilk'] && $n < .5; ?><i<?= $bos ? ' class="bos"' : '' ?> style="--b:<?= round($n / $enb * 100, 1) ?>%" data-n="<?= $tur($n) ?>" data-t="<?= (date('Y-m-d', $t) === date('Y-m-d') ? 'Bugün' : (date('Y-m-d', $t) === date('Y-m-d', time() - 86400) ? 'Dün' : date('d.m', $t))) . ' ' . date('H:i', $t) . '–' . date('H:i', $t + 3600) ?>"></i><?php endforeach ?></div>
<div class="s48-e soluk" aria-hidden="true"><?php foreach ([0, 12, 24, 36, 47] as $i) echo '<span>' . ($i === 47 ? 'Şimdi' : date('d.m H:i', array_keys($s)[$i])) . '</span>' ?></div>
<?php if (!$tek && $v48['film']): $id = array_column($videolar, null, 'id'); ?><h3 class="s48-h">En çok izlenenler</h3><?php cubuklar(array_map(fn($i, $n) => [$id[$i]['baslik'], $tur($n), 'index.php?s=video&id=' . $i, kapak_url($id[$i])], array_keys(array_slice($v48['film'], 0, 5, true)), array_slice($v48['film'], 0, 5))); endif;
    endif ?></section>
<?php }

/* ---------- Kapak raporu (YouTube Reporting API) ---------- */

function rapor_istek(array $k, string $yontem, string $yol, ?array $govde = null): array
{
    [$d, $j] = google($yontem, (ayar('yt_rapor') ?: 'https://youtubereporting.googleapis.com/v1') . $yol, ['Authorization: Bearer ' . yt_erisim($k['id']), ...($govde ? ['Content-Type: application/json'] : [])], $govde ? json_encode($govde) : null);
    if ($d === 200) return $j;
    $neden = $j['error']['details'][0]['reason'] ?? $j['error']['errors'][0]['reason'] ?? '';
    if (in_array($neden, ['SERVICE_DISABLED', 'accessNotConfigured'], true) || str_contains((string)($j['error']['message'] ?? ''), 'has not been used in project')) throw new Hata('kapali');
    if ($d === 401 || $d === 403) throw new Hata('izin');
    throw new Hata("hata $d", 503);
}
/** Günlük kapak raporlarını indirir. İlk seferde raporu başlatır; Google ilk dosyaları birkaç günde hazırlar. */
function kapak_rapor(array $k, bool $hemen = false): void
{
    if ($k['yt_yetki'] === '' || (!$hemen && $k['kapak_zaman'] && strtotime($k['kapak_zaman']) > time() - 21600)) return;
    sorgu("UPDATE kanallar SET kapak_zaman=?, kapak_hata='' WHERE id=?", [date('Y-m-d H:i:s'), $k['id']]);
    try {
        $is = $k['kapak_is'];
        if ($is === '') {
            foreach (rapor_istek($k, 'GET', '/jobs')['jobs'] ?? [] as $j) if (($j['reportTypeId'] ?? '') === 'channel_reach_basic_a1') $is = $j['id'];
            if ($is === '') $is = rapor_istek($k, 'POST', '/jobs', ['reportTypeId' => 'channel_reach_basic_a1', 'name' => 'Film Deposu kapak'])['id'] ?? '';
            if ($is === '') throw new Hata('hata iş', 503);
            sorgu('UPDATE kanallar SET kapak_is=? WHERE id=?', [$is, $k['id']]);
        }
        $l = [];
        $s = '';
        do {
            $j = rapor_istek($k, 'GET', '/jobs/' . rawurlencode($is) . '/reports?' . http_build_query(['pageSize' => 100] + ($k['kapak_son'] !== '' ? ['createdAfter' => $k['kapak_son']] : []) + ($s !== '' ? ['pageToken' => $s] : [])));
            $l = array_merge($l, $j['reports'] ?? []);
            $s = $j['nextPageToken'] ?? '';
        } while ($s !== '' && count($l) < 500);
        usort($l, fn($a, $b) => strcmp($a['createTime'], $b['createTime']));
        $film = [];
        foreach (sorgu("SELECT id, link FROM videolar WHERE kanal_id=? AND link<>''", [$k['id']]) as $v) $film[yt_video_id($v['link'])][] = $v['id'];
        foreach (array_slice($l, 0, 70) as $r) {
            kapak_yaz($k['id'], $film, rapor_indir($k, (string)$r['downloadUrl']));
            sorgu('UPDATE kanallar SET kapak_son=? WHERE id=?', [$r['createTime'], $k['id']]);
        }
        if (count($l) > 70) sorgu('UPDATE kanallar SET kapak_zaman=NULL WHERE id=?', [$k['id']]); // Kalanı bir sonraki turda
    } catch (Hata $e) {
        sorgu('UPDATE kanallar SET kapak_hata=? WHERE id=?', [mb_substr($e->getMessage(), 0, 60), $k['id']]);
    }
}
function rapor_indir(array $k, string $url): string
{
    // İzin anahtarı yalnızca Google'ın kendi adresine gider.
    $h = (string)parse_url($url, PHP_URL_HOST);
    if (!ayar('yt_rapor') && (parse_url($url, PHP_URL_SCHEME) !== 'https' || !str_ends_with($h, '.googleapis.com'))) throw new Hata('hata adres', 503);
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 90, CURLOPT_ENCODING => '', CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . yt_erisim($k['id'])]]);
    $g = curl_exec($c);
    if ($g === false || curl_getinfo($c, CURLINFO_RESPONSE_CODE) !== 200) throw new Hata('hata indirme', 503);
    return $g;
}
/** CSV'yi başlık satırına göre okur. Aynı günün yenisi gelirse eskisinin yerine geçer. */
function kapak_yaz(int $kanal, array $film, string $csv): void
{
    $sat = preg_split('/\r?\n/', trim($csv));
    $bas = array_flip(str_getcsv((string)array_shift($sat), ',', '"', ''));
    if (!isset($bas['date'], $bas['video_id'], $bas['video_thumbnail_impressions'], $bas['video_thumbnail_impressions_ctr'])) return;
    $gunler = [];
    foreach ($sat as $x) {
        $x = str_getcsv($x, ',', '"', '');
        $g = preg_replace('/\D/', '', (string)($x[$bas['date']] ?? ''));
        if (strlen($g) !== 8) continue;
        $g = substr($g, 0, 4) . '-' . substr($g, 4, 2) . '-' . substr($g, 6);
        foreach ($film[$x[$bas['video_id']]] ?? [] as $i) $gunler[$g][$i] = [(int)$x[$bas['video_thumbnail_impressions']], (float)$x[$bas['video_thumbnail_impressions_ctr']]];
    }
    foreach ($gunler as $g => $l) foreach ($l as $i => [$n, $o]) sorgu('REPLACE INTO video_kapak (video_id,gun,gosterim,oran) VALUES (?,?,?,?)', [$i, $g, $n, $o]);
}
/** Film başına gösterim ve tıklama yüzdesi: [video_id => ['g'=>, 'o'=>, 'k'=> kanal ortalamasına oranı]] */
function kapak_ozet(array $videolar, int $gun = 28): array
{
    static $kat = null;
    if (!$videolar) return [];
    // Google oranı 0,05 ya da 5 biçiminde verebilir; bütün kayıtların en büyüğü 1'i aşmıyorsa kesirdir.
    $kat ??= (float)surpriz_ham(fn() => deger('SELECT COALESCE(MAX(oran),0) FROM video_kapak WHERE gosterim>0')) > 1 ? 1 : 100;
    $o = [];
    $kan = array_column($videolar, 'kanal_id', 'id');
    $t = [];
    // Veri 2-3 gün geriden geldiği için dönem, elimizdeki son günden geriye sayılır.
    $son = deger('SELECT MAX(gun) FROM video_kapak WHERE video_id IN (' . ($yer = implode(',', array_map('intval', array_keys($kan)))) . ')');
    if (!$son) return [];
    foreach (sorgu("SELECT video_id, SUM(gosterim) g, SUM(gosterim*oran) t FROM video_kapak WHERE video_id IN ($yer) AND gun > ? GROUP BY video_id HAVING g>0", [date('Y-m-d', strtotime($son) - $gun * 86400)]) as $r) {
        $o[$r['video_id']] = ['g' => (int)$r['g'], 'o' => (float)$r['t'] * $kat / (int)$r['g']];
        $c = $kan[$r['video_id']];
        $t[$c][0] = ($t[$c][0] ?? 0) + (int)$r['g'];
        $t[$c][1] = ($t[$c][1] ?? 0) + (float)$r['t'] * $kat;
    }
    foreach ($o as $i => &$x) { $c = $t[$kan[$i]]; $x['ort'] = $c[1] / $c[0]; $x['k'] = $x['g'] >= KAPAK_AZ && $x['ort'] > 0 ? $x['o'] / $x['ort'] : null; }
    return $o;
}
function kapak_not(?float $k): array { return $k === null ? ['Veri az', 'bos'] : ($k >= 1.2 ? ['Güçlü kapak', 'iyi'] : ($k <= .75 ? ['Zayıf kapak', 'kotu'] : ['Normal', 'orta'])); }
function buyuk_kapak(array $v): string { return !$v['kapak'] && $v['link'] && ($y = yt_video_id($v['link'])) ? "https://i.ytimg.com/vi/$y/hqdefault.jpg" : kapak_url($v); }

function i_kapak_dene(): never
{
    $sec = (int)($_POST['kanal'] ?? 0);
    $l = sorgu("SELECT * FROM kanallar WHERE kullanici_id=? AND yt_yetki<>'' AND (?=0 OR id=?) LIMIT 10", [ben()['id'], $sec, $sec])->fetchAll();
    session_write_close();
    foreach ($l as $k) kapak_rapor($k, true);
    session_start();
    $h = array_column(sorgu("SELECT kapak_hata FROM kanallar WHERE kullanici_id=? AND yt_yetki<>''", [ben()['id']])->fetchAll(), 'kapak_hata');
    if (in_array('kapali', $h, true)) throw new Hata('Google\'da YouTube Reporting API henüz açık görünmüyor. Etkinleştirdikten sonra birkaç dakika bekleyip tekrar dene.');
    git('index.php?s=kapaklar' . ($sec ? '&kanal=' . $sec : ''), 'Bağlantı kuruldu. Google hazırladıkça tıklama oranları kendiliğinden gelir.');
}
function s_kapaklar(): void
{
    $hepsi = gorulen_kanallar();
    $sec = (int)($_GET['kanal'] ?? 0);
    $gun = in_array((int)($_GET['gun'] ?? 28), [7, 28, 90], true) ? (int)($_GET['gun'] ?? 28) : 28;
    $sira = in_array($_GET['sira'] ?? '', ['iyi', 'kotu', 'gosterim', 'yeni'], true) ? $_GET['sira'] : 'iyi';
    $kanallar = array_values(array_filter($hepsi, fn($k) => $sec ? $k['id'] === $sec : !$k['paylasilan']));
    $id = array_column($kanallar, 'id') ?: [0];
    $f = sorgu('SELECT v.*, k.ad kanal_ad FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.id IN (' . implode(',', $id) . ") AND v.durum='yayinda' AND v.link<>'' ORDER BY v.yayin_an DESC, v.id DESC")->fetchAll();
    $o = kapak_ozet($f, $gun);
    $adres = fn(array $d) => 'index.php?' . http_build_query(array_filter($d + ['s' => 'kapaklar', 'kanal' => $sec, 'gun' => $gun, 'sira' => $sira]));
    $var = fn($v) => $o[$v['id']] ?? null;
    if ($o && $sira !== 'yeni') usort($f, function ($a, $b) use ($var, $sira) {
        $x = $var($a); $y = $var($b);
        if ($sira === 'gosterim') return ($y['g'] ?? -1) <=> ($x['g'] ?? -1);
        $p = isset($x['k']); $q = isset($y['k']); // Az görülenler sonda durur
        return $p !== $q ? $q <=> $p : ($sira === 'iyi' ? ($y['o'] ?? -1) <=> ($x['o'] ?? -1) : ($x['o'] ?? 999) <=> ($y['o'] ?? 999));
    });
    $say = count($f);
    ust('Kapaklar', 'kapaklar', true); ?>
<div class="baslik"><div><h1>Kapaklar</h1><p class="soluk">Hangi kapak tıklanıyor, hangisi görülüp geçiliyor</p></div><?php if (count($hepsi) > 1): ?><div class="dugmeler"><select id="a-kanal" aria-label="Kanal"><option value="index.php?s=kapaklar">Bütün kanallar</option><?php foreach ($hepsi as $k): ?><option value="index.php?s=kapaklar&kanal=<?= $k['id'] ?>" <?= $k['id'] === $sec ? 'selected' : '' ?>><?= h($k['ad']) ?></option><?php endforeach ?></select></div><?php endif ?></div>
<?php if (!$hepsi): ?><div class="panel bos"><?= ikon('goz') ?><h2>Önce kanalını ekle</h2><p class="soluk">Kapaklar kanalındaki filmlerden gelir.</p><a class="dugme ana" href="index.php?s=kanal-ekle"><?= ikon('arti') ?>Kanal ekle</a></div><?php alt(); return; endif;
    if (!$o) kapak_durum(array_filter($kanallar, fn($k) => !$k['paylasilan']), $sec);
    else {
        $l = array_values(array_filter($f, fn($v) => isset($o[$v['id']]['k'])));
        usort($l, fn($a, $b) => $o[$b['id']]['o'] <=> $o[$a['id']]['o']);
        if (count($l) >= 4): $iyi = $l[0]; $kotu = end($l); ?>
<section class="panel kp-iki"><?php foreach ([['En çok tıklanan', $iyi, 'iyi'], ['En az tıklanan', $kotu, 'kotu']] as [$ad, $v, $t]): $x = $o[$v['id']]; ?><a href="index.php?s=video&id=<?= $v['id'] ?>" class="kp-dev <?= $t ?>"><span class="kare"><img src="<?= h(buyuk_kapak($v)) ?>" alt=""></span><span class="kp-dy"><small><?= $ad ?></small><b><?= yuzde($x['o']) ?></b><span><?= h($v['baslik']) ?></span><em>Kapağı gören her 1.000 kişiden <?= sayi(round($x['o'] * 10)) ?> tanesi tıklamış</em></span></a><?php endforeach ?></section><?php endif;
        $bos = array_filter($f, fn($v) => isset($o[$v['id']]['k']) && $o[$v['id']]['k'] <= .75);
        uasort($bos, fn($a, $b) => $o[$b['id']]['g'] * ($o[$b['id']]['ort'] - $o[$b['id']]['o']) <=> $o[$a['id']]['g'] * ($o[$a['id']]['ort'] - $o[$a['id']]['o']));
        if ($bos): $v = reset($bos); $x = $o[$v['id']]; ?><p class="bildirim kp-oneri"><?= ikon('yildiz') ?><span><b>Önce bu kapağı değiştir:</b> “<?= h($v['baslik']) ?>” <?= sayi($x['g']) ?> kez gösterilmiş ama yalnızca <?= yuzde($x['o']) ?> tıklanmış. Kanal ortalamana çıksa yaklaşık <?= sayi(round($x['g'] * ($x['ort'] - $x['o']) / 100)) ?> tıklama daha alırdı. <a href="index.php?s=video&id=<?= $v['id'] ?>">Filme git</a></span></p><?php endif;
    } ?>
<div class="kp-arac"><?php if ($o): ?><nav class="sekme" aria-label="Sıralama"><?php foreach (['iyi' => 'En çok tıklanan', 'kotu' => 'En az tıklanan', 'gosterim' => 'En çok gösterilen', 'yeni' => 'En yeni'] as $a => $b) echo '<a href="' . h($adres(['sira' => $a])) . '"' . ($a === $sira ? ' aria-current="page"' : '') . '>' . $b . '</a>' ?></nav><nav class="sekme" aria-label="Dönem"><?php foreach ([7 => '7 gün', 28 => '28 gün', 90 => '90 gün'] as $a => $b) echo '<a href="' . h($adres(['gun' => $a])) . '"' . ($a === $gun ? ' aria-current="page"' : '') . '>' . $b . '</a>' ?></nav><?php endif ?></div>
<ul class="kp"><?php foreach (array_slice($f, 0, 120) as $n => $v): $x = $var($v); [$not, $t] = kapak_not($x['k'] ?? null); ?><li><a href="index.php?s=video&id=<?= $v['id'] ?>" class="panel"><span class="kare"><img src="<?= h(buyuk_kapak($v)) ?>" alt="" loading="<?= $n < 6 ? 'eager' : 'lazy' ?>"><?php if ($x): ?><i class="kp-et <?= $t ?>"><?= $not ?></i><?php endif ?></span>
  <span class="kp-b"><?= h($v['baslik']) ?></span><span class="kp-s"><span><b><?= $x ? yuzde($x['o']) : '–' ?></b><small>tıklama</small></span><span><b><?= $x ? kisa($x['g']) : '–' ?></b><small>gösterim</small></span><span><b><?= $v['izlenme'] === null ? '–' : kisa($v['izlenme']) ?></b><small>izlenme</small></span></span></a></li><?php endforeach ?></ul>
<?php if (!$f): ?><div class="panel bos"><?= ikon('video') ?><h2>Yayında film yok</h2><p class="soluk">Film yayınlanınca kapağı burada görünür.</p></div><?php endif;
    if ($o): ?><p class="soluk">Tıklama, kapağı görenlerin yüzde kaçının filme girdiğidir. Google bu veriyi 2-3 gün geriden verir. <?= sayi(KAPAK_AZ) ?> gösterimin altındaki kapaklar değerlendirilmez.</p><?php endif ?>
<script src="assets/grafikler.js?v=<?= filemtime(KOK . '/assets/grafikler.js') ?>" defer></script>
<?php alt();
}
/** Tıklama verisi yokken ne yapılacağını söyler; kapaklar yine altta görünür. */
function kapak_durum(array $kanallar, int $sec): void
{
    $bagli = array_filter($kanallar, fn($k) => $k['yt_yetki'] !== '');
    $h = array_column($bagli, 'kapak_hata');
    $dene = function (string $ad) use ($sec) { ?><form method="post"><?= csrf() ?><input type="hidden" name="kanal" value="<?= $sec ?>"><button class="ana" name="islem" value="kapak_dene"><?= $ad ?></button></form><?php };
    ?><section class="panel ic kp-durum"><span class="ib r-pembe"><?= ikon('goz') ?></span><div><?php
    if (!$bagli): ?><h2>Tıklama oranı için kanalını bağla</h2><p class="soluk">YouTube bu veriyi yalnızca kanalın sahibine verir. Kanalını Gmail'inle aktar ya da kanal sayfasından bağla.</p><div class="dugmeler"><?php aktar_dugme() ?></div><?php
    elseif (in_array('kapali', $h, true)): ?><h2>Tek bir düğme kaldı</h2><?php if (ben()['yonetici']): ?><p class="soluk">Google kapak verisini ayrı bir servisten veriyor. Bir kere açman yeterli, bütün kanallar için geçerli.</p><ol><li>Aşağıdaki sayfayı aç, üstte <b>film-deposu</b> projesinin seçili olduğuna bak.</li><li><b>Etkinleştir</b>'e (Enable) bas.</li><li>Bir iki dakika sonra buraya dönüp <b>Açtım, dene</b>'ye bas.</li></ol><div class="dugmeler"><a class="dugme" href="https://console.cloud.google.com/apis/library/youtubereporting.googleapis.com" target="_blank" rel="noopener"><?= ikon('dis') ?>YouTube Reporting API sayfası</a><?php $dene('Açtım, dene') ?></div><?php else: ?><p class="soluk">Yönetici Google tarafında kapak verisini henüz açmamış.</p><?php endif;
    elseif (in_array('izin', $h, true)): ?><h2>YouTube izni eksik</h2><p class="soluk">Kanalını yeniden aktarırsan izin yenilenir, filmlerin durur.</p><div class="dugmeler"><?php aktar_dugme() ?></div><?php
    elseif (array_filter(array_column($bagli, 'kapak_is'))): ?><h2>Google raporu hazırlıyor</h2><p class="soluk">Tıklama oranları birkaç gün içinde kendiliğinden gelir, geçmiş 30 gün de dahil. Senin yapman gereken bir şey yok.</p><?php
    else: ?><h2>Tıklama verisini başlat</h2><p class="soluk">Kapağının kaç kez göründüğünü ve yüzde kaç tıklandığını YouTube'dan isteyelim.</p><div class="dugmeler"><?php $dene('Başlat') ?></div><?php endif ?></div></section>
<?php }
/** Film sayfasında kapağın başarısı ve filmin son 48 saati. */
function film_veri_paneli(array $v): void
{
    if ($v['link'] === '' || $v['durum'] !== 'yayinda') return;
    $hep = sorgu("SELECT id, kanal_id FROM videolar WHERE kanal_id=? AND durum='yayinda'", [$v['kanal_id']])->fetchAll();
    $x = kapak_ozet($hep)[$v['id']] ?? null; ?>
<?php if ($x): [$not, $t] = kapak_not($x['k']); ?><section class="panel kp-film"><span class="kare"><img src="<?= h(buyuk_kapak($v)) ?>" alt=""></span><div><h2>Kapak <i class="kp-et <?= $t ?>"><?= $not ?></i></h2><p class="kp-s"><span><b><?= yuzde($x['o']) ?></b><small>tıklama</small></span><span><b><?= sayi($x['g']) ?></b><small>gösterim</small></span><span><b><?= yuzde($x['ort']) ?></b><small>kanal ortalaması</small></span></p><p class="soluk"><?= $x['k'] === null ? 'Karar vermek için henüz az gösterilmiş.' : ($x['k'] <= .75 ? 'Görenler tıklamadan geçiyor. Yüzü daha büyük, yazısı daha kısa bir kapak dene.' : ($x['k'] >= 1.2 ? 'Bu kapak işe yarıyor. Yeni filmlerde benzerini kullan.' : 'Kanalının olağan düzeyinde.')) ?> Son 28 günün verisi.</p></div></section><?php endif;
    son48_karti([$v], true);
    if (deger("SELECT 1 FROM kanallar WHERE id=? AND yt_yetki<>''", [$v['kanal_id']])): ?>
<section class="panel" id="film-veri" data-film="<?= $v['id'] ?>"><div class="panel-ust"><div><h2>Bu filmi kim, nereden izliyor?</h2><p class="soluk">Yayından bugüne</p></div></div><div class="fv" aria-live="polite"><p class="soluk ic">Yükleniyor…</p></div></section><?php endif;
}
/** Filmin kaynakları, ülkeleri ve onu öneren videolar. Günde bir kez sorulur. */
function i_film_veri(): never
{
    $v = video_oku((int)($_POST['id'] ?? 0));
    session_write_close();
    $r = satir('SELECT * FROM film_veri WHERE video_id=?', [$v['id']]);
    if (!$r || strtotime($r['zaman']) < time() - 86400) {
        $k = satir('SELECT * FROM kanallar WHERE id=?', [$v['kanal_id']]);
        $p = ['startDate' => $v['yayin_an'] ? date('Y-m-d', strtotime($v['yayin_an']) - 86400) : '2015-01-01', 'metrics' => 'views', 'sort' => '-views'];
        $f = 'video==' . yt_video_id($v['link']);
        $al = function (array $e) use ($k, $p) { try { return yt_analiz_istek($k, $e + $p); } catch (Hata $h) { if ($h->getCode() === 503) throw $h; return []; } };
        $d = ['kaynak' => array_map(fn($x) => [kaynak_adi($x['insightTrafficSourceType']), (int)$x['views']], $al(['dimensions' => 'insightTrafficSourceType', 'filters' => $f])),
            'ulke' => array_map(fn($x) => [ULKE[$x['country']] ?? $x['country'], (int)$x['views']], $al(['dimensions' => 'country', 'filters' => $f, 'maxResults' => 8])),
            'abone' => array_map(fn($x) => [strtoupper((string)$x['subscribedStatus']) === 'SUBSCRIBED' ? 'Abone' : 'Abone değil', (int)$x['views']], $al(['dimensions' => 'subscribedStatus', 'filters' => $f])),
            'oneren' => array_map(fn($x) => [$x['ad'], $x['views'], $x['yt']], oneren_adlari($al(['dimensions' => 'insightTrafficSourceDetail', 'filters' => $f . ';insightTrafficSourceType==RELATED_VIDEO', 'maxResults' => 6])))];
        $r = ['veri' => json_encode($d, JSON_UNESCAPED_UNICODE)];
        sorgu('REPLACE INTO film_veri (video_id,veri,zaman) VALUES (?,?,?)', [$v['id'], $r['veri'], date('Y-m-d H:i:s')]);
    }
    json(['tamam' => true, 'veri' => json_decode($r['veri'], true)]);
}
/** Video numaralarına ad ve kanal ekler. */
function oneren_adlari(array $l): array
{
    $l = array_values(array_filter($l, fn($x) => preg_match('/^[\w-]{11}$/', (string)$x['insightTrafficSourceDetail'])));
    if (!$l) return [];
    try { $b = array_column(yt_istek('videos', ['part' => 'snippet', 'id' => implode(',', array_column($l, 'insightTrafficSourceDetail')), 'maxResults' => 50]), null, 'id'); } catch (Hata) { return []; }
    return array_values(array_filter(array_map(fn($x) => isset($b[$x['insightTrafficSourceDetail']]) ? ['yt' => $x['insightTrafficSourceDetail'], 'views' => (int)$x['views'], 'ad' => $b[$x['insightTrafficSourceDetail']]['snippet']['title'] ?? '', 'kanal' => $b[$x['insightTrafficSourceDetail']]['snippet']['channelTitle'] ?? '', 'kid' => $b[$x['insightTrafficSourceDetail']]['snippet']['channelId'] ?? ''] : null, $l)));
}

/* ---------- Kanal raporlarının ekleri ---------- */

/** yt_detay ile birlikte 6 saatte bir çalışır. Biri desteklenmezse diğerleri etkilenmez. */
function veri_detay(array $k): void
{
    $ay = date('Y-m-d', strtotime('-27 days'));
    $yil = date('Y-m-d', strtotime('-364 days'));
    $al = function (array $p) use ($k, $ay): ?array { try { return yt_analiz_istek($k, $p + ['startDate' => $ay]); } catch (Hata $e) { if ($e->getCode() === 503) throw $e; return null; } };
    foreach (['ulke' => ['metrics' => 'views,estimatedMinutesWatched', 'dimensions' => 'country', 'sort' => '-views', 'maxResults' => 25], 'sehir' => ['metrics' => 'views', 'dimensions' => 'city', 'sort' => '-views', 'maxResults' => 15],
        'abonelik' => ['metrics' => 'views,estimatedMinutesWatched', 'dimensions' => 'subscribedStatus'], 'paylasim' => ['metrics' => 'shares', 'dimensions' => 'sharingService', 'sort' => '-shares']] as $tur => $p)
        if (($r = $al($p)) !== null) analiz_yaz($k['id'], $tur, $r);
    if ($r = $al(['metrics' => 'views', 'dimensions' => 'insightTrafficSourceDetail', 'filters' => 'insightTrafficSourceType==RELATED_VIDEO', 'sort' => '-views', 'maxResults' => 25])) if ($r = oneren_adlari($r)) analiz_yaz($k['id'], 'oneren', $r);
    $film = [];
    foreach (sorgu("SELECT id, link FROM videolar WHERE kanal_id=? AND link<>''", [$k['id']]) as $v) $film[yt_video_id($v['link'])][] = $v['id'];
    foreach ($al(['startDate' => $yil, 'metrics' => 'views,subscribersGained,shares', 'dimensions' => 'video', 'sort' => '-views', 'maxResults' => 200]) ?? [] as $x)
        foreach ($film[$x['video']] ?? [] as $i) sorgu('UPDATE videolar SET abone_gelen=?, paylasim=? WHERE id=?', [(int)($x['subscribersGained'] ?? 0), (int)($x['shares'] ?? 0), $i]);
    if ($k['pk_acik'] && ($r = $al(['metrics' => 'views,estimatedRevenue,monetizedPlaybacks,playbackBasedCpm,adImpressions,cpm', 'currency' => 'USD']))) analiz_yaz($k['id'], 'reklam', $r);
}
/** Analiz sayfasındaki yeni kartlar. $kazanc: paylaşılan kanalda para bilgisi gösterilmez. */
function veri_kartlari(array $kanallar, array $videolar, bool $kazanc): void
{
    $kart = function (string $ad, string $not, callable $ic) { ?><section class="panel"><div class="panel-ust"><div><h2><?= $ad ?></h2><p class="soluk"><?= $not ?></p></div></div><?php $ic() ?></section><?php };
    if ($t = analiz_topla($kanallar, 'ulke', 'country', 'views')) $kart('Hangi ülkeden izliyorlar?', 'Son 28 gün. Çeviriyi bu dillere yap', fn() => yatay($t, 8, fn($x) => ULKE[$x] ?? $x));
    $t = array_filter(analiz_topla($kanallar, 'sehir', 'city', 'views'), fn($x, $a) => preg_match('/\p{L}{3}/u', (string)$a), ARRAY_FILTER_USE_BOTH);
    if ($t) $kart('Hangi şehirden?', 'Son 28 gün', fn() => cubuklar(array_map(fn($a, $x) => [(string)$a, $x, '', null], array_keys(array_slice($t, 0, 8, true)), array_slice($t, 0, 8))));
    if ($t = analiz_topla($kanallar, 'abonelik', 'subscribedStatus', 'views')) $kart('Abone mi, yeni izleyici mi?', 'Son 28 gün', fn() => yatay($t, 2, fn($x) => strtoupper($x) === 'SUBSCRIBED' ? 'Abone olanlar' : 'Abone olmayanlar'));
    $o = [];
    foreach ($kanallar as $k) if ($r = json_decode((string)deger("SELECT veri FROM kanal_analiz WHERE kanal_id=? AND tur='oneren'", [$k['id']]), true)) foreach ($r as $x) { $o[$x['yt']] ??= ['views' => 0, 'biz' => false] + $x; $o[$x['yt']]['views'] = ($o[$x['yt']]['n'] = ($o[$x['yt']]['n'] ?? 0) + $x['views']); $o[$x['yt']]['biz'] = $x['kid'] === $k['yt_id']; }
    if ($o) { uasort($o, fn($a, $b) => $b['views'] <=> $a['views']); $dis = array_slice(array_filter($o, fn($x) => !$x['biz']), 0, 8); if ($dis) $kart('Seni öneren videolar', 'İzleyici bu videoların yanında seni görüp gelmiş. Benzer konu ve kapak dene', function () use ($dis) { ?><ul class="onr"><?php foreach ($dis as $x): ?><li><a href="https://www.youtube.com/watch?v=<?= h($x['yt']) ?>" target="_blank" rel="noopener"><span class="kare"><img src="https://i.ytimg.com/vi/<?= h($x['yt']) ?>/mqdefault.jpg" alt="" loading="lazy"></span><span><b><?= h($x['ad']) ?></b><small class="soluk"><?= h($x['kanal']) ?></small></span><em><?= sayi($x['views']) ?></em></a></li><?php endforeach ?></ul><?php }); }
    $ab = array_filter($videolar, fn($v) => (int)$v['abone_gelen'] > 0);
    usort($ab, fn($a, $b) => $b['abone_gelen'] <=> $a['abone_gelen']);
    if ($ab) $kart('Abone kazandıran filmler', 'Son 12 ayda filmden gelen abone', fn() => cubuklar(array_map(fn($v) => [$v['baslik'], (int)$v['abone_gelen'], 'index.php?s=video&id=' . $v['id'], kapak_url($v)], array_slice($ab, 0, 6)), '+'));
    if ($t = analiz_topla($kanallar, 'paylasim', 'sharingService', 'shares')) { $p = []; foreach ($t as $a => $x) if ($x) { $ad = PAYLASIM[strtoupper((string)$a)] ?? 'Diğer'; $p[$ad] = ($p[$ad] ?? 0) + $x; } arsort($p); if ($p) $kart('Nerede paylaşılıyor?', 'Son 28 günde ' . sayi(array_sum($p)) . ' paylaşım', fn() => cubuklar(array_map(fn($a, $x) => [(string)$a, $x, '', null], array_keys(array_slice($p, 0, 7, true)), array_slice($p, 0, 7)))); }
    if ($kazanc) { $r = ['views' => 0, 'estimatedRevenue' => 0, 'monetizedPlaybacks' => 0, 'adImpressions' => 0]; $c = $pb = 0;
        foreach ($kanallar as $k) foreach (json_decode((string)deger("SELECT veri FROM kanal_analiz WHERE kanal_id=? AND tur='reklam'", [$k['id']]), true) ?: [] as $x) { foreach ($r as $a => $_) $r[$a] += (float)($x[$a] ?? 0); $c += ($x['cpm'] ?? 0) * ($x['adImpressions'] ?? 0); $pb += ($x['playbackBasedCpm'] ?? 0) * ($x['monetizedPlaybacks'] ?? 0); }
        $d = fn(float $x) => '$' . number_format($x, 2, ',', '.');
        if ($r['views'] && $r['estimatedRevenue']) $kart('Reklam değeri', 'Son 28 gün', function () use ($r, $c, $pb, $d) { ?><dl class="rk"><div><dt>1.000 izlenmede eline geçen</dt><dd><?= $d($r['estimatedRevenue'] / $r['views'] * 1000) ?></dd></div><?php if ($pb): ?><div><dt>1.000 reklamlı izlenmede reklamverenin ödediği</dt><dd><?= $d($pb / $r['monetizedPlaybacks']) ?></dd></div><?php endif; if ($c): ?><div><dt>1.000 reklam gösteriminde ödenen</dt><dd><?= $d($c / $r['adImpressions']) ?></dd></div><?php endif ?></dl><?php }); }
}
/** Kendi kanalları ve kendisiyle paylaşılanlar. */
function gorulen_kanallar(): array
{
    $kid = ben()['id'];
    return array_map(fn($k) => ['paylasilan' => $k['kullanici_id'] !== $kid] + $k, sorgu("SELECT * FROM kanallar WHERE kullanici_id=? OR id IN (SELECT kanal_id FROM ekip WHERE kullanici_id=? AND yetki='izle') ORDER BY kullanici_id=? DESC, izlenme DESC, ad", [$kid, $kid, $kid])->fetchAll());
}
