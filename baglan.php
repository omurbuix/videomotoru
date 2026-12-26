<?php
// Claude'un bağlandığı adres: baglan.php/<kanal anahtarı>
declare(strict_types=1);
foreach (['cekirdek', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'seri', 'gelir', 'yorum', 'analiz', 'islemler', 'api'] as $d) require __DIR__ . "/inc/$d.php";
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
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') $cik(405, ['error' => 'Bu adres tarayıcıda açılmaz. Claude\'a bağlayıcı olarak eklenir.'], ['Allow: POST']);
    semayi_guncelle();
    $a = api_gelen_anahtar();
    if ($a === '') $cik(401, ['error' => 'Anahtar yok.'], ['WWW-Authenticate: Bearer']);
    if (!api_tani('a.ozet=?', [hash('sha256', $a)])) $cik(404, ['error' => 'Bu anahtar silinmiş ya da geçersiz. Panelden yenisini oluştur.']);
    $g = (string)file_get_contents('php://input', false, null, 0, 1048577);
    $m = strlen($g) > 1048576 ? null : json_decode($g, true, 32);
    if (!is_array($m) || array_is_list($m)) $cik(400, ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'JSON okunamadı']]);
    [$kod, $v, $film] = api_mesaj($m);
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
        if (isset($v['result']['structuredContent'])) {
            $r = a_durum(['film_id' => $film]);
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
