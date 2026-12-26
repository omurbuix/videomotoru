// Sayfa çizilmeden önce çalışır; seçilen tema ve renk yanıp sönmeden gelir.
try {
  const k = document.documentElement;
  if (localStorage.getItem('tema') === 'koyu') k.dataset.tema = 'koyu';
  const r = localStorage.getItem('renk');
  if (['mavi', 'yesil', 'mor', 'zeytin'].includes(r)) k.dataset.renk = r;
  for (const [a, l] of [['menu', ['dar', 'ust']], ['sik', ['sik']]]) { const d = localStorage.getItem('g-' + a); if (l.includes(d)) k.dataset[a] = d; }
} catch { /* depolama kapalıysa varsayılan görünüm */ }
