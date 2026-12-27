<?php
// İki aşamalı giriş: doğrulama uygulaması (TOTP), Telegram kodu ve yedek kodlar.
declare(strict_types=1);

const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
const TG_HARF = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

function b32_yaz(string $v): string { $b = ''; foreach (str_split($v) as $c) $b .= sprintf('%08b', ord($c)); return implode('', array_map(fn($p) => B32[bindec(str_pad($p, 5, '0'))], str_split($b, 5))); }
function b32_oku(string $v): string { $b = ''; foreach (str_split($v) as $c) $b .= sprintf('%05b', strpos(B32, $c)); return implode('', array_map(fn($p) => chr(bindec($p)), array_filter(str_split($b, 8), fn($p) => strlen($p) === 8))); }
function totp(string $sir, int $adim): string
{
    $h = hash_hmac('sha1', pack('J', $adim), b32_oku($sir), true);
    $o = ord($h[19]) & 15;
    return str_pad((string)((unpack('N', substr($h, $o, 4))[1] & 0x7fffffff) % 1000000), 6, '0', STR_PAD_LEFT);
}
/** Kod doğruysa ait olduğu 30 saniyelik adımı döner; saat farkı için bir önceki ve sonraki adım da kabul edilir. */
function totp_bul(string $sir, string $kod, int $sonra = 0): ?int
{
    $s = null;
    for ($a = intdiv(time(), 30) - 1, $i = 0; $i < 3; $i++, $a++) if (hash_equals(totp($sir, $a), $kod) && $a > $sonra) $s = $a;
    return $s;
}
function kod_oku(): string { $k = $_POST['kod'] ?? ''; return is_string($k) ? strtoupper(preg_replace('/[\s\-]/', '', $k)) : ''; }

function iki_var(array $k): bool { return $k['iki_sir'] !== '' || ($k['tg_id'] !== '' && tg_acik()); }
/** Kullanıcı doğrulamayı kurmadan panele giremez mi? */
function iki_eksik(): bool { return sistem('iki_zorunlu', '1') === '1' && !iki_var(ben()); }

function kod_siniri(int $kid): void
{
    if (deger("SELECT COUNT(*) FROM denemeler WHERE ip=? AND tur='kod' AND zaman > NOW() - INTERVAL 15 MINUTE", ["u$kid"]) >= 8) throw new Hata('Çok fazla yanlış kod girildi. 15 dakika sonra tekrar dene.');
}
/** Şifre doğru girildi; doğrulama varsa oturum açılmaz, kod istenir. */
function giris_ikinci(array $k): never
{
    if (!iki_var($k)) { giris_yap($k); git('index.php'); }
    session_regenerate_id(true);
    unset($_SESSION['kid'], $_SESSION['iz']);
    $_SESSION['iki'] = ['kid' => $k['id'], 'iz' => sifre_izi($k['sifre']), 'zaman' => time()];
    if ($k['iki_sir'] === '') try { tg_kod_yolla($k); } catch (Hata $e) { $_SESSION['hata'] = $e->getMessage() . ' Yedek kodlarından birini kullanabilirsin.'; }
    git('index.php');
}
function iki_bekleyen(): ?array
{
    $b = $_SESSION['iki'] ?? null;
    if (!$b) return null;
    $k = time() - $b['zaman'] < 900 ? satir('SELECT * FROM kullanicilar WHERE id=? AND aktif=1', [$b['kid']]) : null;
    if ($k && hash_equals(sifre_izi($k['sifre']), $b['iz'])) return $k;
    unset($_SESSION['iki']);
    return null;
}
function tg_kod_yolla(array $k): void
{
    if ($k['tg_id'] === '' || !tg_acik()) throw new Hata('Telegram bağlı değil.');
    if (time() - ($_SESSION['iki']['kod_zaman'] ?? 0) < 45) throw new Hata('Kod az önce gönderildi. 45 saniye bekleyip tekrar iste.');
    // Şifreyi bilen biri başkasının Telegram'ına kod yağdıramasın.
    if (deger("SELECT COUNT(*) FROM denemeler WHERE ip=? AND tur='kodyolla' AND zaman > NOW() - INTERVAL 15 MINUTE", ["u{$k['id']}"]) >= 6) throw new Hata('Çok fazla kod istendi. 15 dakika sonra tekrar dene.');
    sorgu("INSERT INTO denemeler (ip,tur) VALUES (?,'kodyolla')", ["u{$k['id']}"]);
    $kod = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    tg_yaz($k['tg_id'], "Giriş kodun: $kod\n\n5 dakika geçerli. Bu girişi sen yapmıyorsan şifreni değiştir ve kodu kimseye verme.");
    $_SESSION['iki']['kod'] = hash('sha256', $kod);
    $_SESSION['iki']['kod_zaman'] = time();
}
function i_iki_yolla(): never
{
    $k = iki_bekleyen() ?? throw new Hata('Girişin zaman aşımına uğradı. Tekrar giriş yap.');
    tg_kod_yolla($k);
    git('index.php', 'Kod Telegram\'ına gönderildi.');
}
function i_iki_giris(): never
{
    $k = iki_bekleyen() ?? throw new Hata('Girişin zaman aşımına uğradı. Tekrar giriş yap.');
    iki_dogrula($k);
    unset($_SESSION['iki']);
    giris_yap($k);
    git('index.php');
}
/** Bekleyen girişin kodunu denetler; yanlışsa hata verir. */
function iki_dogrula(array $k): void
{
    kod_siniri($k['id']);
    $kod = kod_oku();
    $tamam = false;
    if (preg_match('/^\d{6}$/', $kod)) {
        $b = $_SESSION['iki'];
        if (isset($b['kod']) && time() - $b['kod_zaman'] < 300 && hash_equals($b['kod'], hash('sha256', $kod))) $tamam = true;
        elseif ($k['iki_sir'] !== '' && ($a = totp_bul(sir_ac($k['iki_sir']), $kod, (int)$k['iki_son'])) !== null)
            // Aynı kod ikinci kez kullanılamaz.
            $tamam = sorgu('UPDATE kullanicilar SET iki_son=? WHERE id=? AND iki_son<?', [$a, $k['id'], $a])->rowCount() === 1;
    } elseif (strlen($kod) === 10 && $k['iki_yedek']) {
        $l = json_decode($k['iki_yedek'], true);
        $i = array_search(hash('sha256', $kod), $l, true);
        if ($i !== false) {
            unset($l[$i]);
            $tamam = sorgu('UPDATE kullanicilar SET iki_yedek=? WHERE id=? AND iki_yedek=?', [json_encode(array_values($l)), $k['id'], $k['iki_yedek']])->rowCount() === 1;
            if ($tamam) $_SESSION['mesaj'] = 'Yedek kodla girdin. ' . count($l) . ' yedek kodun kaldı.';
        }
    }
    if (!$tamam) { sorgu("INSERT INTO denemeler (ip,tur) VALUES (?,'kod')", ["u{$k['id']}"]); throw new Hata('Kod yanlış ya da süresi dolmuş.'); }
}
function i_iki_vazgec(): never { unset($_SESSION['iki']); git('index.php'); }

/** Kurulu doğrulamayı değiştirmek için şifre istenir. */
function sifre_iste(): void
{
    if (!iki_var(ben())) return;
    deneme_siniri('sifre', 8);
    if (!is_string($_POST['sifre'] ?? null) || !password_verify($_POST['sifre'], ben()['sifre'])) { deneme_yaz('sifre'); throw new Hata('Şifren yanlış.'); }
}
function i_iki_basla(): never { sifre_iste(); $_SESSION['iki_kur'] = b32_yaz(random_bytes(20)); git('index.php?s=dogrulama'); }
function i_iki_kur(): never
{
    $sir = $_SESSION['iki_kur'] ?? throw new Hata('Kurulum yarım kalmış. Yeniden başla.');
    kod_siniri(ben()['id']);
    $a = totp_bul($sir, kod_oku());
    if ($a === null) { sorgu("INSERT INTO denemeler (ip,tur) VALUES (?,'kod')", ['u' . ben()['id']]); throw new Hata('Kod tutmadı. Uygulamadaki son kodu yaz, telefonunun saati de otomatik olsun.'); }
    sorgu('UPDATE kullanicilar SET iki_sir=?, iki_son=?, iki_yedek=NULL WHERE id=?', [sir_kapat($sir), $a, ben()['id']]);
    unset($_SESSION['iki_kur']);
    git('index.php?s=yedek');
}
function i_yedek_yenile(): never { sifre_iste(); sorgu('UPDATE kullanicilar SET iki_yedek=NULL WHERE id=?', [ben()['id']]); git('index.php?s=yedek'); }
function i_iki_sifirla(): never
{
    $id = (int)($_POST['id'] ?? 0);
    if ($id === ben()['id']) throw new Hata('Kendi doğrulamanı Hesabım sayfasından değiştir.');
    sorgu("UPDATE kullanicilar SET iki_sir='', iki_yedek=NULL, tg_id='' WHERE id=?", [$id]);
    git('index.php?s=kullanicilar', 'Doğrulama sıfırlandı. Kullanıcı ilk girişinde yeniden kuracak.');
}
function i_guvenlik_ayar(): never { sistem_yaz('iki_zorunlu', isset($_POST['iki_zorunlu']) ? '1' : '0'); git('index.php?s=kullanicilar', 'Güvenlik ayarı kaydedildi.'); }

function i_tg_anahtar(): never
{
    // Az önce tam doğrulamayla giren ve henüz Telegram'ı olmayan üyeden şifre yeniden istenmez.
    if (ben()['tg_id'] !== '' || time() - ($_SESSION['giris_an'] ?? 0) > 1800) sifre_iste();
    if (!tg_acik()) throw new Hata('Telegram botu henüz kurulmamış.');
    $a = '';
    for ($i = 0; $i < 10; $i++) $a .= TG_HARF[random_int(0, 31)];
    sorgu('DELETE FROM tg_anahtar WHERE kullanici_id=? OR son<?', [ben()['id'], date('Y-m-d H:i:s')]);
    sorgu('INSERT INTO tg_anahtar (anahtar,kullanici_id,son) VALUES (?,?,?)', [hash('sha256', $a), ben()['id'], date('Y-m-d H:i:s', time() + 900)]);
    $_SESSION['tg_anahtar'] = ['a' => $a, 'son' => time() + 900, 'eski' => ben()['tg_id'], 'kur' => isset($_POST['kur'])];
    git('index.php?s=telegram');
}
function i_tg_durum(): never { json(['tamam' => true, 'bagli' => ben()['tg_id'] !== '' && !deger('SELECT COUNT(*) FROM tg_anahtar WHERE kullanici_id=?', [ben()['id']])]); }
function i_tg_ayir(): never
{
    sifre_iste();
    if (ben()['iki_sir'] === '' && sistem('iki_zorunlu', '1') === '1') throw new Hata('Girişin Telegram\'a bağlı. Önce doğrulama uygulamasını kur, sonra bağlantıyı kaldır.');
    sorgu("UPDATE kullanicilar SET tg_id='' WHERE id=?", [ben()['id']]);
    git('index.php?s=hesap', 'Telegram bağlantısı kaldırıldı.');
}

/* ---------- Ekranlar ---------- */

function kapi_modu(): void { $GLOBALS['KAPI'] = true; }
function cikis_satiri(): void { ?><form method="post"><?= csrf() ?><button class="yalin" name="islem" value="cikis">Çıkış yap</button></form><?php }
function s_iki_giris(array $k): void
{
    $tg = $k['tg_id'] !== '' && tg_acik();
    kapi_ust('Kodu gir', $k['iki_sir'] !== '' ? 'Doğrulama uygulamasındaki 6 haneli kodu yaz.' : 'Telegram\'ına gelen 6 haneli kodu yaz.'); ?>
  <form method="post" action="index.php" class="form"><?= csrf() ?>
    <label>Kod<input name="kod" class="kod" inputmode="text" autocomplete="one-time-code" maxlength="14" required autofocus><small>Telefonun yanında değilse yedek kodlarından birini yazabilirsin</small></label>
    <button class="ana" name="islem" value="iki_giris">Giriş yap</button>
  </form>
  <?php if ($tg): ?><form method="post" action="index.php" class="form"><?= csrf() ?><button name="islem" value="iki_yolla"><?= isset($_SESSION['iki']['kod']) ? 'Kodu Telegram\'a yeniden gönder' : 'Kodu Telegram\'a gönder' ?></button></form><?php endif ?>
</div>
<form method="post"><?= csrf() ?><button class="yalin" name="islem" value="iki_vazgec">Başka hesapla gir</button></form>
<?php alt();
}
/** Doğrulaması olmayan kullanıcının gördüğü seçim ekranı. */
function s_iki_sec(): void
{
    kapi_modu();
    kapi_ust('Hesabını koruyalım', 'Girişte şifrenin yanında bir kod daha istenecek. Kod nereden gelsin?'); ?>
  <form method="post" class="form"><?= csrf() ?>
    <button class="ana" name="islem" value="iki_basla">Doğrulama uygulaması kullan</button>
    <?php if (tg_acik()): ?><button name="islem" value="tg_anahtar">Telegram kullan</button><?php endif ?>
    <p class="soluk">Uygulama olarak Google Authenticator ya da Microsoft Authenticator olur. İkisi de ücretsiz.</p>
  </form>
</div>
<?php cikis_satiri(); alt();
}
function s_dogrulama(): void
{
    if (empty($_SESSION['iki_kur'])) git('index.php?s=hesap');
    $sir = $_SESSION['iki_kur'];
    $ad = rawurlencode(ayar('site_adi'));
    kapi_modu();
    kapi_ust('Uygulamayı bağla', 'Doğrulama uygulamasında + işaretine bas ve bu kareyi okut.'); ?>
  <div class="qr" data-qr="<?= h("otpauth://totp/$ad:" . rawurlencode(ben()['eposta']) . "?secret=$sir&issuer=$ad") ?>"></div>
  <details><summary>Kareyi okutamıyorum</summary><p>Uygulamada "Kurulum anahtarı gir"i seçip bunu yaz:</p><code class="sir"><?= h(trim(chunk_split($sir, 4, ' '))) ?></code></details>
  <form method="post" class="form"><?= csrf() ?>
    <label>Uygulamada çıkan 6 haneli kod<input name="kod" class="kod" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus></label>
    <button class="ana" name="islem" value="iki_kur">Onayla</button>
  </form>
</div>
<?php iki_var(ben()) ? print('<p class="soluk"><a href="index.php?s=hesap">Vazgeç</a></p>') : print('<p class="soluk"><a href="index.php">Başka yol seç</a></p>'); alt();
}
function s_telegram(): void
{
    $t = $_SESSION['tg_anahtar'] ?? null;
    if (!$t || $t['son'] < time()) git('index.php?s=hesap');
    $yaz = substr($t['a'], 0, 5) . '-' . substr($t['a'], 5);
    kapi_modu();
    kapi_ust('Telegram\'ı bağla', 'Düğmeye bas, açılan sohbette Başlat\'a dokun.'); ?>
  <div class="form" data-tg-bekle="<?= !empty($t['kur']) ? 'index.php?s=kur&adim=bitti' : 'index.php?s=hesap' ?>">
    <a class="dugme ana" href="https://t.me/<?= h(sistem('tg_ad')) ?>?start=<?= h($t['a']) ?>" target="_blank" rel="noopener">@<?= h(sistem('tg_ad')) ?> botunu aç</a>
    <p class="soluk">Ya da Telegram'da @<?= h(sistem('tg_ad')) ?> botuna bu anahtarı yaz:</p>
    <code class="sir"><?= h($yaz) ?></code>
    <p class="soluk" role="status">Bağlanınca bu sayfa kendiliğinden devam eder. Anahtar 15 dakika geçerli, kimseye verme.</p>
  </div>
</div>
<p class="soluk"><a href="index.php">Vazgeç</a></p>
<?php alt();
}
/** Yedek kodlar yalnızca bir kez gösterilir; veritabanında özetleri durur. */
function s_yedek(): void
{
    if (ben()['iki_yedek'] !== null || !iki_var(ben())) git('index.php');
    $l = [];
    for ($i = 0; $i < 8; $i++) { $k = ''; for ($j = 0; $j < 10; $j++) $k .= TG_HARF[random_int(0, 31)]; $l[] = $k; }
    sorgu('UPDATE kullanicilar SET iki_yedek=? WHERE id=?', [json_encode(array_map(fn($k) => hash('sha256', $k), $l)), ben()['id']]);
    unset($_SESSION['tg_anahtar']);
    $l = array_map(fn($k) => substr($k, 0, 5) . '-' . substr($k, 5), $l);
    kapi_modu();
    kapi_ust('Yedek kodlarını sakla', 'Telefonun kaybolursa bu kodlarla girersin. Her biri bir kez çalışır ve bir daha gösterilmez.'); ?>
  <ul class="yedekler"><?php foreach ($l as $k) echo '<li><code>' . $k . '</code></li>' ?></ul>
  <div class="form"><button type="button" data-kopya="<?= h(implode("\n", $l)) ?>">Hepsini kopyala</button><a class="dugme ana" href="index.php">Kaydettim, devam et</a></div>
</div>
<?php alt();
}
/** Hesabım sayfasındaki bölümler */
function hesap_guvenlik(array $k): void
{
    $kalan = count(json_decode($k['iki_yedek'] ?? '[]', true) ?: []);
    $sifre = iki_var($k); ?>
<section class="panel form ic dar" id="guvenlik"><h2>Giriş doğrulaması</h2>
  <div class="dosya-satir"><p><b>Doğrulama uygulaması</b><small><?= $k['iki_sir'] !== '' ? 'Kurulu' : 'Kurulu değil' ?></small></p><button type="button" data-ac="d-iki"><?= $k['iki_sir'] !== '' ? 'Telefonu değiştir' : 'Kur' ?></button></div>
  <?php if (tg_acik()): ?><div class="dosya-satir"><p><b>Telegram</b><small><?= $k['tg_id'] !== '' ? 'Bağlı, bildirim ve giriş kodu alır' : 'Bağlı değil' ?></small></p><button type="button" data-ac="<?= $k['tg_id'] !== '' ? 'd-ayir' : 'd-tg' ?>"><?= $k['tg_id'] !== '' ? 'Bağlantıyı kaldır' : 'Bağla' ?></button></div><?php endif ?>
  <?php if ($sifre): ?><div class="dosya-satir"><p><b>Yedek kodlar</b><small><?= $kalan ?> kod kaldı</small></p><button type="button" data-ac="d-yedek">Yenilerini üret</button></div><?php endif ?>
</section>
<form method="post" class="panel form ic dar" id="bildirim"><?= csrf() ?><h2>Bildirimler nereye gelsin?</h2>
  <label class="onay"><input type="checkbox" name="posta" <?= $k['bildirim_posta'] ? 'checked' : '' ?>> E-posta, <?= h($k['eposta']) ?></label>
  <label class="onay"><input type="checkbox" name="tg" <?= $k['bildirim_tg'] ? 'checked' : '' ?>> Telegram<?= $k['tg_id'] === '' ? ', bağladıktan sonra' : '' ?></label>
  <div class="dugmeler sag"><button class="ana" name="islem" value="bildirim_ayar">Kaydet</button></div></form>
<?php foreach ([['d-iki', 'Doğrulama uygulaması', 'Yeni telefonu bağlayınca eskisi çalışmaz.', 'iki_basla', 'Devam et'], ['d-tg', 'Telegram\'ı bağla', 'Sana özel bir anahtar üretilecek.', 'tg_anahtar', 'Anahtar üret'], ['d-ayir', 'Telegram bağlantısını kaldır', 'Bildirimler ve giriş kodları Telegram\'a gelmez.', 'tg_ayir', 'Bağlantıyı kaldır'], ['d-yedek', 'Yeni yedek kodlar', 'Eski kodların hepsi geçersiz olur.', 'yedek_yenile', 'Yenilerini üret']] as [$id, $ad, $metin, $islem, $dugme]): ?>
<dialog id="<?= $id ?>"><form method="post" class="form"><?= csrf() ?><div><h2><?= $ad ?></h2><p class="soluk"><?= $metin ?></p></div>
  <?php if ($sifre): ?><label>Şifren<input type="password" name="sifre" autocomplete="current-password" required></label><?php endif ?>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="<?= $islem ?>"><?= $dugme ?></button></div></form></dialog>
<?php endforeach;
}
function yonetim_iletisim(): void
{ ?>
<div class="ayarlar">
<form method="post" class="panel form ic" id="telegram" autocomplete="off"><?= csrf() ?><h2>Telegram botu <?= tg_acik() ? '<span class="rozet yayinda">@' . h(sistem('tg_ad')) . '</span>' : '' ?></h2>
  <p class="soluk">Telegram'da <a href="https://t.me/BotFather" target="_blank" rel="noopener">@BotFather</a>'a <b>/newbot</b> yaz. Bota bir ad, sonra <b>bot</b> ile biten bir kullanıcı adı ver. Sana uzun bir anahtar verecek, onu buraya yapıştır.</p>
  <label>Bot anahtarı<input type="password" name="tg_token" maxlength="120" autocomplete="new-password" placeholder="<?= tg_acik() ? 'Kayıtlı, değiştirmek için yenisini yapıştır' : '123456789:AA...' ?>" required><small>Şifreli saklanır. Kimseyle paylaşma.</small></label>
  <div class="dugmeler sag"><button class="ana" name="islem" value="telegram">Botu bağla</button></div></form>
<form method="post" class="panel form ic" id="eposta" autocomplete="off"><?= csrf() ?><h2>E-posta gönderimi <?= posta_acik() ? '<span class="rozet yayinda">Kurulu</span>' : '' ?></h2>
  <p class="soluk">cPanel'de E-posta Hesapları'ndan bir adres aç ve bilgilerini buraya gir.</p>
  <div class="ikili"><label>Sunucu<input name="smtp_sunucu" value="<?= h(sistem('smtp_sunucu')) ?>" placeholder="mail.ticaretmotoru.com" maxlength="190" required></label>
  <label>Kapı<select name="smtp_port"><option value="465">465</option><option value="587" <?= sistem('smtp_port') === '587' ? 'selected' : '' ?>>587</option></select></label></div>
  <label>E-posta adresi<input type="email" name="smtp_kullanici" value="<?= h(sistem('smtp_kullanici')) ?>" maxlength="190" autocomplete="off" required></label>
  <label>E-posta şifresi<input type="password" name="smtp_sifre" maxlength="200" autocomplete="new-password" placeholder="<?= sistem('smtp_sifre') !== '' ? 'Kayıtlı' : '' ?>"><small>Şifreli saklanır</small></label>
  <div class="dugmeler sag"><button class="ana" name="islem" value="posta_ayar">Kaydet ve dene</button></div></form>
<form method="post" class="panel form ic"><?= csrf() ?><h2>Giriş güvenliği</h2>
  <label class="onay"><input type="checkbox" name="iki_zorunlu" <?= sistem('iki_zorunlu', '1') === '1' ? 'checked' : '' ?>> Herkes giriş doğrulaması kursun</label>
  <p class="soluk">Kurmayan kullanıcı panele giremez. Telefonunu kaybeden olursa Kullanıcılar bölümünde Düzenle'den doğrulamasını sıfırla.</p>
  <div class="dugmeler sag"><button class="ana" name="islem" value="guvenlik_ayar">Kaydet</button></div></form>
<form method="post" class="panel form ic" id="yz" autocomplete="off"><?= csrf() ?><h2>Yapay zekâ <?= yz_acik() ? '<span class="rozet yayinda">Açık</span>' : '<span class="rozet taslak">İsteğe bağlı</span>' ?></h2>
  <p class="soluk">Yorumları okuyup her birine özel cevap taslağı yazar. Kullandıkça ücretli Claude API anahtarı gerekir, <a href="https://console.anthropic.com" target="_blank" rel="noopener">console.anthropic.com</a> adresinden alınır. Yorum metinleri bu hizmete gönderilir.</p>
  <label>Claude API anahtarı<input type="password" name="yz_anahtar" maxlength="250" autocomplete="new-password" placeholder="<?= yz_acik() ? 'Kayıtlı' : 'sk-ant-...' ?>"><small>Şifreli saklanır</small></label>
  <div class="dugmeler sag"><?php if (yz_acik()): ?><button name="kapat" value="1" formaction="index.php?islem=yz_ayar">Kapat</button><?php endif ?><button class="ana" name="islem" value="yz_ayar">Kaydet ve dene</button></div></form>
</div>
<?php }
