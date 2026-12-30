<?php
// Gider defteri, net kâr ve aylık karne.
declare(strict_types=1);

const GIDER_HAZIR = ['ElevenLabs', 'Claude', 'ChatGPT', 'Midjourney', 'Kling', 'Veo', 'CapCut', 'Canva', 'Müzik lisansı'];

function i_gider_ekle(): never
{
    $ad = metin('ad', 60, true, 'Harcama adı');
    $t = str_replace(['.', ','], ['', '.'], preg_replace('/[^\d.,]/', '', metin('tutar', 20)));
    if (!is_numeric($t) || $t <= 0 || $t > 10000000) throw new Hata('Tutarı yaz. Örnek: 1.250,50');
    $g = DateTime::createFromFormat('!Y-m-d', metin('gun', 10)) ?: new DateTime('today');
    sorgu('INSERT INTO giderler (kullanici_id,ad,tutar,para,aylik,bas) VALUES (?,?,?,?,?,?)', [ben()['id'], $ad, round((float)$t, 2), ($_POST['para'] ?? '') === 'usd' ? 'usd' : 'tl', ($_POST['aylik'] ?? '') === '1' ? 1 : 0, $g->format('Y-m-d')]);
    git('index.php?s=kazanc#gider', 'Harcama eklendi.');
}
function i_gider_is(): never
{
    $g = satir('SELECT * FROM giderler WHERE id=? AND kullanici_id=?', [(int)($_POST['id'] ?? 0), ben()['id']]) ?? throw new Hata('Bu harcama artık yok.');
    if (($_POST['yap'] ?? '') === 'durdur') sorgu('UPDATE giderler SET bit=? WHERE id=?', [$g['bit'] ? null : date('Y-m-d'), $g['id']]);
    else sorgu('DELETE FROM giderler WHERE id=?', [$g['id']]);
    git('index.php?s=kazanc#gider', ($_POST['yap'] ?? '') === 'durdur' ? 'Kaydedildi.' : 'Harcama silindi.');
}
/** Bir ayın gideri (₺ ya da $). Kur bilinmiyorsa çevrilemeyen tutar sayılmaz. */
function ay_gideri(array $l, string $ay, string $p, ?float $kur): float
{
    $t = 0;
    foreach ($l as $g) {
        $b = substr($g['bas'], 0, 7);
        if ($g['aylik'] ? ($b > $ay || ($g['bit'] && substr($g['bit'], 0, 7) < $ay)) : $b !== $ay) continue;
        $t += $g['para'] === $p ? $g['tutar'] : ($kur ? ($p === 'tl' ? $g['tutar'] * $kur : $g['tutar'] / $kur) : 0);
    }
    return $t;
}
function gider_karti(string $p, array $gunler): void
{
    $l = sorgu('SELECT * FROM giderler WHERE kullanici_id=? ORDER BY aylik DESC, bas DESC, id DESC', [ben()['id']])->fetchAll();
    $kur = dolar_kuru();
    $ay = date('Y-m');
    $g = ay_gideri($l, $ay, $p, $kur);
    $k = array_sum(array_column(array_filter($gunler, fn($r) => substr($r['gun'], 0, 7) === $ay), 'tutar'));
    $f = (int)deger("SELECT COUNT(*) FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? AND v.durum='yayinda' AND v.yayin_tarihi BETWEEN ? AND ?", [ben()['id'], "$ay-01", date('Y-m-t')]); ?>
<h2 class="ara-baslik" id="gider">Gider ve net kâr</h2>
<dl class="kutular"><?php kutu('para', 'Bu ay gider', para($g, $p)); kutu('para', 'Bu ay kazanç', $k ? para($k, $p) : '–'); kutu('grafik', 'Net', '<span class="' . ($k >= $g ? 'arti' : 'eksi') . '">' . ($k - $g < 0 ? '−' : '') . para(abs($k - $g), $p) . '</span>'); kutu('video', 'Film başına maliyet', $f && $g ? para($g / $f, $p) : '–', '<p class="artis">bu ay ' . $f . ' film</p>') ?></dl>
<section class="panel"><div class="panel-ust"><div><h2>Harcamalar</h2><p class="soluk">Yalnızca sen görürsün</p></div><button type="button" class="ana" data-ac="d-gider"><?= ikon('arti') ?>Harcama ekle</button></div>
<?php if (!$l): ?><p class="soluk ic">ElevenLabs, yapay zekâ üyelikleri, müzik gibi harcamalarını ekle, film başına maliyetini ve net kârını gör.</p><?php else: ?><ul class="gider"><?php foreach ($l as $x): ?><li class="<?= $x['bit'] ? 'durdu' : '' ?>"><div><b><?= h($x['ad']) ?></b><small class="soluk"><?= $x['aylik'] ? ($x['bit'] ? date('d.m.Y', strtotime($x['bit'])) . ' günü durduruldu' : 'Her ay, ' . date('d.m.Y', strtotime($x['bas'])) . ' gününden beri') : date('d.m.Y', strtotime($x['bas'])) ?></small></div><b><?= para((float)$x['tutar'], $x['para']) ?></b><form method="post"><?= csrf() ?><input type="hidden" name="islem" value="gider_is"><input type="hidden" name="id" value="<?= $x['id'] ?>"><?php if ($x['aylik']): ?><button name="yap" value="durdur"><?= $x['bit'] ? 'Sürdür' : 'Durdur' ?></button><?php endif ?><button class="yalin" name="yap" value="sil">Sil</button></form></li><?php endforeach ?></ul><?php endif ?></section>
<dialog id="d-gider"><form method="post" class="form"><?= csrf() ?><h2>Harcama ekle</h2><label>Ne için?<input name="ad" list="gider-hazir" maxlength="60" required><datalist id="gider-hazir"><?php foreach (GIDER_HAZIR as $x) echo '<option value="' . $x . '">' ?></datalist></label>
<div class="ikili"><label>Tutar<input name="tutar" inputmode="decimal" placeholder="1.250,50" required maxlength="15"></label><label>Para birimi<select name="para"><option value="tl">₺ TL</option><option value="usd">$ Dolar</option></select></label><label>Ne sıklıkta?<select name="aylik"><option value="1">Her ay</option><option value="0">Bir kez</option></select></label><label>Başlangıç<input type="date" name="gun" value="<?= date('Y-m-d') ?>"></label></div>
<div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="gider_ekle">Ekle</button></div></form></dialog>
<?php }

/* ---------- Aylık karne ---------- */

function karne_verisi(array $k, string $ay): array
{
    $bas = "$ay-01"; $bit = min(date('Y-m-t', strtotime($bas)), date('Y-m-d'));
    $on = date('Y-m-d', strtotime("$bas -1 day")); $e1 = date('Y-m-01', strtotime($on));
    $f = sorgu("SELECT * FROM videolar WHERE kanal_id=? AND durum='yayinda' AND yayin_tarihi BETWEEN ? AND ? ORDER BY izlenme DESC", [$k['id'], $bas, $bit])->fetchAll();
    $en = satir('SELECT v.*, a.izlenme-b.izlenme artis FROM videolar v JOIN video_gun a ON a.video_id=v.id AND a.gun=(SELECT MAX(gun) FROM video_gun x WHERE x.video_id=v.id AND x.gun BETWEEN ? AND ?) JOIN video_gun b ON b.video_id=v.id AND b.gun=(SELECT MIN(gun) FROM video_gun y WHERE y.video_id=v.id AND y.gun BETWEEN ? AND ?) WHERE v.kanal_id=? ORDER BY artis DESC LIMIT 1', [$on, $bit, $on, $bit, $k['id']]);
    if (!$en || $en['artis'] < 1) $en = $f && $f[0]['izlenme'] ? ['artis' => $f[0]['izlenme']] + $f[0] : null;
    $kp = satir('SELECT SUM(c.gosterim) g, SUM(c.gosterim*c.oran) t FROM video_kapak c JOIN videolar v ON v.id=c.video_id WHERE v.kanal_id=? AND c.gun BETWEEN ? AND ?', [$k['id'], $bas, $bit]);
    $ilk = deger('SELECT MIN(gun) FROM kanal_gun WHERE kanal_id=? AND izlenme IS NOT NULL', [$k['id']]);
    return ['izlenme' => kanal_artis($k['id'], $on, $bit), 'once' => $ilk && $ilk <= $e1 ? kanal_artis($k['id'], date('Y-m-d', strtotime("$e1 -1 day")), $on) : null, 'abone' => kanal_artis($k['id'], $on, $bit, 'abone'), 'film' => count($f), 'en' => $en, 'oran' => $kp && $kp['g'] ? $kp['t'] / $kp['g'] * ctr_kat() : null, 'eksik' => $ilk && $ilk > $bas ? $ilk : null];
}
function s_karne(): void
{
    $l = gorulen_kanallar();
    $ay = is_string($_GET['ay'] ?? null) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $_GET['ay']) && $_GET['ay'] <= date('Y-m') ? $_GET['ay'] : ((int)date('j') <= 5 ? date('Y-m', strtotime('first day of -1 month')) : date('Y-m'));
    $sec = (int)($_GET['kanal'] ?? 0);
    $k = array_values(array_filter($l, fn($x) => $x['id'] === $sec))[0] ?? $l[0] ?? null;
    $ad = AYLAR[(int)substr($ay, 5) - 1] . ' ' . substr($ay, 0, 4);
    ust('Aylık karne', 'karne'); ?>
<div class="baslik"><div><h1>Aylık karne</h1><p class="soluk">Kanalının bir ayı tek sayfada. Görsel olarak indirip paylaşabilirsin.</p></div></div>
<?php if (!$k): ?><div class="panel bos"><?= ikon('grafik') ?><h2>Önce kanalını ekle</h2><p class="soluk">Karne kanal kanal hazırlanır.</p></div><?php alt(); return; endif;
    $d = karne_verisi($k, $ay);
    $dg = $d['once'] ? (int)round(($d['izlenme'] / $d['once'] - 1) * 100) : null;
    $not = match (true) { $d['izlenme'] === null => 'Bu ay için kayıt yok.', $d['eksik'] !== null => 'Kanal ' . date('d.m.Y', strtotime($d['eksik'])) . ' günü panele eklendiği için o günden sonrası sayıldı.', $dg === null => 'Gelecek ay karşılaştırma da görünecek.', $dg >= 20 => 'Harika bir ay. Tutan filmin benzerini çek.', $dg >= 0 => 'Geçen ayın üstündesin, böyle devam.', default => 'Geçen aydan düşük. Film sıklığına ve kapaklara bak.' }; ?>
<form class="kr-sec" method="get"><input type="hidden" name="s" value="karne"><?php if (count($l) > 1): ?><label>Kanal<select name="kanal"><?php foreach ($l as $x): ?><option value="<?= $x['id'] ?>" <?= $x['id'] === $k['id'] ? 'selected' : '' ?>><?= h($x['ad'] . ($x['paylasilan'] ? ' (' . $x['sahip'] . ')' : '')) ?></option><?php endforeach ?></select></label><?php else: ?><input type="hidden" name="kanal" value="<?= $k['id'] ?>"><?php endif ?><label>Ay<select name="ay"><?php for ($i = 0; $i < 12; $i++): $a = date('Y-m', strtotime("first day of -$i month")); ?><option value="<?= $a ?>" <?= $a === $ay ? 'selected' : '' ?>><?= AYLAR[(int)substr($a, 5) - 1] . ' ' . substr($a, 0, 4) ?></option><?php endfor ?></select></label><button>Göster</button></form>
<section class="panel karne" id="karne" data-veri="<?= h(json_encode(['kanal' => $k['ad'], 'ay' => $ad, 'site' => ayar('site_adi'), 'not' => $not, 'izlenme' => $d['izlenme'] === null ? '–' : sayi($d['izlenme']), 'fark' => $dg === null ? '' : sprintf('%+d%%', $dg) . ' geçen aya göre', 'iyi' => $dg >= 0, 'kutu' => [['Yeni abone', $d['abone'] === null ? '–' : sprintf('%+d', $d['abone'])], ['Yayınlanan film', (string)$d['film']], ['Kapak tıklama', $d['oran'] === null ? '–' : yuzde($d['oran'])]], 'film' => $d['en'] ? $d['en']['baslik'] : '', 'film_alt' => $d['en'] ? sayi($d['en']['artis']) . ' izlenme' : '', 'kapak' => $d['en'] ? kapak_url($d['en']) : ''], JSON_UNESCAPED_UNICODE)) ?>">
<div class="kr-ust"><?= avatar($k) ?><div><h2><?= h($k['ad']) ?></h2><p class="soluk"><?= $ad ?></p></div></div>
<p class="kr-buyuk"><strong><?= $d['izlenme'] === null ? '–' : sayi($d['izlenme']) ?></strong><span>izlenme<?php if ($dg !== null): ?>, <b class="<?= $dg >= 0 ? 'arti' : 'eksi' ?>"><?= sprintf('%+d%%', $dg) ?></b> geçen aya göre<?php endif ?></span></p>
<dl class="kutular uclu"><?php kutu('kisiler', 'Yeni abone', $d['abone'] === null ? '–' : sprintf('%+d', $d['abone'])); kutu('video', 'Yayınlanan film', (string)$d['film']); kutu('resim', 'Kapak tıklama', $d['oran'] === null ? '–' : yuzde($d['oran'])) ?></dl>
<?php if ($d['en']): ?><div class="kr-film"><span class="kare"><img src="<?= h(kapak_url($d['en'])) ?>" alt=""></span><div><p class="soluk">Ayın filmi</p><h3><a href="index.php?s=video&id=<?= $d['en']['id'] ?>"><?= h($d['en']['baslik']) ?></a></h3><p><b><?= sayi($d['en']['artis']) ?></b> izlenme</p></div></div><?php endif ?>
<p class="soluk"><?= h($not) ?></p></section>
<p><button type="button" class="ana" id="kr-indir"><?= ikon('indir') ?>Görsel olarak indir</button></p>
<script src="assets/karne.js?v=<?= filemtime(KOK . '/assets/karne.js') ?>" defer></script>
<?php alt();
}
/** Ayın 1'inde geçen ayın karnesi haber verilir. */
function karne_haber(): void
{
    if ((int)date('j') > 3) return;
    $ay = date('Y-m', strtotime('first day of -1 month'));
    foreach (sorgu("SELECT k.kullanici_id, MIN(k.id) id, COUNT(*) n FROM kanallar k JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1 WHERE k.izlenme>0 AND k.gizli=0 GROUP BY k.kullanici_id")->fetchAll() as $k)
        bildir((int)$k['kullanici_id'], 'karne-' . $ay, AYLAR[(int)substr($ay, 5) - 1] . ' karnen hazır', 'Geçen ayın izlenmesi, yeni aboneler ve ayın filmi tek sayfada.', 'index.php?s=karne&ay=' . $ay);
}
