#!/bin/bash
# İmza anahtarını sunucudan alır; ilk seferde üretip saklar. Klasör okunamıyorsa durur, yanlışlıkla yeni anahtar üretmez.
set -euo pipefail
K=$RUNNER_TEMP/imza; mkdir -p "$K"; chmod 700 "$K"
command -v lftp >/dev/null || { sudo apt-get update -qq; sudo apt-get install -y -qq lftp >/dev/null; }
f() { lftp -c "set ftp:ssl-force yes; set ftp:ssl-protect-data yes; set net:max-retries 3; set net:timeout 30; set cmd:fail-exit yes; open --user \"$U\" --env-password \"$H\"; $1"; }
# "koy": hazır APK'yı siteye yükler. Yarım dosya indirilmesin diye önce geçici adla gider.
if [ "${1:-}" = koy ]; then
  f "cls -1" | grep -q '^indir' || f "mkdir indir"
  f "put $2 -o indir/yeni.tmp; mv indir/yeni.tmp indir/FilmDeposu.apk; put $3 -o indir/surum.json; cls -l indir/"
  exit 0
fi
f "cls -1 inc/" > /tmp/liste
grep -q 'cekirdek.php' /tmp/liste || { echo "Panel klasörü görülemedi"; exit 1; }
if grep -q 'imza' /tmp/liste; then
  f "get inc/imza/filmdeposu.p12 -o $K/filmdeposu.p12; get inc/imza/sifre -o $K/sifre"
  echo "Anahtar alındı"
else
  openssl rand -hex 24 > "$K/sifre"
  keytool -genkeypair -storetype PKCS12 -keystore "$K/filmdeposu.p12" -alias filmdeposu -keyalg RSA -keysize 4096 -validity 12000 -dname "CN=Film Deposu" -storepass:file "$K/sifre" -keypass:file "$K/sifre" 2>/dev/null
  f "mkdir inc/imza; put $K/filmdeposu.p12 -o inc/imza/filmdeposu.p12; put $K/sifre -o inc/imza/sifre; chmod 600 inc/imza/filmdeposu.p12; chmod 600 inc/imza/sifre"
  echo "Yeni anahtar üretildi ve saklandı"
fi
echo "::add-mask::$(cat "$K/sifre")"
