package com.ticaretmotoru.filmdeposu

import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.SolidColor
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.StrokeJoin
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.graphics.vector.addPathNodes
import androidx.compose.ui.unit.dp

// Paneldeki çizgi simgelerin aynısı (inc/sayfalar.php içindeki IKONLAR'dan üretildi).
private val CIZIM = mapOf(
    "ev" to "M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-5v-6h-4v6H5a1 1 0 0 1-1-1z",
    "kisiler" to "M5.5 8a3.5 3.5 0 1 0 7 0a3.5 3.5 0 1 0 -7 0zM2.5 20c.5-4 3-6 6.500-6s6 2 6.500 6M16 4.800a3.500 3.500 0 0 1 0 6.400M18 14.500c2 .8 3.200 2.700 3.500 5.500",
    "kisi" to "M8 8a4 4 0 1 0 8 0a4 4 0 1 0 -8 0zM4.500 20.500c.7-4.200 3.500-6.500 7.500-6.500s6.800 2.300 7.500 6.500",
    "cikis" to "M14 4H6a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h8M10 12h11M17.500 8.500L21 12l-3.500 3.500",
    "nabiz" to "M3 12h4l2.500-7 5 14 2.500-7h4",
    "pano" to "M5 4h1.5a1.5 1.5 0 0 1 1.5 1.5v13a1.5 1.5 0 0 1 -1.5 1.5h-1.5a1.5 1.5 0 0 1 -1.5 -1.5v-13a1.5 1.5 0 0 1 1.5 -1.5zM11.3 4h1.5a1.5 1.5 0 0 1 1.5 1.5v7a1.5 1.5 0 0 1 -1.5 1.5h-1.5a1.5 1.5 0 0 1 -1.5 -1.5v-7a1.5 1.5 0 0 1 1.5 -1.5zM17.5 4h1.5a1.5 1.5 0 0 1 1.5 1.5v10a1.5 1.5 0 0 1 -1.5 1.5h-1.5a1.5 1.5 0 0 1 -1.5 -1.5v-10a1.5 1.5 0 0 1 1.5 -1.5z",
    "ayar" to "M4 7h9M17 7h3M4 17h3M11 17h9M13 7a2 2 0 1 0 4 0a2 2 0 1 0 -4 0zM7 17a2 2 0 1 0 4 0a2 2 0 1 0 -4 0z",
    "arti" to "M12 5v14M5 12h14",
    "goz" to "M2 12s3.600-6.500 10-6.500S22 12 22 12s-3.600 6.500-10 6.500S2 12 2 12zM9.2 12a2.8 2.8 0 1 0 5.6 0a2.8 2.8 0 1 0 -5.6 0z",
    "begeni" to "M7 11l4-8c1.600 0 2.600 1 2.600 2.600V9H19a2 2 0 0 1 2 2.300l-1.200 7A2 2 0 0 1 17.800 20H7zM7 11H3v9h4",
    "yorum" to "M4 5h16v11H11l-5 4v-4H4z",
    "video" to "M5.5 5h13a2.5 2.5 0 0 1 2.5 2.5v9a2.5 2.5 0 0 1 -2.5 2.5h-13a2.5 2.5 0 0 1 -2.5 -2.5v-9a2.5 2.5 0 0 1 2.5 -2.5zM10 9l5 3-5 3z",
    "depo" to "M4 6a8 3 0 1 0 16 0a8 3 0 1 0 -16 0zM4 6v12c0 1.700 3.600 3 8 3s8-1.300 8-3V6M4 12c0 1.700 3.600 3 8 3s8-1.300 8-3",
    "yenile" to "M20 11a8 8 0 0 0-14.300-4L4 9M4 4v5h5M4 13a8 8 0 0 0 14.300 4L20 15M20 20v-5h-5",
    "indir" to "M12 4v11M7.500 11L12 15.500 16.500 11M4 20h16",
    "yukle" to "M12 16V5M7.500 9.500L12 5l4.500 4.500M4 20h16",
    "dis" to "M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5",
    "ara" to "M4.5 11a6.5 6.5 0 1 0 13 0a6.5 6.5 0 1 0 -13 0zM16 16l4.500 4.500",
    "kalem" to "M4 20l1-4.500L16.500 4 20 7.500 8.500 19z",
    "menu" to "M4 7h16M4 12h16M4 17h16",
    "ay" to "M20 14.500A8 8 0 0 1 9.500 4a8 8 0 1 0 10.500 10.500z",
    "artis" to "M4 16l6-6 4 4 6-7M14.500 7H20v5.500",
    "azalis" to "M4 8l6 6 4-4 6 7M14.500 17H20v-5.500",
    "saat" to "M3.5 12a8.5 8.5 0 1 0 17 0a8.5 8.5 0 1 0 -17 0zM12 7.500V12l3 2",
    "roket" to "M5 15c-1 1-1.500 4-1.500 4s3-.5 4-1.500M9 15l-3-3c1.500-5 5.500-8.500 13-8.500C19 11 15.500 15 10.500 16.500zM13.500 9.500h.01",
    "onay" to "M3.5 12a8.5 8.5 0 1 0 17 0a8.5 8.5 0 1 0 -17 0zM8.500 12.300l2.400 2.400 4.700-5",
    "ileri" to "M9.500 5L16 12l-6.500 7",
    "seri" to "M5.7 8.5h12.6a2.2 2.2 0 0 1 2.2 2.2v7.6a2.2 2.2 0 0 1 -2.2 2.2h-12.6a2.2 2.2 0 0 1 -2.2 -2.2v-7.6a2.2 2.2 0 0 1 2.2 -2.2zM6 5.500h12M8 2.700h8M10.500 12l4 2.500-4 2.500z",
    "para" to "M5.2 6h13.6a2.2 2.2 0 0 1 2.2 2.2v7.6a2.2 2.2 0 0 1 -2.2 2.2h-13.6a2.2 2.2 0 0 1 -2.2 -2.2v-7.6a2.2 2.2 0 0 1 2.2 -2.2zM9.3 12a2.7 2.7 0 1 0 5.4 0a2.7 2.7 0 1 0 -5.4 0zM6.300 9.300h.01M17.700 14.700h.01",
    "grafik" to "M4 4v14.500a1.500 1.500 0 0 0 1.500 1.500H20M8 15l3.500-4.500 3 2.500L20 7",
    "yildiz" to "M12 4l1.800 5.200L19 11l-5.200 1.800L12 18l-1.800-5.200L5 11l5.200-1.800zM19 16.500v4M17 18.500h4",
    "zil" to "M6.500 10a5.500 5.500 0 0 1 11 0c0 4.500 2 6 2 6h-15s2-1.500 2-6zM10 19a2.200 2.200 0 0 0 4 0",
    "takvim" to "M6 5h12a2.5 2.5 0 0 1 2.5 2.5v10.5a2.5 2.5 0 0 1 -2.5 2.5h-12a2.5 2.5 0 0 1 -2.5 -2.5v-10.5a2.5 2.5 0 0 1 2.5 -2.5zM3.500 10h17M8 3v4M16 3v4",
    "liste" to "M5.3 4.5h13.4a1.8 1.8 0 0 1 1.8 1.8v2.4a1.8 1.8 0 0 1 -1.8 1.8h-13.4a1.8 1.8 0 0 1 -1.8 -1.8v-2.4a1.8 1.8 0 0 1 1.8 -1.8zM5.3 13.5h13.4a1.8 1.8 0 0 1 1.8 1.8v2.4a1.8 1.8 0 0 1 -1.8 1.8h-13.4a1.8 1.8 0 0 1 -1.8 -1.8v-2.4a1.8 1.8 0 0 1 1.8 -1.8zM7 7.500h.01M7 16.500h.01",
    "oynat" to "M3.5 12a8.5 8.5 0 1 0 17 0a8.5 8.5 0 1 0 -17 0zM10.300 9l4.700 3-4.700 3z",
    "kilit" to "M7 10.5h10a2.5 2.5 0 0 1 2.5 2.5v5a2.5 2.5 0 0 1 -2.5 2.5h-10a2.5 2.5 0 0 1 -2.5 -2.5v-5a2.5 2.5 0 0 1 2.5 -2.5zM8 10.500V8a4 4 0 0 1 8 0v2.500M12 14.500v2",
    "geri" to "M14.500 5L8 12l6.500 7",
    "cop" to "M4.5 7h15M9.500 7V4.500h5V7M6.500 7l1 13h9l1-13M10 11v5.500M14 11v5.500",
    "gonder" to "M4 12l16-7.500-5 15.500-3.500-6.500zM11.500 13.500L20 4.500",
    "kapat" to "M6 6l12 12M18 6L6 18",
    "resim" to "M6 4.500h12a2.500 2.500 0 0 1 2.500 2.500v10a2.500 2.500 0 0 1-2.500 2.500h-12a2.500 2.500 0 0 1-2.500-2.500v-10a2.500 2.500 0 0 1 2.500-2.500zM4 16.500l5-5 4 4 2.500-2.500 5 4.500M15 9h.010",
)
private val bellek = HashMap<String, ImageVector>()
fun ikon(ad: String): ImageVector = bellek.getOrPut(ad) {
    ImageVector.Builder(ad, 24.dp, 24.dp, 24f, 24f)
        .addPath(addPathNodes(CIZIM[ad] ?: CIZIM.getValue("video")), stroke = SolidColor(Color.Black), strokeLineWidth = 1.75f, strokeLineCap = StrokeCap.Round, strokeLineJoin = StrokeJoin.Round)
        .build()
}
