(() => {
  const p = document.getElementById('secenek'), film = document.getElementById('video'), csrf = document.querySelector('meta[name=csrf]').content;
  const id = () => film ? film.dataset.id : p.dataset.film;
  const iste = async (islem, veri, ek = '') => {
    const f = new FormData(); for (const a in veri) f.append(a, veri[a]);
    let r; try { r = await fetch('index.php?islem=' + islem + ek, { method: 'POST', body: f, headers: { 'X-CSRF': csrf } }); } catch { throw new Error('İnternet bağlantısı koptu, tekrar dene.'); }
    const j = await r.json().catch(() => ({})); if (!j.tamam) throw new Error(j.hata || 'Sunucudan yanıt alınamadı, tekrar dene.'); return j;
  };
  const tazele = async () => {
    const acik = [...p.querySelectorAll('details')].map(d => d.open), r = await fetch('index.php?s=secenek&id=' + id()); if (!r.ok || r.redirected) return;
    p.innerHTML = await r.text(); p.querySelectorAll('details').forEach((d, i) => { d.open = !!acik[i]; });
    const u = p.querySelector('[data-baslik]'), b = document.querySelector('#video-form [name=baslik]'), k = document.getElementById('kapak');
    if (u && b && b.value !== u.dataset.baslik) { b.value = u.dataset.baslik; const h = document.getElementById('sayfa-baslik'); if (h) h.textContent = b.value; b.dispatchEvent(new Event('sc-esit')); }
    if (u && k && u.dataset.kapak && k.getAttribute('src') !== u.dataset.kapak) { k.src = u.dataset.kapak; k.hidden = false; }
  };
  const hata = m => { const h = document.getElementById('sc-hata'); if (h) h.textContent = m; };
  const yap = async is => { if (p.dataset.mesgul) return; p.dataset.mesgul = 1; hata(''); let m = ''; try { await is(); } catch (e) { m = e.message; } await tazele().catch(() => {}); delete p.dataset.mesgul; hata(m); };
  const kucult = async d => {
    const b = await createImageBitmap(d).catch(() => { throw new Error('"' + d.name + '" açılamadı. JPG ya da PNG seç.'); }), o = Math.min(1, 1280 / b.width), c = document.createElement('canvas');
    c.width = Math.round(b.width * o); c.height = Math.round(b.height * o); c.getContext('2d').drawImage(b, 0, 0, c.width, c.height); return new Promise(r => c.toBlob(r, 'image/jpeg', .9));
  };
  const ekle = () => { const i = document.getElementById('sc-yeni'); if (!i.value.trim()) return i.focus(); yap(() => iste('secenek_baslik', { id: id(), baslik: i.value })).then(() => document.getElementById('sc-yeni')?.focus()); };
  p?.addEventListener('click', e => {
    const t = e.target.closest('button'); if (!t) return;
    if (t.id === 'sc-b-ekle') ekle();
    else if (t.dataset.oy) yap(() => iste('secenek_oy', { id: t.dataset.oy, puan: t.dataset.puan }));
    else if (t.dataset.sec) yap(() => iste('secenek_sec', { id: t.dataset.sec }));
    else if ('scOto' in t.dataset) yap(() => iste('secenek_oto', { id: id() }));
    else if (t.dataset.scSil) { if (t.dataset.emin) yap(() => iste('secenek_sil', { id: t.dataset.scSil })); else { t.dataset.emin = 1; t.textContent = 'Silinsin mi?'; } }
    else if ('kaydetAc' in t.dataset) document.getElementById('video-form').requestSubmit();
  });
  p?.addEventListener('input', e => e.stopPropagation());
  p?.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.id === 'sc-yeni') { e.preventDefault(); ekle(); } });
  p?.addEventListener('change', e => { if (e.target.id !== 'sc-dosya') return; const l = [...e.target.files]; yap(async () => { for (const d of l) await iste('secenek_kapak', { d: await kucult(d) }, '&id=' + id()); }); });
  if (film && film.dataset.id === '0') new MutationObserver(tazele).observe(film, { attributeFilter: ['data-id'] });
  document.querySelectorAll('[data-paket]').forEach(b => b.addEventListener('click', async () => {
    b.disabled = true; for (const u of JSON.parse(b.dataset.paket)) { const a = document.createElement('a'); a.href = u; a.download = ''; document.body.append(a); a.click(); a.remove(); await new Promise(r => setTimeout(r, 1200)); } b.disabled = false;
  }));
})();
