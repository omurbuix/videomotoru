package com.ticaretmotoru.filmdeposu

import java.text.DecimalFormat
import java.text.DecimalFormatSymbols
import java.time.LocalDate
import java.time.temporal.ChronoUnit
import java.util.Locale

val TR: Locale = Locale.forLanguageTag("tr-TR")
private val tam = DecimalFormat("#,##0", DecimalFormatSymbols(TR))
private val tek = DecimalFormat("#,##0.#", DecimalFormatSymbols(TR))
fun sayi(n: Long?): String = if (n == null) "–" else tam.format(n)
fun kisa(n: Long?): String = when {
    n == null -> "–"
    n >= 999_500 -> tek.format(n / 1e6) + " Mn"
    n >= 10_000 -> tek.format(n / 1e3) + " B"
    else -> tam.format(n)
}
fun boyut(b: Long): String = if (b >= 1L shl 30) tek.format(b / 1073741824.0) + " GB" else tam.format(b / 1048576) + " MB"
fun sure(s: Long): String = if (s >= 3600) "%d:%02d:%02d".format(s / 3600, s % 3600 / 60, s % 60) else "%d:%02d".format(s / 60, s % 60)
val AYLAR = listOf("Ocak", "Şubat", "Mart", "Nisan", "Mayıs", "Haziran", "Temmuz", "Ağustos", "Eylül", "Ekim", "Kasım", "Aralık")
val GUNLER = listOf("Pazartesi", "Salı", "Çarşamba", "Perşembe", "Cuma", "Cumartesi", "Pazar")
fun tarih(t: String): String {
    val d = try { LocalDate.parse(t) } catch (_: Exception) { return "" }
    return when (ChronoUnit.DAYS.between(LocalDate.now(), d)) {
        0L -> "Bugün"; 1L -> "Yarın"; -1L -> "Dün"
        else -> "${d.dayOfMonth} ${AYLAR[d.monthValue - 1]}" + if (d.year != LocalDate.now().year) " ${d.year}" else ""
    }
}
fun kalan(an: Long): String {
    val s = an - System.currentTimeMillis() / 1000
    val g = s / 86400; val h = s % 86400 / 3600; val m = s % 3600 / 60
    return if (s <= 0) "Yayın saati geldi" else if (g > 0) "$g gün $h saat sonra" else if (h > 0) "$h saat $m dakika sonra" else "$m dakika sonra"
}
/** Paneldeki adresin uygulamadaki karşılığı. */
fun hedef(url: String): String {
    fun p(k: String) = Regex("[?&]$k=(\\d+)").find(url)?.groupValues?.get(1)
    return when {
        "s=video" in url && p("id") != null -> "film/${p("id")}"
        "s=kanal&" in url && p("id") != null -> "kanal/${p("id")}"
        "s=surpriz" in url && p("id") != null -> "kilit/${p("id")}"
        "s=yorumlar" in url -> "yorumlar"
        "s=takvim" in url || "s=pano" in url -> "filmler"
        else -> "ana"
    }
}
