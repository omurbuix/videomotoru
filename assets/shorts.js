(() => {
  const p = document.getElementById('tutma-panel'); if (!p) return;
  const sa = s => Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0'), el = (t, o = {}, ...c) => { const e = Object.assign(document.createElement(t), o); e.append(...c); return e; };
  document.addEventListener('tutma', ({ detail: j }) => {
    if (!j.shorts?.length) return;
    const kutu = el('div', { className: 'shorts' }, el('h3', { textContent: 'Shorts için en iyi yerler' }), el('p', { className: 'soluk', textContent: 'İzleyicinin en çok kaldığı ya da geri sarıp baktığı bölümler' }));
    j.shorts.forEach(([b, e]) => {
      const s = el('div', { className: 'sh-satir' }, el('b', { textContent: sa(b) + ' ile ' + sa(e) + ' arası' }));
      if (p.dataset.yt) s.append(el('a', { className: 'dugme', href: 'https://youtu.be/' + p.dataset.yt + '?t=' + b, target: '_blank', rel: 'noopener', textContent: 'İzle' }));
      if (p.dataset.dosya) { const d = el('button', { type: 'button', className: 'ana', textContent: 'Dikey klip çıkar' }); d.onclick = () => cikar(b, e, s, d); s.append(d); }
      kutu.append(s);
    });
    if (!p.dataset.dosya) kutu.append(el('p', { className: 'soluk', textContent: 'Klip çıkarmak için filmin dosyası panelde olmalı.' }));
    p.append(kutu);
  });
  async function cikar(b, e, s, d) {
    const tur = ['video/mp4;codecs=avc1.42E01F,mp4a.40.2', 'video/webm;codecs=vp9,opus', 'video/webm'].find(t => window.MediaRecorder?.isTypeSupported(t));
    if (!tur) return s.append(el('small', { className: 'hata', textContent: 'Bu tarayıcı klip çıkaramıyor. Bilgisayarda Chrome ile dene.' }));
    p.querySelectorAll('.sh-satir button').forEach(x => { x.disabled = true; });
    const c = el('canvas', { width: 1080, height: 1920, className: 'sh-on' }), x = c.getContext('2d'), m = el('small', { className: 'soluk', textContent: 'Hazırlanıyor…' }), v = el('video', { src: p.dataset.dosya, playsInline: true, preload: 'auto' });
    s.after(c, m); let ac, dur = false;
    const ciz = () => {
      const g = v.videoWidth, y = v.videoHeight, k = Math.max(1080 / g, 1920 / y), o = 1080 / g;
      x.filter = 'blur(28px) brightness(.55)'; x.drawImage(v, (1080 - g * k) / 2, (1920 - y * k) / 2, g * k, y * k); x.filter = 'none';
      const w = Math.min(1.45 * o, k); x.save(); x.beginPath(); x.rect(0, (1920 - y * w) / 2, 1080, y * w); x.clip(); x.drawImage(v, (1080 - g * w) / 2, (1920 - y * w) / 2, g * w, y * w); x.restore();
    };
    try {
      await new Promise((r, h) => { v.onloadedmetadata = r; v.onerror = () => h(new Error('Film dosyası bu tarayıcıda açılamadı.')); });
      v.currentTime = b; await new Promise(r => { v.onseeked = r; }); ciz();
      ac = new AudioContext(); const h = ac.createMediaStreamDestination(); ac.createMediaElementSource(v).connect(h);
      const a = new MediaRecorder(new MediaStream([...c.captureStream(30).getVideoTracks(), ...h.stream.getAudioTracks()]), { mimeType: tur, videoBitsPerSecond: 9e6 }), l = [];
      a.ondataavailable = q => q.data.size && l.push(q.data); const bit = new Promise(r => { a.onstop = r; });
      await v.play(); a.start(1000);
      await new Promise(r => { const t = () => { if (dur || v.ended || v.currentTime >= e) return r(); ciz(); m.textContent = 'Klip çıkıyor, %' + Math.min(99, Math.round((v.currentTime - b) / (e - b) * 100)) + '. Bu sekmeyi açık tut.'; v.requestVideoFrameCallback ? v.requestVideoFrameCallback(t) : requestAnimationFrame(t); }; t(); });
      v.pause(); a.stop(); await bit;
      const u = URL.createObjectURL(new Blob(l, { type: tur.split(';')[0] })), i = el('a', { className: 'dugme ana', href: u, download: `short ${sa(b).replace(':', '-')}.${tur.includes('mp4') ? 'mp4' : 'webm'}`, textContent: 'Klibi indir' });
      c.remove(); m.replaceWith(el('p', {}, i)); d.hidden = true;
    } catch (h) { c.remove(); m.className = 'hata'; m.textContent = h.message || 'Klip çıkarılamadı.'; }
    ac?.close(); p.querySelectorAll('.sh-satir button').forEach(z => { z.disabled = false; });
  }
})();
