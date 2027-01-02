#!/bin/bash
# Programı siteye koyar. Yarım dosya inmesin diye önce geçici adla gider, sürüm yazısı en son değişir.
set -euo pipefail
command -v lftp >/dev/null || { sudo apt-get update -qq; sudo apt-get install -y -qq lftp >/dev/null; }
f() { lftp -c "set ftp:ssl-force yes; set ftp:ssl-protect-data yes; set net:max-retries 3; set net:timeout 30; set cmd:fail-exit yes; open --user \"$U\" --env-password \"$H\"; $1"; }
f "cls -1" | grep -q '^indir' || f "mkdir indir"
f "put $1 -o indir/yeni4k.tmp; mv indir/yeni4k.tmp indir/FilmDeposu4K.exe; put $(dirname "$0")/SURUM -o indir/4k-surum.txt; cls -l indir/"
