// Firma con dito, penna o mouse su <canvas>. new SignPad(canvas) -> .clear(), .isEmpty(), .toDataURL()
class SignPad {
  constructor(canvas) {
    this.c = canvas; this.g = canvas.getContext('2d'); this.empty = true; this.drawing = false;
    const fit = () => {
      const r = canvas.getBoundingClientRect(), d = window.devicePixelRatio || 1, old = this.empty ? null : canvas.toDataURL();
      canvas.width = r.width * d; canvas.height = r.height * d; this.g.scale(d, d);
      this.g.lineWidth = 2.4; this.g.lineCap = 'round'; this.g.lineJoin = 'round'; this.g.strokeStyle = '#0D1B2A';
      if (old) { const i = new Image(); i.onload = () => this.g.drawImage(i, 0, 0, r.width, r.height); i.src = old; }
    };
    fit(); window.addEventListener('resize', fit);
    const pos = e => { const r = canvas.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; };
    canvas.style.touchAction = 'none';
    canvas.addEventListener('pointerdown', e => { this.drawing = true; canvas.setPointerCapture(e.pointerId); const [x, y] = pos(e); this.g.beginPath(); this.g.moveTo(x, y); this.last = [x, y]; });
    canvas.addEventListener('pointermove', e => {
      if (!this.drawing) return; const [x, y] = pos(e);
      const mx = (this.last[0] + x) / 2, my = (this.last[1] + y) / 2;
      this.g.quadraticCurveTo(this.last[0], this.last[1], mx, my); this.g.stroke(); this.g.beginPath(); this.g.moveTo(mx, my);
      this.last = [x, y]; this.empty = false;
    });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach(t => canvas.addEventListener(t, () => this.drawing = false));
  }
  clear() { const r = this.c.getBoundingClientRect(); this.g.clearRect(0, 0, r.width, r.height); this.empty = true; }
  isEmpty() { return this.empty; }
  toDataURL() { return this.c.toDataURL('image/png'); }
}
