<?php
// Yönetici: tek bir kullanıcının kanalları ve filmleri. Yalnızca görüntüler.
declare(strict_types=1);

function s_uye(): void
{
    $u = satir('SELECT * FROM kullanicilar WHERE id=?', [(int)($_GET['id'] ?? 0)]) ?? throw new Hata('Kullanıcı bulunamadı.');
    $kanallar = sorgu("SELECT k.*, t.adet, t.yayinda, t.son, t.sirada, (SELECT COUNT(*) FROM yorumlar y WHERE y.kanal_id=k.id AND y.cevaplandi=0 AND y.gizli=0 AND y.tur<>'spam') yorum FROM kanallar k
        LEFT JOIN (SELECT kanal_id, COUNT(*) adet, SUM(durum='yayinda') yayinda, MAX(IF(durum='yayinda', yayin_tarihi, NULL)) son, SUM(durum<>'yayinda' AND yayin_tarihi>=CURDATE()) sirada FROM videolar GROUP BY kanal_id) t ON t.kanal_id=k.id
        WHERE k.kullanici_id=? ORDER BY k.izlenme DESC, k.ad", [$u['id']])->fetchAll();
    $filmler = sorgu('SELECT v.*, k.ad kanal_ad FROM videolar v JOIN kanallar k ON k.id=v.kanal_id WHERE k.kullanici_id=? ORDER BY COALESCE(v.yayin_tarihi, CURDATE()) DESC, v.id DESC LIMIT 12', [$u['id']])->fetchAll();
    $hepsi = sorgu('SELECT id, ad FROM kullanicilar ORDER BY ad')->fetchAll();
    $top = fn(string $a) => array_filter(array_column($kanallar, $a), 'is_int') ? array_sum(array_column($kanallar, $a)) : null;
    $dolu = kullanim($u['id']);
    ust($u['ad'], 'kullanicilar', false, [['Yönetim', 'index.php?s=kullanicilar']]); ?>
<div class="baslik"><div class="kimlik"><?= avatar($u) ?><div><h1><?= h($u['ad']) ?></h1><p class="soluk"><?= h($u['eposta']) ?></p></div></div><div class="dugmeler">
  <?php if (count($hepsi) > 1): ?><select id="a-kanal" aria-label="Kullanıcı seç"><?php foreach ($hepsi as $x): ?><option value="index.php?s=uye&id=<?= $x['id'] ?>" <?= $x['id'] === $u['id'] ? 'selected' : '' ?>><?= h($x['ad']) ?></option><?php endforeach ?></select><?php endif ?>
  <a class="dugme" href="index.php?s=kullanicilar#k-<?= $u['id'] ?>" data-uye-duzenle><?= ikon('kalem') ?>Hesabı düzenle</a></div></div>
<p class="uye-bilgi"><span class="rozet <?= $u['yonetici'] ? 'hazir' : ($u['aktif'] ? 'yayinda' : 'taslak') ?>"><?= $u['yonetici'] ? 'Yönetici' : ($u['aktif'] ? 'Üye' : 'Kapalı') ?></span><span><?= date('d.m.Y', strtotime($u['olusma'])) ?> tarihinde katıldı</span><span><?= $u['son_giris'] ? 'Son giriş ' . once($u['son_giris']) : 'Son giriş bilinmiyor' ?></span><span>Giriş doğrulaması <?= iki_var($u) ? 'açık' : 'kurulmamış' ?></span><?php if (tg_acik()): ?><span>Telegram <?= $u['tg_id'] !== '' ? 'bağlı' : 'bağlı değil' ?></span><?php endif ?></p>
<dl class="kutular"><?php kutu('goz', 'Toplam izlenme', sayi($top('izlenme')), artis($kanallar, 'izlenme')); kutu('kisiler', 'Toplam abone', sayi($top('abone')), artis($kanallar, 'abone')); kutu('video', 'Film', sayi(array_sum(array_column($kanallar, 'adet'))), '<p class="artis">' . count($kanallar) . ' kanalda</p>'); kutu('depo', 'Depolama', boyut($dolu), '<p class="artis">' . ($u['kota_gb'] ? $u['kota_gb'] . ' GB kotanın %' . sayi($dolu / ($u['kota_gb'] * GB) * 100) . ' kadarı' : 'Kota sınırı yok') . '</p>') ?></dl>
<div class="panel-ust ara-ust"><h2>Kanalları</h2></div>
<?php if (!$kanallar): ?><div class="panel bos"><?= ikon('video') ?><h2>Henüz kanal eklememiş</h2><p class="soluk">Kanal ekleyince burada görünür.</p></div>
<?php else: ?><ul class="uye-kanallar"><?php foreach ($kanallar as $c): $z = !$c['pk_acik'] && $c['abone'] !== null ? kazanc($c)['yazi'] : ''; ?><li class="panel">
  <a class="kimlik" href="index.php?s=kanal&id=<?= $c['id'] ?>"><?= avatar($c) ?><span><b><?= h($c['ad']) ?></b><small class="soluk"><?= $c['yt_yetki'] !== '' ? 'YouTube hesabı bağlı' : 'YouTube hesabı bağlı değil' ?></small></span></a>
  <dl><div><dt>İzlenme</dt><dd><?= kisa($c['izlenme']) ?></dd></div><div><dt>Abone</dt><dd><?= kisa($c['abone']) ?></dd></div><div><dt>Film</dt><dd><?= (int)$c['adet'] ?></dd></div><div><dt>Yorum bekliyor</dt><dd><?= (int)$c['yorum'] ?></dd></div></dl>
  <p class="soluk"><?= $c['son'] ? 'Son yayın ' . date('d.m.Y', strtotime($c['son'])) : 'Henüz yayın yok' ?><?= $c['sirada'] ? ', sırada ' . $c['sirada'] . ' film var' : '' ?><?= $c['oto'] ? ', otomatik gönderim açık' : '' ?></p>
  <?php if ($z): ?><p><?= h($z) ?></p><?php endif; if ($c['yt_hata']): ?><p class="hata"><?= h($c['yt_hata']) ?></p><?php endif ?>
  <div class="dugmeler"><a class="dugme" href="index.php?s=kanal&id=<?= $c['id'] ?>">Kanalı aç</a><a class="dugme" href="<?= h($c['link']) ?>" target="_blank" rel="noopener"><?= ikon('dis') ?>YouTube</a></div></li><?php endforeach ?></ul>
<?php grafik($kanallar);
        if ($filmler): ?><section class="panel"><div class="panel-ust"><h2>Son filmleri</h2></div><?php video_tablosu($filmler, true) ?></section><?php endif;
    endif;
    if ($kanallar || count($hepsi) > 1): ?><script src="assets/grafikler.js?v=<?= filemtime(KOK . '/assets/grafikler.js') ?>" defer></script><?php endif;
    alt();
}
