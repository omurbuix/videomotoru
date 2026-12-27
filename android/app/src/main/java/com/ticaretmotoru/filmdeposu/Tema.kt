package com.ticaretmotoru.filmdeposu

import androidx.compose.foundation.background
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Typography
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.drawBehind
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.Font
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.em
import androidx.compose.ui.unit.sp

val Geist = FontFamily(Font(R.font.geist_regular, FontWeight.Normal), Font(R.font.geist_medium, FontWeight.Medium), Font(R.font.geist_semibold, FontWeight.SemiBold), Font(R.font.geist_bold, FontWeight.Bold))

data class Renkler(val koyu: Boolean, val zemin: Color, val kart: Color, val yazi: Color, val soluk: Color, val ince: Color, val cizgi: Color, val dugme: Color, val dugmeYazi: Color, val vurgu: Color, val vurgu2: Color,
    val yesil: Color, val sari: Color, val mavi: Color, val mor: Color, val hata: Color, val sis1: Color, val sis2: Color)
private val Acik = Renkler(false, Color(0xFFECECEF), Color(0xFFFFFFFF), Color(0xFF121216), Color(0xFF5E5E6A), Color(0x0C17171B), Color(0x1717171B), Color(0xFF17171B), Color.White, Color(0xFFD8343D), Color(0xFFF2743F),
    Color(0xFF16804A), Color(0xFF946300), Color(0xFF2F6FDE), Color(0xFF7D42BC), Color(0xFFC01F2B), Color(0xFFF7B9A4), Color(0xFFCFD3F1))
private val Koyu = Renkler(true, Color(0xFF0D0D11), Color(0xFF1B1B21), Color(0xFFF6F6F8), Color(0xFFA9A9B7), Color(0x12FFFFFF), Color(0x1AFFFFFF), Color(0xFFF3F3F6), Color(0xFF101014), Color(0xFFEF5A61), Color(0xFFF2743F),
    Color(0xFF4CC38A), Color(0xFFE0AE45), Color(0xFF7BA6F5), Color(0xFFBB91EA), Color(0xFFFF8A90), Color(0xFF4A1F24), Color(0xFF232A49))
val LocalRenk = staticCompositionLocalOf { Acik }
val renk: Renkler @Composable get() = LocalRenk.current

private fun yazi(boy: Int, w: FontWeight, satir: Double = 1.4, ara: Double = 0.0) = TextStyle(fontFamily = Geist, fontWeight = w, fontSize = boy.sp, lineHeight = (boy * satir).sp, letterSpacing = ara.em)
private val Yazilar = Typography(
    displaySmall = yazi(38, FontWeight.SemiBold, 1.1, -.04), headlineLarge = yazi(29, FontWeight.SemiBold, 1.14, -.035), headlineMedium = yazi(24, FontWeight.SemiBold, 1.2, -.03), headlineSmall = yazi(21, FontWeight.SemiBold, 1.25, -.02),
    titleLarge = yazi(19, FontWeight.SemiBold, 1.3, -.015), titleMedium = yazi(16, FontWeight.SemiBold, 1.35, -.01), titleSmall = yazi(15, FontWeight.SemiBold, 1.35),
    bodyLarge = yazi(16, FontWeight.Normal, 1.5), bodyMedium = yazi(15, FontWeight.Normal, 1.48), bodySmall = yazi(13, FontWeight.Normal, 1.45),
    labelLarge = yazi(15, FontWeight.Medium, 1.3), labelMedium = yazi(13, FontWeight.Medium, 1.3), labelSmall = yazi(12, FontWeight.Medium, 1.3))

@Composable
fun karanlik(): Boolean = when (Api.tema) { "koyu" -> true; "acik" -> false; else -> isSystemInDarkTheme() }

@Composable
fun FilmTema(icerik: @Composable () -> Unit) {
    val r = if (karanlik()) Koyu else Acik
    val s = if (r.koyu) darkColorScheme(primary = r.vurgu, onPrimary = Color(0xFF17171B), background = r.zemin, onBackground = r.yazi, surface = r.kart, onSurface = r.yazi, surfaceVariant = r.kart, onSurfaceVariant = r.soluk, outline = Color(0xFF5A5A67), outlineVariant = r.cizgi,
        error = r.hata, surfaceContainer = r.kart, surfaceContainerHigh = r.kart, surfaceContainerHighest = Color(0xFF2A2A32), surfaceContainerLow = r.kart, secondaryContainer = Color(0xFF3A2427), onSecondaryContainer = r.yazi)
    else lightColorScheme(primary = r.vurgu, onPrimary = Color.White, background = r.zemin, onBackground = r.yazi, surface = r.kart, onSurface = r.yazi, surfaceVariant = r.kart, onSurfaceVariant = r.soluk, outline = Color(0xFF8D8D99), outlineVariant = r.cizgi,
        error = r.hata, surfaceContainer = r.kart, surfaceContainerHigh = r.kart, surfaceContainerHighest = Color(0xFFE6E6EA), surfaceContainerLow = r.kart, secondaryContainer = Color(0xFFFBE3E0), onSecondaryContainer = r.yazi)
    CompositionLocalProvider(LocalRenk provides r) { MaterialTheme(colorScheme = s, typography = Yazilar, content = icerik) }
}
/** Paneldeki köşelerden gelen yumuşak renk. */
@Composable
fun Modifier.zemin(): Modifier {
    val r = renk
    return background(r.zemin).drawBehind {
        drawRect(Brush.radialGradient(listOf(r.sis1, Color.Transparent), Offset(-size.width * .1f, -size.height * .04f), size.width * 1.05f))
        drawRect(Brush.radialGradient(listOf(r.sis2, Color.Transparent), Offset(size.width * 1.1f, size.height * 1.03f), size.width * 1.1f))
    }
}
