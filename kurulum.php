<?php
// Tek seferlik kurulum. config.php oluştuktan sonra kendini kapatır.
declare(strict_types=1);
if (is_file(__DIR__ . '/config.php')) { header('Location: index.php'); exit; }

// kurulum-kodu.php varsa sayfa yalnızca adresinde o kodla açılır.
if (is_file(__DIR__ . '/kurulum-kodu.php') && !(is_string($_GET['kod'] ?? null) && hash_equals((string)require __DIR__ . '/kurulum-kodu.php', $_GET['kod']))) { http_response_code(404); exit; }
header('Referrer-Policy: no-referrer');

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$p = fn(string $k, string $v = '') => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : $v;

// Videolar webden erişilemesin diye depo, public_html ya da site klasörünün dışına önerilir.
$ust = str_contains(__DIR__, '/public_html') ? strstr(__DIR__, '/public_html', true) : dirname(__DIR__);
$onerilen = is_writable($ust) ? $ust . '/film-depo' : __DIR__ . '/depo';

$sartlar = [
    'PHP 8.1 veya üstü (şu an ' . PHP_VERSION . ')' => PHP_VERSION_ID >= 80100 && PHP_INT_SIZE === 8,
    'pdo_mysql eklentisi' => extension_loaded('pdo_mysql'),
    'mbstring eklentisi' => extension_loaded('mbstring'),
    'curl eklentisi (YouTube sayıları için)' => extension_loaded('curl'),
    'Site klasörüne yazma izni' => is_writable(__DIR__),
];
$hata = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array(false, $sartlar, true)) {
    try {
        $sifre = is_string($_POST['sifre'] ?? null) ? $_POST['sifre'] : '';
        if ($p('ad') === '' || !filter_var($p('eposta'), FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Adını ve geçerli bir e-posta gir.');
        if (strlen($sifre) < 8 || strlen($sifre) > 72) throw new RuntimeException('Yönetici şifresi 8 ile 72 karakter arasında olmalı.');
        try {
            $db = new PDO("mysql:host={$p('db_host')};port=" . (int)$p('db_port') . ";dbname={$p('db_ad')};charset=utf8mb4", $p('db_kullanici'), (string)($_POST['db_sifre'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException) {
            throw new RuntimeException('Veritabanına bağlanılamadı. Veritabanı adını, kullanıcısını ve şifresini kontrol et.');
        }
        $depo = rtrim($p('depo'), '/');
        if ($depo === '' || $depo[0] !== '/') throw new RuntimeException('Depo klasörü / ile başlayan tam yol olmalı.');
        foreach (['video', 'kapak', 'yarim', 'oturum'] as $k) {
            if (!is_dir("$depo/$k") && !@mkdir("$depo/$k", 0750, true)) throw new RuntimeException("Depo klasörü oluşturulamadı: $depo");
        }
        file_put_contents("$depo/.htaccess", "Require all denied\n");
        foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/inc/tablolar.sql')))) as $sql) $db->exec($sql);
        $db->exec("INSERT IGNORE INTO ayarlar (anahtar,deger) VALUES ('kayit_acik','0'),('varsayilan_kota','30')");
        $db->prepare('INSERT INTO kullanicilar (ad,eposta,sifre,yonetici,kota_gb) VALUES (?,?,?,1,0) ON DUPLICATE KEY UPDATE sifre=VALUES(sifre), yonetici=1, aktif=1')
            ->execute([mb_substr($p('ad'), 0, 80), mb_strtolower($p('eposta')), password_hash($sifre, PASSWORD_BCRYPT, ['cost' => 10])]);
        $c = ['site_adi' => $p('site_adi') ?: 'Film Deposu', 'db_host' => $p('db_host'), 'db_port' => (int)$p('db_port'), 'db_ad' => $p('db_ad'),
            'db_kullanici' => $p('db_kullanici'), 'db_sifre' => (string)($_POST['db_sifre'] ?? ''), 'depo' => $depo];
        if (!file_put_contents(__DIR__ . '/config.php', "<?php\nreturn " . var_export($c, true) . ";\n")) throw new RuntimeException('config.php yazılamadı.');
        @chmod(__DIR__ . '/config.php', 0640);
        @unlink(__DIR__ . '/kurulum-kodu.php');
        if (function_exists('opcache_reset')) @opcache_reset();
        header('Location: index.php');
        exit;
    } catch (RuntimeException $e) {
        $hata = $e instanceof PDOException ? 'Tablolar oluşturulamadı: ' . $e->getMessage() : $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Kurulum</title><link rel="icon" href="assets/ikon.svg"><link rel="stylesheet" href="assets/stil.css"></head>
<body class="disarda"><main><div class="panel kapi">
<h1>Kurulum</h1>
<?php if ($hata): ?><p class="bildirim b-hata" role="alert"><?= $h($hata) ?></p><?php endif ?>
<?php if (in_array(false, $sartlar, true)): ?>
<p>Şunlar eksik. Hosting panelinden düzeltip sayfayı yenile:</p>
<ul><?php foreach ($sartlar as $a => $t) if (!$t) echo '<li>' . $h($a) . '</li>' ?></ul>
<?php else: ?>
<form method="post" class="form">
  <label>Panelin adı<input name="site_adi" value="<?= $h($p('site_adi', 'Film Deposu')) ?>" maxlength="40" required></label>
  <h2>Veritabanı</h2>
  <div class="ikili"><label>Sunucu<input name="db_host" value="<?= $h($p('db_host', 'localhost')) ?>" required></label><label>Port<input type="number" name="db_port" value="<?= $h($p('db_port', '3306')) ?>" required></label></div>
  <label>Veritabanı adı<input name="db_ad" value="<?= $h($p('db_ad')) ?>" required></label>
  <label>Veritabanı kullanıcısı<input name="db_kullanici" value="<?= $h($p('db_kullanici')) ?>" required></label>
  <label>Veritabanı şifresi<input type="password" name="db_sifre" autocomplete="off"></label>
  <h2>Videoların duracağı klasör</h2>
  <label>Klasör yolu<input name="depo" value="<?= $h($p('depo', $onerilen)) ?>" required><small>Site klasörünün dışında olması daha güvenli</small></label>
  <h2>Yönetici hesabın</h2>
  <label>Ad<input name="ad" value="<?= $h($p('ad')) ?>" maxlength="80" required></label>
  <label>E-posta<input type="email" name="eposta" value="<?= $h($p('eposta')) ?>" required></label>
  <label>Şifre<input type="password" name="sifre" minlength="8" autocomplete="new-password" required><small>En az 8 karakter</small></label>
  <button class="ana">Kurulumu tamamla</button>
</form>
<?php endif ?>
</div></main></body></html>
