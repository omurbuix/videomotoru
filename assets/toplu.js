'use strict';
/* Toplu yükleme: her dosya için bir film açar, sırayla ve parça parça yükler. */
{
  const kok = $('#toplu'), liste = $('#t-sira'), basla = $('#t-basla'), isler = [];
  let calisiyor = false;
  const boyut = b => b >= 2 ** 30 ? (b / 2 ** 30).toFixed(1).replace('.', ',') + ' GB' : Math.round(b / 2 ** 20) + ' MB';
  const yap = (t, o = {}) => Object.assign(document.createElement(t), o);
  const bekle = ms => new Promise(r => setTimeout(r, ms));
  const ozet = () => {
    const biten = isler.filter(x => x.bitti).length, hatali = isler.filter(x => x.hata).length;
    $('#t-alt').hidden = !isler.length;
    $('#t-ozet').textContent = `${isler.length} film, ${boyut(isler.reduce((t, x) => t + x.dosya.size, 0))}` + (biten ? `, ${biten} tanesi yüklendi` : '') + (hatali ? `, ${hatali} tanesi yüklenemedi` : '');
    const kalan = isler.some(x => !x.bitti);
    basla.hidden = !kalan;
    basla.disabled = calisiyor;
    basla.textContent = calisiyor ? 'Yükleniyor' : hatali || biten ? 'Kalanları yükle' : 'Yüklemeye başla';
    $('#t-bitti').hidden = calisiyor || kalan || !biten;
  };
  const ekle = dosyalar => {
    for (const d of dosyalar) {
      if (!/\.(mp4|m4v|mov|mkv|webm|avi)$/i.test(d.name) || isler.some(x => x.dosya.name === d.name && x.dosya.size === d.size)) continue;
      const is = { dosya: d, id: 0 }, li = yap('li');
      is.kapak = yap('span', { className: 'kare' });
      is.ad = yap('input', { value: d.name.replace(/\.[^.]+$/, '').replace(/_+/g, ' ').slice(0, 200), maxLength: 200 });
      is.ad.setAttribute('aria-label', 'Film başlığı');
      is.yazi = yap('small', { textContent: boyut(d.size) });
      is.cubuk = yap('progress', { max: 100, value: 0, hidden: true });
      is.cubuk.setAttribute('aria-label', d.name + ' yükleme ilerlemesi');
      const orta = yap('div'), sil = yap('button', { type: 'button', textContent: 'Çıkar', onclick: () => { isler.splice(isler.indexOf(is), 1); li.remove(); ozet(); } });
      is.sil = sil;
      orta.append(is.ad, is.cubuk, is.yazi);
      li.append(is.kapak, orta, sil);
      liste.append(li);
      isler.push(is);
    }
    ozet();
  };
  const incele = d => new Promise(coz => {
    const v = document.createElement('video'), bitir = s => { clearTimeout(z); coz(s); };
    const z = setTimeout(() => bitir({ sure: Math.round(v.duration) || 0 }), 8000);
    v.muted = true; v.preload = 'auto';
    v.onerror = () => bitir({ sure: 0 });
    v.onloadeddata = () => { v.currentTime = Math.min(v.duration * .1, 60) || 0; };
    v.onseeked = () => bitir({ sure: Math.round(v.duration) || 0, video: v });
    v.src = URL.createObjectURL(d);
  });
  const kapak = async (is, v) => {
    const o = Math.min(1, 1280 / v.videoWidth, 1280 / v.videoHeight), c = document.createElement('canvas');
    c.width = Math.round(v.videoWidth * o); c.height = Math.round(v.videoHeight * o);
    c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
    const j = await gonder('kapak', alanlar({ d: await new Promise(r => c.toBlob(r, 'image/jpeg', .85)) }), `&id=${is.id}&oto=1`);
    if (j.url) is.kapak.replaceChildren(yap('img', { src: j.url, alt: '' }));
  };
  const parca = (is, konum, blob) => new Promise((coz, red) => {
    const x = new XMLHttpRequest();
    x.open('POST', `index.php?islem=yukle_parca&id=${is.id}&konum=${konum}&sure=${is.sure}`);
    x.setRequestHeader('X-CSRF', csrf);
    x.timeout = 600000;
    x.upload.onprogress = e => is.goster(konum + Math.min(e.loaded, blob.size));
    x.onload = () => {
      let j = null;
      try { j = JSON.parse(x.responseText); } catch { /* aşağıda ele alınır */ }
      if (j && (x.status === 200 || x.status === 409)) coz(j);
      else red(Object.assign(new Error(j?.hata || 'Sunucu yanıt vermedi (' + x.status + ').'), { gecici: (x.status >= 500 && x.status !== 507) || x.status === 408 || x.status === 429 }));
    };
    x.onerror = x.ontimeout = () => red(Object.assign(new Error('Bağlantı koptu.'), { gecici: true }));
    x.send(alanlar({ d: blob }));
  });
  const yukle = async is => {
    const d = is.dosya;
    is.hata = false;
    is.ad.disabled = is.sil.disabled = true;
    is.cubuk.hidden = false;
    is.yazi.className = '';
    is.goster = k => { const y = Math.min(100, k / d.size * 100); is.cubuk.value = y; is.yazi.textContent = `%${Math.floor(y)}, ${boyut(k)} / ${boyut(d.size)}`; };
    is.yazi.textContent = 'Hazırlanıyor';
    if (!is.id) is.id = (await gonder('video_kaydet', alanlar({ id: 0, kanal_id: kok.dataset.kanal, baslik: is.ad.value.trim() || d.name.slice(0, 200), durum: 'taslak' }))).id;
    if (is.sure === undefined) {
      const b = await incele(d);
      is.sure = b.sure;
      if (b.video?.videoWidth) await kapak(is, b.video).catch(() => {});
      if (b.video) URL.revokeObjectURL(b.video.src);
    }
    for (let deneme = 0; ;) {
      try {
        const j = await gonder('yukle_basla', alanlar({ id: is.id, dosya_adi: d.name, boyut: d.size, iz: d.lastModified }));
        for (let konum = j.konum; ;) {
          const r = await parca(is, konum, d.slice(konum, konum + j.parca));
          deneme = 0;
          konum = r.konum;
          is.goster(konum);
          if (r.bitti) return;
        }
      } catch (h) {
        if (!(h.gecici || h instanceof TypeError) || ++deneme > 30) throw h;
        is.yazi.textContent = 'Bağlantı koptu, kendiliğinden devam edecek';
        await bekle(Math.min(30, 2 ** deneme) * 1000);
      }
    }
  };
  basla.addEventListener('click', async () => {
    if (calisiyor) return;
    calisiyor = true;
    ozet();
    for (let i = 0; i < isler.length; i++) {
      const is = isler[i];
      if (is.bitti) continue;
      try { await yukle(is); is.bitti = true; is.yazi.textContent = 'Yüklendi, ' + boyut(is.dosya.size); is.yazi.className = 'arti'; is.sil.replaceWith(yap('a', { className: 'dugme', href: 'index.php?s=video&id=' + is.id, textContent: 'Aç', target: '_blank' })); }
      catch (h) { is.hata = true; is.yazi.textContent = h.message; is.yazi.className = 'hata'; is.sil.disabled = false; }
      ozet();
    }
    calisiyor = false;
    ozet();
  });
  $('#t-dosya').addEventListener('change', e => { ekle(e.target.files); e.target.value = ''; });
  const birak = $('#t-birak');
  ['dragover', 'drop'].forEach(o => addEventListener(o, e => e.preventDefault()));
  birak.addEventListener('dragover', () => birak.classList.add('ustunde'));
  birak.addEventListener('dragleave', () => birak.classList.remove('ustunde'));
  birak.addEventListener('drop', e => { birak.classList.remove('ustunde'); ekle(e.dataTransfer.files); });
  addEventListener('beforeunload', e => { if (calisiyor) e.preventDefault(); });
}
