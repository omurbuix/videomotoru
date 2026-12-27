package com.ticaretmotoru.filmdeposu

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.Image
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.safeDrawingPadding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import kotlinx.coroutines.launch

@Composable
fun GirisEkrani() {
    val s = rememberCoroutineScope()
    val c = LocalContext.current
    var eposta by rememberSaveable { mutableStateOf("") }
    var sifre by remember { mutableStateOf("") }
    var goster by remember { mutableStateOf(false) }
    var bilet by rememberSaveable { mutableStateOf("") }
    var telegram by rememberSaveable { mutableStateOf(false) }
    var kod by remember { mutableStateOf("") }
    var hata by remember { mutableStateOf("") }
    var bilgi by remember { mutableStateOf("") }
    var bekle by remember { mutableStateOf(false) }
    fun yap(is_: suspend () -> Unit) { if (bekle) return; bekle = true; hata = ""; bilgi = ""; s.launch { try { is_() } catch (e: ApiHata) { hata = e.message ?: "" } finally { bekle = false } } }
    fun gir() = yap {
        val j = Api.yolla("giris", "eposta" to eposta.trim(), "sifre" to sifre, "cihaz" to Api.cihazAdi())
        if (j.optBoolean("kod_gerek")) { bilet = j.yazi("bilet"); telegram = j.optBoolean("telegram"); hata = j.yazi("not"); kod = "" } else { sifre = ""; Api.girdi(j.getString("anahtar")) }
    }
    fun kodGir() = yap { val j = Api.yolla("kod", "bilet" to bilet, "kod" to kod, "cihaz" to Api.cihazAdi()); sifre = ""; Api.girdi(j.getString("anahtar")) }
    BackHandler(bilet.isNotEmpty()) { bilet = ""; hata = "" }
    Column(Modifier.fillMaxSize().safeDrawingPadding().imePadding().verticalScroll(rememberScrollState()).padding(24.dp), Arrangement.Center, Alignment.CenterHorizontally) {
        Column(Modifier.widthIn(max = 440.dp).fillMaxWidth(), Arrangement.spacedBy(14.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) { Image(painterResource(R.drawable.acilis), null, Modifier.size(64.dp)); Text("Film Deposu", style = MaterialTheme.typography.titleLarge, color = renk.yazi) }
            Text(if (bilet.isEmpty()) "Kanalların cebinde." else "Giriş kodunu yaz", style = MaterialTheme.typography.headlineLarge, color = renk.yazi)
            SolukYazi(if (bilet.isEmpty()) "Paneldeki e-postan ve şifrenle gir." else if (telegram) "Telegram'ına gelen 6 haneli kodu yaz. Yedek kod da olur." else "Doğrulama uygulamandaki 6 haneli kodu yaz. Yedek kod da olur.", stil = MaterialTheme.typography.bodyLarge)
            if (hata.isNotEmpty()) Uyari(hata)
            if (bilgi.isNotEmpty()) Uyari(bilgi, renk.yesil)
            if (bilet.isEmpty()) {
                Alan("E-posta", eposta, { eposta = it }, tus = KeyboardOptions(keyboardType = KeyboardType.Email, imeAction = ImeAction.Next, autoCorrectEnabled = false))
                Alan("Şifre", sifre, { sifre = it }, tus = KeyboardOptions(keyboardType = KeyboardType.Password, imeAction = ImeAction.Go, autoCorrectEnabled = false), tuslar = KeyboardActions(onGo = { gir() }), gorunum = if (goster) VisualTransformation.None else PasswordVisualTransformation(),
                    sonda = { SimgeDugme("goz", if (goster) "Şifreyi gizle" else "Şifreyi göster", renk = if (goster) renk.vurgu else renk.soluk) { goster = !goster } })
                Dugme("Giriş yap", Modifier.fillMaxWidth(), ana = true, acik = eposta.isNotBlank() && sifre.isNotEmpty(), bekle = bekle) { gir() }
                Dugme("Hesabın yoksa panelden üye ol", Modifier.fillMaxWidth(), "dis") { webAc(c, BuildConfig.PANEL + "index.php?s=kayit") }
            } else {
                Alan("Kod", kod, { kod = it.take(14) }, tus = KeyboardOptions(keyboardType = KeyboardType.Text, imeAction = ImeAction.Go, autoCorrectEnabled = false), tuslar = KeyboardActions(onGo = { kodGir() }))
                Dugme("Onayla", Modifier.fillMaxWidth(), ana = true, acik = kod.length >= 6, bekle = bekle) { kodGir() }
                if (telegram) Dugme("Kodu yeniden gönder", Modifier.fillMaxWidth(), acik = !bekle) { yap { bilet = Api.yolla("kod_yolla", "bilet" to bilet).yazi("bilet"); bilgi = "Kod Telegram'ına gönderildi." } }
                Dugme("Geri dön", Modifier.fillMaxWidth(), "geri") { bilet = ""; hata = "" }
            }
        }
    }
}
