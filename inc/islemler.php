<?php
// Tüm POST işlemleri. Her işlem CSRF kontrolünden sonra çalışır.
declare(strict_types=1);

function islem_calistir(string $ad): never
{
    csrf_kontrol();
    if (!in_array($ad, ['giris', 'kayit', 'iki_giris', 'iki_yolla', 'iki_vazgec'], true) && !ben()) throw new Hata('Oturumun kapanmış. Tekrar giriş yap.', 401);
    if (in_array($ad, ['kullanici_ekle', 'kullanici_duzenle', 'kullanici_sil', 'sistem_ayar', 'yt_anahtar', 'yt_istemci', 'telegram', 'posta_ayar', 'guvenlik_ayar', 'iki_sifirla', 'yz_ayar'], true) && !ben()['yonetici']) throw new Hata('Bu işlem için yetkin yok.', 403);
    if (ben() && iki_eksik() && !in_array($ad, ['cikis', 'iki_basla', 'iki_kur', 'tg_anahtar', 'tg_durum'], true)) throw new Hata('Önce giriş doğrulamasını kur.', 403);
    $f = 'i_' . $ad;
    if (!preg_match('/^[a-z_]+$/', $ad) || !function_exists($f)) throw new Hata('Bilinmeyen işlem.');
    $f();
    exit;
}

/* ---------- Üyelik ---------- */

function eposta_al(): string
{
    $e = mb_strtolower(metin('eposta', 190, true, 'E-posta'));
    return filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : throw new Hata('E-posta adresi geçerli değil.');
}
function sifre_al(string $k = 'sifre'): string
{
    $s = $_POST[$k] ?? '';
    if (!is_string($s) || strlen($s) < 8) throw new Hata('Şifre en az 8 karakter olmalı.');
    if (strlen($s) > 72) throw new Hata('Şifre en fazla 72 karakter olabilir.');
    return password_hash($s, PASSWORD_BCRYPT, ['cost' => 10]);
}
function hesap_ac(string $ad, string $eposta, string $hash, int $kota): int
{
    if (satir('SELECT id FROM kullanicilar WHERE eposta=?', [$eposta])) throw new Hata('Bu e-posta ile zaten bir hesap var.');
    sorgu('INSERT INTO kullanicilar (ad,eposta,sifre,kota_gb) VALUES (?,?,?,?)', [$ad, $eposta, $hash, $kota]);
    $id = (int)db()->lastInsertId();
    yeni_uyeye_paylas($id);
    return $id;
}
function deneme_siniri(string $tur, int $sinir): void
{
    sorgu('DELETE FROM denemeler WHERE zaman < NOW() - INTERVAL 1 DAY');
    if (deger('SELECT COUNT(*) FROM denemeler WHERE ip=? AND tur=? AND zaman > NOW() - INTERVAL 15 MINUTE', [$_SERVER['REMOTE_ADDR'] ?? '', $tur]) >= $sinir) {
        throw new Hata('Çok fazla deneme yapıldı. 15 dakika sonra tekrar dene.');
    }
}
function deneme_yaz(string $tur): void { sorgu('INSERT INTO denemeler (ip,tur) VALUES (?,?)', [$_SERVER['REMOTE_ADDR'] ?? '', $tur]); }

function i_giris(): void
{
    deneme_siniri('giris', 10);
    $k = satir('SELECT * FROM kullanicilar WHERE eposta=?', [mb_strtolower(metin('eposta', 190))]);
    $s = is_string($_POST['sifre'] ?? null) ? $_POST['sifre'] : '';
    // Hesap yoksa da aynı süre harcanır; e-postanın kayıtlı olup olmadığı anlaşılmaz.
    $tamam = password_verify($s, $k['sifre'] ?? '$2y$10$' . str_repeat('a', 53));
    if (!$k || !$tamam) { deneme_yaz('giris'); throw new Hata('E-posta ya da şifre yanlış.'); }
    if (!$k['aktif']) throw new Hata('Hesabın kapatılmış. Yöneticiyle görüş.');
    giris_ikinci($k);
}
function i_kayit(): void
{
    if (sistem('kayit_acik') !== '1') throw new Hata('Yeni üyelik şu an kapalı.');
    deneme_siniri('kayit', 5);
    $id = hesap_ac(metin('ad', 80, true, 'Ad'), eposta_al(), sifre_al(), (int)sistem('varsayilan_kota', '30'));
    deneme_yaz('kayit');
    hosgeldin($id);
    sorgu('UPDATE kullanicilar SET kur=1 WHERE id=?', [$id]);
    giris_yap(satir('SELECT * FROM kullanicilar WHERE id=?', [$id]));
    git('index.php');
}
function i_cikis(): void { $_SESSION = []; session_destroy(); git('index.php'); }

function i_hesap(): void
{
    $k = ben();
    $ad = metin('ad', 80, true, 'Ad');
    if (($_POST['yeni'] ?? '') !== '') {
        if (!is_string($_POST['eski'] ?? null) || !password_verify($_POST['eski'], $k['sifre'])) throw new Hata('Mevcut şifren yanlış.');
        $h = sifre_al('yeni');
        sorgu('UPDATE kullanicilar SET sifre=? WHERE id=?', [$h, $k['id']]);
        $_SESSION['iz'] = sifre_izi($h);
    }
    sorgu('UPDATE kullanicilar SET ad=? WHERE id=?', [$ad, $k['id']]);
    git('index.php?s=hesap', 'Hesabın kaydedildi.');
}

/* ---------- Yönetici ---------- */

function kota_al(string $k = 'kota'): int { return max(0, min(100000, (int)($_POST[$k] ?? 0))); }

function i_kullanici_ekle(): void
{
    hosgeldin($id = hesap_ac(metin('ad', 80, true, 'Ad'), eposta_al(), sifre_al(), kota_al()));
    sorgu('UPDATE kullanicilar SET kur=1 WHERE id=?', [$id]);
    git('index.php?s=kullanicilar', 'Kullanıcı eklendi.');
}
function i_kullanici_duzenle(): void
{
    $k = satir('SELECT * FROM kullanicilar WHERE id=?', [(int)($_POST['id'] ?? 0)]) ?? throw new Hata('Kullanıcı bulunamadı.');
    $kendim = $k['id'] === ben()['id'];
    $h = ($_POST['sifre'] ?? '') !== '' ? sifre_al() : $k['sifre'];
    sorgu('UPDATE kullanicilar SET ad=?, kota_gb=?, aktif=?, sifre=? WHERE id=?',
        [metin('ad', 80, true, 'Ad'), kota_al(), $kendim || isset($_POST['aktif']) ? 1 : 0, $h, $k['id']]);
    if ($kendim) $_SESSION['iz'] = sifre_izi($h);
    git('index.php?s=kullanicilar', 'Kullanıcı kaydedildi.');
}
function i_kullanici_sil(): void
{
    $id = (int)($_POST['id'] ?? 0);
    if ($id === ben()['id']) throw new Hata('Kendi hesabını silemezsin.');
    $v = sorgu('SELECT v.* FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=?', [$id])->fetchAll();
    foreach ($v as &$x) $x['ek_kapak'] = ek_kapaklar($x['id']);
    unset($x);
    sorgu('DELETE FROM kullanicilar WHERE id=?', [$id]);
    array_map('video_dosyalarini_sil', $v);
    git('index.php?s=kullanicilar', 'Kullanıcı ve videoları silindi.');
}
function i_sistem_ayar(): void
{
    sistem_yaz('kayit_acik', isset($_POST['kayit_acik']) ? '1' : '0');
    sistem_yaz('panelden_yayin', isset($_POST['panelden_yayin']) ? '1' : '0');
    sistem_yaz('varsayilan_kota', (string)kota_al('varsayilan_kota'));
    if (metin('yt_anahtar', 200) !== '') i_yt_anahtar();
    git('index.php?s=kullanicilar', 'Ayarlar kaydedildi.');
}
/** Anahtarı kaydedip hemen dener. */
function i_yt_anahtar(): void
{
    $a = metin('yt_anahtar', 200, true, 'YouTube API anahtarı');
    if (!preg_match('/^[\w\-.]{20,}$/', $a)) throw new Hata('Bu bir API anahtarına benzemiyor. Anahtarın tamamını, boşluk olmadan yapıştır.');
    sistem_yaz('yt_anahtar', $a);
    sorgu('UPDATE kanallar SET yt_zaman=NULL');
    if (($h = yt_dene()) !== '') throw new Hata("Anahtar kaydedildi ama çalışmadı: $h Yeni anahtarın açılması birkaç dakika sürebilir.");
    git('index.php', 'YouTube bağlantısı çalışıyor. Sayılar birkaç saniye içinde gelir.');
}

/* ---------- Kanallar ---------- */

function i_kanal_kaydet(): void
{
    $id = (int)($_POST['id'] ?? 0);
    $v = [metin('ad', 120, true, 'Kanal adı'), youtube_link(metin('link', 300, true, 'Kanal linki'), true), metin('notlar', 2000)];
    if ($id) {
        $eski = kanalim($id);
        sorgu('UPDATE kanallar SET ad=?, link=?, notlar=? WHERE id=?', [...$v, $id]);
        if ($eski['link'] !== $v[1]) {
            yt_izni_birak($eski['yt_yetki']);
            sorgu("UPDATE kanallar SET yt_id='', yt_yetki='', yt_erisim='', yt_erisim_son=0, oto=0, yorum_zaman=NULL, analiz_zaman=NULL, dk_yil=NULL, dk_ay=NULL, ort_sure=NULL, ort_yuzde=NULL, analiz_hata='', yt_tam=0, yt_resim='', yt_hata='', yt_zaman=NULL, abone=NULL, izlenme=NULL WHERE id=?", [$id]);
            foreach (['kanal_gun', 'kanal_analiz', 'yorumlar', 'kazanc_gun'] as $t) sorgu("DELETE FROM $t WHERE kanal_id=?", [$id]);
            sorgu('DELETE FROM yt_atla WHERE kanal_id=?', [$id]);
        }
    } else {
        if ($b = satir('SELECT u.ad FROM kanallar k JOIN kullanicilar u ON u.id=k.kullanici_id WHERE k.link=? AND k.kullanici_id<>? LIMIT 1', [$v[1], ben()['id']])) throw new Hata('Bu kanalı ' . $b['ad'] . ' zaten eklemiş. Bir kanal bir kez eklenir.');
        sorgu('INSERT INTO kanallar (ad,link,notlar,kullanici_id) VALUES (?,?,?,?)', [...$v, ben()['id']]);
        $id = (int)db()->lastInsertId();
    }
    sorgu('UPDATE kanallar SET pk_acik=? WHERE id=?', [isset($_POST['pk_acik']) ? 1 : 0, $id]);
    git('index.php?s=kanal&id=' . $id, 'Kanal kaydedildi.');
}
function i_kanal_sil(): void
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    $v = sorgu('SELECT * FROM videolar WHERE kanal_id=?', [$k['id']])->fetchAll();
    yt_izni_birak($k['yt_yetki']);
    sorgu('DELETE FROM kanallar WHERE id=?', [$k['id']]);
    array_map('video_dosyalarini_sil', $v);
    git('index.php', 'Kanal ve videoları silindi.');
}
/** Sayıları tazeler. Elle istenirse 1 dakikadan, kendiliğinden 1 saatten eski olanlar sorulur. */
function i_istatistik(): void
{
    $yas = isset($_POST['elle']) ? 60 : YT_BAYAT;
    $benim = array_map('intval', sorgu('SELECT id FROM kanallar WHERE kullanici_id=?', [ben()['id']])->fetchAll(PDO::FETCH_COLUMN));
    $l = sorgu("SELECT * FROM kanallar WHERE kullanici_id=? AND (yt_zaman IS NULL OR yt_zaman < NOW() - INTERVAL $yas SECOND)", [ben()['id']])->fetchAll();
    session_write_close();
    set_time_limit(180);
    if (!isset($_POST['kapak'])) yt_guncelle($l);
    bildirim_yolla(5);
    json(['tamam' => true, 'adet' => count($l), 'kapak' => $benim ? yt_kapak_al($benim) : 0]);
}

/* ---------- Videolar (JSON) ---------- */

function i_video_kaydet(): void
{
    $id = (int)($_POST['id'] ?? 0);
    $durum = $_POST['durum'] ?? 'taslak';
    if (!is_string($durum) || !isset(DURUMLAR[$durum])) throw new Hata('Durum geçerli değil.');
    $eski = $id ? videom_ekip($id) : null;
    $kid = (int)($_POST['kanal_id'] ?? 0);
    // Yardımcı durumu, linki, sırayı ve kanalı değiştiremez; yeni filmi hep taslak açılır.
    $yardimci = !deger('SELECT 1 FROM kanallar WHERE id=? AND kullanici_id=?', [$eski['kanal_id'] ?? $kid, ben()['id']]);
    if ($yardimci) {
        if (!ekip_yetkili($eski['kanal_id'] ?? $kid, 'yukle')) throw new Hata('Kanal bulunamadı.');
        $kanal = satir('SELECT * FROM kanallar WHERE id=?', [$eski['kanal_id'] ?? $kid]);
        $durum = $eski['durum'] ?? 'taslak';
        $_POST['link'] = $eski['link'] ?? '';
        $_POST['sira'] = $eski['sira'] ?? 0;
        unset($_POST['seri_id'], $_POST['bolum']);
    } else $kanal = kanalim($kid);
    $tarih = metin('yayin_tarihi', 10);
    $t = DateTime::createFromFormat('!Y-m-d', $tarih);
    if ($tarih !== '' && (!$t || $t->format('Y-m-d') !== $tarih)) throw new Hata('Yayın tarihi geçerli değil.');
    $sira = (int)($_POST['sira'] ?? 0);
    if ($sira < 1 || $sira > 99999) $sira = 1 + (int)deger('SELECT MAX(sira) FROM videolar WHERE kanal_id=?', [$kanal['id']]);
    $link = youtube_link(metin('link', 300), false);
    $v = [$kanal['id'], $sira, metin('baslik', 200, true, 'Başlık'), metin('aciklama', 5000), metin('etiketler', 500), $link, $durum, $tarih ?: null, metin('notlar', 5000)];
    if ($id) {
        sorgu('UPDATE videolar SET kanal_id=?,sira=?,baslik=?,aciklama=?,etiketler=?,link=?,durum=?,yayin_tarihi=?,notlar=?,oto_hata=\'\' WHERE id=?', [...$v, $id]);
    } else {
        sorgu('INSERT INTO videolar (kanal_id,sira,baslik,aciklama,etiketler,link,durum,yayin_tarihi,notlar) VALUES (?,?,?,?,?,?,?,?,?)', $v);
        $id = (int)db()->lastInsertId();
    }
    $seri = (int)($_POST['seri_id'] ?? 0);
    $seri = $seri && deger('SELECT 1 FROM seriler WHERE id=? AND kanal_id=?', [$seri, $kanal['id']]) ? $seri : null;
    $bolum = (int)($_POST['bolum'] ?? 0);
    if (isset($_POST['seri_id']) || ($eski && $eski['kanal_id'] !== $kanal['id'])) seri_ata(satir('SELECT * FROM videolar WHERE id=?', [$id]), $seri, $seri ? ($bolum > 0 && $bolum < 10000 ? $bolum : sonraki_bolum($seri)) : null);
    if ($eski) secenek_baslik_esle($id);
    if ($link !== ($eski['link'] ?? '')) {
        sorgu('UPDATE videolar SET izlenme=NULL, begeni=NULL, yorum=NULL, yayin_an=NULL, ilk_hafta=NULL, gelir_usd=NULL, gelir_tl=NULL, seri_oge=\'\', dk=NULL, ort_sure=NULL, ort_yuzde=NULL WHERE id=?', [$id]);
        sorgu('UPDATE kanallar SET yt_zaman=NULL WHERE id=?', [$kanal['id']]);
    }
    json(['tamam' => true, 'id' => $id, 'sira' => $sira]);
}
function i_video_sil(): void
{
    $v = videom((int)($_POST['id'] ?? 0));
    if ($y = yt_video_id($v['link'])) sorgu('INSERT IGNORE INTO yt_atla (kanal_id,yt) VALUES (?,?)', [$v['kanal_id'], $y]);
    $v['ek_kapak'] = ek_kapaklar($v['id']);
    sorgu('DELETE FROM videolar WHERE id=?', [$v['id']]);
    video_dosyalarini_sil($v);
    git('index.php?s=kanal&id=' . $v['kanal_id'], 'Video silindi.');
}

function gelen_dosya(): string
{
    $d = $_FILES['d'] ?? null;
    if (!is_array($d) || ($d['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($d['tmp_name'])) throw new Hata('Dosya sunucuya eksik ulaştı.', 503);
    return $d['tmp_name'];
}
function kapak_koy(array $v, string $dosya): string
{
    $ad = kapak_kopya($dosya);
    sorgu('UPDATE videolar SET kapak=? WHERE id=?', [$ad, $v['id']]);
    if ($v['kapak'] && is_file(depo('kapak/' . $v['kapak']))) unlink(depo('kapak/' . $v['kapak']));
    return $ad;
}
function kapak_kopya(string $dosya): string
{
    $ad = bin2hex(random_bytes(16)) . '.jpg';
    if (!copy($dosya, depo('kapak/' . $ad))) throw new Hata('Kapak kaydedilemedi, sunucuda yer kalmamış olabilir.');
    return $ad;
}
/** Dışarıdan gelen görseli denetler, en çok 1280 piksel genişliğinde JPEG yapar. */
function kapak_isle(array $v, string $dosya): void
{
    $ad = kapak_dosyala($dosya);
    sorgu('UPDATE videolar SET kapak=? WHERE id=?', [$ad, $v['id']]);
    if ($v['kapak'] && is_file(depo('kapak/' . $v['kapak']))) unlink(depo('kapak/' . $v['kapak']));
}
function kapak_dosyala(string $dosya): string
{
    $b = filesize($dosya) <= 15728640 ? @getimagesize($dosya) : false;
    if (!$b || !in_array($b[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $b[0] < 100 || $b[1] < 100) throw new Hata('Kapak görseli okunamadı. JPG, PNG ya da WEBP olmalı ve 15 MB sınırını aşmamalı.');
    if ($b[0] * $b[1] > 26000000) throw new Hata('Kapak görseli çok büyük. 1280x720 hazırla.');
    if (!function_exists('imagecreatefromstring')) {
        if ($b[2] !== IMAGETYPE_JPEG || filesize($dosya) > 2000000) throw new Hata('Kapağı 1280x720 JPG olarak ve 2 MB altında gönder.');
        return kapak_kopya($dosya);
    }
    $g = @imagecreatefromstring((string)file_get_contents($dosya)) ?: throw new Hata('Kapak görseli okunamadı.');
    $en = min(1280, $b[0]);
    $boy = max(1, (int)round($b[1] * $en / $b[0]));
    $y = imagecreatetruecolor($en, $boy);
    imagefill($y, 0, 0, imagecolorallocate($y, 255, 255, 255));
    imagecopyresampled($y, $g, 0, 0, 0, 0, $en, $boy, $b[0], $b[1]);
    $f = tempnam(sys_get_temp_dir(), 'kap');
    try {
        for ($k = 90; $k >= 50; $k -= 10) { imagejpeg($y, $f, $k); clearstatcache(); if (filesize($f) <= 2000000) break; }
        return kapak_kopya($f);
    } finally { @unlink($f); }
}
/** Tarayıcı görseli önceden 1280 piksele küçültüp JPEG yapar. */
function i_kapak(): void
{
    $v = videom_ekip((int)($_GET['id'] ?? 0));
    if (isset($_GET['oto']) && $v['kapak']) json(['tamam' => true]);
    $g = gelen_dosya();
    $b = filesize($g) <= 3145728 ? @getimagesize($g) : false;
    if (!$b || $b[2] !== IMAGETYPE_JPEG || $b[0] > 4000 || $b[1] > 4000) throw new Hata('Kapak görseli okunamadı.');
    $ad = kapak_koy($v, $g);
    json(['tamam' => true, 'url' => 'index.php?s=medya&t=kapak&id=' . $v['id'] . '&v=' . substr($ad, 0, 8)]);
}

function i_yukle_basla(): void
{
    json(['tamam' => true] + yukle_basla(videom_ekip((int)($_POST['id'] ?? 0)), metin('dosya_adi', 255, true, 'Dosya adı'), (int)($_POST['boyut'] ?? 0), metin('iz', 64)));
}
/** Yüklemeyi başlatır ya da aynı dosya seçildiyse kaldığı yeri döner. */
function yukle_basla(array $v, string $ad, int $boyut, string $iz): array
{
    $ad = mb_substr(basename(str_replace('\\', '/', $ad)), -255);
    if (!isset(UZANTILAR[strtolower(pathinfo($ad, PATHINFO_EXTENSION))])) throw new Hata('Bu dosya türü desteklenmiyor. MP4, MOV, MKV, WEBM ya da AVI seç.');
    if ($boyut < 1) throw new Hata('Dosya boş görünüyor.');

    $yol = depo('yarim/' . $v['id'] . '.part');
    $devam = $v['yuk_boyut'] === $boyut && $v['yuk_ad'] === $ad && $v['yuk_iz'] === $iz && is_file($yol);
    if (!$devam) {
        $kota = (int)deger('SELECT kota_gb FROM kullanicilar WHERE id=?', [$v['kullanici_id']]); // Yardımcının yüklediği, kanal sahibinin yerinden düşer
        $dolu = kullanim($v['kullanici_id']) - $v['yuk_boyut'];
        if ($kota > 0 && $dolu + $boyut > $kota * GB) {
            throw new Hata('Depolama kotan yetmiyor: ' . boyut(max(0, $kota * GB - $dolu)) . ' yerin var, dosya ' . boyut($boyut) . '.');
        }
        $bos = @disk_free_space(depo());
        if ($bos !== false && $bos < $boyut + 0.2 * GB) throw new Hata('Sunucuda bu dosya için yeterli yer yok.');
        if (@file_put_contents($yol, '') === false) throw new Hata('Depo klasörüne yazılamıyor.');
        sorgu('UPDATE videolar SET yuk_ad=?, yuk_boyut=?, yuk_iz=? WHERE id=?', [$ad, $boyut, $iz, $v['id']]);
    }
    sorgu('DELETE FROM uzak_al WHERE video_id=?', [$v['id']]); // Yeni yükleme, linkten süren indirmenin yerine geçer
    return ['konum' => $devam ? filesize($yol) : 0, 'parca' => parca_boyutu()];
}

/** Gelen parçayı dosyanın sonuna ekler, yeni boyutu döner. İstenen konum tutmazsa doğrusunu 409 ile bildirir. */
function parca_ekle(string $yol, int $toplam, int $istenen): int
{
    clearstatcache();
    $gelen = gelen_dosya();
    $uzunluk = filesize($gelen);
    $f = fopen($yol, 'r+b');
    if (!$f || !flock($f, LOCK_EX)) throw new Hata('Depoya yazılamıyor.');
    fseek($f, 0, SEEK_END);
    $konum = ftell($f);
    if ($istenen !== $konum) json(['tamam' => false, 'konum' => $konum], 409);
    if ($uzunluk < 1 || $konum + $uzunluk > $toplam) throw new Hata('Parça boyutu geçerli değil.');

    $g = fopen($gelen, 'rb');
    $yazilan = @stream_copy_to_stream($g, $f);
    if (!fflush($f) || $yazilan !== $uzunluk) {
        // Yarım yazılan parça geri alınır; dosya hep sağlam bir noktada kalır.
        ftruncate($f, $konum);
        throw new Hata('Parça yazılamadı, sunucuda yer kalmamış olabilir.', 507);
    }
    $konum += $yazilan;
    fclose($f);
    return $konum;
}
/** Tek parça ekler. Konum sunucudakiyle tutmazsa doğru konumu döner. */
function i_yukle_parca(): void
{
    $v = videom_ekip((int)($_GET['id'] ?? 0));
    session_write_close();
    ignore_user_abort(true);
    set_time_limit(300);
    $yol = depo('yarim/' . $v['id'] . '.part');
    if (!$v['yuk_boyut'] || !is_file($yol)) throw new Hata('Yükleme bulunamadı. Dosyayı yeniden seç.');
    $konum = parca_ekle($yol, $v['yuk_boyut'], (int)($_GET['konum'] ?? -1));
    if ($konum === $v['yuk_boyut']) {
        yukle_bitir($v, $yol, (int)($_GET['sure'] ?? 0));
        if ($v['kullanici_id'] !== ben()['id']) bildir($v['kullanici_id'], 'ekipfilm-' . $v['id'] . '-' . time(), $v['kanal_ad'] . ': ' . ben()['ad'] . ' film yükledi', '“' . $v['baslik'] . '” yüklendi. Bakıp yayına hazır yapabilirsin.', 'index.php?s=video&id=' . $v['id']);
        json(['tamam' => true, 'konum' => $konum, 'bitti' => true]);
    }
    json(['tamam' => true, 'konum' => $konum]);
}
function yukle_bitir(array $v, string $yol, int $sure = 0): void
{
    // Diskte ne film adı ne de dosya türü görünür.
    $ad = bin2hex(random_bytes(24)) . '.dat';
    if (!rename($yol, depo('video/' . $ad))) throw new Hata('Dosya depoya taşınamadı.');
    sorgu("UPDATE videolar SET dosya=?, dosya_adi=yuk_ad, dosya_silindi=NULL, boyut=yuk_boyut, sure=?, yuk_ad='', yuk_boyut=0, yuk_iz='' WHERE id=?", [$ad, max(0, min(864000, $sure)) ?: null, $v['id']]);
    if ($v['dosya'] && is_file(depo('video/' . $v['dosya']))) unlink(depo('video/' . $v['dosya']));
}
function i_yukle_iptal(): void
{
    $v = videom_ekip((int)($_POST['id'] ?? 0));
    $yol = depo('yarim/' . $v['id'] . '.part');
    if (is_file($yol)) unlink($yol);
    sorgu("UPDATE videolar SET yuk_ad='', yuk_boyut=0, yuk_iz='' WHERE id=?", [$v['id']]);
    json(['tamam' => true]);
}
