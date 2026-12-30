'use strict';
/* Analiz grafikleri: film haritası ve izleyici tutma eğrisi */
{
  const NS = 'http://www.w3.org/2000/svg';
  const yap = (t, o, ic) => { const e = document.createElementNS(NS, t); for (const k in o) e.setAttribute(k, o[k]); if (ic !== undefined) e.textContent = ic; return e; };
  const kisa = n => n >= 1e6 ? (n / 1e6).toLocaleString('tr-TR', { maximumFractionDigits: 1 }) + ' Mn' : n >= 1e3 ? (n / 1e3).toLocaleString('tr-TR', { maximumFractionDigits: 1 }) + ' B' : n.toLocaleString('tr-TR');
  const ipucuYap = k => { const d = Object.assign(document.createElement('div'), { className: 'ipucu', hidden: true }); k.append(d); return d; };
  const orta = l => { const s = [...l].sort((a, b) => a - b), n = s.length; return n % 2 ? s[n >> 1] : (s[n / 2 - 1] + s[n / 2]) / 2; };
  $('#a-kanal')?.addEventListener('change', e => { location.href = e.target.value; });

  const h = $('#harita');
  if (h) {
    const v = JSON.parse(h.dataset.veri), H = 380, SOL = 50, ALT = 34, UST = 14, SAG = 14;
    const lx = v.map(d => Math.log10(Math.max(1, d.x))), x0 = Math.min(...lx) - .08, x1 = Math.max(...lx) + .08;
    const y1 = Math.max(...v.map(d => d.y)) * 1.08 || 1, y0 = Math.max(0, Math.min(...v.map(d => d.y)) * .9);
    const ciz = () => {
      const W = h.clientWidth;
      if (!W) return;
      const X = n => SOL + (Math.log10(Math.max(1, n)) - x0) / (x1 - x0) * (W - SOL - SAG), Y = n => UST + (y1 - n) / (y1 - y0) * (H - UST - ALT);
      const s = yap('svg', { width: W, height: H, role: 'group', 'aria-label': 'Film haritası, ' + v.length + ' film' });
      const ox = X(orta(v.map(d => d.x))), oy = Y(orta(v.map(d => d.y)));
      s.append(yap('rect', { x: SOL, y: UST, width: Math.max(0, ox - SOL), height: Math.max(0, oy - UST), class: 'bolge' }));
      for (let i = 0; i <= 4; i++) { const n = y0 + (y1 - y0) * i / 4; s.append(yap('line', { x1: SOL, x2: W - SAG, y1: Y(n), y2: Y(n), class: 'izgara' }), yap('text', { x: SOL - 9, y: Y(n) + 4, 'text-anchor': 'end' }, '%' + n.toLocaleString('tr-TR', { maximumFractionDigits: y1 < 12 ? 1 : 0 }))); }
      let son = -99;
      for (let us = Math.floor(x0); us <= x1; us++) for (const k of [1, 2, 5]) { const n = k * 10 ** us, l = Math.log10(n); if (l < x0 || l > x1 || X(n) - son < 58) continue; son = X(n); s.append(yap('text', { x: son, y: H - 10, 'text-anchor': 'middle' }, kisa(n))); }
      s.append(yap('line', { x1: ox, x2: ox, y1: UST, y2: H - ALT, class: 'orta' }), yap('line', { x1: SOL, x2: W - SAG, y1: oy, y2: oy, class: 'orta' }));
      if (W > 560) for (const [x, y, a, m] of [[SOL + 10, UST + 18, 'start', 'İyi ama az görülmüş'], [W - SAG - 8, UST + 18, 'end', 'Yıldızlar'], [W - SAG - 8, H - ALT - 10, 'end', 'Tıklanmış, tutmamış']]) s.append(yap('text', { x, y, 'text-anchor': a, class: 'kose' }, m));
      const ipucu = document.createElement('div');
      ipucu.className = 'ipucu harita-ipucu';
      ipucu.hidden = true;
      const nokta = v.map(d => { const c = yap('circle', { cx: X(d.x), cy: Y(d.y), r: 5.5, class: 'film-n' }); s.append(c); return c; });
      let sec = -1;
      const goster = i => {
        nokta[sec]?.classList.remove('secili');
        sec = i;
        ipucu.hidden = i < 0;
        s.style.cursor = i < 0 ? '' : 'pointer';
        if (i < 0) return;
        const d = v[i], b = document.createElement('b'), k = document.createElement('span');
        nokta[i].classList.add('secili');
        b.textContent = d.a;
        k.textContent = `${d.x.toLocaleString('tr-TR')} izlenme, %${d.y.toLocaleString('tr-TR', { maximumFractionDigits: 1 })} ${h.dataset.y}`;
        ipucu.replaceChildren(b, k);
        ipucu.style.left = Math.max(0, Math.min(W - ipucu.offsetWidth, X(d.x) - ipucu.offsetWidth / 2)) + 'px';
        ipucu.style.top = (Y(d.y) > 90 ? Y(d.y) - ipucu.offsetHeight - 12 : Y(d.y) + 14) + 'px';
      };
      // Noktanın tam üstüne gelmek gerekmez, en yakın film seçilir.
      s.addEventListener('pointermove', e => { const r = s.getBoundingClientRect(), px = e.clientX - r.left, py = e.clientY - r.top; let en = 900, i = -1; v.forEach((d, j) => { const u = (X(d.x) - px) ** 2 + (Y(d.y) - py) ** 2; if (u < en) { en = u; i = j; } }); if (i !== sec) goster(i); });
      s.addEventListener('pointerleave', () => goster(-1));
      s.addEventListener('click', () => { if (sec >= 0) location.href = v[sec].u; });
      h.replaceChildren(s, ipucu);
    };
    new ResizeObserver(ciz).observe(h);
  }

  const p = $('#tutma-panel');
  if (p) gonder('tutma', alanlar({ id: p.dataset.film })).then(j => {
    const k = $('#tutma'), e = j.egri, sure = +p.dataset.sure;
    document.dispatchEvent(new CustomEvent('tutma', { detail: j }));
    if (e.length < 5) { k.replaceChildren(Object.assign(document.createElement('p'), { className: 'soluk', textContent: 'Eğri için henüz yeterli izlenme yok.' })); return; }
    $('#tutma-yorum').replaceChildren(...j.yorum.map(m => Object.assign(document.createElement('li'), { textContent: m })));
    const H = 230, SOL = 46, ALT = 28, UST = 10, enb = Math.max(1, ...e.map(d => d[1]));
    const an = o => { const s = Math.round(o * sure); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); };
    const ciz = () => {
      const W = k.clientWidth, X = o => SOL + o * (W - SOL - 10), Y = n => UST + (1 - n / enb) * (H - UST - ALT);
      const s = yap('svg', { width: W, height: H });
      for (const n of [0, .25, .5, .75, 1]) s.append(yap('line', { x1: SOL, x2: W - 10, y1: Y(n), y2: Y(n), class: 'izgara' }), yap('text', { x: SOL - 8, y: Y(n) + 4, 'text-anchor': 'end' }, '%' + n * 100));
      for (let i = 0; i <= 4; i++) s.append(yap('text', { x: X(i / 4), y: H - 7, 'text-anchor': i === 0 ? 'start' : i === 4 ? 'end' : 'middle' }, an(i / 4)));
      const yol = e.map(d => `${X(d[0]).toFixed(1)} ${Y(d[1]).toFixed(1)}`).join('L');
      s.append(yap('path', { d: `M${X(e[0][0])} ${Y(0)}L${yol}L${X(e.at(-1)[0])} ${Y(0)}z`, class: 'alan' }), yap('path', { d: 'M' + yol, class: 'cizgi' }));
      const c = yap('line', { y1: UST, y2: Y(0), class: 'imlec', visibility: 'hidden' }), n = yap('circle', { r: 4.5, class: 'nokta-g', visibility: 'hidden' });
      s.append(c, n);
      k.replaceChildren(s);
      const ipucu = ipucuYap(k);
      s.onpointermove = o => { const q = (o.clientX - s.getBoundingClientRect().left - SOL) / (W - SOL - 10), d = e.reduce((a, b) => Math.abs(b[0] - q) < Math.abs(a[0] - q) ? b : a); c.setAttribute('x1', X(d[0])); c.setAttribute('x2', X(d[0])); n.setAttribute('cx', X(d[0])); n.setAttribute('cy', Y(d[1])); [c, n].forEach(z => z.setAttribute('visibility', 'visible')); ipucu.hidden = false; ipucu.textContent = `${an(d[0])}: izleyicinin %${Math.round(d[1] * 100)} kadarı`; ipucu.style.left = Math.max(0, Math.min(W - ipucu.offsetWidth, X(d[0]) - ipucu.offsetWidth / 2)) + 'px'; ipucu.style.top = Math.max(0, Y(d[1]) - 44) + 'px'; };
      s.onpointerleave = () => { ipucu.hidden = true; [c, n].forEach(z => z.setAttribute('visibility', 'hidden')); };
    };
    new ResizeObserver(ciz).observe(k);
  }).catch(h => { $('#tutma').replaceChildren(Object.assign(document.createElement('p'), { className: 'soluk', textContent: h.message })); });
}
/* Film akışı: kaynak, uzunluk, sonuç */
{
  const kok = $('#akis');
  if (kok) {
    const NS = 'http://www.w3.org/2000/svg', yap = (t, o, ic) => { const e = document.createElementNS(NS, t); for (const k in o) e.setAttribute(k, o[k]); if (ic !== undefined) e.textContent = ic; return e; };
    const ham = JSON.parse(kok.dataset.veri), H = kok.parentElement.clientWidth > 620 ? 440 : 330, GEN = 11, SIRA = ['Çok izlendi', 'Normal', 'Az izlendi'], UZ = ['10 dakikadan kısa', '10–12 dakika', '12–15 dakika', '15 dakikadan uzun'];
    const kisa = n => n >= 1e6 ? (n / 1e6).toLocaleString('tr-TR', { maximumFractionDigits: 1 }) + ' Mn' : n >= 1e4 ? (n / 1e3).toLocaleString('tr-TR', { maximumFractionDigits: 1 }) + ' B' : n.toLocaleString('tr-TR');
    let izl = true;
    const ciz = () => {
      const W = Math.max(620, kok.parentElement.clientWidth), v = ham.map(x => [...x]), say = {}, d = x => izl ? x[3] : 1;
      v.forEach(x => { say[x[0]] = (say[x[0]] || 0) + d(x); });
      // En büyük beş kaynak ayrı, kalanlar tek satırda. Sıra ölçü değişince kaymasın diye film sayısına göredir.
      const adet = {};
      ham.forEach(x => { adet[x[0]] = (adet[x[0]] || 0) + 1; });
      const ilk = Object.keys(adet).filter(a => a !== 'Serisiz filmler').sort((a, b) => adet[b] - adet[a]).slice(0, 5);
      v.forEach(x => { if (!ilk.includes(x[0]) && x[0] !== 'Serisiz filmler') x[0] = 'Diğerleri'; });
      const renk = a => { const i = ilk.indexOf(a); return i < 0 ? 'var(--s0)' : `var(--s${i + 1})`; };
      const SOL = 168, SAG = 124, xs = [SOL, (SOL + W - SAG) / 2, W - SAG - GEN];
      const sutun = [[...ilk, 'Diğerleri', 'Serisiz filmler'], UZ, SIRA].map((l, i) => l.map(a => ({ ad: a, i, n: v.reduce((t, x) => t + (x[i] === a ? d(x) : 0), 0) })).filter(x => x.n));
      const top = v.reduce((t, x) => t + d(x), 0), BOS = 13, ol = Math.min(...sutun.map(s => (H - 20 - BOS * (s.length - 1)) / top));
      sutun.forEach(s => { let y = 10 + (H - 20 - s.reduce((t, x) => t + x.n * ol, 0) - BOS * (s.length - 1)) / 2; s.forEach(x => { x.y = y; x.h = Math.max(3, x.n * ol); x.gir = x.cik = 0; y += x.n * ol + BOS; }); });
      const s = yap('svg', { width: W, height: H, role: 'img', 'aria-label': 'Film akışı: ' + sutun[2].map(x => `${x.ad} ${kisa(x.n)}`).join(', ') });
      const bul = (i, a) => sutun[i].find(x => x.ad === a), ipucu = Object.assign(document.createElement('div'), { className: 'ipucu', hidden: true });
      const bag = (i, r) => {
        for (const a of sutun[i]) for (const b of sutun[i + 1]) {
          // Renk kaynaktan gelir ve ikinci yarıda da korunur; hangi serinin nereye aktığı izlenebilir.
          const alt = i === 0 ? [[a.ad, v.filter(x => x[0] === a.ad && x[1] === b.ad)]] : sutun[0].map(k => [k.ad, v.filter(x => x[0] === k.ad && x[1] === a.ad && x[2] === b.ad)]);
          for (const [k, l] of alt) {
            const n = l.reduce((t, x) => t + d(x), 0), g = n * ol;
            if (!n) continue;
            const x1 = xs[i] + GEN, x2 = xs[i + 1], o = (x1 + x2) / 2, y1 = a.y + a.cik + g / 2, y2 = b.y + b.gir + g / 2;
            a.cik += g; b.gir += g;
            const p = yap('path', { d: `M${x1} ${y1}C${o} ${y1} ${o} ${y2} ${x2} ${y2}`, 'stroke-width': Math.max(1, g), style: `stroke:${renk(k)}`, class: 'bag', 'data-k': k });
            p.addEventListener('pointermove', e => { const q = kok.getBoundingClientRect(); ipucu.hidden = false; ipucu.textContent = `${i ? k + ', ' : ''}${a.ad} → ${b.ad}: ${kisa(n)} ${izl ? 'izlenme' : 'film'}`; ipucu.style.left = Math.max(0, Math.min(W - ipucu.offsetWidth, e.clientX - q.left - ipucu.offsetWidth / 2)) + 'px'; ipucu.style.top = Math.max(0, e.clientY - q.top - 44) + 'px'; s.querySelectorAll('.bag').forEach(z => z.classList.toggle('sonuk', z.dataset.k !== k)); });
            p.addEventListener('pointerleave', () => { ipucu.hidden = true; s.querySelectorAll('.sonuk').forEach(z => z.classList.remove('sonuk')); });
            s.append(p);
          }
        }
      };
      bag(0); bag(1);
      const kir = a => a.length > 21 ? a.slice(0, 20) + '…' : a;
      sutun.forEach((l, i) => l.forEach(x => {
        s.append(yap('rect', { x: xs[i], y: x.y, width: GEN, height: x.h, rx: 3, class: i === 2 ? ['iyi-k', 'orta-k', 'kotu-k'][SIRA.indexOf(x.ad)] : i ? 'orta-k' : '', style: i ? '' : `fill:${renk(x.ad)}` }));
        const tx = i === 0 ? xs[0] - 10 : xs[i] + GEN + 9, an = i === 0 ? 'end' : 'start', y = x.y + x.h / 2;
        s.append(yap('text', { x: tx, y: y - 1, 'text-anchor': an, class: 'ad' }, kir(x.ad)), yap('text', { x: tx, y: y + 14, 'text-anchor': an }, kisa(x.n) + (izl ? '' : ' film')));
      }));
      kok.replaceChildren(s, ipucu);
    };
    document.querySelectorAll('[data-akis]').forEach(b => b.addEventListener('click', () => { izl = b.dataset.akis === '1'; sec('[data-akis]', b); ciz(); }));
    new ResizeObserver(ciz).observe(kok.parentElement);
  }
}

/* Son 48 saat: üzerine gelinen saat başlıkta okunur */
document.querySelectorAll('.s48').forEach(k => {
  const b = $('[data-s48]', k), a = $('[data-s48-alt]', k), g = $('.s48-g', k);
  if (!g) return;
  const ilk = [b.textContent, a.textContent];
  const bul = e => { const r = g.getBoundingClientRect(), l = g.children, i = l[Math.max(0, Math.min(l.length - 1, Math.floor((e.clientX - r.left) / r.width * l.length)))]; $('.sec', g)?.classList.remove('sec'); i.classList.add('sec'); b.textContent = (+i.dataset.n).toLocaleString('tr-TR'); a.textContent = i.dataset.t; };
  g.addEventListener('pointermove', bul); g.addEventListener('pointerdown', bul);
  g.addEventListener('pointerleave', () => { $('.sec', g)?.classList.remove('sec'); [b.textContent, a.textContent] = ilk; });
});
/* Film sayfası: kaynak, ülke, abonelik, öneren videolar */
{
  const p = $('#film-veri');
  if (p) {
    const f = new FormData(); f.append('id', p.dataset.film);
    const el = (t, c, m) => { const e = document.createElement(t); if (c) e.className = c; if (m !== undefined) e.textContent = m; return e; };
    gonder('film_veri', f).then(j => {
      const k = $('.fv', p), o = [];
      for (const [ad, l] of [['Nereden geliyor?', j.veri.kaynak], ['Hangi ülke?', j.veri.ulke], ['Abone mi?', j.veri.abone]]) {
        if (!l?.length) continue;
        const t = l.reduce((a, x) => a + x[1], 0) || 1, d = el('div'), u = el('ul', 'fv-l');
        for (const [a, n] of l.slice(0, 6)) { const s = el('li'), y = n / t * 100, i = el('i'); i.style.setProperty('--b', y + '%'); s.append(el('span', '', a), el('b', '', '%' + y.toLocaleString('tr-TR', { maximumFractionDigits: y < 10 ? 1 : 0 })), i); u.append(s); }
        d.append(el('h3', '', ad), u); o.push(d);
      }
      if (j.veri.oneren?.length) {
        const d = el('div'), u = el('ul', 'onr');
        for (const [ad, n, yt] of j.veri.oneren) { const s = el('li'), a = el('a'), r = el('span', 'kare'), g = el('img'), y = el('span'); a.href = 'https://www.youtube.com/watch?v=' + encodeURIComponent(yt); a.target = '_blank'; a.rel = 'noopener'; g.src = 'https://i.ytimg.com/vi/' + encodeURIComponent(yt) + '/mqdefault.jpg'; g.alt = ''; g.loading = 'lazy'; r.append(g); y.append(el('b', '', ad)); a.append(r, y, el('em', '', n.toLocaleString('tr-TR'))); s.append(a); u.append(s); }
        d.append(el('h3', '', 'Bu filmi öneren videolar'), u); o.push(d);
      }
      k.replaceChildren(...(o.length ? o : [el('p', 'soluk ic', 'YouTube bu film için henüz yeterli veri vermedi.')]));
    }).catch(h => { $('.fv', p).replaceChildren(el('p', 'soluk ic', h.message)); });
  }
}
