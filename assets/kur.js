'use strict';
/* Yeni üyenin kurulum ekranı */
{
  const bul = $('#kur-bul'), hata = $('#kur-hata');
  let yt = '';
  const goster = v => { $('#kur-sonuc').hidden = !v; const i = $('#kur-ipucu'); if (i) i.hidden = v; };
  const sifirla = () => { yt = ''; goster(false); };
  const yap = (t, m, s = {}) => Object.assign(document.createElement(t), { textContent: m }, s);
  bul?.addEventListener('submit', async e => {
    e.preventDefault();
    const d = $('button', bul);
    hata.textContent = '';
    sifirla();
    d.disabled = true;
    d.textContent = 'Aranıyor';
    try {
      const j = await gonder('kur_bak', new FormData(bul)), r = $('#kur-resim');
      yt = j.id;
      r.style.setProperty('--ton', [...j.ad].reduce((t, c) => t + c.codePointAt(0), 0) % 360);
      r.replaceChildren(j.resim ? Object.assign(document.createElement('img'), { src: j.resim, alt: '', referrerPolicy: 'no-referrer' }) : j.ad[0].toLocaleUpperCase('tr'));
      $('#kur-ad').textContent = j.ad;
      $('#kur-adres').textContent = j.adres;
      $('#kur-sayi').replaceChildren(...j.sayi.map(([a, b]) => { const k = document.createElement('div'); k.append(yap('dt', a), yap('dd', b)); return k; }));
      $('#kur-son').replaceChildren(...j.son.map(v => { const s = yap('span', '', { className: 'kare', title: v.ad }), i = new Image(); i.alt = ''; i.referrerPolicy = 'no-referrer'; i.onerror = () => s.remove(); i.src = v.r; s.append(i); return s; }));
      $('#kur-not').textContent = j.var ? 'Bu kanal zaten panelinde.' : 'Resmi ve son videoları doğruysa ekle.';
      $('#kur-evet').hidden = !!j.var;
      $('#kur-ac').hidden = !j.var;
      $('#kur-ac').href = j.var || '#';
      $('#kur-iste').hidden = !j.sahip || !!j.gor; $('#kur-iste').disabled = false;
      if (j.sahip) {
        $('#kur-evet').hidden = true; $('#kur-ac').hidden = !j.gor; $('#kur-ac').href = j.gor || '#';
        $('#kur-not').textContent = 'Bu kanalı ' + j.sahip + ' zaten eklemiş. Bir kanal bir kez eklenir. ' + (j.gor ? 'Seninle paylaşıldığı için istatistiklerini görebilirsin.' : 'İstersen ondan izleme izni iste.');
      }
      goster(true);
      (j.var || j.gor ? $('#kur-ac') : j.sahip ? $('#kur-iste') : $('#kur-evet')).focus();
    } catch (h) { hata.textContent = h.message; }
    d.disabled = false;
    d.textContent = 'Kanalı bul';
  });
  $('#kur-hayir')?.addEventListener('click', () => { sifirla(); hata.textContent = ''; const l = $('#kur-link'); l.value = ''; l.focus(); });
  $('#kur-iste')?.addEventListener('click', async e => {
    e.target.disabled = true; hata.textContent = '';
    try { $('#kur-not').textContent = (await gonder('kanal_istek', alanlar({ yt }))).mesaj; e.target.hidden = true; }
    catch (h) { hata.textContent = h.message; e.target.disabled = false; }
  });
  $('#kur-evet')?.addEventListener('click', async e => {
    e.target.disabled = true;
    try { location.href = (await gonder('kur_ekle', alanlar({ yt, nereden: bul.dataset.nereden }))).git; }
    catch (h) { hata.textContent = h.message; e.target.disabled = false; }
  });
  if ($('#kur-bekle')) gonder('istatistik', alanlar({})).then(() => location.reload()).catch(h => {
    hata.textContent = h.message + ' Devam edebilirsin, videolar saatte bir yeniden denenir.';
    $('#kur-ileri').classList.remove('pasif');
  });
}
