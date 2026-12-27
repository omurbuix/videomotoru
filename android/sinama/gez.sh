#!/bin/bash
adb install -r android/app/build/outputs/apk/debug/app-debug.apk && adb install -r android/app/build/outputs/apk/androidTest/debug/app-debug-androidTest.apk
adb logcat -c
adb shell am instrument -w com.ticaretmotoru.filmdeposu.test/androidx.test.runner.AndroidJUnitRunner | tee /tmp/gez.log
adb logcat -d -t 400 '*:E' >> /tmp/gez.log
adb pull /sdcard/Android/data/com.ticaretmotoru.filmdeposu/files/ekran ekran
# Küçültülmüş (yayın) sürümü de açılıyor mu?
grep -q 'OK (1 test)' /tmp/gez.log
