<?php
// Övgü yorumlarına üsluba göre cevap parçaları. Her dilde aynı sıradalar: Türkçe anlam aynı numaradan gösterilir.
declare(strict_types=1);

const USLUPLAR = ['samimi' => ['Samimi', 'Sıcak, kalpli, uzun yoruma uzun cevap', "Bu güzel sözlerin için çok teşekkür ederiz! ❤️\n\nHikâyemizin sana dokunduğunu bilmek bizim için çok değerli."], 'klasik' => ['Klasik', 'Nazik ve ölçülü, emoji yok', 'Değerli yorumunuz için teşekkür ederiz. Filmi beğenmenize çok sevindik.'], 'kisa' => ['Kısa', 'Tek cümle, hızlı', 'Çok teşekkürler, iyi ki izledin ❤️']];
const USLUP_METIN = [
    'tr' => ['samimi' => [
        ['Bu güzel sözlerin için çok teşekkür ederiz {ad}! ❤️', 'Yorumunu okurken yüzümüz güldü {ad}, çok teşekkürler! 😊', 'Ne kadar içten yazmışsın {ad}, kalpten teşekkürler! ❤️', 'İyi ki izledin, iyi ki yazdın {ad}! 🙏'],
        ['Hikâyemizin sana dokunduğunu bilmek bizim için çok değerli.', 'Her filmde geride güzel bir şey bırakmak istiyoruz, bunu hissetmen bizi çok mutlu etti.', 'Böyle yorumlar bize üretmeye devam etme gücü veriyor.', 'Bir filmin birinin gününe dokunması, bu işi yapma sebebimiz.'],
        ['Yanımızda olduğun için teşekkürler, yeni filmlerde görüşmek üzere! ❤️', 'Sıradaki hikâyemizi seninle paylaşmak için sabırsızlanıyoruz. 🎬', 'Kendine iyi bak, bir sonraki filmde buluşalım! 😊']],
        'klasik' => [['Değerli yorumunuz için teşekkür ederiz {ad}.', 'Zaman ayırıp yazdığınız için çok teşekkürler {ad}.', 'Nazik sözleriniz için teşekkür ederiz {ad}.'], ['Filmi beğenmenize çok sevindik.', 'Geri bildiriminiz bizim için çok değerli.', 'Hikâyemizin size ulaşması bizi mutlu etti.'], ['Yeni filmlerimizde görüşmek dileğiyle.', 'İzlediğiniz için teşekkür ederiz.']],
        'kisa' => ['Çok teşekkürler {ad}, iyi ki izledin ❤️', 'Beğenmene çok sevindik {ad}! 😊', 'Ne güzel yazmışsın {ad}, teşekkürler! 🙏', 'Bu yorum günümüzü güzelleştirdi {ad} ❤️', 'Desteğin için teşekkürler {ad}! 🎬']],
    'en' => ['samimi' => [
        ['Thank you so much for these beautiful words {ad}! ❤️', 'Your comment put a big smile on our faces {ad}, thank you! 😊', 'What a heartfelt message {ad}, thank you from the bottom of our hearts! ❤️', 'We are so glad you watched, and so glad you wrote to us {ad}! 🙏'],
        ['Knowing that our story touched you means the world to us.', 'We want every film to leave something good behind, and hearing that you felt it makes us so happy.', 'Comments like yours give us the strength to keep creating.', 'A film touching someone\'s day is the very reason we do this.'],
        ['Thank you for being here with us, see you in the next film! ❤️', 'We can\'t wait to share our next story with you. 🎬', 'Take care, and let\'s meet again in the next one! 😊']],
        'klasik' => [['Thank you for your kind comment {ad}.', 'Thank you for taking the time to write {ad}.', 'We appreciate your kind words {ad}.'], ['We are very pleased that you enjoyed the film.', 'Your feedback is very valuable to us.', 'We are happy that our story reached you.'], ['We hope to see you in our next films.', 'Thank you for watching.']],
        'kisa' => ['Thank you so much {ad}, so glad you watched ❤️', 'So happy you liked it {ad}! 😊', 'What a lovely comment {ad}, thank you! 🙏', 'This comment made our day {ad} ❤️', 'Thank you for your support {ad}! 🎬']],
    'es' => ['samimi' => [
        ['¡Muchísimas gracias por estas palabras tan bonitas {ad}! ❤️', '¡Tu comentario nos ha sacado una gran sonrisa {ad}, gracias! 😊', '¡Qué mensaje tan sincero {ad}, gracias de todo corazón! ❤️', '¡Qué alegría que la vieras y que nos escribieras {ad}! 🙏'],
        ['Saber que nuestra historia te llegó significa muchísimo para nosotros.', 'Queremos que cada película deje algo bueno, y nos hace muy felices que lo hayas sentido.', 'Comentarios como el tuyo nos dan fuerzas para seguir creando.', 'Que una película alegre el día de alguien es la razón por la que hacemos esto.'],
        ['Gracias por estar aquí con nosotros, ¡nos vemos en la próxima película! ❤️', 'Tenemos muchas ganas de compartir contigo nuestra próxima historia. 🎬', '¡Cuídate mucho y nos vemos en la siguiente! 😊']],
        'klasik' => [['Gracias por su amable comentario {ad}.', 'Gracias por tomarse el tiempo de escribir {ad}.', 'Agradecemos sus amables palabras {ad}.'], ['Nos alegra mucho que haya disfrutado de la película.', 'Su opinión es muy valiosa para nosotros.', 'Nos alegra que nuestra historia haya llegado hasta usted.'], ['Esperamos verle en nuestras próximas películas.', 'Gracias por ver la película.']],
        'kisa' => ['¡Muchas gracias {ad}, qué bueno que la viste! ❤️', '¡Qué alegría que te haya gustado {ad}! 😊', '¡Qué comentario tan bonito {ad}, gracias! 🙏', 'Este comentario nos alegró el día {ad} ❤️', '¡Gracias por tu apoyo {ad}! 🎬']],
    'pt' => ['samimi' => [
        ['Muito obrigado por essas palavras tão lindas {ad}! ❤️', 'Seu comentário nos fez sorrir de verdade {ad}, obrigado! 😊', 'Que mensagem sincera {ad}, obrigado de coração! ❤️', 'Que bom que você assistiu e escreveu para nós {ad}! 🙏'],
        ['Saber que nossa história tocou você significa muito para nós.', 'Queremos que cada filme deixe algo bom, e ficamos muito felizes que você tenha sentido isso.', 'Comentários como o seu nos dão força para continuar criando.', 'Um filme tocar o dia de alguém é o motivo de fazermos isso.'],
        ['Obrigado por estar aqui com a gente, até o próximo filme! ❤️', 'Mal podemos esperar para compartilhar nossa próxima história com você. 🎬', 'Cuide-se bem, e nos vemos no próximo! 😊']],
        'klasik' => [['Agradecemos o seu gentil comentário {ad}.', 'Obrigado por dedicar seu tempo para escrever {ad}.', 'Agradecemos suas palavras gentis {ad}.'], ['Ficamos muito felizes que tenha gostado do filme.', 'Sua opinião é muito valiosa para nós.', 'Ficamos felizes que nossa história tenha chegado até você.'], ['Esperamos ver você em nossos próximos filmes.', 'Obrigado por assistir.']],
        'kisa' => ['Muito obrigado {ad}, que bom que você assistiu ❤️', 'Que bom que você gostou {ad}! 😊', 'Que comentário lindo {ad}, obrigado! 🙏', 'Esse comentário alegrou nosso dia {ad} ❤️', 'Obrigado pelo apoio {ad}! 🎬']],
    'de' => ['samimi' => [
        ['Vielen lieben Dank für diese schönen Worte {ad}! ❤️', 'Dein Kommentar hat uns ein großes Lächeln geschenkt {ad}, danke! 😊', 'Was für eine herzliche Nachricht {ad}, danke von ganzem Herzen! ❤️', 'Schön, dass du zugeschaut und uns geschrieben hast {ad}! 🙏'],
        ['Zu wissen, dass unsere Geschichte dich berührt hat, bedeutet uns unglaublich viel.', 'Jeder Film soll etwas Gutes hinterlassen, und es macht uns sehr glücklich, dass du das gespürt hast.', 'Kommentare wie deiner geben uns die Kraft weiterzumachen.', 'Dass ein Film jemandem den Tag verschönert, ist genau der Grund, warum wir das machen.'],
        ['Danke, dass du dabei bist, bis zum nächsten Film! ❤️', 'Wir freuen uns darauf, unsere nächste Geschichte mit dir zu teilen. 🎬', 'Pass auf dich auf, wir sehen uns beim nächsten Film! 😊']],
        'klasik' => [['Vielen Dank für Ihren freundlichen Kommentar {ad}.', 'Danke, dass Sie sich die Zeit genommen haben zu schreiben {ad}.', 'Wir danken Ihnen für Ihre freundlichen Worte {ad}.'], ['Es freut uns sehr, dass Ihnen der Film gefallen hat.', 'Ihre Rückmeldung ist uns sehr wertvoll.', 'Es freut uns, dass unsere Geschichte Sie erreicht hat.'], ['Wir hoffen, Sie bei unseren nächsten Filmen wiederzusehen.', 'Vielen Dank fürs Zuschauen.']],
        'kisa' => ['Vielen Dank {ad}, schön, dass du zugeschaut hast ❤️', 'Wie schön, dass es dir gefallen hat {ad}! 😊', 'Was für ein lieber Kommentar {ad}, danke! 🙏', 'Dieser Kommentar hat uns den Tag versüßt {ad} ❤️', 'Danke für deine Unterstützung {ad}! 🎬']],
    'fr' => ['samimi' => [
        ['Merci infiniment pour ces belles paroles {ad} ! ❤️', 'Ton commentaire nous a donné un grand sourire {ad}, merci ! 😊', 'Quel message sincère {ad}, merci du fond du cœur ! ❤️', 'Quel bonheur que tu aies regardé et que tu nous aies écrit {ad} ! 🙏'],
        ['Savoir que notre histoire t\'a touché compte énormément pour nous.', 'Nous voulons que chaque film laisse quelque chose de beau, et savoir que tu l\'as ressenti nous rend très heureux.', 'Des commentaires comme le tien nous donnent la force de continuer à créer.', 'Qu\'un film embellisse la journée de quelqu\'un, c\'est pour cela que nous faisons ce métier.'],
        ['Merci d\'être là avec nous, à bientôt pour le prochain film ! ❤️', 'Nous avons hâte de partager notre prochaine histoire avec toi. 🎬', 'Prends soin de toi, on se retrouve au prochain film ! 😊']],
        'klasik' => [['Merci pour votre aimable commentaire {ad}.', 'Merci d\'avoir pris le temps d\'écrire {ad}.', 'Nous vous remercions pour vos mots bienveillants {ad}.'], ['Nous sommes ravis que le film vous ait plu.', 'Votre avis nous est très précieux.', 'Nous sommes heureux que notre histoire vous soit parvenue.'], ['Nous espérons vous retrouver pour nos prochains films.', 'Merci d\'avoir regardé.']],
        'kisa' => ['Merci beaucoup {ad}, ravis que tu aies regardé ❤️', 'Trop contents que ça t\'ait plu {ad} ! 😊', 'Quel joli commentaire {ad}, merci ! 🙏', 'Ce commentaire a illuminé notre journée {ad} ❤️', 'Merci pour ton soutien {ad} ! 🎬']],
    'ru' => ['samimi' => [
        ['Огромное спасибо за такие прекрасные слова {ad}! ❤️', 'Ваш комментарий заставил нас улыбнуться {ad}, спасибо! 😊', 'Какое искреннее сообщение {ad}, спасибо от всего сердца! ❤️', 'Как здорово, что вы посмотрели и написали нам {ad}! 🙏'],
        ['Знать, что наша история тронула вас, значит для нас очень много.', 'Мы хотим, чтобы каждый фильм оставлял после себя что-то доброе, и очень рады, что вы это почувствовали.', 'Такие комментарии дают нам силы творить дальше.', 'Когда фильм делает чей-то день лучше, это и есть причина, по которой мы этим занимаемся.'],
        ['Спасибо, что вы с нами, до встречи в следующем фильме! ❤️', 'Нам не терпится поделиться с вами следующей историей. 🎬', 'Берегите себя и до встречи в новом фильме! 😊']],
        'klasik' => [['Благодарим за ваш добрый комментарий {ad}.', 'Спасибо, что нашли время написать {ad}.', 'Благодарим вас за тёплые слова {ad}.'], ['Мы очень рады, что фильм вам понравился.', 'Ваше мнение очень ценно для нас.', 'Мы рады, что наша история дошла до вас.'], ['Надеемся увидеть вас в наших следующих фильмах.', 'Спасибо за просмотр.']],
        'kisa' => ['Большое спасибо {ad}, рады, что вы посмотрели ❤️', 'Как приятно, что вам понравилось {ad}! 😊', 'Какой чудесный комментарий {ad}, спасибо! 🙏', 'Этот комментарий сделал наш день {ad} ❤️', 'Спасибо за поддержку {ad}! 🎬']],
    'ar' => ['samimi' => [
        ['شكرًا جزيلًا على هذه الكلمات الجميلة {ad}! ❤️', 'تعليقك رسم ابتسامة كبيرة على وجوهنا {ad}، شكرًا! 😊', 'يا لها من رسالة صادقة {ad}، شكرًا من أعماق القلب! ❤️', 'سعداء جدًا بمشاهدتك وبرسالتك {ad}! 🙏'],
        ['معرفة أن قصتنا لامست قلبك تعني لنا الكثير.', 'نريد أن يترك كل فيلم شيئًا جميلًا، وإحساسك بذلك أسعدنا كثيرًا.', 'تعليقات كهذه تمنحنا القوة للاستمرار في الإبداع.', 'أن يجعل فيلم يوم أحدهم أجمل هو سبب قيامنا بهذا العمل.'],
        ['شكرًا لوجودك معنا، نراك في الفيلم القادم! ❤️', 'نتطلع بشوق لمشاركة قصتنا القادمة معك. 🎬', 'اعتنِ بنفسك، ولنلتقِ في الفيلم القادم! 😊']],
        'klasik' => [['شكرًا على تعليقكم الكريم {ad}.', 'شكرًا لتخصيص وقتكم للكتابة {ad}.', 'نقدّر كلماتكم اللطيفة {ad}.'], ['يسعدنا جدًا أن الفيلم نال إعجابكم.', 'رأيكم قيّم جدًا بالنسبة لنا.', 'يسعدنا أن قصتنا وصلت إليكم.'], ['نأمل أن نراكم في أفلامنا القادمة.', 'شكرًا على المشاهدة.']],
        'kisa' => ['شكرًا جزيلًا {ad}، سعداء بمشاهدتك ❤️', 'سعداء جدًا أنه أعجبك {ad}! 😊', 'يا له من تعليق جميل {ad}، شكرًا! 🙏', 'هذا التعليق أسعد يومنا {ad} ❤️', 'شكرًا على دعمك {ad}! 🎬']],
];
/** Yorumun uzunluğuna göre bir, iki ya da üç parçalı cevap. $tuz değişince başka cümleler gelir. */
function uslup_cevabi(string $uslup, string $dil, array $y, int $tuz = 0): string
{
    $p = USLUP_METIN[$dil][$uslup] ?? USLUP_METIN[$dil]['samimi'];
    $sec = fn(array $l, string $n) => $l[hexdec(substr(md5($y['yt'] . '|' . $n . '|' . $tuz), 0, 7)) % count($l)];
    if ($uslup === 'kisa') return $sec($p, 'k');
    $n = mb_strlen(trim($y['metin']));
    // Çok kısa yoruma tek cümle; seçenek çoğalsın diye samimi üslup kısa cümleleri de kullanır.
    if ($n < 25) return $sec($uslup === 'samimi' ? [...$p[0], ...USLUP_METIN[$dil]['kisa']] : $p[0], 'a');
    $o = [$sec($p[0], 'a')];
    $o[] = $sec($p[1], 'b');
    if ($n >= 80) $o[] = $sec($p[2], 'c');
    return implode($uslup === 'samimi' && $n >= 80 ? "\n\n" : ' ', $o);
}
