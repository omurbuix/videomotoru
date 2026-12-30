<?php
// Film hazırlama: birden fazla başlık ve kapak, ön puan, üyelerin oyu, en yükseğin seçilmesi ve indirme paketi.
declare(strict_types=1);

const SECENEK_EN = 4;
/** Filmler panelden YouTube'a gönderilsin mi? Kapalıyken üyeler hazır paketi indirip kendileri yükler. */
function panelden_yayin(): bool { return sistem('panelden_yayin', '0') === '1'; }

/* ---------- Ön puan ---------- */

/** Kanalda iyi ya da kötü giden kelimeler: [kelime => kat]. */
function kelime_gucu(int $kanal, int $haric = 0): array
{
    static $b = [];
    if (isset($b[$kanal])) return $b[$kanal];
    $f = sorgu("SELECT baslik, izlenme FROM videolar WHERE kanal_id=? AND id<>? AND durum='yayinda' AND izlenme>0 ORDER BY id DESC LIMIT 200", [$kanal, $haric])->fetchAll();
    if (count($f) < 8) return $b[$kanal] = [];
    $orta = max(1, ortanca(array_column($f, 'izlenme')));
    $k = [];
    foreach ($f as $x) foreach (array_unique(kelimeler($x['baslik'])) as $w) $k[$w][] = $x['izlenme'] / $orta;
    $k = array_filter($k, fn($l) => count($l) >= 2 && count($l) < count($f) * .6);
    return $b[$kanal] = array_map('ortanca', $k);
}
function kelimeler(string $s): array
{
    return array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $s))), fn($w) => mb_strlen($w) >= 4 && !preg_match('/^\d+$/', $w)));
}
/** @return array{0:int,1:list<array{0:bool,1:string}>} */
function baslik_puani(string $b, int $kanal, int $film): array
{
    $n = mb_strlen($b);
    $p = 52;
    $l = [];
    $ek = function (int $x, string $m) use (&$p, &$l) { $p += $x; $l[] = [$x > 0, $m]; };
    if ($n > 100) $ek(-40, 'YouTube en fazla 100 harf kabul eder');
    elseif ($n > 75) $ek(-7, 'Uzun, telefonda sonu görünmez');
    elseif ($n >= 32) $ek(14, 'Uzunluğu iyi');
    elseif ($n >= 20) $ek(5, 'Biraz daha anlatabilirsin');
    else $ek(-8, 'Çok kısa, ne anlattığı belli değil');
    if (preg_match('/\?|\b(neden|nasıl|kim|gizli|sır|sırrı|kimse|asla|son|ilk|yasak|kayıp|gizemli|bulduk|why|how|who|secret|hidden|nobody|never|last|first|lost|truth|until|inside|behind)\b/iu', $b)) $ek(10, 'Merak uyandırıyor');
    else $ek(-3, 'Merak uyandıran bir soru ya da kelime ekle');
    if (preg_match('/\d/', $b)) $ek(4, 'Sayı var, göze çarpar');
    $guc = array_intersect_key(kelime_gucu($kanal, $film), array_flip(kelimeler($b)));
    if ($guc) {
        arsort($guc);
        $w = (string)array_key_first($guc);
        if ($guc[$w] >= 1.25) $ek(min(16, (int)round(($guc[$w] - 1) * 14)), "“{$w}” geçen filmlerin " . number_format($guc[$w], 1, ',', '.') . ' kat izlenmiş');
        $z = (string)array_key_last($guc);
        if ($guc[$z] <= .65) $ek(-6, "“{$z}” geçen filmlerin az izlenmiş");
    }
    $harf = preg_replace('/[^\p{L}]/u', '', $b);
    if (mb_strlen($harf) > 10 && mb_strlen(preg_replace('/[^\p{Lu}]/u', '', $b)) > mb_strlen($harf) * .6) $ek(-7, 'Tamamı büyük harf, bağırıyor gibi');
    if (substr_count($b, '!') > 1) $ek(-4, 'Ünlemi azalt');
    foreach (sorgu("SELECT baslik FROM videolar WHERE kanal_id=? AND id<>? ORDER BY id DESC LIMIT 150", [$kanal, $film])->fetchAll(PDO::FETCH_COLUMN) as $x) { similar_text(mb_strtolower($x), mb_strtolower($b), $y); if ($y > 86) { $ek(-12, 'Kanaldaki “' . mb_strimwidth($x, 0, 40, '…') . '” ile neredeyse aynı'); break; } }
    return [max(3, min(98, $p)), $l];
}
/** Görselin küçük hâlinden parlaklık, karşıtlık, renk ve sadelik ölçer. */
function kapak_olc(string $dosya): ?array
{
    $b = @getimagesize($dosya);
    if (!$b || !function_exists('imagecreatefromstring') || !($g = @imagecreatefromstring((string)file_get_contents($dosya)))) return null;
    $m = imagecreatetruecolor(64, 36);
    imagecopyresampled($m, $g, 0, 0, 0, 0, 64, 36, $b[0], $b[1]);
    $i = $rg = $yb = [];
    for ($y = 0; $y < 36; $y++) for ($x = 0; $x < 64; $x++) {
        $c = imagecolorat($m, $x, $y); $r = $c >> 16 & 255; $s = $c >> 8 & 255; $u = $c & 255;
        $i[$y][$x] = .299 * $r + .587 * $s + .114 * $u; $rg[] = $r - $s; $yb[] = ($r + $s) / 2 - $u;
    }
    $duz = array_merge(...$i);
    $ort = array_sum($duz) / count($duz);
    $sapma = function (array $a): float { $o = array_sum($a) / count($a); $t = 0; foreach ($a as $v) $t += ($v - $o) ** 2; return sqrt($t / count($a)); };
    $ken = 0;
    for ($y = 0; $y < 35; $y++) for ($x = 0; $x < 63; $x++) $ken += abs($i[$y][$x] - $i[$y][$x + 1]) + abs($i[$y][$x] - $i[$y + 1][$x]);
    $iz = [];
    for ($y = 0; $y < 4; $y++) for ($x = 0; $x < 8; $x++) { $t = 0; for ($a = 0; $a < 9; $a++) for ($c = 0; $c < 8; $c++) $t += $i[$y * 9 + $a][$x * 8 + $c]; $iz[] = (int)round($t / 72); }
    return ['en' => $b[0], 'boy' => $b[1], 'isik' => $ort, 'kars' => $sapma($duz), 'renk' => sqrt($sapma($rg) ** 2 + $sapma($yb) ** 2), 'kalabalik' => $ken / (35 * 63 * 2), 'iz' => $iz];
}
function kapak_puani(string $ad, int $kanal, int $film): array
{
    $o = kapak_olc(depo('kapak/' . $ad));
    if (!$o) return [50, [[true, 'Görsel ölçülemedi, üyelerin oyuna bakılır']]];
    $p = 50;
    $l = [];
    $ek = function (int $x, string $m) use (&$p, &$l) { $p += $x; $l[] = [$x > 0, $m]; };
    if ($o['en'] < 1280) $ek(-10, 'Küçük, 1280x720 hazırla'); else $ek(5, 'Boyutu uygun');
    if (abs($o['en'] / $o['boy'] - 16 / 9) > .06) $ek(-12, 'Oranı 16:9 değil, kenarları kesilir ya da boş kalır');
    if ($o['kars'] >= 55) $ek(13, 'Karşıtlığı güçlü, küçükken de seçilir'); elseif ($o['kars'] < 34) $ek(-9, 'Soluk, konu arka plana karışıyor'); else $ek(4, 'Karşıtlığı yeterli');
    if ($o['isik'] < 55) $ek(-7, 'Karanlık, telefonda zor görünür'); elseif ($o['isik'] > 205) $ek(-5, 'Fazla açık'); else $ek(5, 'Işığı iyi');
    if ($o['renk'] >= 42) $ek(9, 'Renkleri canlı'); elseif ($o['renk'] < 16) $ek(-6, 'Renkleri sönük');
    if ($o['kalabalik'] > 21) $ek(-7, 'Kalabalık, tek bir konuya odaklan'); elseif ($o['kalabalik'] < 14) $ek(6, 'Sade, konu hemen anlaşılıyor');
    $en = null;
    foreach (sorgu("SELECT kapak FROM videolar WHERE kanal_id=? AND id<>? AND kapak<>'' AND durum='yayinda' ORDER BY COALESCE(yayin_tarihi,'2000-01-01') DESC, id DESC LIMIT 8", [$kanal, $film])->fetchAll(PDO::FETCH_COLUMN) as $x) {
        if (!is_file(depo('kapak/' . $x)) || !($d = kapak_olc(depo('kapak/' . $x)))) continue;
        $f = array_sum(array_map(fn($a, $b) => abs($a - $b), $o['iz'], $d['iz'])) / count($d['iz']);
        $en = $en === null ? $f : min($en, $f);
    }
    if ($en !== null) $en < 14 ? $ek(-6, 'Son kapaklarına çok benziyor') : ($en > 30 ? $ek(5, 'Son kapaklarından farklı duruyor') : null);
    return [max(3, min(98, $p)), $l];
}

/* ---------- Seçenekler ---------- */

/** Toplam puan: ön puan, varsa Claude'un puanı ve üyelerin oyları. */
function secenekler(int $film): array
{
    $l = sorgu('SELECT * FROM film_secenek WHERE video_id=? ORDER BY id', [$film])->fetchAll();
    $oy = [];
    foreach (sorgu('SELECT o.secenek_id, o.kullanici_id, o.puan, u.ad FROM film_oy o JOIN film_secenek s ON s.id=o.secenek_id JOIN kullanicilar u ON u.id=o.kullanici_id WHERE s.video_id=?', [$film]) as $x) $oy[$x['secenek_id']][] = $x;
    foreach ($l as &$s) {
        $s['oylar'] = $oy[$s['id']] ?? [];
        $t = $s['puan'];
        if ($s['yz'] !== null) $t = $t * .6 + $s['yz'] * .4;
        if ($s['oylar']) { $a = min(.7, .3 + .15 * (count($s['oylar']) - 1)); $t = $t * (1 - $a) + array_sum(array_column($s['oylar'], 'puan')) / count($s['oylar']) * 10 * $a; }
        $s['toplam'] = (int)round($t);
    }
    return $l;
}
/** En yüksek puanlı başlığı ve kapağı filme yazar. Sahibi elle seçtiyse dokunmaz; YouTube'a gitmiş filmde yalnızca listeler. */
function secenek_uygula(int $film, ?int $zorla = null): void
{
    $v = satir('SELECT * FROM videolar WHERE id=?', [$film]);
    if (!$v || $v['link'] !== '') return;
    $l = secenekler($film);
    foreach (['baslik' => 1, 'kapak' => 2] as $tur => $bit) {
        $x = array_values(array_filter($l, fn($s) => $s['tur'] === $tur));
        if (!$x) continue;
        $z = array_values(array_filter($x, fn($s) => $s['id'] === $zorla))[0] ?? null;
        $secili = array_values(array_filter($x, fn($s) => $s['secili']))[0] ?? null;
        if (!$z && ($v['secim_elle'] & $bit) && $secili) continue;
        if (!$z) { usort($x, fn($a, $b) => $b['toplam'] <=> $a['toplam'] ?: $a['id'] <=> $b['id']); $z = $x[0]; }
        if ($secili && $secili['id'] === $z['id'] && ($tur === 'kapak' ? $v['kapak'] !== '' : $v['baslik'] === $z['deger'])) continue;
        sorgu('UPDATE film_secenek SET secili=(id=?) WHERE video_id=? AND tur=?', [$z['id'], $film, $tur]);
        if ($tur === 'baslik') sorgu('UPDATE videolar SET baslik=? WHERE id=?', [$z['deger'], $film]);
        elseif (is_file(depo('kapak/' . $z['deger']))) kapak_koy($v, depo('kapak/' . $z['deger']));
    }
}
function secenek_ekle(array $v, string $tur, string $deger, ?int $yz = null, string $neden = ''): int
{
    $n = (int)deger('SELECT COUNT(*) FROM film_secenek WHERE video_id=? AND tur=?', [$v['id'], $tur]);
    if ($tur === 'baslik') {
        if ($deger === '') throw new Hata('Başlığı yaz.');
        if (mb_strlen($deger) > 100) throw new Hata('Başlık en fazla 100 harf olabilir.');
        if (preg_match('/[<>]/', $deger)) throw new Hata('YouTube başlıkta < ve > kabul etmiyor.');
        // Filmin hâlihazırdaki başlığı da yarışa girer.
        if (!$n && $v['link'] === '' && $v['baslik'] !== '' && mb_strlen($v['baslik']) <= 100 && $v['baslik'] !== $deger) { [$p, $ne] = baslik_puani($v['baslik'], $v['kanal_id'], $v['id']); sorgu("INSERT INTO film_secenek (video_id,tur,deger,puan,neden,secili,olusma) VALUES (?,'baslik',?,?,?,1,?)", [$v['id'], $v['baslik'], $p, json_encode($ne, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s')]); $n = 1; }
        if (deger("SELECT COUNT(*) FROM film_secenek WHERE video_id=? AND tur='baslik' AND deger=?", [$v['id'], $deger])) throw new Hata('Bu başlık zaten listede.');
    }
    if ($n >= SECENEK_EN) throw new Hata('En fazla ' . SECENEK_EN . ($tur === 'baslik' ? ' başlık' : ' kapak') . ' eklenir. Önce birini sil.');
    [$p, $ne] = $tur === 'baslik' ? baslik_puani($deger, $v['kanal_id'], $v['id']) : kapak_puani($deger, $v['kanal_id'], $v['id']);
    if ($neden !== '') $ne[] = [true, 'Claude: ' . $neden];
    sorgu('INSERT INTO film_secenek (video_id,tur,deger,puan,yz,neden,olusma) VALUES (?,?,?,?,?,?,?)', [$v['id'], $tur, $deger, $p, $yz === null ? null : max(1, min(100, $yz)), json_encode($ne, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s')]);
    $id = (int)db()->lastInsertId();
    secenek_uygula($v['id']);
    return $id;
}
/** Görseli denetleyip kapak seçeneği olarak ekler. */
function secenek_kapak(array $v, string $dosya, ?int $yz = null, string $neden = ''): int
{
    if ((int)deger("SELECT COUNT(*) FROM film_secenek WHERE video_id=? AND tur='kapak'", [$v['id']]) >= SECENEK_EN) throw new Hata('En fazla ' . SECENEK_EN . ' kapak eklenir. Önce birini sil.');
    $ad = kapak_dosyala($dosya);
    try { return secenek_ekle($v, 'kapak', $ad, $yz, $neden); }
    catch (Throwable $e) { @unlink(depo('kapak/' . $ad)); throw $e; }
}
function secenegim(int $id): array
{
    $s = satir('SELECT * FROM film_secenek WHERE id=?', [$id]) ?? throw new Hata('Bu seçenek artık yok. Sayfayı yenile.');
    return [$s, videom_secenek($s['video_id'])];
}
/** Seçenek ekleyip silebilen: kanalın sahibi ya da yükleme görevlisi. Yayındaki filme yalnızca sahibi kapak ekleyebilir. */
function videom_secenek(int $id): array { return satir('SELECT v.id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE v.id=? AND k.kullanici_id=?', [$id, ben()['id']]) ? videom($id) : videom_ekip($id); }

function i_secenek_baslik(): never { $v = videom_secenek((int)($_POST['id'] ?? 0)); secenek_ekle($v, 'baslik', trim(metin('baslik', 200))); json(['tamam' => true]); }
function i_secenek_kapak(): never { $v = videom_secenek((int)($_GET['id'] ?? 0)); secenek_kapak($v, gelen_dosya()); json(['tamam' => true]); }
function i_secenek_sil(): never
{
    [$s, $v] = secenegim((int)($_POST['id'] ?? 0));
    if ((int)deger("SELECT COUNT(*) FROM kapak_yaris WHERE video_id=? AND bitti IS NULL", [$v['id']]) && $s['tur'] === 'kapak') throw new Hata('Kapak yarışı sürerken kapak silinemez. Önce yarışı bitir.');
    sorgu('DELETE FROM film_secenek WHERE id=?', [$s['id']]);
    if ($s['tur'] === 'kapak' && is_file($f = depo('kapak/' . $s['deger']))) unlink($f);
    secenek_uygula($v['id']);
    json(['tamam' => true]);
}
function i_secenek_sec(): never
{
    [$s, $v] = secenegim((int)($_POST['id'] ?? 0));
    if ($v['link'] !== '') throw new Hata('Film YouTube\'da. Kapağını değiştirmek için kapak yarışını başlat.');
    sorgu('UPDATE videolar SET secim_elle=secim_elle|? WHERE id=?', [$s['tur'] === 'baslik' ? 1 : 2, $v['id']]);
    secenek_uygula($v['id'], $s['id']);
    json(['tamam' => true]);
}
function i_secenek_oto(): never
{
    $v = videom_secenek((int)($_POST['id'] ?? 0));
    sorgu('UPDATE videolar SET secim_elle=0 WHERE id=?', [$v['id']]);
    secenek_uygula($v['id']);
    json(['tamam' => true]);
}
/** Oy: kanalı gören herkes 1-10 arası verir, aynı oya yeniden basınca geri alır. */
function i_secenek_oy(): never
{
    $s = satir('SELECT * FROM film_secenek WHERE id=?', [(int)($_POST['id'] ?? 0)]) ?? throw new Hata('Bu seçenek artık yok. Sayfayı yenile.');
    $v = video_oku($s['video_id']);
    $p = (int)($_POST['puan'] ?? 0);
    if ($p < 1 || $p > 10) throw new Hata('Puan 1 ile 10 arasında olmalı.');
    $e = deger('SELECT puan FROM film_oy WHERE secenek_id=? AND kullanici_id=?', [$s['id'], ben()['id']]);
    if ((int)$e === $p) sorgu('DELETE FROM film_oy WHERE secenek_id=? AND kullanici_id=?', [$s['id'], ben()['id']]);
    else sorgu('REPLACE INTO film_oy (secenek_id,kullanici_id,puan,zaman) VALUES (?,?,?,?)', [$s['id'], ben()['id'], $p, date('Y-m-d H:i:s')]);
    secenek_uygula($v['id']);
    json(['tamam' => true]);
}
/** Başlık film formundan değişirse seçili seçenek de onunla aynı kalsın. */
function secenek_baslik_esle(int $film): void
{
    $v = satir('SELECT * FROM videolar WHERE id=?', [$film]);
    $s = satir("SELECT * FROM film_secenek WHERE video_id=? AND tur='baslik' AND secili=1", [$film]);
    if (!$v || !$s || $v['link'] !== '' || $s['deger'] === $v['baslik'] || mb_strlen($v['baslik']) > 100) return;
    [$p, $ne] = baslik_puani($v['baslik'], $v['kanal_id'], $film);
    sorgu('DELETE FROM film_oy WHERE secenek_id=?', [$s['id']]);
    sorgu('UPDATE film_secenek SET deger=?, puan=?, yz=NULL, neden=? WHERE id=?', [$v['baslik'], $p, json_encode($ne, JSON_UNESCAPED_UNICODE), $s['id']]);
}

/* ---------- Ekran ---------- */

function secenek_paneli(array $v): void
{ ?>
<section class="panel secenek-p" id="secenek" data-film="<?= $v['id'] ?>"><?php secenek_ic($v) ?></section>
<script src="assets/secenek.js?v=<?= filemtime(KOK . '/assets/secenek.js') ?>" defer></script>
<?php }
function s_secenek(): never { secenek_ic(video_oku((int)($_GET['id'] ?? 0))); exit; }
function secenek_ic(array $v): void
{
    if (!$v['id']): ?><div class="panel-ust"><div><h2>Başlık ve kapak seçenekleri</h2><p class="soluk">4 başlık ve 4 kapak ekle, en yüksek puanlısı seçilsin. Önce filme bir başlık yazıp kaydet.</p></div><button type="button" data-kaydet-ac>Kaydet ve aç</button></div><?php return; endif;
    $l = secenekler($v['id']);
    $ben = ben()['id'];
    $sahip = (bool)deger('SELECT COUNT(*) FROM kanallar WHERE id=? AND kullanici_id=?', [$v['kanal_id'], $ben]) || ($v['link'] === '' && ekip_yetkili($v['kanal_id'], 'yukle'));
    $gitti = $v['link'] !== '';
    $b = array_values(array_filter($l, fn($s) => $s['tur'] === 'baslik'));
    $k = array_values(array_filter($l, fn($s) => $s['tur'] === 'kapak'));
    if (!$l && !$sahip) return;
    $alt = function (array $s) use ($ben, $sahip, $gitti, $v) {
        $oy = array_column($s['oylar'], 'puan', 'kullanici_id')[$ben] ?? 0; ?>
<div class="sc-oy" role="group" aria-label="Puan ver"><?php for ($i = 1; $i <= 10; $i++): ?><button type="button" data-oy="<?= $s['id'] ?>" data-puan="<?= $i ?>" <?= $oy === $i ? 'class="benim" aria-pressed="true"' : '' ?>><?= $i ?></button><?php endfor ?></div>
<details><summary><?= $s['oylar'] ? count($s['oylar']) . ' oy, ' : '' ?>neden <?= $s['toplam'] ?>?</summary><ul><?php foreach (json_decode($s['neden'], true) ?: [] as [$iyi, $m]): ?><li class="<?= $iyi ? 'arti' : 'eksi' ?>"><?= h($m) ?></li><?php endforeach; foreach ($s['oylar'] as $o): ?><li><?= h($o['ad']) ?>: <?= $o['puan'] ?>/10</li><?php endforeach ?></ul></details>
<?php if ($sahip): ?><div class="dugmeler"><?php if (!$gitti): ?><?= $s['secili'] ? '<span class="rozet yayinda">Seçili</span>' : '<button type="button" data-sec="' . $s['id'] . '">Bunu seç</button>' ?><?php endif ?><button type="button" class="yalin" data-sc-sil="<?= $s['id'] ?>">Sil</button></div><?php endif;
    };
    $halka = fn(array $s) => '<span class="halka" style="--y:' . $s['toplam'] . '" role="img" aria-label="Puan ' . $s['toplam'] . '"><b>' . $s['toplam'] . '</b></span>'; ?>
<div class="panel-ust" data-baslik="<?= h($v['baslik']) ?>" data-kapak="<?= h(kapak_url($v)) ?>"><div><h2>Başlık ve kapak seçenekleri</h2><p class="soluk"><?= $gitti ? 'Film YouTube\'da. Kapaklar kapak yarışında kullanılır.' : ($v['secim_elle'] ? 'Seçimi sen yaptın.' : 'En yüksek puanı alan kendiliğinden seçilir.') ?> Puan bir ön tahmindir, oy verdikçe değişir.</p></div><?php if ($sahip && !$gitti && $v['secim_elle']): ?><button type="button" data-sc-oto>En yükseği seç</button><?php endif ?></div>
<?php if (!$gitti || $b): ?><div class="sc-bolum"><h3>Başlıklar <span class="sayac"><?= count($b) ?>/<?= SECENEK_EN ?></span></h3>
<ul class="sc-baslik"><?php foreach ($b as $s): ?><li class="<?= $s['secili'] ? 'secili' : '' ?>"><?= $halka($s) ?><div><b><?= h($s['deger']) ?></b><small class="soluk"><?= mb_strlen($s['deger']) ?> harf</small><?php $alt($s) ?></div></li><?php endforeach ?></ul>
<?php if ($sahip && !$gitti && count($b) < SECENEK_EN): ?><div class="sc-ekle"><input id="sc-yeni" maxlength="100" placeholder="<?= $b ? 'Bir başlık daha yaz' : 'Farklı bir başlık yaz' ?>" aria-label="Yeni başlık"><button type="button" id="sc-b-ekle">Ekle</button></div><?php endif ?></div><?php endif ?>
<div class="sc-bolum"><h3>Kapaklar <span class="sayac"><?= count($k) ?>/<?= SECENEK_EN ?></span></h3>
<ul class="sc-kapak"><?php foreach ($k as $s): ?><li class="<?= $s['secili'] && !$gitti ? 'secili' : '' ?>"><span class="kare"><img src="index.php?s=medya&t=secenek&id=<?= $v['id'] ?>&k=<?= $s['id'] ?>" alt="Kapak seçeneği" loading="lazy"><?= $halka($s) ?></span><?php $alt($s) ?></li><?php endforeach;
    if ($sahip && count($k) < SECENEK_EN): ?><li class="sc-bos"><input type="file" id="sc-dosya" class="gizli" accept="image/*" multiple><label for="sc-dosya"><?= ikon('resim') ?><b>Kapak ekle</b><small>Birden fazla seçebilirsin</small></label></li><?php endif ?></ul></div>
<p class="hata" id="sc-hata" role="alert"></p>
<?php }

/* ---------- YouTube'a elle yükleme paketi ---------- */

function paket_adi(array $v): string { $a = trim(preg_replace('/[^\p{L}\p{N} ._-]+/u', '', $v['baslik'])); return mb_substr($a === '' ? 'film' : $a, 0, 90); }
function paket_yazisi(array $v): string
{
    $b = array_column(sorgu("SELECT deger FROM film_secenek WHERE video_id=? AND tur='baslik' AND secili=0 ORDER BY puan DESC", [$v['id']])->fetchAll(), 'deger');
    return "BAŞLIK\r\n{$v['baslik']}\r\n\r\nAÇIKLAMA\r\n" . preg_replace('/\r?\n/', "\r\n", $v['aciklama']) . "\r\n\r\nETİKETLER\r\n{$v['etiketler']}\r\n\r\nYAYIN GÜNÜ\r\n" . ($v['yayin_tarihi'] ? date('d.m.Y', strtotime($v['yayin_tarihi'])) : 'Seçilmemiş') . "\r\n\r\nKANAL\r\n{$v['kanal_ad']}\r\n" . ($b ? "\r\nDİĞER BAŞLIKLAR\r\n" . implode("\r\n", $b) . "\r\n" : '');
}
/** t=yazi ya da t=kapak: indirilecek hazır dosya. */
function s_paket(): never
{
    $v = videom_ekip((int)($_GET['id'] ?? 0));
    $ad = paket_adi($v);
    if (($_GET['t'] ?? '') === 'kapak') {
        $f = depo('kapak/' . $v['kapak']);
        if (!$v['kapak'] || !is_file($f)) throw new Hata('Bu filmin kapağı yok.');
        header('Content-Type: image/jpeg');
        header('Content-Disposition: attachment; filename="kapak.jpg"; filename*=UTF-8\'\'' . rawurlencode($ad . '.jpg'));
        header('Content-Length: ' . filesize($f));
        while (ob_get_level() > 0) ob_end_clean();
        readfile($f);
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="bilgiler.txt"; filename*=UTF-8\'\'' . rawurlencode($ad . '.txt'));
    exit("\xEF\xBB\xBF" . paket_yazisi($v));
}
function paket_paneli(array $v): void
{
    if ($v['link'] !== '') return;
    $k = satir('SELECT * FROM kanallar WHERE id=?', [$v['kanal_id']]);
    $film = $v['dosya'] ? 'index.php?s=medya&t=video&id=' . $v['id'] . '&indir=1' : ''; ?>
<section class="panel ic paket" id="paket"><h2>YouTube'a yükle</h2><p class="soluk">Her şeyi buradan indir, YouTube'a kendin yükle. Aynı başlıkla yüklersen film burada kendiliğinden "Yayında" olur.</p>
<ol><li><div><b>Dosyaları indir</b><div class="dugmeler"><button type="button" class="ana" data-paket="<?= h(json_encode(array_values(array_filter([$film, $v['kapak'] ? 'index.php?s=paket&t=kapak&id=' . $v['id'] : '', 'index.php?s=paket&t=yazi&id=' . $v['id']])))) ?>"><?= ikon('indir') ?>Hepsini indir</button><?php if ($film): ?><a class="dugme" href="<?= $film ?>">Film</a><?php endif; if ($v['kapak']): ?><a class="dugme" href="index.php?s=paket&t=kapak&id=<?= $v['id'] ?>">Kapak</a><?php endif ?><a class="dugme" href="index.php?s=paket&t=yazi&id=<?= $v['id'] ?>">Yazılar</a></div><?php if (!$film): ?><small class="soluk">Film dosyası henüz yüklenmemiş.</small><?php endif ?></div></li>
<li><div><b>YouTube Studio'yu aç</b><div class="dugmeler"><a class="dugme" href="https://studio.youtube.com/<?= $k['yt_id'] ? 'channel/' . h($k['yt_id']) . '/videos/upload?d=ud' : '' ?>" target="_blank" rel="noopener"><?= ikon('dis') ?>Yükleme sayfası</a></div></div></li>
<li><div><b>Yazıları yapıştır</b><div class="dugmeler"><button type="button" data-kopya="<?= h($v['baslik']) ?>">Başlığı kopyala</button><?php if ($v['aciklama'] !== ''): ?><button type="button" data-kopya="<?= h($v['aciklama']) ?>">Açıklamayı kopyala</button><?php endif; if ($v['etiketler'] !== ''): ?><button type="button" data-kopya="<?= h($v['etiketler']) ?>">Etiketleri kopyala</button><?php endif ?></div></div></li>
<li><div><b>Bitti</b><small class="soluk">Bir saat içinde kendiliğinden eşleşir. Beklemek istemezsen video linkini "Yayın" bölümüne yapıştırıp kaydet.</small></div></li></ol></section>
<?php }
