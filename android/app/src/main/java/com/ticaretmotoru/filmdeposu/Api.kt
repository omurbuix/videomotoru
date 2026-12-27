package com.ticaretmotoru.filmdeposu

import android.content.Context
import android.net.Uri
import android.os.Build
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties
import android.util.Base64
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.FormBody
import okhttp3.HttpUrl.Companion.toHttpUrl
import okhttp3.Interceptor
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MultipartBody
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import org.json.JSONArray
import org.json.JSONObject
import java.io.IOException
import java.security.KeyStore
import java.util.concurrent.TimeUnit
import javax.crypto.Cipher
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec

class ApiHata(message: String, val kod: Int, val govde: JSONObject? = null) : Exception(message)

/** Cihaz anahtarı telefonun donanım kasasındaki bir anahtarla şifrelenip saklanır. */
object Kasa {
    private const val AD = "film-deposu"
    private fun anahtar(): SecretKey {
        val k = KeyStore.getInstance("AndroidKeyStore").apply { load(null) }
        (k.getKey(AD, null) as? SecretKey)?.let { return it }
        return KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, "AndroidKeyStore").run {
            init(KeyGenParameterSpec.Builder(AD, KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT)
                .setBlockModes(KeyProperties.BLOCK_MODE_GCM).setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE).build())
            generateKey()
        }
    }
    fun kapat(v: String): String {
        val c = Cipher.getInstance("AES/GCM/NoPadding").apply { init(Cipher.ENCRYPT_MODE, anahtar()) }
        return Base64.encodeToString(c.iv + c.doFinal(v.toByteArray()), Base64.NO_WRAP)
    }
    fun ac(v: String): String = try {
        val b = Base64.decode(v, Base64.NO_WRAP)
        val c = Cipher.getInstance("AES/GCM/NoPadding").apply { init(Cipher.DECRYPT_MODE, anahtar(), GCMParameterSpec(128, b, 0, 12)) }
        String(c.doFinal(b, 12, b.size - 12))
    } catch (_: Exception) { "" }
}

object Api {
    private lateinit var ctx: Context
    private val ayar get() = ctx.getSharedPreferences("panel", Context.MODE_PRIVATE)
    var anahtar by mutableStateOf("")
        private set
    /** Bir şey değiştiğinde artar; açık ekranlar kendini tazeler. */
    var degisim by mutableIntStateOf(0)
        private set
    var tema by mutableStateOf("")
        private set

    private val panel = BuildConfig.PANEL.toHttpUrl()
    /** Anahtar yalnızca panelin kendi adresine gider, YouTube resimlerine değil. */
    private val kimlik = Interceptor { z ->
        val i = z.request()
        val bizim = i.url.host == panel.host && i.url.port == panel.port && i.url.scheme == panel.scheme
        z.proceed(if (bizim && anahtar.isNotEmpty()) i.newBuilder().header("X-Cihaz", anahtar).build() else i)
    }
    val istemci: OkHttpClient = OkHttpClient.Builder().addNetworkInterceptor(kimlik).followRedirects(false)
        .connectTimeout(20, TimeUnit.SECONDS).readTimeout(90, TimeUnit.SECONDS).writeTimeout(120, TimeUnit.SECONDS).build()

    fun kur(c: Context) {
        if (::ctx.isInitialized) return
        ctx = c.applicationContext
        anahtar = ayar.getString("anahtar", null)?.let { Kasa.ac(it) } ?: ""
        tema = ayar.getString("tema", "") ?: ""
    }
    fun temaSec(t: String) { tema = t; ayar.edit().putString("tema", t).apply() }
    fun girdi(a: String) { ayar.edit().putString("anahtar", Kasa.kapat(a)).remove("son_bildirim").commit(); anahtar = a }
    fun cikti() { ayar.edit().remove("anahtar").remove("son_bildirim").commit(); anahtar = "" }
    var sonBildirim: Int
        get() = ayar.getInt("son_bildirim", -1)
        set(v) { ayar.edit().putInt("son_bildirim", v).apply() }
    fun degisti() { degisim++ }
    fun cihazAdi(): String = (if (Build.MODEL.startsWith(Build.MANUFACTURER, true)) Build.MODEL else Build.MANUFACTURER.replaceFirstChar { it.uppercase() } + " " + Build.MODEL).take(60)

    fun adres(yol: String): String = if (yol.startsWith("http")) yol else BuildConfig.PANEL + yol
    fun mutlak(yol: String): Uri = Uri.parse(adres(yol))

    suspend fun al(i: String, vararg p: Pair<String, Any?>): JSONObject = cagir(i, p, null)
    suspend fun yolla(i: String, vararg p: Pair<String, Any?>): JSONObject {
        val f = FormBody.Builder()
        p.forEach { (a, b) -> if (b != null) f.add(a, b.toString()) }
        return cagir(i, emptyArray(), f.build())
    }
    suspend fun dosya(i: String, veri: ByteArray, vararg p: Pair<String, Any?>): JSONObject =
        cagir(i, p, MultipartBody.Builder().setType(MultipartBody.FORM).addFormDataPart("d", "parca", veri.toRequestBody("application/octet-stream".toMediaType())).build())

    private suspend fun cagir(i: String, p: Array<out Pair<String, Any?>>, govde: RequestBody?): JSONObject = withContext(Dispatchers.IO) {
        val u = (BuildConfig.PANEL + "mobil.php").toHttpUrl().newBuilder().addQueryParameter("i", i)
        p.forEach { (a, b) -> if (b != null) u.addQueryParameter(a, b.toString()) }
        val r = Request.Builder().url(u.build()).apply { if (govde != null) post(govde) }.build()
        val kullanilan = anahtar
        val (kod, metin) = try { istemci.newCall(r).execute().use { it.code to (it.body?.string() ?: "") } }
        catch (_: IOException) { throw ApiHata("Panele ulaşılamadı. İnternet bağlantını kontrol et.", 0) }
        val j = try { JSONObject(metin) } catch (_: Exception) { throw ApiHata("Panel şu an cevap vermiyor. Biraz sonra tekrar dene.", if (kod == 200) 502 else kod) }
        if (kod == 401 && kullanilan.isNotEmpty() && kullanilan == anahtar) withContext(Dispatchers.Main) { cikti() }
        if (kod != 200 || !j.optBoolean("tamam")) throw ApiHata(j.optString("hata").ifEmpty { "İşlem tamamlanamadı." }, kod, j)
        j
    }
}

/* ---------- JSON yardımcıları: boş alan "null" yazısına dönüşmesin ---------- */
fun JSONObject.yazi(k: String): String = if (isNull(k)) "" else optString(k)
fun JSONObject.sayi(k: String): Long? = if (isNull(k) || !has(k)) null else optLong(k)
fun <T> JSONArray?.liste(f: (JSONObject) -> T): List<T> = if (this == null) emptyList() else (0 until length()).map { f(getJSONObject(it)) }

data class Film(val id: Int, val kanalId: Int, val kanal: String, val baslik: String, val durum: String, val asama: String, val tarih: String, val kapak: String, val link: String,
    val izlenme: Long?, val begeni: Long?, val yorum: Long?, val boyut: Long, val sure: Long?, val dosya: Boolean, val hata: String, val an: Long)
fun JSONObject.film() = Film(getInt("id"), optInt("kanal_id"), yazi("kanal"), yazi("baslik"), yazi("durum"), yazi("asama"), yazi("tarih"), yazi("kapak"), yazi("link"),
    sayi("izlenme"), sayi("begeni"), sayi("yorum"), optLong("boyut"), sayi("sure"), optBoolean("dosya"), yazi("oto_hata"), optLong("an"))
data class Kanal(val id: Int, val ad: String, val resim: String, val link: String, val abone: Long?, val izlenme: Long?, val hafta: Long, val bagli: Boolean, val gizli: Boolean, val kilitli: Boolean)
fun JSONObject.kanal() = Kanal(getInt("id"), yazi("ad"), yazi("resim"), yazi("link"), sayi("abone"), sayi("izlenme"), optLong("hafta"), optBoolean("bagli"), optBoolean("gizli"), optBoolean("kilitli"))
data class Is(val id: Int, val ad: String, val kanal: String, val claude: Boolean, val hal: String, val simdi: Long, val toplam: Long, val url: String, val not: String)
fun JSONObject.isi() = Is(getInt("id"), yazi("ad"), yazi("kanal"), optBoolean("claude"), yazi("hal"), optLong("simdi"), optLong("toplam"), yazi("url"), yazi("not"))
data class Secim(val id: String, val ad: String, val not: String = "", val n: Int = 0)
fun JSONObject.secim() = Secim(yazi("id"), yazi("ad"), yazi("not"), optInt("n"))
data class Gun(val gun: String, val n: Long)
fun JSONObject.gunu() = Gun(yazi("gun"), optLong("n"))
