<?php
// İzlenme süresi (YouTube Analytics) ve para kazanma şartlarına kalan yol.
declare(strict_types=1);

const PK_ABONE = 1000;
const PK_YENI_GUN = '2027-02-01'; // YouTube bu tarihte yeni başvurular için saat şartını 8.000'e çıkarıyor.
function pk_saat(?string $gun = null): int { return ($gun ?? date('Y-m-d')) >= PK_YENI_GUN ? 8000 : 4000; }

function yt_analiz_istek(array $k, array $p): array
{
    [$d, $j] = google('GET', (ayar('yt_analiz') ?: 'https://youtubeanalytics.googleapis.com/v2') . '/reports?' . http_build_query($p + ['ids' => 'channel==MINE', 'endDate' => date('Y-m-d')]), ['Authorization: Bearer ' . yt_erisim($k['id'])]);
    if ($d === 200) {
        $ad = array_column($j['columnHeaders'] ?? [], 'name');
        return array_map(fn($r) => array_combine($ad, $r), $j['rows'] ?? []);
    }
    $neden = $j['error']['errors'][0]['reason'] ?? $j['error']['details'][0]['reason'] ?? '';
    throw new Hata(match (true) {
        in_array($neden, ['accessNotConfigured', 'SERVICE_DISABLED'], true) => 'Google projesinde "YouTube Analytics API" açılmamış.',
        $d === 401 || $d === 403 => 'İzlenme süresi için izin eksik. Kanalın bağlantısını kaldırıp yeniden bağla.',
        default => "İzlenme süresi alınamadı ($d).",
    }, $d === 0 || $d >= 500 ? 503 : 0);
}
/** Bağlı kanalın izlenme sürelerini 6 saatte bir alır. Hata olursa diğer sayılar etkilenmez. */
function yt_analiz(array $k): void
{
    if ($k['yt_yetki'] === '' || ($k['analiz_zaman'] && strtotime($k['analiz_zaman']) > time() - 21600)) return;
    sorgu("UPDATE kanallar SET analiz_zaman=?, analiz_hata='' WHERE id=?", [date('Y-m-d H:i:s'), $k['id']]);
    $olcu = 'views,estimatedMinutesWatched,averageViewDuration,averageViewPercentage';
    $yil = date('Y-m-d', strtotime('-364 days'));
    try {
        // Shorts akışındaki izlenme 4.000 saate sayılmaz, bu yüzden türe göre ayrılır.
        $topla = function (string $bas) use ($k, $olcu): array {
            $t = ['dk' => 0, 'sure' => null, 'yuzde' => null];
            foreach (yt_analiz_istek($k, ['startDate' => $bas, 'metrics' => $olcu, 'dimensions' => 'creatorContentType']) as $r) {
                $tur = strtolower(str_replace('_', '', (string)$r['creatorContentType']));
                if ($tur === 'videoondemand' || $tur === 'livestream') $t['dk'] += (int)$r['estimatedMinutesWatched'];
                if ($tur === 'videoondemand') { $t['sure'] = (int)$r['averageViewDuration']; $t['yuzde'] = (float)$r['averageViewPercentage']; }
            }
            return $t;
        };
        $y = $topla($yil);
        $a = $topla(date('Y-m-d', strtotime('-27 days')));
        sorgu('UPDATE kanallar SET dk_yil=?, dk_ay=?, ort_sure=?, ort_yuzde=? WHERE id=?', [$y['dk'], $a['dk'], $y['sure'], $y['yuzde'], $k['id']]);
        $film = [];
        foreach (sorgu("SELECT id, link FROM videolar WHERE kanal_id=? AND link<>''", [$k['id']]) as $v) $film[yt_video_id($v['link'])][] = $v['id'];
        foreach (yt_analiz_istek($k, ['startDate' => $yil, 'metrics' => $olcu, 'dimensions' => 'video', 'sort' => '-estimatedMinutesWatched', 'maxResults' => 200]) as $r)
            foreach ($film[$r['video']] ?? [] as $i) sorgu('UPDATE videolar SET dk=?, ort_sure=?, ort_yuzde=? WHERE id=?', [(int)$r['estimatedMinutesWatched'], (int)$r['averageViewDuration'], (float)$r['averageViewPercentage'], $i]);
        yt_detay($k);
        yt_gelir($k);
        veri_detay($k);
        yt_ilk_hafta($k);
    } catch (Hata $e) {
        sorgu('UPDATE kanallar SET analiz_hata=? WHERE id=?', [$e->getMessage(), $k['id']]);
    }
}

/** Son 28 günde kazanılan abone; en az 7 günlük kayıt yoksa null. */
function abone_hizi(int $kanal): ?float
{
    $l = sorgu('SELECT gun, abone FROM kanal_gun WHERE kanal_id=? AND abone IS NOT NULL AND gun >= CURDATE() - INTERVAL 28 DAY ORDER BY gun', [$kanal])->fetchAll();
    if (count($l) < 2) return null;
    $gun = (strtotime(end($l)['gun']) - strtotime($l[0]['gun'])) / 86400;
    return $gun < 7 ? null : (end($l)['abone'] - $l[0]['abone']) / $gun;
}
/** Para kazanmaya kalan yol. saat null ise izlenme süresi henüz bilinmiyordur. */
function kazanc(array $k): array
{
    $saat = $k['dk_yil'] === null ? null : intdiv((int)$k['dk_yil'], 60);
    $hedef = pk_saat();
    $ka = max(0, PK_ABONE - (int)$k['abone']);
    $ks = $saat === null ? null : max(0, $hedef - $saat);
    $kaldi = array_filter([$ka ? sayi($ka) . ' abone' : '', $ks ? sayi($ks) . ' saat izlenme' : '']);
    $yakin = $ka <= 200 && ($ks ?? INF) <= $hedef * .2;
    $tamam = !$ka && $ks === 0;
    $yazi = match (true) {
        $tamam => 'Para kazanma şartları tamam, artık başvurabilirsin!',
        $ks === null && !$ka => 'Abone şartı tamam. Sıra izlenme saatinde.',
        $ks === null => 'Para kazanmak için ' . sayi($ka) . ' abone daha gerekiyor',
        default => 'Para kazanmana ' . ($yakin ? 'sadece ' : '') . implode(' ve ', $kaldi) . ' kaldı',
    };
    return ['saat' => $saat, 'hedef' => $hedef, 'ka' => $ka, 'ks' => $ks, 'tamam' => $tamam, 'yazi' => $yazi, 'tahmin' => $tamam || $ks === null ? '' : kazanc_tahmini($k, (int)$saat, $ka)];
}
function kazanc_tahmini(array $k, int $saat, int $ka): string
{
    $gs = (int)$k['dk_ay'] / 60 / 28;
    $ga = $ka ? abone_hizi($k['id']) : 0;
    if ($ga === null) return ''; // Abone geçmişi birikene kadar tahmin yapılmaz.
    if ($ka && $ga <= 0) return 'Son haftalarda abone artmamış, bu yüzden tarih tahmini yapılamıyor.';
    $gunA = $ka ? (int)ceil($ka / $ga) : 0;
    $bul = function (int $h) use ($saat, $gs): ?int {
        if ($saat >= $h) return 0;
        // Saatler 12 ay sonra düşer; günlük hız yıla yaymaya yetmiyorsa hedefe varılmaz.
        return $gs * 365 < $h ? null : (int)ceil(($h - $saat) / $gs);
    };
    $gun = fn(int $n) => date('Y-m-d', strtotime("+$n days"));
    $n = $bul($h = pk_saat());
    $kacti = $n === null || $gun(max($n, $gunA)) >= PK_YENI_GUN;
    if ($h === 4000 && $kacti) { $n = $bul($h = 8000); }
    $not = $h === 8000 && date('Y-m-d') < PK_YENI_GUN ? ' 1 Şubat 2027\'ye yetişmediği için 8.000 saate göre hesaplandı.' : '';
    if ($n === null) return 'Günde ' . sayi(round($gs, 1) < 10 ? round($gs) : $gs) . ' saat izleniyorsun. ' . sayi($h) . ' saat için günde yaklaşık ' . sayi(ceil($h / 365)) . ' saat gerekiyor.' . $not;
    $g = max($n, $gunA);
    return 'Bu tempoyla yaklaşık ' . ($g < 60 ? "$g gün" : round($g / 30.4) . ' ay') . ' sonra tamam.' . $not;
}
