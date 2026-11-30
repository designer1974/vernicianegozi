// Crea un video (MP4 se il browser lo supporta, altrimenti WebM) dalle foto del percorso passo passo.
async function simMakeVideo(frames, title, onProgress) {
  const W = 1280, H = 720, HOLD = 2200, FADE = 900, FPS = 30;
  const imgs = await Promise.all(frames.map(f => new Promise((ok, ko) => {
    const i = new Image(); i.crossOrigin = 'anonymous'; i.onload = () => ok({img: i, label: f.label}); i.onerror = () => ko(new Error('Foto non caricata')); i.src = f.src;
  })));
  const c = document.createElement('canvas'); c.width = W; c.height = H;
  const g = c.getContext('2d');
  const types = ['video/mp4;codecs=avc1', 'video/mp4', 'video/webm;codecs=vp9', 'video/webm'];
  const mime = types.find(t => window.MediaRecorder && MediaRecorder.isTypeSupported(t));
  if (!mime) throw new Error('Questo browser non può creare video. Usa Chrome o Edge aggiornati.');
  const stream = c.captureStream(FPS);
  const rec = new MediaRecorder(stream, {mimeType: mime, videoBitsPerSecond: 6e6});
  const chunks = []; rec.ondataavailable = e => e.data.size && chunks.push(e.data);
  const done = new Promise(r => rec.onstop = r);

  function cover(im, alpha) {
    const s = Math.max(W / im.width, H / im.height), w = im.width * s, h = im.height * s;
    g.globalAlpha = alpha; g.drawImage(im, (W - w) / 2, (H - h) / 2, w, h); g.globalAlpha = 1;
  }
  function caption(text, n, total) {
    g.fillStyle = 'rgba(13,27,42,.82)'; g.fillRect(0, H - 92, W, 92);
    g.fillStyle = '#F5C518'; g.font = '800 40px system-ui, sans-serif'; g.fillText(text, 40, H - 34);
    g.fillStyle = '#fff'; g.font = '700 24px system-ui, sans-serif';
    const brand = 'VerniciaNegozi.it'; g.fillText(brand, W - 40 - g.measureText(brand).width, H - 38);
    for (let i = 0; i < total; i++) { g.fillStyle = i <= n ? '#F5C518' : 'rgba(255,255,255,.3)'; g.fillRect(40 + i * 46, H - 84, 38, 6); }
  }
  function titleCard(t) {
    g.fillStyle = '#0D1B2A'; g.fillRect(0, 0, W, H);
    g.fillStyle = '#F5C518'; g.font = '800 56px system-ui, sans-serif';
    const w = g.measureText(t).width; g.fillText(t, (W - w) / 2, H / 2);
    g.fillStyle = '#fff'; g.font = '600 26px system-ui, sans-serif';
    const s = 'Il tuo lavoro, passo passo'; g.fillText(s, (W - g.measureText(s).width) / 2, H / 2 + 50);
  }
  rec.start(200);
  const total = imgs.length;
  const timeline = 1600 + total * (HOLD + FADE) + 600;
  const t0 = performance.now();
  await new Promise(resolve => {
    function draw() {
      const t = performance.now() - t0;
      if (t < 1600) titleCard(title);
      else {
        const k = t - 1600, seg = HOLD + FADE, i = Math.min(total - 1, Math.floor(k / seg)), within = k - i * seg;
        g.fillStyle = '#000'; g.fillRect(0, 0, W, H);
        cover(imgs[i].img, 1);
        if (within > HOLD && i < total - 1) cover(imgs[i + 1].img, (within - HOLD) / FADE);
        const showing = within > HOLD + FADE / 2 && i < total - 1 ? i + 1 : i;
        caption(imgs[showing].label, showing, total);
      }
      onProgress && onProgress(Math.min(1, t / timeline));
      if (t < timeline) requestAnimationFrame(draw); else resolve();
    }
    draw();
  });
  rec.stop(); await done;
  const blob = new Blob(chunks, {type: mime.split(';')[0]});
  return {blob, ext: mime.includes('mp4') ? 'mp4' : 'webm'};
}
