<?php
// Filmi kanal sahibinin izniyle panelden doğrudan YouTube'a gönderir.
declare(strict_types=1);

const YT_IZINLER = ['https://www.googleapis.com/auth/youtube.force-ssl', 'https://www.googleapis.com/auth/youtube.readonly', 'https://www.googleapis.com/auth/yt-analytics.readonly', 'https://www.googleapis.com/auth/yt-analytics-monetary.readonly'];
const YT_PARCA = 33554432; // 32 MB, 256 KB'ın katı olmak zorunda
const YT_KATEGORILER = ['1' => 'Film ve animasyon', '24' => 'Eğlence', '27' => 'Eğitim', '10' => 'Müzik', '22' => 'İnsanlar ve bloglar', '20' => 'Oyun', '26' => 'Nasıl yapılır'];

/* ---------- Gizli bilgiler veritabanında şifreli durur ---------- */

function sir_anahtari(): string { return hash('sha256', 'film-yt|' . ayar('db_sifre') . '|' . ayar('depo'), true); }
function sir_kapat(string $v): string
{
    $iv = random_bytes(12);
    $c = openssl_encrypt($v, 'aes-256-gcm', sir_anahtari(), OPENSSL_RAW_DATA, $iv, $etiket);
    return base64_encode($iv . $etiket . $c);
}
function sir_ac(string $v): string
{
    $b = (string)base64_decode($v, true);
    if (strlen($b) < 29) return '';
    return (string)openssl_decrypt(substr($b, 28), 'aes-256-gcm', sir_anahtari(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
}

function yt_gonderim_acik(): bool { return sistem('yt_istemci') !== '' && sistem('yt_gizli') !== ''; }
function yt_donus_adresi(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/yt-donus.php';
}

/** Google'a istek. Dönen: [durum kodu, JSON, başlıklar] */
function google(string $yontem, string $url, array $basliklar = [], mixed $govde = null, array $ek = []): array
{
    $c = curl_init($url);
    $gelen = [];
    curl_setopt_array($c, [CURLOPT_CUSTOMREQUEST => $yontem, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => array_merge(['Accept: application/json', 'Expect:'], $basliklar),
        CURLOPT_HEADERFUNCTION => function ($c, $s) use (&$gelen) { $p = explode(':', $s, 2); if (isset($p[1])) $gelen[strtolower(trim($p[0]))] = trim($p[1]); return strlen($s); }]);
    if ($govde !== null) curl_setopt($c, CURLOPT_POSTFIELDS, $govde);
    if ($ek) curl_setopt_array($c, $ek);
    $g = curl_exec($c);
    $kod = $g === false ? 0 : curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    return [$kod, json_decode((string)$g, true) ?: [], $gelen];
}
function yt_gonder_hatasi(int $kod, array $j): string
{
    $neden = $j['error']['errors'][0]['reason'] ?? '';
    return match (true) {
        $neden === 'uploadLimitExceeded' => 'Bu kanal bugünkü video yükleme sınırına ulaştı. Yarın tekrar dene.',
        in_array($neden, ['quotaExceeded', 'dailyLimitExceeded', 'rateLimitExceeded', 'userRateLimitExceeded'], true) => 'YouTube\'un günlük gönderme sınırı doldu. Yarın tekrar dene.',
        $neden === 'youtubeSignupRequired' => 'Bağladığın Google hesabında YouTube kanalı yok.',
        $neden === 'accessNotConfigured' => 'Google projesinde "YouTube Data API v3" açılmamış.',
        in_array($neden, ['invalidTitle', 'invalidDescription', 'invalidTags', 'invalidPublishAt', 'invalidCategoryId'], true)
            => 'YouTube ' . ['invalidTitle' => 'başlığı', 'invalidDescription' => 'açıklamayı', 'invalidTags' => 'etiketleri', 'invalidPublishAt' => 'yayın zamanını', 'invalidCategoryId' => 'kategoriyi'][$neden] . ' kabul etmedi.',
        $kod === 401 => 'YouTube izni geçersiz. Kanalı yeniden bağla.',
        $kod === 403 => 'YouTube bu işleme izin vermedi. Kanalı yeniden bağlayıp tekrar dene.',
        default => "YouTube videoyu kabul etmedi ($kod" . ($neden ? ", $neden" : '') . ').',
    };
}

/* ---------- Kanal bağlama ---------- */

function i_yt_bagla(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    if (!yt_gonderim_acik()) throw new Hata('YouTube\'a gönderme henüz kurulmamış.');
    if ($k['yt_id'] === '') throw new Hata('Önce kanalın YouTube\'da bulunması gerekiyor. "Sayıları güncelle"ye basıp tekrar dene.');
    yt_izin_iste((int)$k['id']);
}
/** Kanalı linksiz ekler: Google hesabı seçilir, kanal bilgisi, bağlantı ve filmler birlikte gelir. */
function i_yt_aktar(): never
{
    if (!yt_gonderim_acik()) throw new Hata('Yönetici Google bağlantısını henüz kurmamış. Kanalını linkiyle ekleyebilirsin.');
    yt_izin_iste(0);
}
/** Google'ın izin ekranını açar. $kanal 0 ise seçilen hesabın kanalı panele eklenir. */
function yt_izin_iste(int $kanal): never
{
    $dogrula = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    $_SESSION['yt_bagla'] = ['kanal' => $kanal, 'durum' => bin2hex(random_bytes(24)), 'dogrula' => $dogrula, 'geri' => (int)($_POST['video'] ?? 0), 'kur' => match ($_POST['kur'] ?? '') { '1' => 'kur', 'ekle' => 'kanal-ekle', default => '' }, 'zaman' => time()];
    git((ayar('yt_oauth') ?: 'https://accounts.google.com/o/oauth2/v2/auth') . '?' . http_build_query([
        'client_id' => sistem('yt_istemci'), 'redirect_uri' => yt_donus_adresi(), 'response_type' => 'code', 'scope' => implode(' ', YT_IZINLER),
        'access_type' => 'offline', 'prompt' => 'consent select_account', 'state' => $_SESSION['yt_bagla']['durum'],
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $dogrula, true)), '+/', '-_'), '='), 'code_challenge_method' => 'S256']));
}
function yt_token_istek(array $p): array
{
    return google('POST', ayar('yt_token') ?: 'https://oauth2.googleapis.com/token', [], http_build_query($p + ['client_id' => sistem('yt_istemci'), 'client_secret' => sir_ac(sistem('yt_gizli'))]));
}
function yt_izni_birak(string $kapali): void
{
    if (($t = sir_ac($kapali)) !== '') google('POST', ayar('yt_birak') ?: 'https://oauth2.googleapis.com/revoke', [], http_build_query(['token' => $t]));
}
function s_yt_donus(): never
{
    $b = $_SESSION['yt_bagla'] ?? null;
    unset($_SESSION['yt_bagla']);
    $durum = $_GET['state'] ?? '';
    if (!$b || !is_string($durum) || !hash_equals($b['durum'], $durum) || time() - $b['zaman'] > 1800) throw new Hata('Bağlantı zaman aşımına uğradı. Kanalı yeniden bağla.');
    $aktar = !$b['kanal'];
    $k = $aktar ? ['id' => 0] : kanalim($b['kanal']);
    $don = $aktar ? 'index.php?s=' . ($b['kur'] === 'kur' ? 'kur&adim=kanal' : 'kanal-ekle') : (!empty($b['kur']) ? 'index.php?s=' . $b['kur'] . '&kanal=' . $k['id'] . '&adim=' . ($_GET['error'] ?? '' ? 'bagla' : 'film') : ($b['geri'] ? 'index.php?s=video&id=' . $b['geri'] : 'index.php?s=kanal&id=' . $k['id']));
    $olmadi = function (string $m) use ($don): never { $_SESSION['hata'] = $m; git(str_replace('&adim=film', '&adim=bagla', $don)); };
    $kod = $_GET['code'] ?? '';
    if (!is_string($kod) || $kod === '') $olmadi('Google\'da izin verilmedi, kanal bağlanmadı.');
    [$d, $j] = yt_token_istek(['grant_type' => 'authorization_code', 'code' => $kod, 'redirect_uri' => yt_donus_adresi(), 'code_verifier' => $b['dogrula']]);
    if ($d !== 200 || empty($j['access_token'])) $olmadi(($j['error'] ?? '') === 'invalid_client' ? 'Google istemci kimliği ya da gizli anahtarı yanlış. Yönetici ayarlardan düzeltmeli.' : 'Google bağlantıyı tamamlamadı. Tekrar dene.');
    if (empty($j['refresh_token'])) $olmadi('Google kalıcı izin vermedi. Tekrar bağla.');
    $yenile = sir_kapat($j['refresh_token']);
    if (array_diff(YT_IZINLER, explode(' ', $j['scope'] ?? ''))) { yt_izni_birak($yenile); $olmadi('İzin ekranında bütün kutuların işaretli olması gerekiyor. Tekrar bağla ve hepsini işaretle.'); }
    [$d, $c] = google('GET', (ayar('yt_api') ?: 'https://www.googleapis.com/youtube/v3') . '/channels?part=snippet,statistics&mine=true', ['Authorization: Bearer ' . $j['access_token']]);
    $gelen = $c['items'][0] ?? null;
    if ($d !== 200 || !$gelen) { yt_izni_birak($yenile); $olmadi($d === 200 ? 'Seçtiğin Google hesabında YouTube kanalı yok.' : yt_gonder_hatasi($d, $c)); }
    if ($aktar) {
        $y = yt_kanal_bicimi($gelen);
        // Aynı kanal ikinci kez eklenmez, varsa bağlantısı yenilenir.
        $var = surpriz_ham(fn() => satir('SELECT * FROM kanallar WHERE kullanici_id=? AND yt_id=?', [ben()['id'], $y['id']]));
        if ($var && in_array((int)$var['id'], surpriz_kilitli(), true)) { yt_izni_birak($yenile); $olmadi('Bu kanal zaten panelinde ve kilitli. Bağlantısını yenilemek için önce kilidini aç.'); }
        // Kanalın Gmail'iyle gelen gerçek sahibidir; yalnızca başka üyede bağlı duruyorsa ikinci kez eklenmez.
        if (!$var && ($sa = kanal_sahibi($y['id'])) && $sa['yt_yetki'] !== '') { yt_izni_birak($yenile); $olmadi('Bu kanalı ' . $sa['sahip'] . ' zaten eklemiş ve bağlamış. Bir kanal bir kez eklenir, linkini yapıştırıp izleme izni isteyebilirsin.'); }
        if (!$var) {
            sorgu("INSERT INTO kanallar (kullanici_id,ad,link,notlar,yt_id,yt_resim,abone,izlenme) VALUES (?,?,?,'',?,?,?,?)", [ben()['id'], $y['ad'], $y['link'], $y['id'], $y['resim'], $y['abone'], $y['izlenme']]);
            $var = satir('SELECT * FROM kanallar WHERE id=?', [(int)db()->lastInsertId()]);
        }
        $k = $var;
        $don = 'index.php?s=' . ($b['kur'] === 'kur' ? 'kur' : 'kanal-ekle') . '&adim=film&kanal=' . $k['id'];
    }
    // Yanlış kanala film gitmesin.
    if ($gelen['id'] !== $k['yt_id']) { yt_izni_birak($yenile); $olmadi('Google\'da "' . ($gelen['snippet']['title'] ?? '') . '" kanalını seçtin. Buradaki kanal "' . $k['ad'] . '". Tekrar bağla ve doğru kanalı seç.'); }
    sorgu('UPDATE kanallar SET yt_yetki=?, yt_erisim=?, yt_erisim_son=?, yt_kapsam=2, yt_zaman=NULL, analiz_zaman=NULL WHERE id=?', [$yenile, sir_kapat($j['access_token']), time() + (int)($j['expires_in'] ?? 3600) - 120, $k['id']]);
    if ($aktar) git($don, $k['ad'] . ' aktarıldı ve bağlandı. Filmleri geliyor.');
    if (!empty($b['kur'])) git($don);
    git($don, $k['ad'] . ' bağlandı. İzlenme süreleri birazdan gelir, filmlerini de artık buradan YouTube\'a gönderebilirsin.');
}
function i_yt_ayir(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    yt_izni_birak($k['yt_yetki']);
    sorgu("UPDATE kanallar SET yt_yetki='', yt_erisim='', yt_erisim_son=0, dk_yil=NULL, dk_ay=NULL, ort_sure=NULL, ort_yuzde=NULL, analiz_hata='' WHERE id=?", [$k['id']]);
    git('index.php?s=kanal&id=' . $k['id'], 'YouTube hesabının bağlantısı kaldırıldı.');
}
function i_yt_istemci(): never
{
    $a = metin('yt_istemci', 200, true, 'İstemci kimliği');
    $g = metin('yt_gizli', 200, true, 'İstemci gizli anahtarı');
    if (!preg_match('/^[\w\-]+\.apps\.googleusercontent\.com$/', $a)) throw new Hata('İstemci kimliği .apps.googleusercontent.com ile bitmeli.');
    if (!preg_match('/^[\w\-]{10,}$/', $g)) throw new Hata('Gizli anahtar eksik görünüyor. Tamamını yapıştır.');
    $degisti = $a !== sistem('yt_istemci');
    sistem_yaz('yt_istemci', $a);
    sistem_yaz('yt_gizli', sir_kapat($g));
    // İzinler istemciye bağlıdır; istemci değişince eskiler çalışmaz.
    if ($degisti) sorgu("UPDATE kanallar SET yt_yetki='', yt_erisim='', yt_erisim_son=0");
    git('index.php?s=yardim-gonder', 'Kaydedildi. Şimdi kanal sayfasından YouTube hesabını bağla.');
}
function yt_erisim(int $kanal): string
{
    $k = satir('SELECT * FROM kanallar WHERE id=?', [$kanal]);
    if (!$k || $k['yt_yetki'] === '') throw new Hata('Kanal YouTube\'a bağlı değil. Önce kanalı bağla.');
    if ($k['yt_erisim_son'] > time() && ($t = sir_ac($k['yt_erisim'])) !== '') return $t;
    [$d, $j] = yt_token_istek(['grant_type' => 'refresh_token', 'refresh_token' => sir_ac($k['yt_yetki'])]);
    if ($d === 200 && !empty($j['access_token'])) {
        sorgu('UPDATE kanallar SET yt_erisim=?, yt_erisim_son=? WHERE id=?', [sir_kapat($j['access_token']), time() + (int)($j['expires_in'] ?? 3600) - 120, $kanal]);
        return $j['access_token'];
    }
    if (($j['error'] ?? '') === 'invalid_grant') {
        sorgu("UPDATE kanallar SET yt_yetki='', yt_erisim='', yt_erisim_son=0 WHERE id=?", [$kanal]);
        bildir($k['kullanici_id'], 'izin-' . $kanal . '-' . date('Y-m-d'), $k['ad'] . ': YouTube bağlantısı koptu', 'Google izni sona ermiş. Kanal sayfasında Düzenle\'den hesabını yeniden bağla.', 'index.php?s=kanal&id=' . $kanal);
        throw new Hata('YouTube izninin süresi dolmuş. Kanalı yeniden bağla.');
    }
    throw new Hata('Google\'a ulaşılamadı.', 503);
}

/* ---------- Gönderme ---------- */

/** Filmi elle gönderme formu. */
function i_yt_basla(): never
{
    if (!panelden_yayin()) throw new Hata('Filmler panelden gönderilmiyor. Hazır paketi indirip YouTube\'a kendin yükle.');
    $v = videom((int)($_POST['id'] ?? 0));
    $z = is_string($_POST['gizlilik'] ?? null) ? $_POST['gizlilik'] : '';
    if (!in_array($z, ['public', 'unlisted', 'private', 'zamanla'], true)) throw new Hata('Kimlerin görebileceğini seç.');
    if (!in_array($_POST['cocuk'] ?? '', ['0', '1'], true)) throw new Hata('Videonun çocuklara özel olup olmadığını seç.');
    $kat = (string)($_POST['kategori'] ?? '1');
    if (!isset(YT_KATEGORILER[$kat])) throw new Hata('Kategori geçerli değil.');
    $t = $z === 'zamanla' ? DateTime::createFromFormat('!Y-m-d\TH:i', metin('zaman', 16, true, 'Yayın zamanı')) : null;
    if ($t === false) throw new Hata('Yayın zamanı geçerli değil.');
    session_write_close();
    json(['tamam' => true] + yt_oturum_ac($v, ['gizlilik' => $z, 'zaman' => $t?->getTimestamp(), 'cocuk' => $_POST['cocuk'] === '1', 'kategori' => $kat, 'yapay' => isset($_POST['yapay']), 'bildir' => isset($_POST['bildir'])]));
}
/** YouTube'da yükleme oturumu açar; açık oturum varsa ona devam edilir. */
function yt_oturum_ac(array $v, array $a): array
{
    if (!$v['dosya']) throw new Hata('Önce video dosyasını yükle.');
    if ($v['link'] !== '') throw new Hata('Bu filmin YouTube linki zaten var. Yeniden göndermek için önce linki sil.');
    if (mb_strlen($v['baslik']) > 100) throw new Hata('YouTube başlığı en fazla 100 karakter olabilir. Seninki ' . mb_strlen($v['baslik']) . ' karakter.');
    if (preg_match('/[<>]/', $v['baslik'] . $v['aciklama'])) throw new Hata('YouTube başlıkta ve açıklamada < ve > işaretlerini kabul etmiyor.');
    $etiketler = array_values(array_filter(array_map('trim', explode(',', $v['etiketler'])), 'strlen'));
    if (array_sum(array_map(fn($e) => mb_strlen($e) + 1 + (str_contains($e, ' ') ? 2 : 0), $etiketler)) > 500) throw new Hata('Etiketler YouTube sınırını aşıyor, birkaçını sil.');
    $z = $a['gizlilik'];
    $durum = ['privacyStatus' => $z === 'zamanla' ? 'private' : $z, 'selfDeclaredMadeForKids' => $a['cocuk'], 'containsSyntheticMedia' => $a['yapay']];
    $yayin = null;
    if ($z === 'zamanla') {
        if ($a['zaman'] < time() + 900) throw new Hata('Yayın zamanı en az 15 dakika sonrası olmalı.');
        $yayin = date('Y-m-d H:i:s', $a['zaman']);
        $durum['publishAt'] = date(DATE_ATOM, $a['zaman']);
    }
    if (!is_file($yol = depo('video/' . $v['dosya']))) throw new Hata('Video dosyası depoda bulunamadı.');
    if (!deger('SELECT GET_LOCK(?, 5)', ['film_yt_' . $v['id']])) throw new Hata('Bu film şu an gönderiliyor.', 503);
    // Kilit beklenirken başka bir yer göndermeyi bitirmiş olabilir.
    if (deger('SELECT link FROM videolar WHERE id=?', [$v['id']]) !== '') throw new Hata('Bu film YouTube\'a gönderilmiş. Sayfayı yenile.');
    $var = satir('SELECT * FROM yt_gonderim WHERE video_id=?', [$v['id']]);
    if ($var && $var['oturum'] !== '' && $var['dosya'] === $v['dosya']) return ['konum' => $var['konum'], 'toplam' => $var['toplam']];
    [$d, $j, $b] = google('POST', (ayar('yt_yukle') ?: 'https://www.googleapis.com/upload/youtube/v3') . '/videos?' . http_build_query(['uploadType' => 'resumable', 'part' => 'snippet,status', 'notifySubscribers' => $a['bildir'] ? 'true' : 'false']),
        ['Authorization: Bearer ' . yt_erisim($v['kanal_id']), 'Content-Type: application/json; charset=UTF-8', 'X-Upload-Content-Length: ' . $v['boyut'], 'X-Upload-Content-Type: application/octet-stream'],
        json_encode(['snippet' => ['title' => $v['baslik'], 'description' => $v['aciklama'], 'tags' => $etiketler, 'categoryId' => $a['kategori']], 'status' => $durum], JSON_UNESCAPED_UNICODE));
    if ($d !== 200 || empty($b['location'])) throw new Hata($d === 0 || $d >= 500 ? 'YouTube\'a bağlanılamadı. Tekrar dene.' : yt_gonder_hatasi($d, $j), $d === 0 || $d >= 500 ? 503 : 0);
    sorgu('REPLACE INTO yt_gonderim (video_id,oturum,dosya,toplam,konum,gizlilik,yayin,uyari,zaman) VALUES (?,?,?,?,0,?,?,\'\',NOW())', [$v['id'], sir_kapat($b['location']), $v['dosya'], filesize($yol), $z, $yayin]);
    return ['konum' => 0, 'toplam' => $v['boyut']];
}

/** Yaklaşık 20 saniyelik bölüm gönderir; tarayıcı bitene kadar tekrar çağırır. */
function i_yt_surdur(): never
{
    $v = videom((int)($_POST['id'] ?? 0));
    session_write_close();
    json(['tamam' => true] + yt_gonder_bolum($v['id'], 20));
}
function yt_gonder_bolum(int $id, int $sure): array
{
    ignore_user_abort(true);
    set_time_limit($sure + 400);
    if (!deger('SELECT GET_LOCK(?, 3)', ['film_yt_' . $id])) throw new Hata('Önceki bölüm hâlâ gönderiliyor.', 503);
    $v = satir('SELECT * FROM videolar WHERE id=?', [$id]);
    $g = satir('SELECT * FROM yt_gonderim WHERE video_id=?', [$id]);
    if (!$g || $g['oturum'] === '') {
        if ($v && $v['link'] !== '') return ['bitti' => true, 'link' => $v['link'], 'uyari' => $g['uyari'] ?? ''];
        throw new Hata('Gönderim bulunamadı. Yeniden başlat.');
    }
    if ($g['dosya'] !== $v['dosya']) { sorgu('DELETE FROM yt_gonderim WHERE video_id=?', [$id]); throw new Hata('Video dosyası değişmiş. Yeniden gönder.'); }
    $url = sir_ac($g['oturum']);
    $toplam = $g['toplam'];
    $son = microtime(true) + $sure;
    // Nerede kaldığını YouTube söyler; bizdeki kayıt yalnızca göstermek içindir.
    [$d, $j, $b] = google('PUT', $url, ['Authorization: Bearer ' . yt_erisim($v['kanal_id']), 'Content-Length: 0', "Content-Range: bytes */$toplam"], '');
    while (true) {
        if ($d === 200 || $d === 201) return yt_gonder_bitir($v, $g, (string)($j['id'] ?? ''));
        if ($d === 404 || $d === 410) { sorgu('DELETE FROM yt_gonderim WHERE video_id=?', [$id]); throw new Hata('Gönderim çok uzun süre yarım kaldığı için YouTube iptal etti. Yeniden gönder.'); }
        if ($d === 0 || $d >= 500 || $d === 429) throw new Hata('YouTube bağlantısı koptu.', 503);
        if ($d === 401) { sorgu('UPDATE kanallar SET yt_erisim_son=0 WHERE id=?', [$v['kanal_id']]); throw new Hata('YouTube izni yenileniyor.', 503); }
        if ($d !== 308) { sorgu('DELETE FROM yt_gonderim WHERE video_id=?', [$id]); throw new Hata(yt_gonder_hatasi($d, $j)); }
        $konum = preg_match('/-(\d+)$/', $b['range'] ?? '', $m) ? (int)$m[1] + 1 : 0;
        sorgu('UPDATE yt_gonderim SET konum=?, zaman=NOW() WHERE video_id=?', [$konum, $id]);
        if (microtime(true) >= $son) return ['konum' => $konum, 'toplam' => $toplam];
        $uz = min(YT_PARCA, $toplam - $konum);
        if ($uz < 1) return ['konum' => $konum, 'toplam' => $toplam];
        $f = fopen(depo('video/' . $v['dosya']), 'rb');
        if (!$f) throw new Hata('Video dosyası açılamadı.');
        fseek($f, $konum);
        $kalan = $uz;
        [$d, $j, $b] = google('PUT', $url, ['Authorization: Bearer ' . yt_erisim($v['kanal_id']), 'Content-Type: application/octet-stream', "Content-Range: bytes $konum-" . ($konum + $uz - 1) . "/$toplam"], null, [
            CURLOPT_UPLOAD => true, CURLOPT_INFILESIZE => $uz, CURLOPT_TIMEOUT => 300,
            CURLOPT_READFUNCTION => function ($c, $x, $n) use ($f, &$kalan) { $s = $kalan > 0 ? (string)fread($f, min($n, $kalan)) : ''; $kalan -= strlen($s); return $s; }]);
        fclose($f);
    }
}
function yt_gonder_bitir(array $v, array $g, string $yt): array
{
    if (!preg_match('/^[\w-]{11}$/', $yt)) throw new Hata('YouTube video adresini vermedi. YouTube Studio\'dan kontrol et.');
    $link = 'https://youtu.be/' . $yt;
    // Önce link yazılır: sonraki adım aksasa da film ikinci kez gönderilmez.
    [$durum, $tarih] = $g['gizlilik'] === 'public' ? ['yayinda', date('Y-m-d')] : ['hazir', $g['yayin'] ? substr($g['yayin'], 0, 10) : $v['yayin_tarihi']];
    sorgu('UPDATE videolar SET link=?, durum=?, yayin_tarihi=? WHERE id=?', [$link, $durum, $tarih, $v['id']]);
    sorgu("UPDATE yt_gonderim SET oturum='', konum=toplam, zaman=NOW() WHERE video_id=?", [$v['id']]);
    $uyari = '';
    if ($v['kapak'] && is_file($k = depo('kapak/' . $v['kapak']))) {
        try {
            [$d] = google('POST', (ayar('yt_yukle') ?: 'https://www.googleapis.com/upload/youtube/v3') . '/thumbnails/set?uploadType=media&videoId=' . $yt, ['Authorization: Bearer ' . yt_erisim($v['kanal_id']), 'Content-Type: image/jpeg'], file_get_contents($k));
        } catch (Hata) { $d = 0; }
        if ($d !== 200) $uyari = $d === 403 ? 'Video gitti ama kapak kabul edilmedi. Kanalın youtube.com/verify adresinden telefonla doğrulanması gerekiyor olabilir.' : 'Video gitti ama kapak gönderilemedi. Kapağı YouTube Studio\'dan ekle.';
        if ($uyari) sorgu('UPDATE yt_gonderim SET uyari=? WHERE video_id=?', [$uyari, $v['id']]);
    }
    if (!empty($v['seri_id'])) serileri_esitle((int)$v['kanal_id']);
    $kid = (int)deger('SELECT kullanici_id FROM kanallar WHERE id=?', [$v['kanal_id']]);
    // Hemen yayınlanan filmde tek haber yeter: "Video yayınlandı".
    if ($g['gizlilik'] === 'public') bildir($kid, 'yayin-' . $v['id'], 'Video yayınlandı: “' . $v['baslik'] . '” 🎬', deger('SELECT ad FROM kanallar WHERE id=?', [$v['kanal_id']]) . ' kanalına çıktı. Yüksek kalite birkaç dakika içinde açılır.' . "\n" . ($uyari ?: $link), 'index.php?s=video&id=' . $v['id']);
    else bildir($kid, 'gitti-' . $yt, '“' . $v['baslik'] . '” YouTube\'a gönderildi', ($g['gizlilik'] === 'zamanla' ? 'Yayın zamanı: ' . date('d.m.Y H:i', strtotime($g['yayin'])) . '. ' : '') . ($uyari ?: $link), 'index.php?s=video&id=' . $v['id']);
    bildirim_yolla(5);
    return ['bitti' => true, 'link' => $link, 'uyari' => $uyari];
}
function i_yt_iptal(): never
{
    $v = videom((int)($_POST['id'] ?? 0));
    $g = satir("SELECT * FROM yt_gonderim WHERE video_id=? AND oturum<>''", [$v['id']]);
    if ($g) {
        try { google('DELETE', sir_ac($g['oturum']), ['Authorization: Bearer ' . yt_erisim($v['kanal_id'])]); } catch (Hata) { /* oturum YouTube'da kendiliğinden kapanır */ }
        sorgu('DELETE FROM yt_gonderim WHERE video_id=?', [$v['id']]);
    }
    json(['tamam' => true]);
}
/** Zamanı gelen filmler panelde de "Yayında" olur. */
function yt_zamani_gelenler(): void
{
    sorgu("UPDATE videolar v JOIN yt_gonderim g ON g.video_id=v.id SET v.durum='yayinda' WHERE v.durum='hazir' AND v.link<>'' AND g.gizlilik='zamanla' AND g.oturum='' AND g.yayin<=?", [date('Y-m-d H:i:s')]);
}
