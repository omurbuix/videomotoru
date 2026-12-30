<?php
// Claude'a verilen süreli yükleme adresi. Yalnızca biletteki filme dosya koyar.
declare(strict_types=1);
foreach (['cekirdek', 'surpriz', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'uslup', 'otoyorum', 'haftaplan', 'ceviri', 'bakim', 'rakip', 'ekip', 'paylas', 'secenek', 'seri', 'gelir', 'yorum', 'analiz', 'veri', 'tahmin', 'lig', 'yaris', 'defter', 'islemler', 'api'] as $d) require __DIR__ . "/inc/$d.php";
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
try {
    $b = is_string($_GET['b'] ?? null) ? $_GET['b'] : '';
    $b = json_decode(sir_ac(str_pad(strtr($b, '-_', '+/'), (int)ceil(strlen($b) / 4) * 4, '=')), true);
    if (!is_array($b) || count($b) !== 4 || $b[3] < time()) throw new Hata('Yükleme adresinin süresi dolmuş. Yenisini iste.', 403);
    if (!api_tani('a.id=?', [$b[1]])) throw new Hata('Bu anahtar silinmiş.', 403);
    $v = api_film($b[0]);
    if ($b[2] !== 'video') {
        $b[2] === 'kapak' ? kapak_isle($v, gelen_dosya()) : secenek_kapak($v, gelen_dosya());
        api_yaz('kapak', $v['id']);
        json(['tamam' => true]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $f = depo('yarim/' . $v['id'] . '.part');
        json(['tamam' => true, 'konum' => is_file($f) ? filesize($f) : ($v['yuk_boyut'] ? 0 : $v['boyut'])]);
    }
    $_GET['id'] = $v['id'];
    i_yukle_parca();
} catch (Hata $e) {
    json(['tamam' => false, 'hata' => $e->getMessage()], $e->getCode() ?: 422);
} catch (Throwable $e) {
    error_log((string)$e);
    json(['tamam' => false, 'hata' => 'Sunucuda beklenmeyen bir hata oldu.'], 500);
}
