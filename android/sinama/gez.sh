#!/bin/bash
adb install -r android/app/build/outputs/apk/debug/app-debug.apk && adb install -r android/app/build/outputs/apk/androidTest/debug/app-debug-androidTest.apk
adb logcat -c
adb shell am instrument -w com.ticaretmotoru.filmdeposu.test/androidx.test.runner.AndroidJUnitRunner | tee /tmp/gez.log
adb logcat -d -t 400 '*:E' >> /tmp/gez.log
adb pull /sdcard/Android/data/com.ticaretmotoru.filmdeposu/files/ekran ekran

grep -q 'OK (1 test)' /tmp/gez.log
S=$?
# Küçültülmüş yayın sürümü de açılıyor mu? (Deneme anahtarıyla imzalanır, giriş ekranı beklenir.)
adb uninstall com.ticaretmotoru.filmdeposu >/dev/null
keytool -genkeypair -keystore /tmp/d.p12 -storetype PKCS12 -alias d -keyalg RSA -validity 9 -dname CN=d -storepass deneme1 2>/dev/null
B=$(ls -d $ANDROID_HOME/build-tools/* | sort -V | tail -1); $B/zipalign -f 4 android/app/build/outputs/apk/release/app-release-unsigned.apk /tmp/r.apk; $B/apksigner sign --ks /tmp/d.p12 --ks-pass pass:deneme1 /tmp/r.apk
adb logcat -c; adb install /tmp/r.apk; adb shell am start -W -n com.ticaretmotoru.filmdeposu/.MainActivity; sleep 8
adb exec-out screencap -p > ekran/99-yayin-surumu.png
adb logcat -d | grep -E "FATAL|AndroidRuntime" >> /tmp/gez.log; adb shell pidof com.ticaretmotoru.filmdeposu | tee -a /tmp/gez.log || S=1
exit $S
