'use strict';
const $ = (s, k = document) => k.querySelector(s);
const csrf = $('meta[name=csrf]').content;

/* ---------- Pencereler ve silme onayı ---------- */
document.addEventListener('click', e => {
  const ac = e.target.closest('[data-ac]');
  if (ac) document.getElementById(ac.dataset.ac).showModal();
  if (e.target.closest('[data-kapat]')) e.target.closest('dialog').close();
});
$('dialog[data-hemen]')?.showModal();
// Kullanıcı sayfasından gelince düzenleme penceresi açılır.
if (/^#(k-\d+|d-[a-z-]+)$/.test(location.hash)) { const d = document.getElementById(location.hash.slice(1)); if (d?.tagName === 'DIALOG') { d.showModal(); history.replaceState(null, '', location.pathname + location.search); } }
document.addEventListener('submit', e => {
  const f = e.target;
  if (!f.dataset.onay) return;
  e.preventDefault();
  onayla(f.dataset.onay, f.dataset.onayDugme).then(t => t && f.submit());
});
function onayla(metin, dugme) {
  return new Promise(coz => {
    const yap = (t, o) => Object.assign(document.createElement(t), o);
    const d = yap('dialog', {}), dg = yap('div', { className: 'dugmeler' });
    const evet = yap('button', { className: 'sil dolu', textContent: dugme, onclick: () => d.close('evet') });
    const hayir = yap('button', { textContent: 'Vazgeç', onclick: () => d.close() });
    d.onclose = () => { d.remove(); coz(d.returnValue === 'evet'); };
    dg.append(evet, hayir);
    d.append(yap('p', { textContent: metin }), dg);
    document.body.append(d);
    d.showModal();
    hayir.focus();
  });
}

/* ---------- Sunucuya istek ---------- */
const alanlar = o => { const f = new FormData(); for (const k in o) f.append(k, o[k]); return f; };
async function gonder(islem, veri, ek = '') {
  const r = await fetch('index.php?islem=' + islem + ek, { method: 'POST', headers: { 'X-CSRF': csrf }, body: veri });
  let j;
  try { j = await r.json(); } catch { throw Object.assign(new Error('Sunucudan geçersiz yanıt geldi (' + r.status + ').'), { gecici: true }); }
  if (!r.ok) throw Object.assign(new Error(j.hata || 'İşlem tamamlanmadı.'), { gecici: r.status >= 500 });
  return j;
}

/* ---------- YouTube sayıları ---------- */
// Kapaklar 40'arlı gelir; kalan varsa sunucudan istemeye devam edilir.
const kapaklariAl = async j => {
  for (let i = 0, onceki = Infinity; j.kapak > 0 && j.kapak < onceki && i < 60; i++) {
    onceki = j.kapak;
    j = await gonder('istatistik', alanlar({ kapak: 1 }));
  }
};
const tazele = $('[data-tazele]');
tazele?.addEventListener('click', async () => {
  const yazi = $('span', tazele);
  tazele.disabled = true;
  yazi.textContent = 'Güncelleniyor…';
  try {
    const j = await gonder('istatistik', alanlar({ elle: 1 }));
    if (j.adet || j.kapak) { yazi.textContent = 'Kapaklar alınıyor…'; await kapaklariAl(j); return location.reload(); }
    yazi.textContent = 'Sayılar güncel';
  } catch (h) { yazi.textContent = h.message; }
  setTimeout(() => { tazele.disabled = false; yazi.textContent = 'Sayıları güncelle'; }, 4000);
});
if ('bayat' in document.body.dataset) {
  // Sayfa beklemez; sayılar gelince, kullanıcı bir pencerede yazmıyorsa yenilenir.
  const acilis = performance.now();
  let ayriliyor = false;
  addEventListener('beforeunload', () => { ayriliyor = true; });
  gonder('istatistik', alanlar({})).then(async j => {
    await kapaklariAl(j);
    if (!j.adet || ayriliyor) return;
    // Kullanıcı okumaya başladıysa sayfa altından çekilmez, yenilemeyi kendisi seçer.
    if ($('dialog[open], .b-hata:not([hidden])') || scrollY > 60 || performance.now() - acilis > 4000) {
      document.body.append(Object.assign(document.createElement('button'), { className: 'ana yeni-sayi', textContent: 'Yeni sayılar geldi, göster', onclick: () => location.reload() }));
      return;
    }
    try { if ($('.b-mesaj')) sessionStorage.setItem('mesaj', $('.b-mesaj').textContent); } catch { /* mesaj bir kez görünmüş olur */ }
    location.reload();
  }).catch(() => {});
}
// Kendiliğinden yenilenen sayfada az önceki bildirim kaybolmasın.
try {
  const m = sessionStorage.getItem('mesaj');
  sessionStorage.removeItem('mesaj');
  if (m) $('main').prepend(Object.assign(document.createElement('p'), { className: 'bildirim b-mesaj', textContent: m }));
} catch { /* depolama kapalı */ }

document.querySelectorAll('[data-kopya]').forEach(b => b.addEventListener('click', async () => {
  try { await navigator.clipboard.writeText(b.dataset.kopya); b.textContent = 'Kopyalandı'; } catch { b.textContent = 'Elle seçip kopyala'; }
}));

/* ---------- Tema ve renk ---------- */
$('[data-tema-dugme]')?.addEventListener('click', () => {
  const k = document.documentElement, koyu = k.dataset.tema !== 'koyu';
  if (koyu) k.dataset.tema = 'koyu'; else delete k.dataset.tema;
  try { localStorage.setItem('tema', koyu ? 'koyu' : 'acik'); } catch { /* seçim bu sayfayla sınırlı kalır */ }
});

const renkDugme = document.querySelectorAll('[data-renk-sec]');
renkDugme.forEach(b => {
  b.setAttribute('aria-pressed', b.dataset.renkSec === (document.documentElement.dataset.renk || 'mercan'));
  b.addEventListener('click', () => {
    document.documentElement.dataset.renk = b.dataset.renkSec;
    sec('[data-renk-sec]', b);
    try { localStorage.setItem('renk', b.dataset.renkSec); } catch { /* seçim bu sayfayla sınırlı kalır */ }
  });
});

document.querySelectorAll('[data-gorunum]').forEach(b => {
  const k = document.documentElement, a = b.dataset.gorunum;
  const isaretle = () => document.querySelectorAll(`[data-gorunum="${a}"]`).forEach(x => x.setAttribute('aria-pressed', x.dataset.deger === (k.dataset[a] || '')));
  isaretle();
  b.addEventListener('click', () => {
    if (b.dataset.deger) k.dataset[a] = b.dataset.deger; else delete k.dataset[a];
    try { localStorage.setItem('g-' + a, b.dataset.deger); } catch { /* seçim bu sayfayla sınırlı kalır */ }
    isaretle();
    dispatchEvent(new Event('resize'));
  });
});

/* ---------- Canlı merkez: geri sayım ve akış ---------- */
{
  const g = $('[data-geri]');
  const say = () => {
    const s = Math.floor(g.dataset.geri - Date.now() / 1000);
    if (s <= 0) { g.textContent = 'Yayın saati geldi'; return; }
    const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60);
    g.textContent = (d ? d + ' gün ' : '') + h + ' saat ' + (d ? '' : m + ' dakika ') + 'sonra yayında';
  };
  if (g) { say(); setInterval(say, 30000); }
  const c = $('#canli');
  if (c) setInterval(async () => {
    if (document.hidden) return;
    try { const j = await (await fetch('index.php?s=canli')).json(); if (j.html && j.html !== c.dataset.son) { c.innerHTML = j.html; c.dataset.son = j.html; } } catch { /* bağlantı gelince yeniden denenir */ }
  }, 45000);
}

/* ---------- Film panosu ---------- */
if ($('.pano')) {
  let film = null;
  const tasi = async (id, yer, d) => {
    if (d) d.disabled = true;
    try { await gonder('pano', alanlar({ id, yer })); location.reload(); }
    catch (h) { if (d) d.disabled = false; const u = $('#pano-hata'); u.textContent = h.message; u.hidden = false; u.scrollIntoView({ block: 'center' }); }
  };
  document.querySelectorAll('[data-pano-tasi]').forEach(b => b.addEventListener('click', () => tasi(b.dataset.id, b.dataset.panoTasi, b)));
  document.querySelectorAll('[data-pano-film]').forEach(f => {
    f.addEventListener('dragstart', e => { film = f; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', f.dataset.panoFilm); f.classList.add('tasiniyor'); });
    f.addEventListener('dragend', () => { f.classList.remove('tasiniyor'); film = null; });
  });
  document.querySelectorAll('[data-pano]').forEach(s => {
    s.addEventListener('dragover', e => { if (film && !s.contains(film)) { e.preventDefault(); s.classList.add('ustunde'); } });
    s.addEventListener('dragleave', e => { if (!s.contains(e.relatedTarget)) s.classList.remove('ustunde'); });
    s.addEventListener('drop', e => { if (!film) return; e.preventDefault(); s.classList.remove('ustunde'); tasi(film.dataset.panoFilm, s.dataset.pano); });
  });
}

/* ---------- Hızlı arama (Ctrl K) ---------- */
const palet = $('#palet');
if (palet) {
  const giris = $('input', palet), liste = $('#palet-liste');
  let veri = null, secili = 0;
  const yaz = () => {
    const q = giris.value.trim().toLocaleLowerCase('tr');
    const l = veri.filter(x => (x.ad + ' ' + x.alt).toLocaleLowerCase('tr').includes(q)).slice(0, 12);
    let grup = '';
    liste.replaceChildren();
    for (const x of l) {
      if (x.g !== grup) liste.append(Object.assign(document.createElement('p'), { textContent: grup = x.g }));
      const a = Object.assign(document.createElement('a'), { href: x.u }), k = document.createElement('span');
      k.className = 'kare';
      if (x.k) k.append(Object.assign(document.createElement('img'), { src: x.k, alt: '', referrerPolicy: 'no-referrer' })); else k.textContent = x.ad[0].toLocaleUpperCase('tr');
      a.append(k, Object.assign(document.createElement('b'), { textContent: x.ad }), Object.assign(document.createElement('small'), { textContent: x.alt }));
      liste.append(a);
    }
    if (!l.length) liste.append(Object.assign(document.createElement('p'), { textContent: 'Sonuç yok' }));
    sec2(0);
  };
  const sec2 = n => {
    const l = liste.querySelectorAll('a');
    secili = Math.max(0, Math.min(l.length - 1, n));
    l.forEach((a, i) => a.classList.toggle('secili', i === secili));
    l[secili]?.scrollIntoView({ block: 'nearest' });
  };
  const ac = async () => {
    if (palet.open) return;
    giris.value = '';
    palet.showModal();
    try { veri ??= await (await fetch('index.php?s=ara')).json(); yaz(); } catch { liste.textContent = 'Liste alınamadı. Sayfayı yenileyip tekrar dene.'; }
  };
  $('[data-palet]').addEventListener('click', ac);
  $('[data-palet-ac]')?.addEventListener('click', ac);
  addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); ac(); } });
  giris.addEventListener('input', () => veri && yaz());
  giris.addEventListener('keydown', e => {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); sec2(secili + (e.key === 'ArrowDown' ? 1 : -1)); }
    if (e.key === 'Enter') liste.querySelectorAll('a')[secili]?.click();
  });
}
// Pencerenin dışına tıklayınca kapanır.
document.querySelectorAll('#palet, #ekle').forEach(d => d.addEventListener('click', e => { if (e.target === d) d.close(); }));

/* ---------- Tablo: sıralama, arama, süzme ---------- */
const govde = $('#videolar');
if (govde) {
  const basliklar = [...govde.closest('table').querySelectorAll('th')];
  basliklar.forEach((th, i) => $('button', th)?.addEventListener('click', () => {
    const yon = th.getAttribute('aria-sort') === 'descending' ? 1 : -1;
    basliklar.forEach(x => x.removeAttribute('aria-sort'));
    th.setAttribute('aria-sort', yon < 0 ? 'descending' : 'ascending');
    const d = r => r.cells[i].dataset.d;
    govde.append(...[...govde.rows].sort((a, b) => yon * d(a).localeCompare(d(b), 'tr', { numeric: true }) || 0));
  }));
  let durumu = '';
  const suz = () => {
    const q = ($('#ara')?.value ?? '').trim().toLocaleLowerCase('tr');
    let n = 0;
    for (const r of govde.rows) {
      r.hidden = !((!durumu || r.dataset.durum === durumu) && r.dataset.ad.includes(q));
      if (!r.hidden) n++;
    }
    $('#sonuc-yok').hidden = n > 0;
  };
  $('#ara')?.addEventListener('input', suz);
  document.querySelectorAll('[data-suz]').forEach(d => d.addEventListener('click', () => { durumu = d.dataset.suz; sec('[data-suz]', d); suz(); }));
}
function sec(grup, secilen) { document.querySelectorAll(grup).forEach(x => x.setAttribute('aria-pressed', x === secilen)); }

/* ---------- İzlenme grafiği ---------- */
const kutu = $('#grafik');
if (kutu) {
  const veri = JSON.parse(kutu.dataset.veri), H = 260, SOL = 52, ALT = 28, UST = 12;
  const say = n => n.toLocaleString('tr-TR');
  const gunYaz = g => new Date(g + 'T12:00').toLocaleDateString('tr-TR', { day: 'numeric', month: 'short' });
  const yap = (t, o, ic) => { const e = document.createElementNS('http://www.w3.org/2000/svg', t); for (const k in o) e.setAttribute(k, o[k]); if (ic) e.textContent = ic; return e; };
  const ipucu = document.createElement('div');
  ipucu.className = 'ipucu';
  ipucu.hidden = true;
  let gun = 30;
  const ciz = () => {
    const d = veri.slice(-gun), W = kutu.clientWidth, enb = Math.max(1, ...d.map(x => x[1]));
    // Eksen adımı 1, 2 ya da 5'in katı olur.
    const ham = enb / 4, us = 10 ** Math.floor(Math.log10(ham)), adim = Math.max(1, [1, 2, 5, 10].find(k => k * us >= ham) * us), tepe = adim * Math.ceil(enb / adim);
    const x = i => SOL + i * (W - SOL - 8) / Math.max(1, d.length - 1), y = v => UST + (H - ALT - UST) * (1 - v / tepe);
    const s = yap('svg', { width: W, height: H, role: 'img', 'aria-label': `Günlük izlenme, son ${d.length} gün, en yüksek ${say(enb)}` });
    for (let v = 0; v <= tepe; v += adim) {
      s.append(yap('line', { x1: SOL, x2: W, y1: y(v), y2: y(v), class: 'izgara' }));
      s.append(yap('text', { x: SOL - 10, y: y(v) + 4, 'text-anchor': 'end' }, v >= 1000 ? say(v / 1000) + ' B' : say(v)));
    }
    const atla = Math.ceil(d.length / Math.max(2, Math.floor(W / 95)));
    for (let i = d.length - 1; i >= 0; i -= atla) s.append(yap('text', { x: x(i), y: H - 6, 'text-anchor': i === d.length - 1 ? 'end' : i === 0 ? 'start' : 'middle' }, gunYaz(d[i][0])));
    const p = d.map((v, i) => `${x(i).toFixed(1)} ${y(v[1]).toFixed(1)}`).join('L');
    s.append(yap('path', { d: `M${x(0)} ${y(0)}L${p}L${x(d.length - 1)} ${y(0)}z`, class: 'alan' }), yap('path', { d: 'M' + p, class: 'cizgi' }));
    const cizgi = yap('line', { y1: UST, y2: y(0), class: 'imlec', visibility: 'hidden' }), nokta = yap('circle', { r: 4.5, class: 'nokta-g', visibility: 'hidden' });
    s.append(cizgi, nokta);
    s.onpointermove = e => {
      const i = Math.min(d.length - 1, Math.max(0, Math.round((e.clientX - s.getBoundingClientRect().left - SOL) / ((W - SOL - 8) / Math.max(1, d.length - 1)))));
      cizgi.setAttribute('x1', x(i)); cizgi.setAttribute('x2', x(i));
      nokta.setAttribute('cx', x(i)); nokta.setAttribute('cy', y(d[i][1]));
      [cizgi, nokta].forEach(n => n.setAttribute('visibility', 'visible'));
      ipucu.hidden = false;
      ipucu.textContent = `${gunYaz(d[i][0])}: ${say(d[i][1])} izlenme`;
      ipucu.style.left = Math.min(W - ipucu.offsetWidth, Math.max(0, x(i) - ipucu.offsetWidth / 2)) + 'px';
      ipucu.style.top = Math.max(0, y(d[i][1]) - 46) + 'px';
    };
    s.onpointerleave = () => { ipucu.hidden = true; [cizgi, nokta].forEach(n => n.setAttribute('visibility', 'hidden')); };
    kutu.replaceChildren(s, ipucu);
    $('#grafik-ozet').textContent = `Son ${d.length} günde ${say(d.reduce((t, v) => t + v[1], 0))} izlenme`;
  };
  document.querySelectorAll('[data-gun]').forEach(b => b.addEventListener('click', () => { gun = +b.dataset.gun; sec('[data-gun]', b); ciz(); }));
  new ResizeObserver(ciz).observe(kutu);
}

/* ---------- Video sayfası ---------- */
const sayfa = $('#video');
if (sayfa) {
  const form = $('#video-form'), durum = $('#kayit-durum');
  let kirli = false, yuk = null;

  const hataYaz = h => { durum.className = 'hata'; durum.textContent = h.message; durum.scrollIntoView({ block: 'nearest' }); };
  const kaydet = async () => {
    const j = await gonder('video_kaydet', new FormData(form));
    kirli = false;
    $('#kayit-cubuk').hidden = true;
    if (sayfa.dataset.id === '0') {
      sayfa.dataset.id = form.elements.id.value = j.id;
      history.replaceState(null, '', 'index.php?s=video&id=' + j.id);
    }
    form.elements.sira.value = j.sira;
    $('#sayfa-baslik').textContent = form.elements.baslik.value;
  };
  form.addEventListener('input', e => { if (e.target.type === 'file') return; kirli = true; $('#kayit-cubuk').hidden = false; durum.textContent = ''; durum.className = ''; });
  form.addEventListener('submit', async e => {
    e.preventDefault();
    durum.className = '';
    durum.textContent = 'Kaydediliyor…';
    try { await kaydet(); durum.textContent = 'Kaydedildi'; } catch (h) { hataYaz(h); }
  });

  const ilkKayit = async dosya => {
    if (!form.elements.baslik.value.trim()) {
      if (!dosya) { form.elements.baslik.focus(); throw new Error('Önce başlığı yaz.'); }
      form.elements.baslik.value = dosya.name.replace(/\.[^.]+$/, '').replace(/_+/g, ' ').slice(0, 200);
    }
    await kaydet();
  };

  /* Kapak: tarayıcıda 1280 piksele küçültülüp JPEG gönderilir */
  const kapakGonder = async (kaynak, g, y, oto) => {
    const o = Math.min(1, 1280 / g, 1280 / y), c = document.createElement('canvas');
    c.width = Math.round(g * o); c.height = Math.round(y * o);
    c.getContext('2d').drawImage(kaynak, 0, 0, c.width, c.height);
    const b = await new Promise(r => c.toBlob(r, 'image/jpeg', .85));
    const j = await gonder('kapak', alanlar({ d: b }), '&id=' + sayfa.dataset.id + (oto ? '&oto=1' : ''));
    if (j.url) { const i = $('#kapak'); i.src = j.url; i.hidden = false; }
  };
  $('#kapak-dosya').addEventListener('change', async e => {
    const d = e.target.files[0];
    e.target.value = '';
    if (!d) return;
    try {
      const b = await createImageBitmap(d).catch(() => { throw new Error('Bu görsel açılamadı. JPG ya da PNG seç.'); });
      if (sayfa.dataset.id === '0') await ilkKayit(null);
      await kapakGonder(b, b.width, b.height, false);
    } catch (h) { hataYaz(h); }
  });

  /* Süre ve otomatik kapak için dosyayı yerelde açar; tarayıcı açamazsa sessizce geçer */
  const incele = dosya => new Promise(coz => {
    const v = document.createElement('video');
    const bitir = s => { clearTimeout(z); coz(s); };
    const z = setTimeout(() => bitir({ sure: Math.round(v.duration) || 0 }), 8000);
    v.muted = true;
    v.preload = 'auto';
    v.onerror = () => bitir({ sure: 0 });
    v.onloadeddata = () => { v.currentTime = Math.min(v.duration * .1, 60) || 0; };
    v.onseeked = () => bitir({ sure: Math.round(v.duration) || 0, video: v });
    v.src = URL.createObjectURL(dosya);
  });

  /* Parçalı yükleme */
  const boyut = b => b >= 2 ** 30 ? (b / 2 ** 30).toFixed(1).replace('.', ',') + ' GB' : Math.round(b / 2 ** 20) + ' MB';
  const kalan = s => s > 5400 ? Math.round(s / 3600) + ' saat' : s > 90 ? Math.round(s / 60) + ' dakika' : Math.max(1, Math.round(s)) + ' saniye';
  const bilgi = (m, hata) => { $('#yuk-bilgi').textContent = m; $('#yuk-bilgi').className = hata ? 'hata' : ''; };
  const goster = (is, konum) => {
    const y = Math.min(100, konum / is.dosya.size * 100);
    $('#yuzde').textContent = '%' + Math.floor(y);
    $('#cubuk').value = y;
  };

  // XHR: 8 MB'lık parça içinde de ilerleme görünsün diye.
  const parcaGonder = (is, id, konum, blob) => new Promise((coz, red) => {
    const x = is.x = new XMLHttpRequest();
    x.open('POST', `index.php?islem=yukle_parca&id=${id}&konum=${konum}&sure=${is.sure}`);
    x.setRequestHeader('X-CSRF', csrf);
    x.timeout = 600000;
    x.upload.onprogress = e => goster(is, konum + Math.min(e.loaded, blob.size));
    x.onload = () => {
      let j = null;
      try { j = JSON.parse(x.responseText); } catch { /* aşağıda ele alınır */ }
      if (j && (x.status === 200 || x.status === 409)) coz(j);
      else red(Object.assign(new Error(j?.hata || 'Sunucu yanıt vermedi (' + x.status + ').'), { gecici: (x.status >= 500 && x.status !== 507) || x.status === 408 || x.status === 429 }));
    };
    x.onerror = x.ontimeout = () => red(Object.assign(new Error('Bağlantı koptu.'), { gecici: true }));
    x.onabort = () => red(new Error('Durduruldu'));
    x.send(alanlar({ d: blob }));
  });

  async function yukle(is) {
    const id = sayfa.dataset.id, d = is.dosya;
    // Her başlatma ayrı bir "tur"; duraklat/devam peş peşe basılırsa eski tur kendini bırakır.
    const tur = is.tur = {}, gecerli = () => is === yuk && is.tur === tur;
    $('#duraklat').textContent = 'Duraklat';
    for (let deneme = 0; ;) {
      try {
        const j = await gonder('yukle_basla', alanlar({ id, dosya_adi: d.name, boyut: d.size, iz: d.lastModified }));
        if (!gecerli()) return;
        let konum = j.konum, bitti = false;
        const t0 = performance.now(), k0 = konum;
        goster(is, konum);
        bilgi(konum ? `${boyut(konum)} zaten yüklenmişti, devam ediyor` : 'Yükleme başladı');
        while (!bitti) {
          const r = await parcaGonder(is, id, konum, d.slice(konum, konum + j.parca));
          if (!gecerli()) return;
          deneme = 0;
          konum = r.konum;
          bitti = r.bitti;
          goster(is, konum);
          const hiz = (konum - k0) / ((performance.now() - t0) / 1000);
          if (hiz > 0) bilgi(`${boyut(konum)} / ${boyut(d.size)}, saniyede ${(hiz / 2 ** 20).toFixed(1).replace('.', ',')} MB, yaklaşık ${kalan((d.size - konum) / hiz)} kaldı`);
        }
        yuk = null;
        if (kirli) await kaydet().catch(h => { hataYaz(h); });
        if (kirli) return bilgi('Video yüklendi. Bilgileri kaydedip sayfayı yenile.');
        return location.reload();
      } catch (h) {
        if (!gecerli()) return;
        if ((h.gecici || h instanceof TypeError) && ++deneme <= 30) {
          const bekle = Math.min(30, 2 ** deneme);
          bilgi(`Bağlantı koptu, ${bekle} saniye sonra kendiliğinden devam edecek`);
          await new Promise(r => setTimeout(r, bekle * 1000));
          if (!gecerli()) return;
        } else {
          is.tur = null;
          $('#duraklat').textContent = 'Tekrar dene';
          return bilgi(h.message, true);
        }
      }
    }
  }

  async function dosyaSec(d) {
    if (!d || yuk) return;
    if (!/\.(mp4|m4v|mov|mkv|webm|avi)$/i.test(d.name)) return hataYaz(new Error('Bu dosya türü desteklenmiyor. MP4, MOV, MKV, WEBM ya da AVI seç.'));
    const is = yuk = { dosya: d, sure: 0 };
    $('#sec').hidden = true;
    $('#ilerleme').hidden = false;
    $('#yuk-ad').textContent = d.name + ', ' + boyut(d.size);
    bilgi('Dosya hazırlanıyor');
    try {
      if (sayfa.dataset.id === '0') await ilkKayit(d);
      const b = await incele(d);
      is.sure = b.sure;
      if (b.video?.videoWidth) await kapakGonder(b.video, b.video.videoWidth, b.video.videoHeight, true).catch(() => {});
      if (b.video) URL.revokeObjectURL(b.video.src);
    } catch (h) {
      yuk = null;
      $('#sec').hidden = false;
      $('#ilerleme').hidden = true;
      return hataYaz(h);
    }
    if (is === yuk && !is.beklet) yukle(is);
  }

  $('#dosya').addEventListener('change', e => { dosyaSec(e.target.files[0]); e.target.value = ''; });
  $('#duraklat').addEventListener('click', () => {
    if (!yuk) return;
    if (yuk.tur || !yuk.beklet && !yuk.x) {
      yuk.tur = null;
      yuk.beklet = true;
      yuk.x?.abort();
      $('#duraklat').textContent = 'Devam et';
      return bilgi('Duraklatıldı');
    }
    yuk.beklet = false;
    yukle(yuk);
  });
  $('#iptal').addEventListener('click', async () => {
    if (!yuk || !await onayla('Şimdiye kadar yüklenen kısım silinecek.', 'Yüklemeyi iptal et') || !yuk) return;
    const x = yuk.x;
    yuk = null;
    x?.abort();
    await gonder('yukle_iptal', alanlar({ id: sayfa.dataset.id })).catch(() => {});
    location.reload();
  });

  // Dosya yanlış yere bırakılırsa tarayıcı sayfadan ayrılmasın.
  const birak = $('#birak');
  ['dragover', 'drop'].forEach(o => addEventListener(o, e => e.preventDefault()));
  birak.addEventListener('dragover', () => birak.classList.add('ustunde'));
  birak.addEventListener('dragleave', () => birak.classList.remove('ustunde'));
  birak.addEventListener('drop', e => { birak.classList.remove('ustunde'); dosyaSec(e.dataTransfer.files[0]); });
  /* YouTube'a gönderme: dosyayı sunucu yollar, sayfa bölümleri sırayla ister */
  let gidiyor = false, durdur = false;
  const yt = $('#yt-panel'), ytForm = $('#yt-form');
  const ytGonder = async () => {
    if (gidiyor) return;
    gidiyor = true;
    $('#yt-hazir').hidden = $('#yt-tekrar').hidden = true;
    $('#yt-ilerleme').hidden = false;
    const yaz = (m, hata) => { $('#yt-bilgi').textContent = m; $('#yt-bilgi').className = hata ? 'hata' : ''; };
    yaz('Bağlanıyor. Sayfayı kapatırsan sunucu en geç bir saat içinde kaldığı yerden devam eder.');
    let t0 = 0, k0 = 0;
    for (let deneme = 0; !durdur;) {
      try {
        const j = await gonder('yt_surdur', alanlar({ id: sayfa.dataset.id }));
        deneme = 0;
        if (j.bitti) { gidiyor = kirli = false; return location.reload(); }
        const y = j.konum / j.toplam * 100, hiz = t0 ? (j.konum - k0) / ((performance.now() - t0) / 1000) : 0;
        if (!t0) { t0 = performance.now(); k0 = j.konum; }
        $('#yt-yuzde').textContent = '%' + Math.floor(y);
        $('#yt-cubuk').value = y;
        yaz(`${boyut(j.konum)} / ${boyut(j.toplam)}${hiz > 0 ? `, yaklaşık ${kalan((j.toplam - j.konum) / hiz)} kaldı` : ''}. Sayfayı kapatırsan sunucu en geç bir saat içinde kaldığı yerden devam eder.`);
      } catch (h) {
        if (durdur) break;
        if ((h.gecici || h instanceof TypeError) && ++deneme <= 20) {
          yaz('Bağlantı koptu, kendiliğinden tekrar deneniyor');
          await new Promise(r => setTimeout(r, Math.min(30, 2 ** deneme) * 1000));
        } else { yaz(h.message, true); $('#yt-tekrar').hidden = false; break; }
      }
    }
    gidiyor = false;
  };
  if (yt) {
    $('#yt-devam')?.addEventListener('click', ytGonder);
    $('#yt-tekrar')?.addEventListener('click', () => location.reload());
    yt.querySelectorAll('[data-yt-iptal]').forEach(b => b.addEventListener('click', async () => {
      if (!await onayla('Gönderilen kısım silinecek, film YouTube\'a gitmeyecek.', 'Gönderimi iptal et')) return;
      durdur = true;
      b.disabled = true;
      while (gidiyor) await new Promise(r => setTimeout(r, 200));
      await gonder('yt_iptal', alanlar({ id: sayfa.dataset.id })).catch(() => {});
      location.reload();
    }));
  }
  if (ytForm) {
    $('#yt-gizlilik').addEventListener('change', e => { $('#yt-zaman').hidden = e.target.value !== 'zamanla'; });
    ytForm.addEventListener('submit', async e => {
      e.preventDefault();
      const d = $('.ana', ytForm);
      d.disabled = true;
      $('#yt-hata').textContent = '';
      try {
        if (kirli) await kaydet();
        const f = new FormData(ytForm);
        f.append('id', sayfa.dataset.id);
        await gonder('yt_basla', f);
        $('#yt-gonder').close();
        ytGonder();
      } catch (h) { $('#yt-hata').textContent = h.message; }
      d.disabled = false;
    });
  }
  addEventListener('beforeunload', e => { if (kirli || yuk || gidiyor) e.preventDefault(); });
}

/* ---------- Toplam izlenme sayacı ---------- */
if (!matchMedia('(prefers-reduced-motion: reduce)').matches) document.querySelectorAll('[data-say]').forEach(sayac => {
  const son = +sayac.dataset.say, t0 = performance.now(), sure = 1400;
  const kare = t => {
    const o = Math.min(1, (t - t0) / sure);
    sayac.textContent = Math.round(son * (1 - (1 - o) ** 4)).toLocaleString('tr-TR');
    if (o < 1) requestAnimationFrame(kare);
  };
  requestAnimationFrame(kare);
});

/* ---------- Giriş doğrulaması ---------- */
const qr = $('[data-qr]');
if (qr && typeof qrcode === 'function') {
  const q = qrcode(0, 'M');
  q.addData(qr.dataset.qr);
  q.make();
  qr.append(Object.assign(document.createElement('img'), { src: q.createDataURL(6, 12), alt: 'Doğrulama uygulamasıyla okutulacak kare kod' }));
}
if ($('[data-tg-bekle]')) {
  const bak = setInterval(async () => {
    if (document.hidden) return;
    try { if ((await gonder('tg_durum', alanlar({}))).bagli) { clearInterval(bak); location.href = $('[data-tg-bekle]').dataset.tgBekle; } } catch { /* bir sonraki denemede bakılır */ }
  }, 3000);
}

/* ---------- Harf sayacı ---------- */
document.querySelectorAll('[data-sinir]').forEach(a => {
  const s = Object.assign(document.createElement('small'), { className: 'harf' }), ust = +a.dataset.sinir;
  const yaz = () => { const n = [...a.value].length; s.textContent = `${n} / ${ust}` + (n > ust ? ', YouTube bu kadar uzununu almaz' : ''); s.classList.toggle('hata', n > ust); };
  a.after(s);
  a.addEventListener('input', yaz);
  yaz();
});

/* ---------- Takvim: sürükleyip güne bırakma ---------- */
if ($('.takvim')) {
  let film = null;
  document.addEventListener('dragstart', e => { film = e.target.closest?.('[data-film]'); if (film) { e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', film.dataset.film); film.classList.add('tasiniyor'); } });
  document.addEventListener('dragend', () => { film?.classList.remove('tasiniyor'); film = null; document.querySelectorAll('.ustunde').forEach(x => x.classList.remove('ustunde')); });
  document.querySelectorAll('[data-gun-birak]').forEach(g => {
    g.addEventListener('dragover', e => { if (!film) return; e.preventDefault(); g.classList.add('ustunde'); });
    g.addEventListener('dragleave', e => { if (!g.contains(e.relatedTarget)) g.classList.remove('ustunde'); });
    g.addEventListener('drop', async e => {
      if (!film) return;
      e.preventDefault();
      const f = film, eski = f.parentElement, yer = f.nextSibling, uyari = $('#takvim-hata');
      if (g.contains(f)) return;
      (g.querySelector('.t-liste') || g).append(f);
      uyari.hidden = true;
      try { await gonder('takvim', alanlar({ id: f.dataset.film, tarih: g.dataset.gunBirak })); }
      catch (h) { eski.insertBefore(f, yer); uyari.textContent = h.message; uyari.hidden = false; }
    });
  });
}

/* ---------- Yayın planı: hazır seçimler ---------- */
document.querySelectorAll('[data-plan]').forEach(b => b.addEventListener('click', () => {
  const g = b.dataset.plan.split(',');
  for (let i = 1; i <= 7; i++) document.querySelector(`#d-plan [name=g${i}]`).checked = g.includes(String(i));
}));

/* ---------- Claude promptları ---------- */
document.querySelectorAll('[data-cl]').forEach(k => {
  const pre = () => [...k.querySelectorAll('pre')].find(p => !p.hidden);
  k.querySelectorAll('[data-cl-tur]').forEach(b => b.addEventListener('click', () => {
    k.querySelectorAll('[data-cl-tur]').forEach(x => x.setAttribute('aria-pressed', x === b));
    k.querySelectorAll('pre').forEach(p => { p.hidden = p.dataset.t !== b.dataset.clTur; });
  }));
  k.querySelector('[data-cl-kopya]').addEventListener('click', async e => {
    const b = e.currentTarget, p = pre();
    try { await navigator.clipboard.writeText(p.textContent); b.textContent = 'Kopyalandı'; }
    catch { getSelection().selectAllChildren(p); b.textContent = 'Seçildi, Ctrl C yap'; }
    setTimeout(() => { b.textContent = 'Kopyala'; }, 2500);
  });
});
$('#cl-sec')?.addEventListener('change', e => document.querySelectorAll('[data-cl]').forEach(k => { k.hidden = k.dataset.cl !== e.target.value; }));

/* ---------- Sağ altta canlı yükleme kutusu ---------- */
if (document.body.classList.contains('icerde')) {
  const isler = new Map(), sayfa = new URLSearchParams(location.search);
  const bellek = { al() { try { return JSON.parse(sessionStorage.akis || '{}'); } catch { return {}; } }, yaz(o) { try { sessionStorage.akis = JSON.stringify(o); } catch { /* gizli pencere */ } } };
  const eski = bellek.al(), gizli = new Set(eski.gizli || []), gorulen = new Set(eski.gorulen || []);
  let kucuk = !!eski.kucuk, kutu, saat, ilk = true;
  (eski.suren || []).forEach(id => isler.set(id, { ornek: [] }));
  const el = (t, c, m) => { const e = document.createElement(t); if (c) e.className = c; if (m !== undefined) e.textContent = m; return e; };
  const boy = b => b >= 1073741824 ? (b / 1073741824).toFixed(1).replace('.', ',') + ' GB' : Math.round(b / 1048576) + ' MB';
  const suren = h => h === 'geliyor' || h === 'gidiyor' || h === 'bekliyor' || h === 'gbekliyor';
  const YAZI = { geliyor: 'Panele geliyor', gidiyor: "YouTube'a gidiyor", bekliyor: 'Durakladı, devamı bekleniyor', gbekliyor: 'Durakladı, kendiliğinden sürecek', geldi: 'Panele geldi', gitti: "YouTube'a gitti", hata: 'Durdu', iptal: 'İptal edildi' };
  const kaydet = () => bellek.yaz({ kucuk, gizli: [...gizli], gorulen: [...gorulen], suren: [...isler].filter(([, i]) => !i.bitti).map(([id]) => id) });
  // Bu sayfa aynı filmin yüzdesini zaten gösteriyorsa ikinci kez gösterilmez.
  const burada = v => (sayfa.get('s') === 'video' && +sayfa.get('id') === v.id && ['#ilerleme', '#yt-ilerleme'].some(s => $(s) && !$(s).hidden)) || (sayfa.get('s') === 'toplu' && !v.claude && v.hal === 'geliyor');
  const kur = () => {
    kutu = el('section', 'akis'); kutu.setAttribute('aria-label', 'Süren yüklemeler');
    const b = el('button', 'akis-ust'); b.type = 'button';
    b.append(el('i', 'akis-nokta'), el('b'), el('strong'), el('span', 'akis-ok'));
    b.onclick = () => { kucuk = !kucuk; kaydet(); ciz(); };
    const duyuru = el('p', 'gizli'); duyuru.setAttribute('role', 'status');
    kutu.append(b, el('ul'), duyuru);
    document.body.append(kutu);
  };
  const satir = (v, i) => {
    if (!i.li) {
      i.li = el('li');
      const a = el('a'); a.href = v.url;
      const u = el('span', 'akis-ad'); u.append(el('b'), el('small'));
      a.append(u, el('strong'));
      const x = el('button', 'simge akis-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Kapat');
      x.onclick = () => { gizli.add(v.id); isler.delete(v.id); kaydet(); ciz(); };
      const p = el('progress'); p.max = 100; p.setAttribute('aria-label', v.ad + ' ilerlemesi');
      i.li.append(a, x, p, el('p'));
    }
    const li = i.li, sur = suren(v.hal), y = v.toplam ? Math.floor(v.simdi / v.toplam * 100) : 0;
    li.dataset.hal = v.hal;
    $('.akis-ad b', li).textContent = v.ad;
    $('.akis-ad small', li).textContent = v.kanal;
    $('strong', li).textContent = sur ? '%' + y : v.hal === 'geldi' || v.hal === 'gitti' ? '✓' : '!';
    $('progress', li).hidden = !sur; $('progress', li).value = y;
    $('.akis-x', li).hidden = sur;
    let n = v.hal === 'geliyor' && v.claude ? "Claude'dan geliyor" : YAZI[v.hal];
    if (v.hal === 'hata' && v.not) n += ': ' + v.not;
    if (sur && v.toplam) n += ', ' + boy(v.simdi) + ' / ' + boy(v.toplam);
    // Hız, son bir dakikanın ortalamasıdır; parça parça geldiği için anlık hız zıplar.
    const o = i.ornek, d = o.length > 1 ? (o[o.length - 1][0] - o[0][0]) / 1000 : 0, h = d >= 6 ? (v.simdi - o[0][1]) / d : 0;
    if (h > 0 && (v.hal === 'geliyor' || v.hal === 'gidiyor')) { const k = (v.toplam - v.simdi) / h; n += k < 60 ? ', bir dakikadan az kaldı' : ', yaklaşık ' + (k >= 5400 ? Math.round(k / 3600) + ' saat' : Math.round(k / 60) + ' dakika') + ' kaldı'; }
    $('p', li).textContent = n;
    return li;
  };
  const ciz = () => {
    const l = [...isler.values()].filter(i => i.v && !burada(i.v));
    if (!l.length) { if (kutu) kutu.hidden = true; return; }
    if (!kutu) kur();
    kutu.hidden = false;
    const s = l.filter(i => suren(i.v.hal)), gelen = s.filter(i => /^(geliyor|bekliyor)$/.test(i.v.hal)).length;
    kutu.classList.toggle('kucuk', kucuk);
    kutu.classList.toggle('dur', !s.some(i => i.v.hal === 'geliyor' || i.v.hal === 'gidiyor'));
    const ust = $('.akis-ust', kutu);
    ust.setAttribute('aria-expanded', !kucuk);
    $('b', ust).textContent = !s.length ? (l.some(i => i.v.hal === 'hata') ? 'Bir video durdu' : 'Tamamlandı') : gelen === s.length ? (gelen > 1 ? gelen + ' yeni video geliyor' : 'Yeni video geliyor') : gelen ? s.length + ' video işleniyor' : (s.length > 1 ? s.length + ' video ' : 'Video ') + "YouTube'a gidiyor";
    const t = s.reduce((a, i) => a + i.v.toplam, 0);
    $('strong', ust).textContent = kucuk && t ? '%' + Math.floor(s.reduce((a, i) => a + i.v.simdi, 0) / t * 100) : '';
    const ul = $('ul', kutu), yeni = l.map(i => satir(i.v, i));
    if (yeni.length !== ul.children.length || yeni.some((e, n) => ul.children[n] !== e)) ul.replaceChildren(...yeni);
  };
  const bak = async () => {
    clearTimeout(saat);
    if (document.hidden) return; // Sekmeye dönünce hemen bakılır
    try {
      const sor = [...isler].filter(([, i]) => !i.bitti).map(([id]) => id).join(',');
      const c = await fetch('index.php?s=akis' + (sor ? '&sor=' + sor : ''));
      if (c.status === 403) return; // Oturum kapanmış
      const j = await c.json();
      if ('surpriz' in document.body.dataset && !j.acik) { location.href = 'index.php'; return; } // Süre doldu, açık kalan sayfa da kapanır
      const simdi = Date.now(), gelenler = new Set();
      for (const v of j.isler || []) {
        gelenler.add(v.id);
        if (suren(v.hal)) { if (gizli.delete(v.id)) kaydet(); } else if (gizli.has(v.id)) continue;
        const i = isler.get(v.id) || { ornek: [] };
        if (i.v && (i.v.hal !== v.hal || v.simdi < i.v.simdi)) i.ornek = [];
        i.v = v; i.bitti = !suren(v.hal);
        if (!i.bitti) { i.ornek.push([simdi, v.simdi]); while (i.ornek.length > 2 && simdi - i.ornek[0][0] > 60000) i.ornek.shift(); }
        isler.set(v.id, i);
        if (suren(v.hal) && !gorulen.has(v.id)) { gorulen.add(v.id); kucuk = false; if (!ilk) setTimeout(() => kutu && ($('[role=status]', kutu).textContent = 'Yeni video geliyor: ' + v.ad), 100); }
        if (v.hal === 'geldi' || v.hal === 'gitti') gorulen.delete(v.id);
      }
      for (const [id, i] of isler) if (!gelenler.has(id) && !i.bitti) isler.delete(id);
      ilk = false; kaydet(); ciz();
    } catch { /* bağlantı gelince yeniden denenir */ }
    saat = setTimeout(bak, [...isler.values()].some(i => !i.bitti) ? 3000 : 12000);
  };
  document.addEventListener('visibilitychange', () => { if (!document.hidden) bak(); });
  bak();
}
