<?php
// Zamanlanmış görev: herkesin YouTube sayılarını tazeler. Yalnızca komut satırından çalışır.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/inc/cekirdek.php';
require __DIR__ . '/inc/youtube.php';
foreach (array_chunk(sorgu('SELECT * FROM kanallar')->fetchAll(), 50) as $grup) yt_guncelle($grup);
