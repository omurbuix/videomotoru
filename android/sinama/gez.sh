#!/bin/bash
adb install -r android/app/build/outputs/apk/debug/app-debug.apk && adb install -r android/app/build/outputs/apk/androidTest/debug/app-debug-androidTest.apk
adb logcat -c
adb shell am instrument -w com.ticaretmotoru.filmdeposu.test/androidx.test.runner.AndroidJUnitRunner | tee /tmp/gez.log
adb logcat -d -t 400 '*:E' >> /tmp/gez.log
adb pull /sdcard/Android/data/com.ticaretmotoru.filmdeposu/files/ekran ekran

grep -q 'OK (1 test)' /tmp/gez.log
S=$?
# Yeni sürüm haberi: panele 99 numaralı sürüm konur.
P=com.ticaretmotoru.filmdeposu; mkdir -p indir; cp /tmp/yeni.apk indir/FilmDeposu.apk; bash android/surum.sh indir/FilmDeposu.apk indir/surum.json
adb shell pm clear $P >/dev/null; adb shell pm grant $P android.permission.POST_NOTIFICATIONS
adb shell am start -W -n $P/.MainActivity >/dev/null; sleep 8; adb exec-out screencap -p > ekran/90-guncelleme.png
adb shell uiautomator dump /sdcard/u.xml >/dev/null 2>&1; adb shell cat /sdcard/u.xml | grep -q "Yeni sürümü indir" && echo "güncelleme haberi göründü" | tee -a /tmp/gez.log || S=1
echo "yayın sürümünün izinleri:" | tee -a /tmp/gez.log; $(ls -d $ANDROID_HOME/build-tools/* | sort -V | tail -1)/aapt2 dump permissions android/app/build/outputs/apk/release/app-release-unsigned.apk | tee -a /tmp/gez.log
# Küçültülmüş yayın sürümü de açılıyor mu? (Deneme anahtarıyla imzalanır, giriş ekranı beklenir.)
adb uninstall com.ticaretmotoru.filmdeposu >/dev/null
keytool -genkeypair -keystore /tmp/d.p12 -storetype PKCS12 -alias d -keyalg RSA -validity 9 -dname CN=d -storepass deneme1 2>/dev/null
B=$(ls -d $ANDROID_HOME/build-tools/* | sort -V | tail -1); $B/zipalign -f 4 android/app/build/outputs/apk/release/app-release-unsigned.apk /tmp/r.apk; $B/apksigner sign --ks /tmp/d.p12 --ks-pass pass:deneme1 /tmp/r.apk
rm -rf indir; adb logcat -c; adb install /tmp/r.apk; adb shell am start -W -n com.ticaretmotoru.filmdeposu/.MainActivity; sleep 8
adb exec-out screencap -p > ekran/99-yayin-surumu.png
adb logcat -d | grep -E "FATAL|AndroidRuntime" >> /tmp/gez.log; adb shell pidof com.ticaretmotoru.filmdeposu | tee -a /tmp/gez.log || S=1
exit $S
