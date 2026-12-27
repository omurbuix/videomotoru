<?php
// Android uygulamasının kısa indirme adresi.
header('Cache-Control: no-store');
$f = __DIR__ . '/indir/FilmDeposu.apk';
if (!is_file($f)) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('Uygulama birazdan burada olacak.'); }
while (ob_get_level()) ob_end_clean();
header('Content-Type: application/vnd.android.package-archive');
header('Content-Disposition: attachment; filename="FilmDeposu.apk"');
header('Content-Length: ' . filesize($f));
readfile($f);
