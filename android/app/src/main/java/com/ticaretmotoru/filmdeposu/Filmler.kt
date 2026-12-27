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

import android.content.Context
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.net.Uri
import java.io.ByteArrayOutputStream
import java.time.Instant
import java.time.LocalDate
import java.time.ZoneOffset

@Composable
fun FilmlerEkrani() {
    val a = LocalArac.current
    var durum by rememberSaveable { mutableStateOf("") }
    var kanal by rememberSaveable { mutableIntStateOf(0) }
    var ara by rememberSaveable { mutableStateOf("") }
    var q by rememberSaveable { mutableStateOf("") }
    LaunchedEffect(ara) { if (ara != q) { delay(350); q = ara } }
    val kanallar = yukle { Api.al("kanallar").optJSONArray("kanallar").liste { it.kanal() }.filter { !it.kilitli } }
    val y = yukle(durum, kanal, q) { Api.al("filmler", "durum" to durum, "kanal" to kanal, "q" to q).run { optJSONArray("filmler").liste { it.film() } to optBoolean("daha") } }
    var ek by remember(y.veri) { mutableStateOf(emptyList<Film>()) }
    var daha by remember(y.veri) { mutableStateOf(y.veri?.second ?: false) }
    var bekle by remember { mutableStateOf(false) }
    Sayfa(y, ust = {
        item { Baslik("Filmler") { ZilVeHesap() } }
        item { Alan("", ara, { ara = it }, YAN, ipucu = "Film ara", tus = KeyboardOptions(imeAction = ImeAction.Search), sonda = if (ara.isEmpty()) ({ Simge("ara", 20.dp, renk.soluk) }) else ({ SimgeDugme("kapat", "Aramayı temizle") { ara = "" } })) }
        item { Cipler(listOf(Secim("", "Hepsi"), Secim("taslak", "Taslak"), Secim("hazir", "Hazır"), Secim("yayinda", "Yayında")), durum, kenar = 16.dp) { durum = it } }
        val k = kanallar.veri.orEmpty()
        if (k.size > 1) item { Cipler(listOf(Secim("0", "Bütün kanallar")) + k.map { Secim("${it.id}", it.ad) }, "$kanal", kenar = 16.dp) { kanal = it.toInt() } }
    }) { (ilk, _) ->
        val l = ilk + ek
        if (l.isEmpty()) item { if (q.isNotEmpty() || durum.isNotEmpty()) Bos("ara", "Film bulunamadı", "Aramayı ya da süzgeci değiştir.") else Bos("video", "Henüz film yok", "Alttaki artıya basıp ilk filmini ekle.") }
        else items(l, { it.id }) { f ->
            Kart(YAN, { a.git("film/${f.id}") }, PaddingValues(12.dp)) {
                Row(horizontalArrangement = Arrangement.spacedBy(14.dp), verticalAlignment = Alignment.CenterVertically) {
                    Box { Kapak(f.kapak, Modifier.width(128.dp)); f.sure?.takeIf { it > 0 }?.let { Text(sure(it), Modifier.align(Alignment.BottomEnd).padding(5.dp).clip(RoundedCornerShape(6.dp)).background(androidx.compose.ui.graphics.Color(0xB3000000)).padding(horizontal = 5.dp, vertical = 1.dp), color = androidx.compose.ui.graphics.Color.White, style = MaterialTheme.typography.labelSmall) } }
                    Column(Modifier.weight(1f), Arrangement.spacedBy(5.dp)) {
                        Text(f.baslik, style = MaterialTheme.typography.titleSmall, color = renk.yazi, maxLines = 2, overflow = TextOverflow.Ellipsis)
                        SolukYazi(if (f.izlenme != null) "${kisa(f.izlenme)} izlenme" else if (f.tarih.isNotEmpty()) tarih(f.tarih) else f.kanal, satir = 1)
                        DurumEtiketi(f)
                    }
                }
                if (f.hata.isNotEmpty()) Text(f.hata, Modifier.padding(top = 10.dp), color = renk.hata, style = MaterialTheme.typography.bodySmall)
            }
        }
        if (daha) item { Dugme("Daha fazla göster", YAN.fillMaxWidth(), bekle = bekle) { bekle = true; a.yap({ bekle = false }) { Api.al("filmler", "durum" to durum, "kanal" to kanal, "q" to q, "bas" to l.size).run { ek = (ek + optJSONArray("filmler").liste { it.film() }).distinctBy { it.id }; daha = optBoolean("daha") } } } }
    }
}

/* ---------- Film ayrıntısı ---------- */

class FilmTam(val film: Film, val aciklama: String, val etiketler: String, val notlar: String, val sira: Int, val dosyaAdi: String, val yarim: Long, val yarimGelen: Long, val bagli: Boolean, val kategori: String, val cocuk: Long?, val yapay: Boolean, val saat: String,
    val gonderim: Pair<Long, Long>?, val gonderimUyari: String, val yayinZamani: String, val kategoriler: List<Secim>)
suspend fun filmAl(id: Int): FilmTam = Api.al("film", "id" to id).run {
    FilmTam(film(), yazi("aciklama"), yazi("etiketler"), yazi("notlar"), optInt("sira"), yazi("dosya_adi"), optLong("yarim"), optLong("yarim_gelen"), optBoolean("bagli"), yazi("kategori"), sayi("cocuk"), optBoolean("yapay"), yazi("saat"),
        optJSONObject("gonderim")?.let { it.optLong("konum") to it.optLong("toplam") }, yazi("gonderim_uyari"), yazi("yayin_zamani"), optJSONArray("kategoriler").liste { it.secim() })
}
/** Seçilen resim YouTube sınırının (2 MB) altında JPEG'e çevrilir. */
fun kapakHazirla(c: Context, u: Uri): ByteArray? {
    val o = BitmapFactory.Options().apply { inJustDecodeBounds = true }
    c.contentResolver.openInputStream(u)?.use { BitmapFactory.decodeStream(it, null, o) }
    if (o.outWidth < 1) return null
    var b = c.contentResolver.openInputStream(u)?.use { BitmapFactory.decodeStream(it, null, BitmapFactory.Options().apply { inSampleSize = maxOf(1, maxOf(o.outWidth, o.outHeight) / 1920) }) } ?: return null
    val en = maxOf(b.width, b.height)
    if (en > 1920) b = Bitmap.createScaledBitmap(b, b.width * 1920 / en, b.height * 1920 / en, true)
    for (k in listOf(92, 84, 74, 60, 45)) { val s = ByteArrayOutputStream(); b.compress(Bitmap.CompressFormat.JPEG, k, s); if (s.size() < 2_000_000) return s.toByteArray() }
    return null
}

@Composable
fun FilmEkrani(id: Int) {
    val y = yukle(id) { filmAl(id) }
    Column(Modifier.fillMaxSize().statusBarsPadding().imePadding()) {
        val a = LocalArac.current
        val c = LocalContext.current
        var sil by remember { mutableStateOf(false) }
        Baslik("Film", geri = true) { if (y.veri != null) SimgeDugme("cop", "Filmi sil", renk = renk.hata) { sil = true } }
        Box(Modifier.fillMaxSize()) { Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) { Durumlu(y) { FilmIcerik(it) }; Bosluk(24.dp); Box(Modifier.navigationBarsPadding()) } }
        y.veri?.let { v -> if (sil) Onay("Film silinsin mi?", "“${v.film.baslik}” ve dosyası panelden kalıcı olarak silinecek, geri gelmez." + if (v.film.link.isNotEmpty()) " YouTube'daki video durur." else "", "Filmi sil", true, { sil = false }) {
            a.yap { Isler.yukleDurdur(c, id); Isler.gonderDurdur(c, id); Api.yolla("video_sil", "id" to id); a.geri(); Api.degisti(); a.soyle("Film silindi.") } } }
    }
}

@Composable
private fun FilmIcerik(v: FilmTam) {
    val a = LocalArac.current
    val c = LocalContext.current
    val f = v.film
    var baslik by rememberSaveable(f.id) { mutableStateOf(f.baslik) }
    var aciklama by rememberSaveable(f.id) { mutableStateOf(v.aciklama) }
    var etiketler by rememberSaveable(f.id) { mutableStateOf(v.etiketler) }
    var notlar by rememberSaveable(f.id) { mutableStateOf(v.notlar) }
    var gun by rememberSaveable(f.id) { mutableStateOf(f.tarih) }
    var hazir by rememberSaveable(f.id) { mutableStateOf(f.durum) }
    var takvim by remember { mutableStateOf(false) }
    var gonder by remember { mutableStateOf(false) }
    var bekle by remember { mutableStateOf(false) }
    var kapakBekle by remember { mutableStateOf(false) }
    val degisti = baslik != f.baslik || aciklama != v.aciklama || etiketler != v.etiketler || notlar != v.notlar || gun != f.tarih || hazir != f.durum
    suspend fun kaydet() { Api.yolla("video_kaydet", "id" to f.id, "kanal_id" to f.kanalId, "sira" to v.sira, "baslik" to baslik, "aciklama" to aciklama, "etiketler" to etiketler, "link" to f.link, "durum" to hazir, "yayin_tarihi" to gun, "notlar" to notlar); Api.degisti() }
    val isler = surenIsler(emptyList()).filter { it.id == f.id }
    val resimSec = rememberLauncherForActivityResult(ActivityResultContracts.PickVisualMedia()) { u -> if (u != null) { kapakBekle = true; a.yap({ kapakBekle = false }) {
        val b = withContext(Dispatchers.IO) { try { kapakHazirla(c, u) } catch (_: Exception) { null } } ?: throw ApiHata("Bu resim okunamadı. Başka bir resim seç.", 0)
        Api.dosya("kapak", b, "id" to f.id); Api.degisti(); a.soyle("Kapak değişti.") } } }
    val videoSec = rememberLauncherForActivityResult(ActivityResultContracts.OpenDocument()) { u -> if (u != null) { val d = dosyaBilgi(c, u); if (d == null) a.soyle("Bu dosya okunamadı.") else { Isler.videoYukle(c, f.id, baslik, d); a.soyle("Yükleme başladı. Uygulamayı kapatsan da sürer.") } } }
    Column(YAN, Arrangement.spacedBy(14.dp)) {
        Box {
            Kapak(f.kapak, Modifier.fillMaxWidth(), 20.dp)
            if (f.link.isEmpty()) Dugme(if (f.kapak.isEmpty()) "Kapak ekle" else "Kapağı değiştir", Modifier.align(Alignment.BottomEnd).padding(10.dp), "resim", bekle = kapakBekle) { resimSec.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) }
        }
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) { DurumEtiketi(f); Etiket(f.kanal, renk.soluk); if (f.dosya) Etiket(boyut(f.boyut) + (f.sure?.let { ", " + sure(it) } ?: ""), renk.soluk) }
        if (f.hata.isNotEmpty()) Uyari(f.hata)
        if (v.gonderimUyari.isNotEmpty()) Uyari(v.gonderimUyari, renk.sari)
        isler.forEach { IsKarti(it) { } }
        if (f.izlenme != null) Kart { Row { listOf("İzlenme" to f.izlenme, "Beğeni" to f.begeni, "Yorum" to f.yorum).forEach { (ad, n) -> Column(Modifier.weight(1f)) { Text(kisa(n), style = MaterialTheme.typography.titleLarge, color = renk.yazi); SolukYazi(ad) } } } }
        // Sıradaki adım
        when {
            f.link.isNotEmpty() -> { if (v.yayinZamani.isNotEmpty() && f.durum != "yayinda") Uyari("YouTube'da " + tarih(v.yayinZamani.take(10)) + " saat " + v.yayinZamani.takeLast(5) + " için sırada.", renk.mavi); Dugme("YouTube'da aç", Modifier.fillMaxWidth(), "dis", ana = true) { webAc(c, f.link) } }
            isler.any { it.hal != "hata" } || v.gonderim != null -> {
                if (v.gonderim != null) { Dugme("Göndermeyi sürdür", Modifier.fillMaxWidth(), "roket") { Isler.youtubeGonder(c, f.id, f.baslik); a.soyle("Sürdürülüyor.") }; Dugme("Göndermeyi iptal et", Modifier.fillMaxWidth(), "kapat", tehlike = true) { a.yap { Isler.gonderDurdur(c, f.id); Api.yolla("yt_iptal", "id" to f.id); Api.degisti() } } }
                else Dugme("Yüklemeyi iptal et", Modifier.fillMaxWidth(), "kapat", tehlike = true) { a.yap { Isler.yukleDurdur(c, f.id); Api.yolla("yukle_iptal", "id" to f.id); Api.degisti() } }
            }
            !f.dosya -> { if (v.yarim > 0) SolukYazi("${v.dosyaAdi.ifEmpty { "Yükleme" }} yarım kaldı (${boyut(v.yarimGelen)} / ${boyut(v.yarim)}). Aynı videoyu seçersen kaldığı yerden sürer."); Dugme(if (v.yarim > 0) "Videoyu seç, devam et" else "Video dosyasını seç", Modifier.fillMaxWidth(), "yukle", ana = true) { videoSec.launch(arrayOf("video/*")) } }
            !v.bagli -> Uyari("YouTube'a göndermek için önce panelden bu kanalın YouTube hesabını bağla.", renk.sari)
            else -> Dugme("YouTube'a gönder", Modifier.fillMaxWidth(), "roket", ana = true) { gonder = true }
        }
        Kart {
            Column(verticalArrangement = Arrangement.spacedBy(14.dp)) {
                Text("Bilgiler", style = MaterialTheme.typography.titleMedium, color = renk.yazi)
                if (f.link.isNotEmpty()) SolukYazi("Film YouTube'a gitmiş. Buradaki değişiklik yalnızca panelde kalır.")
                Alan("Başlık", baslik, { baslik = it }, satir = 2, alt = "${baslik.length} / 100")
                Alan("Açıklama", aciklama, { aciklama = it.take(5000) }, satir = 4)
                Alan("Etiketler", etiketler, { etiketler = it.take(500) }, ipucu = "Virgülle ayır")
                Row(Modifier.fillMaxWidth().clip(RoundedCornerShape(14.dp)).clickable(role = Role.Button) { takvim = true }.heightIn(min = 52.dp), Arrangement.spacedBy(12.dp), Alignment.CenterVertically) {
                    SimgeKutu("takvim", renk.sari); Column(Modifier.weight(1f)) { SolukYazi("Yayın günü"); Text(if (gun.isEmpty()) "Seçilmedi" else tarih(gun) + ", " + v.saat, color = renk.yazi, style = MaterialTheme.typography.titleSmall) }
                    if (gun.isNotEmpty()) SimgeDugme("kapat", "Yayın gününü kaldır", renk = renk.soluk) { gun = "" }
                }
                if (f.durum != "yayinda") Row(Modifier.fillMaxWidth().clip(RoundedCornerShape(14.dp)).clickable(role = Role.Switch) { hazir = if (hazir == "hazir") "taslak" else "hazir" }.heightIn(min = 52.dp), Arrangement.spacedBy(12.dp), Alignment.CenterVertically) {
                    SimgeKutu("onay", renk.yesil); Column(Modifier.weight(1f)) { Text("Yayına hazır", color = renk.yazi, style = MaterialTheme.typography.titleSmall); SolukYazi("Otomatik gönderim açıksa gününde kendiliğinden gider") }
                    Switch(hazir == "hazir", { hazir = if (it) "hazir" else "taslak" })
                }
                Alan("Notların", notlar, { notlar = it.take(5000) }, satir = 2)
                Dugme("Kaydet", Modifier.fillMaxWidth(), ana = true, acik = degisti && baslik.isNotBlank(), bekle = bekle) { bekle = true; a.yap({ bekle = false }) { kaydet(); a.soyle("Kaydedildi.") } }
            }
        }
        if (f.dosya && f.link.isEmpty() && isler.isEmpty()) Dugme("Video dosyasını değiştir", Modifier.fillMaxWidth(), "yukle") { videoSec.launch(arrayOf("video/*")) }
    }
    if (takvim) GunSec(gun, { takvim = false }) { gun = it }
    if (gonder) GonderSayfasi(v, gun, { gonder = false }) { if (degisti) kaydet() }
}

@Composable
fun GunSec(gun: String, kapat: () -> Unit, sec: (String) -> Unit) {
    val d = rememberDatePickerState(try { LocalDate.parse(gun) } catch (_: Exception) { LocalDate.now() }.atStartOfDay(ZoneOffset.UTC).toInstant().toEpochMilli())
    DatePickerDialog(kapat, { TextButton({ d.selectedDateMillis?.let { sec(Instant.ofEpochMilli(it).atZone(ZoneOffset.UTC).toLocalDate().toString()) }; kapat() }) { Text("Seç", color = renk.vurgu) } }, dismissButton = { TextButton(kapat) { Text("Vazgeç", color = renk.yazi) } }) { DatePicker(d, title = null, showModeToggle = false) }
}
@Composable
fun AltSayfa(kapat: () -> Unit, icerik: @Composable () -> Unit) = ModalBottomSheet(kapat, sheetState = rememberModalBottomSheetState(true), containerColor = renk.zemin) {
    Column(Modifier.verticalScroll(rememberScrollState()).padding(start = 20.dp, end = 20.dp, bottom = 20.dp).imePadding(), Arrangement.spacedBy(14.dp)) { icerik() }
}
@Composable
fun SecimSatiri(ad: String, not: String, secili: Boolean, tikla: () -> Unit) = Row(Modifier.fillMaxWidth().clip(RoundedCornerShape(14.dp)).clickable(role = Role.RadioButton, onClick = tikla).heightIn(min = 52.dp), Arrangement.spacedBy(6.dp), Alignment.CenterVertically) {
    androidx.compose.material3.RadioButton(secili, null, Modifier.padding(8.dp)); Column { Text(ad, color = renk.yazi, style = MaterialTheme.typography.titleSmall); if (not.isNotEmpty()) SolukYazi(not) }
}

@Composable
private fun GonderSayfasi(v: FilmTam, gunIlk: String, kapat: () -> Unit, once: suspend () -> Unit) {
    val a = LocalArac.current
    val c = LocalContext.current
    var kim by rememberSaveable { mutableStateOf(if (gunIlk.isNotEmpty()) "zamanla" else "public") }
    var gun by rememberSaveable { mutableStateOf(gunIlk.ifEmpty { LocalDate.now().plusDays(1).toString() }) }
    val saat = rememberTimePickerState(v.saat.take(2).toIntOrNull() ?: 18, v.saat.takeLast(2).toIntOrNull() ?: 0, true)
    var saatAc by remember { mutableStateOf(false) }
    var takvim by remember { mutableStateOf(false) }
    var cocuk by rememberSaveable { mutableStateOf(v.cocuk?.toString() ?: "") }
    var kat by rememberSaveable { mutableStateOf(v.kategori) }
    var yapay by rememberSaveable { mutableStateOf(v.yapay) }
    var haber by rememberSaveable { mutableStateOf(true) }
    var bekle by remember { mutableStateOf(false) }
    var hata by remember { mutableStateOf("") }
    val an = "%02d:%02d".format(saat.hour, saat.minute)
    AltSayfa(kapat) {
        Text("YouTube'a gönder", style = MaterialTheme.typography.headlineSmall, color = renk.yazi)
        SolukYazi("“${v.film.baslik}” ${v.film.kanal} kanalına gidecek.", stil = MaterialTheme.typography.bodyMedium)
        Kart(ic = PaddingValues(10.dp)) {
            SecimSatiri("Hemen yayınla", "Gidince herkes görür", kim == "public") { kim = "public" }
            SecimSatiri("Zamanla", "Seçtiğin saatte kendiliğinden yayınlanır", kim == "zamanla") { kim = "zamanla" }
            if (kim == "zamanla") Row(Modifier.padding(start = 12.dp, bottom = 8.dp), Arrangement.spacedBy(8.dp)) { Dugme(tarih(gun), simge = "takvim") { takvim = true }; Dugme(an, simge = "saat") { saatAc = !saatAc } }
            if (kim == "zamanla" && saatAc) Box(Modifier.fillMaxWidth(), Alignment.Center) { TimePicker(saat) }
            SecimSatiri("Liste dışı", "Yalnızca linki olan görür", kim == "unlisted") { kim = "unlisted" }
            SecimSatiri("Gizli", "Yalnızca sen görürsün", kim == "private") { kim = "private" }
        }
        Kart {
            Text("Bu video çocuklara özel mi?", style = MaterialTheme.typography.titleSmall, color = renk.yazi)
            SolukYazi("YouTube bunu zorunlu tutuyor. Çocuklara özel videolarda yorumlar kapanır.")
            Row(Modifier.padding(top = 10.dp), Arrangement.spacedBy(8.dp)) { Cipler(listOf(Secim("1", "Evet"), Secim("0", "Hayır")), cocuk, kenar = 0.dp) { cocuk = it } }
        }
        Text("Kategori", style = MaterialTheme.typography.titleSmall, color = renk.yazi)
        Cipler(v.kategoriler, kat, kenar = 0.dp) { kat = it }
        listOf(Triple("Yapay zekâyla üretilmiş gerçekçi görüntü var", yapay) { b: Boolean -> yapay = b }, Triple("Abonelere bildirim gitsin", haber) { b: Boolean -> haber = b }).forEach { (ad, d, f) ->
            Row(Modifier.fillMaxWidth().clickable(role = Role.Checkbox) { f(!d) }.heightIn(min = 48.dp), Arrangement.spacedBy(12.dp), Alignment.CenterVertically) { Checkbox(d, null); Text(ad, color = renk.yazi, style = MaterialTheme.typography.bodyMedium) }
        }
        if (hata.isNotEmpty()) Uyari(hata)
        Dugme(when (kim) { "public" -> "Gönder ve yayınla"; "zamanla" -> "Gönder, ${tarih(gun).replace("Yarın", "yarın").replace("Bugün", "bugün")} $an yayınlansın"; else -> "Gönder" }, Modifier.fillMaxWidth(), "roket", ana = true, acik = cocuk.isNotEmpty(), bekle = bekle) {
            bekle = true; hata = ""
            a.yap({ bekle = false }) {
                try {
                    once()
                    Api.yolla("yt_basla", "id" to v.film.id, "gizlilik" to kim, "zaman" to if (kim == "zamanla") "${gun}T$an" else null, "cocuk" to cocuk, "kategori" to kat, "yapay" to if (yapay) 1 else null, "bildir" to if (haber) 1 else null)
                    Isler.youtubeGonder(c, v.film.id, v.film.baslik); kapat(); Api.degisti(); a.soyle("Gönderim başladı. Uygulamayı kapatsan da sürer.")
                } catch (e: ApiHata) { hata = e.message ?: "" }
            }
        }
        if (cocuk.isEmpty()) SolukYazi("Göndermek için çocuklara özel olup olmadığını seç.")
    }
    if (takvim) GunSec(gun, { takvim = false }) { gun = it }
}

/* ---------- Yeni film ---------- */

@Composable
fun YeniFilm(kapat: () -> Unit) {
    val a = LocalArac.current
    val c = LocalContext.current
    val y = yukle { Api.al("kanallar").optJSONArray("kanallar").liste { it.kanal() }.filter { !it.kilitli } }
    var kanal by rememberSaveable { mutableIntStateOf(0) }
    var baslik by rememberSaveable { mutableStateOf("") }
    var dosya by remember { mutableStateOf<SeciliDosya?>(null) }
    var bekle by remember { mutableStateOf(false) }
    var hata by remember { mutableStateOf("") }
    val sec = rememberLauncherForActivityResult(ActivityResultContracts.OpenDocument()) { u -> if (u != null) { dosya = dosyaBilgi(c, u); if (dosya == null) hata = "Bu dosya okunamadı." else if (baslik.isBlank()) baslik = dosya!!.ad.substringBeforeLast('.').replace('_', ' ').take(100) } }
    AltSayfa(kapat) {
        Text("Yeni film", style = MaterialTheme.typography.headlineSmall, color = renk.yazi)
        Durumlu(y) { l ->
            val k = if (l.any { it.id == kanal }) kanal else l.firstOrNull()?.id ?: 0
            if (l.isEmpty()) Uyari("Önce panelden bir kanal ekle.", renk.sari) else Column(verticalArrangement = Arrangement.spacedBy(14.dp)) {
                if (l.size > 1) Cipler(l.map { Secim("${it.id}", it.ad) }, "$k", kenar = 0.dp) { kanal = it.toInt() }
                Alan("Filmin adı", baslik, { baslik = it.take(200) }, satir = 2)
                Dugme(dosya?.let { "${it.ad} (${boyut(it.boyut)})" } ?: "Telefondan video seç", Modifier.fillMaxWidth(), if (dosya == null) "yukle" else "onay") { sec.launch(arrayOf("video/*")) }
                SolukYazi("Videoyu sonra da ekleyebilirsin. Büyük dosyada Wi-Fi kullanman iyi olur, bağlantı koparsa kaldığı yerden sürer.")
                if (hata.isNotEmpty()) Uyari(hata)
                Dugme(if (dosya == null) "Filmi ekle" else "Ekle ve yükle", Modifier.fillMaxWidth(), ana = true, acik = baslik.isNotBlank(), bekle = bekle) {
                    bekle = true; hata = ""
                    a.yap({ bekle = false }) { try {
                        val id = Api.yolla("video_kaydet", "id" to 0, "kanal_id" to k, "baslik" to baslik, "durum" to "taslak").getInt("id")
                        dosya?.let { Isler.videoYukle(c, id, baslik, it) }
                        kapat(); Api.degisti(); a.git("film/$id")
                    } catch (e: ApiHata) { hata = e.message ?: "" } }
                }
            }
        }
    }
}
