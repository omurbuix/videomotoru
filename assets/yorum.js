'use strict';
/* Yorum kutusu: cevaplar yalnızca kullanıcı düğmeye basınca gider. */
{
  const kart = e => e.closest('[data-yorum]'), hepsi = () => [...document.querySelectorAll('[data-yorum]')];
  const kapat = li => { li.classList.add('gidiyor'); setTimeout(() => { li.remove(); if (!hepsi().length) location.reload(); }, 250); };
  const cevapla = async li => {
    const t = $('textarea', li), h = $('.hata', li), d = $('[data-y-gonder]', li);
    h.textContent = '';
    if (!t.value.trim()) { h.textContent = 'Önce cevabını yaz.'; t.focus(); return false; }
    d.disabled = true;
    try { await gonder('yorum_cevap', alanlar({ id: li.dataset.yorum, metin: t.value })); kapat(li); return true; }
    catch (x) { h.textContent = x.message; d.disabled = false; return false; }
  };
  const topla = () => { const b = $('#y-gonder'); if (!b) return; const n = document.querySelectorAll('.y-sec:checked').length; b.disabled = !n; b.textContent = n ? `Seçilen ${n} cevabı gönder` : 'Seçilenleri gönder'; };
  document.addEventListener('click', async e => {
    const li = kart(e.target);
    if (!li) return;
    if (e.target.closest('[data-y-gonder]')) cevapla(li);
    if (e.target.closest('[data-y-gec]')) { try { await gonder('yorum_gec', alanlar({ id: li.dataset.yorum })); kapat(li); } catch (x) { $('.hata', li).textContent = x.message; } }
    const k = e.target.closest('[data-y-kopya]');
    if (k) { try { await navigator.clipboard.writeText($('textarea', li).value); k.textContent = 'Kopyalandı'; } catch { $('textarea', li).select(); } }
  });
  // Metin değişince eski anlam yanıltmasın.
  document.addEventListener('input', e => { if (e.target.matches('.y-orta textarea')) $('.y-anlam', kart(e.target))?.remove(); });
  document.addEventListener('change', e => { if (e.target.matches('.y-sec')) topla(); });
  $('#y-kanal')?.addEventListener('change', e => { location.href = e.target.value; });
  $('#y-hepsi')?.addEventListener('change', e => { for (const li of hepsi()) { const s = $('.y-sec', li); if (s) s.checked = e.target.checked && !!$('textarea', li)?.value.trim(); } topla(); });
  $('#y-gonder')?.addEventListener('click', async e => {
    const l = [...document.querySelectorAll('.y-sec:checked')].map(kart);
    if (!await onayla(`${l.length} cevap YouTube'da yayınlanacak. Metinleri kontrol ettin mi?`, 'Gönder')) return;
    e.target.disabled = true;
    let n = 0;
    for (const li of l) { $('#y-bilgi').textContent = `${n + 1} / ${l.length} gönderiliyor`; if (!await cevapla(li)) break; n++; }
    $('#y-bilgi').textContent = `${n} cevap gönderildi`;
    topla();
  });
  $('#y-yz')?.addEventListener('click', async e => {
    const b = e.currentTarget, l = hepsi().filter(li => $('textarea', li)).slice(0, 15);
    b.disabled = true;
    try { const j = await gonder('yorum_yz', alanlar({ idler: l.map(x => x.dataset.yorum).join(',') })); for (const li of l) if (j.taslak[li.dataset.yorum]) { $('textarea', li).value = j.taslak[li.dataset.yorum]; $('.y-anlam', li)?.remove(); li.classList.add('hazirlandi'); } }
    catch (x) { $('.hata', l[0]).textContent = x.message; }
    b.disabled = false;
  });
}
