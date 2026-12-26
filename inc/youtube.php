<?php
// YouTube linkleri ve YouTube Data API v3 istatistikleri.
declare(strict_types=1);

const YT_BAYAT = 3600; // Sayılar en fazla saatte bir kendiliğinden tazelenir.

function youtube_link(string $v, bool $kanal): string
{
    if ($v === '') return '';
    if ($kanal && preg_match('/^@[\p{L}\p{N}._\-]+$/u', $v)) return 'https://www.youtube.com/' . $v;
    if (!preg_match('~^https?://~i', $v)) $v = 'https://' . $v;
    $host = strtolower((string)parse_url($v, PHP_URL_HOST));
    $gecerli = in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'studio.youtube.com', 'youtu.be'], true);
    if (!$gecerli) throw new Hata('Bu bir YouTube linki değil. Örnek: https://' . ($kanal ? 'www.youtube.com/@kanaladi' : 'youtu.be/...'));
    if (!$kanal && yt_video_id($v) === '') throw new Hata('Bu linkte video bulunamadı. Videonun paylaş linkini yapıştır.');
    return $v;
}
function yt_video_id(string $l): string
{
    $k = '([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])';
    return preg_match("~youtu\.be/$k|[?&]v=$k|/(?:shorts|live|embed|video)/$k~", $l, $m) ? end($m) : '';
}

function yt_istek(string $uc, array $p): array
{
    $c = curl_init((ayar('yt_api') ?: 'https://www.googleapis.com/youtube/v3') . "/$uc?" . http_build_query($p));
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['X-Goog-Api-Key: ' . sistem('yt_anahtar'), 'Accept: application/json']]);
    $g = curl_exec($c);
    $kod = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    if ($g === false) throw new Hata('YouTube\'a bağlanılamadı.');
    $j = json_decode($g, true);
    if ($kod === 200 && is_array($j)) return $j['items'] ?? [];
    $neden = $j['error']['errors'][0]['reason'] ?? '';
    throw new Hata(match (true) {
        in_array($neden, ['quotaExceeded', 'dailyLimitExceeded', 'rateLimitExceeded'], true) => 'YouTube\'un günlük sorgu sınırı doldu, yarın devam eder.',
        $neden === 'accessNotConfigured' => 'Google projesinde "YouTube Data API v3" açılmamış.',
        $kod === 400 || $kod === 403 => 'YouTube API anahtarı kabul edilmedi.',
        default => "YouTube yanıt vermedi ($kod).",
    });
}

/** Kayıtlı anahtarı tek bir sorguyla dener; sorun varsa açıklamasını, yoksa boş metin döner. */
function yt_dene(): string
{
    try { yt_istek('videos', ['part' => 'id', 'chart' => 'mostPopular', 'maxResults' => 1]); return ''; } catch (Hata $e) { return $e->getMessage(); }
}

/** Verilen kanalların ve altlarındaki videoların sayılarını tazeler. */
function yt_guncelle(array $kanallar): void
{
    if (!$kanallar || sistem('yt_anahtar') === '') return;
    $idler = array_column($kanallar, 'id');
    $yer = implode(',', array_fill(0, count($idler), '?'));
    // Önce zaman yazılır: aynı anda açılan sayfalar aynı sorguyu tekrarlamaz.
    sorgu("UPDATE kanallar SET yt_zaman=NOW(), yt_hata='' WHERE id IN ($yer)", $idler);
    try {
        $kimlikli = [];
        foreach ($kanallar as $k) {
            $yol = rawurldecode((string)parse_url($k['link'], PHP_URL_PATH));
            if ($k['yt_id']) $kimlikli[$k['yt_id']][] = $k['id'];
            elseif (preg_match('~/channel/(UC[\w-]{22})~', $yol, $m)) $kimlikli[$m[1]][] = $k['id'];
            elseif (preg_match('~/@([^/]+)~u', $yol, $m)) yt_kanal_yaz(yt_istek('channels', ['part' => 'snippet,statistics', 'forHandle' => '@' . $m[1]])[0] ?? null, [$k['id']]);
            elseif (preg_match('~/user/([^/]+)~u', $yol, $m)) yt_kanal_yaz(yt_istek('channels', ['part' => 'snippet,statistics', 'forUsername' => $m[1]])[0] ?? null, [$k['id']]);
            else sorgu('UPDATE kanallar SET yt_hata=? WHERE id=?', ['Sayılar için kanal linkini @kanaladi biçiminde gir.', $k['id']]);
        }
        foreach (array_chunk($kimlikli, 50, true) as $grup) {
            $gelen = array_column(yt_istek('channels', ['part' => 'snippet,statistics', 'id' => implode(',', array_keys($grup)), 'maxResults' => 50]), null, 'id');
            foreach ($grup as $ytid => $kidler) yt_kanal_yaz($gelen[$ytid] ?? null, $kidler);
        }
        $vid = [];
        foreach (sorgu("SELECT id, link FROM videolar WHERE link<>'' AND kanal_id IN ($yer)", $idler) as $v) $vid[yt_video_id($v['link'])][] = $v['id'];
        unset($vid['']);
        foreach (array_chunk($vid, 50, true) as $grup) {
            $gelen = array_column(yt_istek('videos', ['part' => 'statistics', 'id' => implode(',', array_keys($grup)), 'maxResults' => 50]), 'statistics', 'id');
            foreach ($grup as $ytid => $vidler) {
                $s = $gelen[$ytid] ?? [];
                foreach ($vidler as $i) sorgu('UPDATE videolar SET izlenme=?, begeni=?, yorum=? WHERE id=?', [$s['viewCount'] ?? null, $s['likeCount'] ?? null, $s['commentCount'] ?? null, $i]);
            }
        }
    } catch (Hata $e) {
        sorgu("UPDATE kanallar SET yt_hata=? WHERE id IN ($yer)", [$e->getMessage(), ...$idler]);
    }
}
function yt_kanal_yaz(?array $y, array $kidler): void
{
    foreach ($kidler as $id) {
        if (!$y) { sorgu('UPDATE kanallar SET yt_hata=? WHERE id=?', ['Bu linkte bir YouTube kanalı bulunamadı.', $id]); continue; }
        $s = $y['statistics'];
        $abone = empty($s['hiddenSubscriberCount']) ? ($s['subscriberCount'] ?? null) : null;
        sorgu('UPDATE kanallar SET yt_id=?, yt_resim=?, abone=?, izlenme=? WHERE id=?',
            [$y['id'], $y['snippet']['thumbnails']['medium']['url'] ?? $y['snippet']['thumbnails']['default']['url'] ?? '', $abone, $s['viewCount'] ?? null, $id]);
        sorgu('REPLACE INTO kanal_gun (kanal_id,gun,abone,izlenme) VALUES (?,CURDATE(),?,?)', [$id, $abone, $s['viewCount'] ?? null]);
    }
}
