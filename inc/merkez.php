<?php
// Ana sayfanın canlı merkezi, kanal sağlığı, canlı akış ve film panosu.
declare(strict_types=1);

/* ---------- Kanal sağlığı ---------- */

/** Dönen: [toplam puan ya da null, [[ad, puan, açıklama, adres]]]. Yalnızca verisi olan başlıklar sayılır. */
function saglik(array $kanallar, array $videolar): array
{
    $id = array_map('intval', array_column($kanallar, 'id'));
    if (!$id) return [null, []];
    $yer = implode(',', $id);
    $l = [];
    $yayin = array_filter($videolar, fn($v) => $v['durum'] === 'yayinda' && $v['yayin_tarihi'] && $v['yayin_tarihi'] <= date('Y-m-d'));
    if ($yayin) {
        $n = count(array_filter($yayin, fn($v) => $v['yayin_tarihi'] > date('Y-m-d', strtotime('-28 days'))));
        $l[] = ['Yayın düzeni', min(100, (int)round($n / (4 * count($id)) * 100)), "Son 28 günde $n film", 'index.php?s=takvim'];
    }
    $g = gunluk($kanallar);
    if (count($g) >= 14) {
        $x = array_column($g, 1);
        $bu = array_sum(array_slice($x, -7));
        $on = array_sum(array_slice($x, -14, 7));
        if ($on > 0) $l[] = ['İzlenme gidişi', max(0, min(100, (int)round(60 + ($bu / $on - 1) * 100))), ($bu >= $on ? 'Geçen haftadan %' . sayi(($bu / $on - 1) * 100) . ' fazla' : 'Geçen haftadan %' . sayi((1 - $bu / $on) * 100) . ' az'), 'index.php?s=analiz'];
    }
    $iz = array_sum(array_map(fn($v) => $v['begeni'] !== null ? (int)$v['izlenme'] : 0, $yayin));
    if ($iz >= 500) { $o = array_sum(array_column($yayin, 'begeni')) / $iz * 100; $l[] = ['İzleyici ilgisi', min(100, (int)round($o / 4 * 100)), 'Her 100 izleyenin ' . number_format($o, 1, ',', '.') . ' tanesi beğenmiş', 'index.php?s=analiz']; }
    $y = satir("SELECT COUNT(*) n, COALESCE(SUM(cevaplandi OR gizli),0) c FROM yorumlar WHERE kanal_id IN ($yer) AND tur='soru' AND zaman > ?", [date('Y-m-d H:i:s', strtotime('-60 days'))]);
    if ($y['n']) $l[] = ['Yorum cevaplama', (int)round($y['c'] / $y['n'] * 100), "{$y['n']} sorunun {$y['c']} tanesi cevaplı", 'index.php?s=yorumlar'];
    usort($yayin, fn($a, $b) => $b['yayin_tarihi'] <=> $a['yayin_tarihi']);
    if ($s = array_slice($yayin, 0, 20)) { $n = count(array_filter($s, fn($v) => mb_strlen(trim($v['aciklama'])) >= 40)); $l[] = ['Film bilgileri', (int)round($n / count($s) * 100), 'Son ' . count($s) . " filmin $n tanesinde açıklama var", 'index.php?s=kanal&id=' . $id[0]]; }
    return [$l ? (int)round(array_sum(array_column($l, 1)) / count($l)) : null, $l];
}
function saglik_karti(array $kanallar, array $videolar): bool
{
    [$p, $l] = saglik($kanallar, $videolar);
    if ($p === null) return false;
    $not = $p >= 80 ? 'Çok iyi' : ($p >= 60 ? 'İyi' : ($p >= 40 ? 'Geliştirilebilir' : 'İlgi bekliyor')); ?>
<section class="panel saglik"><div class="panel-ust"><div class="pb"><span class="ib r-yesil"><?= ikon('nabiz') ?></span><h2>Kanal sağlığı</h2></div></div>
<div class="sg-ic"><div class="sg-ozet"><div class="sg-halka" style="--y:<?= $p ?>;--h:var(--r-<?= $p >= 60 ? 'yesil' : ($p >= 40 ? 'sari' : 'pembe') ?>)" role="img" aria-label="Puan 100 üzerinden <?= $p ?>"><b data-say="<?= $p ?>"><?= $p ?></b></div><div><b><?= $not ?></b><small class="soluk">100 üzerinden puan</small></div></div>
<ul><?php foreach ($l as [$ad, $x, $acik, $u]): ?><li><a href="<?= h($u) ?>" title="<?= h($acik) ?>"><span><b><?= $ad ?></b><small><?= h($acik) ?></small></span><em><?= $x ?></em><i style="--y:<?= $x ?>;--h:var(--r-<?= $x >= 60 ? 'yesil' : ($x >= 40 ? 'sari' : 'pembe') ?>)"></i></a></li><?php endforeach ?></ul></div></section>
<?php return true;
}

/* ---------- Komuta merkezi ---------- */

function kivilcim(array $x, string $renk): string
{
    if (count($x) < 3) return '';
    $e = max(1, max($x));
    $o = '';
    foreach ($x as $i => $d) $o .= '<i style="height:' . max(6, round($d / $e * 100)) . '%"></i>';
    return '<span class="kiv r-' . $renk . '" aria-hidden="true">' . $o . '</span>';
}
function renk_kutu(string $renk, string $ikon, string $ad, string $deger, string $alt, string $u, array $cizgi = []): void
{ ?><a class="rk r-<?= $renk ?>" href="<?= h($u) ?>"><span class="ib r-<?= $renk ?>"><?= ikon($ikon) ?></span><?= kivilcim($cizgi, $renk) ?><span class="rk-ad"><?= $ad ?></span><strong><?= $deger ?></strong><?= $alt ?></a><?php }

function merkez(array $kanallar, array $videolar, array $bekleyen, array $oneri): void
{
    $g = gunluk($kanallar);
    $son7 = array_sum(array_column(array_slice($g, -7), 1));
    $on7 = array_sum(array_column(array_slice($g, -14, 7), 1));
    $sirada = array_filter($videolar, fn($v) => $v['durum'] !== 'yayinda' && $v['yayin_tarihi'] && $v['yayin_tarihi'] >= date('Y-m-d'));
    usort($sirada, fn($a, $b) => $a['yayin_tarihi'] <=> $b['yayin_tarihi']);
    $kid = array_column($kanallar, null, 'id');
    $yayinda = array_filter($videolar, fn($v) => $v['durum'] === 'yayinda' && $v['yayin_tarihi']);
    usort($yayinda, fn($a, $b) => [$b['yayin_tarihi'], $b['id']] <=> [$a['yayin_tarihi'], $a['id']]);
    $bas = $sirada[0] ?? $yayinda[0] ?? $videolar[0] ?? null;
    $kapak = $bas ? kapak_url($bas) : '';
    $an = $sirada ? yayin_saati($kid[$bas['kanal_id']], $bas['yayin_tarihi']) : 0;
    $bagli = count(array_filter($kanallar, fn($k) => $k['yt_yetki'] !== ''));
    $yorum = bekleyen_yorum(ben()['id']);
    $hazir = count(array_filter($videolar, fn($v) => $v['durum'] === 'hazir' && $v['link'] === ''));
    $claude = (int)deger('SELECT COUNT(*) FROM api_anahtar WHERE kullanici_id=? AND (bitis IS NULL OR bitis>?)', [ben()['id'], date('Y-m-d H:i:s')]);
    $tarihsiz = count(array_filter($videolar, fn($v) => $v['durum'] !== 'yayinda' && !$v['yayin_tarihi']));
    // Düğüm: [ad, açıklama, ikon, renk, adres, sorun var mı]
    $dugum = [
        ['YouTube', $bagli === count($kanallar) ? ($bagli > 1 ? "$bagli kanal bağlı" : 'Hesap bağlı') : (count($kanallar) - $bagli) . ' kanal bağlı değil', 'video', 'pembe', $bagli === count($kanallar) ? 'index.php?s=analiz' : 'index.php?s=kanal-ekle', $bagli !== count($kanallar)],
        ['Yorumlar', $yorum ? "$yorum cevap bekliyor" : 'Hepsi tamam', 'yorum', 'mavi', 'index.php?s=yorumlar', $yorum > 0],
        ['Takvim', $sirada ? count($sirada) . ' film sırada' : 'Sırada film yok', 'takvim', 'sari', 'index.php?s=takvim', !$sirada],
        ['Film panosu', $hazir ? "$hazir film hazır" : ($tarihsiz ? "$tarihsiz film hazırlanıyor" : 'Hazırlıkta film yok'), 'pano', 'mor', 'index.php?s=pano', false],
        ['Depo', boyut(kullanim(ben()['id'])) . ' dolu', 'depo', 'yesil', 'index.php?s=hesap', false],
        ['Claude', $claude ? "$claude açık link" : 'Bağlı değil', 'yildiz', 'turuncu', 'index.php?s=claude', false],
    ];
    // Dikkat listesi: [önem 0-2, başlık, açıklama, ikon, adres]
    $dikkat = [];
    foreach ($kanallar as $k) if ($k['yt_hata']) $dikkat[] = [0, $k['ad'] . ' güncellenemiyor', $k['yt_hata'], 'yenile', 'index.php?s=kanal&id=' . $k['id']];
    foreach ($kanallar as $k) foreach (plan_yuvalari($k, 3) as [$pg, $ps, $pz, $pv]) if ($pz < time() + 72 * 3600 && ($e = plan_eksigi($k, $pv)) !== '') $dikkat[] = [$pz < time() + 86400 ? 0 : 1, gun_adi($pg) . ' ' . $ps . ' yayını hazır değil', ($pv['baslik'] ?? $k['ad']) . ': ' . $e, 'takvim', $pv ? 'index.php?s=video&id=' . $pv['id'] : 'index.php?s=kanal&id=' . $k['id']];
    foreach ($bekleyen as [$v, $s, $is, $ik]) $dikkat[] = [$v['oto_hata'] !== '' || $s === 0 ? 0 : 1, $is, $v['baslik'], $ik, 'index.php?s=video&id=' . $v['id']];
    foreach ($kanallar as $k) if ($k['yt_yetki'] === '' && yt_gonderim_acik()) $dikkat[] = [1, $k['ad'] . ' bağlı değil', 'Kazanç ve izlenme saati için hesabı bağla', 'dis', 'index.php?s=kanal-ekle&kanal=' . $k['id']];
    foreach ($oneri as [, $ik, $ad, $metin, $u]) $dikkat[] = [str_contains($u, 'yorumlar') ? 1 : 2, $ad, $metin, $ik, $u];
    usort($dikkat, fn($a, $b) => $a[0] <=> $b[0]);
    $onem = [['Acil', 'pembe'], ['Sırada', 'sari'], ['Fırsat', 'yesil']]; ?>
<section class="merkez" aria-label="Komuta merkezi">
<div class="mz-yan">
  <section class="panel mz-izl"><div class="panel-ust"><div class="pb"><span class="ib r-sari"><?= ikon('grafik') ?></span><h2>İzlenme</h2></div><span class="mz-sure">Son 7 gün</span></div>
    <div class="mz-buyuk"><strong <?= count($g) ? 'data-say="' . $son7 . '"' : '' ?>><?= count($g) ? sayi($son7) : '–' ?></strong><?php if ($on7 > 0): $f = ($son7 / $on7 - 1) * 100; ?><em class="<?= $f >= 0 ? 'iyi' : 'dusuk' ?>"><?= ikon($f >= 0 ? 'artis' : 'azalis') ?>%<?= sayi(abs($f)) ?></em><?php endif ?></div>
    <?php if (count($g) >= 3): $x = array_column(array_slice($g, -14), 1); $e = max(1, max($x)); $n = count($x) - 1; $nk = implode(' ', array_map(fn($d, $i) => round($i / $n * 300, 1) . ',' . round(74 - $d / $e * 64, 1), $x, array_keys($x))); ?><svg class="mz-alan" viewBox="0 0 300 80" preserveAspectRatio="none" role="img" aria-label="Son 14 günün günlük izlenmesi"><defs><linearGradient id="mzg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" class="mg1"/><stop offset="1" class="mg2"/></linearGradient></defs><polygon points="0,80 <?= $nk ?> 300,80" fill="url(#mzg)"/><polyline points="<?= $nk ?>" vector-effect="non-scaling-stroke"/></svg><?php else: ?><p class="soluk ic">Grafik birkaç gün içinde burada çizilecek.</p><?php endif ?></section>
  <?php saglik_karti($kanallar, $videolar) ?>
</div>
<div class="mz-sahne"><svg class="mz-hat" viewBox="0 0 600 560" preserveAspectRatio="none" aria-hidden="true"><?php foreach ([[300, 60], [520, 165], [520, 395], [300, 500], [80, 395], [80, 165]] as $i => [$x, $y]): ?><path d="M300 280 L<?= $x ?> <?= $y ?>" class="<?= $dugum[$i][5] ? 'sorun' : '' ?>" style="--g:<?= $i * -.7 ?>s"/><?php endforeach ?></svg>
  <div class="makara"><svg viewBox="0 0 320 320" aria-hidden="true"><defs><linearGradient id="mk1" x1="0" y1="0" x2="1" y2="1"><stop offset="0" class="m-a"/><stop offset=".5" class="m-b"/><stop offset="1" class="m-c"/></linearGradient></defs><circle cx="160" cy="160" r="156" class="m-serit"/><circle cx="160" cy="160" r="156" class="m-delik"/><path fill="url(#mk1)" fill-rule="evenodd" d="M160 18a142 142 0 1 1 0 284a142 142 0 1 1 0-284Z<?php for ($i = 0; $i < 6; $i++) { $a = deg2rad($i * 60); $x = 160 + 112 * sin($a); $y = 160 - 112 * cos($a); echo 'M' . round($x - 21, 1) . ' ' . round($y, 1) . 'a21 21 0 1 0 42 0a21 21 0 1 0-42 0Z'; } ?>"/><circle cx="160" cy="160" r="141" class="m-parlak"/></svg>
    <?php if ($bas): ?><a class="mk-orta" href="index.php?s=video&id=<?= $bas['id'] ?>" aria-label="<?= h($bas['baslik']) ?>"><?= $kapak ? '<img src="' . h($kapak) . '" alt="">' : ikon('oynat') ?></a><?php endif ?></div>
  <ul class="mz-dugum"><?php foreach ($dugum as $i => [$ad, $acik, $ik, $renk, $u, $s]): ?><li class="d<?= $i ?>"><a href="<?= h($u) ?>"><span class="ib r-<?= $renk ?>"><?= ikon($ik) ?></span><span><b><?= $ad ?></b><small><?= h($acik) ?></small></span><i class="<?= $s ? 'uyar' : '' ?>"></i></a></li><?php endforeach ?></ul>
  <?php if ($bas): ?><p class="mz-alt"><small><?= $sirada ? 'Sıradaki film' : 'Son yayınlanan film' ?></small><b><?= h($bas['baslik']) ?></b><?php if ($an > time()): ?><span data-geri="<?= $an ?>"><?= date('d.m.Y H:i', $an) ?></span><?php elseif ($bas['yayin_tarihi']): ?><span><?= date('d.m.Y', strtotime($bas['yayin_tarihi'])) ?></span><?php endif ?></p><?php endif ?></div>
<div class="mz-yan">
  <section class="panel mz-kanal"><div class="panel-ust"><div class="pb"><span class="ib r-mavi"><?= ikon('oynat') ?></span><h2>Kanallar</h2></div><a class="soluk" href="index.php?s=kanal-ekle">Kanal ekle</a></div>
    <ul><?php foreach (array_slice($kanallar, 0, 4) as $i => $k): $kg = array_sum(array_column(array_slice(gunluk([$k]), -7), 1)); ?><li class="r-<?= ['yesil', 'mor', 'mavi', 'sari'][$i] ?>"><a href="index.php?s=kanal&id=<?= $k['id'] ?>"><?= avatar($k) ?><span><b><?= h($k['ad']) ?></b><small><?= kisa($k['abone']) ?> abone</small></span><span class="s"><b><?= kisa($k['izlenme']) ?></b><?php if ($kg): ?><small class="iyi">+<?= kisa($kg) ?></small><?php endif ?></span></a></li><?php endforeach ?><?php foreach (surpriz_kilitli() as $g): ?><li><a href="index.php?s=surpriz&id=<?= $g ?>"><?= surpriz_resim() ?><span><b><?= SURPRIZ ?></b><small>Kilitli</small></span></a></li><?php endforeach ?></ul></section>
  <section class="panel mz-dikkat"><div class="panel-ust"><div class="pb"><span class="ib r-pembe"><?= ikon('zil') ?></span><h2>Dikkat isteyenler</h2></div><?php if ($dikkat): ?><span class="sayac"><?= count($dikkat) ?></span><?php endif ?></div>
    <?php if (!$dikkat): ?><p class="soluk ic">Her şey yolunda, bekleyen işin yok.</p><?php else: ?><ul><?php foreach (array_slice($dikkat, 0, 5) as [$o, $ad, $metin, $ik, $u]): ?><li><a href="<?= h($u) ?>"><span class="ib r-<?= $onem[$o][1] ?>"><?= ikon($ik) ?></span><span><b><?= h($ad) ?></b><small><?= h($metin) ?></small></span><em class="r-<?= $onem[$o][1] ?>"><?= $onem[$o][0] ?></em></a></li><?php endforeach ?></ul><?php endif ?></section>
</div></section>
<?php }
function merkez_rakamlar(array $kanallar, array $videolar): void
{
    $iz = array_column(array_slice(gunluk($kanallar), -12), 1);
    $yer = implode(',', array_map('intval', array_column($kanallar, 'id')));
    $ab = [];
    $o = null;
    foreach (sorgu("SELECT gun, SUM(abone) a FROM kanal_gun WHERE kanal_id IN ($yer) AND abone IS NOT NULL AND gun >= CURDATE() - INTERVAL 13 DAY GROUP BY gun HAVING COUNT(*)=? ORDER BY gun", [count($kanallar)]) as $g) { if ($o !== null) $ab[] = max(0, $g['a'] - $o); $o = $g['a']; }
    $h = [];
    for ($i = 11; $i >= 0; $i--) $h[] = count(array_filter($videolar, fn($v) => $v['yayin_tarihi'] && $v['durum'] === 'yayinda' && $v['yayin_tarihi'] > date('Y-m-d', strtotime('-' . ($i + 1) * 7 . ' days')) && $v['yayin_tarihi'] <= date('Y-m-d', strtotime('-' . $i * 7 . ' days'))));
    $top = fn(string $a) => array_filter(array_column($kanallar, $a), 'is_int') ? array_sum(array_column($kanallar, $a)) : null;
    $dolu = kullanim(ben()['id']);
    echo '<div class="rk-dizi">';
    renk_kutu('mor', 'goz', 'Toplam izlenme', sayi($top('izlenme')), artis($kanallar, 'izlenme'), 'index.php?s=analiz', $iz);
    renk_kutu('yesil', 'kisiler', 'Toplam abone', sayi($top('abone')), artis($kanallar, 'abone'), 'index.php?s=kazanc', $ab);
    renk_kutu('sari', 'video', 'Film', sayi(count($videolar)), '<p class="artis">Son 7 günde ' . end($h) . ' yayın</p>', 'index.php?s=pano', $h);
    renk_kutu('mavi', 'depo', 'Depolama', boyut($dolu), '<p class="artis">' . (ben()['kota_gb'] ? ben()['kota_gb'] . ' GB kotanın %' . sayi($dolu / (ben()['kota_gb'] * GB) * 100) . ' kadarı' : 'Kota sınırı yok') . '</p>', 'index.php?s=hesap');
    echo '</div>';
}

/* ---------- Canlı akış ---------- */

function canli_liste(int $adet = 8): string
{
    $l = [];
    $kid = ben()['id'];
    foreach (sorgu('SELECT baslik, metin, url, zaman FROM bildirimler WHERE kullanici_id=? ORDER BY id DESC LIMIT 10', [$kid]) as $b) { $b = surpriz_ort($b, (int)$kid); $l[] = [$b['zaman'], 'Bildirim', 'zil', 'sari', $b['baslik'], strtok($b['metin'], "\n"), $b['url']]; }
    foreach (sorgu("SELECT y.yazar, y.metin, y.zaman, k.ad FROM yorumlar y JOIN kanallar k ON k.id=y.kanal_id WHERE k.kullanici_id=? AND y.gizli=0 AND y.tur<>'spam' ORDER BY y.zaman DESC LIMIT 10", [$kid]) as $y) $l[] = [$y['zaman'], 'Yorum', 'yorum', 'mavi', $y['yazar'], $y['metin'], 'index.php?s=yorumlar'];
    foreach (sorgu('SELECT r.islem, r.zaman, r.video_id, v.baslik FROM api_kayit r LEFT JOIN videolar v ON v.id=r.video_id WHERE r.kullanici_id=? ORDER BY r.id DESC LIMIT 10', [$kid]) as $r) $l[] = [$r['zaman'], 'Claude', 'yildiz', 'turuncu', API_ISLER[$r['islem']] ?? $r['islem'], (string)$r['baslik'], $r['video_id'] ? 'index.php?s=video&id=' . $r['video_id'] : 'index.php?s=claude'];
    foreach (sorgu("SELECT v.id, v.baslik, v.yayin_an FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? AND v.durum='yayinda' AND v.yayin_an IS NOT NULL AND v.yayin_an <= ? ORDER BY v.yayin_an DESC LIMIT 6", [$kid, date('Y-m-d H:i:s')]) as $v) $l[] = [$v['yayin_an'], 'Yayın', 'roket', 'yesil', $v['baslik'], 'YouTube\'da yayında', 'index.php?s=video&id=' . $v['id']];
    usort($l, fn($a, $b) => $b[0] <=> $a[0]);
    $o = '';
    foreach (array_slice($l, 0, $adet) as [$z, $tur, $ik, $renk, $ad, $metin, $u]) $o .= '<li><a href="' . h($u) . '"><span class="ib r-' . $renk . '">' . ikon($ik) . '</span><span><b>' . h($ad) . '</b><small>' . h(mb_strimwidth((string)$metin, 0, 110, '…')) . '</small></span><em class="r-' . $renk . '">' . $tur . '</em><time datetime="' . h($z) . '">' . once($z) . '</time></a></li>';
    return $o;
}
function s_canli(): never { json(['tamam' => true, 'html' => canli_liste()]); }
function canli_karti(): void
{
    if (($o = canli_liste()) === '') return; ?>
<section class="panel canli"><div class="panel-ust"><div class="pb"><span class="ib r-turuncu"><?= ikon('nabiz') ?></span><div><h2>Canlı akış</h2><p class="soluk">Yorumlar, yayınlar ve Claude'un yaptıkları</p></div></div><span class="canli-n"><i></i>Canlı</span></div><ul id="canli"><?= $o ?></ul></section>
<?php }

/* ---------- Sağ alttaki canlı yükleme kutusu ---------- */

/** Şu an panele gelen ya da YouTube'a giden filmler. $sor: az önce sürüyordu, sonucu merak edilenler. */
function akis_liste(array $sor): array
{
    $kid = ben()['id'];
    $kilitli = surpriz_kilitli();
    $l = surpriz_ham(fn() => sorgu("SELECT v.id, v.kanal_id, v.baslik, v.dosya, v.link, v.yuk_boyut, v.yuk_iz, v.oto_hata, k.ad kanal, g.oturum, g.konum, g.toplam, TIMESTAMPDIFF(SECOND, g.zaman, NOW()) g_yas, u.hata u_hata, u.zaman u_zaman
        FROM videolar v JOIN kanallar k ON k.id=v.kanal_id LEFT JOIN yt_gonderim g ON g.video_id=v.id AND g.oturum<>'' LEFT JOIN uzak_al u ON u.video_id=v.id
        WHERE (k.kullanici_id=? OR k.id IN (SELECT kanal_id FROM ekip WHERE kullanici_id=? AND yetki IN ('yukle','hepsi')))
        AND (v.yuk_boyut>0 OR g.video_id IS NOT NULL" . ($sor ? ' OR v.id IN (' . implode(',', array_map('intval', $sor)) . ')' : '') . ') ORDER BY v.id DESC LIMIT 60', [$kid, $kid])->fetchAll());
    clearstatcache();
    $o = [];
    foreach ($l as $v) {
        $ortulu = in_array((int)$v['kanal_id'], $kilitli, true);
        if (!$ortulu && in_array((int)$v['kanal_id'], $GLOBALS['GIZLI'] ?? [], true)) continue; // Başkasının gizli kanalı
        $s = ['id' => (int)$v['id'], 'ad' => $ortulu ? 'Gizli film' : $v['baslik'], 'kanal' => $ortulu ? SURPRIZ : $v['kanal'], 'url' => $ortulu ? 'index.php?s=surpriz&id=' . $v['kanal_id'] : 'index.php?s=video&id=' . $v['id'], 'claude' => $v['yuk_iz'] === 'api' || str_starts_with($v['yuk_iz'], 'link')];
        $f = depo('yarim/' . $v['id'] . '.part');
        if ($v['yuk_boyut'] > 0 && is_file($f)) {
            $yas = time() - filemtime($f);
            if ($v['u_hata'] && time() - strtotime($v['u_zaman']) < 1800) $s += ['hal' => 'hata', 'not' => $v['u_hata']];
            else $s += ['hal' => $yas > 120 ? 'bekliyor' : 'geliyor'];
            $s += ['simdi' => (int)filesize($f), 'toplam' => (int)$v['yuk_boyut']];
        } elseif ($v['oturum']) {
            $yas = (int)$v['g_yas'];
            $s += $v['oto_hata'] !== '' ? ['hal' => 'hata', 'not' => $v['oto_hata']] : ['hal' => $yas > 180 ? 'gbekliyor' : 'gidiyor'];
            $s += ['simdi' => (int)$v['konum'], 'toplam' => (int)$v['toplam']];
        } elseif (in_array((int)$v['id'], $sor, true)) {
            $s += $v['link'] !== '' ? ['hal' => 'gitti'] : ($v['oto_hata'] !== '' ? ['hal' => 'hata', 'not' => $v['oto_hata']] : ['hal' => $v['dosya'] !== '' ? 'geldi' : 'iptal']);
            $yas = 0;
        } else continue;
        if ($ortulu) unset($s['not']);
        // Uzun süredir kıpırdamayan yarım yüklemeler kutuyu işgal etmesin; film sayfasında zaten yazıyor.
        if ($yas < 1800 || in_array((int)$v['id'], $sor, true)) $o[] = $s;
    }
    return array_slice($o, 0, 12);
}
function s_akis(): never
{
    session_write_close();
    $sor = is_string($_GET['sor'] ?? null) ? array_slice(array_filter(array_map('intval', explode(',', $_GET['sor']))), 0, 12) : [];
    json(['tamam' => true, 'acik' => !empty($GLOBALS['SURPRIZ_ACIK']), 'isler' => akis_liste(array_values($sor))]);
}

/* ---------- Film panosu ---------- */

const PANO = ['fikir' => ['Dosya bekliyor', 'mavi', 'Dosyası henüz yüklenmemiş'], 'taslak' => ['Hazırlanıyor', 'mor', 'Dosyası var, bilgileri tamamlanıyor'], 'hazir' => ['Yayına hazır', 'sari', 'Göndermeyi ya da yayın gününü bekliyor'], 'sirada' => ['YouTube\'da', 'turuncu', 'Gönderildi, yayın saatini bekliyor'], 'yayinda' => ['Yayında', 'yesil', 'Son yayınlananlar']];
function pano_yeri(array $v): string { return $v['durum'] === 'yayinda' ? 'yayinda' : ($v['link'] !== '' ? 'sirada' : ($v['dosya'] === '' ? 'fikir' : $v['durum'])); }
function i_pano(): never
{
    $v = videom((int)($_POST['id'] ?? 0));
    $y = $_POST['yer'] ?? '';
    if (!in_array($y, ['taslak', 'hazir'], true)) throw new Hata('Film buraya elle taşınamaz. Dosya yükleyince ya da YouTube\'a gidince kendiliğinden geçer.');
    if ($v['durum'] === 'yayinda' || $v['link'] !== '') throw new Hata('Bu film YouTube\'a gitmiş, buradan geri alınamaz.');
    if ($v['dosya'] === '') throw new Hata('Önce video dosyasını yükle.');
    if (satir("SELECT video_id FROM yt_gonderim WHERE video_id=? AND oturum<>''", [$v['id']])) throw new Hata('Bu film şu an YouTube\'a gönderiliyor.');
    sorgu("UPDATE videolar SET durum=?, oto_hata='' WHERE id=?", [$y, $v['id']]);
    json(['tamam' => true]);
}
function i_pano_ekle(): never
{
    $k = kanalim((int)($_POST['kanal'] ?? 0));
    $b = metin('baslik', 100, true, 'Film adı');
    sorgu("INSERT INTO videolar (kanal_id,sira,baslik,aciklama,etiketler,link,durum,notlar) VALUES (?,?,?,'','','','taslak','')", [$k['id'], 1 + (int)deger('SELECT MAX(sira) FROM videolar WHERE kanal_id=?', [$k['id']]), $b]);
    git('index.php?s=pano' . (($_POST['suz'] ?? '') === '1' ? '&kanal=' . $k['id'] : ''), '“' . $b . '” panoya eklendi.');
}
function s_pano(): void
{
    $kanallar = sorgu('SELECT * FROM kanallar WHERE kullanici_id=? ORDER BY ad', [ben()['id']])->fetchAll();
    $suz = isset($_GET['kanal']) ? kanalim((int)$_GET['kanal'])['id'] : 0;
    $l = sorgu('SELECT v.*, k.ad kanal_ad, k.yt_resim FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? AND ? IN (0,k.id) ORDER BY COALESCE(v.yayin_tarihi, \'2999-01-01\'), v.id', [ben()['id'], $suz])->fetchAll();
    $g = array_fill_keys(array_keys(PANO), []);
    foreach ($l as $v) $g[pano_yeri($v)][] = $v;
    $say = array_map('count', $g);
    $g['yayinda'] = array_slice(array_reverse(array_filter($g['yayinda'], fn($v) => $v['yayin_tarihi'])), 0, 4);
    ust('Film panosu', 'pano'); ?>
<div class="baslik"><div><h1>Film panosu</h1><p class="soluk">Her film fikirden yayına kadar burada ilerler. Hazır olanı sürükleyip Yayına hazır'a bırak.</p></div><?php if ($kanallar): ?><div class="dugmeler"><?php if (count($kanallar) > 1): ?><select id="a-kanal" aria-label="Kanal"><option value="index.php?s=pano">Bütün kanallar</option><?php foreach ($kanallar as $k): ?><option value="index.php?s=pano&kanal=<?= $k['id'] ?>" <?= $suz === $k['id'] ? 'selected' : '' ?>><?= h($k['ad']) ?></option><?php endforeach ?></select><?php endif ?><button class="ana" data-ac="d-fikir"><?= ikon('arti') ?>Film fikri ekle</button></div><?php endif ?></div>
<?php if (!$kanallar): ?><div class="panel bos"><?= ikon('pano') ?><h2>Önce bir kanal ekle</h2><p class="soluk">Filmler kanalların altında durur.</p><a class="dugme ana" href="index.php?s=kanal-ekle"><?= ikon('arti') ?>Kanal ekle</a></div>
<?php else: ?><p class="bildirim b-hata" id="pano-hata" role="alert" hidden></p><div class="pano"><?php foreach (PANO as $a => [$ad, $renk, $acik]): ?>
<section class="pn r-<?= $renk ?>" data-pano="<?= $a ?>"><header><h2><i></i><?= $ad ?></h2><span><?= $say[$a] ?></span></header>
<?php if (!$g[$a]): ?><p class="soluk pn-bos"><?= $acik ?></p><?php endif;
    foreach ($g[$a] as $v): $u = kapak_url($v); $o = (int)round(array_sum(hazirlik($v)) / 6 * 100); $eksik = array_search(false, hazirlik($v), true); $tasinir = in_array($a, ['taslak', 'hazir'], true); ?>
<article class="pn-film" <?= $tasinir ? 'draggable="true" data-pano-film="' . $v['id'] . '"' : '' ?>><a href="index.php?s=video&id=<?= $v['id'] ?>" draggable="false"><span class="kare"><?= $u ? '<img src="' . h($u) . '" alt="" loading="lazy" draggable="false">' : ikon('video') ?><?php if ($v['sure']): ?><em><?= sure($v['sure']) ?></em><?php endif ?></span><b><?= h($v['baslik']) ?></b></a>
  <p><?= count($kanallar) > 1 ? avatar(['ad' => $v['kanal_ad'], 'yt_resim' => $v['yt_resim']]) : '' ?><small><?= $v['yayin_tarihi'] ? date($a === 'yayinda' ? 'd.m' : 'd.m.Y', strtotime($v['yayin_tarihi'])) : 'Tarih yok' ?><?= $a === 'yayinda' && $v['izlenme'] !== null ? ', ' . kisa($v['izlenme']) . ' izlenme' : '' ?></small></p>
  <?php if ($v['istek'] > 0): ?><p class="pn-istek"><?= ikon('yorum') . $v['istek'] ?> izleyici istedi</p><?php endif; if (!in_array($a, ['yayinda', 'sirada'], true)): ?><div class="pn-hazir" title="<?= $eksik ? 'Eksik: ' . h(HAZIRLIK[$eksik]) : 'Bilgileri tamam' ?>"><i style="--y:<?= $o ?>"></i><small><?= $eksik ? 'Eksik: ' . h(mb_strtolower(['baslik' => 'Kısa başlık'][$eksik] ?? HAZIRLIK[$eksik])) : 'Bilgileri tamam' ?></small></div><?php endif ?>
  <?php if ($tasinir): ?><button type="button" data-pano-tasi="<?= $a === 'taslak' ? 'hazir' : 'taslak' ?>" data-id="<?= $v['id'] ?>"><?= $a === 'taslak' ? 'Hazır, ilerlet' : 'Hazırlığa geri al' ?></button><?php elseif ($a === 'fikir'): ?><a class="dugme" href="index.php?s=video&id=<?= $v['id'] ?>"><?= ikon('yukle') ?>Dosya yükle</a><?php endif ?></article><?php endforeach ?></section><?php endforeach ?></div>
<dialog id="d-fikir"><form method="post" class="form"><?= csrf() ?><input type="hidden" name="suz" value="<?= $suz ? 1 : 0 ?>"><div><h2>Film fikri ekle</h2><p class="soluk">Şimdilik adı yeter, dosyayı ve kapağı sonra eklersin.</p></div><label>Film adı<input name="baslik" maxlength="100" required autofocus></label><?php if (count($kanallar) > 1): ?><label>Kanal<select name="kanal"><?php foreach ($kanallar as $k): ?><option value="<?= $k['id'] ?>" <?= $suz === $k['id'] ? 'selected' : '' ?>><?= h($k['ad']) ?></option><?php endforeach ?></select></label><?php else: ?><input type="hidden" name="kanal" value="<?= $kanallar[0]['id'] ?>"><?php endif ?><div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="pano_ekle">Panoya ekle</button></div></form></dialog><?php endif;
    alt();
}
