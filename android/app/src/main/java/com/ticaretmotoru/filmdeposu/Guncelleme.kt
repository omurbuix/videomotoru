package com.ticaretmotoru.filmdeposu

import android.app.PendingIntent
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.pm.PackageInstaller
import android.net.Uri
import android.os.Build
import android.provider.Settings
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableFloatStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import okhttp3.Request
import java.io.File
import java.security.MessageDigest

class YeniSurum(val kod: Int, val ad: String, val yenilik: String, val ozet: String, val boyut: Long)

/** Uygulama kendini günceller: panelden indirir, dosyayı doğrular, Android'in kurucusuna verir. Tarayıcı açılmaz. */
object Guncelleme {
    private const val NO = 900_001
    private val alan = CoroutineScope(SupervisorJob() + Dispatchers.Main)
    var yeni by mutableStateOf<YeniSurum?>(null)
    var pencere by mutableStateOf(false)
    /** "" bekliyor, "iniyor", "kuruluyor" */
    var hal by mutableStateOf("")
    var oran by mutableFloatStateOf(0f)
    var hata by mutableStateOf("")

    suspend fun bak(): YeniSurum? {
        val y = try { Api.al("surum").run { YeniSurum(optInt("surum"), yazi("ad"), yazi("yenilik"), yazi("ozet"), optLong("boyut")) } } catch (_: ApiHata) { return yeni }
        val s = if (y.kod > BuildConfig.VERSION_CODE) y else null
        withContext(Dispatchers.Main) { yeni = s }
        return s
    }
    /** Arka plandaki kontrol: her sürüm için bir kez haber verir. */
    suspend fun haberVer(c: Context) {
        val y = bak() ?: return
        val p = c.getSharedPreferences("panel", Context.MODE_PRIVATE)
        if (p.getInt("haber_surum", 0) >= y.kod) return
        Isler.haber(c, NO, "Film Deposu güncellemesi hazır", "Dokun, hemen burada güncellensin." + if (y.yenilik.isNotEmpty()) "\n" + y.yenilik else "", "guncelle")
        p.edit().putInt("haber_surum", y.kod).apply()
    }
    fun izinVar(c: Context) = c.packageManager.canRequestPackageInstalls()
    fun baslat(c: Context) {
        val y = yeni ?: return
        if (hal.isNotEmpty()) return
        val u = c.applicationContext
        hal = "iniyor"; oran = 0f; hata = ""
        alan.launch {
            try { val f = indir(u, y); hal = "kuruluyor"; withContext(Dispatchers.IO) { kur(u, f) } }
            catch (e: ApiHata) { hal = ""; hata = e.message ?: "" }
            catch (_: Exception) { hal = ""; hata = "Güncelleme kurulamadı. Tekrar dene." }
        }
    }
    private suspend fun indir(c: Context, y: YeniSurum): File = withContext(Dispatchers.IO) {
        val f = File(c.cacheDir, "guncelleme.apk")
        val m = MessageDigest.getInstance("SHA-256")
        try {
            Api.istemci.newCall(Request.Builder().url(Api.adres("uygulama.php")).build()).execute().use { r ->
                if (r.code != 200) throw ApiHata("Güncelleme indirilemedi. Biraz sonra tekrar dene.", r.code)
                val top = y.boyut.takeIf { it > 0 } ?: r.body!!.contentLength()
                r.body!!.byteStream().use { g -> f.outputStream().use { o ->
                    val t = ByteArray(64 * 1024); var n = 0L
                    while (true) { val k = g.read(t); if (k < 0) break; o.write(t, 0, k); m.update(t, 0, k); n += k; if (top > 0) { val x = n.toFloat() / top; withContext(Dispatchers.Main) { oran = x } } }
                } }
            }
        } catch (_: java.io.IOException) { throw ApiHata("İndirme yarım kaldı. İnternet bağlantını kontrol edip tekrar dene.", 0) }
        if (y.ozet.isNotEmpty() && m.digest().joinToString("") { "%02x".format(it) } != y.ozet) { f.delete(); throw ApiHata("İnen dosya eksik ya da bozuk. Tekrar dene.", 0) }
        f
    }
    /** İmza aynı değilse Android kurmayı zaten reddeder. Android 12 ve sonrasında izin verildiyse onay sormadan kurulabilir. */
    private fun kur(c: Context, f: File) {
        val k = c.packageManager.packageInstaller
        k.mySessions.forEach { try { k.abandonSession(it.sessionId) } catch (_: Exception) { } }
        val p = PackageInstaller.SessionParams(PackageInstaller.SessionParams.MODE_FULL_INSTALL).apply {
            setAppPackageName(c.packageName); setSize(f.length())
            if (Build.VERSION.SDK_INT >= 31) setRequireUserAction(PackageInstaller.SessionParams.USER_ACTION_NOT_REQUIRED)
        }
        val no = k.createSession(p)
        k.openSession(no).use { s ->
            s.openWrite("film", 0, f.length()).use { o -> f.inputStream().use { it.copyTo(o) }; s.fsync(o) }
            val b = if (Build.VERSION.SDK_INT >= 31) PendingIntent.FLAG_MUTABLE else 0
            s.commit(PendingIntent.getBroadcast(c, no, Intent(c, KurulumAlici::class.java), PendingIntent.FLAG_UPDATE_CURRENT or b).intentSender)
        }
    }
}

/** Android kurulumun sonucunu ya da onay penceresini buraya yollar. */
class KurulumAlici : BroadcastReceiver() {
    override fun onReceive(c: Context, i: Intent) {
        when (i.getIntExtra(PackageInstaller.EXTRA_STATUS, -999)) {
            PackageInstaller.STATUS_PENDING_USER_ACTION -> {
                @Suppress("DEPRECATION") val o = i.getParcelableExtra<Intent>(Intent.EXTRA_INTENT)
                if (o != null) c.startActivity(o.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK))
            }
            PackageInstaller.STATUS_SUCCESS -> Guncelleme.hal = ""
            PackageInstaller.STATUS_FAILURE_ABORTED -> { Guncelleme.hal = ""; Guncelleme.hata = "Kurulum iptal edildi." }
            PackageInstaller.STATUS_FAILURE_STORAGE -> { Guncelleme.hal = ""; Guncelleme.hata = "Telefonda yer kalmamış. Biraz yer açıp tekrar dene." }
            else -> { Guncelleme.hal = ""; Guncelleme.hata = "Güncelleme kurulamadı. Tekrar dene." }
        }
    }
}
/** Kurulum bitince eski sürüm kapanır; yeni sürüm kendini haber verir. */
class GuncellendiAlici : BroadcastReceiver() {
    override fun onReceive(c: Context, i: Intent) {
        if (i.action != Intent.ACTION_MY_PACKAGE_REPLACED) return
        File(c.cacheDir, "guncelleme.apk").delete()
        Isler.haber(c, 900_001, "Film Deposu güncellendi", "Sürüm ${BuildConfig.VERSION_NAME} kuruldu. Açmak için dokun.", "index.php")
    }
}

@Composable
fun GuncellemePenceresi(hemen: Boolean, basladi: () -> Unit) {
    val c = LocalContext.current
    val g = Guncelleme
    val izin = rememberLauncherForActivityResult(ActivityResultContracts.StartActivityForResult()) { if (g.izinVar(c)) g.baslat(c) else g.hata = "Güncelleme için izin gerekiyor." }
    fun basla() { g.hata = ""; if (g.izinVar(c)) g.baslat(c) else izin.launch(Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES, Uri.parse("package:" + c.packageName))) }
    LaunchedEffect(Unit) { if (g.bak() != null && !hemen) g.pencere = true }
    LaunchedEffect(hemen) { if (hemen) { basladi(); if (g.bak() != null) { g.pencere = true; if (g.izinVar(c)) g.baslat(c) } } }
    val y = g.yeni
    if (!g.pencere || y == null) return
    AltSayfa({ g.pencere = false }) {
        Text("Yeni sürüm hazır", style = MaterialTheme.typography.headlineSmall, color = renk.yazi)
        SolukYazi("Film Deposu ${y.ad}" + if (y.boyut > 0) ", ${boyut(y.boyut)}" else "", stil = MaterialTheme.typography.bodyMedium)
        if (y.yenilik.isNotEmpty()) Kart { Column(verticalArrangement = Arrangement.spacedBy(8.dp)) { y.yenilik.lines().filter { it.isNotBlank() }.forEach { Text(it, color = renk.yazi, style = MaterialTheme.typography.bodyMedium) } } }
        if (g.hata.isNotEmpty()) Uyari(g.hata)
        if (g.hal.isEmpty()) {
            if (!g.izinVar(c)) SolukYazi("İlk seferde telefon senden bir izin ister. Açılan ekranda Film Deposu'na izin verip geri dön, bir daha sormaz.")
            Dugme("Şimdi güncelle", Modifier.fillMaxWidth(), "indir", ana = true) { basla() }
            Dugme("Sonra", Modifier.fillMaxWidth()) { g.pencere = false }
        } else {
            Text(if (g.hal == "iniyor") "İndiriliyor, %${(g.oran * 100).toInt()}" else "Kuruluyor. Uygulama birazdan kapanıp güncellenecek.", color = renk.yazi, style = MaterialTheme.typography.titleSmall)
            Cubuk(if (g.hal == "iniyor") g.oran else 1f)
        }
    }
}
