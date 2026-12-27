package com.ticaretmotoru.filmdeposu

import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.PickVisualMediaRequest
import androidx.activity.result.contract.ActivityResultContracts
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

@Composable
fun KanallarEkrani() {
    val a = LocalArac.current
    val c = LocalContext.current
    var bekle by remember { mutableStateOf(false) }
    val y = yukle { Api.al("kanallar").optJSONArray("kanallar").liste { it.kanal() } }
    Sayfa(y, ust = { item { Baslik("Kanallar") { ZilVeHesap() } } }) { l ->
        if (l.isEmpty()) item { Bos("oynat", "Henüz kanal yok", "Kanalını panelden ekle, filmlerin ve sayıların burada da görünsün.", "Paneli aç") { webAc(c, BuildConfig.PANEL + "index.php?s=kanal-ekle") } }
        else {
            items(l, { it.id }) { k -> Kart(YAN, { a.git(if (k.kilitli) "kilit/${k.id}" else "kanal/${k.id}") }) {
                Row(horizontalArrangement = Arrangement.spacedBy(14.dp), verticalAlignment = Alignment.CenterVertically) {
                    if (k.kilitli) KilitAvatar(52.dp) else Avatar(k.ad, k.resim, 52.dp)
                    Column(Modifier.weight(1f)) { Text(k.ad, style = MaterialTheme.typography.titleMedium, color = renk.yazi); SolukYazi(if (k.kilitli) "Kilitli, girmek için dokun" else if (k.bagli) "YouTube hesabı bağlı" else "YouTube hesabı bağlı değil") }
                    Simge("ileri", 18.dp, renk.soluk)
                }
                if (!k.kilitli) Row(Modifier.padding(top = 16.dp)) { listOf("İzlenme" to kisa(k.izlenme), "Abone" to kisa(k.abone), "Son 7 gün" to "+" + kisa(k.hafta)).forEach { (ad, d) -> Column(Modifier.weight(1f)) { Text(d, style = MaterialTheme.typography.titleLarge, color = renk.yazi); SolukYazi(ad) } } }
            } }
            item { Dugme("Sayıları güncelle", YAN.fillMaxWidth(), "yenile", bekle = bekle) { bekle = true; a.yap({ bekle = false }) { Api.yolla("istatistik", "elle" to 1); Api.degisti(); a.soyle("Sayılar güncellendi.") } } }
            item { Dugme("Panelden kanal ekle", YAN.fillMaxWidth(), "dis") { webAc(c, BuildConfig.PANEL + "index.php?s=kanal-ekle") } }
        }
    }
}
class KanalTam(val kanal: Kanal, val gunluk: List<Gun>, val kazanc: String, val hata: String, val enIyi: List<Film>, val oto: Boolean, val saat: String, val kat: String, val cocuk: Long?, val yapay: Boolean, val guncel: String)

@Composable
fun KanalEkrani(id: Int) {
    val a = LocalArac.current
    val c = LocalContext.current
    val y = yukle(id) { Api.al("kanal", "id" to id).run { KanalTam(kanal(), optJSONArray("gunluk").liste { it.gunu() }, yazi("kazanc"), yazi("hata"), optJSONArray("en_iyi").liste { it.film() }, optBoolean("oto"), yazi("oto_saat"), yazi("oto_kat"), sayi("oto_cocuk"), optBoolean("oto_yapay"), yazi("guncel")) } }
    var saatAc by remember { mutableStateOf(false) }
    var bekle by remember { mutableStateOf(false) }
    fun oto(k: KanalTam, ac: Boolean, saat: String = k.saat) { bekle = true; a.yap({ bekle = false }) { val j = Api.yolla("oto_ayar", "id" to id, "oto_saat" to saat, "oto_kat" to k.kat.ifEmpty { "1" }, "oto_cocuk" to (k.cocuk ?: ""), "oto_yapay" to if (k.yapay) 1 else null, "oto" to if (ac) 1 else null); Api.degisti(); a.soyle(if (ac == k.oto) "Yayın saati $saat oldu." else j.yazi("mesaj")) } }
    Sayfa(y, 24.dp, { item { Baslik(y.veri?.kanal?.ad ?: "Kanal", geri = true) { y.veri?.let { k -> SimgeDugme("dis", "YouTube'da aç") { webAc(c, k.kanal.link) } } } } }) { k ->
        if (k.kanal.gizli) item { SurprizSerit() }
        if (k.hata.isNotEmpty()) item { Uyari(k.hata, modifier = YAN) }
        item {
            var g by remember { mutableStateOf<Gun?>(null) }
            Kart(YAN, ic = PaddingValues(0.dp)) {
                Row(Modifier.padding(18.dp), Arrangement.spacedBy(14.dp), Alignment.CenterVertically) { Avatar(k.kanal.ad, k.kanal.resim, 56.dp); Column(Modifier.weight(1f)) { SolukYazi(g?.let { tarih(it.gun) } ?: "Son 7 günde izlenme"); Text(sayi(g?.n ?: k.kanal.hafta), style = MaterialTheme.typography.headlineLarge, color = renk.yazi) } }
                if (k.gunluk.size > 1) Grafik(k.gunluk) { g = it }
                HorizontalDivider(color = renk.cizgi)
                Row(Modifier.padding(horizontal = 18.dp, vertical = 14.dp)) { listOf("Toplam izlenme" to sayi(k.kanal.izlenme), "Abone" to sayi(k.kanal.abone)).forEach { (ad, d) -> Column(Modifier.weight(1f)) { Text(d, style = MaterialTheme.typography.titleLarge, color = renk.yazi); SolukYazi(ad) } } }
            }
        }
        if (k.kazanc.isNotEmpty()) item { Kart(YAN) { KartBaslik("Para kazanma", "para", renk.yesil, k.kazanc) } }
        item { Kart(YAN) {
            KartBaslik("Otomatik gönderim", "roket", renk.mor, if (!k.kanal.bagli) "Önce panelden YouTube hesabını bağla" else if (k.cocuk == null) "Önce panelden bir kere ayarla" else "Hazır filmler gününde kendiliğinden gider") { Switch(k.oto, { oto(k, it) }, enabled = !bekle && k.kanal.bagli && (k.cocuk != null || k.oto)) }
            if (k.oto) Dugme("Yayın saati ${k.saat}", Modifier.padding(top = 14.dp).fillMaxWidth(), "saat") { saatAc = true }
        } }
        if (k.enIyi.isNotEmpty()) item { Kart(YAN, ic = PaddingValues(top = 18.dp, bottom = 8.dp)) { Box(Modifier.padding(horizontal = 18.dp)) { KartBaslik("En çok izlenenler", "artis", renk.vurgu) }; Bosluk(8.dp); k.enIyi.forEach { f -> FilmSatiri(f, sayi(f.izlenme) + " izlenme") { a.git("film/${f.id}") } } } }
        if (k.guncel.isNotEmpty()) item { SolukYazi("Sayılar ${k.guncel} itibarıyla.", YAN) }
    }
    val k = y.veri
    if (saatAc && k != null) {
        val s = rememberTimePickerState(k.saat.take(2).toIntOrNull() ?: 18, k.saat.takeLast(2).toIntOrNull() ?: 0, true)
        AltSayfa({ saatAc = false }) { Text("Yayın saati", style = MaterialTheme.typography.headlineSmall, color = renk.yazi); Box(Modifier.fillMaxWidth(), Alignment.Center) { TimePicker(s) }; Dugme("Kaydet", Modifier.fillMaxWidth(), ana = true) { saatAc = false; oto(k, k.oto, "%02d:%02d".format(s.hour, s.minute)) } }
    }
}
@Composable
fun KilitEkrani(id: Int) {
    val a = LocalArac.current
    val c = LocalContext.current
    var sifre by remember { mutableStateOf("") }
    var hata by remember { mutableStateOf("") }
    var bekle by remember { mutableStateOf(false) }
    fun ac() { if (bekle || sifre.isEmpty()) return; bekle = true; hata = ""; a.yap({ bekle = false }) { try { Api.yolla("surpriz_ac", "id" to id, "kanal_sifre" to sifre); sifre = ""; Api.degisti(); a.geri(); a.git("kanal/$id") } catch (e: ApiHata) { hata = e.message ?: "" } } }
    Column(Modifier.fillMaxSize().statusBarsPadding().imePadding().verticalScroll(rememberScrollState())) {
        Baslik("Sürpriz Kanal", geri = true)
        Column(Modifier.fillMaxWidth().padding(24.dp), Arrangement.spacedBy(14.dp), Alignment.CenterHorizontally) {
            Bosluk(20.dp); KilitAvatar(84.dp)
            Text("Bu kanal kilitli", style = MaterialTheme.typography.headlineSmall, color = renk.yazi); SolukYazi("Girmek için kanal şifreni yaz.", stil = MaterialTheme.typography.bodyMedium)
            if (hata.isNotEmpty()) Uyari(hata)
            Alan("Kanal şifresi", sifre, { sifre = it }, tus = KeyboardOptions(keyboardType = KeyboardType.Password, imeAction = ImeAction.Go, autoCorrectEnabled = false), tuslar = KeyboardActions(onGo = { ac() }), gorunum = PasswordVisualTransformation())
            Dugme("Kilidi aç", Modifier.fillMaxWidth(), "kilit", ana = true, acik = sifre.isNotEmpty(), bekle = bekle) { ac() }
            TextButton({ webAc(c, BuildConfig.PANEL + "index.php?s=surpriz&id=$id") }) { Text("Şifremi unuttum, panelde yenile", color = renk.soluk) }
        }
    }
}
data class Haber(val id: Int, val baslik: String, val metin: String, val url: String, val once: String, val yeni: Boolean)
@Composable
fun BildirimlerEkrani() {
    val a = LocalArac.current
    val y = yukle { Api.al("bildirimler").run { Sayac.bildirim = 0; Api.sonBildirim = optInt("son"); optJSONArray("bildirimler").liste { Haber(it.getInt("id"), it.yazi("baslik"), it.yazi("metin"), it.yazi("url"), it.yazi("once"), it.optBoolean("yeni")) } } }
    Sayfa(y, 24.dp, { item { Baslik("Bildirimler", geri = true) } }) { l ->
        if (l.isEmpty()) item { Bos("zil", "Henüz bildirim yok", "Yeni sorular, YouTube gönderimleri ve uyarılar burada görünür.") }
        items(l, { it.id }) { b -> Kart(YAN, { val h = hedef(b.url); if (h == "ana" || h == "filmler" || h == "yorumlar") a.sekme(h) else a.git(h) }, PaddingValues(16.dp)) {
            Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) { SimgeKutu("zil", if (b.yeni) renk.vurgu else renk.soluk); Column(Modifier.weight(1f), Arrangement.spacedBy(3.dp)) { Text(b.baslik, style = MaterialTheme.typography.titleSmall, color = renk.yazi); SolukYazi(b.metin, stil = MaterialTheme.typography.bodyMedium); SolukYazi(b.once) } }
        } }
    }
}
@Composable
fun HesapEkrani() {
    val a = LocalArac.current
    val c = LocalContext.current
    var cik by remember { mutableStateOf(false) }
    Column(Modifier.fillMaxSize().statusBarsPadding().verticalScroll(rememberScrollState()).navigationBarsPadding(), Arrangement.spacedBy(12.dp)) {
        Baslik("Hesabım", geri = true)
        Kart(YAN) { KartBaslik("Görünüm", "ay", renk.mor); Bosluk(14.dp); Cipler(listOf(Secim("", "Telefona uy"), Secim("acik", "Açık"), Secim("koyu", "Koyu")), Api.tema, kenar = 0.dp) { Api.temaSec(it) } }
        Kart(YAN) { KartBaslik("Bildirimler", "zil", renk.sari, if (Isler.izinVar(c)) "Açık. Yeni haberler 15 dakikada bir kontrol edilir." else "Kapalı. Telefon ayarlarından aç."); Dugme("Bildirim ayarları", Modifier.padding(top = 14.dp).fillMaxWidth()) { c.startActivity(android.content.Intent(android.provider.Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(android.provider.Settings.EXTRA_APP_PACKAGE, c.packageName)) } }
        Dugme("Paneli tarayıcıda aç", YAN.fillMaxWidth(), "dis") { webAc(c, BuildConfig.PANEL) }
        Dugme("Bu telefondan çıkış yap", YAN.fillMaxWidth(), "cikis", tehlike = true) { cik = true }
        var bak by remember { mutableStateOf(false) }
        Dugme("Güncelleme var mı bak", YAN.fillMaxWidth(), "yenile", bekle = bak) { bak = true; a.yap({ bak = false }) { if (Guncelleme.bak() != null) Guncelleme.pencere = true else a.soyle("En yeni sürümü kullanıyorsun.") } }
        SolukYazi("Film Deposu ${BuildConfig.VERSION_NAME}", Modifier.padding(horizontal = 20.dp))
    }
    if (cik) Onay("Çıkış yapılsın mı?", "Bu telefonda süren yüklemeler durur. Filmlerin ve kanalların panelde kalır.", "Çıkış yap", true, { cik = false }) { a.yap { Isler.hepsiniDurdur(c); try { Api.yolla("cikis") } catch (_: ApiHata) { }; Api.cikti() } }
}
