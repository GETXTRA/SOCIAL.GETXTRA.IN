// Motivation reel v2 - 1080x1920, Hinglish, @kamleshchopra7611
// render(t, frame) draws one frame. renderVideo() encodes every frame
// deterministically (WebCodecs H.264, exact 30 fps) and returns a packed Blob
// that mux_h264.py turns into an MP4. Scene timings match voiceover/lines.json.

const W = 1080, H = 1920, FPS = 30;
const cv = document.getElementById('c');
const g = cv.getContext('2d');

const BRAND = { name: 'Kamlesh', surname: 'Chopra', handle: '@kamleshchopra7611', initials: 'KC' };
const C = { orange: '#FF6A13', amber: '#FF9C1F', gold: '#FFC23D', red: '#FF3B3B', cream: '#FFF3E2', grey: '#9A9AAB', dim: '#5E5E6E', hl: '#FFB341' };
const FONT = '"Poppins","Montserrat","Segoe UI","Helvetica Neue",Arial,sans-serif';

// ---------- math ----------
const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
const prog = (t, a, b) => clamp((t - a) / (b - a));
const eo = x => 1 - Math.pow(1 - x, 3);
const eio = x => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
const eback = x => { if (x <= 0) return 0; if (x >= 1) return 1; const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2); };
const lerp = (a, b, x) => a + (b - a) * x;
const rnd = i => { const r = Math.sin(i * 12.9898 + 78.233) * 43758.5453; return r - Math.floor(r); };
const TAU = Math.PI * 2;

// ---------- drawing helpers ----------
function rr(x, y, w, h, r) { g.beginPath(); g.roundRect(x, y, w, h, r); }
function font(sz, wt = 800) { g.font = `${wt} ${sz}px ${FONT}`; }
function txt(s, x, y, sz, color = '#fff', wt = 800, align = 'center') {
  font(sz, wt); g.fillStyle = color; g.textAlign = align; g.textBaseline = 'middle'; g.fillText(s, x, y);
}
function fitFont(s, maxW, sz, wt = 800) { font(sz, wt); const w = g.measureText(s).width; return w > maxW ? sz * maxW / w : sz; }
function circle(x, y, r) { g.beginPath(); g.arc(x, y, r, 0, TAU); }
function vgrad(y0, y1, stops) { const gr = g.createLinearGradient(0, y0, 0, y1); stops.forEach((c, i) => gr.addColorStop(i / (stops.length - 1), c)); return gr; }
function hgrad(x0, x1, stops) { const gr = g.createLinearGradient(x0, 0, x1, 0); stops.forEach((c, i) => gr.addColorStop(i / (stops.length - 1), c)); return gr; }
const FIRE = ['#FF4A1C', '#FF9C1F'];

function softDot(x, y, r, rgba) {
  const gr = g.createRadialGradient(x, y, 0, x, y, r);
  gr.addColorStop(0, rgba); gr.addColorStop(1, 'rgba(0,0,0,0)');
  g.fillStyle = gr; g.fillRect(x - r, y - r, r * 2, r * 2);
}

function shineText(s, x, y, p, w) {
  if (p <= 0 || p >= 1) return;
  const sx = x - 200 + p * (w + 400);
  const sg = g.createLinearGradient(sx - 110, 0, sx + 110, 0);
  sg.addColorStop(0, 'rgba(255,255,255,0)'); sg.addColorStop(0.5, 'rgba(255,255,255,0.9)'); sg.addColorStop(1, 'rgba(255,255,255,0)');
  g.save(); g.fillStyle = sg; g.textAlign = 'left'; g.fillText(s, x, y); g.restore();
}

// glass card
function glass(x, y, w, h, r = 32, o = {}) {
  g.save();
  g.shadowColor = 'rgba(0,0,0,0.6)'; g.shadowBlur = 50; g.shadowOffsetY = 18;
  rr(x, y, w, h, r); g.fillStyle = 'rgba(13,13,19,0.84)'; g.fill();
  g.shadowColor = 'transparent';
  const gr = g.createLinearGradient(x, y, x + w * 0.7, y + h);
  gr.addColorStop(0, 'rgba(255,255,255,0.10)'); gr.addColorStop(0.5, 'rgba(255,255,255,0.03)'); gr.addColorStop(1, 'rgba(255,255,255,0.015)');
  g.fillStyle = gr; g.fill();
  if (o.tint) { g.fillStyle = o.tint; g.fill(); }
  const glow = o.glow || 0;
  const bd = g.createLinearGradient(x, y, x + w, y + h);
  bd.addColorStop(0, `rgba(255,170,80,${0.45 + 0.5 * glow})`); bd.addColorStop(0.4, 'rgba(255,255,255,0.09)'); bd.addColorStop(1, `rgba(255,90,30,${0.2 + 0.6 * glow})`);
  g.strokeStyle = bd; g.lineWidth = 2.5; g.stroke();
  if (glow > 0) { g.shadowColor = `rgba(255,110,30,${0.85 * glow})`; g.shadowBlur = 45 * glow; g.strokeStyle = `rgba(255,140,50,${0.75 * glow})`; g.lineWidth = 3; g.stroke(); g.shadowBlur = 0; }
  if (o.conic != null) {
    const cg = g.createConicGradient(o.conic, x + w / 2, y + h / 2);
    cg.addColorStop(0, 'rgba(255,106,19,0)'); cg.addColorStop(0.15, 'rgba(255,194,61,1)'); cg.addColorStop(0.3, 'rgba(255,106,19,0)');
    cg.addColorStop(0.5, 'rgba(255,106,19,0)'); cg.addColorStop(0.65, 'rgba(255,74,28,1)'); cg.addColorStop(0.8, 'rgba(255,106,19,0)'); cg.addColorStop(1, 'rgba(255,106,19,0)');
    g.strokeStyle = cg; g.lineWidth = 4; g.shadowColor = 'rgba(255,120,30,0.8)'; g.shadowBlur = 24; g.stroke(); g.shadowBlur = 0;
  }
  // top gloss + shine
  rr(x, y, w, h, r); g.clip();
  g.fillStyle = vgrad(y, y + 70, ['rgba(255,255,255,0.09)', 'rgba(255,255,255,0)']); g.fillRect(x, y, w, 70);
  if (o.shine > 0 && o.shine < 1) {
    const sx = x - 300 + o.shine * (w + 600);
    g.translate(sx, y + h / 2); g.rotate(0.35);
    const sg = g.createLinearGradient(-90, 0, 90, 0);
    sg.addColorStop(0, 'rgba(255,255,255,0)'); sg.addColorStop(0.5, 'rgba(255,255,255,0.10)'); sg.addColorStop(1, 'rgba(255,255,255,0)');
    g.fillStyle = sg; g.fillRect(-90, -h * 1.5, 180, h * 3);
  }
  g.restore();
}

function check(x, y, r, p) {
  if (p <= 0) { g.save(); g.strokeStyle = 'rgba(255,255,255,0.22)'; g.lineWidth = 4; circle(x, y, r); g.stroke(); g.restore(); return; }
  g.save();
  // ripple
  const rp = prog(p, 0.2, 1);
  if (rp > 0 && rp < 1) { g.strokeStyle = `rgba(255,170,80,${0.8 * (1 - rp)})`; g.lineWidth = 4; circle(x, y, r * (1 + rp * 0.9)); g.stroke(); }
  const gr = g.createLinearGradient(x - r, y - r, x + r, y + r); gr.addColorStop(0, C.amber); gr.addColorStop(1, '#FF4A1C');
  g.fillStyle = gr; g.shadowColor = 'rgba(255,120,30,0.8)'; g.shadowBlur = 24;
  circle(x, y, r * eback(clamp(p * 1.6))); g.fill(); g.shadowBlur = 0;
  const q = prog(p, 0.3, 1);
  if (q > 0) {
    g.strokeStyle = '#fff'; g.lineWidth = r * 0.24; g.lineCap = 'round'; g.lineJoin = 'round';
    const ax = x - r * 0.42, ay = y + r * 0.02, mx = x - r * 0.1, my = y + r * 0.34, ex = x + r * 0.45, ey = y - r * 0.32;
    g.beginPath(); g.moveTo(ax, ay);
    if (q < 0.4) { const k = q / 0.4; g.lineTo(lerp(ax, mx, k), lerp(ay, my, k)); }
    else { g.lineTo(mx, my); const k = (q - 0.4) / 0.6; g.lineTo(lerp(mx, ex, k), lerp(my, ey, k)); }
    g.stroke();
  }
  g.restore();
}

function cross(x, y, s, p, color = C.red) {
  if (p <= 0) return;
  g.save(); g.strokeStyle = color; g.lineWidth = s * 0.15; g.lineCap = 'round';
  g.shadowColor = 'rgba(255,40,40,0.75)'; g.shadowBlur = 20;
  const a = clamp(p * 2), b = clamp(p * 2 - 1);
  g.beginPath(); g.moveTo(x - s / 2, y - s / 2); g.lineTo(x - s / 2 + s * a, y - s / 2 + s * a); g.stroke();
  if (b > 0) { g.beginPath(); g.moveTo(x + s / 2, y - s / 2); g.lineTo(x + s / 2 - s * b, y - s / 2 + s * b); g.stroke(); }
  g.restore();
}

function avatar(x, y, r, label, colA = '#FF4A1C', colB = '#FFB02E', ringRot = null) {
  g.save();
  if (ringRot != null) {
    const cg = g.createConicGradient(ringRot, x, y);
    ['#FFC23D', '#FF6A13', '#FF2E63', '#FF6A13', '#FFC23D'].forEach((c, i) => cg.addColorStop(i / 4, c));
    g.strokeStyle = cg; g.lineWidth = r * 0.09; circle(x, y, r * 1.12); g.stroke();
  }
  const gr = g.createLinearGradient(x - r, y - r, x + r, y + r);
  gr.addColorStop(0, colA); gr.addColorStop(1, colB);
  g.fillStyle = gr; circle(x, y, r); g.fill();
  g.fillStyle = vgrad(y - r, y, ['rgba(255,255,255,0.3)', 'rgba(255,255,255,0)']); circle(x, y, r); g.fill();
  txt(label, x, y + r * 0.04, r * 0.78, '#fff', 900);
  g.restore();
}

function sparkle(x, y, r, a) {
  if (a <= 0) return;
  g.save(); g.globalAlpha *= a; g.fillStyle = '#FFE7B0'; g.shadowColor = 'rgba(255,200,90,0.9)'; g.shadowBlur = 16;
  g.beginPath(); g.moveTo(x, y - r);
  g.quadraticCurveTo(x, y, x + r, y); g.quadraticCurveTo(x, y, x, y + r);
  g.quadraticCurveTo(x, y, x - r, y); g.quadraticCurveTo(x, y, x, y - r); g.fill();
  g.restore();
}

function heartPath(x, y, s) {
  g.beginPath(); g.moveTo(x, y + s * 0.38);
  g.bezierCurveTo(x - s * 0.95, y - s * 0.2, x - s * 0.5, y - s * 0.95, x, y - s * 0.42);
  g.bezierCurveTo(x + s * 0.5, y - s * 0.95, x + s * 0.95, y - s * 0.2, x, y + s * 0.38);
  g.closePath();
}
function planePath(x, y, s) {
  g.beginPath(); g.moveTo(x - s * 0.6, y - s * 0.05); g.lineTo(x + s * 0.6, y - s * 0.55); g.lineTo(x + s * 0.15, y + s * 0.6);
  g.lineTo(x - s * 0.05, y + s * 0.1); g.closePath();
}
function bookmarkPath(x, y, s) {
  g.beginPath(); g.moveTo(x - s * 0.38, y - s * 0.55); g.lineTo(x + s * 0.38, y - s * 0.55); g.lineTo(x + s * 0.38, y + s * 0.6);
  g.lineTo(x, y + s * 0.3); g.lineTo(x - s * 0.38, y + s * 0.6); g.closePath();
}
function flame(x, y, s, t) {
  const f = 1 + 0.07 * Math.sin(t * 23) + 0.04 * Math.sin(t * 37);
  g.save(); g.translate(x, y); g.scale(1, f);
  const gr = g.createLinearGradient(0, -s, 0, s * 0.6); gr.addColorStop(0, '#FFE27A'); gr.addColorStop(0.5, '#FF8A1F'); gr.addColorStop(1, '#FF2E2E');
  g.fillStyle = gr; g.shadowColor = 'rgba(255,120,30,0.9)'; g.shadowBlur = 22;
  g.beginPath(); g.moveTo(0, -s);
  g.bezierCurveTo(s * 0.55, -s * 0.35, s * 0.7, s * 0.1, s * 0.45, s * 0.45);
  g.bezierCurveTo(s * 0.25, s * 0.7, -s * 0.25, s * 0.7, -s * 0.45, s * 0.45);
  g.bezierCurveTo(-s * 0.7, s * 0.1, -s * 0.2, -s * 0.3, 0, -s);
  g.fill(); g.shadowBlur = 0;
  g.fillStyle = 'rgba(255,240,180,0.9)'; g.beginPath(); g.ellipse(0, s * 0.25, s * 0.18, s * 0.28, 0, 0, TAU); g.fill();
  g.restore();
}
function bolt(x, y, s) {
  g.save(); g.translate(x, y);
  g.fillStyle = vgrad(-s, s, ['#FFE27A', '#FF8A1F']); g.shadowColor = 'rgba(255,160,40,0.9)'; g.shadowBlur = 22;
  g.beginPath(); g.moveTo(s * 0.15, -s); g.lineTo(-s * 0.55, s * 0.12); g.lineTo(-s * 0.05, s * 0.12); g.lineTo(-s * 0.2, s); g.lineTo(s * 0.55, -s * 0.15); g.lineTo(s * 0.05, -s * 0.15); g.closePath(); g.fill();
  g.restore();
}
function trophy(x, y, s) {
  g.save(); g.translate(x, y);
  const gold = g.createLinearGradient(-s, -s, s, s); gold.addColorStop(0, '#FFE9A0'); gold.addColorStop(0.45, '#FFC23D'); gold.addColorStop(1, '#E07A10');
  g.fillStyle = gold; g.strokeStyle = gold; g.shadowColor = 'rgba(255,190,60,0.9)'; g.shadowBlur = 40;
  // handles
  g.lineWidth = s * 0.13; g.beginPath(); g.arc(-s * 0.62, -s * 0.45, s * 0.28, Math.PI * 0.5, Math.PI * 1.5); g.stroke();
  g.beginPath(); g.arc(s * 0.62, -s * 0.45, s * 0.28, -Math.PI * 0.5, Math.PI * 0.5); g.stroke();
  // cup
  g.beginPath(); g.moveTo(-s * 0.65, -s * 0.85); g.lineTo(s * 0.65, -s * 0.85);
  g.bezierCurveTo(s * 0.65, s * 0.05, s * 0.3, s * 0.25, 0, s * 0.25);
  g.bezierCurveTo(-s * 0.3, s * 0.25, -s * 0.65, s * 0.05, -s * 0.65, -s * 0.85); g.fill();
  g.fillRect(-s * 0.1, s * 0.2, s * 0.2, s * 0.35);
  rr(-s * 0.42, s * 0.52, s * 0.84, s * 0.2, s * 0.05); g.fill();
  rr(-s * 0.55, s * 0.7, s * 1.1, s * 0.18, s * 0.05); g.fill();
  g.shadowBlur = 0;
  g.fillStyle = 'rgba(255,255,255,0.45)'; g.beginPath(); g.ellipse(-s * 0.3, -s * 0.45, s * 0.1, s * 0.3, 0.2, 0, TAU); g.fill();
  star(0, -s * 0.38, s * 0.22, '#FFF4CF');
  g.restore();
}
function star(x, y, r, color) {
  g.save(); g.fillStyle = color; g.beginPath();
  for (let i = 0; i < 10; i++) { const a = -Math.PI / 2 + i * Math.PI / 5, rad = i % 2 ? r * 0.45 : r; g.lineTo(x + Math.cos(a) * rad, y + Math.sin(a) * rad); }
  g.closePath(); g.fill(); g.restore();
}

// light rays fanning from a point
function raysBurst(cx, cy, n, len, rot, alpha, rgb, width = 0.45) {
  if (alpha <= 0) return;
  g.save(); g.globalCompositeOperation = 'lighter';
  const gr = g.createRadialGradient(cx, cy, 0, cx, cy, len);
  gr.addColorStop(0, `rgba(${rgb},${alpha})`); gr.addColorStop(1, `rgba(${rgb},0)`);
  g.fillStyle = gr; g.beginPath();
  for (let i = 0; i < n; i++) {
    const a = rot + i / n * TAU, w = TAU / n * width;
    g.moveTo(cx, cy); g.lineTo(cx + Math.cos(a - w / 2) * len, cy + Math.sin(a - w / 2) * len); g.lineTo(cx + Math.cos(a + w / 2) * len, cy + Math.sin(a + w / 2) * len); g.closePath();
  }
  g.fill(); g.restore();
}

// spark burst (streaks), deterministic
function burst(cx, cy, lt, t0, n, seed, o) {
  const dt = lt - t0; if (dt < 0 || dt > o.life) return;
  const drag = o.drag || 2.4, grav = o.grav || 0;
  g.save(); g.globalCompositeOperation = 'lighter'; g.lineCap = 'round';
  for (let i = 0; i < n; i++) {
    const a = o.angle != null ? o.angle + (rnd(seed * 31 + i) - 0.5) * o.spread : rnd(seed * 31 + i) * TAU;
    const sp = lerp(o.speed[0], o.speed[1], rnd(seed * 57 + i * 3));
    const life = o.life * (0.55 + 0.45 * rnd(seed * 13 + i * 7)); if (dt > life) continue;
    const dec = Math.exp(-dt * drag), k = (1 - dec) / drag;
    const vx = Math.cos(a) * sp, vy = Math.sin(a) * sp;
    const x = cx + vx * k, y = cy + vy * k + 0.5 * grav * dt * dt;
    const al = 1 - dt / life;
    const sx = vx * dec * (o.len || 0.03), sy = (vy * dec + grav * dt) * (o.len || 0.03);
    g.strokeStyle = `rgba(${o.col || '255,190,90'},${al})`; g.lineWidth = (o.w || 5) * (0.4 + 0.6 * al);
    g.beginPath(); g.moveTo(x, y); g.lineTo(x - sx, y - sy); g.stroke();
  }
  g.restore();
}

function confetti(cx, cy, lt, t0, n, seed) {
  const dt = lt - t0; if (dt < 0 || dt > 2.2) return;
  const cols = ['#FFC23D', '#FF6A13', '#FF2E63', '#FFFFFF', '#FF9C1F'];
  g.save();
  for (let i = 0; i < n; i++) {
    const a = -Math.PI / 2 + (rnd(seed + i) - 0.5) * 2.4, sp = 600 + rnd(seed + i * 5) * 900;
    const dec = Math.exp(-dt * 2), k = (1 - dec) / 2;
    const x = cx + Math.cos(a) * sp * k + Math.sin(dt * 5 + i) * 20, y = cy + Math.sin(a) * sp * k + 0.5 * 520 * dt * dt;
    g.save(); g.translate(x, y); g.rotate(dt * (4 + rnd(i * 3) * 6) + i); g.scale(1, Math.cos(dt * 9 + i));
    g.globalAlpha *= 1 - prog(dt, 1.4, 2.2); g.fillStyle = cols[i % cols.length]; g.fillRect(-9, -5, 18, 10);
    g.restore();
  }
  g.restore();
}

// ---------- background ----------
const EMBERS = [...Array(55)].map((_, i) => ({ x: rnd(i) * W, sp: 50 + rnd(i + 100) * 120, ph: rnd(i + 200) * H, s: 1.5 + rnd(i + 300) * 3.5, a: 0.3 + 0.6 * rnd(i + 400), w: rnd(i + 500) * 6 }));
const BOKEH = [...Array(16)].map((_, i) => ({ x: rnd(i + 11) * W, y: rnd(i + 37) * H, r: 50 + rnd(i + 59) * 120, sp: 0.15 + rnd(i + 71) * 0.4, ph: rnd(i + 83) * TAU,
  c: ['123,60,255', '255,130,40', '255,200,90'][i % 3], a: 0.05 + rnd(i + 97) * 0.09 }));

function blob(x, y, r, c) {
  const gr = g.createRadialGradient(x, y, 0, x, y, r);
  gr.addColorStop(0, c); gr.addColorStop(1, 'rgba(0,0,0,0)');
  g.fillStyle = gr; g.fillRect(0, 0, W, H);
}

function bg(t) {
  g.fillStyle = vgrad(0, H, ['#140806', '#060608', '#0c0616']); g.fillRect(0, 0, W, H);
  blob(W * 0.18 + Math.sin(t * 0.4) * 140, H * 0.15 + Math.cos(t * 0.3) * 90, 1000, 'rgba(255,80,20,0.42)');
  blob(W * 0.9 + Math.cos(t * 0.33) * 110, H * 0.85 + Math.sin(t * 0.27) * 130, 1100, 'rgba(110,40,210,0.34)');
  blob(W * 0.5 + Math.sin(t * 0.21) * 80, H * 0.5 + Math.sin(t * 0.5) * 70, 760, 'rgba(255,170,40,0.08)');
  // god rays from top-left
  g.save(); g.globalCompositeOperation = 'lighter';
  const src = [W * 0.12, -220];
  const gr = g.createRadialGradient(src[0], src[1], 0, src[0], src[1], 2300);
  gr.addColorStop(0, 'rgba(255,150,70,0.11)'); gr.addColorStop(1, 'rgba(255,150,70,0)');
  g.fillStyle = gr; g.beginPath();
  for (let i = 0; i < 7; i++) {
    const a = 0.55 + i * 0.16 + Math.sin(t * 0.2 + i) * 0.03, w = 0.035 + 0.03 * rnd(i + 5);
    g.moveTo(src[0], src[1]); g.lineTo(src[0] + Math.cos(a - w) * 2400, src[1] + Math.sin(a - w) * 2400); g.lineTo(src[0] + Math.cos(a + w) * 2400, src[1] + Math.sin(a + w) * 2400); g.closePath();
  }
  g.fill();
  // bokeh
  for (const b of BOKEH) {
    const x = b.x + Math.sin(t * b.sp + b.ph) * 70;
    const y = ((b.y - t * 40 * b.sp) % H + H) % H;
    softDot(x, y, b.r, `rgba(${b.c},${b.a * (0.7 + 0.3 * Math.sin(t * 1.3 + b.ph))})`);
  }
  // embers with streaks
  g.lineCap = 'round';
  for (const e of EMBERS) {
    const y = H + 40 - ((t * e.sp + e.ph) % (H + 80));
    const x = e.x + Math.sin(t * 1.3 + e.w) * 20;
    const fade = clamp(y / (H * 0.55));
    g.strokeStyle = `rgba(255,${140 + Math.floor(e.w * 15)},60,${e.a * fade})`; g.lineWidth = e.s;
    g.beginPath(); g.moveTo(x, y); g.lineTo(x - Math.cos(t * 1.3 + e.w) * 4, y + e.sp * 0.08); g.stroke();
  }
  g.restore();
}

// grain textures (generated once)
const GRAIN = [];
function makeGrain() {
  for (let k = 0; k < 4; k++) {
    const c = document.createElement('canvas'); c.width = 540; c.height = 960;
    const x = c.getContext('2d'); const id = x.createImageData(540, 960);
    for (let i = 0; i < id.data.length; i += 4) { const v = 128 + (Math.random() - 0.5) * 120; id.data[i] = id.data[i + 1] = id.data[i + 2] = v; id.data[i + 3] = 255; }
    x.putImageData(id, 0, 0); GRAIN.push(c);
  }
}

// ---------- shared UI ----------
function title(s, lt, y = 285) {
  const sz = fitFont(s, 960, 100, 900);
  font(sz, 900);
  const total = g.measureText(s).width, x0 = W / 2 - total / 2;
  g.save(); g.textAlign = 'left'; g.textBaseline = 'middle';
  const fill = vgrad(y - sz / 2, y + sz / 2, ['#FFFFFF', '#FFFFFF', '#FFE3C4']);
  // pass 0: glow only (drawn under), pass 1: crisp letters on top
  for (let pass = 0; pass < 2; pass++) {
    let x = x0;
    for (let i = 0; i < s.length; i++) {
      const ch = s[i], cw = g.measureText(ch).width;
      const p = eo(prog(lt, 0.018 * i, 0.018 * i + 0.38));
      if (p > 0 && ch !== ' ') {
        g.save(); g.globalAlpha *= p;
        if (pass === 0) { g.shadowColor = 'rgba(255,110,30,0.65)'; g.shadowBlur = 34; g.fillStyle = 'rgba(255,140,60,0.35)'; }
        else g.fillStyle = fill;
        g.fillText(ch, x, y + (1 - p) * 70);
        g.restore();
      }
      x += cw;
    }
  }
  shineText(s, x0, y, prog(lt, 0.55, 1.35), total);
  g.restore();
}

function pill(s, lt, y = 410, delay = 0.28) {
  const p = eback(prog(lt, delay, delay + 0.45));
  if (p <= 0) return;
  font(40, 800); const tw = g.measureText(s).width;
  const w = tw + 120, h = 78;
  g.save(); g.translate(W / 2, y); g.scale(p, p);
  g.fillStyle = hgrad(-w / 2, w / 2, FIRE); g.shadowColor = 'rgba(255,90,20,0.7)'; g.shadowBlur = 36;
  rr(-w / 2, -h / 2, w, h, h / 2); g.fill(); g.shadowBlur = 0;
  g.fillStyle = vgrad(-h / 2, h / 2, ['rgba(255,255,255,0.35)', 'rgba(255,255,255,0)', 'rgba(255,255,255,0)']); g.fill();
  const sp = prog(lt, delay + 0.5, delay + 1.2);
  if (sp > 0 && sp < 1) {
    g.save(); rr(-w / 2, -h / 2, w, h, h / 2); g.clip();
    const sx = -w / 2 - 100 + sp * (w + 200);
    g.fillStyle = hgrad(sx - 70, sx + 70, ['rgba(255,255,255,0)', 'rgba(255,255,255,0.55)', 'rgba(255,255,255,0)']); g.fillRect(-w / 2, -h / 2, w, h);
    g.restore();
  }
  const pulse = 0.5 + 0.5 * Math.sin(lt * 7);
  g.fillStyle = `rgba(255,255,255,${0.35 * (1 - pulse)})`; circle(-w / 2 + 36, 0, 7 + 9 * pulse); g.fill();
  g.fillStyle = '#fff'; circle(-w / 2 + 36, 0, 7); g.fill();
  txt(s, 16, 3, 40, '#fff', 800);
  g.restore();
}

// ---------- voice-synced captions ----------
// [start, spoken duration, text] - matches voiceover/lines.json (Devanagari) line by line
const VO = [
  [0.10, 2.95, 'Ruko! Give up karne wale ho? Toh ye video tumhare liye hai.'],
  [3.20, 3.80, 'Log kahenge, tumse nahi hoga. Mat ruko, kaam ko bolne do.'],
  [7.15, 4.17, 'Roz sirf 1% better bano, saal ke end mein 37 guna aage.'],
  [11.55, 3.33, 'Motivation aata-jaata hai, discipline roz kaam aata hai.'],
  [15.75, 4.06, 'Har failure ek seedhi hai. Girna haar nahi, rukna haar hai.'],
  [19.95, 4.04, 'Apna Chapter 1, kisi ke Chapter 20 se mat milao. Kal se behtar bano.'],
  [24.15, 3.80, 'Kal nahi, aaj se. Goal likho, aur pehla step lo.'],
  [28.40, 3.79, null], // quote is animated on screen instead
  [32.35, 5.72, 'Agar ye video tumhare liye tha, toh comment karo YES, aur follow karo, roz ki motivation ke liye.'],
];
const KEYWORDS = new Set(['ruko', '37', 'yes', 'discipline', 'aaj', '1%', 'failure', 'behtar', 'motivation', 'follow', 'seedhi', 'haar', 'better', 'kaam', 'step']);
const SUBS = [];
(function buildSubs() {
  VO.forEach(([s, d, text]) => {
    if (!text) return;
    const words = text.split(' ');
    const wts = words.map(w => w.replace(/[^\w%]/g, '').length + 2 + (/[,.?!]$/.test(w) ? 3 : 0));
    const tot = wts.reduce((a, b) => a + b, 0);
    let t = s;
    const ws = words.map((w, i) => { const dd = d * wts[i] / tot; const o = { w: w.toUpperCase(), key: KEYWORDS.has(w.toLowerCase().replace(/[^\w%]/g, '')), t0: t, t1: t + dd }; t += dd; return o; });
    let cur = [];
    ws.forEach((o, i) => {
      cur.push(o);
      const len = cur.map(c => c.w).join(' ').length;
      if (/[,.?!]$/.test(o.w) || cur.length >= 3 || len > 15 || i === ws.length - 1) { SUBS.push(cur); cur = []; }
    });
  });
  SUBS.forEach((grp, i) => { const next = SUBS[i + 1]; const last = grp[grp.length - 1].t1 + 0.35; grp.end = next ? Math.min(next[0].t0, last) : last; });
})();

function subtitles(t) {
  const grp = SUBS.find(gp => t >= gp[0].t0 && t < gp.end);
  if (!grp) return;
  const p = eback(prog(t, grp[0].t0, grp[0].t0 + 0.16));
  const out = 1 - prog(t, grp.end - 0.06, grp.end);
  const sz = 78; font(sz, 900);
  const space = g.measureText(' ').width + 34;
  const widths = grp.map(o => g.measureText(o.w).width);
  const total = widths.reduce((a, b) => a + b, 0) + space * (grp.length - 1);
  const k = total > 940 ? 940 / total : 1;
  g.save(); g.globalAlpha = out;
  g.translate(W / 2, 1585); g.scale(p * k, p * k);
  g.textAlign = 'center'; g.textBaseline = 'middle'; g.lineJoin = 'round';
  let x = -total / 2;
  grp.forEach((o, i) => {
    const cx = x + widths[i] / 2;
    const active = t >= o.t0 && t < o.t1;
    g.save(); g.translate(cx, 0);
    if (active) {
      const ap = eback(prog(t, o.t0, o.t0 + 0.12));
      g.scale(1 + 0.1 * ap, 1 + 0.1 * ap); g.rotate(-0.025);
      const bw = widths[i] + 34, bh = sz * 1.22;
      g.fillStyle = hgrad(-bw / 2, bw / 2, FIRE); g.shadowColor = 'rgba(255,90,20,0.85)'; g.shadowBlur = 30;
      rr(-bw / 2, -bh / 2, bw, bh, 18); g.fill(); g.shadowBlur = 0;
      font(sz, 900); g.fillStyle = '#fff'; g.fillText(o.w, 0, 4);
    } else {
      font(sz, 900);
      g.strokeStyle = 'rgba(0,0,0,0.9)'; g.lineWidth = 14; g.strokeText(o.w, 0, 4);
      g.shadowColor = 'rgba(0,0,0,0.6)'; g.shadowBlur = 18;
      g.fillStyle = o.key ? C.gold : (t >= o.t1 ? '#FFFFFF' : 'rgba(255,255,255,0.92)'); g.fillText(o.w, 0, 4);
    }
    g.restore();
    x += widths[i] + space;
  });
  g.restore();
}

// ---------- scenes ----------
const SCENES = [];
const S = (dur, draw) => SCENES.push({ dur, draw });
let RUKO = null, KAL = null;
function prebake() {
  const mk = (w, h, f) => { const c = document.createElement('canvas'); c.width = w; c.height = h; f(c.getContext('2d')); return c; };
  const ruko = (fill) => x => { x.font = `900 250px ${FONT}`; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillStyle = fill(x); x.fillText('RUKO!', 540, 215); };
  RUKO = {
    main: mk(1080, 430, ruko(x => { const gr = x.createLinearGradient(0, 90, 0, 340); gr.addColorStop(0, '#FFE08A'); gr.addColorStop(0.5, '#FF9C1F'); gr.addColorStop(1, '#FF3A12'); return gr; })),
    red: mk(1080, 430, ruko(() => 'rgba(255,30,60,0.85)')),
    cyan: mk(1080, 430, ruko(() => 'rgba(40,220,255,0.75)')),
  };
  KAL = mk(520, 220, x => { x.font = `900 170px ${FONT}`; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillStyle = '#8E8EA2'; x.fillText('KAL', 260, 115); });
}
const glitchAt = lt => (lt > 1.25 && lt < 1.33) || (lt > 2.05 && lt < 2.11) || (lt > 2.5 && lt < 2.56);

// 0. HOOK
S(3.0, lt => {
  const cy = 700;
  const sh = (1 - prog(lt, 0.03, 0.7)) * 18 + (glitchAt(lt) ? 9 : 0);
  g.save(); g.translate(Math.sin(lt * 97) * sh, Math.cos(lt * 83) * sh);
  raysBurst(W / 2, cy, 18, 1200, lt * 0.22, 0.12 + 0.3 * (1 - prog(lt, 0, 1.2)), '255,130,40');
  for (const t0 of [0.02, 0.17]) {
    const k = prog(lt, t0, t0 + 0.75);
    if (k > 0 && k < 1) { g.save(); g.strokeStyle = `rgba(255,170,80,${(1 - k) * 0.8})`; g.lineWidth = 34 * (1 - k) + 2; circle(W / 2, cy, 120 + eo(k) * 820); g.stroke(); g.restore(); }
  }
  for (let i = 0; i < 3; i++) {
    const k = (lt * 0.8 + i / 3) % 1;
    g.save(); g.strokeStyle = `rgba(255,110,30,${0.35 * (1 - k)})`; g.lineWidth = 4; circle(W / 2, cy, 200 + k * 380); g.stroke(); g.restore();
  }
  burst(W / 2, cy, lt, 0.03, 50, 7, { speed: [700, 1700], life: 1.3, grav: 900, len: 0.04, col: '255,190,90', w: 5 });
  // RUKO slam + RGB split + glitch slices
  const sc = lerp(1.5, 1, eo(prog(lt, 0, 0.22)));
  const split = 16 * (1 - prog(lt, 0, 0.6)) + (glitchAt(lt) ? 26 : 0);
  g.save(); g.translate(W / 2, cy); g.scale(sc, sc); g.translate(-540, -215);
  if (split > 0.5) {
    g.save(); g.globalCompositeOperation = 'lighter';
    g.drawImage(RUKO.red, -split, 0); g.drawImage(RUKO.cyan, split, 0); g.restore();
  }
  g.shadowColor = 'rgba(255,90,20,0.85)'; g.shadowBlur = 70;
  if (glitchAt(lt)) {
    g.shadowBlur = 0;
    for (let s = 0; s < 9; s++) { const sy = s * 48, off = (rnd(s * 7 + Math.floor(lt * 50)) - 0.5) * 70; g.drawImage(RUKO.main, 0, sy, 1080, 48, off, sy, 1080, 48); }
  } else g.drawImage(RUKO.main, 0, 0);
  g.restore();
  // sub line
  const words = ['SCROLL', 'MAT', 'KARO...'];
  font(78, 900); const sp = g.measureText(' ').width; const ws = words.map(w => g.measureText(w).width);
  const tw = ws.reduce((a, b) => a + b, 0) + sp * (words.length - 1);
  let x = W / 2 - tw / 2;
  words.forEach((w, i) => {
    const p = eback(prog(lt, 0.5 + i * 0.12, 0.75 + i * 0.12));
    if (p > 0) { g.save(); g.translate(x + ws[i] / 2, 940); g.scale(p, p); txt(w, 0, 0, 78, i === 1 ? C.gold : '#fff', 900); g.restore(); }
    x += ws[i] + sp;
  });
  const ul = eo(prog(lt, 0.9, 1.2));
  if (ul > 0) { g.fillStyle = hgrad(W / 2 - tw / 2, W / 2 + tw / 2, FIRE); g.shadowColor = 'rgba(255,90,20,0.8)'; g.shadowBlur = 20; rr(W / 2 - tw / 2, 1000, tw * ul, 10, 5); g.fill(); g.shadowBlur = 0; }
  // timer ring
  const b = eo(prog(lt, 0.95, 1.35));
  if (b > 0) {
    const cx = W / 2, cy2 = 1250, r = 140;
    const sweep = eio(prog(lt, 1.05, 2.95));
    g.save(); g.globalAlpha *= b; g.translate(cx, cy2); g.scale(lerp(0.6, 1, b), lerp(0.6, 1, b));
    softDot(0, 0, 260, 'rgba(255,110,30,0.18)');
    for (let i = 0; i < 60; i++) {
      const a = i / 60 * TAU - Math.PI / 2, on = i / 60 < sweep, big = i % 5 === 0;
      g.strokeStyle = on ? 'rgba(255,170,80,0.95)' : 'rgba(255,255,255,0.14)'; g.lineWidth = big ? 5 : 3;
      g.beginPath(); g.moveTo(Math.cos(a) * (r + 26), Math.sin(a) * (r + 26)); g.lineTo(Math.cos(a) * (r + (big ? 46 : 38)), Math.sin(a) * (r + (big ? 46 : 38))); g.stroke();
    }
    g.strokeStyle = 'rgba(255,255,255,0.08)'; g.lineWidth = 16; circle(0, 0, r); g.stroke();
    const cg = g.createConicGradient(-Math.PI / 2, 0, 0); cg.addColorStop(0, '#FF4A1C'); cg.addColorStop(1, '#FFC23D');
    g.strokeStyle = cg; g.lineCap = 'round'; g.lineWidth = 16; g.shadowColor = 'rgba(255,120,30,0.9)'; g.shadowBlur = 26;
    g.beginPath(); g.arc(0, 0, r, -Math.PI / 2, -Math.PI / 2 + TAU * Math.max(0.005, sweep)); g.stroke(); g.shadowBlur = 0;
    const ha = -Math.PI / 2 + TAU * sweep; g.fillStyle = '#fff'; circle(Math.cos(ha) * r, Math.sin(ha) * r, 12); g.fill();
    font(130, 900); g.fillStyle = vgrad(-70, 50, ['#FFFFFF', '#FFD6A8']); g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillText(String(Math.round(TOTAL)), 0, -14);
    g.letterSpacing = '8px'; txt('SECONDS', 4, 72, 28, C.grey, 700);
    g.restore();
  }
  g.restore();
  const f = 1 - prog(lt, 0.02, 0.3);
  if (lt > 0.02 && f > 0) { g.save(); g.globalCompositeOperation = 'lighter'; softDot(W / 2, cy, 1400, `rgba(255,180,110,${0.6 * f})`); g.restore(); }
});

// 1. Log kya kahenge
S(4.0, lt => {
  title('Log Kya Kahenge?', lt);
  pill('Sabne Kaha Tha...', lt);
  const items = [['R', '@relative_ji', 'Tumse nahi hoga.', '#5B6CFF', '#9B5BFF', '2m'],
                 ['D', '@dost_99', 'Ye sab time waste hai.', '#20B486', '#4FD1A5', '5m'],
                 ['S', '@society', 'Log kya kahenge?', '#FF4D7D', '#FF8A5B', '1h']];
  items.forEach((it, i) => {
    const p = eo(prog(lt, 0.4 + i * 0.35, 0.85 + i * 0.35));
    if (p <= 0) return;
    const y = 555 + i * 218, x = 90, w = 900, h = 182, dir = i % 2 ? 1 : -1;
    const hit = prog(lt, 2.25 + i * 0.13, 2.45 + i * 0.13);
    const cx = x + w / 2, cy = y + h / 2;
    g.save(); g.globalAlpha *= p;
    g.translate(cx + dir * (1 - p) * 170 + (hit > 0 && hit < 1 ? Math.sin(lt * 140) * 10 * (1 - hit) : 0), cy);
    g.rotate(dir * (1 - p) * 0.07); g.scale(1 - 0.04 * hit, 1 - 0.04 * hit); g.translate(-cx, -cy);
    g.globalAlpha *= 1 - 0.3 * hit;
    glass(x, y, w, h, 30, { tint: hit > 0 ? `rgba(255,40,40,${0.12 * hit})` : null, shine: prog(lt, 0.9 + i * 0.35, 1.7 + i * 0.35) });
    avatar(x + 88, y + h / 2, 48, it[0], it[3], it[4]);
    g.strokeStyle = 'rgba(255,255,255,0.25)'; g.lineWidth = 3; circle(x + 88, y + h / 2, 56); g.stroke();
    txt(it[1], x + 165, y + 60, 32, C.grey, 600, 'left');
    txt(it[5], x + w - 40, y + 60, 28, C.dim, 600, 'right');
    txt(it[2], x + 165, y + 116, 46, '#fff', 700, 'left');
    if (hit > 0) {
      font(46, 700); const tw = g.measureText(it[2]).width;
      g.strokeStyle = C.red; g.lineWidth = 7; g.lineCap = 'round'; g.shadowColor = 'rgba(255,40,40,0.8)'; g.shadowBlur = 14;
      g.beginPath(); g.moveTo(x + 155, y + 116); g.lineTo(x + 155 + (tw + 20) * eo(hit), y + 116); g.stroke(); g.shadowBlur = 0;
      g.save(); g.translate(x + w - 75, y + 118); const k = eback(hit); g.scale(k, k);
      g.fillStyle = 'rgba(255,59,59,0.18)'; circle(0, 0, 34); g.fill(); g.strokeStyle = C.red; g.lineWidth = 3; g.stroke();
      cross(0, 0, 28, 1); g.restore();
    }
    g.restore();
  });
  const s = prog(lt, 2.9, 3.15);
  if (s > 0) {
    burst(W / 2 + 160, 1255, lt, 3.1, 30, 21, { speed: [300, 900], life: 0.9, len: 0.03, col: '255,150,70', w: 4 });
    g.save(); g.translate(W / 2 + 160, 1255); g.rotate(-0.14);
    const k = lerp(2.4, 1, eo(s)); g.scale(k, k); g.globalAlpha *= eo(s);
    g.fillStyle = 'rgba(255,106,19,0.14)'; rr(-250, -72, 500, 144, 20); g.fill();
    g.strokeStyle = C.orange; g.lineWidth = 8; g.shadowColor = 'rgba(255,110,30,0.8)'; g.shadowBlur = 28; g.stroke(); g.shadowBlur = 0;
    g.lineWidth = 3; rr(-234, -56, 468, 112, 14); g.stroke();
    g.letterSpacing = '4px'; txt('IGNORE KARO', 2, 4, 62, C.orange, 900);
    g.restore();
  }
});

// 2. 1% rule
S(4.4, lt => {
  title('1% Daily Rule', lt);
  pill('Compound Effect', lt);
  const cp = eio(prog(lt, 0.5, 2.8));
  const val = Math.pow(1.01, 365 * cp);
  const pop = eback(prog(lt, 0.3, 0.7));
  g.save(); g.globalCompositeOperation = 'lighter'; softDot(W / 2, 660, 380, `rgba(255,120,30,${0.25 * pop})`); g.restore();
  g.save(); g.translate(W / 2, 660); g.scale(pop, pop);
  const s = val.toFixed(val < 10 ? 2 : 1) + 'x';
  font(210, 900); const sw = g.measureText(s).width;
  g.fillStyle = vgrad(-100, 100, ['#FFE9A0', '#FFC23D', '#FF6A13']); g.textAlign = 'center'; g.textBaseline = 'middle';
  g.shadowColor = 'rgba(255,150,40,0.8)'; g.shadowBlur = 50; g.fillText(s, 0, 0); g.shadowBlur = 0;
  shineText(s, -sw / 2, 0, prog(lt, 2.85, 3.6), sw);
  g.restore();
  // day chip
  g.save(); g.globalAlpha *= pop;
  const dtxt = `DIN ${Math.round(365 * cp)} / 365`; font(34, 700); g.letterSpacing = '3px'; const dw = g.measureText(dtxt).width + 60;
  g.fillStyle = 'rgba(255,255,255,0.07)'; rr(W / 2 - dw / 2, 790, dw, 60, 30); g.fill(); g.strokeStyle = 'rgba(255,255,255,0.15)'; g.lineWidth = 2; g.stroke();
  txt(dtxt, W / 2, 822, 34, C.cream, 700);
  g.restore();
  const a = eo(prog(lt, 0.6, 1.0));
  if (a > 0) {
    g.save(); g.globalAlpha *= a; g.translate(0, (1 - a) * 60);
    const x = 90, y = 905, w = 900, h = 560;
    glass(x, y, w, h, 32, { shine: prog(lt, 1.0, 1.9) });
    txt('365 din ka farak', x + 44, y + 58, 34, C.grey, 600, 'left');
    g.fillStyle = C.orange; circle(x + w - 345, y + 58, 9); g.fill(); txt('1% better', x + w - 328, y + 58, 28, C.cream, 600, 'left');
    g.fillStyle = C.grey; circle(x + w - 175, y + 58, 9); g.fill(); txt('1% worse', x + w - 158, y + 58, 28, C.grey, 600, 'left');
    const gx = x + 60, gy = y + 110, gw = w - 120, gh = h - 220;
    g.strokeStyle = 'rgba(255,255,255,0.07)'; g.lineWidth = 2;
    for (let i = 0; i <= 4; i++) { g.beginPath(); g.moveTo(gx, gy + gh * i / 4); g.lineTo(gx + gw, gy + gh * i / 4); g.stroke(); }
    const maxV = 37.8, N = 120, n = Math.floor(N * cp);
    const X = i => gx + gw * i / N, Y = v => gy + gh - (v / maxV) * gh * 0.94;
    if (n > 0) {
      // area
      g.beginPath(); g.moveTo(X(0), gy + gh);
      for (let i = 0; i <= n; i++) g.lineTo(X(i), Y(Math.pow(1.01, 365 * i / N)));
      g.lineTo(X(n), gy + gh); g.closePath();
      g.fillStyle = vgrad(gy, gy + gh, ['rgba(255,106,19,0.45)', 'rgba(255,106,19,0)']); g.fill();
      // worse dashed
      g.save(); g.setLineDash([14, 12]); g.strokeStyle = C.grey; g.lineWidth = 5; g.beginPath();
      for (let i = 0; i <= n; i++) g.lineTo(X(i), Y(Math.pow(0.99, 365 * i / N)) - 2);
      g.stroke(); g.restore();
      // better line
      g.strokeStyle = hgrad(gx, gx + gw, ['#FF4A1C', '#FFC23D']); g.lineWidth = 9; g.lineCap = 'round'; g.lineJoin = 'round';
      g.shadowColor = 'rgba(255,110,30,0.9)'; g.shadowBlur = 22; g.beginPath();
      for (let i = 0; i <= n; i++) g.lineTo(X(i), Y(Math.pow(1.01, 365 * i / N)));
      g.stroke(); g.shadowBlur = 0;
      const hx = X(n), hy = Y(Math.pow(1.01, 365 * n / N)), pr = (lt * 1.6) % 1;
      g.strokeStyle = `rgba(255,190,90,${1 - pr})`; g.lineWidth = 3; circle(hx, hy, 14 + pr * 30); g.stroke();
      g.fillStyle = '#fff'; g.shadowColor = '#FFC23D'; g.shadowBlur = 20; circle(hx, hy, 12); g.fill(); g.shadowBlur = 0;
    }
    txt('Din 1', gx, gy + gh + 40, 26, C.dim, 600, 'left');
    txt('Din 365', gx + gw, gy + gh + 40, 26, C.dim, 600, 'right');
    const l = eback(prog(lt, 2.8, 3.2));
    if (l > 0) {
      g.save(); g.translate(gx + gw - 110, gy + 50); g.scale(l, l);
      g.fillStyle = hgrad(-90, 90, FIRE); g.shadowColor = 'rgba(255,90,20,0.8)'; g.shadowBlur = 24; rr(-90, -30, 180, 60, 30); g.fill(); g.shadowBlur = 0;
      txt('37.8x', 0, 2, 34, '#fff', 900); g.restore();
      g.save(); g.translate(gx + gw - 90, gy + gh - 40); g.scale(l, l);
      g.fillStyle = 'rgba(255,255,255,0.1)'; rr(-75, -26, 150, 52, 26); g.fill();
      txt('0.03x', 0, 2, 30, C.grey, 800); g.restore();
    }
    g.restore();
  }
});

// 3. Motivation vs discipline
S(4.2, lt => {
  title('Motivation vs Discipline', lt);
  pill('Asli Secret', lt);
  [0, 1].forEach(i => {
    const p = eo(prog(lt, 0.4 + i * 0.3, 0.8 + i * 0.3));
    if (p <= 0) return;
    const disc = i === 1;
    const x = 90, y = 535 + i * 235, w = 900, h = 200;
    g.save(); g.globalAlpha *= p; g.translate((i ? 1 : -1) * (1 - p) * 120, 0);
    glass(x, y, w, h, 30, { glow: disc ? eo(prog(lt, 2.4, 2.8)) * (0.75 + 0.25 * Math.sin(lt * 6)) : 0 });
    if (disc) bolt(x + 70, y + 62, 30); else flame(x + 70, y + 66, 30, lt);
    txt(disc ? 'Discipline' : 'Motivation', x + 120, y + 64, 46, '#fff', 800, 'left');
    let lvl = disc ? 1 : 1 - 0.88 * eio(prog(lt, 0.9, 2.6));
    const cells = 10, cw = 66, gap = 8, bx = x + 50, by = y + 112, bh = 56;
    const lit = lvl * cells;
    const col = disc ? null : (lvl < 0.35 ? '#FF3B3B' : lvl < 0.65 ? '#FFB02E' : '#3DDC84');
    for (let c = 0; c < cells; c++) {
      const cx = bx + c * (cw + gap);
      g.fillStyle = 'rgba(255,255,255,0.06)'; rr(cx, by, cw, bh, 10); g.fill();
      let f = clamp(lit - c);
      if (!disc && c === Math.floor(lit) && lt > 1.0) f *= 0.5 + 0.5 * Math.abs(Math.sin(lt * 18));
      if (f > 0) {
        g.save(); g.globalAlpha *= f;
        if (disc) {
          const sh = Math.exp(-Math.pow(((lt * 9) % 16) - c, 2) / 2);
          g.fillStyle = hgrad(cx, cx + cw, ['#FF5A1C', '#FFA62B']); g.shadowColor = 'rgba(255,120,30,0.9)'; g.shadowBlur = 16 + 20 * sh;
          rr(cx, by, cw, bh, 10); g.fill(); g.shadowBlur = 0;
          if (sh > 0.05) { g.fillStyle = `rgba(255,255,220,${0.55 * sh})`; rr(cx, by, cw, bh, 10); g.fill(); }
        } else { g.fillStyle = col; rr(cx, by, cw, bh, 10); g.fill(); }
        g.restore();
      }
    }
    txt(Math.round(lvl * 100) + '%', x + w - 44, y + 64, 46, disc ? C.gold : col, 900, 'right');
    g.restore();
  });
  const s = eo(prog(lt, 1.6, 2.0));
  if (s > 0) {
    g.save(); g.globalAlpha *= s; g.translate(0, (1 - s) * 50);
    const x = 90, y = 1045, w = 900, h = 345;
    glass(x, y, w, h, 30, { shine: prog(lt, 3.1, 3.9) });
    txt('Discipline streak', x + 44, y + 60, 34, C.grey, 600, 'left');
    ['M', 'T', 'W', 'T', 'F', 'S', 'S'].forEach((d, i) => {
      const cx = x + 95 + i * 118, cy = y + 175;
      check(cx, cy, 42, prog(lt, 1.9 + i * 0.17, 2.25 + i * 0.17));
      txt(d, cx, cy + 86, 30, '#fff', 700);
    });
    const f = eback(prog(lt, 3.1, 3.4));
    if (f > 0) {
      g.save(); g.translate(x + w - 120, y + 60); g.scale(f, f);
      g.fillStyle = 'rgba(255,106,19,0.16)'; rr(-100, -30, 200, 60, 30); g.fill(); g.strokeStyle = C.orange; g.lineWidth = 2; g.stroke();
      flame(-60, 2, 17, lt); txt('7 / 7', 18, 3, 32, C.gold, 900);
      g.restore();
    }
    g.restore();
  }
});

// 4. Fail = step (3D stairs)
S(4.2, lt => {
  title('Fail Hona = Seekhna', lt);
  pill('Har Girna Ek Seedhi', lt);
  const labels = ['Fail', 'Seekho', 'Phir Try', 'JEET'];
  const base = 1400, bw = 186, dx = 34, dy = -30;
  const tops = [], xs = [];
  labels.forEach((s, i) => { xs.push(105 + i * 212); tops.push(base - (i + 1) * 150 - 20); });
  const landing = i => [xs[i] + bw / 2 + dx / 2, tops[i] + dy / 2];
  labels.forEach((s, i) => {
    const p = eo(prog(lt, 0.35 + i * 0.28, 0.75 + i * 0.28));
    if (p <= 0) return;
    const x = xs[i], top = tops[i], last = i === 3;
    const lift = (1 - p) * 120;
    g.save(); g.globalAlpha *= p; g.translate(0, lift);
    // side face
    g.fillStyle = last ? '#9A4208' : '#0B0B10';
    g.beginPath(); g.moveTo(x + bw, top); g.lineTo(x + bw + dx, top + dy); g.lineTo(x + bw + dx, base + dy); g.lineTo(x + bw, base); g.closePath(); g.fill();
    // top face
    g.fillStyle = last ? '#FFD36A' : '#2C2C38';
    g.beginPath(); g.moveTo(x, top); g.lineTo(x + dx, top + dy); g.lineTo(x + bw + dx, top + dy); g.lineTo(x + bw, top); g.closePath(); g.fill();
    // front face
    g.fillStyle = last ? vgrad(top, base, ['#FFB02E', '#FF5A14', '#B8380A']) : vgrad(top, base, ['#1E1E28', '#121218']);
    if (last) { g.shadowColor = `rgba(255,120,30,${0.9 * prog(lt, 2.9, 3.2)})`; g.shadowBlur = 60; }
    g.fillRect(x, top, bw, base - top); g.shadowBlur = 0;
    g.strokeStyle = last ? 'rgba(255,230,160,0.7)' : 'rgba(255,255,255,0.10)'; g.lineWidth = 2; g.strokeRect(x, top, bw, base - top);
    txt(s, x + bw / 2, top + 58, last ? 46 : 36, '#fff', 900);
    txt('0' + (i + 1), x + bw / 2, base - 48, 32, last ? 'rgba(255,255,255,0.8)' : C.dim, 800);
    g.restore();
  });
  // jumping orb with trail
  const orbAt = tt => {
    const jt = prog(tt, 1.5, 3.0) * 3, i = Math.min(2, Math.floor(jt)), f = clamp(jt - i);
    const [ax, ay] = landing(i), [bx, by] = landing(Math.min(3, i + 1)), k = eio(f);
    return [lerp(ax, bx, k), lerp(ay, by, k) - Math.sin(Math.PI * f) * 120 - 30];
  };
  if (lt > 1.35) {
    g.save(); g.globalCompositeOperation = 'lighter';
    for (let k = 8; k >= 1; k--) { const [tx, ty] = orbAt(lt - k * 0.025); softDot(tx, ty, 34 - k * 2.5, `rgba(255,180,80,${0.35 * (1 - k / 9)})`); }
    g.restore();
    const [ox, oy] = orbAt(lt);
    g.save(); g.fillStyle = '#fff'; g.shadowColor = 'rgba(255,200,80,1)'; g.shadowBlur = 36; circle(ox, oy, 24); g.fill(); g.restore();
  }
  const b = prog(lt, 3.0, 3.5);
  if (b > 0) {
    const [cx, ly] = landing(3), cy = ly - 175;
    raysBurst(cx, cy, 14, 420, lt * 0.6, 0.35 * eo(b), '255,190,70');
    burst(cx, cy, lt, 3.0, 26, 4, { speed: [400, 1100], life: 0.9, len: 0.03, col: '255,215,120', w: 4 });
    confetti(cx, cy, lt, 3.0, 40, 9);
    g.save(); g.translate(cx, cy); const k = eback(clamp(b * 1.6)); g.scale(k, k); g.rotate(Math.sin(lt * 4) * 0.05);
    trophy(0, 0, 80); g.restore();
  }
});

// 5. Comparison
S(4.2, lt => {
  title('Comparison Band Karo', lt);
  pill('Apni Race, Apna Time', lt);
  const books = [['Tumhara', 'Chapter 1', 0.06], ['Unka', 'Chapter 20', 1]];
  books.forEach((bk, i) => {
    const p = eo(prog(lt, 0.4 + i * 0.35, 0.8 + i * 0.35));
    if (p <= 0) return;
    const x = 90 + i * 470, y = 535, w = 430, h = 450;
    g.save(); g.globalAlpha *= p; g.translate(0, (1 - p) * 60);
    glass(x, y, w, h, 30, { glow: i === 0 ? 0.35 : 0 });
    // book icon
    const bx = x + w / 2, by = y + 85;
    g.save(); g.translate(bx, by);
    g.fillStyle = i ? '#3A3A4A' : 'rgba(255,106,19,0.25)'; g.strokeStyle = i ? '#77778A' : C.orange; g.lineWidth = 3;
    g.beginPath(); g.moveTo(0, -30); g.quadraticCurveTo(-30, -42, -62, -34); g.lineTo(-62, 34); g.quadraticCurveTo(-30, 26, 0, 38); g.closePath(); g.fill(); g.stroke();
    g.beginPath(); g.moveTo(0, -30); g.quadraticCurveTo(30, -42, 62, -34); g.lineTo(62, 34); g.quadraticCurveTo(30, 26, 0, 38); g.closePath(); g.fill(); g.stroke();
    g.restore();
    txt(bk[0], x + w / 2, y + 170, 36, C.grey, 600);
    txt(bk[1], x + w / 2, y + 245, 58, i ? '#fff' : C.hl, 900);
    const bp = eio(prog(lt, 0.8 + i * 0.35, 1.8 + i * 0.35)) * bk[2];
    g.fillStyle = 'rgba(255,255,255,0.09)'; rr(x + 45, y + 320, w - 90, 24, 12); g.fill();
    g.fillStyle = i ? hgrad(x + 45, x + w - 45, ['#8A8AA0', '#C4C4D4']) : hgrad(x + 45, x + w - 45, FIRE);
    if (!i) { g.shadowColor = 'rgba(255,100,30,0.9)'; g.shadowBlur = 16; }
    rr(x + 45, y + 320, Math.max(24, (w - 90) * bp), 24, 12); g.fill(); g.shadowBlur = 0;
    txt(Math.round(bp * 100) + '% story', x + w / 2, y + 395, 30, C.grey, 600);
    g.restore();
  });
  const v = eback(prog(lt, 1.3, 1.7));
  if (v > 0) {
    g.save(); g.translate(W / 2, 760); g.scale(v, v);
    g.fillStyle = '#0B0B10'; circle(0, 0, 58); g.fill();
    const cg = g.createConicGradient(lt * 3, 0, 0); cg.addColorStop(0, '#FFC23D'); cg.addColorStop(0.5, '#FF4A1C'); cg.addColorStop(1, '#FFC23D');
    g.strokeStyle = cg; g.lineWidth = 6; g.shadowColor = 'rgba(255,110,30,0.9)'; g.shadowBlur = 20; circle(0, 0, 58); g.stroke(); g.shadowBlur = 0;
    txt('VS', 0, 3, 42, C.gold, 900); g.restore();
  }
  cross(W / 2, 760, 160, prog(lt, 2.2, 2.55));
  const k = eo(prog(lt, 2.5, 2.9));
  if (k > 0) {
    g.save(); g.globalAlpha *= k; g.translate(0, (1 - k) * 60);
    const x = 90, y = 1060, w = 900, h = 320;
    glass(x, y, w, h, 30, { glow: 0.8, shine: prog(lt, 2.9, 3.7) });
    g.letterSpacing = '6px'; txt('ASLI COMPETITION', W / 2, y + 70, 30, C.grey, 700); g.letterSpacing = '0px';
    txt('Kal ka Tum', x + 220, y + 190, 50, '#9B9BB0', 800);
    font(56, 900); g.fillStyle = vgrad(y + 160, y + 220, ['#FFE9A0', '#FF9C1F']); g.textAlign = 'center'; g.fillText('Aaj ka Tum', x + w - 220, y + 190);
    // flowing arrow
    g.save(); g.setLineDash([16, 12]); g.lineDashOffset = -lt * 80; g.strokeStyle = C.orange; g.lineWidth = 7; g.lineCap = 'round';
    g.beginPath(); g.moveTo(W / 2 - 50, y + 190); g.lineTo(W / 2 + 34, y + 190); g.stroke(); g.restore();
    g.fillStyle = C.orange; g.beginPath(); g.moveTo(W / 2 + 56, y + 190); g.lineTo(W / 2 + 26, y + 168); g.lineTo(W / 2 + 26, y + 212); g.closePath(); g.fill();
    g.restore();
  }
});

// 6. Start today (KAL shatters -> AAJ)
S(4.2, lt => {
  title('Aaj Se Shuru Karo', lt);
  pill('Bas 3 Steps', lt);
  const cy = 645;
  const k1 = eo(prog(lt, 0.3, 0.6));
  if (lt < 0.95) {
    g.save(); g.globalAlpha *= k1;
    const shk = prog(lt, 0.55, 0.95) * 8;
    g.drawImage(KAL, W / 2 - 260 + Math.sin(lt * 120) * shk, cy - 115);
    const cr = prog(lt, 0.65, 0.9);
    if (cr > 0) {
      g.strokeStyle = 'rgba(255,255,255,0.9)'; g.lineWidth = 4; g.beginPath();
      const pts = [[-150, -60], [-60, -10], [-90, 30], [10, 10], [40, 60], [140, 20]];
      pts.forEach(([px, py], j) => { if (j / pts.length <= cr) g.lineTo(W / 2 + px, cy + py); });
      g.stroke();
    }
    g.restore();
  } else {
    const dt = lt - 0.95, cols = 7, rows = 3, tw = 520 / cols, th = 220 / rows;
    g.save(); g.globalAlpha *= 1 - prog(dt, 0.3, 0.9);
    for (let r = 0; r < rows; r++) for (let c = 0; c < cols; c++) {
      const id = r * cols + c, ox = (c + 0.5) * tw - 260, oy = (r + 0.5) * th - 110;
      const vx = ox * 4 + (rnd(id) - 0.5) * 500, vy = oy * 4 - 300 - rnd(id + 9) * 300;
      const x = W / 2 + ox + vx * dt, y = cy + oy + vy * dt + 1400 * dt * dt;
      g.save(); g.translate(x, y); g.rotate((rnd(id + 3) - 0.5) * 8 * dt);
      g.drawImage(KAL, c * tw, r * th, tw, th, -tw / 2, -th / 2, tw, th); g.restore();
    }
    g.restore();
  }
  const k2 = prog(lt, 0.95, 1.2);
  if (k2 > 0) {
    raysBurst(W / 2, cy, 16, 700, lt * 0.4, 0.28 * eo(k2), '255,170,60');
    burst(W / 2, cy, lt, 0.97, 34, 12, { speed: [500, 1300], life: 1.0, grav: 600, len: 0.035, col: '255,200,100', w: 4 });
    g.save(); g.translate(W / 2, cy); const s = lerp(1.9, 1, eo(k2)); g.scale(s, s);
    font(200, 900); g.textAlign = 'center'; g.textBaseline = 'middle';
    g.fillStyle = vgrad(-90, 90, ['#FFE9A0', '#FFC23D', '#FF5A14']); g.shadowColor = 'rgba(255,140,40,0.95)'; g.shadowBlur = 60;
    g.fillText('AAJ', 0, 0); g.shadowBlur = 0;
    const aw = g.measureText('AAJ').width; shineText('AAJ', -aw / 2, 0, prog(lt, 1.5, 2.2), aw);
    g.restore();
  }
  ['Ek goal likho', 'Phone side mein rakho', 'Pehla step aaj lo'].forEach((s, i) => {
    const p = eo(prog(lt, 1.4 + i * 0.25, 1.75 + i * 0.25));
    if (p <= 0) return;
    const x = 90, y = 830 + i * 180, w = 900, h = 150;
    g.save(); g.globalAlpha *= p; g.translate((1 - p) * -80, 0);
    const done = prog(lt, 2.3 + i * 0.35, 2.65 + i * 0.35);
    glass(x, y, w, h, 28, { glow: done * 0.4 });
    g.fillStyle = hgrad(x + 40, x + 110, FIRE); g.shadowColor = 'rgba(255,90,20,0.8)'; g.shadowBlur = 18; circle(x + 78, y + h / 2, 34); g.fill(); g.shadowBlur = 0;
    txt(String(i + 1), x + 78, y + h / 2 + 2, 38, '#fff', 900);
    txt(s, x + 140, y + h / 2 + 2, 46, '#fff', 700, 'left');
    check(x + w - 72, y + h / 2, 34, done);
    g.restore();
  });
});

// 7. Quote (synced with voice)
const QUOTE = [['Sapne', 'woh', '*nahi*'], ['jo', '*neend*', 'mein', 'aayein,'], ['sapne', 'woh', 'hain'], ['jo', '*neend*', '*na*', '*aane*', '*de.*']];
const QW = (() => {
  const flat = QUOTE.flat(); const wts = flat.map(w => w.replace(/\*/g, '').length + 2);
  const tot = wts.reduce((a, b) => a + b, 0); let acc = 0;
  return flat.map((w, i) => { const t0 = 0.15 + acc / tot * 3.0; acc += wts[i]; return t0; });
})();
S(4.0, lt => {
  // spotlight
  g.save(); g.globalCompositeOperation = 'lighter';
  const sp = eo(prog(lt, 0, 0.6));
  const gr = g.createLinearGradient(0, 0, 0, 1500); gr.addColorStop(0, `rgba(255,200,140,${0.16 * sp})`); gr.addColorStop(1, 'rgba(255,200,140,0)');
  g.fillStyle = gr; g.beginPath(); g.moveTo(W / 2 - 90, 0); g.lineTo(W / 2 + 90, 0); g.lineTo(W / 2 + 520, 1500); g.lineTo(W / 2 - 520, 1500); g.closePath(); g.fill();
  g.restore();
  // gold dust
  for (let i = 0; i < 40; i++) {
    const x = rnd(i * 3 + 1) * W, y = 1500 - ((lt * (30 + rnd(i) * 50) + rnd(i * 7) * 1300) % 1300);
    softDot(x, y, 6 + rnd(i * 5) * 8, `rgba(255,210,120,${0.5 * (0.5 + 0.5 * Math.sin(lt * 4 + i))})`);
  }
  const ta = eo(prog(lt, 0, 0.4));
  g.save(); g.globalAlpha *= ta;
  g.letterSpacing = '14px'; txt('YAAD RAKHNA', W / 2 + 7, 380, 44, C.gold, 800); g.letterSpacing = '0px';
  g.fillStyle = hgrad(W / 2 - 420, W / 2 - 230, ['rgba(255,194,61,0)', 'rgba(255,194,61,0.9)']); g.fillRect(W / 2 - 420, 378, 190 * ta, 3);
  g.fillStyle = hgrad(W / 2 + 230, W / 2 + 420, ['rgba(255,194,61,0.9)', 'rgba(255,194,61,0)']); g.fillRect(W / 2 + 230 + 190 * (1 - ta), 378, 190 * ta, 3);
  g.restore();
  g.save(); g.globalAlpha *= eo(prog(lt, 0.1, 0.5)) * 0.35;
  font(380, 900); g.fillStyle = vgrad(420, 700, ['#FFC23D', '#FF5A14']); g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillText('\u201C', 190, 640);
  g.restore();
  let wi = 0;
  QUOTE.forEach((line, li) => {
    font(84, 900);
    const plain = line.map(w => w.replace(/\*/g, ''));
    const space = g.measureText(' ').width;
    const total = plain.reduce((a, w) => a + g.measureText(w).width, 0) + space * (plain.length - 1);
    let x = W / 2 - total / 2;
    const y = 690 + li * 128 + (li > 1 ? 44 : 0);
    line.forEach((w, j) => {
      const t0 = QW[wi++];
      const p = eo(prog(lt, t0, t0 + 0.3));
      const hl = w.includes('*'), s = plain[j], ww = g.measureText(s).width;
      if (p > 0) {
        g.save(); g.globalAlpha *= p;
        g.translate(x + ww / 2, y + (1 - p) * 30); g.scale(lerp(1.25, 1, p), lerp(1.25, 1, p));
        font(84, 900); g.textAlign = 'center'; g.textBaseline = 'middle';
        if (hl) { g.fillStyle = vgrad(-40, 40, ['#FFE9A0', '#FFB02E']); g.shadowColor = 'rgba(255,160,40,0.9)'; g.shadowBlur = 30; }
        else g.fillStyle = '#FFFFFF';
        g.fillText(s, 0, 0);
        g.restore();
      }
      x += ww + space;
    });
  });
  const ul = eo(prog(lt, 3.2, 3.6));
  if (ul > 0) { g.fillStyle = hgrad(W / 2 - 300, W / 2 + 300, FIRE); g.shadowColor = 'rgba(255,90,20,0.8)'; g.shadowBlur = 18; rr(W / 2 - 300, 1165, 600 * ul, 8, 4); g.fill(); g.shadowBlur = 0; }
  const a = eo(prog(lt, 2.7, 3.1));
  g.save(); g.globalAlpha *= a;
  txt('— Dr. A.P.J. Abdul Kalam', W / 2, 1265 + (1 - a) * 20, 44, C.cream, 600);
  g.restore();
});

// 8. CTA
S(4.6, lt => {
  title('Ye Video Tumhare Liye Tha?', lt);
  pill("Comment Karo 'YES'", lt);
  const p = eo(prog(lt, 0.3, 0.7));
  if (p > 0) {
    const x = 90, y = 520, w = 900, h = 340;
    g.save(); g.globalAlpha *= p; g.translate(0, (1 - p) * 60);
    glass(x, y, w, h, 32, { conic: lt * 1.8 });
    avatar(x + 125, y + 125, 74, BRAND.initials, '#FF4A1C', '#FFB02E', lt * 2);
    txt(BRAND.handle.slice(1), x + 238, y + 95, 46, '#fff', 800, 'left');
    txt('Daily Motivation | Mindset | Growth', x + 238, y + 150, 30, C.grey, 600, 'left');
    const followed = lt > 1.35;
    const bw = 340, bh = 84, bx = x + w / 2 - bw / 2 + 40, by = y + 228;
    const press = lt > 1.22 && lt < 1.42 ? 0.92 : 1;
    g.save(); g.translate(bx + bw / 2, by + bh / 2); g.scale(press, press);
    if (followed) {
      g.fillStyle = 'rgba(255,255,255,0.08)'; rr(-bw / 2, -bh / 2, bw, bh, bh / 2); g.fill();
      g.strokeStyle = 'rgba(255,255,255,0.3)'; g.lineWidth = 2; g.stroke();
      check(-100, 0, 21, prog(lt, 1.35, 1.65)); txt('Following', 24, 3, 38, '#fff', 700);
    } else {
      g.fillStyle = hgrad(-bw / 2, bw / 2, FIRE); g.shadowColor = 'rgba(255,90,20,0.8)'; g.shadowBlur = 28 + 14 * Math.sin(lt * 8);
      rr(-bw / 2, -bh / 2, bw, bh, bh / 2); g.fill(); g.shadowBlur = 0;
      txt('Follow', 0, 3, 40, '#fff', 900);
    }
    g.restore();
    // tap indicator + ripple
    const tx = bx + bw / 2 + 50, ty = by + bh / 2 + 6;
    if (lt > 0.8 && lt < 1.35) {
      const m = eio(prog(lt, 0.8, 1.2));
      const fx = lerp(tx + 220, tx, m), fy = lerp(ty + 260, ty, m);
      g.fillStyle = 'rgba(255,255,255,0.85)'; g.shadowColor = 'rgba(0,0,0,0.5)'; g.shadowBlur = 20; circle(fx, fy, 26 * (lt > 1.22 ? 0.8 : 1)); g.fill(); g.shadowBlur = 0;
    }
    const rp = prog(lt, 1.25, 1.75);
    if (rp > 0 && rp < 1) { g.strokeStyle = `rgba(255,255,255,${0.8 * (1 - rp)})`; g.lineWidth = 5; circle(tx, ty, 20 + rp * 120); g.stroke(); }
    g.restore();
  }
  const c = eo(prog(lt, 1.7, 2.1));
  if (c > 0) {
    const x = 90, y = 905, w = 900, h = 290;
    g.save(); g.globalAlpha *= c; g.translate(0, (1 - c) * 50);
    glass(x, y, w, h, 30);
    txt('Comments', x + 44, y + 55, 32, C.grey, 600, 'left');
    avatar(x + 88, y + 160, 42, 'U', '#5B6CFF', '#9B5BFF');
    const typed = 'YES'.slice(0, Math.floor(prog(lt, 2.1, 2.55) * 3 + 0.001));
    txt('@you', x + 152, y + 135, 30, C.grey, 600, 'left');
    font(56, 900); g.fillStyle = vgrad(y + 160, y + 210, ['#FFE9A0', '#FFB02E']); g.textAlign = 'left'; g.textBaseline = 'middle';
    g.fillText(typed + (lt < 2.65 && Math.floor(lt * 4) % 2 ? '|' : ''), x + 152, y + 188);
    // send button
    const sent = prog(lt, 2.6, 2.8);
    g.save(); g.translate(x + w - 170, y + 165); g.scale(1 - 0.15 * Math.sin(Math.PI * sent), 1 - 0.15 * Math.sin(Math.PI * sent));
    g.fillStyle = sent > 0 ? hgrad(-34, 34, FIRE) : 'rgba(255,255,255,0.1)'; circle(0, 0, 36); g.fill();
    g.fillStyle = '#fff'; planePath(0, 0, 32); g.fill(); g.restore();
    const hp = eback(prog(lt, 2.75, 3.05));
    if (hp > 0) {
      g.save(); g.translate(x + w - 70, y + 165); g.scale(hp, hp);
      g.fillStyle = C.red; g.shadowColor = 'rgba(255,50,50,0.9)'; g.shadowBlur = 24; heartPath(0, 0, 44); g.fill(); g.restore();
      for (let i = 0; i < 7; i++) {
        const dt = lt - 2.8 - i * 0.07; if (dt < 0 || dt > 1.2) continue;
        const hx = x + w - 70 + Math.sin(dt * 6 + i) * 30 + (rnd(i) - 0.5) * 60, hy = y + 150 - dt * 330;
        g.save(); g.globalAlpha *= 1 - dt / 1.2; g.fillStyle = i % 2 ? C.red : '#FF6A8A'; heartPath(hx, hy, 18 + rnd(i * 3) * 12); g.fill(); g.restore();
      }
    }
    g.restore();
  }
  const acts = [['Like', heartPath], ['Share', planePath], ['Save', bookmarkPath]];
  acts.forEach(([label, icon], i) => {
    const p2 = eback(prog(lt, 3.0 + i * 0.2, 3.35 + i * 0.2));
    if (p2 <= 0) return;
    const cx = W / 2 + (i - 1) * 260, cy = 1300;
    const rp = prog(lt, 3.1 + i * 0.2, 3.7 + i * 0.2);
    g.save(); g.translate(cx, cy);
    if (rp > 0 && rp < 1) { g.strokeStyle = `rgba(255,150,60,${1 - rp})`; g.lineWidth = 4; circle(0, 0, 58 + rp * 50); g.stroke(); }
    g.scale(p2, p2);
    g.fillStyle = hgrad(-58, 58, FIRE); g.shadowColor = 'rgba(255,90,20,0.8)'; g.shadowBlur = 28; circle(0, 0, 58); g.fill(); g.shadowBlur = 0;
    g.fillStyle = vgrad(-58, 0, ['rgba(255,255,255,0.35)', 'rgba(255,255,255,0)']); circle(0, 0, 58); g.fill();
    g.fillStyle = '#fff'; icon(0, 2, 48); g.fill();
    g.restore();
    g.save(); g.globalAlpha *= clamp(p2); txt(label, cx, cy + 92, 32, C.cream, 700); g.restore();
  });
});

// 9. End card
S(2.2, lt => {
  const p = eback(prog(lt, 0.05, 0.5));
  raysBurst(W / 2, 740, 20, 900, lt * 0.35, 0.2 * eo(prog(lt, 0, 0.5)), '255,150,60');
  g.save(); g.translate(W / 2, 740); g.scale(p, p);
  g.shadowColor = 'rgba(255,120,30,0.9)'; g.shadowBlur = 70;
  avatar(0, 0, 165, BRAND.initials, '#FF4A1C', '#FFB02E', lt * 2.2);
  g.shadowBlur = 0;
  const pr = (lt * 0.9) % 1; g.strokeStyle = `rgba(255,194,61,${0.6 * (1 - pr)})`; g.lineWidth = 3; circle(0, 0, 200 + pr * 90); g.stroke();
  g.restore();
  for (let i = 0; i < 12; i++) {
    const a = i / 12 * TAU + lt * 0.4, d = 270 + rnd(i) * 90;
    sparkle(W / 2 + Math.cos(a) * d, 740 + Math.sin(a) * d * 0.9, 10 + rnd(i * 3) * 12, eo(prog(lt, 0.3, 0.6)) * (0.4 + 0.6 * Math.abs(Math.sin(lt * 3 + i))));
  }
  const a = eo(prog(lt, 0.3, 0.7));
  g.save(); g.globalAlpha *= a; g.translate(0, (1 - a) * 30);
  font(100, 900); g.textBaseline = 'middle'; g.textAlign = 'left';
  const w1 = g.measureText(BRAND.name + ' ').width, w2 = g.measureText(BRAND.surname).width, x0 = W / 2 - (w1 + w2) / 2;
  g.fillStyle = '#fff'; g.fillText(BRAND.name + ' ', x0, 1050);
  g.fillStyle = vgrad(1000, 1100, ['#FFC23D', '#FF5A14']); g.shadowColor = 'rgba(255,110,30,0.8)'; g.shadowBlur = 30; g.fillText(BRAND.surname, x0 + w1, 1050); g.shadowBlur = 0;
  shineText(BRAND.name + ' ' + BRAND.surname, x0, 1050, prog(lt, 0.8, 1.6), w1 + w2);
  txt(BRAND.handle, W / 2, 1145, 44, C.grey, 600);
  g.restore();
  const b = eback(prog(lt, 0.55, 0.95));
  if (b > 0) {
    font(42, 800); const s = 'Follow for Daily Motivation', tw = g.measureText(s).width;
    g.save(); g.translate(W / 2, 1290); g.scale(b * (1 + 0.03 * Math.sin(lt * 8)), b * (1 + 0.03 * Math.sin(lt * 8)));
    g.fillStyle = hgrad(-tw / 2, tw / 2, FIRE); g.shadowColor = 'rgba(255,90,20,0.8)'; g.shadowBlur = 36;
    rr(-tw / 2 - 55, -50, tw + 110, 100, 50); g.fill(); g.shadowBlur = 0;
    g.fillStyle = vgrad(-50, 50, ['rgba(255,255,255,0.3)', 'rgba(255,255,255,0)', 'rgba(255,255,255,0)']); g.fill();
    txt(s, 0, 3, 42, '#fff', 800);
    g.restore();
  }
});

// ---------- timeline + compositing ----------
let acc = 0;
for (const s of SCENES) { s.start = acc; acc += s.dur; }
const TOTAL = acc;

function overlays(t, frame, si) {
  // light leaks at cuts
  for (let i = 1; i < SCENES.length; i++) {
    const d = t - SCENES[i].start;
    if (Math.abs(d) < 0.35) {
      const k = 1 - Math.abs(d) / 0.35, x = lerp(-250, W + 250, (d + 0.35) / 0.7);
      g.save(); g.globalCompositeOperation = 'lighter';
      softDot(x, H * 0.38, 1000, `rgba(255,120,40,${0.42 * k})`);
      softDot(x, H * 0.38, 380, `rgba(255,230,190,${0.3 * k})`);
      g.restore();
    }
  }
  // letterbox for the quote
  const q = SCENES[7];
  if (si === 7) {
    const lt = t - q.start, k = eo(prog(lt, 0, 0.4)) * (1 - eo(prog(lt, q.dur - 0.3, q.dur)));
    g.fillStyle = '#000'; g.fillRect(0, 0, W, 150 * k); g.fillRect(0, H - 150 * k, W, 150 * k);
  }
  const v = g.createRadialGradient(W / 2, H / 2, H * 0.28, W / 2, H / 2, H * 0.78);
  v.addColorStop(0, 'rgba(0,0,0,0)'); v.addColorStop(1, 'rgba(0,0,0,0.7)');
  g.fillStyle = v; g.fillRect(0, 0, W, H);
  if (GRAIN.length) {
    g.save(); g.globalCompositeOperation = 'overlay'; g.globalAlpha = 0.09;
    g.drawImage(GRAIN[frame % GRAIN.length], -Math.floor(rnd(frame) * 40), -Math.floor(rnd(frame + 1) * 40), W + 40, H + 40);
    g.restore();
  }
  // progress bar
  const pw = W * t / TOTAL;
  g.fillStyle = hgrad(0, W, ['#FF4A1C', C.gold]); g.fillRect(0, 0, pw, 10);
  g.save(); g.globalCompositeOperation = 'lighter'; softDot(pw, 5, 40, 'rgba(255,200,100,0.8)'); g.restore();
}

function render(t, frame = 0) {
  if (!RUKO) { prebake(); makeGrain(); }
  t = clamp(t, 0, TOTAL - 1e-4);
  g.setTransform(1, 0, 0, 1, 0, 0); g.globalAlpha = 1; g.globalCompositeOperation = 'source-over';
  g.save();
  bg(t);
  let si = SCENES.findIndex(s => t >= s.start && t < s.start + s.dur); if (si < 0) si = SCENES.length - 1;
  const s = SCENES[si], lt = t - s.start;
  const fin = si === 0 ? 1 : eo(prog(lt, 0, 0.22));
  const fout = si === SCENES.length - 1 ? 1 - prog(lt, s.dur - 0.45, s.dur) : 1 - eio(prog(lt, s.dur - 0.18, s.dur));
  g.save(); g.globalAlpha = Math.min(fin, fout);
  const z = (1 + 0.035 * lt / s.dur) * (1 + 0.08 * (1 - fin)) * (1 + 0.06 * (1 - fout));
  g.translate(W / 2, H / 2); g.scale(z, z); g.translate(-W / 2, -H / 2);
  s.draw(lt);
  g.restore();
  subtitles(t);
  overlays(t, frame, si);
  g.restore();
}

// ---------- deterministic encoder ----------
async function renderVideo(opts = {}) {
  const N = Math.round(TOTAL * FPS);
  const chunks = []; let desc = null, err = null;
  const enc = new VideoEncoder({
    output: (chunk, meta) => {
      if (meta && meta.decoderConfig && meta.decoderConfig.description && !desc) desc = new Uint8Array(meta.decoderConfig.description);
      const b = new Uint8Array(chunk.byteLength); chunk.copyTo(b);
      chunks.push({ b, key: chunk.type === 'key', ts: chunk.timestamp });
    },
    error: e => { err = e; },
  });
  enc.configure({ codec: opts.codec || 'avc1.640028', width: W, height: H, bitrate: opts.bitrate || 14_000_000, framerate: FPS, avc: { format: 'avc' }, latencyMode: 'quality' });
  const t0 = performance.now();
  for (let i = 0; i < N; i++) {
    if (err) throw err;
    render(i / FPS, i);
    const fr = new VideoFrame(cv, { timestamp: Math.round(i * 1e6 / FPS), duration: Math.round(1e6 / FPS) });
    enc.encode(fr, { keyFrame: i % 60 === 0 }); fr.close();
    while (enc.encodeQueueSize > 6) await new Promise(r => setTimeout(r, 2));
  }
  await enc.flush(); enc.close();
  if (err) throw err;
  let bin = ''; desc.forEach(v => { bin += String.fromCharCode(v); });
  const meta = { w: W, h: H, fps: FPS, sizes: chunks.map(c => c.b.length), keys: chunks.map(c => (c.key ? 1 : 0)), ts: chunks.map(c => c.ts), desc: btoa(bin) };
  const mj = new TextEncoder().encode(JSON.stringify(meta));
  const hdr = new Uint8Array(4); new DataView(hdr.buffer).setUint32(0, mj.length);
  return { blob: new Blob([hdr, mj, ...chunks.map(c => c.b)]), frames: N, ms: Math.round(performance.now() - t0) };
}

window.render = render; window.renderVideo = renderVideo; window.TOTAL = TOTAL; window.SCENES = SCENES;
render(0);
