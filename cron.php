<?php
// Zamanlanmış görev: YouTube sayılarını, yeni videoları ve kapakları tazeler. Yalnızca komut satırından çalışır.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
foreach (['cekirdek', 'surpriz', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'uslup', 'otoyorum', 'haftaplan', 'ceviri', 'bakim', 'haber', 'rakip', 'ekip', 'paylas', 'secenek', 'seri', 'gelir', 'yorum', 'analiz', 'veri', 'tahmin', 'lig', 'yaris', 'defter', 'klip', 'klipekran', 'islemler', 'api'] as $d) require __DIR__ . "/inc/$d.php";
semayi_guncelle();
// "cron.php hizli": birkaç dakikada bir çalışır, yalnızca yeni yorumlara ve otomatik cevaplara bakar.
if (($argv[1] ?? '') === 'hizli') {
    if (!deger("SELECT GET_LOCK('film_hizli', 0)")) exit;
    sistem_yaz('hizli_an', date('Y-m-d H:i:s'));
    yorum_hizli();
    otoyorum();
    fikir_topla();
    haber_yayin();
    haber_bugun();
    bildirim_yolla(20);
    exit;
}
$l = sorgu('SELECT * FROM kanallar WHERE yt_zaman IS NULL OR yt_zaman < NOW() - INTERVAL ' . YT_BAYAT . ' SECOND')->fetchAll();
foreach (array_chunk($l, 50) as $grup) yt_guncelle($grup);
$idler = array_map('intval', sorgu('SELECT id FROM kanallar')->fetchAll(PDO::FETCH_COLUMN));
for ($i = 0; $i < 25 && yt_kapak_al($idler) > 0; $i++);
foreach (sorgu("SELECT * FROM kanallar WHERE yt_yetki<>''")->fetchAll() as $k) kapak_rapor($k);
sorgu('DELETE FROM video_saat WHERE an < ?', [date('Y-m-d H:i:s', time() - 86400 * 4)]);
haftalik_ozet();
alarm24();
haber_tuttu();
yaris_ilerle();
hedef_bak();
karne_haber();
plan_uyar();
fikir_topla();
$yolla = function () { for ($i = 0; $i < 20 && deger('SELECT COUNT(*) FROM bildirimler WHERE deneme<4 AND (posta=0 OR tg=0) AND zaman > ?', [date('Y-m-d H:i:s', time() - 172800)]); $i++) bildirim_yolla(50); };
$yolla();
yorum_temizle();
serileri_esitle();
uzak_topla(900);
oto_gonder(2000);
ceviri_oto();
depo_temizle();
klip_temizle();
rakip_gunluk();
plan_uyar();
$yolla();
sorgu('DELETE FROM bildirimler WHERE zaman < ? AND anahtar LIKE \'hafta-%\'', [date('Y-m-d H:i:s', time() - 86400 * 180)]);
