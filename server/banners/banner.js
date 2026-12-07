// MISION 73 · dibuja un banner vertical de producto del SHOP (580 x 1000)
// Formato pedido por Seba: título arriba, foto en el medio, precio abajo "U$S 100 iva incl."
window.M73Banner = (function () {
  const W = 580, H = 1000;
  const fmt = n => 'U$S ' + Math.round(n).toLocaleString('es-UY').replace(/,/g, '.');
  function wrap(ctx, text, maxW) {
    const words = String(text).split(/\s+/); const lines = []; let cur = '';
    for (const w of words) { const t = cur ? cur + ' ' + w : w; if (ctx.measureText(t).width <= maxW || !cur) cur = t; else { lines.push(cur); cur = w; } }
    if (cur) lines.push(cur); return lines;
  }
  function rr(ctx, x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }
  async function dibujar(p, img) {
    const c = document.createElement('canvas'); c.width = W; c.height = H; const ctx = c.getContext('2d');
    // fondo blanco con marco celeste→verde (colores Urbantis)
    ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, W, H);
    const gr = ctx.createLinearGradient(0, 0, W, 0); gr.addColorStop(0, '#00A6E6'); gr.addColorStop(1, '#52D063');
    ctx.fillStyle = gr; ctx.fillRect(0, 0, W, 14);
    // TÍTULO arriba (se achica solo hasta entrar en 4 renglones)
    const tx = 36, tw = W - 72, top = 54, tBox = 250;
    let fs = 46, lines;
    for (; fs >= 24; fs -= 2) { ctx.font = `700 ${fs}px Poppins, Inter, sans-serif`; lines = wrap(ctx, p.n, tw); if (lines.length <= 4 && lines.length * fs * 1.18 <= tBox) break; }
    if (lines.length > 4) { lines = lines.slice(0, 4); lines[3] = lines[3].replace(/\s*\S+$/, '') + '…'; }
    ctx.fillStyle = '#0b1a2b'; ctx.textAlign = 'center'; ctx.textBaseline = 'top';
    const lh = fs * 1.18, ty = top + (tBox - lines.length * lh) / 2;
    lines.forEach((l, i) => ctx.fillText(l, W / 2, ty + i * lh));
    // FOTO en el medio
    const py = top + tBox + 18, ph = 790 - py - 20, pw = W - 60;
    if (img && img.naturalWidth) { const s = Math.min(pw / img.naturalWidth, ph / img.naturalHeight); const iw = img.naturalWidth * s, ih = img.naturalHeight * s; ctx.drawImage(img, (W - iw) / 2, py + (ph - ih) / 2, iw, ih); }
    // PRECIO abajo de todo: "U$S 1.847 iva incl."
    const by = 800, bh = 168; rr(ctx, 30, by, W - 60, bh, 22); ctx.fillStyle = gr; ctx.fill();
    const a = fmt(p.precio), b = ' iva incl.';
    let f1 = 78; ctx.font = `800 ${f1}px Poppins, Inter, sans-serif`;
    const f2 = 34; const wB = () => { ctx.font = `600 ${f2}px Poppins, Inter, sans-serif`; return ctx.measureText(b).width; };
    while (f1 > 40) { ctx.font = `800 ${f1}px Poppins, Inter, sans-serif`; if (ctx.measureText(a).width + wB() <= W - 110) break; f1 -= 2; }
    ctx.font = `800 ${f1}px Poppins, Inter, sans-serif`; const wa = ctx.measureText(a).width; const wb = wB(); const x0 = (W - wa - wb) / 2, base = by + bh / 2 + f1 * .36;
    ctx.textAlign = 'left'; ctx.textBaseline = 'alphabetic'; ctx.fillStyle = '#ffffff';
    ctx.shadowColor = 'rgba(0,40,60,.35)'; ctx.shadowBlur = 6;
    ctx.font = `800 ${f1}px Poppins, Inter, sans-serif`; ctx.fillText(a, x0, base);
    ctx.font = `600 ${f2}px Poppins, Inter, sans-serif`; ctx.fillText(b, x0 + wa, base);
    ctx.shadowBlur = 0;
    return c;
  }
  function cargar(src) { return new Promise(res => { const i = new Image(); i.crossOrigin = 'anonymous'; i.onload = () => res(i); i.onerror = () => res(null); i.src = src; }); }
  return { dibujar, cargar, W, H, fmt };
})();
