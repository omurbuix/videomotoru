<?php
// Telefon uygulamasının adresi. Oturum çerezi kullanmaz; her istek X-Cihaz başlığındaki cihaz anahtarıyla gelir.
declare(strict_types=1);
foreach (['cekirdek', 'surpriz', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'uslup', 'otoyorum', 'haftaplan', 'ceviri', 'bakim', 'rakip', 'ekip', 'paylas', 'secenek', 'seri', 'gelir', 'yorum', 'analiz', 'veri', 'tahmin', 'lig', 'yaris', 'defter', 'klip', 'klipekran', 'gorsel', 'baslangic', 'uye', 'api', 'merkez', 'islemler', 'medya', 'sayfalar', 'mobil'] as $d) require __DIR__ . "/inc/$d.php";
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
$GLOBALS['MOBIL'] = true;
$_SESSION = ['csrf' => ''];
ob_start();
try {
    semayi_guncelle();
    $i = is_string($_GET['i'] ?? null) ? $_GET['i'] : '';
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $giris = ['giris' => 'mobil_giris', 'kod' => 'mobil_kod', 'kod_yolla' => 'mobil_kod_yolla'];
    if ($post && isset($giris[$i])) { $GLOBALS['GIZLI'] = []; json(['tamam' => true] + $giris[$i]()); }
    if ($i === 'surum') json(['tamam' => true] + mobil_surum());
    $c = mobil_tani();
    $_GET['s'] = $i === 'akis' ? 'akis' : ''; // Kendiliğinden yenilenen istek Sürpriz Kanal'ın süresini uzatmaz
    if ($i === 'bildirimler' && isset($_GET['sonra'])) $_GET['s'] = 'akis';
    surpriz_kur();
    if ($post) {
        if ($i === 'cikis') { sorgu('DELETE FROM cihazlar WHERE id=?', [$c['id']]); json(['tamam' => true]); }
        if (!in_array($i, MOBIL_ISLEM, true)) throw new Hata('Bilinmeyen işlem.');
        ('i_' . $i)();
        json(['tamam' => true]);
    }
    if ($i === 'medya') medya_gonder();
    $o = match ($i) {
        'ozet' => mobil_ozet(), 'akis' => mobil_ortak(), 'filmler' => mobil_filmler(), 'film' => mobil_film_ayrinti(), 'yorumlar' => mobil_yorumlar(),
        'kanallar' => ['kanallar' => mobil_kanallar()], 'kanal' => mobil_kanal_ayrinti(), 'bildirimler' => mobil_bildirimler(), default => throw new Hata('Bulunamadı.', 404),
    };
    json(['tamam' => true] + $o);
} catch (Hata $e) {
    ob_clean();
    json(['tamam' => false, 'hata' => $e->getMessage()], $e->getCode() ?: 422);
} catch (Throwable $e) {
    error_log((string)$e);
    ob_clean();
    json(['tamam' => false, 'hata' => 'Sunucuda bir sorun oluştu.'], 500);
}
