<?php
// Yeni üyenin yapacakları: tamamlanan adımlar kendiliğinden işaretlenir.
declare(strict_types=1);

/** Adım: [tamam mı, başlık, açıklama, düğme HTML'i] */
function baslangic_adimlari(array $kanallar, array $videolar): array
{
    $k = ben();
    $link = fn(string $url, string $yazi) => '<a class="dugme ana" href="' . $url . '">' . h($yazi) . '</a>';
    $bagsiz = array_values(array_filter($kanallar, fn($x) => $x['yt_yetki'] === '' || $x['yt_kapsam'] < 2));
    $a = [];
    $a[] = [iki_var($k), 'Hesabını koru', 'Girişte telefonuna gelen kodu kullanırsın. Yedek kodlarını sakladığından emin ol.', $link('index.php?s=hesap#guvenlik', 'Doğrulamayı kur')];
    if ($k['yonetici']) {
        $a[] = [sistem('yt_anahtar') !== '', 'YouTube API anahtarını gir', 'Bütün üyelerin filmleri ve sayıları bununla gelir. Resimli anlatımı var.', $link('index.php?s=yardim', 'Resimli anlatımı aç')];
        $a[] = [yt_gonderim_acik(), 'Hesap bağlamayı kur', 'Üyeler kanallarını bağlayabilsin diye Google\'da bir kere yapılır.', $link('index.php?s=yardim-gonder', 'Resimli anlatımı aç')];
    }
    $a[] = [(bool)$kanallar, 'YouTube kanalını ekle', 'Kanalın linkini ya da @adını yapıştır. Videoların kapaklarıyla birlikte kendiliğinden gelir. Birden fazla kanal ekleyebilirsin.', $link('index.php?s=kanal-ekle', 'Kanal ekle')];
    $a[] = [$kanallar && !$bagsiz, 'YouTube hesabını bağla' . ($kanallar && $bagsiz && count($kanallar) > 1 ? ' (' . (count($kanallar) - count($bagsiz)) . ' / ' . count($kanallar) . ')' : ''),
        yt_gonderim_acik() ? 'Kanalın kendi Gmail\'ini seç, sonradan yönetici eklenen mail genelde çalışmaz. "Google bu uygulamayı doğrulamadı" derse Gelişmiş\'e basıp devam et, sonra bütün kutuları işaretle. İzlenme saati, kazanç, yorum cevaplama ve film gönderme böyle açılır.' : ($k['yonetici'] ? 'Önce hesap bağlamayı kurman gerekiyor.' : 'Yönetici kurulumu bitirince buradan bağlayabileceksin.'),
        !$kanallar || !yt_gonderim_acik() ? '' : ($bagsiz ? $link('index.php?s=kanal-ekle&kanal=' . $bagsiz[0]['id'], $bagsiz[0]['ad'] . ' kanalını bağla') : '')];
    if (tg_acik()) $a[] = [$k['tg_id'] !== '', 'Telegram bildirimlerini aç', 'Yeni sorular, para kazanma adımları ve haftalık özet telefonuna gelsin.', '<button type="button" class="ana" data-ac="b-tg">Telegram\'ı bağla</button>'];
    $a[] = [(bool)array_filter($videolar, fn($v) => $v['dosya'] !== '' || $v['yuk_boyut'] > 0), 'İlk filmini yükle', 'Dosyayı seç, başlığını yaz. Birden fazla film varsa Toplu yükle ile hepsini birden seçebilirsin.', $kanallar ? $link('index.php?s=toplu&kanal=' . $kanallar[0]['id'], 'Film yükle') : ''];
    $a[] = [(bool)array_filter($videolar, fn($v) => $v['dosya'] !== '' && $v['yayin_tarihi']), 'Yayın gününü seç', 'Takvimde filmi bir güne sürükle. Kanal sayfasından otomatik gönderimi açarsan o gün kendiliğinden yayınlanır.', $link('index.php?s=takvim', 'Takvimi aç')];
    return $a;
}
function baslangic_karti(array $kanallar, array $videolar): void
{
    if (ben()['baslangic']) return;
    $a = baslangic_adimlari($kanallar, $videolar);
    $n = count(array_filter($a, fn($x) => $x[0]));
    if ($n === count($a)) return;
    $acik = array_key_first(array_filter($a, fn($x) => !$x[0])); ?>
<section class="panel baslangic" aria-label="Başlangıç adımları"><div class="panel-ust"><div class="hazir-ust"><?= halka((int)round($n / count($a) * 100)) ?><div><h2><?= $n < 2 ? 'Hoş geldin, buradan başla' : 'Başlangıç adımları' ?></h2><p class="soluk"><?= count($a) ?> adımın <?= $n ?> tanesi tamam</p></div></div><form method="post"><?= csrf() ?><button class="yalin" name="islem" value="baslangic_gizle">Gizle</button></form></div>
<?php if ($a[$acik][3]): ?><div class="b-simdi"><span class="b-no"><?= $acik + 1 ?></span><div><h3><?= h($a[$acik][1]) ?></h3><p class="soluk"><?= h($a[$acik][2]) ?></p></div><?= $a[$acik][3] ?></div><?php endif ?>
<details><summary>Bütün adımlar</summary><ol><?php foreach ($a as $i => [$tamam, $ad, $metin, $dugme]): ?><li class="<?= $tamam ? 'tamam' : ($i === $acik ? 'simdi' : '') ?>"><span class="b-no"><?= $tamam ? ikon('onay') . '<span class="gizli">Tamam</span>' : $i + 1 ?></span><div><h3><?= h($ad) ?></h3><?php if (!$tamam): ?><p class="soluk"><?= h($metin) ?></p><?php endif ?></div><?php if (!$tamam && $dugme): echo $i === $acik ? $dugme : str_replace('class="ana"', '', str_replace('dugme ana', 'dugme', $dugme)); endif ?></li><?php endforeach ?></ol></details></section>
<?php if (tg_acik() && ben()['tg_id'] === ''): ?><dialog id="b-tg"><form method="post" class="form"><?= csrf() ?><div><h2>Telegram'ı bağla</h2><p class="soluk">Sana özel bir anahtar üretilecek.</p></div><?php if (iki_var(ben())): ?><label>Şifren<input type="password" name="sifre" autocomplete="current-password" required></label><?php endif ?><div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="tg_anahtar">Anahtar üret</button></div></form></dialog><?php endif;
}
function i_baslangic_gizle(): never { sorgu('UPDATE kullanicilar SET baslangic=1 WHERE id=?', [ben()['id']]); git('index.php', 'Adımlar gizlendi. Hesabım sayfasından yeniden açabilirsin.'); }
function i_baslangic_goster(): never { sorgu('UPDATE kullanicilar SET baslangic=0 WHERE id=?', [ben()['id']]); git('index.php'); }
function hosgeldin(int $kid): void
{
    bildir($kid, 'hosgeldin', ayar('site_adi') . ' paneline hoş geldin', "Başlamak için:\n1. YouTube kanalını ekle, videoların kendiliğinden gelir.\n2. Kanalın kendi Gmail'iyle YouTube hesabını bağla.\n3. İlk filmini yükle ve takvimden yayın gününü seç.\n\nAdımlar ana sayfanda duruyor, tamamladıkça işaretlenir.", 'index.php');
}
