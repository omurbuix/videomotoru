<?php
// 4K yapan bilgisayardaki programın adresi. Her istek X-Isci başlığındaki bilgisayar anahtarıyla gelir.
declare(strict_types=1);
foreach (['cekirdek', 'surpriz', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'uslup', 'otoyorum', 'haftaplan', 'ceviri', 'bakim', 'rakip', 'ekip', 'paylas', 'secenek', 'seri', 'gelir', 'yorum', 'analiz', 'veri', 'tahmin', 'lig', 'yaris', 'defter', 'klip', 'klipekran', 'medya', 'islemler', 'api'] as $d) require __DIR__ . "/inc/$d.php";
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
$GLOBALS['GIZLI'] = []; // Bilgisayar kanal sahibinindir; kilitli kanalının klipleri de sıradadır, adı gönderilmez.
ob_start();
try {
    semayi_guncelle();
    $i = is_string($_GET['i'] ?? null) ? $_GET['i'] : '';
    if ($i === 'indir' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $k = isci_klip(isci_tani()) ?? throw new Hata('Bu iş artık bu bilgisayarda değil.', 410);
        dosya_yolla(klip_dosya($k['kaynak']), 'application/octet-stream', 'klip');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Hata('Bulunamadı.', 404);
    set_time_limit(300);
    json(['tamam' => true] + match ($i) {
        'esles' => isci_esles(), 'nabiz' => isci_nabiz(isci_tani()), 'al' => isci_al(isci_tani()), 'ilerleme' => isci_ilerleme(isci_tani()),
        'hata' => isci_hata(isci_tani()), 'sonuc' => isci_sonuc(isci_tani()), default => throw new Hata('Bulunamadı.', 404),
    });
} catch (Hata $e) {
    ob_clean();
    json(['tamam' => false, 'hata' => $e->getMessage()], $e->getCode() ?: 422);
} catch (Throwable $e) {
    error_log((string)$e);
    ob_clean();
    json(['tamam' => false, 'hata' => 'Sunucuda bir sorun oluştu.'], 500);
}
