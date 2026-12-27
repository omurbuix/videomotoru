#!/bin/bash
# surum.sh <apk> <çıktı>: APK'nın içindeki sürümden surum.json üretir.
set -euo pipefail
A=$(ls -d "$ANDROID_HOME"/build-tools/* | sort -V | tail -1)/aapt2
B=$("$A" dump badging "$1"); B=${B%%$'\n'*}
K=$(sed -E "s/.*versionCode='([0-9]+)'.*/\1/" <<< "$B"); N=$(sed -E "s/.*versionName='([^']+)'.*/\1/" <<< "$B")
jq -n --argjson surum "$K" --arg ad "$N" --arg yenilik "$(cat "$(dirname "$0")/YENILIK.txt")" --arg ozet "$(sha256sum "$1" | cut -d' ' -f1)" --argjson boyut "$(stat -c %s "$1")" '{surum:$surum,ad:$ad,yenilik:$yenilik,ozet:$ozet,boyut:$boyut}' > "$2"
cat "$2"
