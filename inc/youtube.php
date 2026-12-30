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

function yt_istek(string $uc, array $p, bool $tam = false): array
{
    $c = curl_init((ayar('yt_api') ?: 'https://www.googleapis.com/youtube/v3') . "/$uc?" . http_build_query($p));
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['X-Goog-Api-Key: ' . sistem('yt_anahtar'), 'Accept: application/json']]);
    $g = curl_exec($c);
    $kod = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    if ($g === false) throw new Hata('YouTube\'a bağlanılamadı.');
    $j = json_decode($g, true);
    if ($kod === 200 && is_array($j)) return $tam ? $j : ($j['items'] ?? []);
    $neden = $j['error']['errors'][0]['reason'] ?? '';
    throw new Hata(match (true) {
        in_array($neden, ['quotaExceeded', 'dailyLimitExceeded', 'rateLimitExceeded'], true) => 'YouTube\'un günlük sorgu sınırı doldu, yarın devam eder.',
        $neden === 'accessNotConfigured' => 'Google projesinde "YouTube Data API v3" açılmamış.',
        $kod === 400 || $kod === 403 => 'YouTube API anahtarı kabul edilmedi.',
        default => "YouTube yanıt vermedi ($kod).",
    }, $kod);
}

/** Kayıtlı anahtarı tek bir sorguyla dener; sorun varsa açıklamasını, yoksa boş metin döner. */
function yt_dene(): string
{
    try { yt_istek('videos', ['part' => 'id', 'chart' => 'mostPopular', 'maxResults' => 1]); return ''; } catch (Hata $e) { return $e->getMessage(); }
}

/** Verilen kanalların ve altlarındaki videoların sayılarını tazeler. */
function yt_guncelle(array $kanallar): void
{
    yt_zamani_gelenler();
    if (!$kanallar || sistem('yt_anahtar') === '') return;
    $idler = array_column($kanallar, 'id');
    $yer = implode(',', array_fill(0, count($idler), '?'));
    // Önce zaman yazılır: aynı anda açılan sayfalar aynı sorguyu tekrarlamaz.
    sorgu("UPDATE kanallar SET yt_zaman=NOW(), yt_hata='' WHERE id IN ($yer)", $idler);
    $simdi = date('Y-m-d H:i:s');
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
        foreach (sorgu("SELECT * FROM kanallar WHERE yt_id<>'' AND id IN ($yer)", $idler)->fetchAll() as $k) { yt_aktar($k); yt_analiz($k); yt_yorum_al($k); }
        $vid = [];
        foreach (sorgu("SELECT id, link FROM videolar WHERE link<>'' AND kanal_id IN ($yer)", $idler) as $v) $vid[yt_video_id($v['link'])][] = $v['id'];
        unset($vid['']);
        foreach (array_chunk($vid, 50, true) as $grup) {
            $gelen = array_column(yt_istek('videos', ['part' => 'snippet,statistics,contentDetails', 'id' => implode(',', array_keys($grup)), 'maxResults' => 50]), null, 'id');
            foreach ($grup as $ytid => $vidler) {
                $s = $gelen[$ytid]['statistics'] ?? [];
                $an = $gelen[$ytid]['snippet']['publishedAt'] ?? null;
                $an = $an ? date('Y-m-d H:i:s', strtotime($an)) : null;
                $sure = yt_sure($gelen[$ytid]['contentDetails']['duration'] ?? '');
                foreach ($vidler as $i) {
                    sorgu('UPDATE videolar SET izlenme=?, begeni=?, yorum=?, sure=COALESCE(sure,?), yayin_an=COALESCE(?,yayin_an) WHERE id=?', [$s['viewCount'] ?? null, $s['likeCount'] ?? null, $s['commentCount'] ?? null, $sure, $an, $i]);
                    if (isset($s['viewCount'])) sorgu('REPLACE INTO video_gun (video_id,gun,izlenme) VALUES (?,CURDATE(),?)', [$i, $s['viewCount']]);
                    if (isset($s['viewCount'])) sorgu('INSERT IGNORE INTO video_saat (video_id,an,izlenme) VALUES (?,?,?)', [$i, $simdi, $s['viewCount']]);
                }
            }
        }
        foreach (sorgu("SELECT * FROM kanallar WHERE yt_id<>'' AND id IN ($yer)", $idler)->fetchAll() as $k) bildirim_tara($k);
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

/** PT1H2M3S → saniye */
function yt_sure(string $s): ?int
{
    if (!preg_match('/^P(?:(\d+)D)?T?(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', $s, $m) || $s === '') return null;
    return ((int)($m[1] ?? 0) * 86400 + (int)($m[2] ?? 0) * 3600 + (int)($m[3] ?? 0) * 60 + (int)($m[4] ?? 0)) ?: null;
}

/** Kanalın YouTube'daki herkese açık videolarını film olarak ekler. İlk seferde hepsine, sonra yalnızca yenilere bakar. */
function yt_aktar(array $k): void
{
    $var = [];
    foreach (sorgu("SELECT link FROM videolar WHERE kanal_id=? AND link<>''", [$k['id']]) as $v) $var[yt_video_id($v['link'])] = true;
    foreach (sorgu('SELECT yt FROM yt_atla WHERE kanal_id=?', [$k['id']]) as $v) $var[$v['yt']] = true;
    $liste = 'UU' . substr($k['yt_id'], 2); // Kanalın "yüklenenler" listesi
    $yeni = [];
    $sayfa = '';
    for ($i = 0; $i < 40; $i++) {
        try { $j = yt_istek('playlistItems', ['part' => 'snippet,contentDetails', 'playlistId' => $liste, 'maxResults' => 50, 'pageToken' => $sayfa], true); }
        catch (Hata $e) {
            if ($e->getCode() === 404) break; // Hiç video yok
            throw $e;
        }
        $bilinen = false;
        foreach ($j['items'] ?? [] as $o) {
            $id = $o['contentDetails']['videoId'] ?? '';
            if (!preg_match('/^[\w-]{11}$/', $id) || empty($o['contentDetails']['videoPublishedAt'])) continue; // Silinmiş ya da gizli
            if (isset($var[$id])) { $bilinen = true; continue; }
            $var[$id] = true;
            $yeni[] = $o;
        }
        $sayfa = $j['nextPageToken'] ?? '';
        if ($sayfa === '' || ($bilinen && $k['yt_tam'])) break;
    }
    usort($yeni, fn($a, $b) => strcmp($a['contentDetails']['videoPublishedAt'], $b['contentDetails']['videoPublishedAt']));
    $sira = (int)deger('SELECT MAX(sira) FROM videolar WHERE kanal_id=?', [$k['id']]);
    foreach ($yeni as $o) {
        $s = $o['snippet'];
        $t = $s['thumbnails'] ?? [];
        $kapak = $t['maxres']['url'] ?? $t['standard']['url'] ?? $t['high']['url'] ?? $t['medium']['url'] ?? '';
        $link = 'https://youtu.be/' . $o['contentDetails']['videoId'];
        $baslik = mb_substr($s['title'], 0, 200);
        $gun = (new DateTime($o['contentDetails']['videoPublishedAt']))->setTimezone(new DateTimeZone('Europe/Istanbul'))->format('Y-m-d');
        // Aynı başlıklı, linki girilmemiş film varsa yenisi açılmaz, YouTube'daki ona bağlanır.
        $es = satir("SELECT id FROM videolar WHERE kanal_id=? AND link='' AND baslik=? LIMIT 1", [$k['id'], $baslik]);
        $es ??= satir("SELECT v.id FROM videolar v JOIN film_secenek s ON s.video_id=v.id AND s.tur='baslik' WHERE v.kanal_id=? AND v.link='' AND s.deger=? LIMIT 1", [$k['id'], $baslik]);
        if ($es) sorgu("UPDATE videolar SET baslik=?, link=?, durum='yayinda', yayin_tarihi=?, yt_kapak=? WHERE id=?", [$baslik, $link, $gun, $kapak, $es['id']]);
        else sorgu("INSERT INTO videolar (kanal_id,sira,baslik,aciklama,etiketler,link,durum,yayin_tarihi,notlar,yt_kapak) VALUES (?,?,?,?,'',?,'yayinda',?,'',?)",
            [$k['id'], ++$sira, $baslik, mb_substr($s['description'] ?? '', 0, 5000), $link, $gun, $kapak]);
    }
    if (!$k['yt_tam']) sorgu('UPDATE kanallar SET yt_tam=1 WHERE id=?', [$k['id']]);
}

/** YouTube kapaklarını sunucuya kopyalar. Tek seferde 40 tanesini alır, kalan sayısını döner. */
function yt_kapak_al(array $kanallar): int
{
    $yer = implode(',', array_fill(0, count($kanallar), '?'));
    $sart = "kapak='' AND yt_kapak<>'' AND kanal_id IN ($yer)";
    $l = sorgu("SELECT id, yt_kapak FROM videolar WHERE $sart ORDER BY id DESC LIMIT 40", $kanallar)->fetchAll();
    $m = curl_multi_init();
    $is = [];
    foreach ($l as $v) {
        if (!preg_match('~^https://i\d?\.ytimg\.com/~', $v['yt_kapak'])) { sorgu("UPDATE videolar SET yt_kapak='' WHERE id=?", [$v['id']]); continue; }
        $c = curl_init(ayar('yt_kapak_kok') ? ayar('yt_kapak_kok') . parse_url($v['yt_kapak'], PHP_URL_PATH) : $v['yt_kapak']);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20]);
        curl_multi_add_handle($m, $c);
        $is[] = [$v['id'], $c];
    }
    do { $s = curl_multi_exec($m, $calisan); if ($calisan) curl_multi_select($m, 1); } while ($calisan && $s === CURLM_OK);
    foreach ($is as [$id, $c]) {
        $g = (string)curl_multi_getcontent($c);
        $b = strlen($g) > 100 && strlen($g) < 5242880 ? @getimagesizefromstring($g) : false;
        $ad = bin2hex(random_bytes(16)) . '.jpg';
        if ($b && $b[2] === IMAGETYPE_JPEG && file_put_contents(depo('kapak/' . $ad), $g) === strlen($g)) sorgu("UPDATE videolar SET kapak=?, yt_kapak='' WHERE id=? AND kapak=''", [$ad, $id]);
        else sorgu("UPDATE videolar SET yt_kapak='' WHERE id=?", [$id]); // Alınamayan kapak YouTube'dan gösterilir
        curl_multi_remove_handle($m, $c);
    }
    return $l ? (int)deger("SELECT COUNT(*) FROM videolar WHERE $sart", $kanallar) : 0;
}
