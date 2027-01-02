<?php
// Ortak çekirdek: ayarlar, veritabanı, oturum, güvenlik, yardımcılar.
declare(strict_types=1);

const KOK = __DIR__ . '/..';
const UZANTILAR = [
    'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'mov' => 'video/quicktime',
    'webm' => 'video/webm', 'mkv' => 'video/x-matroska', 'avi' => 'video/x-msvideo',
];
const DURUMLAR = ['taslak' => 'Taslak', 'hazir' => 'Yayına hazır', 'yayinda' => 'Yayında'];
const GB = 1073741824;

if (!is_file(KOK . '/config.php')) {
    if (PHP_SAPI === 'cli') exit("Önce kurulum.php çalıştırılmalı.\n");
    header('Location: kurulum.php');
    exit;
}
$AYAR = require KOK . '/config.php';
date_default_timezone_set('Europe/Istanbul');
ini_set('display_errors', '0');

class Hata extends RuntimeException {}

function ayar(string $k): mixed { global $AYAR; return $AYAR[$k] ?? null; }

function db(): PDO
{
    static $db = null;
    if (!$db) {
        $db = new PDO(
            'mysql:host=' . ayar('db_host') . ';port=' . ayar('db_port') . ';dbname=' . ayar('db_ad') . ';charset=utf8mb4',
            ayar('db_kullanici'), ayar('db_sifre'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
    return $db;
}
function sorgu(string $sql, array $p = []): PDOStatement { if (!empty($GLOBALS['GIZLI'])) $sql = surpriz_sql($sql); $s = db()->prepare($sql); $s->execute($p); return $s; }
function satir(string $sql, array $p = []): ?array { return sorgu($sql, $p)->fetch() ?: null; }
function deger(string $sql, array $p = []): mixed { return sorgu($sql, $p)->fetchColumn(); }

function sistem(string $k, string $v = ''): string { $d = deger('SELECT deger FROM ayarlar WHERE anahtar=?', [$k]); return $d === false ? $v : (string)$d; }
function sistem_yaz(string $k, string $v): void { sorgu('REPLACE INTO ayarlar (anahtar,deger) VALUES (?,?)', [$k, $v]); }

function depo(string $alt = ''): string { return rtrim(ayar('depo'), '/') . ($alt === '' ? '' : '/' . $alt); }

function h(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function harf(string $ad): string { return h(mb_strtoupper(str_replace('i', 'İ', mb_substr($ad, 0, 1)))); }
function sayi(mixed $n): string { return $n === null ? '–' : number_format((float)$n, 0, ',', '.'); }
function boyut(mixed $b): string
{
    $b = (float)$b;
    if ($b >= GB) return number_format($b / GB, 1, ',', '.') . ' GB';
    if ($b >= 1048576) return number_format($b / 1048576, 0, ',', '.') . ' MB';
    return number_format($b / 1024, 0, ',', '.') . ' KB';
}
function sure(int $s): string
{
    return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
}

function git(string $url, string $mesaj = ''): never
{
    if (!empty($GLOBALS['MOBIL'])) json(['tamam' => true, 'mesaj' => $mesaj]);
    if ($mesaj !== '') $_SESSION['mesaj'] = $mesaj;
    header('Location: ' . $url);
    exit;
}
function json(array $v, int $kod = 200): never
{
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($v, JSON_UNESCAPED_UNICODE);
    exit;
}

function oturum_ac(): void
{
    // Uzun yüklemelerde düşmesin diye oturumlar kendi klasöründe 7 gün saklanır.
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_save_path(depo('oturum'));
    ini_set('session.gc_maxlifetime', '604800');
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '200');
    ini_set('session.use_strict_mode', '1');
    session_name('film_oturum');
    session_set_cookie_params(['lifetime' => 604800, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
}
function csrf_kontrol(): void
{
    $g = $_SERVER['HTTP_X_CSRF'] ?? $_POST['csrf'] ?? '';
    if (!is_string($g) || !hash_equals($_SESSION['csrf'], $g)) throw new Hata('Sayfa zaman aşımına uğradı. Sayfayı yenileyip tekrar dene.');
}
function csrf(): string { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }

function sifre_izi(string $hash): string { return hash('sha256', $hash); }

function giris_yap(array $k): void
{
    session_regenerate_id(true);
    $_SESSION['kid'] = (int)$k['id'];
    $_SESSION['iz'] = sifre_izi($k['sifre']);
    $_SESSION['giris_an'] = time();
    sorgu('UPDATE kullanicilar SET son_giris=? WHERE id=?', [date('Y-m-d H:i:s'), $k['id']]);
}
/** Giriş yapan kullanıcı. Kapatılan ya da şifresi değişen hesabın oturumu düşer. */
function ben(): ?array
{
    if (isset($GLOBALS['API_BEN'])) return $GLOBALS['API_BEN']; // Claude bağlantısı: anahtarın sahibi
    if (!isset($_SESSION['kid'])) return null;
    static $k = false;
    if ($k === false) {
        $k = satir('SELECT * FROM kullanicilar WHERE id=? AND aktif=1', [$_SESSION['kid']]);
        if ($k && !hash_equals(sifre_izi($k['sifre']), $_SESSION['iz'] ?? '')) $k = null;
    }
    return $k;
}

// Sahiplik kontrolü yalnızca buradan geçer: başkasının kaydı "yok" sayılır.
function kanalim(int $id): array
{
    return satir('SELECT * FROM kanallar WHERE id=? AND kullanici_id=?', [$id, ben()['id']]) ?? throw new Hata('Kanal bulunamadı.');
}
function videom(int $id): array
{
    return satir('SELECT v.*, k.ad kanal_ad, k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.id=? AND k.kullanici_id=?', [$id, ben()['id']])
        ?? throw new Hata('Video bulunamadı.');
}

// Yönetici başkalarının kanal ve filmlerini görür ama değiştiremez: değişiklikler hep kanalim() ve videom() ister.
function kanal_oku(int $id): array
{
    if (!ben()['yonetici']) return ekip_izler($id) ? satir('SELECT * FROM kanallar WHERE id=?', [$id]) ?? throw new Hata('Kanal bulunamadı.') : kanalim($id);
    return satir('SELECT * FROM kanallar WHERE id=?', [$id]) ?? throw new Hata('Kanal bulunamadı.');
}
function video_oku(int $id): array
{
    if (!ben()['yonetici']) {
        $v = satir('SELECT v.*, k.ad kanal_ad, k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.id=?', [$id]);
        return $v && $v['kullanici_id'] !== ben()['id'] && (ekip_yetkili($v['kanal_id'], 'yukle') || ekip_izler($v['kanal_id'])) ? $v : videom($id);
    }
    return satir('SELECT v.*, k.ad kanal_ad, k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.id=?', [$id]) ?? throw new Hata('Video bulunamadı.');
}

function metin(string $k, int $max, bool $zorunlu = false, string $ad = ''): string
{
    $v = $_POST[$k] ?? '';
    $v = is_string($v) ? trim(str_replace("\r\n", "\n", $v)) : '';
    if ($zorunlu && $v === '') throw new Hata($ad . ' boş bırakılamaz.');
    if (mb_strlen($v) > $max) throw new Hata(($ad ?: 'Alan') . " en fazla $max karakter olabilir.");
    return $v;
}

function kullanim(int $kid): int
{
    // Yarım kalan yüklemeler tam boyutlarıyla sayılır, kota böylece aşılamaz.
    return surpriz_ham(fn() => (int)deger('SELECT COALESCE(SUM(v.boyut + v.yuk_boyut),0) FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=?', [$kid]));
}
function video_dosyalarini_sil(array $v): void
{
    $yollar = ['yarim/' . $v['id'] . '.part'];
    if ($v['dosya']) $yollar[] = 'video/' . $v['dosya'];
    if ($v['kapak']) $yollar[] = 'kapak/' . $v['kapak'];
    foreach ($v['ek_kapak'] ?? [] as $x) $yollar[] = str_contains($x, '/') ? $x : 'kapak/' . $x;
    foreach ($yollar as $y) if (is_file(depo($y))) unlink(depo($y));
}
function ek_kapaklar(int $film): array { return array_filter([...sorgu('SELECT eski FROM kapak_yaris WHERE video_id=?', [$film])->fetchAll(PDO::FETCH_COLUMN), ...sorgu("SELECT deger FROM film_secenek WHERE video_id=? AND tur='kapak'", [$film])->fetchAll(PDO::FETCH_COLUMN), ...array_map(fn($x) => 'klip/' . $x, array_merge(...array_map('klip_dosyalari', sorgu('SELECT * FROM klipler WHERE video_id=?', [$film])->fetchAll()) ?: [[]]))]); }
/** Tek parça boyutu: 8 MB ya da sunucunun izin verdiği daha küçük değer. */
function parca_boyutu(): int
{
    $oku = function (string $k): float {
        $s = trim((string)ini_get($k));
        $n = (float)$s * match (strtolower(substr($s, -1))) { 'g' => GB, 'm' => 1048576, 'k' => 1024, default => 1 };
        return $n > 0 ? $n : INF;
    };
    return (int)min(8388608, $oku('post_max_size') * 0.9, $oku('upload_max_filesize'));
}
