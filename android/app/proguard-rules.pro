-dontwarn okhttp3.internal.platform.**
-dontwarn org.conscrypt.**
-dontwarn org.bouncycastle.**
-dontwarn org.openjsse.**
-keep class * extends androidx.work.ListenableWorker { <init>(...); }
# Kod gizlenmez: güvenlik taramaları uygulamanın ne yaptığını açıkça görebilsin.
-dontobfuscate
