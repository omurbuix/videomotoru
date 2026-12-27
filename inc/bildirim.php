<?php
// Bildirimler: panelde görünür, kullanıcının seçimine göre e-posta ve Telegram ile gider.
declare(strict_types=1);

/* ---------- E-posta (SMTP) ---------- */

function posta_acik(): bool { return sistem('smtp_sunucu') !== ''; }
function posta_gonder(string $kime, string $konu, string $metin, string $link = ''): void
{
    $sunucu = sistem('smtp_sunucu');
    $port = (int)sistem('smtp_port', '465');
    $kimden = sistem('smtp_kullanici');
    $s = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . "$sunucu:$port", $no, $h, 12, STREAM_CLIENT_CONNECT, stream_context_create(['ssl' => ['peer_name' => $sunucu]]));
    if (!$s) throw new Hata('E-posta sunucusuna bağlanılamadı. Sunucu adını ve kapıyı kontrol et.');
    stream_set_timeout($s, 15);
    $oku = function (array $bekle) use ($s): string {
        $y = '';
        while (($l = fgets($s, 2048)) !== false) { $y .= $l; if (($l[3] ?? ' ') !== '-') break; }
        $kod = (int)substr($y, 0, 3);
        if (!in_array($kod, $bekle, true)) throw new Hata($kod === 535 || $kod === 534 ? 'E-posta kullanıcı adı ya da şifresi yanlış.' : "E-posta sunucusu kabul etmedi ($kod).");
        return $y;
    };
    $yaz = function (string $k, array $bekle) use ($s, $oku): string { fwrite($s, $k . "\r\n"); return $oku($bekle); };
    try {
        $oku([220]);
        $ben = preg_replace('/[^\w.\-]/', '', $_SERVER['HTTP_HOST'] ?? '') ?: 'localhost';
        $ozellik = $yaz("EHLO $ben", [250]);
        if ($port !== 465) {
            // Şifre hiçbir zaman şifresiz bağlantıdan gönderilmez.
            if (!stripos($ozellik, 'STARTTLS')) throw new Hata('E-posta sunucusu güvenli bağlantı sunmuyor. Kapıyı 465 yapıp dene.');
            $yaz('STARTTLS', [220]);
            if (!@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new Hata('E-posta sunucusunun güvenlik sertifikası sunucu adıyla uyuşmuyor.');
            $yaz("EHLO $ben", [250]);
        }
        $yaz('AUTH LOGIN', [334]);
        $yaz(base64_encode($kimden), [334]);
        $yaz(base64_encode(sir_ac(sistem('smtp_sifre'))), [235]);
        $yaz("MAIL FROM:<$kimden>", [250]);
        $yaz("RCPT TO:<$kime>", [250, 251]);
        $yaz('DATA', [354]);
        $kod = fn(string $v) => '=?UTF-8?B?' . base64_encode(str_replace(["\r", "\n"], ' ', $v)) . '?=';
        $sinir = bin2hex(random_bytes(12));
        $site = h(ayar('site_adi'));
        $html = '<div style="font:16px/1.55 Arial,sans-serif;color:#17171b;max-width:520px;margin:auto;padding:24px"><p style="font-weight:bold;color:#d9343c;margin:0 0 18px">' . $site . '</p><h1 style="font-size:22px;line-height:1.3;margin:0 0 12px">' . h($konu) . '</h1><p style="margin:0 0 22px">' . nl2br(h($metin)) . '</p>'
            . ($link ? '<p><a href="' . h($link) . '" style="background:#17171b;color:#fff;text-decoration:none;padding:12px 20px;border-radius:10px;display:inline-block">Panelde aç</a></p>' : '') . '<p style="color:#6b6b75;font-size:13px;margin-top:28px">Bu e-postaları panelde Hesabım sayfasından kapatabilirsin.</p></div>';
        $bolum = fn(string $tur, string $g) => "--$sinir\r\nContent-Type: text/$tur; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($g)) . "\r\n";
        $yaz('Date: ' . date(DATE_RFC2822) . "\r\nFrom: " . $kod(ayar('site_adi')) . " <$kimden>\r\nTo: <$kime>\r\nSubject: " . $kod($konu) . "\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . '@' . substr(strrchr($kimden, '@'), 1) . ">\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$sinir\"\r\n\r\n"
            . $bolum('plain', $metin . ($link ? "\n\n$link" : '')) . $bolum('html', $html) . "--$sinir--\r\n.", [250]);
        @fwrite($s, "QUIT\r\n");
    } finally {
        fclose($s);
    }
}
function i_posta_ayar(): never
{
    $sunucu = metin('smtp_sunucu', 190, true, 'Sunucu');
    if (!preg_match('/^[a-z0-9.\-]+$/i', $sunucu)) throw new Hata('Sunucu adı geçerli değil. Örnek: mail.ticaretmotoru.com');
    $port = (int)($_POST['smtp_port'] ?? 465);
    if (!in_array($port, [465, 587], true)) throw new Hata('Kapı 465 ya da 587 olmalı.');
    $k = metin('smtp_kullanici', 190, true, 'E-posta adresi');
    if (!filter_var($k, FILTER_VALIDATE_EMAIL)) throw new Hata('E-posta adresi geçerli değil.');
    $sifre = is_string($_POST['smtp_sifre'] ?? null) ? $_POST['smtp_sifre'] : '';
    // Sunucu ya da hesap değişince eski şifre yeni adrese gönderilmesin.
    if ($sifre === '' && ($sunucu !== sistem('smtp_sunucu') || $k !== sistem('smtp_kullanici') || sistem('smtp_sifre') === '')) throw new Hata('E-posta şifresini de gir.');
    foreach (['smtp_sunucu' => $sunucu, 'smtp_port' => (string)$port, 'smtp_kullanici' => $k] as $a => $b) sistem_yaz($a, $b);
    if ($sifre !== '') sistem_yaz('smtp_sifre', sir_kapat($sifre));
    try { posta_gonder(ben()['eposta'], 'E-posta ayarı çalışıyor', 'Panelin bildirimleri artık e-postayla da gelecek.', site_adresi() . 'index.php?s=hesap'); }
    catch (Hata $e) { throw new Hata('Kaydedildi ama deneme e-postası gitmedi: ' . $e->getMessage()); }
    git('index.php?s=kullanicilar#eposta', 'Kaydedildi. ' . ben()['eposta'] . ' adresine deneme e-postası gönderildi.');
}

/* ---------- Telegram ---------- */

function tg_acik(): bool { return sistem('tg_token') !== '' && sistem('tg_ad') !== ''; }
function tg_istek(string $yontem, array $p = [], string $token = ''): array
{
    [$d, $j] = google('POST', (ayar('tg_api') ?: 'https://api.telegram.org') . '/bot' . ($token ?: sir_ac(sistem('tg_token'))) . "/$yontem", ['Content-Type: application/json'], json_encode((object)$p, JSON_UNESCAPED_UNICODE), [CURLOPT_TIMEOUT => 12]);
    if ($d === 200 && !empty($j['ok'])) return (array)$j['result'];
    throw new Hata($d === 401 || $d === 404 ? 'Telegram bu anahtarı tanımadı.' : ($d === 0 ? 'Telegram\'a bağlanılamadı.' : 'Telegram kabul etmedi: ' . mb_substr((string)($j['description'] ?? $d), 0, 150)), $d === 403 ? 403 : 0);
}
function tg_yaz(string $kime, string $metin): void { tg_istek('sendMessage', ['chat_id' => $kime, 'text' => $metin]); }
function i_telegram(): never
{
    $t = metin('tg_token', 120, true, 'Bot anahtarı');
    if (!preg_match('/^\d{5,}:[\w\-]{30,}$/', $t)) throw new Hata('Bu bir bot anahtarına benzemiyor. BotFather\'ın verdiği yazının tamamını yapıştır.');
    $ben = tg_istek('getMe', [], $t);
    $gizli = bin2hex(random_bytes(32));
    tg_istek('setWebhook', ['url' => site_adresi() . 'telegram.php', 'secret_token' => $gizli, 'allowed_updates' => ['message'], 'drop_pending_updates' => true], $t);
    if (sistem('tg_ad') !== '' && sistem('tg_ad') !== $ben['username']) sorgu("UPDATE kullanicilar SET tg_id=''"); // Başka bot eski sohbetlere yazamaz.
    sistem_yaz('tg_token', sir_kapat($t));
    sistem_yaz('tg_gizli', $gizli);
    sistem_yaz('tg_ad', $ben['username']);
    git('index.php?s=kullanicilar#telegram', '@' . $ben['username'] . ' bağlandı. Herkes Hesabım sayfasından kendi Telegram\'ını bağlayabilir.');
}
/** Bota gelen mesaj: anahtar bağlar, /durum özet verir. */
function tg_mesaj(string $sohbet, string $m): void
{
    $iz = 't' . $sohbet;
    if (deger("SELECT COUNT(*) FROM denemeler WHERE ip=? AND tur='tg' AND zaman > NOW() - INTERVAL 15 MINUTE", [$iz]) >= 20) return;
    sorgu("INSERT INTO denemeler (ip,tur) VALUES (?,'tg')", [$iz]);
    $a = strtoupper(preg_replace('/^\/start\s*/', '', $m));
    if (preg_match('/^[A-Z2-9]{10}$/', $x = str_replace([' ', '-'], '', $a))) {
        $k = satir('SELECT k.* FROM tg_anahtar t JOIN kullanicilar k ON k.id=t.kullanici_id WHERE t.anahtar=? AND t.son>? AND k.aktif=1', [hash('sha256', $x), date('Y-m-d H:i:s')]);
        // Anahtar tek kullanımlıktır; aynı anda iki kişi kullanamaz.
        if ($k && sorgu('DELETE FROM tg_anahtar WHERE anahtar=?', [hash('sha256', $x)])->rowCount()) {
            sorgu('UPDATE kullanicilar SET tg_id=? WHERE id=?', [$sohbet, $k['id']]);
            tg_yaz($sohbet, "Merhaba {$k['ad']}, bağlandın.\n\nBildirimlerin ve giriş kodların buraya gelecek. /durum yazarsan kanallarının son halini gösteririm.");
        } else tg_yaz($sohbet, 'Bu anahtar geçersiz ya da süresi dolmuş. Panelde Hesabım sayfasından yeni anahtar al.');
        return;
    }
    $k = satir('SELECT * FROM kullanicilar WHERE tg_id=? AND aktif=1 LIMIT 1', [$sohbet]);
    if (!$k) { tg_yaz($sohbet, 'Bağlanmak için panelde Hesabım sayfasındaki anahtarı buraya yaz.'); return; }
    if (preg_match('/^\/?durum\b/iu', $m)) {
        $l = sorgu('SELECT * FROM kanallar WHERE kullanici_id=? AND gizli=0 ORDER BY izlenme DESC LIMIT 20', [$k['id']])->fetchAll();
        tg_yaz($sohbet, $l ? implode("\n\n", array_map(fn($c) => "{$c['ad']}\n" . sayi($c['izlenme']) . ' izlenme, ' . sayi($c['abone']) . ' abone' . ($c['pk_acik'] || $c['abone'] === null ? '' : "\n" . kazanc($c)['yazi']), $l)) : 'Henüz kanalın yok.');
        return;
    }
    tg_yaz($sohbet, "/durum yaz, kanallarının izlenmesini, abonesini ve para kazanmaya ne kaldığını göstereyim.\n\nBildirimleri panelde Hesabım sayfasından açıp kapatabilirsin.");
}

/* ---------- Bildirimler ---------- */

function site_adresi(): string
{
    if (PHP_SAPI === 'cli') return sistem('site_adresi');
    return preg_replace('~yt-donus\.php$~', '', yt_donus_adresi());
}
/** Aynı anahtarla ikinci kez bildirim oluşmaz. */
function bildir(int $kid, string $anahtar, string $baslik, string $metin, string $url): void
{
    sorgu('INSERT IGNORE INTO bildirimler (kullanici_id,anahtar,baslik,metin,url,zaman) VALUES (?,?,?,?,?,?)', [$kid, $anahtar, $baslik, $metin, $url, date('Y-m-d H:i:s')]);
}
/** Bekleyen bildirimleri e-posta ve Telegram ile yollar. */
function bildirim_yolla(int $adet = 10): void
{
    if (!deger("SELECT GET_LOCK('film_bildirim', 0)")) return;
    $l = sorgu("SELECT b.*, k.eposta, k.tg_id, k.bildirim_posta, k.bildirim_tg FROM bildirimler b JOIN kullanicilar k ON k.id=b.kullanici_id
        WHERE k.aktif=1 AND b.deneme<4 AND (b.posta=0 OR b.tg=0) AND b.zaman > ? ORDER BY b.id LIMIT " . $adet, [date('Y-m-d H:i:s', time() - 172800)])->fetchAll();
    foreach ($l as $b) {
        $b = surpriz_ort($b, (int)$b['kullanici_id'], true);
        $link = site_adresi() !== '' ? site_adresi() . $b['url'] : '';
        $hata = false;
        // Kapalı ya da kurulmamış yollar "gitti" sayılır, sonradan açılınca eski bildirimler yağmaz.
        $yol = function (string $sutun, bool $acik, callable $gonder) use ($b, &$hata) {
            if ($b[$sutun]) return;
            try { if ($acik) $gonder(); sorgu("UPDATE bildirimler SET $sutun=1 WHERE id=?", [$b['id']]); } catch (Hata $e) { $hata = true; error_log("Bildirim {$b['id']} $sutun: " . $e->getMessage()); }
        };
        $yol('tg', $b['tg_id'] !== '' && $b['bildirim_tg'] && tg_acik(), fn() => tg_yaz($b['tg_id'], "{$b['baslik']}\n\n{$b['metin']}" . ($link ? "\n\n$link" : '')));
        $yol('posta', $b['bildirim_posta'] && posta_acik(), fn() => posta_gonder($b['eposta'], $b['baslik'], $b['metin'], $link));
        if ($hata) sorgu('UPDATE bildirimler SET deneme=deneme+1 WHERE id=?', [$b['id']]);
    }
    deger("SELECT RELEASE_LOCK('film_bildirim')");
}
/** Kanalın son sayılarına bakıp para kazanma adımlarını bildirir. */
function bildirim_tara(array $k): void
{
    $u = 'index.php?s=kanal&id=' . $k['id'];
    if ($k['pk_acik'] || $k['abone'] === null) return;
    $z = kazanc($k);
    if ($z['tamam']) {
        bildir($k['kullanici_id'], "tamam-{$k['id']}-{$z['hedef']}", "{$k['ad']}: para kazanmaya başvurabilirsin! 💰", sayi(PK_ABONE) . ' abone ve ' . sayi($z['hedef']) . ' saat şartı tamamlanmış görünüyor. YouTube Studio\'da Kazanç sayfasından başvur.', $u);
        return;
    }
    $esik = fn(int $kalan, array $e) => ($g = array_filter($e, fn($x) => $kalan <= $x)) ? min($g) : null;
    $not = $z['yazi'] . '.' . ($z['tahmin'] !== '' ? ' ' . $z['tahmin'] : '');
    $h = $z['hedef'];
    // Eşikler "kalan" olarak tutulur: abonede 100, 250, 500, 750, 900, 950, 975, 990; saatte yolun %10, %25, %50 ve %75'i, sonra son saatler.
    if ($z['ka'] && ($e = $esik($z['ka'], [10, 25, 50, 100, 250, 500, 750, 900])) !== null) bildir($k['kullanici_id'], "abone-{$k['id']}-$e", "{$k['ad']}: para kazanmaya " . sayi($z['ka']) . ' abone kaldı', sayi((int)$k['abone']) . ' aboneye ulaştın, abone yolunda %' . intdiv((int)$k['abone'] * 100, PK_ABONE) . ' tamam. ' . $not, $u);
    if (!$z['ka']) bildir($k['kullanici_id'], "abone-{$k['id']}-0", "{$k['ad']} 1.000 aboneyi geçti! 🎉", 'Para kazanmanın abone şartı tamam. ' . $not, $u);
    if ($z['ks'] && ($e = $esik($z['ks'], [50, 100, 250, 500, 1000, (int)($h * .25), (int)($h * .5), (int)($h * .75), (int)($h * .9)])) !== null) bildir($k['kullanici_id'], "saat-{$k['id']}-$h-$e", "{$k['ad']}: para kazanmaya " . sayi($z['ks']) . ' saat izlenme kaldı', sayi($z['saat']) . ' saate ulaştın, izlenme yolunda %' . intdiv($z['saat'] * 100, $h) . ' tamam. ' . $not, $u);
    if ($z['ks'] === 0) bildir($k['kullanici_id'], "saat-{$k['id']}-$h-0", "{$k['ad']} " . sayi($h) . ' saat izlenmeyi geçti! 🎉', 'Para kazanmanın izlenme şartı tamam. ' . $not, $u);
    if (date('Y-m-d') < PK_YENI_GUN) bildir($k['kullanici_id'], 'pk2027', 'Para kazanma şartı 1 Şubat 2027\'de zorlaşıyor', 'YouTube yeni başvurular için izlenme şartını 4.000 saatten 8.000 saate çıkarıyor. Şartı tamamlayan kanalın varsa bu tarihten önce başvur.', 'index.php');
}
/** Pazartesi sabahı herkese geçen haftanın özeti. Yalnızca zamanlanmış görevden çağrılır. */
function haftalik_ozet(): void
{
    if (date('N') !== '1' || (int)date('G') < 9) return;
    foreach (sorgu('SELECT id FROM kullanicilar WHERE aktif=1')->fetchAll(PDO::FETCH_COLUMN) as $kid) {
        $s = [];
        foreach (sorgu('SELECT * FROM kanallar WHERE kullanici_id=? AND gizli=0 AND izlenme IS NOT NULL ORDER BY izlenme DESC', [$kid])->fetchAll() as $c) {
            $e = satir('SELECT izlenme, abone FROM kanal_gun WHERE kanal_id=? AND gun <= CURDATE() - INTERVAL 7 DAY ORDER BY gun DESC LIMIT 1', [$c['id']]);
            if (!$e) continue;
            $s[] = "{$c['ad']}: +" . sayi(max(0, $c['izlenme'] - $e['izlenme'])) . ' izlenme, ' . sprintf('%+d', $c['abone'] - $e['abone']) . ' abone' . ($c['pk_acik'] || $c['abone'] === null ? '' : '. ' . kazanc($c)['yazi']);
        }
        if ($s) bildir((int)$kid, 'hafta-' . date('o-W'), 'Haftalık özetin', implode("\n", $s), 'index.php');
    }
}
function okunmamis(): int { return (int)deger('SELECT COUNT(*) FROM bildirimler WHERE kullanici_id=? AND okundu=0', [ben()['id']]); }
function i_bildirim_ayar(): never
{
    sorgu('UPDATE kullanicilar SET bildirim_posta=?, bildirim_tg=? WHERE id=?', [isset($_POST['posta']) ? 1 : 0, isset($_POST['tg']) ? 1 : 0, ben()['id']]);
    git('index.php?s=hesap#bildirim', 'Bildirim tercihlerin kaydedildi.');
}
function s_bildirimler(): void
{
    $l = sorgu('SELECT * FROM bildirimler WHERE kullanici_id=? ORDER BY id DESC LIMIT 100', [ben()['id']])->fetchAll();
    sorgu('UPDATE bildirimler SET okundu=1 WHERE kullanici_id=? AND okundu=0', [ben()['id']]);
    $l = array_map(fn($b) => surpriz_ort($b, (int)ben()['id']), $l);
    ust('Bildirimler', 'bildirimler'); ?>
<div class="baslik"><h1>Bildirimler</h1><a class="dugme" href="index.php?s=hesap#bildirim">Nereye gelsin?</a></div>
<?php if (!$l): ?><div class="panel bos"><?= ikon('zil') ?><h2>Henüz bildirim yok</h2><p class="soluk">Para kazanma adımları, haftalık özet ve YouTube gönderimleri burada görünür.</p></div>
<?php else: ?><section class="panel"><ul class="isler bildirimler"><?php foreach ($l as $b): ?><li><a href="<?= h($b['url']) ?>"><span class="karo-k"><?= ikon('zil') ?></span><span><b><?= h($b['baslik']) ?><?= $b['okundu'] ? '' : ' <em class="yeni">Yeni</em>' ?></b><small><?= nl2br(h($b['metin'])) ?></small><small class="soluk"><?= date('d.m.Y H:i', strtotime($b['zaman'])) ?></small></span><?= ikon('ileri') ?></a></li><?php endforeach ?></ul></section><?php endif;
    alt();
}
