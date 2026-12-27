<?php
// Güzel haberler: video yayınlandı, bugün yayın var, film tuttu. Yalnızca zamanlanmış görevden çalışır.
declare(strict_types=1);

const IZLENME_ESIK = [1000, 5000, 10000, 25000, 50000, 100000, 250000, 500000, 1000000, 2500000, 5000000, 10000000, 25000000, 50000000, 100000000];
const HABER_SABAH = 9; // Günün yayınları bu saatte bildirilir

/** Saati gelen filmin YouTube'da gerçekten açıldığını görüp haber verir. */
function haber_yayin(): void
{
    $l = sorgu("SELECT v.*, k.ad kanal_ad, k.kullanici_id, g.yayin FROM videolar v JOIN kanallar k ON k.id=v.kanal_id JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1 JOIN yt_gonderim g ON g.video_id=v.id
        WHERE v.link<>'' AND g.gizlilik='zamanla' AND g.oturum='' AND g.yayin BETWEEN ? AND ? AND NOT EXISTS (SELECT 1 FROM bildirimler b WHERE b.kullanici_id=k.kullanici_id AND b.anahtar IN (CONCAT('yayin-',v.id), CONCAT('cikmadi-',v.id))) LIMIT 50", [date('Y-m-d H:i:s', time() - 21600), date('Y-m-d H:i:s')])->fetchAll();
    if ($l) {
        $acik = null; // Anahtar yoksa bakılamaz, saate güvenilir
        if (sistem('yt_anahtar') !== '') {
            try { $acik = array_column(yt_istek('videos', ['part' => 'status', 'id' => implode(',', array_unique(array_map(fn($v) => yt_video_id($v['link']), $l))), 'maxResults' => 50]), null, 'id'); }
            catch (Hata $e) { error_log('Yayın kontrolü: ' . $e->getMessage()); return; } // Birkaç dakika sonra yeniden bakılır
        }
        foreach ($l as $v) {
            $gorunur = $acik === null || ($acik[yt_video_id($v['link'])]['status']['privacyStatus'] ?? '') === 'public';
            if ($gorunur) { sorgu("UPDATE videolar SET durum='yayinda' WHERE id=?", [$v['id']]); yayinlandi($v); }
            elseif (strtotime($v['yayin']) < time() - 2400) bildir((int)$v['kullanici_id'], 'cikmadi-' . $v['id'], '“' . $v['baslik'] . '” yayına çıkmamış görünüyor', $v['kanal_ad'] . ' kanalında yayın saati ' . date('H:i', strtotime($v['yayin'])) . ' idi ama YouTube\'da hâlâ görünmüyor. YouTube Studio\'dan kontrol et.', 'index.php?s=video&id=' . $v['id']);
        }
    }
    // Doğrudan YouTube'dan yayınlananlar saatlik sayımda panele gelir, onlar da haber verilir.
    foreach (sorgu("SELECT v.*, k.ad kanal_ad, k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1 WHERE v.durum='yayinda' AND v.link<>'' AND v.yayin_an BETWEEN ? AND ?", [date('Y-m-d H:i:s', time() - 21600), date('Y-m-d H:i:s')])->fetchAll() as $v) yayinlandi($v);
}
function yayinlandi(array $v): void { bildir((int)$v['kullanici_id'], 'yayin-' . $v['id'], 'Video yayınlandı: “' . $v['baslik'] . '” 🎬', $v['kanal_ad'] . ' kanalında artık herkes izleyebilir. İlk yorumları cevaplamak filmin yayılmasına yardım eder.' . "\n" . $v['link'], 'index.php?s=video&id=' . $v['id']); }

/** Sabah: bugün yayınlanacak filmler ve hazır olup olmadıkları. */
function haber_bugun(?int $saat = null): void
{
    if (($saat ??= (int)date('G')) < HABER_SABAH || $saat >= 14) return;
    $gun = date('Y-m-d');
    $l = sorgu("SELECT v.*, k.ad kanal_ad, k.kullanici_id, k.gizli kanal_gizli, k.oto, k.oto_saat, k.plan, k.yt_yetki, IF(g.gizlilik='zamanla' AND g.oturum='', g.yayin, NULL) yt_yayin, COALESCE(g.oturum<>'',0) gidiyor
        FROM videolar v JOIN kanallar k ON k.id=v.kanal_id JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1 LEFT JOIN yt_gonderim g ON g.video_id=v.id WHERE v.durum<>'yayinda' AND (v.yayin_tarihi=? OR (g.gizlilik='zamanla' AND g.oturum='' AND DATE(g.yayin)=?))", [$gun, $gun])->fetchAll();
    $o = [];
    foreach ($l as $v) {
        $z = $v['yt_yayin'] ? strtotime($v['yt_yayin']) : yayin_saati($v, $gun);
        if (date('Y-m-d', $z) !== $gun || $z < time()) continue;
        // Gizli kanal ayrı bildirimde durur; yoksa adı örtülürken diğer kanalların bilgisi de kaybolur.
        $o[$v['kullanici_id'] . '|' . ($v['kanal_gizli'] ? $v['kanal_id'] : 0)][] = [$z, $v, plan_eksigi($v, $v)];
    }
    foreach ($o as $k => $f) {
        [$kid, $giz] = explode('|', $k);
        usort($f, fn($a, $b) => $a[0] <=> $b[0]);
        $hazir = count(array_filter($f, fn($x) => $x[2] === ''));
        $n = count($f);
        $bas = $n === 1 ? ($hazir ? 'Bugün “' . $f[0][1]['baslik'] . '” hazır, saat ' . date('H:i', $f[0][0]) : 'Bugünkü yayın eksik: “' . $f[0][1]['baslik'] . '”') : ($hazir === $n ? "Bugün $n video hazır" : "Bugün $n yayın var, $hazir tanesi hazır");
        $sat = array_map(fn($x) => date('H:i', $x[0]) . ' ' . $x[1]['kanal_ad'] . ': “' . $x[1]['baslik'] . '”' . ($x[2] !== '' ? "\nEksik: " . $x[2] : ''), $f);
        bildir((int)$kid, 'bugun-' . $gun . ($giz ? '-' . $giz : ''), $bas, implode("\n", $sat), $n === 1 ? 'index.php?s=video&id=' . $f[0][1]['id'] : 'index.php?s=takvim');
    }
}

/** Film tutunca: izlenme eşikleri ve birden hızlanan eski filmler. Saatlik sayımdan sonra çalışır. */
function haber_tuttu(): void
{
    $kanal = [];
    foreach (sorgu("SELECT v.id, v.kanal_id, v.baslik, v.izlenme, v.esik, v.yayin_an, k.ad kanal_ad, k.kullanici_id FROM videolar v JOIN kanallar k ON k.id=v.kanal_id JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1 WHERE v.durum='yayinda' AND v.izlenme IS NOT NULL")->fetchAll() as $v) $kanal[$v['kanal_id']][] = $v;
    foreach ($kanal as $l) {
        $iz = array_map(fn($v) => (int)$v['izlenme'], $l);
        sort($iz);
        $orta = count($iz) >= 4 ? $iz[intdiv(count($iz), 2)] : 0;
        foreach ($l as $v) {
            $gecen = array_filter(IZLENME_ESIK, fn($e) => $v['izlenme'] >= $e);
            $e = $gecen ? max($gecen) : 0;
            $taze = $v['yayin_an'] && strtotime($v['yayin_an']) > time() - 86400 * 3;
            if ($v['esik'] === null || $e > $v['esik']) sorgu('UPDATE videolar SET esik=? WHERE id=?', [$e, $v['id']]);
            // Panele yeni giren eski film ve kanalın olağan izlenmesinin altındaki eşik haber değildir.
            if (!$e || ($v['esik'] === null && !$taze) || $e <= (int)$v['esik'] || $e < $orta) continue;
            bildir((int)$v['kullanici_id'], 'esik-' . $v['id'] . '-' . $e, '“' . $v['baslik'] . '” ' . sayi($e) . ' izlenmeyi geçti! 🎉', $v['kanal_ad'] . ' kanalında şu an ' . sayi($v['izlenme']) . ' izlenmede.' . ($orta && $v['izlenme'] >= $orta * 2 ? ' Bu kanalın olağan filminden ' . sayi(floor($v['izlenme'] / max(1, $orta))) . ' kat fazla, benzer bir film düşünebilirsin.' : ''), 'index.php?s=video&id=' . $v['id']);
        }
    }
    // Yayından 3 gün sonra yeniden hızlananlar: bugünkü artış, önceki günlerin ortalamasının en az 3 katı.
    $l = sorgu("SELECT v.id, v.baslik, k.ad kanal_ad, k.kullanici_id, b.izlenme-d.izlenme bugun, (d.izlenme-e.izlenme)/DATEDIFF(d.gun,e.gun) olagan FROM videolar v JOIN kanallar k ON k.id=v.kanal_id JOIN kullanicilar u ON u.id=k.kullanici_id AND u.aktif=1
        JOIN video_gun b ON b.video_id=v.id AND b.gun=CURDATE() JOIN video_gun d ON d.video_id=v.id AND d.gun=CURDATE() - INTERVAL 1 DAY JOIN video_gun e ON e.video_id=v.id AND e.gun=(SELECT MIN(x.gun) FROM video_gun x WHERE x.video_id=v.id AND x.gun BETWEEN CURDATE() - INTERVAL 8 DAY AND CURDATE() - INTERVAL 4 DAY)
        WHERE v.durum='yayinda' AND v.yayin_an < ? HAVING bugun >= 200 AND bugun >= 3*GREATEST(olagan,1) ORDER BY bugun DESC", [date('Y-m-d H:i:s', time() - 86400 * 3)])->fetchAll();
    foreach ($l as $v) {
        if (deger("SELECT COUNT(*) FROM bildirimler WHERE kullanici_id=? AND anahtar LIKE 'hizlandi-%' AND zaman > ?", [$v['kullanici_id'], date('Y-m-d 00:00:00')]) >= 3) continue;
        bildir((int)$v['kullanici_id'], 'hizlandi-' . $v['id'] . '-' . date('o-W'), '“' . $v['baslik'] . '” tuttu, izlenmesi fırladı! 🚀', $v['kanal_ad'] . ': bugün şimdiden ' . sayi($v['bugun']) . ' izlenme aldı. Önceki günlerde günde ' . sayi(max(0, round((float)$v['olagan']))) . ' civarındaydı.', 'index.php?s=video&id=' . $v['id']);
    }
}
