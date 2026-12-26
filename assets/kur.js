'use strict';
/* Yeni üyenin kurulum ekranı */
{
  const bul = $('#kur-bul'), hata = $('#kur-hata');
  let yt = '';
  bul?.addEventListener('submit', async e => {
    e.preventDefault();
    const d = $('button', bul);
    hata.textContent = '';
    $('#kur-sonuc').hidden = true;
    d.disabled = true;
    d.textContent = 'Aranıyor';
    try {
      const j = await gonder('kur_bak', new FormData(bul)), r = $('#kur-resim');
      yt = j.id;
      r.style.setProperty('--ton', [...j.ad].reduce((t, c) => t + c.codePointAt(0), 0) % 360);
      r.replaceChildren(j.resim ? Object.assign(document.createElement('img'), { src: j.resim, alt: '', referrerPolicy: 'no-referrer' }) : j.ad[0].toLocaleUpperCase('tr'));
      $('#kur-ad').textContent = j.ad;
      $('#kur-bilgi').textContent = j.bilgi;
      $('#kur-sonuc').hidden = false;
      $('#kur-evet').focus();
    } catch (h) { hata.textContent = h.message; }
    d.disabled = false;
    d.textContent = 'Kanalı bul';
  });
  $('#kur-evet')?.addEventListener('click', async e => {
    e.target.disabled = true;
    try { location.href = (await gonder('kur_ekle', alanlar({ yt }))).git; }
    catch (h) { hata.textContent = h.message; e.target.disabled = false; }
  });
  if ($('#kur-bekle')) gonder('istatistik', alanlar({})).then(() => location.reload()).catch(h => {
    hata.textContent = h.message + ' Devam edebilirsin, videolar saatte bir yeniden denenir.';
    $('#kur-ileri').classList.remove('pasif');
  });
}
