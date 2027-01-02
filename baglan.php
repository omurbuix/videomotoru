<?php
// Claude'un bağlandığı adres.
// baglan.php/<kanal anahtarı>: sohbete yapıştırılan kanal linki. Açılınca kılavuz verir, ?arac= ile çalışır.
// baglan.php/ortak: Claude hesabına bir kere eklenen, anahtarsız ortak bağlayıcı.
declare(strict_types=1);
foreach (['cekirdek', 'surpriz', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'uslup', 'otoyorum', 'haftaplan', 'ceviri', 'bakim', 'rakip', 'ekip', 'paylas', 'secenek', 'seri', 'gelir', 'yorum', 'analiz', 'veri', 'tahmin', 'lig', 'yaris', 'defter', 'klip', 'klipekran', 'islemler', 'api'] as $d) require __DIR__ . "/inc/$d.php";
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
ob_start();
$film = 0;
$cik = function (int $k, ?array $v, array $b = []): never { ob_end_clean(); api_cevap($k, $v, $b); exit; };
try {
    // Başka bir web sitesinin tarayıcıdan bu adresi kullanmasına izin verilmez.
    $kaynak = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($kaynak !== '' && $kaynak !== api_site() && !preg_match('~^https://([\w-]+\.)?claude\.(ai|com)$~', $kaynak)) $cik(403, ['error' => 'Bu siteden bağlanılamaz.']);
    semayi_guncelle();
    $a = api_gelen_anahtar();
    $ortak = $a === '' && basename((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) === 'ortak';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && ($a === '' || $_SERVER['REQUEST_METHOD'] !== 'GET' || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/event-stream'))) $cik(405, ['error' => 'Bu adres Claude\'a bağlayıcı olarak eklenir.'], ['Allow: POST']);
    if ($a === '' && !$ortak) $cik(401, ['error' => 'Anahtar yok.'], ['WWW-Authenticate: Bearer']);
    if (!$ortak && !api_tani('a.ozet=?', [hash('sha256', $a)])) $cik(404, ['error' => 'Bu anahtar silinmiş ya da geçersiz. Panelden yenisini oluştur.']);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') { ob_end_clean(); header('Content-Type: text/plain; charset=utf-8'); echo api_kilavuz(api_adresi($a)); exit; }
    $g = (string)file_get_contents('php://input', false, null, 0, 1048577);
    $m = strlen($g) > 1048576 ? null : json_decode($g, true, 32);
    $kabuk = !$ortak && is_string($_GET['arac'] ?? null);
    if ($kabuk && trim($g) === '') $m = [];
    if (!is_array($m) || ($m && array_is_list($m)) || (!$m && !$kabuk)) $cik(400, ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'JSON okunamadı']]);
    if ($kabuk) {
        try { $v = api_calistir($_GET['arac'], $m); $kod = 200; if (in_array($_GET['arac'], ['linkten_al', 'youtube_gonder', 'durum'], true)) $film = (int)$m['film_id']; }
        catch (Hata $e) { $cik(422, ['hata' => $e->getMessage()]); }
    } else [$kod, $v, $film] = api_mesaj($m, $ortak);
} catch (Throwable $e) {
    error_log((string)$e);
    $cik(500, ['jsonrpc' => '2.0', 'id' => $m['id'] ?? null, 'error' => ['code' => -32603, 'message' => 'Panelde beklenmeyen bir hata oldu.']]);
}
ob_end_clean();
$birak = function_exists('fastcgi_finish_request') ? 'fastcgi_finish_request' : (function_exists('litespeed_finish_request') ? 'litespeed_finish_request' : null);
// Sunucu yanıttan sonra çalışmayı bırakmıyorsa iş, yanıttan önce kısa bir süre yürütülür.
try {
    if ($film && !$birak) {
        api_surdur($film, 15);
        $r = ['kanal' => api_kanal_adi()] + a_durum(['film_id' => $film]);
        if ($kabuk) $v = $r;
        elseif (isset($v['result']['structuredContent'])) {
            $v['result']['structuredContent'] = $r;
            $v['result']['content'][0]['text'] = json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
} catch (Throwable $e) { error_log((string)$e); }
api_cevap($kod, $v);
if ($film && $birak) {
    $birak();
    try { api_surdur($film, 240); } catch (Throwable $e) { error_log((string)$e); }
}
