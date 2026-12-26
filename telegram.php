<?php
// Telegram botuna yazılan mesajlar buraya gelir. Yalnızca Telegram'ın bildiği gizli başlıkla çalışır.
declare(strict_types=1);
foreach (['cekirdek', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'uslup', 'otoyorum', 'haftaplan', 'ceviri', 'bakim', 'rakip', 'ekip', 'seri', 'gelir', 'yorum', 'analiz'] as $d) require __DIR__ . "/inc/$d.php";
$gizli = sistem('tg_gizli');
if ($gizli === '' || $_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($gizli, (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? ''))) { http_response_code(404); exit; }
try {
    $m = json_decode((string)file_get_contents('php://input', false, null, 0, 65536), true)['message'] ?? [];
    if (($m['chat']['type'] ?? '') === 'private' && is_string($m['text'] ?? null)) tg_mesaj((string)$m['chat']['id'], trim($m['text']));
} catch (Throwable $e) {
    error_log((string)$e);
}
