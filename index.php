<?php
declare(strict_types=1);
foreach (['cekirdek', 'surpriz', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'uslup', 'otoyorum', 'haftaplan', 'ceviri', 'bakim', 'rakip', 'ekip', 'paylas', 'secenek', 'seri', 'gelir', 'yorum', 'analiz', 'veri', 'tahmin', 'lig', 'yaris', 'defter', 'klip', 'klipekran', 'gorsel', 'gizlilik', 'baslangic', 'kur', 'uye', 'api', 'claude', 'merkez', 'islemler', 'medya', 'sayfalar', 'mobil'] as $d) require __DIR__ . "/inc/$d.php";

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https://*.ggpht.com https://*.googleusercontent.com https://i.ytimg.com; media-src 'self' blob:; style-src 'self' 'unsafe-inline'; frame-src https://www.youtube-nocookie.com; frame-ancestors 'none'; form-action 'self' https://accounts.google.com; base-uri 'none'");

$json = isset($_SERVER['HTTP_X_CSRF']);
if (($_GET['s'] ?? '') !== 'medya') ob_start(); // Yarıda kalan sayfa yerine düzgün hata ekranı çıksın
try {
    semayi_guncelle();
    oturum_ac();
    surpriz_kur();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $ad = $_GET['islem'] ?? $_POST['islem'] ?? '';
        islem_calistir(is_string($ad) ? $ad : '');
    }
    header('Cache-Control: no-store');
    $s = is_string($_GET['s'] ?? null) ? $_GET['s'] : '';
    if ($s === 'gizlilik') { s_gizlilik(); exit; }
    if (!ben()) {
        if (in_array($s, ['medya', 'akis'], true)) { http_response_code(403); exit; }
        if ($b = iki_bekleyen()) { s_iki_giris($b); exit; }
        $s === 'kayit' && sistem('kayit_acik') === '1' ? s_kayit() : s_giris();
        exit;
    }
    if (iki_eksik()) {
        // Doğrulama kurulmadan hiçbir sayfa ve dosya açılmaz.
        if (in_array($s, ['medya', 'ara', 'akis'], true)) { http_response_code(403); exit; }
        match ($s) { 'dogrulama' => s_dogrulama(), 'telegram' => s_telegram(), default => s_iki_sec() };
        exit;
    }
    if (iki_var(ben()) && ben()['iki_yedek'] === null && !in_array($s, ['medya', 'ara', 'akis'], true)) { s_yedek(); exit; }
    if (paylasim_bekler() && !in_array($s, ['medya', 'ara', 'akis', 'secenek', 'klip-liste', 'yt-donus'], true)) { s_paylas_ilk(); exit; }
    if (PHP_SAPI !== 'cli' && sistem('site_adresi') !== site_adresi() && ben()['yonetici']) sistem_yaz('site_adresi', site_adresi());
    if ($s === '' && ben()['kur']) { s_kur(); exit; }
    match ($s) {
        'kur' => s_kur(),
        'kanal-ekle' => s_kanal_ekle(),
        'claude' => s_claude(),
        'pano' => s_pano(),
        'canli' => s_canli(),
        'akis' => s_akis(),
        'surpriz' => s_surpriz(),
        'rakipler' => s_rakipler(),
        'ekip' => s_ekip(),
        'klipler' => s_klipler(),
        'klip-liste' => s_klip_liste(),
        'klip-karsi' => s_klip_karsi(),
        'lig' => s_lig(),
        'karne' => s_karne(),
        'secenek' => s_secenek(),
        'paket' => s_paket(),
        'paylasim' => s_paylasim(),
        'uye' => ben()['yonetici'] ? s_uye() : s_kanallar(),
        'dogrulama' => s_dogrulama(),
        'telegram' => s_telegram(),
        'yedek' => s_yedek(),
        'bildirimler' => s_bildirimler(),
        'takvim' => s_takvim(),
        'toplu' => s_toplu(),
        'seriler' => s_seriler(),
        'seri' => s_seri(),
        'kazanc' => s_kazanc(),
        'yorumlar' => s_yorumlar(),
        'analiz' => s_analiz(),
        'kapaklar' => s_kapaklar(),
        'kanal' => s_kanal(kanal_oku((int)($_GET['id'] ?? 0))),
        'kanallar' => ben()['yonetici'] ? s_tum_kanallar() : s_kanallar(),
        'video' => s_video(),
        'medya' => medya_gonder(),
        'ara' => s_ara(),
        'hesap' => s_hesap(),
        'yt-donus' => s_yt_donus(),
        'yardim-gonder' => ben()['yonetici'] ? s_yardim_gonder() : s_kanallar(),
        'yardim' => ben()['yonetici'] ? s_yardim() : s_kanallar(),
        'kullanicilar' => ben()['yonetici'] ? s_kullanicilar() : s_kanallar(),
        default => s_kanallar(),
    };
} catch (Hata $e) {
    if ($json) json(['tamam' => false, 'hata' => $e->getMessage()], $e->getCode() ?: 422);
    if (($_GET['s'] ?? '') === 'medya') { http_response_code(404); exit; }
    $_SESSION['hata'] = $e->getMessage();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $_SESSION['eski'] = array_intersect_key($_POST, ['ad' => 1, 'eposta' => 1, 'link' => 1, 'notlar' => 1]) + ['islem' => $_POST['islem'] ?? ''];
        $q = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY);
        git('index.php' . ($q ? '?' . $q : ''));
    }
    git('index.php');
} catch (Throwable $e) {
    error_log((string)$e);
    if ($json) json(['tamam' => false, 'hata' => 'Sunucuda bir sorun oluştu.'], 500);
    http_response_code(500);
    while (ob_get_level() > 0) ob_end_clean();
    echo '<!doctype html><html lang="tr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bir sorun oluştu</title><link rel="stylesheet" href="assets/stil.css"><body class="disarda"><main><div class="panel kapi"><h1>Bir sorun oluştu</h1><p class="soluk">Bu sayfa şu an açılamadı. Biraz sonra tekrar dene.</p><div class="form"><a class="dugme ana" href="index.php">Ana sayfaya dön</a></div></div></main></body></html>';
}
