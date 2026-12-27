package com.ticaretmotoru.filmdeposu

import android.app.Application
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.SystemBarStyle
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.animation.core.tween
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.graphics.toArgb
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.selected
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import androidx.core.splashscreen.SplashScreen.Companion.installSplashScreen
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import coil.ImageLoader
import coil.ImageLoaderFactory
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

class Uygulama : Application(), ImageLoaderFactory {
    override fun onCreate() { super.onCreate(); Api.kur(this); Isler.kanallariKur(this) }
    override fun newImageLoader() = ImageLoader.Builder(this).okHttpClient(Api.istemci).crossfade(true).build()
}

/** Ekranların ortak araçları: gezinme ve kısa mesaj. */
class Araclar(val nav: NavHostController, private val kutu: SnackbarHostState, private val s: CoroutineScope) {
    fun git(yol: String) = nav.navigate(yol) { launchSingleTop = true }
    fun sekme(yol: String) = nav.navigate(yol) { popUpTo("ana") { saveState = true }; launchSingleTop = true; restoreState = true }
    fun geri() { if (!nav.popBackStack()) nav.navigate("ana") }
    fun soyle(m: String) { s.launch { kutu.currentSnackbarData?.dismiss(); kutu.showSnackbar(m) } }
    /** Sunucuda bir iş yapar; hata olursa kullanıcıya söyler. */
    fun yap(bitince: () -> Unit = {}, is_: suspend () -> Unit) { s.launch(Dispatchers.Main) { try { is_() } catch (e: ApiHata) { soyle(e.message ?: "Bir sorun oluştu.") } finally { bitince() } } }
}
val LocalArac = staticCompositionLocalOf<Araclar> { error("yok") }

class MainActivity : ComponentActivity() {
    private var acilacak by mutableStateOf("")
    override fun onCreate(savedInstanceState: Bundle?) {
        installSplashScreen()
        super.onCreate(savedInstanceState)
        Api.kur(this)
        if (savedInstanceState == null) acilacak = intent.getStringExtra("url") ?: ""
        setContent {
            val koyu = karanlik()
            LaunchedEffect(koyu) {
                val t = android.graphics.Color.TRANSPARENT
                val b = if (koyu) SystemBarStyle.dark(t) else SystemBarStyle.light(t, t)
                enableEdgeToEdge(b, b)
            }
            FilmTema { Box(Modifier.fillMaxSize().zemin()) { if (Api.anahtar.isEmpty()) GirisEkrani() else Panel(if (acilacak == "guncelle") "" else acilacak) { acilacak = "" }; GuncellemePenceresi(acilacak == "guncelle") { acilacak = "" } } }
        }
    }
    override fun onNewIntent(intent: Intent) { super.onNewIntent(intent); acilacak = intent.getStringExtra("url") ?: "" }
}

@Composable
private fun Panel(url: String, acildi: () -> Unit) {
    val nav = rememberNavController()
    val kutu = remember { SnackbarHostState() }
    val s = rememberCoroutineScope()
    val arac = remember { Araclar(nav, kutu, s) }
    val c = androidx.compose.ui.platform.LocalContext.current
    val izin = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { }
    var ekle by remember { mutableStateOf(false) }
    LaunchedEffect(Unit) { Isler.bildirimleriKur(c); if (Build.VERSION.SDK_INT >= 33 && !Isler.izinVar(c)) izin.launch(android.Manifest.permission.POST_NOTIFICATIONS) }
    androidx.compose.runtime.CompositionLocalProvider(LocalArac provides arac) {
        Box(Modifier.fillMaxSize()) {
            NavHost(nav, "ana", Modifier.fillMaxSize(), enterTransition = { fadeIn(tween(180)) }, exitTransition = { fadeOut(tween(120)) }) {
                val no = listOf(navArgument("id") { type = NavType.IntType })
                composable("ana") { AnaEkran() }
                composable("filmler") { FilmlerEkrani() }
                composable("yorumlar") { YorumlarEkrani() }
                composable("kanallar") { KanallarEkrani() }
                composable("bildirimler") { BildirimlerEkrani() }
                composable("hesap") { HesapEkrani() }
                composable("film/{id}", no) { FilmEkrani(it.arguments!!.getInt("id")) }
                composable("kanal/{id}", no) { KanalEkrani(it.arguments!!.getInt("id")) }
                composable("kilit/{id}", no) { KilitEkrani(it.arguments!!.getInt("id")) }
            }
            val yer = nav.currentBackStackEntryAsState().value?.destination?.route
            if (yer in listOf("ana", "filmler", "yorumlar", "kanallar")) AltMenu(yer!!, Modifier.align(Alignment.BottomCenter)) { ekle = true }
            SnackbarHost(kutu, Modifier.align(Alignment.BottomCenter).navigationBarsPadding().imePadding().padding(bottom = if (yer in listOf("ana", "filmler", "yorumlar", "kanallar")) 92.dp else 12.dp)) { d ->
                Text(d.visuals.message, Modifier.padding(horizontal = 20.dp).fillMaxWidth().background(renk.dugme, RoundedCornerShape(14.dp)).padding(16.dp), color = renk.dugmeYazi, style = MaterialTheme.typography.bodyMedium)
            }
        }
        if (ekle) YeniFilm { ekle = false }
        LaunchedEffect(url) { if (url.isNotEmpty()) { val h = hedef(url); if (h in listOf("filmler", "yorumlar", "ana")) arac.sekme(h) else arac.git(h); acildi() } }
    }
}

@Composable
private fun AltMenu(yer: String, modifier: Modifier, ekle: () -> Unit) {
    val a = LocalArac.current
    val r = renk
    val b = RoundedCornerShape(26.dp)
    Row(modifier.navigationBarsPadding().padding(horizontal = 14.dp, vertical = 10.dp).widthIn(max = 480.dp).fillMaxWidth().shadow(if (r.koyu) 0.dp else 14.dp, b, ambientColor = r.yazi, spotColor = r.yazi).clip(b).background(r.kart).then(if (r.koyu) Modifier.border(1.dp, r.cizgi, b) else Modifier).padding(6.dp), Arrangement.SpaceBetween, Alignment.CenterVertically) {
        @Composable
        fun oge(yol: String, ad: String, simge: String, n: Int = 0) {
            val sec = yer == yol
            Box(Modifier.weight(1f).clip(RoundedCornerShape(20.dp)).background(if (sec) r.ince else androidx.compose.ui.graphics.Color.Transparent).clickable(role = Role.Tab) { a.sekme(yol) }.semantics { selected = sec }.heightIn(min = 56.dp), Alignment.Center) {
                Column(horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(3.dp)) {
                    Simge(simge, 22.dp, if (sec) r.vurgu else r.soluk)
                    Text(ad, color = if (sec) r.yazi else r.soluk, style = MaterialTheme.typography.labelSmall, maxLines = 1)
                }
                if (n > 0) Rozetcik(n, Modifier.align(Alignment.TopCenter).padding(start = 26.dp, top = 4.dp))
            }
        }
        oge("ana", "Genel", "ev"); oge("filmler", "Filmler", "video")
        Box(Modifier.padding(horizontal = 4.dp).size(52.dp).clip(CircleShape).background(r.dugme).clickable(role = Role.Button, onClick = ekle).semantics { contentDescription = "Film ekle" }, Alignment.Center) { Simge("arti", 24.dp, r.dugmeYazi) }
        oge("yorumlar", "Yorumlar", "yorum", Sayac.yorum); oge("kanallar", "Kanallar", "oynat")
    }
}
fun webAc(c: android.content.Context, u: String) { try { c.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(u)).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)) } catch (_: Exception) { } }
