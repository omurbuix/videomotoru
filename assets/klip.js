(() => {
  if (window.klipHazir) return; window.klipHazir = 1;
  const $ = s => document.querySelector(s), csrf = $('meta[name=csrf]').content;
  const iste = async (islem, veri = {}, ek = '') => {
    const f = new FormData(); for (const a in veri) f.append(a, veri[a]);
    let r; try { r = await fetch('index.php?islem=' + islem + ek, { method: 'POST', body: f, headers: { 'X-CSRF': csrf } }); } catch { throw Object.assign(new Error('İnternet bağlantısı koptu.'), { gecici: 1 }); }
    const j = await r.json().catch(() => ({})); if (!j.tamam) throw Object.assign(new Error(j.hata || 'Sunucudan yanıt alınamadı.'), { konum: j.konum, gecici: r.status >= 500 }); return j;
  };
  const parcala = async (d, konum, parca, yolla, ol) => {
    for (let h = 0; konum < d.size;) {
      try { konum = (await yolla(d.slice(konum, konum + parca), konum)).konum; h = 0; ol(konum / d.size); }
      catch (e) { if (e.konum !== undefined) { konum = e.konum; continue; } if (!e.gecici || ++h > 5) throw e; await new Promise(r => setTimeout(r, h * 1500)); }
    }
  };
  /* Sıra: açık sayfa birkaç saniyede bir tazelenir */
  const k = $('[data-klipler]');
  if (k) {
    let mesgul = false;
    const tazele = async () => {
      if (mesgul || document.hidden || $('dialog[open]')) return; mesgul = true;
      try { const r = await fetch('index.php?s=klip-liste' + (k.dataset.klipler !== '0' ? '&film=' + k.dataset.klipler : '')); if (r.ok && !r.redirected) { const t = await r.text(); if (t.trimStart().startsWith('<div data-canli')) k.innerHTML = t; } } catch { /* bir sonraki turda */ }
      mesgul = false;
    };
    let say = 0; setInterval(() => { say++; if (k.querySelector('[data-canli="1"]') || say % 6 === 0) tazele(); }, 5000);
    k.addEventListener('click', async e => {
      const b = e.target.closest('[data-klip-is]'); if (!b) return;
      if (b.dataset.klipIs === 'sil' && !b.dataset.emin) { b.dataset.emin = 1; b.textContent = 'Silinsin mi?'; mesgul = true; setTimeout(() => { mesgul = false; }, 4000); return; }
      b.disabled = true; try { await iste('klip_is', { id: b.dataset.id, yap: b.dataset.klipIs }); } catch (h) { alertYaz(h.message); } mesgul = false; tazele();
    });
    const alertYaz = m => { const d = $('#kl-durum'); if (d) d.textContent = m; else console.warn(m); };
    $('#kl-dosya')?.addEventListener('change', async e => {
      const l = [...e.target.files].sort((a, b) => a.name.localeCompare(b.name, 'tr', { numeric: true })), y = $('#kl-durum'), i = e.target; i.disabled = true;
      let n = 0;
      for (const d of l) try {
        n++; const o = await olc(d), j = await iste('klip_ac', { film: k.dataset.klipler, dosya_adi: d.name, boyut: d.size, tarz: $('#kl-tarz').value, ...o });
        await parcala(d, j.konum, j.parca, (p, s) => iste('klip_parca', { d: p }, `&id=${j.id}&konum=${s}`), x => { y.textContent = `${n} / ${l.length} yükleniyor, %${Math.floor(x * 100)}`; }); await tazele(); y.textContent = '';
      } catch (h) { y.textContent = d.name + ': ' + h.message; break; }
      i.value = ''; i.disabled = false; tazele();
    });
  }
  const olc = d => new Promise(r => { const v = document.createElement('video'), u = URL.createObjectURL(d), son = o => { URL.revokeObjectURL(u); r(o); }; v.preload = 'metadata'; v.onloadedmetadata = () => son({ en: v.videoWidth, boy: v.videoHeight, sure: isFinite(v.duration) ? v.duration : 0 }); v.onerror = () => son({}); setTimeout(() => son({}), 6000); v.src = u; });
  /* Bilgisayar ekleme kodu */
  $('#pc-kod-al')?.addEventListener('click', async e => { const h = $('#pc-hata'); h.textContent = ''; try { $('#pc-kod').textContent = (await iste('isci_kod')).kod; e.target.textContent = 'Yeni kod al'; } catch (x) { h.textContent = x.message; } });
  /* Yan yana karşılaştırma */
  const s = $('.ks'); if (!s) return;
  const a = $('#ks-a'), b = $('#ks-b'), c = s.querySelector('[type=range]'), alan = s.querySelector('.ks-alan'), oyn = s.querySelector('[data-oynat]');
  const yer = () => { alan.style.setProperty('--x', c.value + '%'); };
  const kur = () => { const t = a.currentTime || 0; a.src = s.dataset.adres + $('#ks-sol').value; b.src = s.dataset.adres + $('#ks-sag').value; a.onloadedmetadata = () => { a.currentTime = t; }; b.onloadedmetadata = () => { alan.style.aspectRatio = b.videoWidth + '/' + b.videoHeight; b.currentTime = t; }; oyn.textContent = 'Oynat'; };
  a.addEventListener('timeupdate', () => { if (Math.abs(a.currentTime - b.currentTime) > .05) b.currentTime = a.currentTime; });
  c.addEventListener('input', yer); $('#ks-sol').addEventListener('change', kur); $('#ks-sag').addEventListener('change', kur);
  for (const v of [a, b]) v.addEventListener('error', () => { if (v.src) $('#ks-durum').textContent = 'Bu tarayıcı videolardan birini açamadı.'; });
  oyn.addEventListener('click', () => { if (a.paused) { b.currentTime = a.currentTime; Promise.all([a.play(), b.play()]).catch(() => {}); oyn.textContent = 'Durdur'; } else { a.pause(); b.pause(); b.currentTime = a.currentTime; oyn.textContent = 'Oynat'; } });
  $('[data-yakin]').addEventListener('click', e => { const y = alan.classList.toggle('yakin'); e.target.setAttribute('aria-pressed', y); e.target.textContent = y ? 'Uzaklaştır' : 'Yakınlaştır'; });
  alan.addEventListener('pointermove', e => { const r = alan.getBoundingClientRect(); alan.style.setProperty('--oy', (e.clientY - r.top) / r.height * 100 + '%'); alan.style.setProperty('--ox', (e.clientX - r.left) / r.width * 100 + '%'); });
  $('#ks-dosya').addEventListener('change', async e => { const d = e.target.files[0], y = $('#ks-durum'); if (!d) return; try { await parcala(d, 0, 8e6, (p, k) => iste('klip_karsi', { d: p }, `&id=${s.dataset.id}&konum=${k}&boyut=${d.size}`), x => { y.textContent = 'Yükleniyor, %' + Math.floor(x * 100); }); location.reload(); } catch (h) { y.textContent = h.message; } });
  yer(); kur();
})();
