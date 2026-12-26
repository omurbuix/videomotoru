<?php
declare(strict_types=1);
function s_gizlilik(): void
{
    kapi_modu();
    $ad = h(ayar('site_adi'));
    ust('Gizlilik politikası'); ?>
<p class="marka"><?= logo(40) . $ad ?></p>
<article class="panel ic metin-sayfa">
<h1>Gizlilik politikası</h1>
<p><?= $ad ?>, YouTube kanalı sahiplerinin filmlerini sakladığı, planladığı ve kendi kanallarını yönettiği bir paneldir.</p>
<h2>Hangi verileri kullanıyoruz?</h2>
<ul><li>Üyelik için adın, e-posta adresin ve geri çevrilemeyecek biçimde saklanan şifren. Bağlarsan Telegram sohbet numaran.</li>
<li>Yüklediğin video dosyaları, kapaklar ve yazdığın bilgiler.</li>
<li>Kanalını bağladığında Google izninle YouTube'dan gelen kanal ve video bilgileri, yorumlar, izlenme istatistikleri ve kazanç tahminleri.</li></ul>
<h2>Ne için kullanıyoruz?</h2>
<p>Yalnızca panelde sana göstermek ve senin istediğin işlemleri yapmak için: film ve kapak yüklemek, oynatma listelerini düzenlemek, yorumlara cevap vermek. Verileri satmıyoruz, reklam için kullanmıyoruz.</p>
<h2>Kim görebilir?</h2>
<p>Kendi verini sen görürsün. Panelin yöneticisi kanallarını ve filmlerini görebilir. Bütün kanalların toplam izlenme sayısı, kanal adı verilmeden üyelere gösterilir.</p>
<p>E-posta bildirimleri e-posta sunucusu, Telegram bildirimleri Telegram üzerinden gider. Yönetici yapay zekâ özelliğini açtıysa ve sen cevap hazırlatırsan, yorum metni ve yazanın adı Anthropic hizmetine gönderilir.</p>
<h2>Nasıl saklıyoruz?</h2>
<p>Google izinleri veritabanında şifreli durur. YouTube yorumları tazelenmezse en geç 30 gün içinde silinir. Site, oturumunu açık tutmak için zorunlu çerez kullanır, takip çerezi kullanmaz.</p>
<h2>İzni nasıl kaldırırsın, verini nasıl silersin?</h2>
<p>Kanal sayfasındaki Düzenle'den bağlantıyı kaldırabilir ya da <a href="https://myaccount.google.com/permissions" rel="noopener">Google hesabının güvenlik sayfasından</a> izni iptal edebilirsin. Kanalı panelden sildiğinde o kanala ait bütün veriler silinir. Hesabının tamamen silinmesi için panelin yöneticisine yaz.</p>
<h2>YouTube ve Google</h2>
<p>Bu panel YouTube API Hizmetleri'ni kullanır. Kanalını bağlayarak <a href="https://www.youtube.com/t/terms" rel="noopener">YouTube Hizmet Şartları</a>'nı kabul etmiş olursun. <a href="https://policies.google.com/privacy" rel="noopener">Google Gizlilik Politikası</a> da geçerlidir. Google API'lerinden alınan bilgiler, <a href="https://developers.google.com/terms/api-services-user-data-policy" rel="noopener">Google API Hizmetleri Kullanıcı Verileri Politikası</a>'na ve Sınırlı Kullanım şartlarına uygun kullanılır.</p>
<hr>
<h2 lang="en">Summary in English</h2>
<p lang="en"><?= $ad ?> is a panel where YouTube channel owners store and schedule their films and manage their own channels. With your Google permission it reads channel, video, comment, analytics and estimated revenue data, and uploads videos and thumbnails, edits playlists and replies to comments when you ask it to. Data is shown to you and to the panel administrator as described above, is not sold and is not used for advertising. Google permissions are stored encrypted. If the administrator has enabled the AI feature and you request drafts, comment text and author names are sent to Anthropic. You can disconnect a channel in the panel or at <a href="https://myaccount.google.com/permissions" rel="noopener">myaccount.google.com/permissions</a>; deleting a channel from the panel deletes its data. This panel uses YouTube API Services. Its use of information received from Google APIs adheres to the <a href="https://developers.google.com/terms/api-services-user-data-policy" rel="noopener">Google API Services User Data Policy</a>, including the Limited Use requirements. See also the <a href="https://www.youtube.com/t/terms" rel="noopener">YouTube Terms of Service</a> and the <a href="https://policies.google.com/privacy" rel="noopener">Google Privacy Policy</a>.</p>
<p class="soluk">Son güncelleme: 26.12.2026</p>
</article>
<p class="soluk"><a href="index.php">Ana sayfa</a></p>
<?php alt();
}
