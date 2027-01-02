<?php
// Video ve kapakları yalnızca sahibine ve yöneticiye gönderir; ileri sarma için Range destekler.
declare(strict_types=1);

function medya_gonder(): never
{
    if (($_GET['t'] ?? '') === 'klip') klip_medya();
    $v = video_oku((int)($_GET['id'] ?? 0));
    session_write_close();
    $kapak = in_array($_GET['t'] ?? '', ['kapak', 'secenek'], true);
    if (($_GET['t'] ?? '') === 'secenek') $v['kapak'] = (string)deger("SELECT deger FROM film_secenek WHERE id=? AND video_id=? AND tur='kapak'", [(int)($_GET['k'] ?? 0), $v['id']]);
    // İstatistik için paylaşılan kanalda ham film dosyası verilmez.
    if (!$kapak && $v['kullanici_id'] !== ben()['id'] && !ben()['yonetici'] && yalniz_izler($v['kanal_id'])) { http_response_code(403); exit('Bu dosyayı yalnızca kanal sahibi açabilir.'); }
    $ad = $kapak ? $v['kapak'] : $v['dosya'];
    $yol = depo(($kapak ? 'kapak/' : 'video/') . $ad);
    if (!$ad || !is_file($yol)) { http_response_code(404); exit('Dosya bulunamadı.'); }

    $uz = strtolower(pathinfo($v['dosya_adi'], PATHINFO_EXTENSION));
    dosya_yolla($yol, $kapak ? 'image/jpeg' : (UZANTILAR[$uz] ?? 'application/octet-stream'), isset($_GET['indir']) ? $v['dosya_adi'] : '');
}
/** Dosyayı Range destekleyerek yollar. $ad verilirse indirme olarak. $bitince, son bayta kadar ulaşınca çalışır. */
function dosya_yolla(string $yol, string $tur, string $ad = '', ?callable $bitince = null): never
{
    $boyut = filesize($yol);
    header('Content-Type: ' . $tur);
    header('Cache-Control: private, max-age=86400');
    header('Accept-Ranges: bytes');
    header('X-Accel-Buffering: no');
    if ($ad !== '') header('Content-Disposition: attachment; filename="video.' . preg_replace('/[^a-z0-9]/i', '', pathinfo($ad, PATHINFO_EXTENSION)) . "\"; filename*=UTF-8''" . rawurlencode($ad));
    $bas = 0;
    $son = $boyut - 1;
    if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $m) && $m[1] . $m[2] !== '') {
        if ($m[1] === '') $bas = max(0, $boyut - (int)$m[2]);
        else { $bas = (int)$m[1]; if ($m[2] !== '') $son = min($son, (int)$m[2]); }
        if ($bas > $son) { http_response_code(416); header("Content-Range: bytes */$boyut"); exit; }
        http_response_code(206);
        header("Content-Range: bytes $bas-$son/$boyut");
    }
    header('Content-Length: ' . ($son - $bas + 1));
    if ($_SERVER['REQUEST_METHOD'] === 'HEAD') exit;

    set_time_limit(0);
    ini_set('zlib.output_compression', '0');
    while (ob_get_level()) ob_end_clean();
    $f = fopen($yol, 'rb');
    fseek($f, $bas);
    for ($kalan = $son - $bas + 1; $kalan > 0 && !connection_aborted();) {
        $p = fread($f, min(1048576, $kalan));
        if ($p === false || $p === '') break;
        echo $p;
        flush();
        $kalan -= strlen($p);
    }
    if ($bitince && $kalan <= 0 && $son === $boyut - 1 && !connection_aborted()) $bitince();
    exit;
}
