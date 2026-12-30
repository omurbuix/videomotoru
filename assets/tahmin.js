(() => {
  const k = document.getElementById('tahmin');
  if (!k) return;
  const $ = s => document.getElementById(s), veri = JSON.parse(k.dataset.veri), kur = parseFloat(k.dataset.kur) || 0, ck = parseFloat(k.dataset.cocuk);
  const say = n => Math.round(n).toLocaleString('tr-TR'), oku = e => parseInt(e.value.replace(/\D/g, '') || '0', 10);
  const para = d => { const x = d * (kur || 1), s = kur ? '₺' : '$'; return s + (x < 100 ? x.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : say(x)); };
  const kisa = n => n >= 1e6 ? (n / 1e6).toLocaleString('tr-TR') + ' milyon' : say(n);
  const rpm = () => { const v = veri[+($('th-kanal')?.value || 0)]; return { v, r: v.rpm * (!v.gercek && $('th-cocuk').checked ? ck : 1) }; };
  const ciz = () => {
    const { v, r } = rpm(), ay = v.izl / 28 * 30, aralik = d => para(d * v.alt) + ' ile ' + para(d * v.ust) + ' arası';
    $('th-alt').textContent = v.gercek ? 'Kanalın son 28 gündeki gerçek kazancına göre' : 'Para kazanma açılınca, şu anki izleyicilerinin ülkelerine göre';
    $('th-ay').textContent = para(ay * r / 1000); $('th-ay-alt').textContent = say(ay) + ' izlenmeyle, ' + aralik(ay * r / 1000);
    $('th-rpm').textContent = para(r); $('th-rpm-alt').textContent = (kur ? '$' + r.toLocaleString('tr-TR', { maximumFractionDigits: 2 }) + ', ' : '') + aralik(r);
    const i = oku($('th-izl')) * r / 1000; $('th-son').innerHTML = ''; const b = document.createElement('b'); b.textContent = 'yaklaşık ' + para(i); $('th-son').append(b, ' ' + aralik(i));
    const h = oku($('th-hedef')) / (kur || 1), g = document.createElement('b'); g.textContent = 'ayda ' + say(h / r * 1000) + ' izlenme'; $('th-gerek').innerHTML = ''; $('th-gerek').append(g, ' gerekir, günde ' + say(h / r * 1000 / 30));
    $('th-tablo').innerHTML = [1e3, 1e4, 5e4, 1e5, 5e5, 1e6].map(n => { const d = n * r / 1000; return `<tr><td>${kisa(n)}</td><td class="s">${para(d * v.alt)}</td><td class="s"><b>${para(d)}</b></td><td class="s">${para(d * v.ust)}</td></tr>`; }).join('');
    $('th-ulke').replaceChildren(...v.ulkeler.map(([ad, pay, x]) => { const l = document.createElement('li'), a = document.createElement('span'), p = document.createElement('i'), c = document.createElement('b'); a.textContent = ad; p.textContent = '%' + pay.toLocaleString('tr-TR') + ' izleyici'; c.textContent = para(x * (!v.gercek && $('th-cocuk').checked ? ck : 1)); l.append(a, p, c); return l; }));
    $('th-cocuk').closest('label').hidden = v.gercek;
    $('th-not').textContent = (v.gercek ? 'Kendi kazancından hesaplandı. Ülke değerleri piyasa ortalamasıdır.' : 'Bu bir tahmindir, garanti değildir. Ülke değerleri 2026 piyasa ortalamasıdır. Konu, video uzunluğu ve mevsim sonucu değiştirir. Shorts izlenmesi bunun çok altında kazandırır.') + ' Vergi kesintisi dahil değil.' + (kur ? ' 1 dolar = ₺' + kur.toLocaleString('tr-TR', { maximumFractionDigits: 2 }) : '');
  };
  const sec = () => { $('th-cocuk').checked = veri[+($('th-kanal')?.value || 0)].cocuk; ciz(); };
  $('th-kanal')?.addEventListener('change', sec); $('th-cocuk').addEventListener('change', ciz);
  for (const e of [$('th-izl'), $('th-hedef')]) e.addEventListener('input', () => { const n = Math.min(oku(e), 1e11); e.value = n ? say(n) : ''; ciz(); });
  sec();
})();
