<?php
// Zamanlanmış görev: YouTube sayılarını, yeni videoları ve kapakları tazeler. Yalnızca komut satırından çalışır.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
foreach (['cekirdek', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'seri', 'gelir', 'yorum', 'analiz', 'islemler', 'api'] as $d) require __DIR__ . "/inc/$d.php";
semayi_guncelle();
$l = sorgu('SELECT * FROM kanallar WHERE yt_zaman IS NULL OR yt_zaman < NOW() - INTERVAL ' . YT_BAYAT . ' SECOND')->fetchAll();
foreach (array_chunk($l, 50) as $grup) yt_guncelle($grup);
$idler = array_map('intval', sorgu('SELECT id FROM kanallar')->fetchAll(PDO::FETCH_COLUMN));
for ($i = 0; $i < 25 && yt_kapak_al($idler) > 0; $i++);
haftalik_ozet();
$yolla = function () { for ($i = 0; $i < 20 && deger('SELECT COUNT(*) FROM bildirimler WHERE deneme<4 AND (posta=0 OR tg=0) AND zaman > ?', [date('Y-m-d H:i:s', time() - 172800)]); $i++) bildirim_yolla(50); };
$yolla();
yorum_temizle();
serileri_esitle();
uzak_topla(900);
oto_gonder(2000);
$yolla();
sorgu('DELETE FROM bildirimler WHERE zaman < ? AND anahtar LIKE \'hafta-%\'', [date('Y-m-d H:i:s', time() - 86400 * 180)]);
