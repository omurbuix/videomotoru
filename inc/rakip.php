<?php
// Benzer kanalların takibi: kendi ortalamasının çok üstüne çıkan filmler öne çıkar.
declare(strict_types=1);

const RAKIP_EN = 10;

function rakip_tazele(array $l): void
{
    foreach (array_chunk($l, 50) as $grup) {
        $g = array_column(yt_istek('channels', ['part' => 'snippet,statistics', 'id' => implode(',', array_unique(array_column($grup, 'yt_id'))), 'maxResults' => 50]), null, 'id');
        foreach ($grup as $r) {
            $k = $g[$r['yt_id']] ?? null;
            if (!$k) { sorgu('UPDATE rakipler SET zaman=? WHERE id=?', [date('Y-m-d H:i:s'), $r['id']]); continue; }
            $s = $k['statistics'] ?? [];
            sorgu('UPDATE rakipler SET ad=?, abone=?, izlenme=?, zaman=? WHERE id=?', [mb_substr($k['snippet']['title'] ?? $r['ad'], 0, 120), empty($s['hiddenSubscriberCount']) ? ($s['subscriberCount'] ?? null) : null, $s['viewCount'] ?? null, date('Y-m-d H:i:s'), $r['id']]);
            try { $p = yt_istek('playlistItems', ['part' => 'snippet,contentDetails', 'playlistId' => 'UU' . substr($r['yt_id'], 2), 'maxResults' => 30]); } catch (Hata $e) { if ($e->getCode() === 404) continue; throw $e; }
            $id = array_values(array_filter(array_map(fn($o) => (string)($o['contentDetails']['videoId'] ?? ''), $p), fn($x) => preg_match('/^[\w-]{11}$/', $x)));
            if (!$id) continue;
            foreach (yt_istek('videos', ['part' => 'snippet,statistics,contentDetails', 'id' => implode(',', $id), 'maxResults' => 50]) as $v)
                sorgu('REPLACE INTO rakip_film (rakip_id,yt,baslik,izlenme,yayin,sure,zaman) VALUES (?,?,?,?,?,?,?)', [$r['id'], $v['id'], mb_substr($v['snippet']['title'] ?? '', 0, 200), (int)($v['statistics']['viewCount'] ?? 0), date('Y-m-d H:i:s', strtotime($v['snippet']['publishedAt'] ?? 'now')), yt_sure($v['contentDetails']['duration'] ?? ''), date('Y-m-d H:i:s')]);
        }
    }
}
/** Zamanlanmış görev: günde bir tazeler, tazelenmeyen veriyi 29 günde siler. */
function rakip_gunluk(): void
{
    if (sistem('yt_anahtar') === '') return;
    sorgu('DELETE FROM rakip_film WHERE zaman < ?', [date('Y-m-d H:i:s', time() - 86400 * 29)]);
    $l = sorgu('SELECT r.* FROM rakipler r JOIN kullanicilar u ON u.id=r.kullanici_id AND u.aktif=1 WHERE r.zaman IS NULL OR r.zaman < ? ORDER BY r.zaman LIMIT 100', [date('Y-m-d H:i:s', time() - 82800)])->fetchAll();
    try { if ($l) rakip_tazele($l); } catch (Hata $e) { error_log('Rakip: ' . $e->getMessage()); }
}
function i_rakip_ekle(): never
{
    if (deger('SELECT COUNT(*) FROM rakipler WHERE kullanici_id=?', [ben()['id']]) >= RAKIP_EN) throw new Hata('En fazla ' . RAKIP_EN . ' kanal takip edebilirsin. Birini çıkarıp yenisini ekle.');
    $iz = 'u' . ben()['id'];
    if (deger("SELECT COUNT(*) FROM denemeler WHERE ip=? AND tur='kurbak' AND zaman > NOW() - INTERVAL 15 MINUTE", [$iz]) >= 15) throw new Hata('Çok fazla arama yaptın. 15 dakika sonra tekrar dene.');
    sorgu("INSERT INTO denemeler (ip,tur) VALUES (?,'kurbak')", [$iz]);
    $k = yt_kanal_bul(metin('link', 300));
    if (satir('SELECT id FROM rakipler WHERE kullanici_id=? AND yt_id=?', [ben()['id'], $k['id']])) throw new Hata($k['ad'] . ' zaten listende.');
    sorgu('INSERT INTO rakipler (kullanici_id,yt_id,ad,resim,abone,izlenme) VALUES (?,?,?,?,?,?)', [ben()['id'], $k['id'], $k['ad'], $k['resim'], $k['abone'], $k['izlenme']]);
    rakip_tazele([satir('SELECT * FROM rakipler WHERE id=?', [(int)db()->lastInsertId()])]);
    git('index.php?s=rakipler', $k['ad'] . ' takibe alındı.');
}
function i_rakip_sil(): never { sorgu('DELETE FROM rakipler WHERE id=? AND kullanici_id=?', [(int)($_POST['id'] ?? 0), ben()['id']]); git('index.php?s=rakipler', 'Kanal takipten çıkarıldı.'); }
function i_rakip_fikir(): never
{
    $k = kanalim((int)($_POST['kanal'] ?? 0));
    $f = satir('SELECT f.*, r.ad FROM rakip_film f JOIN rakipler r ON r.id=f.rakip_id WHERE f.yt=? AND r.kullanici_id=? LIMIT 1', [metin('yt', 11), ben()['id']]) ?? throw new Hata('Film bulunamadı.');
    sorgu("INSERT INTO videolar (kanal_id,sira,baslik,aciklama,etiketler,link,durum,notlar) VALUES (?,?,?,'','','','taslak',?)", [$k['id'], 1 + (int)deger('SELECT MAX(sira) FROM videolar WHERE kanal_id=?', [$k['id']]), mb_substr('Fikir: ' . $f['baslik'], 0, 200), "İlham: {$f['ad']}\nhttps://youtu.be/{$f['yt']}\n" . sayi($f['izlenme']) . ' izlenme. Aynısını değil, kendi yorumunu yap.']);
    git('index.php?s=pano', 'Fikir panoya eklendi. Adını kendi filmine göre değiştir.');
}
function s_rakipler(): void
{
    $l = sorgu('SELECT * FROM rakipler WHERE kullanici_id=? ORDER BY ad', [ben()['id']])->fetchAll();
    if (!empty($GLOBALS['GIZLI'])) { // Kendi gizli kanalını rakiplere eklemişse adı buradan görünmesin
        $kilitli = surpriz_kilitli() ?: [0];
        $g = surpriz_ham(fn() => sorgu('SELECT yt_id FROM kanallar WHERE id IN (' . implode(',', $kilitli) . ')')->fetchAll(PDO::FETCH_COLUMN));
        $l = array_values(array_filter($l, fn($r) => !in_array($r['yt_id'], $g, true)));
    }
    $kanallar = sorgu('SELECT id, ad FROM kanallar WHERE kullanici_id=? ORDER BY ad', [ben()['id']])->fetchAll();
    $film = [];
    $orta = [];
    foreach ($l as $r) {
        $f = sorgu('SELECT * FROM rakip_film WHERE rakip_id=? ORDER BY yayin DESC', [$r['id']])->fetchAll();
        // Son iki günün filmi henüz oturmadığı için ortancaya katılmaz.
        $x = array_map('intval', array_column(array_filter($f, fn($v) => strtotime($v['yayin']) < time() - 172800), 'izlenme'));
        sort($x);
        $orta[$r['id']] = $x ? $x[intdiv(count($x), 2)] : 0;
        foreach ($f as $v) $film[] = $v + ['r' => $r, 'kat' => $orta[$r['id']] > 0 ? $v['izlenme'] / $orta[$r['id']] : 0];
    }
    $patlayan = array_filter($film, fn($v) => $v['kat'] >= 2 && $v['izlenme'] >= 500);
    usort($patlayan, fn($a, $b) => $b['kat'] <=> $a['kat']);
    ust('Rakipler', 'rakipler'); ?>
<div class="baslik"><div><h1>Rakip takibi</h1><p class="soluk">Benzer kanalları ekle. Kendi normalinin çok üstüne çıkan filmlerini burada görürsün.</p></div></div>
<section class="panel ic"><form method="post" class="kur-bul"><?= csrf() ?><label class="ara"><?= ikon('ara') ?><input name="link" aria-label="Kanal linki ya da @adı" placeholder="youtube.com/@benzerkanal" maxlength="300" required autocapitalize="none" spellcheck="false" value="<?= eski('rakip_ekle', 'link') ?>"></label><button class="ana" name="islem" value="rakip_ekle">Takibe al</button></form></section>
<?php if (!$l): ?><div class="panel bos"><?= ikon('goz') ?><h2>Henüz kanal eklemedin</h2><p class="soluk">Senin gibi film yapan 3 ile 5 kanal eklemek iyi bir başlangıç. En fazla <?= RAKIP_EN ?> kanal eklenir.</p></div>
<?php else: ?><ul class="rk-kanal"><?php foreach ($l as $r): ?><li class="panel"><a class="kimlik" href="https://www.youtube.com/channel/<?= h($r['yt_id']) ?>" target="_blank" rel="noopener"><?= avatar(['ad' => $r['ad'], 'yt_resim' => $r['resim']]) ?><span><b><?= h($r['ad']) ?></b><small class="soluk"><?= kisa($r['abone']) ?> abone, filmin normali <?= kisa($orta[$r['id']]) ?> izlenme</small></span></a><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="yalin" name="islem" value="rakip_sil" aria-label="<?= h($r['ad']) ?> kanalını çıkar">Çıkar</button></form></li><?php endforeach ?></ul>
<div class="panel-ust ara-ust"><h2>Patlayan filmler</h2><span class="soluk">Son 30 filmin içinde</span></div>
<?php if (!$patlayan): ?><div class="panel bos"><h2>Şu an patlayan film yok</h2><p class="soluk">Bir film kanalının normalinin en az 2 katı izlenince burada çıkar. Liste her gün tazelenir.</p></div>
<?php else: ?><ul class="rk-film"><?php foreach (array_slice($patlayan, 0, 24) as $v): ?><li class="panel"><a href="https://www.youtube.com/watch?v=<?= h($v['yt']) ?>" target="_blank" rel="noopener"><span class="kare"><img src="https://i.ytimg.com/vi/<?= h($v['yt']) ?>/mqdefault.jpg" alt="" loading="lazy" referrerpolicy="no-referrer"><em><?= number_format($v['kat'], 1, ',', '') ?> kat</em></span><b><?= h($v['baslik']) ?></b></a><p class="soluk"><?= h($v['r']['ad']) ?>, <?= kisa((int)$v['izlenme']) ?> izlenme, <?= once($v['yayin']) ?></p>
  <?php if ($kanallar): ?><form method="post"><?= csrf() ?><input type="hidden" name="yt" value="<?= h($v['yt']) ?>"><?php if (count($kanallar) > 1): ?><select name="kanal" aria-label="Kanal"><?php foreach ($kanallar as $k): ?><option value="<?= $k['id'] ?>"><?= h($k['ad']) ?></option><?php endforeach ?></select><?php else: ?><input type="hidden" name="kanal" value="<?= $kanallar[0]['id'] ?>"><?php endif ?><button name="islem" value="rakip_fikir"><?= ikon('arti') ?>Fikir olarak ekle</button></form><?php endif ?></li><?php endforeach ?></ul><?php endif; endif;
    alt();
}
