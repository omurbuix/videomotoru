package com.ticaretmotoru.filmdeposu

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.content.pm.ServiceInfo
import android.media.MediaMetadataRetriever
import android.net.Uri
import android.os.Build
import android.provider.OpenableColumns
import androidx.core.app.NotificationCompat
import androidx.core.content.ContextCompat
import androidx.work.BackoffPolicy
import androidx.work.Constraints
import androidx.work.CoroutineWorker
import androidx.work.ExistingPeriodicWorkPolicy
import androidx.work.ExistingWorkPolicy
import androidx.work.ForegroundInfo
import androidx.work.NetworkType
import androidx.work.OneTimeWorkRequestBuilder
import androidx.work.PeriodicWorkRequestBuilder
import androidx.work.WorkManager
import androidx.work.WorkerParameters
import androidx.work.workDataOf
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.delay
import kotlinx.coroutines.withContext
import java.io.FileInputStream
import java.nio.ByteBuffer
import java.util.concurrent.TimeUnit

private const val KANAL_IS = "isler"
private const val KANAL_HABER = "haberler"

data class SeciliDosya(val uri: Uri, val ad: String, val boyut: Long)
fun dosyaBilgi(c: Context, u: Uri): SeciliDosya? {
    var ad = u.lastPathSegment ?: "video.mp4"
    var b = -1L
    if (u.scheme == "content") c.contentResolver.query(u, arrayOf(OpenableColumns.DISPLAY_NAME, OpenableColumns.SIZE), null, null, null)?.use { if (it.moveToFirst()) { it.getString(0)?.let { x -> ad = x }; if (!it.isNull(1)) b = it.getLong(1) } }
    if (b <= 0) b = try { c.contentResolver.openFileDescriptor(u, "r")?.use { it.statSize } ?: -1 } catch (_: Exception) { -1 }
    return if (b > 0) SeciliDosya(u, ad, b) else null
}

object Isler {
    private val ag = Constraints.Builder().setRequiredNetworkType(NetworkType.CONNECTED).build()
    fun kanallariKur(c: Context) = c.getSystemService(NotificationManager::class.java).run {
        createNotificationChannel(NotificationChannel(KANAL_IS, "Süren yüklemeler", NotificationManager.IMPORTANCE_LOW))
        createNotificationChannel(NotificationChannel(KANAL_HABER, "Bildirimler", NotificationManager.IMPORTANCE_DEFAULT))
    }
    fun videoYukle(c: Context, film: Int, baslik: String, d: SeciliDosya) {
        try { c.contentResolver.takePersistableUriPermission(d.uri, Intent.FLAG_GRANT_READ_URI_PERMISSION) } catch (_: Exception) { }
        WorkManager.getInstance(c).enqueueUniqueWork("yukle-$film", ExistingWorkPolicy.REPLACE, OneTimeWorkRequestBuilder<YukleIsi>().setConstraints(ag).setBackoffCriteria(BackoffPolicy.LINEAR, 20, TimeUnit.SECONDS)
            .setInputData(workDataOf("film" to film, "baslik" to baslik, "uri" to d.uri.toString(), "ad" to d.ad, "boyut" to d.boyut)).build())
    }
    fun yukleDurdur(c: Context, film: Int) { WorkManager.getInstance(c).cancelUniqueWork("yukle-$film") }
    fun youtubeGonder(c: Context, film: Int, baslik: String) {
        WorkManager.getInstance(c).enqueueUniqueWork("gonder-$film", ExistingWorkPolicy.KEEP, OneTimeWorkRequestBuilder<GonderIsi>().setConstraints(ag).setBackoffCriteria(BackoffPolicy.LINEAR, 30, TimeUnit.SECONDS)
            .setInputData(workDataOf("film" to film, "baslik" to baslik)).build())
    }
    fun gonderDurdur(c: Context, film: Int) { WorkManager.getInstance(c).cancelUniqueWork("gonder-$film") }
    fun bildirimleriKur(c: Context) {
        WorkManager.getInstance(c).enqueueUniquePeriodicWork("bildirim", ExistingPeriodicWorkPolicy.KEEP, PeriodicWorkRequestBuilder<BildirimIsi>(15, TimeUnit.MINUTES).setConstraints(ag).build())
    }
    fun hepsiniDurdur(c: Context) { WorkManager.getInstance(c).cancelAllWork(); c.getSystemService(NotificationManager::class.java).cancelAll() }
    fun izinVar(c: Context) = Build.VERSION.SDK_INT < 33 || ContextCompat.checkSelfPermission(c, android.Manifest.permission.POST_NOTIFICATIONS) == PackageManager.PERMISSION_GRANTED

    fun ac(c: Context, url: String, no: Int): PendingIntent = PendingIntent.getActivity(c, no, Intent(c, MainActivity::class.java).putExtra("url", url).setFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP), PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
    fun haber(c: Context, no: Int, baslik: String, metin: String, url: String) {
        if (!izinVar(c)) return
        c.getSystemService(NotificationManager::class.java).notify(no, NotificationCompat.Builder(c, KANAL_HABER).setSmallIcon(R.drawable.bildirim).setColor(0xFFD8343D.toInt()).setContentTitle(baslik).setContentText(metin)
            .setStyle(NotificationCompat.BigTextStyle().bigText(metin)).setContentIntent(ac(c, url, no)).setAutoCancel(true).build())
    }
    fun surenBildirim(c: Context, film: Int, baslik: String, metin: String, yuzde: Int): Notification = NotificationCompat.Builder(c, KANAL_IS).setSmallIcon(R.drawable.bildirim).setColor(0xFFD8343D.toInt()).setContentTitle(baslik).setContentText("$metin %$yuzde")
        .setProgress(100, yuzde, yuzde == 0).setOngoing(true).setOnlyAlertOnce(true).setContentIntent(ac(c, "index.php?s=video&id=$film", film)).build()
}

/** Uzun işlerin ortak yanı: ekranda kalan bildirim. */
abstract class UzunIs(c: Context, p: WorkerParameters) : CoroutineWorker(c, p) {
    protected val film = inputData.getInt("film", 0)
    protected val baslik = inputData.getString("baslik") ?: "Film"
    protected abstract val metin: String
    private var son = -1
    private fun bilgi(y: Int): ForegroundInfo {
        val b = Isler.surenBildirim(applicationContext, film, baslik, metin, y)
        return if (Build.VERSION.SDK_INT >= 29) ForegroundInfo(id(), b, ServiceInfo.FOREGROUND_SERVICE_TYPE_DATA_SYNC) else ForegroundInfo(id(), b)
    }
    private fun id() = film * 2 + (if (this is YukleIsi) 0 else 1) + 100_000
    override suspend fun getForegroundInfo() = bilgi(0)
    protected suspend fun ilerle(simdi: Long, toplam: Long) {
        val y = if (toplam > 0) (simdi * 100 / toplam).toInt() else 0
        if (y == son) return
        son = y
        try { setForeground(bilgi(y)) } catch (_: Exception) { /* arka planda başlatılamadıysa iş yine sürer */ }
    }
    protected suspend fun bitti() = withContext(Dispatchers.Main) { Api.degisti() }
}

/** Videoyu telefondan panele parça parça taşır. Bağlantı kopunca kaldığı yerden sürer. */
class YukleIsi(c: Context, p: WorkerParameters) : UzunIs(c, p) {
    override val metin = "Panele yükleniyor"
    override suspend fun doWork(): Result = withContext(Dispatchers.IO) {
        Api.kur(applicationContext)
        val u = Uri.parse(inputData.getString("uri"))
        val boy = inputData.getLong("boyut", 0)
        val url = "index.php?s=video&id=$film"
        try {
            ilerle(0, boy)
            val b = Api.yolla("yukle_basla", "id" to film, "dosya_adi" to inputData.getString("ad"), "boyut" to boy, "iz" to "tel-$boy")
            var konum = b.optLong("konum")
            val parca = b.optInt("parca", 4 shl 20).coerceIn(65536, 8 shl 20)
            val sn = sureBul(u)
            withContext(Dispatchers.Main) { Api.degisti() }
            applicationContext.contentResolver.openFileDescriptor(u, "r")!!.use { fd -> FileInputStream(fd.fileDescriptor).use { f ->
                var hata = 0
                while (konum < boy) {
                    if (isStopped) return@withContext Result.retry()
                    val t = ByteBuffer.allocate(minOf(parca.toLong(), boy - konum).toInt())
                    f.channel.position(konum)
                    while (t.hasRemaining() && f.channel.read(t) >= 0) { /* parça dolana kadar */ }
                    if (t.hasRemaining()) throw ApiHata("Video dosyası okunamadı. Taşınmış ya da silinmiş olabilir.", 422)
                    try {
                        konum = Api.dosya("yukle_parca", t.array(), "id" to film, "konum" to konum, "sure" to sn).optLong("konum"); hata = 0
                    } catch (e: ApiHata) {
                        if (e.kod == 409 && e.govde != null && e.govde.has("konum")) konum = e.govde.optLong("konum")
                        else if ((e.kod == 0 || e.kod >= 500) && e.kod != 507 && ++hata <= 5) delay(3000L * hata)
                        else throw e
                    }
                    ilerle(konum, boy)
                }
            } }
            bitti()
            Isler.haber(applicationContext, film, baslik, "Video panele yüklendi.", url)
            Result.success()
        } catch (e: ApiHata) {
            if (e.kod == 0 || (e.kod >= 500 && e.kod != 507)) Result.retry()
            else { Isler.haber(applicationContext, film, "$baslik yüklenemedi", e.message ?: "", url); bitti(); Result.failure() }
        } catch (e: SecurityException) { Isler.haber(applicationContext, film, "$baslik yüklenemedi", "Dosyaya erişim kapandı. Videoyu yeniden seç, kaldığı yerden sürer.", url); Result.failure() }
        catch (e: java.io.IOException) { Isler.haber(applicationContext, film, "$baslik yüklenemedi", "Video dosyası okunamadı. Yeniden seç, kaldığı yerden sürer.", url); Result.failure() }
    }
    private fun sureBul(u: Uri): Long = try { MediaMetadataRetriever().run { setDataSource(applicationContext, u); val s = extractMetadata(MediaMetadataRetriever.METADATA_KEY_DURATION)?.toLongOrNull() ?: 0; release(); s / 1000 } } catch (_: Exception) { 0 }
}

/** Paneldeki filmi YouTube'a gönderir. İş sunucuda yapılır; telefon yalnızca sürdürür, veri harcamaz. */
class GonderIsi(c: Context, p: WorkerParameters) : UzunIs(c, p) {
    override val metin = "YouTube'a gidiyor"
    override suspend fun doWork(): Result {
        Api.kur(applicationContext)
        var hata = 0
        ilerle(0, 1)
        while (true) {
            if (isStopped) return Result.retry()
            try {
                val j = Api.yolla("yt_surdur", "id" to film)
                hata = 0
                if (j.optBoolean("bitti")) { Isler.haber(applicationContext, film, baslik, j.yazi("uyari").ifEmpty { "Film YouTube'a gönderildi." }, "index.php?s=video&id=$film"); bitti(); return Result.success() }
                ilerle(j.optLong("konum"), j.optLong("toplam"))
            } catch (e: ApiHata) {
                if (e.kod != 0 && e.kod < 500) { Isler.haber(applicationContext, film, "$baslik gönderilemedi", e.message ?: "", "index.php?s=video&id=$film"); bitti(); return Result.failure() }
                if (++hata > 6) return Result.retry()
                delay(5000L * hata)
            }
        }
    }
}

/** 15 dakikada bir yeni bildirim var mı diye bakar. */
class BildirimIsi(c: Context, p: WorkerParameters) : CoroutineWorker(c, p) {
    override suspend fun doWork(): Result {
        Api.kur(applicationContext)
        Guncelleme.haberVer(applicationContext)
        if (Api.anahtar.isEmpty()) return Result.success()
        return try {
            val eski = Api.sonBildirim
            val j = Api.al("bildirimler", "sonra" to maxOf(eski, 0))
            if (eski >= 0) j.optJSONArray("bildirimler").liste { it }.reversed().forEach { Isler.haber(applicationContext, 500_000 + it.optInt("id"), it.yazi("baslik"), it.yazi("metin"), it.yazi("url")) }
            Api.sonBildirim = j.optInt("son")
            Result.success()
        } catch (_: ApiHata) { Result.success() }
    }
}
