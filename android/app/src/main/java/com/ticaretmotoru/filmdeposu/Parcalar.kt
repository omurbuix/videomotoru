package com.ticaretmotoru.filmdeposu

import androidx.compose.animation.animateContentSize
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.gestures.detectHorizontalDragGestures
import androidx.compose.foundation.gestures.detectTapGestures
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.RowScope
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.geometry.CornerRadius
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.StrokeJoin
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.semantics.clearAndSetSemantics
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.role
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.semantics.selected
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import coil.compose.AsyncImage
import kotlinx.coroutines.CancellationException

val KART = RoundedCornerShape(20.dp)

/* ---------- Veri yükleme ---------- */

class Yuk<T> {
    var veri by mutableStateOf<T?>(null)
    var hata by mutableStateOf("")
    var suruyor by mutableStateOf(true)
    var elle by mutableStateOf(false)
    internal var tur by mutableIntStateOf(0)
    fun yenile() { elle = true; tur++ }
}
/** Ekranın verisini getirir; başka yerde bir şey değişince eskisini ekranda tutarak tazeler. */
@Composable
fun <T> yukle(vararg anahtar: Any?, al: suspend () -> T): Yuk<T> {
    val y = remember(*anahtar) { Yuk<T>() }
    LaunchedEffect(y, y.tur, Api.degisim) {
        y.suruyor = true
        try { y.veri = al(); y.hata = "" } catch (e: CancellationException) { throw e } catch (e: Exception) { y.hata = e.message ?: "Bir sorun oluştu." }
        y.suruyor = false; y.elle = false
    }
    return y
}

/* ---------- Yazı, simge, düğme ---------- */

@Composable
fun Simge(ad: String, boy: Dp = 20.dp, renk: Color = LocalRenk.current.yazi, aciklama: String? = null, modifier: Modifier = Modifier) = Icon(ikon(ad), aciklama, modifier.size(boy), tint = renk)
@Composable
fun SolukYazi(t: String, modifier: Modifier = Modifier, stil: TextStyle = MaterialTheme.typography.bodySmall, satir: Int = Int.MAX_VALUE, hiza: TextAlign? = null) =
    Text(t, modifier, color = renk.soluk, style = stil, maxLines = satir, overflow = TextOverflow.Ellipsis, textAlign = hiza)

@Composable
fun Dugme(ad: String, modifier: Modifier = Modifier, simge: String? = null, ana: Boolean = false, tehlike: Boolean = false, acik: Boolean = true, bekle: Boolean = false, tikla: () -> Unit) {
    val r = renk
    val y = if (tehlike) r.hata else if (ana) r.dugmeYazi else r.yazi
    Surface(tikla, modifier.heightIn(min = 48.dp).semantics { role = Role.Button }, enabled = acik && !bekle, shape = RoundedCornerShape(14.dp), color = if (ana) r.dugme.copy(alpha = if (acik) 1f else .35f) else r.kart, border = if (ana) null else androidx.compose.foundation.BorderStroke(1.dp, r.cizgi)) {
        Row(Modifier.padding(horizontal = 16.dp, vertical = 12.dp), Arrangement.spacedBy(8.dp, Alignment.CenterHorizontally), Alignment.CenterVertically) {
            if (bekle) CircularProgressIndicator(Modifier.size(18.dp), y, 2.dp) else if (simge != null) Simge(simge, 18.dp, y)
            Text(ad, color = if (acik) y else y.copy(alpha = if (ana) 1f else .5f), style = MaterialTheme.typography.labelLarge, maxLines = 1, overflow = TextOverflow.Ellipsis)
        }
    }
}
@Composable
fun SimgeDugme(simge: String, aciklama: String, modifier: Modifier = Modifier, renk: Color = LocalRenk.current.yazi, sayi: Int = 0, tikla: () -> Unit) {
    Box(modifier.size(48.dp).clip(CircleShape).clickable(onClickLabel = aciklama, role = Role.Button, onClick = tikla).semantics { contentDescription = if (sayi > 0) "$aciklama, $sayi yeni" else aciklama }, Alignment.Center) {
        Simge(simge, 22.dp, renk)
        if (sayi > 0) Rozetcik(sayi, Modifier.align(Alignment.TopEnd).padding(top = 5.dp, end = 3.dp))
    }
}
@Composable
fun Rozetcik(n: Int, modifier: Modifier = Modifier) = Box(modifier.heightIn(min = 18.dp).background(LocalRenk.current.vurgu, CircleShape).padding(horizontal = 6.dp), Alignment.Center) {
    Text(if (n > 99) "99" else "$n", color = if (renk.koyu) Color(0xFF17171B) else Color.White, style = MaterialTheme.typography.labelSmall, modifier = Modifier.clearAndSetSemantics { })
}

/* ---------- Kaplar ---------- */

@Composable
fun Kart(modifier: Modifier = Modifier, tikla: (() -> Unit)? = null, ic: PaddingValues = PaddingValues(18.dp), icerik: @Composable ColumnScope.() -> Unit) {
    val r = renk
    Column(modifier.fillMaxWidth().clip(KART).background(r.kart).then(if (r.koyu) Modifier.border(1.dp, r.cizgi, KART) else Modifier).then(if (tikla != null) Modifier.clickable(onClick = tikla) else Modifier).padding(ic), content = icerik)
}
@Composable
fun KartBaslik(ad: String, simge: String? = null, ton: Color = renk.vurgu, not: String = "", sag: @Composable RowScope.() -> Unit = {}) = Row(Modifier.fillMaxWidth(), Arrangement.spacedBy(12.dp), Alignment.CenterVertically) {
    if (simge != null) SimgeKutu(simge, ton)
    Column(Modifier.weight(1f)) { Text(ad, style = MaterialTheme.typography.titleMedium, color = renk.yazi); if (not.isNotEmpty()) SolukYazi(not) }
    sag()
}
@Composable
fun SimgeKutu(simge: String, ton: Color, boy: Dp = 40.dp) = Box(Modifier.size(boy).background(ton.copy(alpha = .13f), RoundedCornerShape(12.dp)), Alignment.Center) { Simge(simge, boy / 2, ton) }
@Composable
fun Etiket(ad: String, ton: Color) = Text(ad, Modifier.background(ton.copy(alpha = .13f), CircleShape).padding(horizontal = 9.dp, vertical = 4.dp), color = ton, style = MaterialTheme.typography.labelSmall, maxLines = 1)
@Composable
fun DurumEtiketi(f: Film) = when (f.asama) {
    "yayinda" -> Etiket("Yayında", renk.yesil)
    "hazir" -> Etiket(if (f.link.isNotEmpty()) "Sırada" else "Yayına hazır", renk.mavi)
    "taslak" -> Etiket("Taslak", renk.soluk)
    else -> Etiket("Dosya bekliyor", renk.sari)
}
@Composable
fun Avatar(ad: String, resim: String, boy: Dp = 42.dp) {
    val ton = Color.hsv((ad.hashCode() and 0x7fffffff) % 360f, .5f, .68f)
    Box(Modifier.size(boy).clip(CircleShape).background(Brush.linearGradient(listOf(ton, ton.copy(red = ton.red * .75f, green = ton.green * .75f, blue = ton.blue * .85f)))), Alignment.Center) {
        Text(ad.trim().take(1).uppercase(TR), Modifier.clearAndSetSemantics { }, color = Color.White, fontWeight = FontWeight.SemiBold, style = MaterialTheme.typography.titleSmall)
        if (resim.isNotEmpty()) AsyncImage(resim, null, Modifier.fillMaxSize(), contentScale = ContentScale.Crop)
    }
}
@Composable
fun KilitAvatar(boy: Dp = 42.dp) = Box(Modifier.size(boy).clip(CircleShape).background(Brush.linearGradient(listOf(Color(0xFF2B2B33), Color(0xFF5B5B68)))), Alignment.Center) { Simge("kilit", boy / 2, Color.White) }
@Composable
fun Kapak(yol: String, modifier: Modifier = Modifier, kose: Dp = 12.dp) = Box(modifier.aspectRatio(16f / 9f).clip(RoundedCornerShape(kose)).background(renk.ince), Alignment.Center) {
    Simge("video", 22.dp, renk.soluk.copy(alpha = .6f))
    if (yol.isNotEmpty()) AsyncImage(Api.adres(yol), null, Modifier.fillMaxSize(), contentScale = ContentScale.Crop)
}
@Composable
fun Cubuk(oran: Float, modifier: Modifier = Modifier, sonuk: Boolean = false) {
    val r = renk
    Canvas(modifier.fillMaxWidth().height(8.dp)) {
        val k = CornerRadius(size.height / 2)
        drawRoundRect(r.cizgi, cornerRadius = k)
        if (oran > 0) drawRoundRect(Brush.horizontalGradient(listOf(r.vurgu, r.vurgu2)), size = Size((size.width * oran.coerceIn(0f, 1f)).coerceAtLeast(size.height), size.height), cornerRadius = k, alpha = if (sonuk) .45f else 1f)
    }
}
@Composable
fun Cipler(liste: List<Secim>, secili: String, modifier: Modifier = Modifier, kenar: Dp = 20.dp, sec: (String) -> Unit) = Row(modifier.fillMaxWidth().horizontalScroll(rememberScrollState()).padding(horizontal = kenar), Arrangement.spacedBy(8.dp)) {
    val r = renk
    liste.forEach { s ->
        val b = s.id == secili
        Row(Modifier.heightIn(min = 44.dp).clip(CircleShape).background(if (b) r.dugme else r.kart).then(if (b) Modifier else Modifier.border(1.dp, r.cizgi, CircleShape)).clickable(role = Role.Tab) { sec(s.id) }.semantics { selected = b }.padding(horizontal = 16.dp), Arrangement.spacedBy(6.dp), Alignment.CenterVertically) {
            Text(s.ad, color = if (b) r.dugmeYazi else r.yazi, style = MaterialTheme.typography.labelLarge, maxLines = 1)
            if (s.n > 0) Text("${s.n}", color = if (b) r.dugmeYazi.copy(alpha = .7f) else r.soluk, style = MaterialTheme.typography.labelMedium)
        }
    }
}
@Composable
fun Alan(ad: String, deger: String, degis: (String) -> Unit, modifier: Modifier = Modifier, satir: Int = 1, ipucu: String = "", tus: KeyboardOptions = KeyboardOptions.Default, tuslar: KeyboardActions = KeyboardActions.Default, gorunum: VisualTransformation = VisualTransformation.None, alt: String = "", sonda: (@Composable () -> Unit)? = null, acik: Boolean = true) =
    OutlinedTextField(deger, degis, modifier.fillMaxWidth(), enabled = acik, label = if (ad.isEmpty()) null else ({ Text(ad) }), placeholder = if (ipucu.isEmpty()) null else ({ Text(ipucu, color = renk.soluk) }), singleLine = satir == 1, minLines = satir, maxLines = if (satir == 1) 1 else satir + 8,
        textStyle = MaterialTheme.typography.bodyLarge, shape = RoundedCornerShape(14.dp), keyboardOptions = tus, keyboardActions = tuslar, visualTransformation = gorunum, trailingIcon = sonda, supportingText = if (alt.isEmpty()) null else ({ Text(alt) }),
        colors = OutlinedTextFieldDefaults.colors(focusedContainerColor = renk.kart, unfocusedContainerColor = renk.kart, disabledContainerColor = renk.kart, focusedBorderColor = renk.yazi, focusedLabelColor = renk.yazi, cursorColor = renk.vurgu))

@Composable
fun Bos(simge: String, baslik: String, metin: String, dugme: String = "", tikla: () -> Unit = {}) = Column(Modifier.fillMaxWidth().padding(horizontal = 32.dp, vertical = 48.dp), Arrangement.spacedBy(8.dp), Alignment.CenterHorizontally) {
    Simge(simge, 34.dp, renk.soluk)
    Text(baslik, style = MaterialTheme.typography.titleLarge, color = renk.yazi, textAlign = TextAlign.Center)
    SolukYazi(metin, stil = MaterialTheme.typography.bodyMedium, hiza = TextAlign.Center)
    if (dugme.isNotEmpty()) Dugme(dugme, Modifier.padding(top = 8.dp), ana = true, tikla = tikla)
}
@Composable
fun Uyari(metin: String, ton: Color = renk.hata, modifier: Modifier = Modifier) = Text(metin, modifier.fillMaxWidth().background(ton.copy(alpha = .12f), RoundedCornerShape(14.dp)).padding(14.dp), color = ton, style = MaterialTheme.typography.bodyMedium)
/** Veri yokken bekleme ya da hata ekranı. */
@Composable
fun <T> Durumlu(y: Yuk<T>, icerik: @Composable (T) -> Unit) {
    val v = y.veri
    if (v != null) icerik(v)
    else if (y.suruyor) Box(Modifier.fillMaxWidth().height(320.dp), Alignment.Center) { CircularProgressIndicator(color = renk.vurgu, strokeWidth = 3.dp) }
    else Bos("yenile", "Açılamadı", y.hata, "Tekrar dene") { y.yenile() }
}
@Composable
fun Onay(baslik: String, metin: String, evet: String, tehlike: Boolean, kapat: () -> Unit, yap: () -> Unit) = AlertDialog(kapat, confirmButton = { TextButton({ kapat(); yap() }) { Text(evet, color = if (tehlike) renk.hata else renk.vurgu, style = MaterialTheme.typography.labelLarge) } }, dismissButton = { TextButton(kapat) { Text("Vazgeç", color = renk.yazi, style = MaterialTheme.typography.labelLarge) } },
    title = { Text(baslik, style = MaterialTheme.typography.titleLarge) }, text = { Text(metin, style = MaterialTheme.typography.bodyMedium) }, containerColor = renk.kart)

/* ---------- Süren iş ---------- */

@Composable
fun IsKarti(i: Is, tikla: () -> Unit) = Kart(Modifier.animateContentSize(), tikla) {
    val sur = i.hal != "hata"
    val dur = i.hal.endsWith("bekliyor")
    val o = if (i.toplam > 0) i.simdi.toFloat() / i.toplam else 0f
    Row(Modifier.fillMaxWidth(), Arrangement.spacedBy(12.dp), Alignment.CenterVertically) {
        Column(Modifier.weight(1f)) {
            Text(i.ad, style = MaterialTheme.typography.titleMedium, color = renk.yazi, maxLines = 1, overflow = TextOverflow.Ellipsis)
            SolukYazi(when (i.hal) { "geliyor" -> if (i.claude) "Claude'dan geliyor" else "Panele geliyor"; "gidiyor" -> "YouTube'a gidiyor"; "bekliyor" -> "Durakladı, devamı bekleniyor"; "gbekliyor" -> "Durakladı, kendiliğinden sürecek"; else -> "Durdu: " + i.not })
        }
        if (sur) Text("%${(o * 100).toInt()}", style = MaterialTheme.typography.headlineMedium, color = renk.yazi)
    }
    if (sur) { Cubuk(o, Modifier.padding(top = 12.dp), dur); SolukYazi("${boyut(i.simdi)} / ${boyut(i.toplam)}", Modifier.padding(top = 8.dp)) }
}

/* ---------- Günlük izlenme grafiği: parmakla gezilir ---------- */

@Composable
fun Grafik(l: List<Gun>, modifier: Modifier = Modifier, secildi: (Gun?) -> Unit) {
    val r = renk
    var s by remember(l) { mutableIntStateOf(-1) }
    fun bul(x: Float, w: Int) { val i = (x / w * (l.size - 1)).let { Math.round(it) }.coerceIn(0, l.size - 1); s = i; secildi(l[i]) }
    fun birak() { s = -1; secildi(null) }
    Canvas(modifier.fillMaxWidth().height(120.dp).semantics { contentDescription = "Son ${l.size} günün izlenme grafiği. En yüksek gün ${sayi(l.maxOfOrNull { it.n })} izlenme." }
        .pointerInput(l) { detectTapGestures(onPress = { bul(it.x, size.width); tryAwaitRelease(); birak() }) }
        .pointerInput(l) { detectHorizontalDragGestures({ bul(it.x, size.width) }, { birak() }, { birak() }) { c, _ -> bul(c.position.x, size.width) } }) {
        if (l.size < 2) return@Canvas
        val en = l.maxOf { it.n }.coerceAtLeast(1)
        val ust = 10.dp.toPx()
        fun nokta(i: Int) = Offset(size.width * i / (l.size - 1), ust + (size.height - ust - 2.dp.toPx()) * (1f - l[i].n.toFloat() / en))
        val c = Path().apply {
            moveTo(nokta(0).x, nokta(0).y)
            for (i in 1 until l.size) {
                val z = nokta(maxOf(0, i - 2)); val a = nokta(i - 1); val b = nokta(i); val d = nokta(minOf(l.size - 1, i + 1))
                cubicTo(a.x + (b.x - z.x) / 6, (a.y + (b.y - z.y) / 6).coerceIn(ust, size.height), b.x - (d.x - a.x) / 6, (b.y - (d.y - a.y) / 6).coerceIn(ust, size.height), b.x, b.y)
            }
        }
        drawPath(Path().apply { addPath(c); lineTo(size.width, size.height); lineTo(0f, size.height); close() }, Brush.verticalGradient(listOf(r.vurgu.copy(alpha = .26f), Color.Transparent)))
        drawPath(c, r.vurgu, style = Stroke(2.5.dp.toPx(), cap = StrokeCap.Round, join = StrokeJoin.Round))
        if (s >= 0) nokta(s).let { p ->
            drawLine(r.soluk.copy(alpha = .5f), Offset(p.x, 0f), Offset(p.x, size.height), 1.dp.toPx())
            drawCircle(r.kart, 7.dp.toPx(), p); drawCircle(r.vurgu, 5.dp.toPx(), p)
        }
    }
}
@Composable
fun Logo(boy: Dp = 44.dp) = Box(Modifier.size(boy).clip(RoundedCornerShape(boy * .3f)).background(Brush.linearGradient(listOf(LocalRenk.current.vurgu2, Color(0xFFD8343D)))), Alignment.Center) {
    Canvas(Modifier.size(boy * .42f)) { drawPath(Path().apply { moveTo(size.width * .16f, 0f); lineTo(size.width, size.height / 2); lineTo(size.width * .16f, size.height); close() }, Color.White, style = androidx.compose.ui.graphics.drawscope.Fill) }
}
@Composable
fun Bosluk(y: Dp) = Box(Modifier.height(y).width(1.dp))
