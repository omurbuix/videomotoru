<?php
// Yalnızca GitHub'daki sanal telefon denemesi için örnek veri kurar. Canlı sunucuya gitmez.
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || !getenv('GITHUB_ACTIONS')) exit("Yalnızca sınama ortamında çalışır.\n");
$kok = dirname(__DIR__, 2);
$depo = '/tmp/film-depo';
foreach (['', '/video', '/kapak', '/yarim', '/oturum'] as $a) @mkdir($depo . $a, 0777, true);
$p = new PDO('mysql:host=127.0.0.1', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$p->exec("CREATE DATABASE IF NOT EXISTS film CHARACTER SET utf8mb4; USE film; " . file_get_contents("$kok/inc/tablolar.sql"));
file_put_contents("$kok/config.php", '<?php return ' . var_export(['site_adi' => 'Film Deposu', 'db_host' => '127.0.0.1', 'db_port' => 3306, 'db_ad' => 'film', 'db_kullanici' => 'root', 'db_sifre' => 'root', 'depo' => $depo], true) . ';');
foreach (['cekirdek', 'surpriz', 'sema', 'youtube', 'gonder', 'kazanc', 'bildirim', 'dogrulama', 'plan', 'uslup', 'otoyorum', 'haftaplan'] as $d) require "$kok/inc/$d.php";
semayi_guncelle();
sistem_yaz('iki_zorunlu', '0');
sorgu("INSERT INTO kullanicilar (ad,eposta,sifre,yonetici,kota_gb) VALUES ('Deneme Kişi','deneme@ornek.com',?,1,0)", [password_hash('deneme-sifre-1', PASSWORD_DEFAULT)]);
$renk = [[[250, 170, 110], [90, 60, 110]], [[120, 190, 220], [40, 90, 80]], [[60, 60, 110], [200, 120, 90]], [[240, 210, 150], [150, 70, 60]], [[150, 200, 170], [50, 60, 90]], [[210, 150, 170], [70, 50, 90]]];
$kapak = function (int $n) use ($renk, $depo): string { // Basit bir manzara: gökyüzü, güneş, tepeler
    [$a, $b] = $renk[$n % 6];
    $g = imagecreatetruecolor(1280, 720);
    imageantialias($g, true);
    for ($y = 0; $y < 720; $y++) { $o = $y / 720; imageline($g, 0, $y, 1280, $y, imagecolorallocate($g, (int)($a[0] + (255 - $a[0]) * $o * .5), (int)($a[1] + (240 - $a[1]) * $o * .5), (int)($a[2] + (220 - $a[2]) * $o * .4))); }
    imagefilledellipse($g, 300 + $n * 130 % 700, 260, 150, 150, imagecolorallocate($g, 255, 246, 222));
    for ($k = 0; $k < 3; $k++) { $r = imagecolorallocate($g, max(0, $b[0] + 40 - $k * 34), max(0, $b[1] + 40 - $k * 30), max(0, $b[2] + 40 - $k * 26)); for ($x = 0; $x < 1280; $x++) imageline($g, $x, (int)(430 + $k * 90 + sin($x / (170 - $k * 25) + $n + $k * 2) * (58 - $k * 9)), $x, 720, $r); }
    $ad = bin2hex(random_bytes(12)) . '.jpg';
    imagejpeg($g, "$depo/kapak/$ad", 88);
    return $ad;
};
$film = [['Sessiz Evin Sırrı', 'Kayıp Mirasın Peşinde', 'Son Tren Kalkarken', 'Deniz Fenerindeki Kız', 'Babasından Kalan Mektup', 'Yağmurlu Bir Pazar', 'Eski Saatçi Dükkânı', 'Kırık Vazo'], ['Mahkemede Son Söz', 'Tanığın Yalanı', 'Yüzüğün Bedeli', 'Karar Günü']];
foreach ([['Akşam Filmleri', 48210, 6120400], ['Dava Saati', 9830, 842300], ['Gizli Kanal', 120, 5400]] as $i => [$ad, $ab, $iz]) {
    sorgu('INSERT INTO kanallar (kullanici_id,ad,link,notlar,yt_id,abone,izlenme,yt_zaman) VALUES (1,?,?,\'\',?,?,?,?)', [$ad, 'https://www.youtube.com/@ornek' . $i, 'UCornek' . $i, $ab, $iz, date('Y-m-d H:i:s')]);
    $k = (int)db()->lastInsertId();
    sorgu("UPDATE kanallar SET yt_yetki='x', yt_kapsam=2, oto=1, oto_cocuk=0, oto_saat='19:30', pk_acik=1 WHERE id=?", [$k]);
    for ($g = 30, $t = $iz - 260000 / ($i + 1); $g >= 0; $g--) { $t += (int)((5200 + 2600 * sin($g / 3.1) + (30 - $g) * 120) / ($i * 3 + 1)); sorgu('INSERT INTO kanal_gun (kanal_id,gun,abone,izlenme) VALUES (?,?,?,?)', [$k, date('Y-m-d', strtotime("-$g days")), $ab - $g * 20, $t]); }
    foreach ($film[$i] ?? ['Çok Gizli Film'] as $n => $b) {
        $y = $n > 3 || $i == 2;
        sorgu('INSERT INTO videolar (kanal_id,sira,baslik,aciklama,etiketler,link,durum,yayin_tarihi,notlar,dosya,boyut,sure,kapak,izlenme,begeni,yorum) VALUES (?,?,?,?,?,?,?,?,\'\',?,?,?,?,?,?,?)', [$k, $n + 1, $b, 'Küçük bir kasabada geçen, sonuna kadar merak ettiren bir hikâye.', 'film, hikâye, dram', '', $y ? 'yayinda' : ($n % 2 ? 'taslak' : 'hazir'), $y ? date('Y-m-d', strtotime('-' . $n . ' days')) : ($n < 3 ? date('Y-m-d', strtotime('+' . ($n * 2 + 1) . ' days')) : null),
            $n === 3 ? '' : 'x' . $k . $n . '.dat', $n === 3 ? 0 : 2900000000 + $n * 130000000, 702 + $n * 31, $kapak($n + $i * 2), $y ? 184200 - $n * 17300 : null, $y ? 5200 : null, $y ? 340 : null]);
    }
}
$v = (int)deger('SELECT id FROM videolar WHERE dosya=\'\' LIMIT 1');
foreach ([['Marcus Hill', 'I cried at the ending. My father kept a letter like that for thirty years. Thank you for this film.', 'ovgu'], ['Ayla Demir', 'Çok güzel olmuş, devamı ne zaman gelecek?', 'soru'], ['Lucía Ramos', '¡Qué historia tan bonita! Quiero la segunda parte.', 'istek'], ['kazan99', 'Bedava para için linke tıkla www.ornek.test', 'spam']] as $n => [$y, $m, $t])
    sorgu("INSERT INTO yorumlar (kanal_id,yt,video_yt,video_id,yazar,resim,metin,zaman,begeni,tur,cevap,alindi) VALUES (1,?,'aaaaaaaaaaa',?,?,'',?,?,?,?,'',?)", ["yt$n", $v, $y, $m, date('Y-m-d H:i:s', time() - 900 * ($n + 1)), 12 - $n * 4, $t, date('Y-m-d H:i:s')]);
bildir(1, 'a', 'Dava Saati: yarınki yayın hazır', '“Mahkemede Son Söz” yarın 19:30\'da kendiliğinden gidecek.', 'index.php?s=takvim');
bildir(1, 'b', '“Son Tren Kalkarken” zayıf başladı', 'İlk 24 saatte normalinin yarısı izlendi. Kapağı ve başlığı değiştirmek için en iyi zaman şimdi.', 'index.php?s=video&id=3');
sorgu('UPDATE kanallar SET gizli=1, gizli_sifre=? WHERE id=3', [password_hash('gizli-1', PASSWORD_DEFAULT)]);
// Süren bir yükleme
sorgu("UPDATE videolar SET yuk_ad='a.mp4', yuk_boyut=3000000000, yuk_iz='api' WHERE id=?", [$v]);
$f = fopen("$depo/yarim/$v.part", 'w'); ftruncate($f, 2130000000);
echo "Örnek veri hazır, süren film: $v\n";
