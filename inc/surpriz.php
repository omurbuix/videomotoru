<?php
// Sürpriz Kanal: sahibi şifresini girmeden kanalın hiçbir bilgisi panelde görünmez.
declare(strict_types=1);

const SURPRIZ = 'Sürpriz Kanal';
const SURPRIZ_SURE = 1800; // Dokunulmazsa bu kadar saniye sonra kendiliğinden kilitlenir
const SURPRIZ_TABLO = ['kanallar' => 'id', 'kanal_gun' => 'kanal_id', 'videolar' => 'kanal_id', 'yt_atla' => 'kanal_id', 'seriler' => 'kanal_id', 'kazanc_gun' => 'kanal_id', 'yorumlar' => 'kanal_id', 'kanal_analiz' => 'kanal_id', 'api_anahtar' => 'kanal_id', 'ekip' => 'kanal_id',
    'video_gun' => 'video_id', 'yt_gonderim' => 'video_id', 'video_analiz' => 'video_id', 'api_kayit' => 'video_id', 'uzak_al' => 'video_id', 'film_ceviri' => 'video_id', 'video_saat' => 'video_id', 'video_kapak' => 'video_id', 'film_veri' => 'video_id', 'kanal_istek' => 'kanal_id', 'film_secenek' => 'video_id', 'kapak_yaris' => 'video_id', 'film_not' => 'video_id', 'klipler' => 'video_id'];

/** Kilitli kanallar sorguların kaynağından çıkarılır; böylece tek tek sayfalara güvenmek gerekmez. */
function surpriz_sql(string $sql): string
{
    if (preg_match('/^\s*DELETE\b/i', $sql)) return $sql;
    $id = implode(',', array_map('intval', $GLOBALS['GIZLI']));
    return preg_replace_callback('/\b(FROM|JOIN)\s+(' . implode('|', array_keys(SURPRIZ_TABLO)) . ')\b(?:\s+(?:AS\s+)?(?!(?:WHERE|ORDER|GROUP|LIMIT|JOIN|LEFT|RIGHT|INNER|CROSS|ON|USING|SET|UNION|HAVING|FOR|AS)\b)([a-z_]\w*))?/i', function ($m) use ($id) {
        $s = SURPRIZ_TABLO[strtolower($m[2])];
        $k = $s === 'video_id' ? "SELECT id FROM videolar WHERE kanal_id IN ($id)" : $id;
        return "$m[1] (SELECT * FROM $m[2] WHERE $s IS NULL OR $s NOT IN ($k)) " . ($m[3] ?? $m[2]);
    }, $sql);
}
/** Süzgeçsiz okuma: yalnızca kilit ekranı ve maskeleme için. */
function surpriz_ham(callable $f): mixed
{
    $e = $GLOBALS['GIZLI'] ?? [];
    $GLOBALS['GIZLI'] = [];
    try { return $f(); } finally { $GLOBALS['GIZLI'] = $e; }
}
/** Her panel isteğinin başında çalışır. */
function surpriz_kur(): void
{
    $l = surpriz_ham(fn() => sorgu('SELECT id, kullanici_id FROM kanallar WHERE gizli=1')->fetchAll());
    $GLOBALS['GIZLI'] = array_map(fn($k) => (int)$k['id'], $l);
    $GLOBALS['SURPRIZ_ACIK'] = [];
    if (!$l || !ben()) return;
    $s = is_string($_GET['s'] ?? null) ? $_GET['s'] : '';
    foreach ($l as $k) {
        $id = (int)$k['id'];
        $son = $_SESSION['surpriz'][$id] ?? 0;
        if ((int)$k['kullanici_id'] !== (int)ben()['id'] || time() - $son > SURPRIZ_SURE) { unset($_SESSION['surpriz'][$id]); continue; }
        if (!in_array($s, ['canli', 'akis'], true)) $_SESSION['surpriz'][$id] = time(); // Kendiliğinden yenilenen kutular süreyi uzatmaz
        $GLOBALS['GIZLI'] = array_values(array_diff($GLOBALS['GIZLI'], [$id]));
        $GLOBALS['SURPRIZ_ACIK'][] = $id;
    }
}
/** Bu kişinin şu an kilitli duran kanalları. */
function surpriz_kilitli(): array
{
    if (empty($GLOBALS['GIZLI']) || !ben()) return [];
    $l = surpriz_ham(fn() => sorgu('SELECT id FROM kanallar WHERE gizli=1 AND kullanici_id=? ORDER BY id', [ben()['id']])->fetchAll(PDO::FETCH_COLUMN));
    return array_values(array_intersect(array_map('intval', $l), $GLOBALS['GIZLI']));
}
function surpriz_kanal(int $id): array
{
    return surpriz_ham(fn() => satir('SELECT * FROM kanallar WHERE id=? AND kullanici_id=? AND gizli=1', [$id, ben()['id']])) ?? throw new Hata('Kanal bulunamadı.');
}
/** Bildirim gizli bir kanaldan söz ediyorsa içeriğini örter. $hep: Telegram ve e-postada kilit açık olsa da örtülür. */
function surpriz_ort(array $b, int $kid, bool $hep = false): array
{
    static $bellek = [];
    $bellek[$kid] ??= surpriz_ham(fn() => array_map(fn($k) => $k + ['film' => sorgu('SELECT id, baslik FROM videolar WHERE kanal_id=?', [$k['id']])->fetchAll()], sorgu('SELECT id, ad FROM kanallar WHERE gizli=1 AND kullanici_id=?', [$kid])->fetchAll()));
    foreach ($bellek[$kid] as $k) {
        if (!$hep && !in_array((int)$k['id'], $GLOBALS['GIZLI'] ?? [], true)) continue;
        $yazi = $b['baslik'] . "\n" . $b['metin'];
        parse_str((string)parse_url($b['url'], PHP_URL_QUERY), $u);
        $var = ($k['ad'] !== '' && mb_stripos($yazi, $k['ad']) !== false) || (($u['s'] ?? '') === 'kanal' && (int)($u['id'] ?? 0) === (int)$k['id'])
            || (($u['s'] ?? '') === 'video' && in_array((int)($u['id'] ?? 0), array_map('intval', array_column($k['film'], 'id')), true));
        foreach ($k['film'] as $f) { if ($var) break; $var = mb_strlen($f['baslik']) >= 8 && mb_stripos($yazi, mb_substr($f['baslik'], 0, 25)) !== false; }
        if ($var) return ['baslik' => SURPRIZ, 'metin' => 'Bu kanalda yeni bir gelişme var. Görmek için kilidi aç.', 'url' => 'index.php?s=surpriz&id=' . $k['id']] + $b;
    }
    // Başkasının kanalı sonradan gizlendiyse eski paylaşım bildirimlerinde de adı kalmasın.
    static $yabanci = null;
    $yabanci ??= surpriz_ham(fn() => sorgu('SELECT id, ad, kullanici_id FROM kanallar WHERE gizli=1')->fetchAll());
    parse_str((string)parse_url($b['url'], PHP_URL_QUERY), $u);
    foreach ($yabanci as $k) if ((int)$k['kullanici_id'] !== $kid && (($k['ad'] !== '' && mb_stripos($b['baslik'] . "\n" . $b['metin'], $k['ad']) !== false) || (($u['s'] ?? '') === 'kanal' && (int)($u['id'] ?? 0) === (int)$k['id'])))
        return ['baslik' => 'Kanal artık görünmüyor', 'metin' => 'Bu bildirimin ait olduğu kanal kapatıldı.', 'url' => 'index.php'] + $b;
    return $b;
}

/* ---------- İşlemler ---------- */

function surpriz_sifre(): string
{
    $s = $_POST['yeni'] ?? '';
    if (!is_string($s) || mb_strlen($s) < 6 || strlen($s) > 72) throw new Hata('Kanal şifresi en az 6 karakter olmalı.');
    if ($s !== ($_POST['yeni2'] ?? '')) throw new Hata('İki şifre aynı değil.');
    return password_hash($s, PASSWORD_DEFAULT);
}
function i_surpriz_yap(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    if ($k['gizli']) throw new Hata('Bu kanal zaten gizli.');
    sorgu('UPDATE kanallar SET gizli=1, gizli_sifre=? WHERE id=?', [surpriz_sifre(), $k['id']]);
    unset($_SESSION['surpriz'][$k['id']]);
    git('index.php', 'Kanal gizlendi. Artık menüde ' . SURPRIZ . ' olarak duruyor.');
}
function i_surpriz_ac(): never
{
    $k = surpriz_kanal((int)($_POST['id'] ?? 0));
    $iz = 'u' . ben()['id'];
    if (deger("SELECT COUNT(*) FROM denemeler WHERE ip=? AND tur='surpriz' AND zaman > NOW() - INTERVAL 15 MINUTE", [$iz]) >= 6) throw new Hata('Çok fazla yanlış şifre girildi. 15 dakika sonra tekrar dene.');
    if (!is_string($_POST['kanal_sifre'] ?? null) || !password_verify($_POST['kanal_sifre'], $k['gizli_sifre'])) {
        sorgu("INSERT INTO denemeler (ip,tur) VALUES (?,'surpriz')", [$iz]);
        throw new Hata('Şifre yanlış.');
    }
    sorgu("DELETE FROM denemeler WHERE ip=? AND tur='surpriz'", [$iz]);
    if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
    $_SESSION['surpriz'][$k['id']] = time();
    git('index.php?s=kanal&id=' . $k['id']);
}
function i_surpriz_kilitle(): never { unset($_SESSION['surpriz']); git('index.php', SURPRIZ . ' kilitlendi.'); }
function i_surpriz_sifirla(): never
{
    $k = surpriz_kanal((int)($_POST['id'] ?? 0));
    $y = surpriz_sifre();
    deneme_siniri('sifre', 8);
    if (!is_string($_POST['sifre'] ?? null) || !password_verify($_POST['sifre'], ben()['sifre'])) { deneme_yaz('sifre'); throw new Hata('Panele giriş şifren yanlış.'); }
    sorgu('UPDATE kanallar SET gizli_sifre=? WHERE id=?', [$y, $k['id']]);
    unset($_SESSION['surpriz'][$k['id']]);
    git('index.php?s=surpriz&id=' . $k['id'], 'Yeni kanal şifren kaydedildi. Şimdi onunla gir.');
}
function i_surpriz_kaldir(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0)); // Kilitliyken bulunamaz
    sorgu("UPDATE kanallar SET gizli=0, gizli_sifre='' WHERE id=?", [$k['id']]);
    unset($_SESSION['surpriz'][$k['id']]);
    git('index.php?s=kanal&id=' . $k['id'], 'Kanal artık herkes gibi görünüyor.');
}

/* ---------- Ekran ---------- */

function surpriz_resim(): string { return '<span class="avatar surpriz-av" aria-hidden="true">' . ikon('kilit') . '</span>'; }
function s_surpriz(): void
{
    $k = surpriz_kanal((int)($_GET['id'] ?? 0));
    if (in_array((int)$k['id'], $GLOBALS['SURPRIZ_ACIK'], true)) git('index.php?s=kanal&id=' . $k['id']);
    ust(SURPRIZ, 'g' . $k['id']); ?>
<section class="panel surpriz"><div class="surpriz-kutu"><?= ikon('kilit') ?></div>
  <h1><?= SURPRIZ ?></h1><p class="soluk">Bu kanal kilitli. İçine girmek için kanal şifreni yaz.</p>
  <form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>">
    <label>Kanal şifresi<input type="password" name="kanal_sifre" autocomplete="off" required autofocus></label>
    <button class="ana" name="islem" value="surpriz_ac">Kilidi aç</button></form>
  <button type="button" class="surpriz-unut" data-ac="d-surpriz-unut">Kanal şifremi unuttum</button></section>
<dialog id="d-surpriz-unut"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>">
  <div><h2>Yeni kanal şifresi</h2><p class="soluk">Sen olduğunu anlamak için panele girdiğin şifreyi de istiyoruz.</p></div>
  <label>Panele giriş şifren<input type="password" name="sifre" autocomplete="off" required></label>
  <?php surpriz_alan() ?>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="surpriz_sifirla">Şifreyi değiştir</button></div></form></dialog>
<?php alt();
}
function surpriz_alan(): void { ?>
  <label>Yeni kanal şifresi<input type="password" name="yeni" minlength="6" maxlength="72" autocomplete="new-password" required></label>
  <label>Aynısını tekrar yaz<input type="password" name="yeni2" minlength="6" maxlength="72" autocomplete="new-password" required></label>
<?php }
/** Kanal sayfasının altındaki gizle düğmesi ve penceresi. */
function surpriz_dugme(array $k): void
{
    if ($k['gizli']): ?><form method="post" data-onay="Kanal gerçek adıyla yeniden görünecek ve şifre istemeyecek." data-onay-dugme="Gizlemeyi kaldır"><?= csrf() ?><input type="hidden" name="islem" value="surpriz_kaldir"><input type="hidden" name="id" value="<?= $k['id'] ?>"><button><?= ikon('goz') ?>Gizlemeyi kaldır</button></form>
<?php else: ?><button type="button" data-ac="d-surpriz"><?= ikon('kilit') ?>Kanalı gizle</button>
<dialog id="d-surpriz"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>">
  <div><h2>Sürpriz Kanal yap</h2><p class="soluk">Kanalın adı, resmi, filmleri, yorumları ve sayıları panelde görünmez. Menüde yalnızca “<?= SURPRIZ ?>” yazar ve girerken bu şifreyi ister.</p></div>
  <?php surpriz_alan() ?>
  <p class="soluk">Yöneticiler ve kanalın ekibi de göremez. Planlı gönderimler ve otomatik cevaplar çalışmaya devam eder.</p>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="surpriz_yap">Gizle</button></div></form></dialog>
<?php endif;
}
function surpriz_serit(): void
{
    if (empty($GLOBALS['SURPRIZ_ACIK'])) return; ?>
<form method="post" class="surpriz-serit"><?= csrf() ?><?= ikon('kilit') ?><p><b><?= SURPRIZ ?> şu an açık.</b> 30 dakika dokunmazsan kendiliğinden kilitlenir.</p><button name="islem" value="surpriz_kilitle">Şimdi kilitle</button></form>
<?php }
