<?php
// Kapak yarışı: yayındaki filmin kapakları sırayla denenir, en çok tıklanan kalır.
declare(strict_types=1);

const YARIS_BEKLE = 5; // Google'ın tıklama raporu için son kapaktan sonra beklenecek en çok gün

/** YouTube'daki kapağı değiştirir. Başarısızsa kullanıcıya gösterilecek açıklamayı döner. */
function yt_kapak_yaz(int $kanal, string $yt, string $dosya): string
{
    if (!is_file($dosya)) return 'Kapak dosyası bulunamadı.';
    try { [$d] = google('POST', (ayar('yt_yukle') ?: 'https://www.googleapis.com/upload/youtube/v3') . '/thumbnails/set?uploadType=media&videoId=' . $yt, ['Authorization: Bearer ' . yt_erisim($kanal), 'Content-Type: image/jpeg'], (string)file_get_contents($dosya)); }
    catch (Hata $e) { return $e->getCode() === 503 ? 'gecici' : $e->getMessage(); }
    return match (true) { $d === 200 => '', $d === 0 || $d >= 500 || $d === 429 => 'gecici', $d === 403 => 'YouTube kapağı kabul etmedi. Kanalın youtube.com/verify adresinden telefonla doğrulanması gerekiyor olabilir.', default => "YouTube kapağı kabul etmedi ($d)." };
}
function i_yaris_basla(): never
{
    $v = videom((int)($_POST['id'] ?? 0));
    $k = satir('SELECT * FROM kanallar WHERE id=?', [$v['kanal_id']]);
    $don = 'index.php?s=video&id=' . $v['id'] . '#yaris';
    if ($v['link'] === '' || $v['durum'] !== 'yayinda') throw new Hata('Kapak yarışı yayındaki filmde yapılır.');
    if ($k['yt_yetki'] === '') throw new Hata('Kapağı değiştirebilmek için önce kanalın YouTube hesabını bağla.');
    if (deger('SELECT COUNT(*) FROM kapak_yaris WHERE video_id=? AND bitti IS NULL', [$v['id']])) throw new Hata('Bu filmde yarış zaten sürüyor.');
    $gun = in_array((int)($_POST['gun'] ?? 3), [2, 3, 5], true) ? (int)$_POST['gun'] : 3;
    // Şu anki kapak da yarışır.
    $l = array_values(array_filter(secenekler($v['id']), fn($s) => $s['tur'] === 'kapak'));
    $simdi = $v['kapak'] ? depo('kapak/' . $v['kapak']) : '';
    if ($simdi && is_file($simdi) && count($l) < SECENEK_EN && !array_filter($l, fn($s) => is_file(depo('kapak/' . $s['deger'])) && md5_file(depo('kapak/' . $s['deger'])) === md5_file($simdi))) { secenek_ekle($v, 'kapak', kapak_kopya($simdi)); $l = array_values(array_filter(secenekler($v['id']), fn($s) => $s['tur'] === 'kapak')); }
    if (count($l) < 2) throw new Hata('Yarış için en az 2 farklı kapak ekle.');
    $eski = $simdi && is_file($simdi) ? kapak_kopya($simdi) : '';
    $h = yt_kapak_yaz($v['kanal_id'], yt_video_id($v['link']), depo('kapak/' . $l[0]['deger']));
    if ($h !== '') { if ($eski) @unlink(depo('kapak/' . $eski)); throw new Hata($h === 'gecici' ? 'YouTube şu an yanıt vermedi. Birazdan tekrar dene.' : $h); }
    $an = date('Y-m-d H:i:s');
    sorgu('INSERT INTO kapak_yaris (video_id,basla,gun,sira,tur_basla,eski,veri) VALUES (?,?,?,0,?,?,?)', [$v['id'], $an, $gun, $an, $eski, json_encode(array_map(fn($s) => ['s' => $s['id'], 'b' => null, 'e' => null, 'ib' => 0, 'ie' => 0], $l))]);
    yaris_tur((int)db()->lastInsertId(), 0, $an, (int)$v['izlenme']);
    git($don, 'Yarış başladı. Kapaklar ' . $gun . ' günde bir değişecek, sonucu haber vereceğiz.');
}
/** Turu veriye işler: önceki kapak kapanır, yenisi açılır. */
function yaris_tur(int $id, int $sira, string $an, int $izl): void
{
    $l = json_decode((string)deger('SELECT veri FROM kapak_yaris WHERE id=?', [$id]), true);
    if ($sira && isset($l[$sira - 1])) { $l[$sira - 1]['e'] = $an; $l[$sira - 1]['ie'] = $izl; }
    if (isset($l[$sira])) { $l[$sira]['b'] = $an; $l[$sira]['ib'] = $izl; }
    sorgu("UPDATE kapak_yaris SET sira=?, tur_basla=?, veri=?, hata='' WHERE id=?", [$sira, $an, json_encode($l), $id]);
}
/** Her kapağın sonucu: tıklama raporu varsa oran, yoksa saatlik izlenme. */
function yaris_sonuc(array $y): array
{
    $o = [];
    foreach (json_decode($y['veri'], true) as $x) {
        $r = ['s' => $x['s'], 'b' => $x['b'], 'e' => $x['e'], 'g' => 0, 'oran' => null, 'saat' => null];
        if ($x['b']) {
            $e = $x['e'] ?? date('Y-m-d H:i:s');
            // Kapağın değiştiği günler karışık olduğu için yalnızca tam günler sayılır.
            $t = satir('SELECT SUM(gosterim) g, SUM(gosterim*oran) t FROM video_kapak WHERE video_id=? AND gun>? AND gun<?', [$y['video_id'], substr($x['b'], 0, 10), substr($e, 0, 10)]);
            if ($t && $t['g'] > 0) { $r['g'] = (int)$t['g']; $r['oran'] = $t['t'] / $t['g'] * ctr_kat(); }
            $sa = (strtotime($e) - strtotime($x['b'])) / 3600;
            if ($x['e'] && $sa >= 12) $r['saat'] = max(0, $x['ie'] - $x['ib']) / $sa;
        }
        $o[] = $r;
    }
    return $o;
}
/** Zamanlanmış görev: sırası gelen kapağı takar, bitenlerin kazananını seçer. */
function yaris_ilerle(): void
{
    foreach (sorgu("SELECT y.*, v.link, v.izlenme, v.kanal_id, v.baslik, v.kapak, k.kullanici_id, k.yt_yetki FROM kapak_yaris y JOIN videolar v ON v.id=y.video_id JOIN kanallar k ON k.id=v.kanal_id WHERE y.bitti IS NULL")->fetchAll() as $y) {
        $l = json_decode($y['veri'], true);
        $doldu = strtotime($y['tur_basla']) + $y['gun'] * 86400 <= time();
        if ($y['sira'] < count($l)) {
            if (!$doldu) continue;
            $yeni = $y['sira'] + 1;
            if ($yeni < count($l)) {
                $ad = (string)deger('SELECT deger FROM film_secenek WHERE id=?', [$l[$yeni]['s']]);
                $h = $ad === '' ? '' : yt_kapak_yaz($y['kanal_id'], yt_video_id($y['link']), depo('kapak/' . $ad));
                if ($h === 'gecici') continue;
                if ($h !== '') { yaris_kapat($y, null, $h); continue; }
            }
            yaris_tur($y['id'], $yeni, date('Y-m-d H:i:s'), (int)$y['izlenme']);
            continue;
        }
        // Bütün kapaklar denendi; rapor gelsin diye beklenir.
        $r = yaris_sonuc($y);
        $tam = !array_filter($r, fn($x) => $x['g'] < 100);
        if (!$tam && strtotime($y['tur_basla']) + YARIS_BEKLE * 86400 > time()) continue;
        $ne = $tam ? 'oran' : 'saat';
        $a = array_filter($r, fn($x) => $x[$ne] !== null);
        if (!$a) { yaris_kapat($y, null, 'Karşılaştıracak kadar veri oluşmadı.'); continue; }
        usort($a, fn($p, $q) => $q[$ne] <=> $p[$ne]);
        yaris_kapat($y, $a[0]);
    }
}
function yaris_kapat(array $y, ?array $kazanan, string $hata = ''): void
{
    $ad = $kazanan ? (string)deger('SELECT deger FROM film_secenek WHERE id=?', [$kazanan['s']]) : '';
    $f = $ad !== '' ? $ad : $y['eski'];
    if ($f !== '') {
        $h = yt_kapak_yaz($y['kanal_id'], yt_video_id($y['link']), depo('kapak/' . $f));
        if ($h === 'gecici') return; // Bir saat sonra yeniden denenir
        if ($h === '') kapak_koy(['id' => $y['video_id'], 'kapak' => $y['kapak']], depo('kapak/' . $f)); elseif ($hata === '') $hata = $h;
    }
    if ($ad !== '' && $hata === '') sorgu("UPDATE film_secenek SET secili=(id=?) WHERE video_id=? AND tur='kapak'", [$kazanan['s'], $y['video_id']]);
    sorgu('UPDATE kapak_yaris SET bitti=?, kazanan=?, hata=?, eski=? WHERE id=?', [date('Y-m-d H:i:s'), $hata === '' && $kazanan ? $kazanan['s'] : null, mb_substr($hata, 0, 250), '', $y['id']]);
    if ($y['eski'] && is_file($e = depo('kapak/' . $y['eski']))) unlink($e);
    bildir((int)$y['kullanici_id'], 'yaris-' . $y['id'], $hata === '' && $kazanan ? 'Kapak yarışı bitti 🏆' : 'Kapak yarışı durdu', '“' . $y['baslik'] . '”: ' . ($hata === '' && $kazanan ? 'en iyi kapak seçildi ve YouTube\'a takıldı.' . ($kazanan['oran'] !== null ? ' Tıklama oranı ' . yuzde((float)$kazanan['oran']) . '.' : '') : $hata . ' Eski kapağın geri takıldı.'), 'index.php?s=video&id=' . $y['video_id'] . '#yaris');
}
function i_yaris_bitir(): never
{
    $v = videom((int)($_POST['id'] ?? 0));
    $y = satir('SELECT y.*, v.link, v.kanal_id, v.baslik, v.kapak, k.kullanici_id FROM kapak_yaris y JOIN videolar v ON v.id=y.video_id JOIN kanallar k ON k.id=v.kanal_id WHERE y.video_id=? AND y.bitti IS NULL', [$v['id']]) ?? throw new Hata('Süren bir yarış yok.');
    yaris_kapat($y, null, 'Yarışı sen bitirdin.');
    if (deger('SELECT bitti FROM kapak_yaris WHERE id=?', [$y['id']]) === null) throw new Hata('YouTube şu an yanıt vermedi. Birazdan tekrar dene.');
    git('index.php?s=video&id=' . $v['id'] . '#yaris', 'Yarış bitirildi, eski kapağın geri takıldı.');
}
function yaris_paneli(array $v): void
{
    if ($v['link'] === '' || $v['durum'] !== 'yayinda') return;
    $y = satir('SELECT * FROM kapak_yaris WHERE video_id=? ORDER BY id DESC LIMIT 1', [$v['id']]);
    $n = (int)deger("SELECT COUNT(*) FROM film_secenek WHERE video_id=? AND tur='kapak'", [$v['id']]);
    $bagli = (string)deger('SELECT yt_yetki FROM kanallar WHERE id=?', [$v['kanal_id']]) !== ''; ?>
<section class="panel" id="yaris"><div class="panel-ust"><div><h2>Kapak yarışı</h2><p class="soluk"><?= $y && !$y['bitti'] ? 'Kapaklar YouTube\'da sırayla deneniyor' : 'Kapaklarını YouTube\'da sırayla dener, en çok tıklananı bırakır' ?></p></div>
<?php if ($y && !$y['bitti']): ?><form method="post" data-onay="Yarış bitecek ve filmin eski kapağı geri takılacak." data-onay-dugme="Yarışı bitir"><?= csrf() ?><input type="hidden" name="islem" value="yaris_bitir"><input type="hidden" name="id" value="<?= $v['id'] ?>"><button>Yarışı bitir</button></form><?php endif ?></div>
<?php if ($y && ($r = yaris_sonuc($y))): $en = max(array_map(fn($x) => (float)$x['oran'], $r)) ?: 1; ?><ul class="yr"><?php foreach ($r as $i => $x): $su = !$y['bitti'] && $i === (int)$y['sira']; ?><li class="<?= $y['kazanan'] === $x['s'] ? 'kazanan' : ($su ? 'su-an' : '') ?>"><span class="kare"><?= deger('SELECT 1 FROM film_secenek WHERE id=?', [$x['s']]) ? '<img src="index.php?s=medya&t=secenek&id=' . $v['id'] . '&k=' . $x['s'] . '" alt="" loading="lazy">' : ikon('resim') ?></span><b><?= $x['oran'] !== null ? yuzde((float)$x['oran']) . ' tıklama' : ($x['saat'] !== null ? 'Saatte ' . number_format($x['saat'], 1, ',', '.') . ' izlenme' : ($x['b'] ? 'Veri bekleniyor' : 'Sırada')) ?></b><small class="soluk"><?= $y['kazanan'] === $x['s'] ? 'Kazandı, YouTube\'da bu var' : ($su ? 'Şu an YouTube\'da' : ($x['g'] ? sayi($x['g']) . ' gösterim' : ($x['b'] ? date('d.m', strtotime($x['b'])) . ' günü başladı' : ''))) ?></small></li><?php endforeach ?></ul>
<?php if (!$y['bitti'] && $y['sira'] >= count($r)): ?><p class="soluk yol-son">Hepsi denendi. Google'ın tıklama raporu 2-3 gün geriden geliyor, gelince kazanan seçilecek.</p><?php elseif ($y['bitti'] && $y['hata']): ?><p class="soluk yol-son"><?= h($y['hata']) ?></p><?php endif; endif;
    if (!$y || $y['bitti']): ?><div class="ic"><?php if (!$bagli): ?><p class="soluk">Kapağı değiştirebilmek için kanalın YouTube hesabı bağlı olmalı.</p><a class="dugme" href="index.php?s=kanal-ekle&kanal=<?= $v['kanal_id'] ?>">Kanalı bağla</a><?php elseif ($n < 1 || ($n < 2 && !$v['kapak'])): ?><p class="soluk">Önce yukarıdaki "Kapak ekle" kutusundan en az bir farklı kapak ekle. Şu anki kapağın da yarışır.</p><?php else: ?><form method="post" class="yr-basla" data-onay="YouTube'daki kapak yarış boyunca kendiliğinden değişecek. İstediğin an bitirebilirsin." data-onay-dugme="Yarışı başlat"><?= csrf() ?><input type="hidden" name="islem" value="yaris_basla"><input type="hidden" name="id" value="<?= $v['id'] ?>"><label>Her kapak kaç gün kalsın?<select name="gun"><option value="2">2 gün</option><option value="3" selected>3 gün</option><option value="5">5 gün</option></select></label><button class="ana"><?= $y ? 'Yeniden yarıştır' : 'Yarışı başlat' ?></button></form><?php endif ?></div><?php endif ?></section>
<?php }
