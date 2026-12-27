package com.ticaretmotoru.filmdeposu

import android.graphics.Bitmap
import android.net.Uri
import androidx.compose.ui.test.ExperimentalTestApi
import androidx.compose.ui.test.hasText
import androidx.compose.ui.test.hasContentDescription
import androidx.compose.ui.test.hasClickAction
import androidx.compose.ui.test.SemanticsMatcher
import androidx.compose.ui.test.junit4.createAndroidComposeRule
import androidx.compose.ui.test.onAllNodesWithText
import androidx.compose.ui.test.onFirst
import androidx.compose.ui.test.onNodeWithText
import androidx.compose.ui.test.performClick
import androidx.compose.ui.test.waitUntilDoesNotExist
import androidx.compose.ui.test.performScrollTo
import androidx.compose.ui.test.performTextInput
import androidx.test.ext.junit.runners.AndroidJUnit4
import androidx.test.platform.app.InstrumentationRegistry
import androidx.test.rule.GrantPermissionRule
import kotlinx.coroutines.runBlocking
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Rule
import org.junit.Test
import org.junit.runner.RunWith
import java.io.File

/** Uygulamayı gerçek panele (örnek veriyle) bağlayıp ekranları gezer ve fotoğraflarını çeker. */
@OptIn(ExperimentalTestApi::class)
@RunWith(AndroidJUnit4::class)
class GezintiTesti {
    @get:Rule(order = 0) val izin: GrantPermissionRule = GrantPermissionRule.grant(android.Manifest.permission.POST_NOTIFICATIONS)
    @get:Rule(order = 1) val e = createAndroidComposeRule<MainActivity>()
    private val ins = InstrumentationRegistry.getInstrumentation()
    private var no = 0
    private fun bekle(m: SemanticsMatcher) = e.waitUntilAtLeastOneExists(m, 25_000)
    private fun bekle(t: String) = bekle(hasText(t, substring = true))
    private fun cek(ad: String) {
        e.waitForIdle(); Thread.sleep(1300)
        val b = ins.uiAutomation.takeScreenshot() ?: return
        val k = File(ins.targetContext.getExternalFilesDir(null), "ekran").apply { mkdirs() }
        File(k, "%02d-%s.png".format(++no, ad)).outputStream().use { b.compress(Bitmap.CompressFormat.PNG, 100, it) }
    }
    private fun tikla(t: String) = e.onAllNodes(hasText(t) and hasClickAction()).onFirst().performClick()
    private fun simge(t: String) = e.onAllNodes(hasContentDescription(t, substring = true) and hasClickAction()).onFirst().performClick()

    @Test
    fun gez() {
        bekle("Kanalların cebinde."); cek("giris")
        e.onNodeWithText("E-posta").performTextInput("deneme@ornek.com")
        e.onNodeWithText("Şifre").performTextInput("yanlis")
        e.onNodeWithText("Giriş yap").performScrollTo().performClick(); bekle("E-posta ya da şifre yanlış"); cek("yanlis-sifre")
        runBlocking { val j = Api.yolla("giris", "eposta" to "deneme@ornek.com", "sifre" to "deneme-sifre-1", "cihaz" to Api.cihazAdi()); e.runOnUiThread { Api.girdi(j.getString("anahtar")) } }
        bekle("Son 7 günde izlenme"); bekle("%71"); cek("genel")
        e.onAllNodes(hasText("Kanallar")).onFirst()
        assertTrue("gizli kanal sızdı", e.onAllNodesWithText("Gizli Kanal", substring = true).fetchSemanticsNodes().isEmpty())
        tikla("Filmler"); bekle("Sessiz Evin Sırrı"); cek("filmler")
        tikla("Yayında"); bekle("Kırık Vazo"); tikla("Hepsi"); bekle("Sessiz Evin Sırrı")
        e.onAllNodesWithText("Sessiz Evin Sırrı").onFirst().performClick(); bekle("YouTube'a gönder"); cek("film")
        tikla("YouTube'a gönder"); bekle("Bu video çocuklara özel mi?"); cek("gonder")
        ins.uiAutomation.performGlobalAction(android.accessibilityservice.AccessibilityService.GLOBAL_ACTION_BACK); e.waitForIdle(); Thread.sleep(800)
        e.onNodeWithText("Notların").performScrollTo().performTextInput("telefondan not")
        e.onAllNodes(hasText("Kaydet") and hasClickAction()).onFirst().performScrollTo().performClick(); bekle("Kaydedildi."); cek("film-alt")
        simge("Geri"); bekle("Filmler"); tikla("Yorumlar"); bekle("Marcus Hill"); cek("yorumlar")
        e.onNodeWithText("Şüpheli", substring = true).performScrollTo().performClick(); bekle("kazan99"); tikla("Geç"); bekle("Hepsi tamam"); e.onNodeWithText("Bekleyen", substring = true).performScrollTo().performClick(); bekle("Marcus Hill")
        e.onAllNodesWithText("Otomatik cevap").onFirst().performClick(); bekle("Hangi üslupla?"); cek("oto-cevap")
        ins.uiAutomation.performGlobalAction(android.accessibilityservice.AccessibilityService.GLOBAL_ACTION_BACK); e.waitForIdle(); Thread.sleep(800)
        tikla("Kanallar"); bekle("Sürpriz Kanal"); cek("kanallar")
        e.onAllNodesWithText("Akşam Filmleri").onFirst().performClick(); bekle("Otomatik gönderim"); cek("kanal"); simge("Geri"); bekle("Sürpriz Kanal")
        e.onAllNodesWithText("Sürpriz Kanal").onFirst().performClick(); bekle("Bu kanal kilitli"); cek("kilit")
        e.onNodeWithText("Kanal şifresi").performTextInput("gizli-1"); e.onNodeWithText("Kilidi aç").performClick(); bekle("Gizli Kanal"); cek("kilit-acik")
        tikla("Kilitle"); e.waitUntilDoesNotExist(hasText("Gizli Kanal", substring = true), 25_000); bekle("Toplam izlenme"); Thread.sleep(1500); e.waitForIdle()
        assertTrue("kilitlenmedi", e.onAllNodesWithText("Gizli Kanal", substring = true).fetchSemanticsNodes().isEmpty())
        simge("Bildirimler"); bekle("zayıf başladı"); cek("bildirimler"); simge("Geri")
        simge("Hesabım"); bekle("Görünüm"); tikla("Koyu"); cek("hesap-koyu"); simge("Geri"); bekle("Son 7 günde izlenme"); cek("genel-koyu")
        tikla("Yorumlar"); bekle("Marcus Hill"); cek("yorumlar-koyu")
        simge("Film ekle"); bekle("Yeni film"); cek("yeni-film")
        // Telefondan yükleme: 20 MB'lık dosya parça parça gider, sunucudaki boyutla karşılaştırılır.
        val d = File(ins.targetContext.cacheDir, "deneme.mp4").apply { outputStream().use { o -> val p = ByteArray(1 shl 20) { (it * 31).toByte() }; repeat(20) { o.write(p) } } }
        val id = runBlocking { Api.yolla("video_kaydet", "id" to 0, "kanal_id" to 1, "baslik" to "Telefondan yüklenen", "durum" to "taslak").getInt("id") }
        Isler.videoYukle(ins.targetContext, id, "Telefondan yüklenen", SeciliDosya(Uri.fromFile(d), "deneme.mp4", d.length()))
        var f: FilmTam? = null
        for (i in 0 until 60) { f = runBlocking { filmAl(id) }; if (f.film.dosya) break; Thread.sleep(1000) }
        assertTrue("yükleme bitmedi", f!!.film.dosya); assertEquals(d.length(), f.film.boyut)
        runBlocking { Api.yolla("video_sil", "id" to id) }
    }
}
