<?php
// Veritabanını kendiliğinden yeni sürüme taşır. Her adım bir kez çalışır.
declare(strict_types=1);

const SEMA = 23;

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
        if ((int)sistem('sema', '1') < 3) {
            sutun_ekle('kanallar', 'yt_yetki', "VARCHAR(1500) NOT NULL DEFAULT ''");
            sutun_ekle('kanallar', 'yt_erisim', "VARCHAR(3000) NOT NULL DEFAULT ''");
            sutun_ekle('kanallar', 'yt_erisim_son', 'BIGINT NOT NULL DEFAULT 0');
            db()->exec("CREATE TABLE IF NOT EXISTS yt_gonderim (video_id INT PRIMARY KEY, oturum TEXT NOT NULL, dosya VARCHAR(60) NOT NULL, toplam BIGINT NOT NULL, konum BIGINT NOT NULL,
                gizlilik VARCHAR(10) NOT NULL, yayin DATETIME NULL, uyari VARCHAR(300) NOT NULL DEFAULT '', zaman DATETIME NOT NULL,
                FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            sistem_yaz('sema', '3');
        }
        if ((int)sistem('sema', '1') < 4) {
            sutun_ekle('kanallar', 'analiz_zaman', 'DATETIME NULL');
            sutun_ekle('kanallar', 'analiz_hata', "VARCHAR(200) NOT NULL DEFAULT ''");
            sutun_ekle('kanallar', 'dk_yil', 'BIGINT NULL');
            sutun_ekle('kanallar', 'dk_ay', 'BIGINT NULL');
            sutun_ekle('kanallar', 'pk_acik', 'TINYINT NOT NULL DEFAULT 0');
            sutun_ekle('videolar', 'dk', 'BIGINT NULL');
            foreach (['kanallar', 'videolar'] as $t) {
                sutun_ekle($t, 'ort_sure', 'INT NULL');
                sutun_ekle($t, 'ort_yuzde', 'DECIMAL(6,2) NULL');
            }
            sistem_yaz('sema', '4');
        }
        if ((int)sistem('sema', '1') < 5) {
            sutun_ekle('kullanicilar', 'iki_sir', "VARCHAR(300) NOT NULL DEFAULT ''");
            sutun_ekle('kullanicilar', 'iki_son', 'BIGINT NOT NULL DEFAULT 0');
            sutun_ekle('kullanicilar', 'iki_yedek', 'TEXT NULL');
            sutun_ekle('kullanicilar', 'tg_id', "VARCHAR(30) NOT NULL DEFAULT ''");
            sutun_ekle('kullanicilar', 'bildirim_posta', 'TINYINT NOT NULL DEFAULT 1');
            sutun_ekle('kullanicilar', 'bildirim_tg', 'TINYINT NOT NULL DEFAULT 1');
            db()->exec('CREATE TABLE IF NOT EXISTS tg_anahtar (anahtar CHAR(64) PRIMARY KEY, kullanici_id INT NOT NULL, son DATETIME NOT NULL,
                FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            db()->exec("CREATE TABLE IF NOT EXISTS bildirimler (id INT AUTO_INCREMENT PRIMARY KEY, kullanici_id INT NOT NULL, anahtar VARCHAR(100) NOT NULL, baslik VARCHAR(250) NOT NULL, metin TEXT NOT NULL,
                url VARCHAR(200) NOT NULL, zaman DATETIME NOT NULL, okundu TINYINT NOT NULL DEFAULT 0, posta TINYINT NOT NULL DEFAULT 0, tg TINYINT NOT NULL DEFAULT 0, deneme TINYINT NOT NULL DEFAULT 0,
                UNIQUE KEY (kullanici_id, anahtar), FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            sistem_yaz('sema', '5');
        }
        if ((int)sistem('sema', '1') < 6) {
            sutun_ekle('kanallar', 'oto', 'TINYINT NOT NULL DEFAULT 0');
            sutun_ekle('kanallar', 'oto_saat', "VARCHAR(5) NOT NULL DEFAULT '18:00'");
            sutun_ekle('kanallar', 'oto_kat', "VARCHAR(3) NOT NULL DEFAULT '1'");
            sutun_ekle('kanallar', 'oto_cocuk', 'TINYINT NULL');
            sutun_ekle('kanallar', 'oto_yapay', 'TINYINT NOT NULL DEFAULT 0');
            sutun_ekle('videolar', 'oto_hata', "VARCHAR(250) NOT NULL DEFAULT ''");
            sistem_yaz('sema', '6');
        }
        if ((int)sistem('sema', '1') < 7) {
            db()->exec("CREATE TABLE IF NOT EXISTS seriler (id INT AUTO_INCREMENT PRIMARY KEY, kanal_id INT NOT NULL, ad VARCHAR(120) NOT NULL, yt TINYINT NOT NULL DEFAULT 1, yt_liste VARCHAR(70) NOT NULL DEFAULT '', hata VARCHAR(250) NOT NULL DEFAULT '',
                FOREIGN KEY (kanal_id) REFERENCES kanallar(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            db()->exec('CREATE TABLE IF NOT EXISTS kazanc_gun (kanal_id INT NOT NULL, gun DATE NOT NULL, usd DOUBLE NOT NULL, tl DOUBLE NOT NULL, izlenme BIGINT NOT NULL, PRIMARY KEY (kanal_id, gun),
                FOREIGN KEY (kanal_id) REFERENCES kanallar(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            sutun_ekle('kanallar', 'yt_kapsam', 'TINYINT NOT NULL DEFAULT 0');
            sutun_ekle('videolar', 'seri_id', 'INT NULL, ADD CONSTRAINT video_seri FOREIGN KEY (seri_id) REFERENCES seriler(id) ON DELETE SET NULL');
            sutun_ekle('videolar', 'bolum', 'INT NULL');
            sutun_ekle('videolar', 'seri_oge', "VARCHAR(120) NOT NULL DEFAULT ''");
            sutun_ekle('videolar', 'yayin_an', 'DATETIME NULL');
            sutun_ekle('videolar', 'ilk_hafta', 'BIGINT NULL');
            sutun_ekle('videolar', 'gelir_usd', 'DOUBLE NULL');
            sutun_ekle('videolar', 'gelir_tl', 'DOUBLE NULL');
            db()->exec('UPDATE kanallar SET yt_zaman=NULL'); // Yayın saatleri ilk açılışta gelsin
            sistem_yaz('sema', '7');
        }
        if ((int)sistem('sema', '1') < 8) {
            $son = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            db()->exec("CREATE TABLE IF NOT EXISTS yorumlar (id INT AUTO_INCREMENT PRIMARY KEY, kanal_id INT NOT NULL, yt VARCHAR(80) NOT NULL, video_yt VARCHAR(20) NOT NULL, video_id INT NULL, yazar VARCHAR(100) NOT NULL, resim VARCHAR(500) NOT NULL, metin TEXT NOT NULL,
                zaman DATETIME NOT NULL, begeni INT NOT NULL DEFAULT 0, tur VARCHAR(10) NOT NULL, cevaplandi TINYINT NOT NULL DEFAULT 0, gizli TINYINT NOT NULL DEFAULT 0, cevap TEXT NOT NULL, taslak VARCHAR(1000) NOT NULL DEFAULT '', alindi DATETIME NOT NULL,
                UNIQUE KEY (kanal_id, yt), KEY (kanal_id, cevaplandi, zaman), FOREIGN KEY (kanal_id) REFERENCES kanallar(id) ON DELETE CASCADE, FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE SET NULL)$son");
            db()->exec("CREATE TABLE IF NOT EXISTS yorum_sablon (kullanici_id INT NOT NULL, tur VARCHAR(10) NOT NULL, metin TEXT NOT NULL, PRIMARY KEY (kullanici_id, tur), FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE)$son");
            db()->exec("CREATE TABLE IF NOT EXISTS kanal_analiz (kanal_id INT NOT NULL, tur VARCHAR(12) NOT NULL, veri MEDIUMTEXT NOT NULL, zaman DATETIME NOT NULL, PRIMARY KEY (kanal_id, tur), FOREIGN KEY (kanal_id) REFERENCES kanallar(id) ON DELETE CASCADE)$son");
            db()->exec("CREATE TABLE IF NOT EXISTS video_analiz (video_id INT PRIMARY KEY, veri MEDIUMTEXT NOT NULL, zaman DATETIME NOT NULL, FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE)$son");
            sutun_ekle('kanallar', 'yorum_zaman', 'DATETIME NULL');
            db()->exec('UPDATE kanallar SET yt_zaman=NULL, analiz_zaman=NULL');
            sistem_yaz('sema', '8');
        }
        if ((int)sistem('sema', '1') < 9) {
            db()->exec('ALTER TABLE yorum_sablon MODIFY tur VARCHAR(20) NOT NULL');
            db()->exec('UPDATE kanallar SET yorum_zaman=NULL, yt_zaman=NULL'); // Yorum türleri yeni dil kurallarıyla yeniden belirlensin
            sistem_yaz('sema', '9');
        }
        if ((int)sistem('sema', '1') < 10) {
            sutun_ekle('kullanicilar', 'baslangic', 'TINYINT NOT NULL DEFAULT 0');
            sistem_yaz('sema', '10');
        }
        if ((int)sistem('sema', '1') < 11) {
            sutun_ekle('kullanicilar', 'kur', 'TINYINT NOT NULL DEFAULT 0');
            sistem_yaz('sema', '11');
        }
        if ((int)sistem('sema', '1') < 12) {
            sutun_ekle('kullanicilar', 'son_giris', 'DATETIME NULL');
            sistem_yaz('sema', '12');
        }
        if ((int)sistem('sema', '1') < 13) {
            $son = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            db()->exec("CREATE TABLE IF NOT EXISTS api_anahtar (id INT AUTO_INCREMENT PRIMARY KEY, kullanici_id INT NOT NULL, kanal_id INT NULL, ozet CHAR(64) NOT NULL, son4 CHAR(4) NOT NULL, yayin TINYINT NOT NULL DEFAULT 0, olusma DATETIME NOT NULL, son DATETIME NULL,
                UNIQUE KEY (ozet), KEY (kullanici_id), FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE, FOREIGN KEY (kanal_id) REFERENCES kanallar(id) ON DELETE CASCADE)$son");
            db()->exec("CREATE TABLE IF NOT EXISTS api_kayit (id INT AUTO_INCREMENT PRIMARY KEY, kullanici_id INT NOT NULL, anahtar_id INT NOT NULL, video_id INT NULL, islem VARCHAR(20) NOT NULL, zaman DATETIME NOT NULL,
                KEY (kullanici_id, zaman), KEY (anahtar_id, islem, zaman), FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE, FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE)$son");
            db()->exec("CREATE TABLE IF NOT EXISTS uzak_al (video_id INT PRIMARY KEY, link TEXT NOT NULL, hata VARCHAR(250) NOT NULL DEFAULT '', zaman DATETIME NOT NULL, FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE)$son");
            sistem_yaz('sema', '13');
        }
        if ((int)sistem('sema', '1') < 14) {
            sutun_ekle('api_anahtar', 'kapali', "VARCHAR(255) NOT NULL DEFAULT ''");
            sutun_ekle('api_anahtar', 'bitis', 'DATETIME NULL');
            sistem_yaz('sema', '14');
        }
        if ((int)sistem('sema', '1') < 15) {
            $son = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            foreach (['y_oto' => 'TINYINT NOT NULL DEFAULT 0', 'y_sure' => 'SMALLINT NOT NULL DEFAULT 5', 'y_uslup' => "VARCHAR(10) NOT NULL DEFAULT 'samimi'", 'y_kapsam' => "VARCHAR(10) NOT NULL DEFAULT 'ovgu'", 'y_ornek' => 'TEXT NULL', 'y_oto_an' => 'DATETIME NULL', 'fikir' => 'TINYINT NOT NULL DEFAULT 1'] as $a => $b) sutun_ekle('kullanicilar', $a, $b);
            foreach (['plan' => "VARCHAR(255) NOT NULL DEFAULT ''", 'plan_uyari' => 'SMALLINT NOT NULL DEFAULT 24', 'ceviri' => "VARCHAR(60) NOT NULL DEFAULT ''", 'temizle' => 'SMALLINT NOT NULL DEFAULT 0'] as $a => $b) sutun_ekle('kanallar', $a, $b);
            foreach (['gun1' => 'BIGINT NULL', 'dosya_silindi' => 'DATETIME NULL', 'kaynak_video' => 'INT NULL', 'istek' => 'INT NOT NULL DEFAULT 0', 'ceviri_dene' => 'TINYINT NOT NULL DEFAULT 0'] as $a => $b) sutun_ekle('videolar', $a, $b);
            foreach (['oto' => 'TINYINT NOT NULL DEFAULT 0', 'oto_dene' => 'TINYINT NOT NULL DEFAULT 0', 'cevap_an' => 'DATETIME NULL', 'fikir' => 'TINYINT NOT NULL DEFAULT 0'] as $a => $b) sutun_ekle('yorumlar', $a, $b);
            db()->exec("CREATE TABLE IF NOT EXISTS film_ceviri (video_id INT NOT NULL, dil VARCHAR(5) NOT NULL, baslik VARCHAR(100) NOT NULL, aciklama TEXT NOT NULL, gitti TINYINT NOT NULL DEFAULT 0, zaman DATETIME NOT NULL, PRIMARY KEY (video_id, dil), FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE)$son");
            db()->exec("CREATE TABLE IF NOT EXISTS rakipler (id INT AUTO_INCREMENT PRIMARY KEY, kullanici_id INT NOT NULL, yt_id VARCHAR(30) NOT NULL, ad VARCHAR(120) NOT NULL, resim VARCHAR(500) NOT NULL DEFAULT '', abone BIGINT NULL, izlenme BIGINT NULL, zaman DATETIME NULL, UNIQUE KEY (kullanici_id, yt_id), FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE)$son");
            db()->exec("CREATE TABLE IF NOT EXISTS rakip_film (rakip_id INT NOT NULL, yt VARCHAR(20) NOT NULL, baslik VARCHAR(200) NOT NULL, izlenme BIGINT NOT NULL, yayin DATETIME NOT NULL, sure INT NULL, zaman DATETIME NOT NULL, PRIMARY KEY (rakip_id, yt), FOREIGN KEY (rakip_id) REFERENCES rakipler(id) ON DELETE CASCADE)$son");
            db()->exec("CREATE TABLE IF NOT EXISTS ekip (kanal_id INT NOT NULL, kullanici_id INT NOT NULL, yetki VARCHAR(10) NOT NULL, olusma DATETIME NOT NULL, PRIMARY KEY (kanal_id, kullanici_id), FOREIGN KEY (kanal_id) REFERENCES kanallar(id) ON DELETE CASCADE, FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE)$son");
            sistem_yaz('sema', '15');
        }
        if ((int)sistem('sema', '1') < 16) {
            sutun_ekle('kanallar', 'gizli', 'TINYINT NOT NULL DEFAULT 0');
            sutun_ekle('kanallar', 'gizli_sifre', "VARCHAR(255) NOT NULL DEFAULT ''");
            sistem_yaz('sema', '16');
        }
        if ((int)sistem('sema', '1') < 17) {
            db()->exec("CREATE TABLE IF NOT EXISTS cihazlar (id INT AUTO_INCREMENT PRIMARY KEY, kullanici_id INT NOT NULL, ozet CHAR(64) NOT NULL, ad VARCHAR(60) NOT NULL, iz CHAR(64) NOT NULL, olusma DATETIME NOT NULL, son DATETIME NOT NULL, surpriz VARCHAR(500) NOT NULL DEFAULT '{}',
                UNIQUE KEY (ozet), FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            sistem_yaz('sema', '17');
        }
        if ((int)sistem('sema', '1') < 18) {
            sutun_ekle('videolar', 'esik', 'BIGINT NULL');
            sistem_yaz('sema', '18');
        }
        if ((int)sistem('sema', '1') < 19) {
            $e = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            db()->exec("CREATE TABLE IF NOT EXISTS video_saat (video_id INT NOT NULL, an DATETIME NOT NULL, izlenme BIGINT NOT NULL, PRIMARY KEY (video_id, an), KEY (an), FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE) $e");
            db()->exec("CREATE TABLE IF NOT EXISTS video_kapak (video_id INT NOT NULL, gun DATE NOT NULL, gosterim INT NOT NULL, oran DOUBLE NOT NULL, PRIMARY KEY (video_id, gun), FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE) $e");
            db()->exec("CREATE TABLE IF NOT EXISTS film_veri (video_id INT PRIMARY KEY, veri MEDIUMTEXT NOT NULL, zaman DATETIME NOT NULL, FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE) $e");
            db()->exec("CREATE TABLE IF NOT EXISTS kanal_istek (kanal_id INT NOT NULL, kullanici_id INT NOT NULL, durum VARCHAR(10) NOT NULL DEFAULT 'bekliyor', zaman DATETIME NOT NULL, PRIMARY KEY (kanal_id, kullanici_id), FOREIGN KEY (kanal_id) REFERENCES kanallar(id) ON DELETE CASCADE, FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE) $e");
            sutun_ekle('kanallar', 'kapak_is', "VARCHAR(80) NOT NULL DEFAULT ''");
            sutun_ekle('kanallar', 'kapak_son', "VARCHAR(40) NOT NULL DEFAULT ''");
            sutun_ekle('kanallar', 'kapak_zaman', 'DATETIME NULL');
            sutun_ekle('kanallar', 'kapak_hata', "VARCHAR(190) NOT NULL DEFAULT ''");
            sutun_ekle('videolar', 'abone_gelen', 'INT NULL');
            sutun_ekle('videolar', 'paylasim', 'INT NULL');
            db()->exec('UPDATE kanallar SET analiz_zaman=NULL'); // Yeni raporlar ilk turda gelsin
            sistem_yaz('sema', '19');
        }
        if ((int)sistem('sema', '1') < 20) {
            db()->exec("CREATE TABLE IF NOT EXISTS hesap_paylas (sahip_id INT NOT NULL, kullanici_id INT NOT NULL, olusma DATETIME NOT NULL, PRIMARY KEY (sahip_id, kullanici_id), KEY (kullanici_id), FOREIGN KEY (sahip_id) REFERENCES kullanicilar(id) ON DELETE CASCADE, FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            sutun_ekle('kullanicilar', 'paylas_tamam', 'TINYINT NOT NULL DEFAULT 0');
            sutun_ekle('kullanicilar', 'paylas_yeni', 'TINYINT NOT NULL DEFAULT 0');
            db()->exec('UPDATE kanallar SET analiz_zaman=NULL WHERE pk_acik=1');
            sistem_yaz('sema', '20');
        }
        if ((int)sistem('sema', '1') < 21) {
            $e = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            db()->exec("CREATE TABLE IF NOT EXISTS film_secenek (id INT AUTO_INCREMENT PRIMARY KEY, video_id INT NOT NULL, tur VARCHAR(10) NOT NULL, deger VARCHAR(200) NOT NULL, puan INT NOT NULL, yz INT NULL, neden TEXT NOT NULL, secili TINYINT NOT NULL DEFAULT 0, olusma DATETIME NOT NULL, KEY (video_id, tur), FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE) $e");
            db()->exec("CREATE TABLE IF NOT EXISTS film_oy (secenek_id INT NOT NULL, kullanici_id INT NOT NULL, puan INT NOT NULL, zaman DATETIME NOT NULL, PRIMARY KEY (secenek_id, kullanici_id), FOREIGN KEY (secenek_id) REFERENCES film_secenek(id) ON DELETE CASCADE, FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE) $e");
            db()->exec("CREATE TABLE IF NOT EXISTS kapak_yaris (id INT AUTO_INCREMENT PRIMARY KEY, video_id INT NOT NULL, basla DATETIME NOT NULL, gun INT NOT NULL, sira INT NOT NULL DEFAULT 0, tur_basla DATETIME NOT NULL, bitti DATETIME NULL, kazanan INT NULL, eski VARCHAR(80) NOT NULL DEFAULT '', hata VARCHAR(250) NOT NULL DEFAULT '', veri TEXT NOT NULL, KEY (video_id), FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE) $e");
            sutun_ekle('videolar', 'secim_elle', 'TINYINT NOT NULL DEFAULT 0');
            sistem_yaz('sema', '21');
        }
        if ((int)sistem('sema', '1') < 22) {
            $e = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            db()->exec("CREATE TABLE IF NOT EXISTS film_not (id INT AUTO_INCREMENT PRIMARY KEY, video_id INT NOT NULL, kullanici_id INT NOT NULL, metin VARCHAR(500) NOT NULL, tamam TINYINT NOT NULL DEFAULT 0, zaman DATETIME NOT NULL, KEY (video_id), FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE, FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE) $e");
            db()->exec("CREATE TABLE IF NOT EXISTS giderler (id INT AUTO_INCREMENT PRIMARY KEY, kullanici_id INT NOT NULL, ad VARCHAR(60) NOT NULL, tutar DOUBLE NOT NULL, para VARCHAR(3) NOT NULL, aylik TINYINT NOT NULL DEFAULT 0, bas DATE NOT NULL, bit DATE NULL, KEY (kullanici_id), FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE) $e");
            db()->exec("CREATE TABLE IF NOT EXISTS hedefler (id INT AUTO_INCREMENT PRIMARY KEY, tur VARCHAR(10) NOT NULL, hedef BIGINT NOT NULL, bas DATE NOT NULL, bit DATE NOT NULL, acan INT NOT NULL, tamam DATETIME NULL) $e");
            sistem_yaz('sema', '22');
        }
        if ((int)sistem('sema', '1') < 23) {
            $e = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            db()->exec("CREATE TABLE IF NOT EXISTS isciler (id INT AUTO_INCREMENT PRIMARY KEY, kullanici_id INT NOT NULL, ad VARCHAR(60) NOT NULL, ozet CHAR(64) NOT NULL UNIQUE, surum VARCHAR(20) NOT NULL DEFAULT '', gpu VARCHAR(120) NOT NULL DEFAULT '', motor VARCHAR(60) NOT NULL DEFAULT '', hiz VARCHAR(200) NOT NULL DEFAULT '{}', hazir TINYINT NOT NULL DEFAULT 0, duraklat TINYINT NOT NULL DEFAULT 0, mesaj VARCHAR(200) NOT NULL DEFAULT '', olusma DATETIME NOT NULL, son DATETIME NULL, FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE) $e");
            db()->exec("CREATE TABLE IF NOT EXISTS isci_kod (ozet CHAR(64) NOT NULL PRIMARY KEY, kullanici_id INT NOT NULL, bitis DATETIME NOT NULL, FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE) $e");
            db()->exec("CREATE TABLE IF NOT EXISTS isci_deneme (ip CHAR(64) NOT NULL, zaman DATETIME NOT NULL, KEY (ip, zaman)) $e");
            db()->exec("CREATE TABLE IF NOT EXISTS klipler (id INT AUTO_INCREMENT PRIMARY KEY, video_id INT NOT NULL, no INT NOT NULL, ad VARCHAR(200) NOT NULL, tarz VARCHAR(12) NOT NULL, durum VARCHAR(12) NOT NULL, boyut BIGINT NOT NULL, kaynak VARCHAR(60) NOT NULL DEFAULT '', sonuc VARCHAR(60) NOT NULL DEFAULT '', sonuc_boyut BIGINT NOT NULL DEFAULT 0, karsi VARCHAR(60) NOT NULL DEFAULT '', en INT NULL, boy INT NULL, kare INT NULL, isci_id INT NULL, islem CHAR(16) NOT NULL DEFAULT '', yuzde DOUBLE NOT NULL DEFAULT 0, asama VARCHAR(8) NOT NULL DEFAULT '', kalan INT NULL, hata VARCHAR(250) NOT NULL DEFAULT '', deneme INT NOT NULL DEFAULT 0, sira BIGINT NOT NULL DEFAULT 0, ekleyen INT NULL, olusma DATETIME NOT NULL, basla DATETIME NULL, bitti DATETIME NULL, islem_sn INT NULL, motor VARCHAR(60) NOT NULL DEFAULT '', indirildi DATETIME NULL, UNIQUE (video_id, no), KEY (durum, sira), FOREIGN KEY (video_id) REFERENCES videolar(id) ON DELETE CASCADE) $e");
            sistem_yaz('sema', '23');
        }
    } finally {
        deger("SELECT RELEASE_LOCK('film_sema')");
    }
}
