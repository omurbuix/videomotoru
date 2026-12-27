package com.ticaretmotoru.filmdeposu

import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.PickVisualMediaRequest
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Checkbox
import androidx.compose.material3.DatePicker
import androidx.compose.material3.DatePickerDialog
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TimePicker
import androidx.compose.material3.rememberDatePickerState
import androidx.compose.material3.rememberModalBottomSheetState
import androidx.compose.material3.rememberTimePickerState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.delay
import kotlinx.coroutines.withContext

data class Yorum(val id: Int, val yazar: String, val resim: String, val metin: String, val once: String, val begeni: Int, val tur: String, val turAd: String, val kanal: String, val film: String, val taslak: String, val anlam: String, val dil: String, val cevap: String, val oto: Boolean, val bagli: Boolean, val yt: String)
class OtoAyar(val acik: Boolean, val sure: String, val uslup: String, val kapsam: String, val ornek: String, val sureler: List<Secim>, val usluplar: List<Secim>, val kapsamlar: List<Secim>)
class YorumSayfa(val l: List<Yorum>, val daha: Boolean, val turler: List<Secim>, val oto: OtoAyar)
suspend fun yorumAl(tur: String, kanal: Int, bas: Int = 0) = Api.al("yorumlar", "tur" to tur, "kanal" to kanal, "bas" to bas).run {
    YorumSayfa(optJSONArray("yorumlar").liste { it.run { Yorum(getInt("id"), yazi("yazar"), yazi("resim"), yazi("metin"), yazi("once"), optInt("begeni"), yazi("tur"), yazi("tur_ad"), yazi("kanal"), yazi("film"), yazi("taslak"), yazi("anlam"), yazi("dil"), yazi("cevap"), optBoolean("oto"), optBoolean("bagli"), yazi("yt")) } },
        optBoolean("daha"), optJSONArray("turler").liste { it.secim() }, getJSONObject("oto").run { OtoAyar(optBoolean("acik"), yazi("sure"), yazi("uslup"), yazi("kapsam"), yazi("ornek"), optJSONArray("sureler").liste { it.secim() }, optJSONArray("usluplar").liste { it.secim() }, optJSONArray("kapsamlar").liste { it.secim() }) })
}
@Composable
fun YorumlarEkrani() {
    val a = LocalArac.current
    var tur by rememberSaveable { mutableStateOf("") }
    val y = yukle(tur) { yorumAl(tur, 0) }
    var son by remember { mutableStateOf<YorumSayfa?>(null) }
    LaunchedEffect(y.veri) { if (y.veri != null) son = y.veri }
    var ek by remember(y.veri) { mutableStateOf(emptyList<Yorum>()) }
    var daha by remember(y.veri) { mutableStateOf(y.veri?.daha ?: false) }
    var bekle by remember { mutableStateOf(false) }
    var ayar by remember { mutableStateOf(false) }
    // Gönderilen ya da geçilen yorum listeden düşer; liste baştan yüklenip yazılanları silmez.
    var giden by remember(tur) { mutableStateOf(emptySet<Int>()) }
    Sayfa(y, ust = {
        item { Baslik("Yorumlar") { ZilVeHesap() } }
        son?.let { s ->
            item { Kart(YAN, { ayar = true }, PaddingValues(14.dp)) { KartBaslik("Otomatik cevap", "yildiz", if (s.oto.acik) renk.yesil else renk.soluk, if (s.oto.acik) "Açık, ${s.oto.sureler.find { it.id == s.oto.sure }?.ad ?: ""} sonra cevaplar" else "Kapalı") { Simge("ileri", 16.dp, renk.soluk) } } }
            item { Cipler(s.turler, tur, kenar = 16.dp) { tur = it } }
        }
    }) { v ->
        val l = (v.l + ek).filter { it.id !in giden }
        if (l.isEmpty()) item { Bos("yorum", if (tur == "cevaplanan") "Henüz cevap yok" else "Hepsi tamam", if (tur == "cevaplanan") "Cevapladığın yorumlar burada durur." else "Yeni yorum gelince burada görünür.") }
        items(l, { it.id }) { YorumKarti(it) { id -> giden = giden + id; if (tur != "spam") Sayac.yorum = maxOf(0, Sayac.yorum - 1) } }
        if (daha) item { Dugme("Daha fazla göster", YAN.fillMaxWidth(), bekle = bekle) { bekle = true; a.yap({ bekle = false }) { yorumAl(tur, 0, v.l.size + ek.size - giden.size).let { s -> ek = (ek + s.l).distinctBy { it.id }; daha = s.daha } } } }
    }
    val s = son
    if (ayar && s != null) OtoSayfasi(s.oto) { ayar = false }
}
@Composable
private fun YorumKarti(y: Yorum, gitti: (Int) -> Unit) = Kart(YAN) {
    val a = LocalArac.current
    val c = LocalContext.current
    var cevap by rememberSaveable(y.id) { mutableStateOf(y.taslak) }
    var bekle by remember { mutableStateOf(false) }
    Row(horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
        Avatar(y.yazar.ifEmpty { "?" }, y.resim, 40.dp)
        Column(Modifier.weight(1f)) { Text(y.yazar, style = MaterialTheme.typography.titleSmall, color = renk.yazi, maxLines = 1, overflow = TextOverflow.Ellipsis); SolukYazi(y.once + if (y.begeni > 0) ", ${y.begeni} beğeni" else "") }
        Etiket(y.turAd, when (y.tur) { "soru" -> renk.mavi; "istek" -> renk.mor; "ovgu" -> renk.yesil; "elestiri", "spam" -> renk.hata; else -> renk.soluk })
    }
    Text(y.metin, Modifier.padding(top = 12.dp), color = renk.yazi, style = MaterialTheme.typography.bodyLarge)
    if (y.film.isNotEmpty() || y.kanal.isNotEmpty()) SolukYazi(listOf(y.film, y.kanal).filter { it.isNotEmpty() }.joinToString(", "), Modifier.padding(top = 8.dp), satir = 1)
    if (y.cevap.isNotEmpty()) {
        Column(Modifier.padding(top = 12.dp).fillMaxWidth().clip(RoundedCornerShape(14.dp)).background(renk.ince).padding(14.dp)) { Text(if (y.oto) "Otomatik cevap" else "Senin cevabın", style = MaterialTheme.typography.labelMedium, color = renk.soluk); Text(y.cevap, color = renk.yazi, style = MaterialTheme.typography.bodyMedium) }
        Dugme("YouTube'da gör", Modifier.padding(top = 12.dp).fillMaxWidth(), "dis") { webAc(c, y.yt) }
        return@Kart
    }
    fun gec() { bekle = true; a.yap({ bekle = false }) { Api.yolla("yorum_gec", "id" to y.id); gitti(y.id) } }
    if (y.tur == "spam") { SolukYazi("Link ya da reklam içeriyor. Cevap hazırlanmadı.", Modifier.padding(top = 12.dp)); Dugme("Geç", Modifier.padding(top = 12.dp).fillMaxWidth(), bekle = bekle) { gec() }; return@Kart }
    Alan("Cevabın", cevap, { cevap = it.take(5000) }, Modifier.padding(top = 12.dp), satir = 2, alt = if (y.anlam.isNotEmpty() && cevap == y.taslak) "Türkçesi: ${y.anlam}" else if (y.dil.isNotEmpty() && y.dil != "Türkçe") "Yorumun dili: ${y.dil}" else "")
    Row(Modifier.padding(top = 10.dp), Arrangement.spacedBy(8.dp)) {
        if (y.bagli) Dugme("Cevabı gönder", Modifier.weight(1f), "gonder", ana = true, acik = cevap.isNotBlank(), bekle = bekle) { bekle = true; a.yap({ bekle = false }) { Api.yolla("yorum_cevap", "id" to y.id, "metin" to cevap); gitti(y.id); a.soyle("Cevap gönderildi.") } }
        else Dugme("YouTube'da cevapla", Modifier.weight(1f), "dis", ana = true) { webAc(c, y.yt) }
        Dugme("Geç", acik = !bekle) { gec() }
    }
}
@Composable
private fun OtoSayfasi(o: OtoAyar, kapat: () -> Unit) {
    val a = LocalArac.current
    var ac by rememberSaveable { mutableStateOf(o.acik) }
    var sure by rememberSaveable { mutableStateOf(o.sure) }
    var uslup by rememberSaveable { mutableStateOf(o.uslup) }
    var kapsam by rememberSaveable { mutableStateOf(o.kapsam) }
    var ornek by rememberSaveable { mutableStateOf(o.ornek) }
    var bekle by remember { mutableStateOf(false) }
    var hata by remember { mutableStateOf("") }
    AltSayfa(kapat) {
        Row(verticalAlignment = Alignment.CenterVertically) { Column(Modifier.weight(1f)) { Text("Otomatik cevap", style = MaterialTheme.typography.headlineSmall, color = renk.yazi); SolukYazi("Soru ve eleştiriler her zaman sana kalır.") }; Switch(ac, { ac = it }) }
        Text("Ne kadar sonra cevaplasın?", style = MaterialTheme.typography.titleSmall, color = renk.yazi); Cipler(o.sureler, sure, kenar = 0.dp) { sure = it }
        Text("Hangi üslupla?", style = MaterialTheme.typography.titleSmall, color = renk.yazi)
        Kart(ic = PaddingValues(8.dp)) { o.usluplar.forEach { u -> SecimSatiri(u.ad, u.not, uslup == u.id) { uslup = u.id } } }
        Text("Hangi yorumlara?", style = MaterialTheme.typography.titleSmall, color = renk.yazi)
        Kart(ic = PaddingValues(8.dp)) { o.kapsamlar.forEach { u -> SecimSatiri(u.ad, "", kapsam == u.id) { kapsam = u.id } } }
        Alan("Senin örnek cevabın (isteğe bağlı)", ornek, { ornek = it.take(1500) }, satir = 3)
        if (hata.isNotEmpty()) Uyari(hata)
        Dugme("Kaydet", Modifier.fillMaxWidth(), ana = true, bekle = bekle) { bekle = true; hata = ""; a.yap({ bekle = false }) { try { val j = Api.yolla("oto_yorum", "sure" to sure, "uslup" to uslup, "kapsam" to kapsam, "ornek" to ornek, "ac" to if (ac) 1 else null); kapat(); Api.degisti(); a.soyle(j.yazi("mesaj")) } catch (e: ApiHata) { hata = e.message ?: "" } } }
    }
}
