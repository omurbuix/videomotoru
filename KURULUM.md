# Kurulum

1. cPanel'de bir alt alan adı aç, zip'i onun klasörüne yükleyip çıkar.
2. "MySQL Veritabanları"ndan bir veritabanı ve kullanıcı oluştur, kullanıcıya tüm yetkileri ver.
3. PHP sürümü 8.1 veya üstü olsun. `pdo_mysql`, `mbstring` ve `curl` eklentileri açık olsun.
4. Tarayıcıda `https://site-adresin/kurulum.php` aç, formu doldur. Bunu dosyaları yükler yüklemez yap: kurulumu ilk tamamlayan kişi yönetici olur.

## YouTube sayıları

1. console.cloud.google.com adresinde bir proje oluştur.
2. "YouTube Data API v3"ü etkinleştir.
3. Kimlik Bilgileri > Kimlik bilgisi oluştur > API anahtarı.
4. Anahtarı yalnızca YouTube Data API v3 ile sınırla.
5. Panelde Yönetim > YouTube API anahtarı alanına yapıştır.

Sayılar panel açıldıkça en fazla saatte bir tazelenir. Haftalık artışın her gün kaydedilmesi için cPanel > Cron Jobs'a günde bir kez şunu ekle:

    php /home/KULLANICI/SITE_KLASORU/cron.php

## Yedek

Veritabanını ve kurulumda seçtiğin depo klasörünü yedekle. Videolar depo klasöründedir.
