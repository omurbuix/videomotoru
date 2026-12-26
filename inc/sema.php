<?php
// Veritabanını kendiliğinden yeni sürüme taşır. Her adım bir kez çalışır.
declare(strict_types=1);

const SEMA = 2;

function sutun_ekle(string $tablo, string $sutun, string $tanim): void
{
    $var = deger('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?', [$tablo, $sutun]);
    if (!$var) db()->exec("ALTER TABLE $tablo ADD COLUMN $sutun $tanim");
}
function semayi_guncelle(): void
{
    if ((int)sistem('sema', '1') >= SEMA) return;
    // Aynı anda gelen istekler birbirini beklesin.
    if (!deger("SELECT GET_LOCK('film_sema', 30)")) return;
    try {
        if ((int)sistem('sema', '1') < 2) {
            sutun_ekle('kanallar', 'yt_tam', 'TINYINT NOT NULL DEFAULT 0');
            sutun_ekle('videolar', 'yt_kapak', "VARCHAR(300) NOT NULL DEFAULT ''");
            db()->exec('CREATE TABLE IF NOT EXISTS video_gun (video_id INT NOT NULL, gun DATE NOT NULL, izlenme BIGINT NOT NULL, PRIMARY KEY (video_id, gun),
                FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            // Panelden silinen YouTube videoları bir sonraki aktarmada geri gelmesin.
            db()->exec('CREATE TABLE IF NOT EXISTS yt_atla (kanal_id INT NOT NULL, yt VARCHAR(20) NOT NULL, PRIMARY KEY (kanal_id, yt),
                FOREIGN KEY (kanal_id) REFERENCES kanallar(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            db()->exec('UPDATE kanallar SET yt_zaman=NULL'); // Eklenmiş kanalların videoları ilk açılışta gelsin
            sistem_yaz('sema', '2');
        }
    } finally {
        deger("SELECT RELEASE_LOCK('film_sema')");
    }
}
