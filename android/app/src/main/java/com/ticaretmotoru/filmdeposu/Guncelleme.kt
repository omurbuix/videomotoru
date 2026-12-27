package com.ticaretmotoru.filmdeposu

import android.content.Context
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

class YeniSurum(val kod: Int, val ad: String, val yenilik: String, val boyut: Long)

/** Yeni sürümü haber verir. Uygulama kendisi paket kurmaz: Play Protect mağaza dışı uygulamada bunu zararlı sayabiliyor. */
object Guncelleme {
    var yeni by mutableStateOf<YeniSurum?>(null)
    var pencere by mutableStateOf(false)

    suspend fun bak(): YeniSurum? {
        val y = try { Api.al("surum").run { YeniSurum(optInt("surum"), yazi("ad"), yazi("yenilik"), optLong("boyut")) } } catch (_: ApiHata) { return yeni }
        val s = if (y.kod > BuildConfig.VERSION_CODE) y else null
        withContext(Dispatchers.Main) { yeni = s }
        return s
    }
    /** Arka plandaki kontrol: her sürüm için bir kez haber verir. */
    suspend fun haberVer(c: Context) {
        val y = bak() ?: return
        val p = c.getSharedPreferences("panel", Context.MODE_PRIVATE)
        if (p.getInt("haber_surum", 0) >= y.kod) return
        Isler.haber(c, 900_001, "Film Deposu ${y.ad} hazır", y.yenilik.ifEmpty { "İndirmek için dokun." }, "guncelle")
        p.edit().putInt("haber_surum", y.kod).apply()
    }
}

@Composable
fun GuncellemePenceresi(hemen: Boolean, basladi: () -> Unit) {
    val c = LocalContext.current
    val g = Guncelleme
    LaunchedEffect(Unit) { if (g.bak() != null) g.pencere = true }
    LaunchedEffect(hemen) { if (hemen) { basladi(); if (g.bak() != null) g.pencere = true } }
    val y = g.yeni
    if (!g.pencere || y == null) return
    AltSayfa({ g.pencere = false }) {
        Text("Yeni sürüm hazır", style = MaterialTheme.typography.headlineSmall, color = renk.yazi)
        SolukYazi("Film Deposu ${y.ad}" + if (y.boyut > 0) ", ${boyut(y.boyut)}" else "", stil = MaterialTheme.typography.bodyMedium)
        if (y.yenilik.isNotEmpty()) Kart { Column(verticalArrangement = Arrangement.spacedBy(8.dp)) { y.yenilik.lines().filter { it.isNotBlank() }.forEach { Text(it, color = renk.yazi, style = MaterialTheme.typography.bodyMedium) } } }
        SolukYazi("İndirme tarayıcıda açılır. İnen dosyaya dokun, eskisinin üstüne kur. Girişin durur.")
        Dugme("Yeni sürümü indir", Modifier.fillMaxWidth(), "indir", ana = true) { g.pencere = false; webAc(c, BuildConfig.PANEL + "uygulama.php") }
        Dugme("Sonra", Modifier.fillMaxWidth()) { g.pencere = false }
    }
}
