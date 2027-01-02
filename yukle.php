<?php
// Claude'a verilen süreli yükleme adresi. Yalnızca biletteki filme dosya koyar.
declare(strict_types=1);
foreach (['cekirdek', 'surpriz', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'uslup', 'otoyorum', 'haftaplan', 'ceviri', 'bakim', 'rakip', 'ekip', 'paylas', 'secenek', 'seri', 'gelir', 'yorum', 'analiz', 'veri', 'tahmin', 'lig', 'yaris', 'defter', 'klip', 'klipekran', 'medya', 'islemler', 'api'] as $d) require __DIR__ . "/inc/$d.php";
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
try {
    $b = bilet_ac();
    if (in_array($b[2], ['klip', 'indir'], true)) {
        $k = satir('SELECT * FROM klipler WHERE id=?', [$b[0]]) ?? throw new Hata('Bu klip silinmiş.', 404);
        api_film($k['video_id']);
        if ($b[2] === 'klip') $_SERVER['REQUEST_METHOD'] === 'POST' ? klip_parca($k) : json(['tamam' => true, 'konum' => is_file($f = klip_dosya($k['id'] . '.part')) ? filesize($f) : $k['boyut']]);
        if ($k['durum'] !== 'bitti' || !is_file($f = klip_dosya($k['sonuc']))) throw new Hata('Bu klip artık panelde yok.', 404);
        dosya_yolla($f, 'video/mp4', "klip{$k['no']}.mp4", fn() => sorgu('UPDATE klipler SET indirildi=COALESCE(indirildi,?) WHERE id=?', [date('Y-m-d H:i:s'), $k['id']]));
    }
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
