<?php
// Yayın takvimi, toplu yükleme ve otomatik gönderim.
declare(strict_types=1);

const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
const GUNLER = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
const OTO_ONCE = 172800; // Film, yayın saatinden en çok 48 saat önce YouTube'a gider; o ana kadar tarihi değiştirilebilir.

function tarih_al(string $k): string
{
    $s = metin($k, 10);
    $t = DateTime::createFromFormat('!Y-m-d', $s);
    if (!$t || $t->format('Y-m-d') !== $s) throw new Hata('Tarih geçerli değil.');
    return $s;
}
function yayin_saati(array $k, string $gun): int { return (new DateTime($gun . ' ' . plan_saati($k, $gun)))->getTimestamp(); }

/** Takvimde sürüklenen filmin tarihini değiştirir. */
function i_takvim(): never
{
    $v = videom((int)($_POST['id'] ?? 0));
    if ($v['durum'] === 'yayinda' || $v['link'] !== '') throw new Hata('Bu film YouTube\'a gitmiş. Tarihini YouTube Studio\'dan değiştir.');
    if (satir("SELECT video_id FROM yt_gonderim WHERE video_id=? AND oturum<>''", [$v['id']])) throw new Hata('Bu film şu an YouTube\'a gönderiliyor.');
    $gun = ($_POST['tarih'] ?? '') === '' ? null : tarih_al('tarih');
    if ($gun !== null && $gun < date('Y-m-d')) throw new Hata('Geçmiş bir güne taşıyamazsın.');
    sorgu("UPDATE videolar SET yayin_tarihi=?, oto_hata='' WHERE id=?", [$gun, $v['id']]);
    json(['tamam' => true]);
}
/** Tarihi olmayan filmleri sırayla günlere dizer. */
function i_sirala(): never
{
    $k = kanalim((int)($_POST['kanal'] ?? 0));
    $gun = tarih_al('baslangic');
    if ($gun < date('Y-m-d')) throw new Hata('Başlangıç bugünden önce olamaz.');
    $ara = (int)($_POST['aralik'] ?? 1);
    if (!in_array($ara, [1, 2, 3, 7], true)) throw new Hata('Aralık geçerli değil.');
    $l = sorgu("SELECT * FROM videolar WHERE kanal_id=? AND yayin_tarihi IS NULL AND durum<>'yayinda' AND link='' ORDER BY sira, id", [$k['id']])->fetchAll();
    if (!$l) throw new Hata('Bu kanalda tarihi olmayan film yok.');
    $dolu = array_flip(sorgu('SELECT DISTINCT yayin_tarihi FROM videolar WHERE kanal_id=? AND yayin_tarihi>=?', [$k['id'], $gun])->fetchAll(PDO::FETCH_COLUMN));
    foreach ($l as $v) {
        while (isset($dolu[$gun])) $gun = date('Y-m-d', strtotime("$gun +1 day")); // Dolu güne ikinci film konmaz.
        sorgu("UPDATE videolar SET yayin_tarihi=?, oto_hata='', durum=? WHERE id=?", [$gun, isset($_POST['hazir']) && $v['dosya'] !== '' ? 'hazir' : $v['durum'], $v['id']]);
        $dolu[$gun] = 1;
        $son = $gun;
        $gun = date('Y-m-d', strtotime("$gun +$ara day"));
    }
    git('index.php?s=takvim&ay=' . substr(tarih_al('baslangic'), 0, 7), count($l) . ' film takvime dizildi. Sonuncusu ' . date('d.m.Y', strtotime($son)) . '.');
}
function i_oto_ayar(): never
{
    $k = kanalim((int)($_POST['id'] ?? 0));
    $saat = metin('oto_saat', 5);
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $saat)) throw new Hata('Yayın saati geçerli değil.');
    $kat = (string)($_POST['oto_kat'] ?? '1');
    if (!isset(YT_KATEGORILER[$kat])) throw new Hata('Kategori geçerli değil.');
    $c = $_POST['oto_cocuk'] ?? '';
    $ac = isset($_POST['oto']);
    if ($ac && !in_array($c, ['0', '1'], true)) throw new Hata('Bu kanalın videoları çocuklara özel mi, onu seç.');
    if ($ac && $k['yt_yetki'] === '') throw new Hata('Önce YouTube hesabını bağla.');
    sorgu('UPDATE kanallar SET oto=?, oto_saat=?, oto_kat=?, oto_cocuk=?, oto_yapay=? WHERE id=?', [$ac ? 1 : 0, $saat, $kat, $c === '' ? null : (int)$c, isset($_POST['oto_yapay']) ? 1 : 0, $k['id']]);
    git('index.php?s=kanal&id=' . $k['id'], $ac ? 'Otomatik gönderim açıldı. Tarihi olan ve "Yayına hazır" filmler kendiliğinden gidecek.' : 'Otomatik gönderim kapatıldı.');
}

/** Zamanlanmış görevde çalışır: yarım kalan gönderimleri sürdürür, sırası gelen filmleri yollar. */
function oto_gonder(int $sure): void
{
    if (!panelden_yayin() || !yt_gonderim_acik() || !deger("SELECT GET_LOCK('film_oto', 0)")) return;
    $son = time() + $sure;
    $birak = function (int $id): void { while (deger('SELECT RELEASE_LOCK(?)', ['film_yt_' . $id])); };
    $surdur = function (int $id) use ($son): bool {
        $hata = 0;
        while (time() < $son) {
            try { if (!empty(yt_gonder_bolum($id, 60)['bitti'])) return true; $hata = 0; }
            catch (Hata $e) { if ($e->getCode() !== 503 || ++$hata > 5) throw $e; sleep(ayar('yt_api') ? 1 : 15 * $hata); }
        }
        return false;
    };
    $sorun = function (array $v, string $m): void {
        sorgu('UPDATE videolar SET oto_hata=? WHERE id=?', [mb_substr($m, 0, 250), $v['id']]);
        bildir($v['kullanici_id'], 'otohata-' . $v['id'] . '-' . date('Y-m-d'), '“' . $v['baslik'] . '” YouTube\'a gönderilemedi', $m, 'index.php?s=video&id=' . $v['id']);
    };
    $sec = 'SELECT v.*, k.kullanici_id, k.oto_saat, k.plan, k.oto_kat, k.oto_cocuk, k.oto_yapay FROM videolar v JOIN kanallar k ON k.id=v.kanal_id JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1 ';
    foreach (sorgu($sec . "JOIN yt_gonderim g ON g.video_id=v.id WHERE g.oturum<>'' AND g.zaman < NOW() - INTERVAL 5 MINUTE AND k.yt_yetki<>'' ORDER BY g.zaman")->fetchAll() as $v) {
        if (time() >= $son) break;
        try { $surdur($v['id']); } catch (Hata $e) { if ($e->getCode() !== 503) $sorun($v, $e->getMessage()); }
        $birak($v['id']);
    }
    $l = sorgu($sec . "LEFT JOIN yt_gonderim g ON g.video_id=v.id AND g.oturum<>'' WHERE k.oto=1 AND k.yt_yetki<>'' AND g.video_id IS NULL AND v.durum='hazir' AND v.dosya<>'' AND v.link='' AND v.oto_hata='' AND v.yayin_tarihi IS NOT NULL AND v.yayin_tarihi <= ? ORDER BY v.yayin_tarihi, v.sira", [date('Y-m-d', time() + OTO_ONCE)])->fetchAll();
    foreach ($l as $v) {
        $t = yayin_saati($v, $v['yayin_tarihi']);
        if ($t > time() + OTO_ONCE) continue;
        if ($t < time() + 1200) { $sorun($v, 'Yayın saati geçtiği için gönderilmedi. Takvimden yeni bir gün seç.'); continue; }
        if (time() >= $son) break;
        try {
            yt_oturum_ac($v, ['gizlilik' => 'zamanla', 'zaman' => $t, 'cocuk' => (bool)$v['oto_cocuk'], 'kategori' => $v['oto_kat'], 'yapay' => (bool)$v['oto_yapay'], 'bildir' => true]);
            $surdur($v['id']);
        } catch (Hata $e) { if ($e->getCode() !== 503) $sorun($v, $e->getMessage()); }
        $birak($v['id']);
    }
    deger("SELECT RELEASE_LOCK('film_oto')");
}

/* ---------- Ekranlar ---------- */

function takvim_filmi(array $v, string $kim = ''): string
{
    $u = kapak_url($v);
    $kilit = $kim !== '' || $v['durum'] === 'yayinda' || $v['link'] !== '';
    return '<a class="t-film ' . $v['durum'] . ($kim !== '' ? ' baskasi' : '') . '" href="index.php?s=video&id=' . $v['id'] . '" ' . ($kilit ? 'draggable="false"' : 'draggable="true" data-film="' . $v['id'] . '"') . ' title="' . h($v['baslik'] . ', ' . $v['kanal_ad'] . ($kim !== '' ? ' (' . $kim . ')' : '') . ($v['oto_hata'] ? '. ' . $v['oto_hata'] : '')) . '"><span class="kare">'
        . ($u ? '<img src="' . h($u) . '" alt="" loading="lazy" draggable="false">' : ikon('video')) . '</span><span><b>' . h($v['baslik']) . '</b>' . ($v['oto_hata'] ? '<small class="hata">Gönderilemedi</small>' : '<small>' . h($v['link'] !== '' && $v['durum'] === 'hazir' ? 'YouTube\'da sırada' : DURUMLAR[$v['durum']]) . '</small>') . ($kim !== '' ? '<em>' . h($kim) . '</em>' : '') . '</span></a>';
}
function s_takvim(): void
{
    $ay = is_string($_GET['ay'] ?? null) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $_GET['ay']) ? $_GET['ay'] : date('Y-m');
    $ilk = strtotime("$ay-01");
    $bas = strtotime('-' . (date('N', $ilk) - 1) . ' days', $ilk);
    $hafta = (int)ceil(((int)date('N', $ilk) - 1 + (int)date('t', $ilk)) / 7);
    $hepsi = gorulen_kanallar();
    $kim = array_column(array_filter($hepsi, fn($k) => $k['paylasilan']), 'sahip', 'id');
    $tek = isset($_GET['kanal']) && in_array((int)$_GET['kanal'], array_column($hepsi, 'id'), true) ? (int)$_GET['kanal'] : 0;
    $kanallar = array_values(array_filter($hepsi, fn($k) => !$k['paylasilan'] && (!$tek || $k['id'] === $tek)));
    $sec = 'SELECT v.*, k.ad kanal_ad FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? AND ';
    $gunler = [];
    $gor = $tek ? [$tek] : (array_column($hepsi, 'id') ?: [0]);
    foreach (sorgu('SELECT v.*, k.ad kanal_ad FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.id IN (' . implode(',', $gor) . ') AND v.yayin_tarihi BETWEEN ? AND ? ORDER BY v.sira', [date('Y-m-d', $bas), date('Y-m-d', strtotime('+' . ($hafta * 7 - 1) . ' days', $bas))]) as $v) $gunler[$v['yayin_tarihi']][] = $v;
    $bos = sorgu($sec . "v.yayin_tarihi IS NULL AND v.durum<>'yayinda' AND v.link='' ORDER BY v.sira LIMIT 200", [ben()['id']])->fetchAll();
    if ($tek) $bos = array_values(array_filter($bos, fn($v) => $v['kanal_id'] === $tek));
    $git = fn(int $n) => 'index.php?s=takvim' . ($tek ? '&kanal=' . $tek : '') . '&ay=' . date('Y-m', strtotime(($n > 0 ? '+' : '') . "$n month", $ilk));
    // Plandaki boş günler takvimde yer tutucu olarak görünür.
    $yuva = [];
    foreach ($kanallar as $x) foreach (plan_yuvalari($x, 62) as [$pg, $ps, , $pv]) if (!$pv) $yuva[$pg][] = [$ps, $x];
    $planli = array_values(array_filter($kanallar, fn($x) => plan_oku($x)));
    ust('Takvim', 'takvim', true); ?>
<div class="baslik"><h1><?= AYLAR[(int)date('n', $ilk) - 1] . ' ' . date('Y', $ilk) ?></h1><div class="dugmeler"><?php if (count($hepsi) > 1): ?><select id="a-kanal" aria-label="Kanal"><option value="index.php?s=takvim&ay=<?= $ay ?>">Bütün kanallar</option><?php foreach ($hepsi as $x): ?><option value="index.php?s=takvim&ay=<?= $ay ?>&kanal=<?= $x['id'] ?>" <?= $x['id'] === $tek ? 'selected' : '' ?>><?= h($x['ad'] . ($x['paylasilan'] ? ' (' . $x['sahip'] . ')' : '')) ?></option><?php endforeach ?></select><?php endif ?><a class="dugme simge-d" href="<?= $git(-1) ?>" aria-label="Önceki ay"><?= ikon('geri') ?></a><a class="dugme" href="index.php?s=takvim">Bugün</a><a class="dugme simge-d" href="<?= $git(1) ?>" aria-label="Sonraki ay"><?= ikon('ileri') ?></a><?php if ($bos): ?><button data-ac="d-sirala">Filmleri günlere diz</button><?php if ($planli): ?><button class="ana" data-ac="d-plan-diz">Plana göre diz</button><?php endif; endif ?></div></div>
<p class="bildirim b-hata" id="takvim-hata" role="alert" hidden></p>
<div class="takvim-sayfa<?= $bos ? '' : ' tek' ?>">
<section class="panel takvim" aria-label="Takvim"><div class="t-basliklar" aria-hidden="true"><?php foreach (GUNLER as $g) echo '<span>' . $g . '</span>' ?></div>
<ol class="t-gunler"><?php for ($i = 0; $i < $hafta * 7; $i++): $t = strtotime("+$i days", $bas); $g = date('Y-m-d', $t); $l = $gunler[$g] ?? []; ?>
<li class="<?= substr($g, 0, 7) !== $ay ? 'disi ' : '' ?><?= $g === date('Y-m-d') ? 'bugun ' : '' ?><?= $l ? '' : 'bossa ' ?><?= $ay === date('Y-m') && $g < date('Y-m-d') ? 'gecti' : '' ?>" <?= $g >= date('Y-m-d') ? 'data-gun-birak="' . $g . '"' : '' ?>><time datetime="<?= $g ?>"><?= date('j', $t) ?><span> <?= AYLAR[(int)date('n', $t) - 1] . ' ' . GUNLER[(int)date('N', $t) - 1] ?></span></time><?php foreach ($l as $v) echo takvim_filmi($v, $kim[$v['kanal_id']] ?? ''); foreach ($yuva[$g] ?? [] as [$ps, $x]): ?><a class="t-yuva" href="index.php?s=video&kanal=<?= $x['id'] ?>&gun=<?= $g ?>"><b><?= $ps ?></b><small><?= h($x['ad']) ?>, film yok</small></a><?php endforeach ?></li>
<?php endfor ?></ol><?php if (!$gunler): ?><p class="soluk ic t-yok">Bu ay takvimde film yok.</p><?php endif ?></section>
<?php if ($bos): ?><section class="panel t-kenar" data-gun-birak=""><div class="panel-ust"><div><h2>Tarihi olmayanlar <span class="sayac"><?= count($bos) ?></span></h2><p class="soluk fare">Tutup bir güne sürükle</p></div></div><div class="t-liste"><?php foreach ($bos as $v) echo takvim_filmi($v) ?></div></section><?php endif ?>
</div>
<?php if ($kanallar): ?><div class="dortlu"><?php foreach ($kanallar as $k) saat_karti($k) ?></div><?php endif ?>
<?php if ($bos && $planli): ?><dialog id="d-plan-diz"><form method="post" class="form"><?= csrf() ?><div><h2>Plana göre diz</h2><p class="soluk">Dosyası yüklenmiş, tarihi olmayan filmler kanalın plandaki boş günlerine sırayla yerleşir.</p></div><label>Kanal<select name="kanal"><?php foreach ($planli as $x): ?><option value="<?= $x['id'] ?>"><?= h($x['ad']) ?></option><?php endforeach ?></select></label><div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="plan_diz">Yerleştir</button></div></form></dialog><?php endif ?>
<?php if ($bos): ?><dialog id="d-sirala"><form method="post" class="form"><?= csrf() ?><div><h2>Filmleri günlere diz</h2><p class="soluk">Tarihi olmayan filmler, film numarasına göre sırayla yerleşir.</p></div>
  <label>Kanal<select name="kanal"><?php foreach (array_count_values(array_column($bos, 'kanal_id')) as $kid => $n): $ad = array_column($kanallar, 'ad', 'id')[$kid]; ?><option value="<?= $kid ?>"><?= h($ad) ?>, <?= $n ?> film</option><?php endforeach ?></select></label>
  <div class="ikili"><label>İlk film ne zaman?<input type="date" name="baslangic" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" min="<?= date('Y-m-d') ?>" required></label>
  <label>Ne sıklıkta?<select name="aralik"><option value="1">Her gün</option><option value="2">2 günde bir</option><option value="3">3 günde bir</option><option value="7">Haftada bir</option></select></label></div>
  <label class="onay"><input type="checkbox" name="hazir" checked> Dosyası yüklenmiş olanları "Yayına hazır" yap</label>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="sirala">Takvime diz</button></div></form></dialog><?php endif;
    echo '<script src="assets/grafikler.js?v=' . filemtime(KOK . '/assets/grafikler.js') . '" defer></script>';
    alt();
}
function s_toplu(): void
{
    $k = kanalim((int)($_GET['kanal'] ?? 0));
    ust('Toplu yükleme', 'k' . $k['id'], false, [[$k['ad'], 'index.php?s=kanal&id=' . $k['id']]]); ?>
<div class="baslik"><div><h1>Toplu yükleme</h1><p class="soluk">Filmler sırayla yüklenir. Bitene kadar bu sayfayı açık tut.</p></div></div>
<section class="panel ic" id="toplu" data-kanal="<?= $k['id'] ?>">
  <div class="birak buyuk-birak" id="t-birak"><?= ikon('yukle') ?><h3>Filmleri buraya sürükle</h3><p>MP4, MOV, MKV, WEBM ya da AVI. İstediğin kadar dosya seçebilirsin.</p><input type="file" id="t-dosya" accept=".mp4,.m4v,.mov,.mkv,.webm,.avi" class="gizli" multiple><label for="t-dosya" class="dugme">Dosyaları seç</label></div>
  <ol class="t-sira" id="t-sira"></ol>
  <div class="dugmeler sag" id="t-alt" hidden><p id="t-ozet" class="soluk" role="status"></p><button class="ana" id="t-basla">Yüklemeye başla</button><a class="dugme ana" id="t-bitti" href="index.php?s=takvim" hidden>Takvime diz</a></div>
</section>
<script src="assets/toplu.js?v=<?= filemtime(KOK . '/assets/toplu.js') ?>" defer></script>
<?php alt();
}
function oto_dialog(array $k): void
{ ?>
<dialog id="d-oto"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="id" value="<?= $k['id'] ?>">
  <div><h2>Otomatik gönderim</h2><p class="soluk">Tarihi olan ve "Yayına hazır" filmler, yayın gününden 2 gün önce YouTube'a gider ve seçtiğin saatte yayınlanır. Bilgisayarının açık olması gerekmez.</p></div>
  <label class="onay"><input type="checkbox" name="oto" <?= $k['oto'] ? 'checked' : '' ?>> Bu kanalda otomatik gönder</label>
  <div class="ikili"><label>Yayın saati<input type="time" name="oto_saat" value="<?= h($k['oto_saat'] ?: '18:00') ?>" required></label>
  <label>Kategori<select name="oto_kat"><?php foreach (YT_KATEGORILER as $a => $b): ?><option value="<?= $a ?>" <?= (string)$a === $k['oto_kat'] ? 'selected' : '' ?>><?= $b ?></option><?php endforeach ?></select></label></div>
  <label>Videolar çocuklara özel mi?<select name="oto_cocuk"><option value="">Seç</option><option value="1" <?= $k['oto_cocuk'] === 1 ? 'selected' : '' ?>>Evet, çocuklar için yapıldı</option><option value="0" <?= $k['oto_cocuk'] === 0 ? 'selected' : '' ?>>Hayır</option></select></label>
  <label class="onay"><input type="checkbox" name="oto_yapay" <?= $k['oto_yapay'] ? 'checked' : '' ?>> Gerçekçi görünen yapay zekâ görüntüsü ya da sesi var</label>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="oto_ayar">Kaydet</button></div></form></dialog>
<?php }
/** Ana sayfadaki sıradaki yayınlar */
function yaklasanlar(array $videolar): void
{
    $l = array_filter($videolar, fn($v) => $v['durum'] !== 'yayinda' && $v['yayin_tarihi'] && $v['yayin_tarihi'] >= date('Y-m-d'));
    if (!$l) return;
    usort($l, fn($a, $b) => $a['yayin_tarihi'] <=> $b['yayin_tarihi']); ?>
  <section class="panel"><div class="panel-ust"><h2>Sıradaki yayınlar</h2><a class="soluk" href="index.php?s=takvim">Takvim</a></div><ul class="isler"><?php foreach (array_slice($l, 0, 5) as $v): $t = strtotime($v['yayin_tarihi']); ?>
    <li><a href="index.php?s=video&id=<?= $v['id'] ?>"><span class="t-gun"><b><?= date('j', $t) ?></b><?= mb_substr(AYLAR[(int)date('n', $t) - 1], 0, 3) ?></span><span><b><?= h($v['baslik']) ?></b><small><?= $v['link'] !== '' ? 'YouTube\'da sırada' : (($e = array_search(false, hazirlik($v), true)) ? 'Eksik: ' . mb_strtolower(['baslik' => 'Kısa başlık'][$e] ?? HAZIRLIK[$e]) : DURUMLAR[$v['durum']]) ?></small></span><?= halka($v['link'] !== '' ? 100 : (int)round(array_sum(hazirlik($v)) / 6 * 100)) ?></a></li><?php endforeach ?></ul></section>
<?php }
