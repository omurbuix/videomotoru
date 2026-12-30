(() => {
  const k = document.getElementById('karne'), d = document.getElementById('kr-indir'); if (!k || !d) return;
  const v = JSON.parse(k.dataset.veri);
  const resim = u => new Promise(r => { if (!u) return r(null); const i = new Image(); if (/^https:/.test(u)) i.crossOrigin = 'anonymous'; i.onload = () => r(i); i.onerror = () => r(null); i.src = u; });
  d.addEventListener('click', async () => {
    d.disabled = true;
    const c = document.createElement('canvas'); c.width = 1080; c.height = 1350; const x = c.getContext('2d'), f = (n, w = 650) => { x.font = `${w} ${n}px Geist, sans-serif`; };
    await document.fonts.ready;
    const g = x.createLinearGradient(0, 0, 1080, 1350); g.addColorStop(0, '#fbd3ca'); g.addColorStop(.35, '#f3f3f5'); g.addColorStop(1, '#d9dcf5'); x.fillStyle = g; x.fillRect(0, 0, 1080, 1350);
    const kutu = (a, b, w, h, r = 36) => { x.fillStyle = '#ffffff'; x.beginPath(); x.roundRect(a, b, w, h, r); x.fill(); };
    const kes = (s, w) => { if (x.measureText(s).width <= w) return s; while (s && x.measureText(s + '…').width > w) s = s.slice(0, -1); return s + '…'; };
    const satir = (s, w, n) => { const l = ['']; for (const p of s.split(' ')) { const t = (l.at(-1) + ' ' + p).trim(); if (x.measureText(t).width > w && l.at(-1)) l.push(p); else l[l.length - 1] = t; } if (l.length > n) { l.length = n; l[n - 1] = kes(l[n - 1] + ' …', w); } return l; };
    x.fillStyle = '#17171b'; f(60, 700); x.fillText(kes(v.kanal, 940), 70, 130); x.fillStyle = '#5d5d68'; f(36, 450); x.fillText(v.ay + ' karnesi', 70, 185);
    kutu(60, 235, 960, 300); x.fillStyle = '#5d5d68'; f(34, 500); x.fillText('İzlenme', 110, 305); x.fillStyle = '#17171b'; f(130, 720); x.fillText(v.izlenme, 104, 435); if (v.fark) { x.fillStyle = v.iyi ? '#12804a' : '#c22f39'; f(34, 600); x.fillText(v.fark, 110, 495); }
    v.kutu.forEach(([a, b], i) => { const s = 60 + i * 326; kutu(s, 565, 308, 180, 30); x.fillStyle = '#5d5d68'; f(28, 500); x.fillText(a, s + 34, 622); x.fillStyle = '#17171b'; f(58, 700); x.fillText(b, s + 32, 700); });
    if (v.film) {
      kutu(60, 775, 960, 440); const r = await resim(v.kapak); x.save(); x.beginPath(); x.roundRect(95, 810, 480, 270, 24); x.clip(); x.fillStyle = '#e4e4e9'; x.fillRect(95, 810, 480, 270);
      if (r) { const o = Math.max(480 / r.width, 270 / r.height); x.drawImage(r, 95 + (480 - r.width * o) / 2, 810 + (270 - r.height * o) / 2, r.width * o, r.height * o); } x.restore();
      x.fillStyle = '#5d5d68'; f(30, 500); x.fillText('Ayın filmi', 610, 845); x.fillStyle = '#17171b'; f(38, 680); satir(v.film, 375, 4).forEach((s, i) => x.fillText(s, 610, 900 + i * 48)); f(34, 600); x.fillText(v.film_alt, 95, 1140);
      x.fillStyle = '#5d5d68'; f(28, 450); x.fillText(kes(v.not, 880), 95, 1185);
    }
    x.fillStyle = '#5d5d68'; f(28, 500); x.fillText(v.site, 70, 1290);
    try { c.toBlob(b => { const a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = `${v.kanal} ${v.ay} karnesi.png`.replace(/[^\p{L}\p{N} ._-]/gu, ''); a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 5000); d.disabled = false; }, 'image/png'); }
    catch { if (v.kapak) { v.kapak = ''; d.disabled = false; d.click(); } }
  });
})();
