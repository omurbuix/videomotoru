<?php
// Yorum kutusu: yorumları çeker, türüne ayırır, cevap taslağı hazırlar. Otomatik cevap ayrıca açılmadıkça kullanıcı onaylamadan cevap gitmez.
declare(strict_types=1);

const YORUM_TUR = ['soru' => 'Soru', 'istek' => 'Yeni bölüm isteği', 'ovgu' => 'Övgü', 'elestiri' => 'Eleştiri', 'diger' => 'Diğer', 'spam' => 'Şüpheli'];
const YORUM_GUNLUK = 100; // Cevap başına YouTube kotası yüksek, diğer sayılar aksamasın.
// Satırlar dillerde aynı sıradadır: ekranda cevabın Türkçe anlamı da böyle gösterilir.
const YORUM_SABLON = [
    'tr' => ['ovgu' => "Çok teşekkürler {ad}! Beğenmene sevindik ❤️\nNe güzel yazmışsın {ad}, teşekkür ederiz!\nTeşekkürler {ad}! Yeni bölümlerde görüşürüz 😊", 'istek' => "Teşekkürler {ad}! {yeni}\nİlgin için teşekkürler {ad}! {yeni}", 'elestiri' => 'Geri bildirimin için teşekkürler {ad}, not aldık.', 'soru' => '', 'diger' => 'Yorumun için teşekkürler {ad}!'],
    'en' => ['ovgu' => "Thank you so much {ad}! We're glad you liked it ❤️\nWhat a lovely comment {ad}, thank you!\nThank you {ad}! See you in the next episodes 😊", 'istek' => "Thank you {ad}! {yeni}\nThanks for your interest {ad}! {yeni}", 'elestiri' => 'Thanks for your feedback {ad}, we have noted it.', 'soru' => '', 'diger' => 'Thanks for your comment {ad}!'],
    'es' => ['ovgu' => "¡Muchas gracias {ad}! Nos alegra que te haya gustado ❤️\n¡Qué comentario tan bonito {ad}, gracias!\n¡Gracias {ad}! Nos vemos en los próximos episodios 😊", 'istek' => "¡Gracias {ad}! {yeni}\n¡Gracias por tu interés {ad}! {yeni}", 'elestiri' => 'Gracias por tu opinión {ad}, la tendremos en cuenta.', 'soru' => '', 'diger' => '¡Gracias por tu comentario {ad}!'],
    'pt' => ['ovgu' => "Muito obrigado {ad}! Ficamos felizes que você gostou ❤️\nQue comentário lindo {ad}, obrigado!\nObrigado {ad}! Até os próximos episódios 😊", 'istek' => "Obrigado {ad}! {yeni}\nObrigado pelo interesse {ad}! {yeni}", 'elestiri' => 'Obrigado pela sua opinião {ad}, vamos levar em conta.', 'soru' => '', 'diger' => 'Obrigado pelo seu comentário {ad}!'],
    'de' => ['ovgu' => "Vielen Dank {ad}! Schön, dass es dir gefallen hat ❤️\nWas für ein netter Kommentar {ad}, danke!\nDanke {ad}! Bis zu den nächsten Folgen 😊", 'istek' => "Danke {ad}! {yeni}\nDanke für dein Interesse {ad}! {yeni}", 'elestiri' => 'Danke für dein Feedback {ad}, wir haben es notiert.', 'soru' => '', 'diger' => 'Danke für deinen Kommentar {ad}!'],
    'fr' => ['ovgu' => "Merci beaucoup {ad} ! Ravis que ça t'ait plu ❤️\nQuel joli commentaire {ad}, merci !\nMerci {ad} ! À bientôt pour les prochains épisodes 😊", 'istek' => "Merci {ad} ! {yeni}\nMerci pour ton intérêt {ad} ! {yeni}", 'elestiri' => 'Merci pour ton retour {ad}, nous en prenons note.', 'soru' => '', 'diger' => 'Merci pour ton commentaire {ad} !'],
    'ru' => ['ovgu' => "Большое спасибо {ad}! Рады, что вам понравилось ❤️\nКакой приятный комментарий {ad}, спасибо!\nСпасибо {ad}! До встречи в новых сериях 😊", 'istek' => "Спасибо {ad}! {yeni}\nСпасибо за интерес {ad}! {yeni}", 'elestiri' => 'Спасибо за отзыв {ad}, мы это учтём.', 'soru' => '', 'diger' => 'Спасибо за комментарий {ad}!'],
    'ar' => ['ovgu' => "شكرًا جزيلًا {ad}! سعداء أنه أعجبك ❤️\nيا له من تعليق جميل {ad}، شكرًا لك!\nشكرًا {ad}! نراك في الحلقات القادمة 😊", 'istek' => "شكرًا {ad}! {yeni}\nشكرًا لاهتمامك {ad}! {yeni}", 'elestiri' => 'شكرًا على ملاحظتك {ad}، لقد دوّناها.', 'soru' => '', 'diger' => 'شكرًا على تعليقك {ad}!'],
];
const YENI_CUMLE = ['tr' => 'Yeni bölümler için takipte kal.', 'en' => 'Stay tuned for new episodes.', 'es' => 'Sigue atento a los nuevos episodios.', 'pt' => 'Fique de olho nos novos episódios.', 'de' => 'Bleib dran für neue Folgen.', 'fr' => 'Reste à l\'écoute pour les nouveaux épisodes.', 'ru' => 'Следите за новыми сериями.', 'ar' => 'ترقّب الحلقات الجديدة.'];
const DILLER = ['tr' => 'Türkçe', 'en' => 'İngilizce', 'es' => 'İspanyolca', 'pt' => 'Portekizce', 'de' => 'Almanca', 'fr' => 'Fransızca', 'ru' => 'Rusça', 'ar' => 'Arapça', 'diger' => 'Başka dil'];

/** Yorumun dili. Yalnızca emoji gibi belirsiz yorumlarda boş döner. */
function yorum_dili(string $m): string
{
    $m = mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], preg_replace('~https?://\S+|@\S+~u', ' ', $m)));
    if (preg_match('/\p{Arabic}/u', $m)) return preg_match('/[پچژگٹڈہے]/u', $m) ? 'diger' : 'ar';
    if (preg_match('/\p{Cyrillic}/u', $m)) return preg_match('/[іїєґўјљњћђ]/u', $m) ? 'diger' : 'ru';
    if (!preg_match('/\p{Latin}/u', $m)) return preg_match('/\p{L}/u', $m) ? 'diger' : '';
    // Büyük harfle yazılmış İngilizce "I" yukarıda ı olur; sözcükler bu yüzden noktalı biçime çevrilip aranır.
    preg_match_all('/\p{L}+/u', $m, $s);
    $soz = array_map(fn($x) => str_replace('ı', 'i', $x), $s[0]);
    $kume = [
        'tr' => 'bir bu ve cok çok için icin ne zaman nasil nasıl neden var yok ama gibi daha guzel güzel harika süper bölüm bolum teşekkürler tesekkurler tesekkur teşekkür ederim ederiz filmi filmler filminiz izledim izledik sağlık saglik elinize eline devami devamı gelsin kaç kac yaş yeni lütfen lutfen bayildim bayıldım mükemmel mukemmel sevdim çocuk cocuk kizim kızım oğlum abi abla hocam kanka mi mu ben sen biz siz ile de da ki en iyi',
        'en' => 'the a is are this that and you your i it so very much love loved story sweet nice good great beautiful amazing awesome wonderful cute movie what when where how why who please more next episode thank thanks from my me we of to in for best wow really like was watching with not lovely fantastic perfect excellent brilliant touching heartwarming heart films ending acting well done bless god congratulations congrats enjoyed beautifully tears cry cried crying their they he she his her',
        'es' => 'el la los las un una es que muy me encanta gusta gracias hermoso hermosa historia película pelicula por para como cuando donde más mas bonito bonita lindo linda excelente hola con del buena bueno siguiente capítulo capitulo',
        'pt' => 'o os as um uma é muito obrigado obrigada adorei amei filme história historia lindo linda não nao você voce que por para como quando mais bom boa próximo proximo episódio parabéns parabens com do da',
        'de' => 'der die das schöner schöne schönes toller tolle tolles ein eine ist und sehr schön schon danke ich liebe geschichte wann wo wie warum mehr bitte nicht gut toll nächste folge mit für von auf',
        'fr' => 'le la les un une est et très tres merci beau belle histoire quand où comment pourquoi plus je adore j aime c pour avec dans pas bon magnifique prochain épisode',
        'diger' => 'yang dan ini bagus sangat aku saya tidak il di che bello bella grazie molto nie jest bardzo het een niet mooi och är inte',
    ];
    $puan = array_map(fn($k) => count(array_filter($soz, fn($x) => in_array($x, explode(' ', $k), true))), $kume);
    if (preg_match('/[ğş]|\p{L}ı(?!\s)\p{L}*[ğşçöü]/u', $m)) $puan['tr'] += 3;
    if (preg_match('/[ñ¿¡]/u', $m)) $puan['es'] += 3;
    if (preg_match('/[ãõ]/u', $m)) $puan['pt'] += 3;
    if (preg_match('/ß/u', $m)) $puan['de'] += 3;
    if (preg_match('/[èêàùœ]/u', $m)) $puan['fr'] += 2;
    arsort($puan);
    $ilk = array_key_first($puan);
    // İki dil başa başsa tahmin edilmez, filmin dili kullanılır.
    return $puan[$ilk] > 0 && count(array_keys($puan, $puan[$ilk], true)) === 1 ? $ilk : '';
}

function yorum_turu(string $m): string
{
    $m = mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $m));
    $var = fn(string $d) => (bool)preg_match("/$d/iu", $m);
    return match (true) {
        $var('https?:\/\/|www\.|t\.me|whatsapp|bedava (?:para|abone)|abone (?:satışı|kasma)') => 'spam',
        $var('kötü|berbat|sıkıcı|beğenmedim|saçma|rezalet|ses(?:i|ler)? (?:çok )?(?:az|kısık|kötü)|çok fazla reklam|\b(?:boring|terrible|awful|horrible|worst|(?<!not )bad (?:video|film|movie|sound|quality)|too (?:many ads|quiet|loud)|can.?t hear)\b') => 'elestiri',
        $var('(?:yeni|sonraki|diğer|2\.?|ikinci|devam) ?(?:ı|i)? ?(?:bölüm|video)|devamı|bekliyoru[mz]|gelsin|çekin|(?:next|new|more) (?:episodes?|parts?|videos?|films?|movies?)|part (?:2|two)|(?:waiting|waitıng) for|(?:próximo|nuevo|siguiente|próximo) (?:capítulo|episodio|episódio)|nächste folge|prochain épisode|следующ|новая серия') => 'istek',
        $var('\?|ne zaman|nasıl|nerede|nereden|neden|niye|hangi|kaç |kim ') => 'soru',
        $var('harika|super|süper|güzel|guzel|tesekkur|mükemmel|bayıldı|teşekkür|efsane|çok iyi|sevdi|seviyoru|başarılı|bravo|eline sağlık|elinize sağlık|\b(?:love[ds]?|lovely|nıce|nice|great|good|beautıful|beautiful|amazıng|amazing|awesome|wonderful|perfect|sweet|cute|best|fantastıc|fantastic|excellent|thanks?|thank you|gracias|encanta|hermos[oa]|lind[oa]|bonit[oa]|excelente|obrigad[oa]|amei|adorei|parabéns|danke|schön|toll|merci|magnifique|adore|belle|bravo)\b|спасибо|отлично|супер|красив|شكر|جميل|رائع|[❤♥😍👏🥰👍🔥💕😘😊💖💗🙏]') => 'ovgu',
        default => 'diger',
    };
}
/** Kanalın yorumlarını çeker. Yorumları kapalı kanal hata sayılmaz. */
function yt_yorum_al(array $k, int $yas = 3000, bool $hizli = false): void
{
    if ($k['yt_id'] === '' || ($k['yorum_zaman'] && strtotime($k['yorum_zaman']) > time() - $yas)) return;
    sorgu('UPDATE kanallar SET yorum_zaman=? WHERE id=?', [date('Y-m-d H:i:s'), $k['id']]);
    $film = [];
    foreach (sorgu("SELECT id, link FROM videolar WHERE kanal_id=? AND link<>''", [$k['id']]) as $v) $film[yt_video_id($v['link'])] = $v['id'];
    $ilk = !$k['yorum_zaman'];
    $ek = $hizli ? 0 : 20;
    try {
        for ($sayfa = '', $i = 0; $i < ($ilk ? 5 : ($hizli ? 1 : 3)); $i++) {
            $j = yt_istek('commentThreads', ['part' => 'snippet,replies', 'allThreadsRelatedToChannelId' => $k['yt_id'], 'order' => 'time', 'maxResults' => $hizli ? 30 : 100, 'textFormat' => 'plainText'] + ($sayfa ? ['pageToken' => $sayfa] : []), true);
            $yeni = 0;
            foreach ($j['items'] ?? [] as $o) {
                $s = $o['snippet']['topLevelComment']['snippet'] ?? null;
                $id = $o['snippet']['topLevelComment']['id'] ?? '';
                if (!$s || $id === '' || empty($s['videoId'])) continue;
                $ben = ($s['authorChannelId']['value'] ?? '') === $k['yt_id'];
                $cevaplar = $o['replies']['comments'] ?? [];
                $toplam = (int)($o['snippet']['totalReplyCount'] ?? 0);
                if (!$ben && $toplam > count($cevaplar) && $ek-- > 0) $cevaplar = yt_istek('comments', ['part' => 'snippet', 'parentId' => $id, 'maxResults' => 100, 'textFormat' => 'plainText']);
                $cevap = '';
                foreach ($cevaplar as $c) if (($c['snippet']['authorChannelId']['value'] ?? '') === $k['yt_id']) { $cevap = $c['snippet']['textOriginal'] ?? $c['snippet']['textDisplay'] ?? ' '; break; }
                $m = mb_substr($s['textOriginal'] ?? $s['textDisplay'] ?? '', 0, 5000);
                $resim = (string)($s['authorProfileImageUrl'] ?? '');
                $yeni += sorgu('INSERT INTO yorumlar (kanal_id,yt,video_yt,video_id,yazar,resim,metin,zaman,begeni,tur,cevaplandi,cevap,alindi) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE yazar=VALUES(yazar), metin=VALUES(metin), begeni=VALUES(begeni), tur=VALUES(tur), cevaplandi=GREATEST(cevaplandi,VALUES(cevaplandi)), cevap=IF(VALUES(cevap)<>\'\',VALUES(cevap),cevap), alindi=VALUES(alindi)',
                    [$k['id'], $id, $s['videoId'], $film[$s['videoId']] ?? null, mb_substr(ltrim((string)($s['authorDisplayName'] ?? ''), '@'), 0, 100), preg_match('~^https://[\w.\-]+\.(ggpht|googleusercontent)\.com/~', $resim) ? $resim : '', $m, date('Y-m-d H:i:s', strtotime($s['publishedAt'])), (int)($s['likeCount'] ?? 0), yorum_turu($m), $ben || $cevap !== '' ? 1 : 0, mb_substr($cevap, 0, 5000), date('Y-m-d H:i:s')])->rowCount() === 1 ? 1 : 0;
            }
            $sayfa = $j['nextPageToken'] ?? '';
            if ($sayfa === '' || (!$ilk && !$yeni)) break;
        }
        $n = (int)deger("SELECT COUNT(*) FROM yorumlar WHERE kanal_id=? AND cevaplandi=0 AND gizli=0 AND tur='soru' AND zaman > ?", [$k['id'], date('Y-m-d H:i:s', time() - 86400)]);
        if ($n >= 3) bildir($k['kullanici_id'], 'yorum-' . $k['id'] . '-' . date('Y-m-d'), "{$k['ad']}: $n soru cevap bekliyor", 'Son 24 saatte gelen soruları panelden cevaplayabilirsin.', 'index.php?s=yorumlar&tur=soru');
    } catch (Hata $e) { error_log("Yorum {$k['id']}: " . $e->getMessage()); }
}
/** YouTube kuralı: tazelenmeyen yorum 30 günden uzun saklanmaz. */
function yorum_temizle(): void { sorgu('DELETE FROM yorumlar WHERE alindi < ?', [date('Y-m-d H:i:s', time() - 86400 * 29)]); }

/* ---------- Taslak ---------- */

function sablonlar(int $kid): array
{
    $l = YORUM_SABLON;
    foreach (sorgu('SELECT tur, metin FROM yorum_sablon WHERE kullanici_id=?', [$kid]) as $s) {
        // Eski kayıtlarda dil yoktur, onlar Türkçedir.
        [$dil, $tur] = str_contains($s['tur'], '_') ? explode('_', $s['tur'], 2) : ['tr', $s['tur']];
        if (isset($l[$dil][$tur])) $l[$dil][$tur] = $s['metin'];
    }
    return $l;
}
/** Kanalın takvimdeki sıradaki filmine göre gerçek bir cümle; tarih yoksa tarih sözü verilmez. */
function yeni_bolum_cumlesi(int $kanal, string $dil = 'tr'): string
{
    static $l = [];
    $l[$kanal] ??= (string)deger("SELECT MIN(yayin_tarihi) FROM videolar WHERE kanal_id=? AND durum='hazir' AND yayin_tarihi>=?", [$kanal, date('Y-m-d')]);
    $t = $l[$kanal] !== '' ? strtotime($l[$kanal]) : 0;
    if ($t && $dil === 'tr') return 'Yeni bölüm ' . date('j', $t) . ' ' . AYLAR[(int)date('n', $t) - 1] . ' günü geliyor.';
    if ($t && $dil === 'en') return 'The next episode is coming on ' . date('F j', $t) . '.';
    return YENI_CUMLE[$dil] ?? YENI_CUMLE['en'];
}
/** Seslenmeye uygun ad: rakamlı ya da birleşik kullanıcı adları kullanılmaz. */
function seslenme_adi(string $ad): string
{
    $ad = trim($ad);
    if ($ad === '' || preg_match('/[\d_.]/', $ad) || (!preg_match('/\s/u', $ad) && mb_strlen($ad) > 10)) return '';
    $ilk = preg_split('/[\s\-]+/u', $ad)[0];
    return mb_strlen($ilk) < 2 ? '' : harf($ilk) . mb_substr($ilk, 1);
}
/** Cevap taslağı ve Türkçe anlamı: [metin, anlam, dil] */
function yorum_taslagi(array $y, array $sablon, string $varsayilan, string $uslup = 'samimi', int $tuz = 0): array
{
    if (($dil = yorum_dili($y['metin'])) === '') { $f = yorum_dili((string)($y['film'] ?? '')); $dil = $f !== '' && $f !== 'diger' ? $f : $varsayilan; }
    if ($y['taslak'] !== '') return [$y['taslak'], '', $dil];
    $yaz = $dil === 'diger' ? 'en' : $dil; // Tanımadığımız dilde İngilizce cevap verilir.
    $sat = fn(string $x) => array_values(array_filter(array_map('trim', explode("\n", $x))));
    $s = $sat($sablon[$yaz][$y['tur']] ?? '');
    // Kullanıcı kendi övgü cevaplarını yazmadıysa seçtiği üslupla kurulur.
    if ($y['tur'] === 'ovgu' && $s === $sat(YORUM_SABLON[$yaz]['ovgu'])) {
        $ad = seslenme_adi($y['yazar']);
        $kur = function (string $d) use ($y, $uslup, $tuz, $ad): string { $m = uslup_cevabi($uslup, $d, $y, $tuz); return trim($ad === '' ? preg_replace('/ ?\{ad\}/u', '', $m) : str_replace('{ad}', $ad, $m)); };
        return [$kur($yaz), $yaz !== 'tr' ? $kur('tr') : '', $dil];
    }
    if (!$s) return ['', '', $dil];
    // Aynı cevap peş peşe gitmesin diye satırlar yoruma göre dağıtılır.
    $i = crc32($y['yt'] . ($tuz ?: '')) % count($s);
    $ad = seslenme_adi($y['yazar']);
    $doldur = fn(string $m, string $d) => trim(strtr($ad === '' ? preg_replace('/\s*\{ad\}/u', '', $m) : $m, ['{ad}' => $ad, '{film}' => $y['film'] ?? '', '{yeni}' => yeni_bolum_cumlesi((int)$y['kanal_id'], $d)]));
    // Kullanıcı satırları değiştirdiyse Türkçe karşılığı bilinmez, yanlış anlam gösterilmez.
    $asil = $sat(YORUM_SABLON[$yaz][$y['tur']]);
    $tr = $sat(YORUM_SABLON['tr'][$y['tur']]);
    return [$doldur($s[$i], $yaz), $yaz !== 'tr' && $s === $asil && isset($tr[$i]) ? $doldur($tr[$i], 'tr') : '', $dil];
}
function yorumum(int $id): array { return satir('SELECT y.*, k.yt_yetki, k.yt_kapsam, k.ad kanal_ad FROM yorumlar y JOIN kanallar k ON k.id=y.kanal_id WHERE y.id=? AND k.id IN (' . yorum_kanallari(ben()['id']) . ')', [$id]) ?? throw new Hata('Yorum bulunamadı.'); }

function i_yorum_cevap(): never
{
    $y = yorumum((int)($_POST['id'] ?? 0));
    $m = metin('metin', 5000, true, 'Cevap');
    if ($y['yt_yetki'] === '') throw new Hata('Panelden cevaplamak için önce kanalın YouTube hesabını bağla.');
    if ($y['yt_kapsam'] < 2) throw new Hata('Cevap yazmak için yeni bir izin gerekiyor. Kanalın bağlantısını kaldırıp yeniden bağla.');
    yorum_yolla($y, $m, false);
    json(['tamam' => true]);
}
function i_yorum_gec(): never { $y = yorumum((int)($_POST['id'] ?? 0)); sorgu('UPDATE yorumlar SET gizli=1 WHERE id=?', [$y['id']]); json(['tamam' => true]); }
function i_yorum_sablon(): never
{
    sorgu('DELETE FROM yorum_sablon WHERE kullanici_id=?', [ben()['id']]);
    foreach (['tr', 'en'] as $d) foreach (['ovgu', 'istek', 'elestiri', 'soru', 'diger'] as $t)
        if (($m = metin("s_{$d}_$t", 2000)) !== YORUM_SABLON[$d][$t] && !($t === 'ovgu' && $m === '')) sorgu('INSERT INTO yorum_sablon (kullanici_id,tur,metin) VALUES (?,?,?)', [ben()['id'], "{$d}_$t", $m]);
    git('index.php?s=yorumlar', 'Hazır cevapların kaydedildi.');
}

/* ---------- Yapay zekâ (isteğe bağlı) ---------- */

function yz_acik(): bool { return sistem('yz_anahtar') !== ''; }
function i_yz_ayar(): never
{
    if (isset($_POST['kapat'])) { sistem_yaz('yz_anahtar', ''); git('index.php?s=kullanicilar', 'Yapay zekâ kapatıldı.'); }
    $a = metin('yz_anahtar', 250, true, 'Anahtar');
    if (!preg_match('/^sk-ant-[\w\-]{20,}$/', $a)) throw new Hata('Bu bir Claude API anahtarına benzemiyor. sk-ant- ile başlamalı.');
    yz_sor($a, 'Yalnızca tamam yaz.', 'Deneme', 10);
    sistem_yaz('yz_anahtar', sir_kapat($a));
    git('index.php?s=kullanicilar', 'Yapay zekâ çalışıyor. Yorumlar sayfasında "Yapay zekâyla hazırla" düğmesi çıktı.');
}
function yz_sor(string $anahtar, string $gorev, string $mesaj, int $en): string
{
    [$d, $j] = google('POST', ayar('yz_api') ?: 'https://api.anthropic.com/v1/messages', ['x-api-key: ' . $anahtar, 'anthropic-version: 2023-06-01', 'Content-Type: application/json'],
        json_encode(['model' => 'claude-haiku-5-5', 'max_tokens' => $en, 'system' => $gorev, 'messages' => [['role' => 'user', 'content' => $mesaj]]], JSON_UNESCAPED_UNICODE));
    if ($d !== 200) throw new Hata(match (true) { $d === 401 => 'Yapay zekâ anahtarı kabul edilmedi.', $d === 429 => 'Yapay zekâ şu an yoğun, biraz sonra dene.', str_contains($j['error']['message'] ?? '', 'credit') => 'Yapay zekâ hesabında bakiye kalmamış.', default => "Yapay zekâ cevap vermedi ($d)." });
    foreach ($j['content'] ?? [] as $c) if (($c['type'] ?? '') === 'text') return $c['text'];
    throw new Hata('Yapay zekâ boş cevap verdi.');
}
function i_yorum_yz(): never
{
    if (!yz_acik()) throw new Hata('Yapay zekâ kurulu değil.');
    $idler = array_slice(array_map('intval', explode(',', metin('idler', 400))), 0, 15);
    $anahtar = 'yz' . ben()['id'];
    if (deger("SELECT COUNT(*) FROM denemeler WHERE ip=? AND tur='yz' AND zaman > NOW() - INTERVAL 1 DAY", [$anahtar]) >= 30) throw new Hata('Bugünkü yapay zekâ hakkın doldu.');
    sorgu("INSERT INTO denemeler (ip,tur) VALUES (?,'yz')", [$anahtar]);
    $l = [];
    foreach ($idler as $id) {
        $y = yorumum($id);
        if ($y['tur'] === 'spam' || $y['cevaplandi']) continue;
        $l[] = $y + ['film' => (string)deger('SELECT baslik FROM videolar WHERE id=?', [$y['video_id']])];
    }
    if (!$l) throw new Hata('Cevap hazırlanacak yorum yok.');
    $u = ben();
    session_write_close();
    $son = array_filter(yz_cevaplar($l, $u, false), 'strlen');
    foreach ($son as $id => $t) sorgu('UPDATE yorumlar SET taslak=? WHERE id=?', [$t, $id]);
    if (!$son) throw new Hata('Yapay zekânın cevabı okunamadı, tekrar dene.');
    json(['tamam' => true, 'taslak' => $son]);
}

/* ---------- Ekran ---------- */

function bekleyen_yorum(int $kid): int { return (int)deger("SELECT COUNT(*) FROM yorumlar y JOIN kanallar k ON k.id=y.kanal_id WHERE k.id IN (" . yorum_kanallari($kid) . ") AND y.cevaplandi=0 AND y.gizli=0 AND y.tur<>'spam'"); }
function once(string $z): string
{
    $s = time() - strtotime($z);
    return match (true) { $s < 3600 => max(1, intdiv($s, 60)) . ' dakika önce', $s < 86400 => intdiv($s, 3600) . ' saat önce', $s < 86400 * 30 => intdiv($s, 86400) . ' gün önce', default => date('d.m.Y', strtotime($z)) };
}
function s_yorumlar(): void
{
    $kid = ben()['id'];
    $tur = is_string($_GET['tur'] ?? null) ? $_GET['tur'] : '';
    $kanal = (int)($_GET['kanal'] ?? 0);
    $kanallar = sorgu('SELECT * FROM kanallar WHERE id IN (' . yorum_kanallari($kid) . ') ORDER BY ad')->fetchAll();
    $sart = 'k.id IN (' . yorum_kanallari($kid) . ')' . ($kanal ? ' AND k.id=' . $kanal : '');
    $say = ['' => 0];
    foreach (sorgu("SELECT y.tur, COUNT(*) n FROM yorumlar y JOIN kanallar k ON k.id=y.kanal_id WHERE $sart AND y.cevaplandi=0 AND y.gizli=0 GROUP BY y.tur") as $r) { $say[$r['tur']] = $r['n']; if ($r['tur'] !== 'spam') $say[''] += $r['n']; }
    $ek = $tur === 'cevaplanan' ? "y.cevaplandi=1 AND y.cevap<>''" : 'y.cevaplandi=0 AND y.gizli=0 AND ' . (isset(YORUM_TUR[$tur]) ? "y.tur='$tur'" : "y.tur<>'spam'");
    $l = sorgu("SELECT y.*, k.ad kanal_ad, k.yt_yetki, k.yt_kapsam, v.baslik film, v.kapak, v.link FROM yorumlar y JOIN kanallar k ON k.id=y.kanal_id LEFT JOIN videolar v ON v.id=y.video_id WHERE $sart AND $ek ORDER BY y.zaman DESC LIMIT 40")->fetchAll();
    $sablon = sablonlar($kid);
    // Yalnızca emoji olan yoruma, kanaldaki çoğunluğun dilinde cevap verilir.
    $dilSay = array_count_values(array_filter(array_map(fn($y) => yorum_dili($y['metin']), $l), fn($d) => $d !== '' && $d !== 'diger'));
    arsort($dilSay);
    $varsayilan = array_key_first($dilSay) ?? 'tr';
    $url = fn(string $t) => 'index.php?s=yorumlar' . ($t ? "&tur=$t" : '') . ($kanal ? "&kanal=$kanal" : '');
    $bagli = array_filter($l, fn($y) => $y['yt_yetki'] !== '' && $y['yt_kapsam'] >= 2);
    ust('Yorumlar', 'yorumlar', true); ?>
<div class="baslik"><div><h1>Yorumlar</h1><p class="soluk"><?= $say[''] ? sayi($say['']) . ' yorum cevap bekliyor' : 'Cevap bekleyen yorum yok' ?></p></div><div class="dugmeler">
  <?php if (count($kanallar) > 1): ?><select id="y-kanal" aria-label="Kanal"><option value="index.php?s=yorumlar">Bütün kanallar</option><?php foreach ($kanallar as $k): ?><option value="index.php?s=yorumlar&kanal=<?= $k['id'] ?>" <?= $k['id'] === $kanal ? 'selected' : '' ?>><?= h($k['ad']) ?></option><?php endforeach ?></select><?php endif ?>
  <button data-ac="d-sablon"><?= ikon('kalem') ?>Hazır cevaplar</button><button data-ac="d-oto-yorum" class="oto-d<?= ben()['y_oto'] ? ' acik' : '' ?>"><i></i><?= ben()['y_oto'] ? 'Otomatik cevap: ' . OTO_SURE[ben()['y_sure']] : 'Otomatik cevap: kapalı' ?></button><?php if (yz_acik() && $l && $tur !== 'cevaplanan'): ?><button class="ana" id="y-yz"><?= ikon('yildiz') ?>Yapay zekâyla hazırla</button><?php endif ?></div></div>
<nav class="sekme" aria-label="Yorum türü"><?php foreach (['' => 'Cevap bekleyen'] + YORUM_TUR + ['cevaplanan' => 'Cevaplanan'] as $t => $ad): if ($t !== '' && $t !== 'cevaplanan' && empty($say[$t])) continue; ?><a href="<?= $url($t) ?>" <?= $t === $tur ? 'aria-current="page"' : '' ?>><?= $ad ?><?php if (!empty($say[$t])): ?> <small><?= $say[$t] ?></small><?php endif ?></a><?php endforeach ?></nav>
<?php if ($l && !$bagli && $tur !== 'cevaplanan'): ?><?php $bagsiz = array_values(array_filter($kanallar, fn($x) => ($x['yt_yetki'] === '' || $x['yt_kapsam'] < 2) && (!$kanal || $x['id'] === $kanal))); ?><div class="bildirim b-bilgi y-bagla"><p><b>Cevapları buradan tek tuşla gönder.</b> Bunun için YouTube hesabını bir kere bağlaman yeterli. O zamana kadar cevabı kopyalayıp YouTube'da yapıştırabilirsin.</p><?php if (!yt_gonderim_acik()): ?><?php if (ben()['yonetici']): ?><a class="dugme ana" href="index.php?s=yardim-gonder">Resimli anlatımla kur</a><?php endif ?><?php elseif ($bagsiz): ?><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $bagsiz[0]['id'] ?>"><button class="ana" name="islem" value="yt_bagla"><?= h($bagsiz[0]['ad']) ?> kanalını bağla</button></form><?php endif ?></div><?php endif ?>
<?php if (!$l): ?><div class="panel bos"><?= ikon('yorum') ?><h2><?= $tur === 'cevaplanan' ? 'Henüz cevap yok' : 'Hepsi tamam' ?></h2><p class="soluk">Yeni yorumlar en geç <?= yorum_dusme($kid) ?> dakikada buraya düşer. Çocuklara özel videolarda YouTube yorumları kapatır.</p></div>
<?php else: ?>
<?php if ($bagli && $tur !== 'cevaplanan'): ?><div class="y-toplu"><label class="onay"><input type="checkbox" id="y-hepsi"> Cevabı dolu olanları seç</label><button class="ana" id="y-gonder" disabled>Seçilenleri gönder</button><span id="y-bilgi" class="soluk" role="status"></span></div><?php endif ?>
<ul class="yorumlar"><?php foreach ($l as $y): $b = $y['yt_yetki'] !== '' && $y['yt_kapsam'] >= 2; [$t, $anlam, $dil] = $y['cevaplandi'] ? ['', '', yorum_dili($y['metin'])] : yorum_taslagi($y, $sablon, $varsayilan, ben()['y_uslup']); $yt = 'https://www.youtube.com/watch?v=' . rawurlencode($y['video_yt']) . '&lc=' . rawurlencode($y['yt']); ?>
<li class="panel" data-yorum="<?= $y['id'] ?>"><?= avatar(['ad' => $y['yazar'] ?: '?', 'id' => crc32($y['yazar']) % 360, 'yt_resim' => $y['resim']]) ?>
  <div class="y-orta"><p class="y-ust"><b><?= h($y['yazar']) ?></b><small class="soluk"><?= once($y['zaman']) ?><?= $y['begeni'] ? ', ' . $y['begeni'] . ' beğeni' : '' ?></small><span class="y-tur <?= $y['tur'] ?>"><?= YORUM_TUR[$y['tur']] ?? '' ?></span><?php if ($dil !== 'tr' && $dil !== '' && yorum_dili($y['metin']) !== ''): ?><span class="y-tur"><?= DILLER[$dil] ?></span><a class="soluk y-cevir" href="https://translate.google.com/?sl=auto&tl=tr&op=translate&text=<?= rawurlencode(mb_substr($y['metin'], 0, 1500)) ?>" target="_blank" rel="noopener">Türkçeye çevir</a><?php endif ?></p>
  <p class="y-metin" dir="auto"><?= nl2br(h($y['metin'])) ?></p>
  <?php if ($y['cevaplandi']): ?><p class="y-cevap"><b><?= $y['oto'] ? 'Otomatik cevap' : 'Senin cevabın' ?></b><?= nl2br(h($y['cevap'])) ?></p><p><a class="dugme" href="<?= h($yt) ?>" target="_blank" rel="noopener"><?= ikon('dis') ?>YouTube'da gör</a></p>
  <?php elseif ($y['tur'] === 'spam'): ?><p class="soluk">Link ya da reklam içeriyor. Cevap hazırlanmadı.</p><div class="dugmeler"><a class="dugme" href="<?= h($yt) ?>" target="_blank" rel="noopener"><?= ikon('dis') ?>YouTube'da aç</a><button type="button" data-y-gec>Geç</button></div>
  <?php else: ?><textarea rows="<?= max(2, min(7, substr_count($t, "\n") + 1 + intdiv(mb_strlen($t), 110))) ?>" maxlength="5000" aria-label="<?= h($y['yazar']) ?> için cevap" placeholder="<?= $dil === 'tr' || $dil === '' ? 'Cevabını yaz' : 'Cevabını yaz, yorum dili: ' . DILLER[$dil] ?>" dir="auto"><?= h($t) ?></textarea><?php if ($anlam !== ''): ?><p class="soluk y-anlam">Türkçesi: <?= h($anlam) ?></p><?php endif ?>
  <?php if ($b && ben()['y_oto'] && $y['oto_dene'] < 3 && in_array($y['tur'], OTO_KAPSAM[ben()['y_kapsam']][1] ?? [], true) && $y['zaman'] >= max((string)ben()['y_oto_an'], date('Y-m-d H:i:s', time() - 86400)) && oto_uygun($y) && deger('SELECT 1 FROM kanallar WHERE id=? AND kullanici_id=?', [$y['kanal_id'], $kid])): ?><p class="y-oto"><?= ikon('saat') ?>Birazdan otomatik cevaplanacak. İstemiyorsan Geç'e bas.</p><?php endif ?>
  <div class="dugmeler"><?php if ($b): ?><input type="checkbox" class="y-sec" aria-label="Toplu gönderim için seç"><button type="button" class="ana" data-y-gonder>Cevabı gönder</button><?php else: ?><button type="button" class="ana" data-y-kopya>Cevabı kopyala</button><?php endif ?><a class="dugme" href="<?= h($yt) ?>" target="_blank" rel="noopener"><?= ikon('dis') ?>YouTube'da aç</a><button type="button" data-y-gec>Geç</button><span class="hata" role="alert"></span></div><?php endif ?></div>
  <?php if ($y['film']): $u = kapak_url($y); ?><a class="y-film" href="index.php?s=video&id=<?= $y['video_id'] ?>"><span class="kare"><?= $u ? '<img src="' . h($u) . '" alt="" loading="lazy">' : ikon('video') ?></span><small><?= h($y['film']) ?></small></a><?php endif ?></li>
<?php endforeach ?></ul><?php endif ?>
<dialog id="d-sablon"><form method="post" class="form"><?= csrf() ?><div><h2>Hazır cevaplar</h2><p class="soluk">Her satır ayrı bir cevaptır, sırayla kullanılır. {ad} yorumu yazanın adı, {film} filmin adı, {yeni} takvimdeki sıradaki yayının günü olur.</p></div>
  <?php foreach (['tr' => 'Türkçe yorumlara', 'en' => 'İngilizce yorumlara'] as $d => $bas): ?><details <?= $d === 'tr' ? 'open' : '' ?>><summary><?= $bas ?></summary><div class="form"><?php foreach (['ovgu', 'istek', 'elestiri', 'soru', 'diger'] as $t): ?><label><?= YORUM_TUR[$t] ?><textarea <?= $t === 'ovgu' ? 'placeholder="Boş bırak: seçtiğin üsluba göre her seferinde farklı yazılır"' : '' ?> name="s_<?= $d ?>_<?= $t ?>" rows="<?= $t === 'ovgu' ? 3 : 2 ?>" maxlength="2000"><?= h($t === 'ovgu' && $sablon[$d][$t] === YORUM_SABLON[$d][$t] ? '' : $sablon[$d][$t]) ?></textarea><?= $t === 'soru' ? '<small>Boş bırakırsan soruları kendin cevaplarsın</small>' : '' ?></label><?php endforeach ?></div></details><?php endforeach ?>
  <p class="soluk">İspanyolca, Portekizce, Almanca, Fransızca, Rusça ve Arapça cevaplar hazır gelir. Diğer dillere İngilizce cevap hazırlanır.</p>
  <div class="dugmeler sag"><button type="button" data-kapat>Vazgeç</button><button class="ana" name="islem" value="yorum_sablon">Kaydet</button></div></form></dialog>
<?php oto_yorum_dialog() ?>
<script src="assets/yorum.js?v=<?= filemtime(KOK . '/assets/yorum.js') ?>" defer></script>
<?php alt();
}
