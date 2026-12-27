package com.ticaretmotoru.filmdeposu

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.asPaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.navigationBars
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.statusBars
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyListScope
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.compose.LocalLifecycleOwner
import androidx.lifecycle.repeatOnLifecycle
import kotlinx.coroutines.delay
import java.time.LocalTime

/** Alt menüdeki ve zildeki sayılar bütün ekranlarda ortaktır. */
object Sayac { var yorum by mutableIntStateOf(0); var bildirim by mutableIntStateOf(0) }

data class Bekleyen(val film: Film, val metin: String)
class Ozet(val ad: String, val izlenme: Long?, val abone: Long?, val film: Long, val hafta: Long, val onceki: Long, val gunluk: List<Gun>, val kanallar: List<Kanal>, val bekleyen: List<Bekleyen>, val bekleyenSay: Int, val sirada: List<Film>, val isler: List<Is>, val surum: Int, val surprizAcik: Boolean)
suspend fun ozetAl(): Ozet = Api.al("ozet").run {
    Sayac.yorum = optInt("yorum"); Sayac.bildirim = optInt("bildirim")
    Ozet(yazi("ad"), sayi("izlenme"), sayi("abone"), optLong("film"), optLong("hafta"), optLong("onceki"), optJSONArray("gunluk").liste { it.gunu() }, optJSONArray("kanallar").liste { it.kanal() },
        optJSONArray("bekleyen").liste { Bekleyen(it.getJSONObject("film").film(), it.yazi("metin")) }, optInt("bekleyen_say"), optJSONArray("sirada").liste { it.film() }, optJSONArray("isler").liste { it.isi() }, optInt("surum"), optBoolean("surpriz_acik"))
}
/** Süren yüklemeler: ekran açıkken birkaç saniyede bir sorulur. */
@Composable
fun surenIsler(ilk: List<Is>): List<Is> {
    var l by remember(ilk) { mutableStateOf(ilk) }
    val y = LocalLifecycleOwner.current
    LaunchedEffect(ilk) { y.lifecycle.repeatOnLifecycle(Lifecycle.State.STARTED) {
        while (true) {
            delay(if (l.any { it.hal != "hata" }) 3500 else 15000)
            try {
                val j = Api.al("akis"); val yeni = j.optJSONArray("isler").liste { it.isi() }
                Sayac.yorum = j.optInt("yorum"); Sayac.bildirim = j.optInt("bildirim")
                val bitti = l.any { e -> yeni.none { it.id == e.id } }
                l = yeni
                if (bitti) Api.degisti()
            } catch (_: ApiHata) { }
        }
    } }
    return l
}

/** Bütün ana ekranların kabuğu: başlık, çekince yenileme, alttaki menüye yer. */
@Composable
fun <T> Sayfa(y: Yuk<T>, alt: Dp = 104.dp, ust: LazyListScope.() -> Unit, icerik: LazyListScope.(T) -> Unit) {
    val u = WindowInsets.statusBars.asPaddingValues().calculateTopPadding()
    val a = WindowInsets.navigationBars.asPaddingValues().calculateBottomPadding()
    PullToRefreshBox(y.elle && y.suruyor, { y.yenile() }, Modifier.fillMaxSize()) {
        LazyColumn(Modifier.fillMaxSize(), rememberLazyListState(), PaddingValues(top = u + 8.dp, bottom = a + alt), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            ust()
            val v = y.veri
            if (v == null) item { Durumlu(y) { } } else { if (y.hata.isNotEmpty()) item { Uyari(y.hata, modifier = Modifier.padding(horizontal = 16.dp)) }; icerik(v) }
        }
    }
}
@Composable
fun Baslik(ad: String, not: String = "", geri: Boolean = false, sag: @Composable () -> Unit = {}) {
    val a = LocalArac.current
    Row(Modifier.fillMaxWidth().padding(start = if (geri) 6.dp else 20.dp, end = 8.dp).heightIn(min = 56.dp), verticalAlignment = Alignment.CenterVertically) {
        if (geri) SimgeDugme("geri", "Geri") { a.geri() }
        Column(Modifier.weight(1f)) { Text(ad, style = if (geri) MaterialTheme.typography.titleLarge else MaterialTheme.typography.headlineLarge, color = renk.yazi, maxLines = if (geri) 1 else 2, overflow = TextOverflow.Ellipsis); if (not.isNotEmpty()) SolukYazi(not, stil = MaterialTheme.typography.bodyMedium) }
        sag()
    }
}
@Composable
fun ZilVeHesap() { val a = LocalArac.current; Row { SimgeDugme("zil", "Bildirimler", sayi = Sayac.bildirim) { a.git("bildirimler") }; SimgeDugme("kisi", "Hesabım") { a.git("hesap") } } }

val YAN = Modifier.padding(horizontal = 16.dp)

@Composable
fun AnaEkran() {
    val a = LocalArac.current
    val c = LocalContext.current
    val y = yukle { ozetAl() }
    val isler = surenIsler(y.veri?.isler ?: emptyList())
    val h = LocalTime.now().hour
    val selam = if (h in 5..11) "Günaydın" else if (h in 12..17) "İyi günler" else "İyi akşamlar"
    Sayfa(y, ust = { item { Baslik("$selam${y.veri?.ad?.substringBefore(' ')?.let { ", $it" } ?: ""}", y.veri?.let { if (it.bekleyenSay > 0) "${it.bekleyenSay} film senden bir adım bekliyor" else "Bekleyen işin yok" } ?: "") { ZilVeHesap() } } }) { o ->
        if (o.surum > BuildConfig.VERSION_CODE) item { Kart(YAN, { webAc(c, BuildConfig.PANEL + "uygulama.php") }) { KartBaslik("Yeni sürüm hazır", "indir", renk.yesil, "İndirip kurmak için dokun, girişin durur") { Simge("ileri", 18.dp, renk.soluk) } } }
        if (o.surprizAcik) item { SurprizSerit() }
        items(isler, { "is${it.id}" }) { i -> Box(YAN) { IsKarti(i) { a.git(hedef(i.url)) } } }
        item { Izlenme(o) }
        o.sirada.firstOrNull()?.let { f -> item { Sirada(f, o.sirada.size) } }
        if (o.bekleyen.isNotEmpty()) item {
            Kart(YAN, ic = PaddingValues(top = 18.dp, bottom = 8.dp)) {
                Box(Modifier.padding(horizontal = 18.dp)) { KartBaslik("Senden beklenenler", "pano", renk.sari) { Text("${o.bekleyenSay}", color = renk.soluk, style = MaterialTheme.typography.titleMedium) } }
                Bosluk(8.dp)
                o.bekleyen.take(4).forEach { b -> FilmSatiri(b.film, b.metin) { a.git("film/${b.film.id}") } }
            }
        }
        item {
            Kart(YAN, ic = PaddingValues(top = 18.dp, bottom = 8.dp)) {
                Box(Modifier.padding(horizontal = 18.dp)) { KartBaslik("Kanallar", "oynat", renk.mavi) }
                Bosluk(8.dp)
                o.kanallar.forEach { k -> KanalSatiri(k) }
                if (o.kanallar.isEmpty()) SolukYazi("Henüz kanal yok. Panelden kanalını ekle, burada görünür.", Modifier.padding(horizontal = 18.dp, vertical = 10.dp))
            }
        }
    }
}
@Composable
private fun Izlenme(o: Ozet) = Kart(YAN, ic = PaddingValues(0.dp)) {
    var g by remember { mutableStateOf<Gun?>(null) }
    Column(Modifier.padding(start = 20.dp, end = 20.dp, top = 18.dp)) {
        SolukYazi(g?.let { tarih(it.gun) + " izlenme" } ?: "Son 7 günde izlenme", stil = MaterialTheme.typography.bodyMedium)
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Text(sayi(g?.n ?: o.hafta), style = MaterialTheme.typography.displaySmall, color = renk.yazi)
            if (g == null && o.onceki > 0) { val f = ((o.hafta - o.onceki) * 100 / o.onceki).toInt(); if (f != 0) Etiket((if (f > 0) "+" else "−") + "%${kotlin.math.abs(f)}", if (f > 0) renk.yesil else renk.hata) }
        }
    }
    if (o.gunluk.size > 1) Grafik(o.gunluk, Modifier.padding(top = 10.dp)) { g = it } else SolukYazi("Günlük grafik sayılar biriktikçe çizilir.", Modifier.padding(20.dp))
    HorizontalDivider(color = renk.cizgi)
    Row(Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 14.dp)) {
        listOf("Toplam izlenme" to kisa(o.izlenme), "Abone" to kisa(o.abone), "Film" to sayi(o.film)).forEach { (ad, d) -> Column(Modifier.weight(1f)) { Text(d, style = MaterialTheme.typography.titleLarge, color = renk.yazi); SolukYazi(ad) } }
    }
}
@Composable
private fun Sirada(f: Film, n: Int) {
    val a = LocalArac.current
    Kart(YAN, { a.git("film/${f.id}") }) {
        Row(horizontalArrangement = Arrangement.spacedBy(14.dp), verticalAlignment = Alignment.CenterVertically) {
            Kapak(f.kapak, Modifier.width(124.dp))
            Column(Modifier.weight(1f), Arrangement.spacedBy(3.dp)) {
                SolukYazi("Sıradaki yayın"); Text(f.baslik, style = MaterialTheme.typography.titleMedium, color = renk.yazi, maxLines = 2, overflow = TextOverflow.Ellipsis)
                Text(kalan(f.an), color = renk.vurgu, style = MaterialTheme.typography.labelMedium)
            }
        }
        if (n > 1) SolukYazi("Arkasında ${n - 1} film daha planlı", Modifier.padding(top = 12.dp))
    }
}
@Composable
fun FilmSatiri(f: Film, alt: String, tikla: () -> Unit) = Row(Modifier.fillMaxWidth().clickable(onClick = tikla).padding(horizontal = 18.dp, vertical = 9.dp), Arrangement.spacedBy(12.dp), Alignment.CenterVertically) {
    Kapak(f.kapak, Modifier.width(84.dp), 10.dp)
    Column(Modifier.weight(1f)) { Text(f.baslik, style = MaterialTheme.typography.titleSmall, color = renk.yazi, maxLines = 1, overflow = TextOverflow.Ellipsis); SolukYazi(alt, satir = 1) }
    Simge("ileri", 16.dp, renk.soluk)
}
@Composable
fun KanalSatiri(k: Kanal) {
    val a = LocalArac.current
    Row(Modifier.fillMaxWidth().clickable { a.git(if (k.kilitli) "kilit/${k.id}" else "kanal/${k.id}") }.padding(horizontal = 18.dp, vertical = 10.dp), Arrangement.spacedBy(12.dp), Alignment.CenterVertically) {
        if (k.kilitli) KilitAvatar() else Avatar(k.ad, k.resim)
        Column(Modifier.weight(1f)) { Text(k.ad, style = MaterialTheme.typography.titleSmall, color = renk.yazi, maxLines = 1, overflow = TextOverflow.Ellipsis); SolukYazi(if (k.kilitli) "Kilitli, girmek için dokun" else kisa(k.abone) + " abone") }
        if (!k.kilitli) Column(horizontalAlignment = Alignment.End) { Text(kisa(k.izlenme), style = MaterialTheme.typography.titleSmall, color = renk.yazi); if (k.hafta > 0) Text("+" + kisa(k.hafta), color = renk.yesil, style = MaterialTheme.typography.labelMedium) }
        else Simge("ileri", 16.dp, renk.soluk)
    }
}
@Composable
fun SurprizSerit() {
    val a = LocalArac.current
    var b by remember { mutableStateOf(false) }
    Kart(YAN, ic = PaddingValues(start = 16.dp, end = 10.dp, top = 10.dp, bottom = 10.dp)) { Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) { Simge("kilit", 18.dp); Text("Sürpriz Kanal açık", Modifier.weight(1f), style = MaterialTheme.typography.titleSmall, color = renk.yazi)
        Dugme("Kilitle", bekle = b) { b = true; a.yap({ b = false }) { Api.yolla("surpriz_kilitle"); a.sekme("ana"); Api.degisti() } } } }
}
