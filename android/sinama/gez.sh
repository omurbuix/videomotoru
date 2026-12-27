#!/bin/bash
adb install -r android/app/build/outputs/apk/debug/app-debug.apk && adb install -r android/app/build/outputs/apk/androidTest/debug/app-debug-androidTest.apk
adb logcat -c
adb shell am instrument -w com.ticaretmotoru.filmdeposu.test/androidx.test.runner.AndroidJUnitRunner | tee /tmp/gez.log
adb logcat -d -t 400 '*:E' >> /tmp/gez.log
adb pull /sdcard/Android/data/com.ticaretmotoru.filmdeposu/files/ekran ekran

grep -q 'OK (1 test)' /tmp/gez.log
S=$?
# Uygulama kendini güncelliyor mu? Panele 99 numaralı sürüm konur, uygulamadaki düğmeye basılır.
P=com.ticaretmotoru.filmdeposu; mkdir -p indir; cp /tmp/yeni.apk indir/FilmDeposu.apk; bash android/surum.sh indir/FilmDeposu.apk indir/surum.json
adb shell pm clear $P >/dev/null; adb shell appops set $P REQUEST_INSTALL_PACKAGES allow; adb shell pm grant $P android.permission.POST_NOTIFICATIONS
dokun() { for i in 1 2 3 4 5 6 7 8; do adb shell uiautomator dump /sdcard/u.xml >/dev/null 2>&1; X=$(adb shell cat /sdcard/u.xml | python3 -c "import sys,re; m=re.search(r'text=\"$1\"[^>]*bounds=\"\[(\d+),(\d+)\]\[(\d+),(\d+)\]', sys.stdin.read()); print((int(m[1])+int(m[3]))//2,(int(m[2])+int(m[4]))//2) if m else None"); [ -n "$X" ] && { adb shell input tap $X; return 0; }; sleep 2; done; return 1; }
kod() { adb shell dumpsys package $P | grep -oE 'versionCode=[0-9]+' | head -1; }
echo "önce $(kod)" | tee -a /tmp/gez.log
adb shell am start -W -n $P/.MainActivity >/dev/null; sleep 6; adb exec-out screencap -p > ekran/90-guncelleme.png
dokun "Şimdi güncelle" || { echo "güncelle düğmesi yok" | tee -a /tmp/gez.log; S=1; }
sleep 3; adb exec-out screencap -p > ekran/91-kuruluyor.png
for i in $(seq 1 20); do [ "$(kod)" = versionCode=99 ] && { echo "$i. bakışta kuruldu" >> /tmp/gez.log; break; }; sleep 3; done
[ "$(kod)" = versionCode=99 ] || { adb exec-out screencap -p > ekran/91b-onay.png; dokun "Update"; sleep 10; }
echo "sonra $(kod)" | tee -a /tmp/gez.log; [ "$(kod)" = versionCode=99 ] || S=1
sleep 4; adb shell cmd statusbar expand-notifications; sleep 3; adb exec-out screencap -p > ekran/92-guncellendi.png; adb shell cmd statusbar collapse
# Küçültülmüş yayın sürümü de açılıyor mu? (Deneme anahtarıyla imzalanır, giriş ekranı beklenir.)
adb uninstall com.ticaretmotoru.filmdeposu >/dev/null
keytool -genkeypair -keystore /tmp/d.p12 -storetype PKCS12 -alias d -keyalg RSA -validity 9 -dname CN=d -storepass deneme1 2>/dev/null
B=$(ls -d $ANDROID_HOME/build-tools/* | sort -V | tail -1); $B/zipalign -f 4 android/app/build/outputs/apk/release/app-release-unsigned.apk /tmp/r.apk; $B/apksigner sign --ks /tmp/d.p12 --ks-pass pass:deneme1 /tmp/r.apk
rm -rf indir; adb logcat -c; adb install /tmp/r.apk; adb shell am start -W -n com.ticaretmotoru.filmdeposu/.MainActivity; sleep 8
adb exec-out screencap -p > ekran/99-yayin-surumu.png
adb logcat -d | grep -E "FATAL|AndroidRuntime" >> /tmp/gez.log; adb shell pidof com.ticaretmotoru.filmdeposu | tee -a /tmp/gez.log || S=1
exit $S
