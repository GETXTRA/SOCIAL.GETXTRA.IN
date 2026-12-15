// Motivation reel - 1080x1920, Hinglish, @kamleshchopra7611
// render(t) draws frame at time t (seconds). record() renders the whole reel
// in real time with synthesized music and returns an MP4 (or WebM) Blob.

const W = 1080, H = 1920;
const cv = document.getElementById('c');
const g = cv.getContext('2d');

const BRAND = { name: 'Kamlesh', surname: 'Chopra', handle: '@kamleshchopra7611', initials: 'KC' };
const C = { orange: '#FF7A18', gold: '#FFC23D', red: '#FF3B3B', hl: '#FFA62B', grey: '#8A8A99' };
const FONT = '"Poppins","Montserrat","Segoe UI","Helvetica Neue",Arial,sans-serif';

// ---------- helpers ----------
const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
const prog = (t, a, b) => clamp((t - a) / (b - a));
const eo = x => 1 - Math.pow(1 - x, 3);
const eio = x => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
const eback = x => { if (x <= 0) return 0; if (x >= 1) return 1; const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2); };
const lerp = (a, b, x) => a + (b - a) * x;
const rnd = i => { const r = Math.sin(i * 12.9898 + 4.1) * 43758.5453; return r - Math.floor(r); };

function rr(x, y, w, h, r) { g.beginPath(); g.roundRect(x, y, w, h, r); }
function font(sz, wt = 800) { g.font = `${wt} ${sz}px ${FONT}`; }
function txt(s, x, y, sz, color = '#fff', wt = 800, align = 'center') {
  font(sz, wt); g.fillStyle = color; g.textAlign = align; g.textBaseline = 'middle'; g.fillText(s, x, y);
}
function fitFont(s, maxW, sz, wt = 800) { font(sz, wt); const w = g.measureText(s).width; return w > maxW ? sz * maxW / w : sz; }

function card(x, y, w, h, r = 30, glow = false) {
  g.save();
  g.shadowColor = glow ? 'rgba(255,110,30,0.45)' : 'rgba(0,0,0,0.65)';
  g.shadowBlur = glow ? 50 : 40; g.shadowOffsetY = glow ? 0 : 14;
  const gr = g.createLinearGradient(0, y, 0, y + h);
  gr.addColorStop(0, '#1f1f29'); gr.addColorStop(1, '#121218');
  g.fillStyle = gr; rr(x, y, w, h, r); g.fill();
  g.shadowColor = 'transparent';
  g.strokeStyle = glow ? 'rgba(255,140,40,0.55)' : 'rgba(255,255,255,0.09)'; g.lineWidth = glow ? 3 : 2; g.stroke();
  g.restore();
}

function check(x, y, r, p) {
  if (p <= 0) { g.save(); g.strokeStyle = 'rgba(255,255,255,0.25)'; g.lineWidth = 4; g.beginPath(); g.arc(x, y, r, 0, 7); g.stroke(); g.restore(); return; }
  g.save();
  g.fillStyle = C.orange; g.shadowColor = 'rgba(255,120,30,0.7)'; g.shadowBlur = 20;
  g.beginPath(); g.arc(x, y, r * eback(clamp(p * 1.6)), 0, 7); g.fill(); g.shadowBlur = 0;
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
  g.save(); g.strokeStyle = color; g.lineWidth = s * 0.16; g.lineCap = 'round';
  g.shadowColor = 'rgba(255,40,40,0.6)'; g.shadowBlur = 16;
  const a = clamp(p * 2), b = clamp(p * 2 - 1);
  g.beginPath(); g.moveTo(x - s / 2, y - s / 2); g.lineTo(x - s / 2 + s * a, y - s / 2 + s * a); g.stroke();
  if (b > 0) { g.beginPath(); g.moveTo(x + s / 2, y - s / 2); g.lineTo(x + s / 2 - s * b, y - s / 2 + s * b); g.stroke(); }
  g.restore();
}

function avatar(x, y, r, label, colA = '#FF4D1C', colB = '#FFB02E') {
  g.save();
  const gr = g.createLinearGradient(x - r, y - r, x + r, y + r);
  gr.addColorStop(0, colA); gr.addColorStop(1, colB);
  g.fillStyle = gr; g.beginPath(); g.arc(x, y, r, 0, 7); g.fill();
  txt(label, x, y + 2, r * 0.8, '#fff', 800);
  g.restore();
}

function star(x, y, r, color) {
  g.save(); g.fillStyle = color; g.beginPath();
  for (let i = 0; i < 10; i++) { const a = -Math.PI / 2 + i * Math.PI / 5, rad = i % 2 ? r * 0.45 : r; g.lineTo(x + Math.cos(a) * rad, y + Math.sin(a) * rad); }
  g.closePath(); g.fill(); g.restore();
}

// ---------- background ----------
const EMBERS = [...Array(46)].map((_, i) => ({ x: rnd(i) * W, sp: 50 + rnd(i + 100) * 110, ph: rnd(i + 200) * H, s: 2 + rnd(i + 300) * 4, a: 0.25 + 0.55 * rnd(i + 400), w: rnd(i + 500) * 6 }));

function blob(x, y, r, c) {
  const gr = g.createRadialGradient(x, y, 0, x, y, r);
  gr.addColorStop(0, c); gr.addColorStop(1, 'rgba(0,0,0,0)');
  g.fillStyle = gr; g.fillRect(0, 0, W, H);
}

function bg(t) {
  g.fillStyle = '#060608'; g.fillRect(0, 0, W, H);
  blob(W * 0.18 + Math.sin(t * 0.4) * 140, H * 0.16 + Math.cos(t * 0.3) * 90, 950, 'rgba(255,80,20,0.40)');
  blob(W * 0.88 + Math.cos(t * 0.33) * 110, H * 0.84 + Math.sin(t * 0.27) * 130, 1050, 'rgba(110,40,210,0.32)');
  blob(W * 0.5 + Math.sin(t * 0.21) * 80, H * 0.52 + Math.sin(t * 0.5) * 70, 720, 'rgba(255,170,40,0.09)');
  for (const e of EMBERS) {
    const y = H + 40 - ((t * e.sp + e.ph) % (H + 80));
    const x = e.x + Math.sin(t * 1.3 + e.w) * 18;
    const fade = clamp(y / (H * 0.5));
    g.fillStyle = `rgba(255,${140 + Math.floor(e.w * 15)},50,${e.a * fade})`;
    g.beginPath(); g.arc(x, y, e.s, 0, 7); g.fill();
  }
  const v = g.createRadialGradient(W / 2, H / 2, H * 0.3, W / 2, H / 2, H * 0.75);
  v.addColorStop(0, 'rgba(0,0,0,0)'); v.addColorStop(1, 'rgba(0,0,0,0.65)');
  g.fillStyle = v; g.fillRect(0, 0, W, H);
}

// ---------- shared UI ----------
function title(s, lt, y = 300) {
  const p = eo(prog(lt, 0, 0.45));
  const sz = fitFont(s, 980, 96);
  g.save(); g.globalAlpha *= p;
  g.shadowColor = 'rgba(255,120,30,0.55)'; g.shadowBlur = 34;
  txt(s, W / 2, y + (1 - p) * 50, sz, '#fff', 800);
  g.restore();
}

function pill(s, lt, y = 415, delay = 0.25) {
  const p = eback(prog(lt, delay, delay + 0.45));
  if (p <= 0) return;
  font(42, 700); const tw = g.measureText(s).width;
  const w = tw + 80, h = 78;
  g.save(); g.translate(W / 2, y); g.scale(p, p);
  const gr = g.createLinearGradient(-w / 2, 0, w / 2, 0);
  gr.addColorStop(0, '#FF4A1C'); gr.addColorStop(1, '#FF9C1F');
  g.fillStyle = gr; g.shadowColor = 'rgba(255,90,20,0.65)'; g.shadowBlur = 30;
  rr(-w / 2, -h / 2, w, h, h / 2); g.fill(); g.shadowBlur = 0;
  txt(s, 0, 3, 42, '#fff', 700);
  g.restore();
}

function caption(caps, lt) {
  let idx = -1;
  for (let i = 0; i < caps.length; i++) if (lt >= caps[i][0]) idx = i;
  if (idx < 0) return;
  const [t0, s] = caps[idx];
  const p = eo(prog(lt, t0, t0 + 0.25));
  const segs = s.split('*');
  let sz = 54; font(sz, 700);
  const width = () => segs.reduce((a, x) => a + g.measureText(x).width, 0);
  let tw = width();
  if (tw > 900) { sz = sz * 900 / tw; font(sz, 700); tw = width(); }
  const w = tw + 100, h = Math.max(110, sz * 2.05);
  g.save(); g.globalAlpha *= p;
  g.translate(W / 2, 1610 + (1 - p) * 20);
  g.fillStyle = 'rgba(16,16,22,0.93)'; g.shadowColor = 'rgba(0,0,0,0.6)'; g.shadowBlur = 30;
  rr(-w / 2, -h / 2, w, h, h / 2); g.fill(); g.shadowBlur = 0;
  g.strokeStyle = 'rgba(255,255,255,0.16)'; g.lineWidth = 2; g.stroke();
  let x = -tw / 2; g.textAlign = 'left'; g.textBaseline = 'middle'; font(sz, 700);
  segs.forEach((seg, i) => { g.fillStyle = i % 2 ? C.hl : '#fff'; g.fillText(seg, x, 3); x += g.measureText(seg).width; });
  g.restore();
}

// ---------- scenes ----------
// each scene: dur, draw(lt) ; lt = local time
const SCENES = [];
const S = (dur, draw) => SCENES.push({ dur, draw });

// 0. HOOK
S(3.0, lt => {
  // pulse rings
  for (let i = 0; i < 3; i++) {
    const k = ((lt * 0.9 + i / 3) % 1);
    g.save(); g.strokeStyle = `rgba(255,110,30,${0.5 * (1 - k)})`; g.lineWidth = 6;
    g.beginPath(); g.arc(W / 2, 700, 180 + k * 420, 0, 7); g.stroke(); g.restore();
  }
  const pp = eo(prog(lt, 0, 0.35));
  const sc = lerp(1.25, 1, pp);
  const shake = (1 - prog(lt, 0.2, 0.75)) * 14;
  g.save();
  g.translate(W / 2 + Math.sin(lt * 90) * shake, 700 + Math.cos(lt * 70) * shake);
  g.scale(sc, sc);
  font(250, 900);
  const gr = g.createLinearGradient(0, -120, 0, 120);
  gr.addColorStop(0, C.gold); gr.addColorStop(1, '#FF4A1C');
  g.fillStyle = gr; g.textAlign = 'center'; g.textBaseline = 'middle';
  g.shadowColor = 'rgba(255,90,20,0.8)'; g.shadowBlur = 60;
  g.fillText('RUKO!', 0, 0);
  g.restore();

  const a = eo(prog(lt, 0.5, 0.9));
  g.save(); g.globalAlpha *= a;
  txt('Scroll mat karo...', W / 2, 920 + (1 - a) * 30, 72, '#fff', 800);
  g.restore();

  // 30 sec timer ring
  const b = eo(prog(lt, 0.9, 1.3));
  if (b > 0) {
    g.save(); g.globalAlpha *= b;
    const cx = W / 2, cy = 1200, r = 150;
    g.strokeStyle = 'rgba(255,255,255,0.12)'; g.lineWidth = 16; g.beginPath(); g.arc(cx, cy, r, 0, 7); g.stroke();
    const sweep = eio(prog(lt, 1.0, 2.8));
    g.strokeStyle = C.orange; g.lineCap = 'round'; g.shadowColor = 'rgba(255,110,30,0.8)'; g.shadowBlur = 25;
    g.beginPath(); g.arc(cx, cy, r, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * Math.max(0.01, sweep)); g.stroke();
    g.shadowBlur = 0;
    txt(String(Math.round(TOTAL)), cx, cy - 12, 120, '#fff', 900);
    txt('SECONDS', cx, cy + 70, 32, C.grey, 700);
    g.restore();
  }
  caption([[0, '*Ruko!*'], [0.9, 'Agar tum *give up* karne wale ho,'], [2.0, 'toh ye video *tumhare liye* hai.']], lt);
  // orange flash
  const f = 1 - prog(lt, 0.05, 0.35);
  if (f > 0 && lt > 0.05) { g.fillStyle = `rgba(255,150,60,${0.35 * f})`; g.fillRect(0, 0, W, H); }
});

// 1. Log kya kahenge
S(4.0, lt => {
  title('Log Kya Kahenge?', lt);
  pill('Sabne Kaha Tha...', lt);
  const items = [['R', '@relative_ji', 'Tumse nahi hoga.', '#5B6CFF', '#9B5BFF'],
                 ['D', '@dost_99', 'Ye sab time waste hai.', '#20B486', '#4FD1A5'],
                 ['S', '@society', 'Log kya kahenge?', '#FF4D7D', '#FF8A5B']];
  items.forEach((it, i) => {
    const p = eo(prog(lt, 0.45 + i * 0.4, 0.85 + i * 0.4));
    if (p <= 0) return;
    const y = 560 + i * 215, x = 90, w = 900, h = 175;
    const dir = i % 2 ? 1 : -1;
    g.save(); g.globalAlpha *= p; g.translate(dir * (1 - p) * 140, 0);
    const dim = 1 - 0.45 * prog(lt, 2.3 + i * 0.12, 2.6 + i * 0.12);
    g.globalAlpha *= dim;
    card(x, y, w, h, 28);
    avatar(x + 85, y + h / 2, 48, it[0], it[3], it[4]);
    txt(it[1], x + 160, y + 58, 34, C.grey, 600, 'left');
    txt(it[2], x + 160, y + 112, 46, '#fff', 700, 'left');
    // strike
    const sp = prog(lt, 2.3 + i * 0.12, 2.6 + i * 0.12);
    if (sp > 0) {
      font(46, 700); const tw = g.measureText(it[2]).width;
      g.globalAlpha /= dim;
      g.strokeStyle = C.red; g.lineWidth = 7; g.lineCap = 'round';
      g.beginPath(); g.moveTo(x + 150, y + 112); g.lineTo(x + 150 + (tw + 20) * sp, y + 112); g.stroke();
    }
    g.restore();
  });
  // stamp
  const s = prog(lt, 2.9, 3.2);
  if (s > 0) {
    g.save(); g.translate(W / 2 + 170, 1260); g.rotate(-0.16);
    const k = lerp(2.2, 1, eo(s)); g.scale(k, k); g.globalAlpha *= eo(s);
    g.strokeStyle = C.orange; g.lineWidth = 8; g.shadowColor = 'rgba(255,110,30,0.7)'; g.shadowBlur = 25;
    rr(-230, -62, 460, 124, 18); g.stroke(); g.shadowBlur = 0;
    txt('IGNORE KARO', 0, 4, 62, C.orange, 900);
    g.restore();
  }
  caption([[0, 'Log kahenge — *tumse nahi hoga*.'], [2.3, 'Unki baaton pe mat ruko,'], [3.0, '*kaam ko bolne do.*']], lt);
});

// 2. 1% rule
S(4.4, lt => {
  title('1% Daily Rule', lt);
  pill('Compound Effect', lt);
  const cp = eio(prog(lt, 0.5, 2.8));
  const val = Math.pow(1.01, 365 * cp);
  const pop = eback(prog(lt, 0.3, 0.7));
  g.save(); g.translate(W / 2, 680); g.scale(pop, pop);
  g.shadowColor = 'rgba(255,150,40,0.7)'; g.shadowBlur = 45;
  const gr = g.createLinearGradient(0, -90, 0, 90); gr.addColorStop(0, C.gold); gr.addColorStop(1, C.orange);
  font(190, 900); g.fillStyle = gr; g.textAlign = 'center'; g.textBaseline = 'middle';
  g.fillText(val.toFixed(val < 10 ? 2 : 1) + 'x', 0, 0);
  g.restore();
  g.save(); g.globalAlpha *= pop;
  txt(`Din ${Math.round(365 * cp)} / 365`, W / 2, 830, 40, C.grey, 700);
  g.restore();

  // graph
  const a = eo(prog(lt, 0.6, 1.0));
  if (a > 0) {
    g.save(); g.globalAlpha *= a;
    const x = 90, y = 920, w = 900, h = 520;
    card(x, y, w, h, 30);
    txt('365 din ka farak', x + 40, y + 55, 34, C.grey, 600, 'left');
    const gx = x + 60, gy = y + 110, gw = w - 120, gh = h - 190;
    g.strokeStyle = 'rgba(255,255,255,0.08)'; g.lineWidth = 2;
    for (let i = 0; i <= 3; i++) { g.beginPath(); g.moveTo(gx, gy + gh * i / 3); g.lineTo(gx + gw, gy + gh * i / 3); g.stroke(); }
    const maxV = 37.8, n = Math.floor(120 * cp);
    const yOf = v => gy + gh - (v / maxV) * gh * 0.92 - gh * 0.04;
    // worse line
    g.strokeStyle = C.grey; g.lineWidth = 6; g.beginPath();
    for (let i = 0; i <= n; i++) { const d = 365 * i / 120; g.lineTo(gx + gw * i / 120, yOf(Math.pow(0.99, d)) + 4); }
    g.stroke();
    // better line
    g.strokeStyle = C.orange; g.lineWidth = 8; g.shadowColor = 'rgba(255,110,30,0.8)'; g.shadowBlur = 20; g.beginPath();
    for (let i = 0; i <= n; i++) { const d = 365 * i / 120; g.lineTo(gx + gw * i / 120, yOf(Math.pow(1.01, d))); }
    g.stroke(); g.shadowBlur = 0;
    if (n > 0) { g.fillStyle = '#fff'; g.beginPath(); g.arc(gx + gw * n / 120, yOf(Math.pow(1.01, 365 * n / 120)), 12, 0, 7); g.fill(); }
    const l = prog(lt, 2.8, 3.2);
    g.globalAlpha *= l;
    txt('1% better roz = 37.8x', x + 40, y + h - 50, 36, C.hl, 800, 'left');
    txt('1% worse = 0.03x', x + w - 40, y + h - 50, 32, C.grey, 700, 'right');
    g.restore();
  }
  caption([[0, 'Roz sirf *1% better* bano —'], [2.4, 'saal ke end mein *37 guna* aage.']], lt);
});

// 3. Motivation vs discipline
S(4.2, lt => {
  title('Motivation vs Discipline', lt);
  pill('Asli Secret', lt);
  const rows = [['Motivation', lt => 1 - 0.88 * eio(prog(lt, 0.9, 2.6)), false],
                ['Discipline', () => 1, true]];
  rows.forEach((r, i) => {
    const p = eo(prog(lt, 0.4 + i * 0.3, 0.8 + i * 0.3));
    if (p <= 0) return;
    const x = 90, y = 540 + i * 230, w = 900, h = 190;
    g.save(); g.globalAlpha *= p; g.translate(0, (1 - p) * 40);
    card(x, y, w, h, 28, r[2] && lt > 2.6);
    txt(r[0], x + 45, y + 60, 46, '#fff', 800, 'left');
    let lvl = r[1](lt);
    if (!r[2] && lt > 1.2) lvl *= 0.92 + 0.08 * Math.sin(lt * 37);
    // battery
    const bx = x + 45, by = y + 100, bw = 720, bh = 56;
    g.strokeStyle = 'rgba(255,255,255,0.3)'; g.lineWidth = 4; rr(bx, by, bw, bh, 14); g.stroke();
    g.fillStyle = 'rgba(255,255,255,0.3)'; rr(bx + bw + 6, by + 16, 14, 24, 4); g.fill();
    const col = r[2] ? C.orange : (lvl < 0.35 ? C.red : lvl < 0.65 ? '#FFB02E' : '#3DDC84');
    g.fillStyle = col; if (r[2]) { g.shadowColor = 'rgba(255,120,30,0.8)'; g.shadowBlur = 22; }
    rr(bx + 7, by + 7, (bw - 14) * lvl, bh - 14, 9); g.fill(); g.shadowBlur = 0;
    txt(Math.round(lvl * 100) + '%', x + w - 45, y + 60, 44, col, 800, 'right');
    g.restore();
  });
  // streak
  const s = eo(prog(lt, 1.6, 2.0));
  if (s > 0) {
    g.save(); g.globalAlpha *= s;
    const x = 90, y = 1030, w = 900, h = 330;
    card(x, y, w, h, 28);
    txt('Discipline streak', x + 45, y + 60, 36, C.grey, 600, 'left');
    const days = ['M', 'T', 'W', 'T', 'F', 'S', 'S'];
    days.forEach((d, i) => {
      const cx = x + 95 + i * 118, cy = y + 165;
      check(cx, cy, 42, prog(lt, 1.9 + i * 0.17, 2.2 + i * 0.17));
      txt(d, cx, cy + 82, 32, '#fff', 700);
    });
    const f = prog(lt, 3.1, 3.4);
    g.globalAlpha *= f;
    txt('7 / 7 din', x + w - 45, y + 60, 38, C.hl, 800, 'right');
    g.restore();
  }
  caption([[0, '*Motivation* aata-jaata hai,'], [2.2, '*discipline* roz kaam aata hai.']], lt);
});

// 4. Fail = step
S(4.2, lt => {
  title('Fail Hona = Seekhna', lt);
  pill('Har Girna Ek Seedhi', lt);
  const steps = ['Fail', 'Seekho', 'Phir Try', 'JEET'];
  const sw = 225, sh = 130, baseY = 1400, x0 = 90;
  const pos = [];
  steps.forEach((s, i) => {
    const p = eo(prog(lt, 0.35 + i * 0.3, 0.7 + i * 0.3));
    const x = x0 + i * sw, top = baseY - (i + 1) * sh - 40 - i * 60;
    pos.push([x + sw / 2 - 6, top]);
    if (p <= 0) return;
    g.save(); g.globalAlpha *= p; g.translate(0, (1 - p) * 80);
    const last = i === 3;
    card(x, top, sw - 12, baseY - top, 24, last && lt > 2.8);
    if (last) { g.fillStyle = 'rgba(255,122,24,0.18)'; rr(x, top, sw - 12, baseY - top, 24); g.fill(); }
    txt(s, x + (sw - 12) / 2, top + 60, last ? 46 : 38, last ? C.gold : '#fff', 800);
    txt('0' + (i + 1), x + (sw - 12) / 2, baseY - 50, 34, C.grey, 700);
    g.restore();
  });
  // jumping dot
  const jt = prog(lt, 1.5, 3.0) * 3;
  if (lt > 1.4) {
    const i = Math.min(2, Math.floor(jt)), f = jt - i;
    const [ax, ay] = pos[i], [bx, by] = pos[Math.min(3, i + 1)];
    const k = eio(clamp(f));
    const x = lerp(ax, bx, k), y = lerp(ay, by, k) - Math.sin(Math.PI * clamp(f)) * 110 - 34;
    g.save(); g.fillStyle = '#fff'; g.shadowColor = 'rgba(255,200,80,0.9)'; g.shadowBlur = 30;
    g.beginPath(); g.arc(x, y, 26, 0, 7); g.fill(); g.restore();
  }
  // trophy burst
  const b = prog(lt, 3.0, 3.6);
  if (b > 0) {
    const [cx, cy0] = pos[3]; const cy = cy0 - 150;
    for (let i = 0; i < 12; i++) {
      const a = i / 12 * Math.PI * 2, d = 40 + eo(b) * 150;
      g.save(); g.globalAlpha *= 1 - b; star(cx + Math.cos(a) * d, cy + Math.sin(a) * d, 14, C.gold); g.restore();
    }
    g.save(); g.shadowColor = 'rgba(255,190,60,0.9)'; g.shadowBlur = 40; star(cx, cy, 70 * eback(clamp(b * 2)), C.gold); g.restore();
  }
  caption([[0, 'Har *failure* ek seedhi hai —'], [2.2, '*girna* haar nahi, *rukna* haar hai.']], lt);
});

// 5. Comparison
S(4.2, lt => {
  title('Comparison Band Karo', lt);
  pill('Apni Race, Apna Time', lt);
  const books = [['Tumhara', 'Chapter 1', 0.06], ['Unka', 'Chapter 20', 1]];
  books.forEach((b, i) => {
    const p = eo(prog(lt, 0.4 + i * 0.35, 0.8 + i * 0.35));
    if (p <= 0) return;
    const x = 90 + i * 470, y = 540, w = 430, h = 430;
    g.save(); g.globalAlpha *= p; g.translate(0, (1 - p) * 50);
    card(x, y, w, h, 28);
    txt(b[0], x + w / 2, y + 80, 38, C.grey, 600);
    txt(b[1], x + w / 2, y + 180, 58, i ? '#fff' : C.hl, 900);
    const bp = eio(prog(lt, 0.8 + i * 0.35, 1.8 + i * 0.35)) * b[2];
    g.fillStyle = 'rgba(255,255,255,0.1)'; rr(x + 45, y + 290, w - 90, 26, 13); g.fill();
    g.fillStyle = i ? '#9B9BB0' : C.orange; rr(x + 45, y + 290, Math.max(26, (w - 90) * bp), 26, 13); g.fill();
    txt(Math.round(bp * 100) + '% story', x + w / 2, y + 365, 32, C.grey, 600);
    g.restore();
  });
  const v = eback(prog(lt, 1.3, 1.7));
  if (v > 0) {
    g.save(); g.translate(W / 2, 755); g.scale(v, v);
    g.fillStyle = '#0c0c10'; g.beginPath(); g.arc(0, 0, 52, 0, 7); g.fill();
    g.strokeStyle = C.orange; g.lineWidth = 4; g.stroke();
    txt('VS', 0, 3, 38, C.orange, 900); g.restore();
  }
  cross(W / 2, 755, 150, prog(lt, 2.2, 2.6));
  const k = eo(prog(lt, 2.5, 2.9));
  if (k > 0) {
    g.save(); g.globalAlpha *= k; g.translate(0, (1 - k) * 50);
    const x = 90, y = 1040, w = 900, h = 300;
    card(x, y, w, h, 28, true);
    txt('Asli competition', x + w / 2, y + 70, 36, C.grey, 600);
    txt('Kal ka Tum', x + 230, y + 175, 52, '#9B9BB0', 800);
    g.strokeStyle = C.orange; g.lineWidth = 9; g.lineCap = 'round'; g.lineJoin = 'round';
    g.beginPath(); g.moveTo(W / 2 - 34, y + 175); g.lineTo(W / 2 + 30, y + 175);
    g.moveTo(W / 2 + 8, y + 153); g.lineTo(W / 2 + 32, y + 175); g.lineTo(W / 2 + 8, y + 197); g.stroke();
    txt('Aaj ka Tum', x + w - 230, y + 175, 52, C.gold, 900);
    g.restore();
  }
  caption([[0, 'Apne *Chapter 1* ko'], [1.3, 'kisi ke *Chapter 20* se mat milao.'], [2.6, 'Bas *kal se behtar* bano.']], lt);
});

// 6. Start today
S(4.2, lt => {
  title('Aaj Se Shuru Karo', lt);
  pill('Bas 3 Steps', lt);
  const k1 = eo(prog(lt, 0.3, 0.6));
  g.save(); g.globalAlpha *= k1 * (1 - 0.55 * prog(lt, 0.9, 1.1));
  txt('KAL', W / 2 - 220, 640, 140, '#9B9BB0', 900);
  g.restore();
  if (lt > 0.7) {
    const sp = prog(lt, 0.7, 0.95);
    g.save(); g.strokeStyle = C.red; g.lineWidth = 14; g.lineCap = 'round';
    g.beginPath(); g.moveTo(W / 2 - 370, 640); g.lineTo(W / 2 - 370 + 300 * sp, 640); g.stroke(); g.restore();
  }
  const k2 = eback(prog(lt, 1.0, 1.4));
  if (k2 > 0) {
    g.save(); g.translate(W / 2 + 200, 640); g.scale(k2, k2);
    g.shadowColor = 'rgba(255,150,40,0.85)'; g.shadowBlur = 50;
    const gr = g.createLinearGradient(0, -70, 0, 70); gr.addColorStop(0, C.gold); gr.addColorStop(1, C.orange);
    font(160, 900); g.fillStyle = gr; g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillText('AAJ', 0, 0);
    g.restore();
  }
  const list = ['Ek goal likho', 'Phone side mein rakho', 'Pehla step aaj lo'];
  list.forEach((s, i) => {
    const p = eo(prog(lt, 1.4 + i * 0.25, 1.75 + i * 0.25));
    if (p <= 0) return;
    const x = 90, y = 820 + i * 175, w = 900, h = 145;
    g.save(); g.globalAlpha *= p; g.translate((1 - p) * -60, 0);
    card(x, y, w, h, 26);
    g.fillStyle = C.orange; g.beginPath(); g.arc(x + 75, y + h / 2, 32, 0, 7); g.fill();
    txt(String(i + 1), x + 75, y + h / 2 + 2, 36, '#fff', 800);
    txt(s, x + 135, y + h / 2 + 2, 46, '#fff', 700, 'left');
    check(x + w - 70, y + h / 2, 32, prog(lt, 2.3 + i * 0.35, 2.6 + i * 0.35));
    g.restore();
  });
  caption([[0, '*Kal* nahi —'], [1.0, '*aaj* se.'], [1.7, 'Goal likho, phone side, *pehla step lo*.']], lt);
});

// 7. Quote
S(4.0, lt => {
  title('Yaad Rakhna', lt, 320);
  g.save(); g.globalAlpha *= eo(prog(lt, 0.1, 0.5)) * 0.25;
  txt('\u201C', 200, 600, 360, C.orange, 900);
  g.restore();
  const lines = [['Sapne woh *nahi*', 0], ['jo *neend* mein aayein,', 0], ['sapne woh hain', 1], ['jo *neend na* *aane de.*', 1]];
  const words = [];
  lines.forEach(([l], li) => {
    l.split(' ').forEach(w => words.push({ w, li }));
  });
  let wi = 0;
  lines.forEach(([l], li) => {
    const ws = l.split(' ');
    font(80, 800);
    const plain = ws.map(w => w.replace(/\*/g, ''));
    const total = plain.reduce((a, w) => a + g.measureText(w + ' ').width, 0) - g.measureText(' ').width;
    let x = W / 2 - total / 2;
    const y = 690 + li * 125 + (li > 1 ? 40 : 0);
    ws.forEach((w, j) => {
      const t0 = 0.35 + wi * 0.16; wi++;
      const p = eo(prog(lt, t0, t0 + 0.3));
      const hl = w.includes('*');
      const s = plain[j];
      g.save(); g.globalAlpha *= p;
      font(80, 800); g.textAlign = 'left'; g.textBaseline = 'middle';
      g.fillStyle = hl ? C.gold : '#fff';
      if (hl) { g.shadowColor = 'rgba(255,160,40,0.8)'; g.shadowBlur = 28; }
      g.fillText(s, x, y + (1 - p) * 26);
      g.restore();
      x += g.measureText(s + ' ').width;
    });
  });
  const a = eo(prog(lt, 2.6, 3.0));
  g.save(); g.globalAlpha *= a;
  g.fillStyle = C.orange; g.fillRect(W / 2 - 60, 1260, 120, 5);
  txt('— Dr. A.P.J. Abdul Kalam', W / 2, 1330, 44, C.grey, 600);
  g.restore();
  caption([[0, 'Is line ko *save* kar lo.']], lt);
});

// 8. CTA
S(4.6, lt => {
  title('Ye Video Tumhare Liye Tha?', lt);
  pill("Comment Karo 'YES'", lt);
  const p = eo(prog(lt, 0.3, 0.7));
  if (p > 0) {
    const x = 90, y = 520, w = 900, h = 330;
    g.save(); g.globalAlpha *= p; g.translate(0, (1 - p) * 50);
    card(x, y, w, h, 30);
    avatar(x + 120, y + 120, 75, BRAND.initials);
    g.strokeStyle = C.gold; g.lineWidth = 5; g.beginPath(); g.arc(x + 120, y + 120, 84, 0, 7); g.stroke();
    txt(BRAND.handle.slice(1), x + 225, y + 92, 46, '#fff', 800, 'left');
    txt('Daily Motivation | Mindset | Growth', x + 225, y + 148, 30, C.grey, 600, 'left');
    const followed = lt > 1.35;
    const bw = 330, bh = 82, bx = x + w / 2 - bw / 2, by = y + 225;
    const press = lt > 1.25 && lt < 1.45 ? 0.94 : 1;
    g.save(); g.translate(bx + bw / 2, by + bh / 2); g.scale(press, press);
    if (followed) {
      g.fillStyle = 'rgba(255,255,255,0.08)'; rr(-bw / 2, -bh / 2, bw, bh, bh / 2); g.fill();
      g.strokeStyle = 'rgba(255,255,255,0.3)'; g.lineWidth = 2; g.stroke();
      check(-95, 0, 20, prog(lt, 1.35, 1.6));
      txt('Following', 22, 3, 38, '#fff', 700);
    } else {
      const gr = g.createLinearGradient(-bw / 2, 0, bw / 2, 0); gr.addColorStop(0, '#FF4A1C'); gr.addColorStop(1, '#FF9C1F');
      g.fillStyle = gr; g.shadowColor = 'rgba(255,90,20,0.7)'; g.shadowBlur = 25;
      rr(-bw / 2, -bh / 2, bw, bh, bh / 2); g.fill(); g.shadowBlur = 0;
      txt('Follow', 0, 3, 40, '#fff', 800);
    }
    g.restore();
    // cursor
    if (lt > 0.7 && lt < 2.0) {
      const m = eio(prog(lt, 0.7, 1.2));
      const cx = lerp(x + w + 40, bx + bw / 2 + 60, m), cy = lerp(y + h + 120, by + bh / 2 + 20, m);
      g.save(); g.fillStyle = '#fff'; g.strokeStyle = '#000'; g.lineWidth = 3;
      g.beginPath(); g.moveTo(cx, cy); g.lineTo(cx, cy + 62); g.lineTo(cx + 16, cy + 47); g.lineTo(cx + 30, cy + 75); g.lineTo(cx + 40, cy + 70); g.lineTo(cx + 27, cy + 43); g.lineTo(cx + 48, cy + 43); g.closePath();
      g.fill(); g.stroke(); g.restore();
    }
    g.restore();
  }
  // comment box
  const c = eo(prog(lt, 1.7, 2.1));
  if (c > 0) {
    const x = 90, y = 900, w = 900, h = 290;
    g.save(); g.globalAlpha *= c; g.translate(0, (1 - c) * 40);
    card(x, y, w, h, 28);
    txt('Comments', x + 45, y + 55, 32, C.grey, 600, 'left');
    avatar(x + 85, y + 150, 42, 'U', '#5B6CFF', '#9B5BFF');
    const typed = 'YES'.slice(0, Math.floor(prog(lt, 2.1, 2.6) * 3 + 0.001));
    txt('@you', x + 150, y + 125, 30, C.grey, 600, 'left');
    txt(typed + (lt < 2.7 && Math.floor(lt * 4) % 2 ? '|' : ''), x + 150, y + 175, 52, C.gold, 900, 'left');
    const hp = eback(prog(lt, 2.7, 3.0));
    if (hp > 0) {
      g.save(); g.translate(x + w - 80, y + 150); g.scale(hp, hp);
      g.fillStyle = C.red; g.beginPath();
      g.moveTo(0, 18); g.bezierCurveTo(-46, -12, -24, -46, 0, -22); g.bezierCurveTo(24, -46, 46, -12, 0, 18); g.fill();
      g.restore();
    }
    g.restore();
  }
  // like share save
  const acts = ['Like', 'Share', 'Save'];
  acts.forEach((a, i) => {
    const p2 = eback(prog(lt, 3.0 + i * 0.2, 3.35 + i * 0.2));
    if (p2 <= 0) return;
    const bw = 270, bx = 90 + i * 315, by = 1240;
    g.save(); g.translate(bx + bw / 2, by + 50); g.scale(p2, p2);
    g.fillStyle = 'rgba(255,122,24,0.16)'; rr(-bw / 2, -50, bw, 100, 50); g.fill();
    g.strokeStyle = C.orange; g.lineWidth = 3; g.stroke();
    txt(a, 0, 3, 40, '#fff', 800);
    g.restore();
  });
  caption([[0, 'Agar haan, toh *comment karo YES*'], [1.3, 'aur *follow* karo'], [2.8, 'roz ki *motivation* ke liye.']], lt);
});

// 9. End card
S(2.2, lt => {
  const p = eback(prog(lt, 0.05, 0.5));
  g.save(); g.translate(W / 2, 760); g.scale(p, p);
  g.shadowColor = 'rgba(255,120,30,0.8)'; g.shadowBlur = 60;
  avatar(0, 0, 170, BRAND.initials);
  g.shadowBlur = 0; g.strokeStyle = C.gold; g.lineWidth = 8; g.beginPath(); g.arc(0, 0, 186, 0, 7); g.stroke();
  g.restore();
  const a = eo(prog(lt, 0.3, 0.7));
  g.save(); g.globalAlpha *= a;
  font(96, 900); g.textBaseline = 'middle'; g.textAlign = 'left';
  const w1 = g.measureText(BRAND.name + ' ').width, w2 = g.measureText(BRAND.surname).width;
  let x = W / 2 - (w1 + w2) / 2;
  g.fillStyle = '#fff'; g.fillText(BRAND.name + ' ', x, 1060);
  g.fillStyle = C.orange; g.fillText(BRAND.surname, x + w1, 1060);
  txt(BRAND.handle, W / 2, 1150, 44, C.grey, 600);
  g.restore();
  const b = eo(prog(lt, 0.55, 0.95));
  g.save(); g.globalAlpha *= b;
  font(42, 800); const s = 'Follow for Daily Motivation'; const tw = g.measureText(s).width;
  const gr = g.createLinearGradient(W / 2 - tw / 2, 0, W / 2 + tw / 2, 0); gr.addColorStop(0, '#FF4A1C'); gr.addColorStop(1, '#FF9C1F');
  g.fillStyle = gr; g.shadowColor = 'rgba(255,90,20,0.7)'; g.shadowBlur = 30;
  rr(W / 2 - tw / 2 - 50, 1260, tw + 100, 96, 48); g.fill(); g.shadowBlur = 0;
  txt(s, W / 2, 1311, 42, '#fff', 800);
  g.restore();
});

// timeline
let acc = 0;
for (const s of SCENES) { s.start = acc; acc += s.dur; }
const TOTAL = acc;

function render(t) {
  t = clamp(t, 0, TOTAL - 0.001);
  g.save();
  bg(t);
  const s = SCENES.find(s => t >= s.start && t < s.start + s.dur) || SCENES[SCENES.length - 1];
  const lt = t - s.start;
  const fin = s === SCENES[0] ? 1 : prog(lt, 0, 0.18);
  const fout = s === SCENES[SCENES.length - 1] ? 1 - prog(lt, s.dur - 0.5, s.dur) : 1 - prog(lt, s.dur - 0.2, s.dur);
  g.globalAlpha = Math.min(fin, fout);
  const z = 1 + 0.05 * (1 - eo(fin)) - 0.03 * (1 - fout);
  g.translate(W / 2, H / 2); g.scale(z, z); g.translate(-W / 2, -H / 2);
  s.draw(lt);
  g.restore();
  // progress bar
  const pg = g.createLinearGradient(0, 0, W, 0); pg.addColorStop(0, '#FF4A1C'); pg.addColorStop(1, C.gold);
  g.fillStyle = pg; g.fillRect(0, 0, W * t / TOTAL, 9);
}

// ---------- music (WebAudio, synthesized) ----------
function buildAudio(ac, out, T0) {
  const master = ac.createGain(); master.gain.value = 0.6;
  const comp = ac.createDynamicsCompressor(); comp.threshold.value = -16; comp.ratio.value = 6; comp.knee.value = 6;
  master.connect(comp); comp.connect(out);
  master.gain.setValueAtTime(0.6, T0 + TOTAL - 1.6);
  master.gain.linearRampToValueAtTime(0.0001, T0 + TOTAL);

  const noise = ac.createBuffer(1, ac.sampleRate * 2, ac.sampleRate);
  const nd = noise.getChannelData(0); for (let i = 0; i < nd.length; i++) nd[i] = Math.random() * 2 - 1;
  const noiseSrc = (t, d) => { const s = ac.createBufferSource(); s.buffer = noise; s.loop = true; s.start(t); s.stop(t + d); return s; };

  const BEAT = 0.6; // 100 BPM
  const BAR = BEAT * 4;
  const chords = [[220, 261.63, 329.63, 55], [174.61, 220, 261.63, 43.65], [196, 261.63, 329.63, 65.41], [196, 246.94, 293.66, 49]];
  const pad = ac.createGain(); pad.gain.value = 0.09;
  const lp = ac.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 1300; lp.Q.value = 0.7;
  pad.connect(lp); lp.connect(master);
  const nBars = Math.ceil(TOTAL / BAR);
  for (let b = 0; b < nBars; b++) {
    const t = T0 + b * BAR, ch = chords[b % 4];
    ch.slice(0, 3).forEach(f => {
      [-6, 6].forEach(det => {
        const o = ac.createOscillator(); o.type = 'sawtooth'; o.frequency.value = f; o.detune.value = det;
        const e = ac.createGain(); e.gain.setValueAtTime(0, t); e.gain.linearRampToValueAtTime(0.5, t + 0.35);
        e.gain.setValueAtTime(0.5, t + BAR - 0.3); e.gain.linearRampToValueAtTime(0, t + BAR + 0.15);
        o.connect(e); e.connect(pad); o.start(t); o.stop(t + BAR + 0.2);
      });
    });
    // bass
    const bo = ac.createOscillator(); bo.type = 'sine'; bo.frequency.value = ch[3] * 2;
    const be = ac.createGain(); be.gain.setValueAtTime(0, t); be.gain.linearRampToValueAtTime(0.22, t + 0.08);
    be.gain.setValueAtTime(0.22, t + BAR - 0.2); be.gain.linearRampToValueAtTime(0, t + BAR);
    bo.connect(be); be.connect(master); bo.start(t); bo.stop(t + BAR + 0.05);
    // arp (high pluck)
    for (let k = 0; k < 8; k++) {
      const tt = t + k * BEAT / 2, lt0 = tt - T0;
      if (lt0 < SCENES[1].start || (lt0 > SCENES[7].start - 0.2 && lt0 < SCENES[8].start)) continue;
      const f = ch[[0, 1, 2, 1][k % 4]] * 2;
      const o = ac.createOscillator(); o.type = 'triangle'; o.frequency.value = f;
      const e = ac.createGain(); e.gain.setValueAtTime(0.07, tt); e.gain.exponentialRampToValueAtTime(0.0008, tt + 0.28);
      o.connect(e); e.connect(master); o.start(tt); o.stop(tt + 0.3);
    }
  }
  const kick = (t, v = 0.9) => {
    const o = ac.createOscillator(); o.type = 'sine';
    o.frequency.setValueAtTime(150, t); o.frequency.exponentialRampToValueAtTime(42, t + 0.14);
    const e = ac.createGain(); e.gain.setValueAtTime(v, t); e.gain.exponentialRampToValueAtTime(0.001, t + 0.38);
    o.connect(e); e.connect(master); o.start(t); o.stop(t + 0.4);
  };
  const hat = (t, v = 0.06) => {
    const s = noiseSrc(t, 0.06); const f = ac.createBiquadFilter(); f.type = 'highpass'; f.frequency.value = 7500;
    const e = ac.createGain(); e.gain.setValueAtTime(v, t); e.gain.exponentialRampToValueAtTime(0.001, t + 0.05);
    s.connect(f); f.connect(e); e.connect(master);
  };
  const impact = (t, v = 1) => {
    kick(t, 1.1 * v);
    const o = ac.createOscillator(); o.type = 'sine'; o.frequency.setValueAtTime(70, t); o.frequency.exponentialRampToValueAtTime(30, t + 1.4);
    const e = ac.createGain(); e.gain.setValueAtTime(0.6 * v, t); e.gain.exponentialRampToValueAtTime(0.001, t + 1.6);
    o.connect(e); e.connect(master); o.start(t); o.stop(t + 1.7);
    const s = noiseSrc(t, 0.8); const f = ac.createBiquadFilter(); f.type = 'lowpass'; f.frequency.setValueAtTime(3000, t); f.frequency.exponentialRampToValueAtTime(200, t + 0.7);
    const ne = ac.createGain(); ne.gain.setValueAtTime(0.35 * v, t); ne.gain.exponentialRampToValueAtTime(0.001, t + 0.75);
    s.connect(f); f.connect(ne); ne.connect(master);
  };
  const whoosh = (t, d = 0.45, v = 0.16) => {
    const s = noiseSrc(t - d, d + 0.1); const f = ac.createBiquadFilter(); f.type = 'bandpass'; f.Q.value = 1.2;
    f.frequency.setValueAtTime(400, t - d); f.frequency.exponentialRampToValueAtTime(4000, t);
    const e = ac.createGain(); e.gain.setValueAtTime(0.0001, t - d); e.gain.exponentialRampToValueAtTime(v, t - 0.03); e.gain.exponentialRampToValueAtTime(0.0001, t + 0.08);
    s.connect(f); f.connect(e); e.connect(master);
  };
  // beats: drop after hook, break during quote
  const quoteStart = SCENES[7].start, ctaStart = SCENES[8].start;
  for (let t = SCENES[1].start; t < TOTAL - 1.2; t += BEAT) {
    if (t >= quoteStart && t < ctaStart) continue;
    kick(T0 + t, 0.75);
    if (t > SCENES[3].start) hat(T0 + t + BEAT / 2);
  }
  impact(T0 + 0.0, 1.0);
  impact(T0 + SCENES[1].start, 0.6);
  for (let i = 2; i < SCENES.length; i++) whoosh(T0 + SCENES[i].start);
  // riser into quote
  whoosh(T0 + quoteStart, 1.8, 0.22);
  impact(T0 + quoteStart, 0.7);
  impact(T0 + ctaStart, 0.8);
}

// ---------- recorder ----------
async function record(opts = {}) {
  const fps = opts.fps || 30;
  const ac = new AudioContext({ sampleRate: 48000 });
  await ac.resume();
  const dest = ac.createMediaStreamDestination();
  const vs = cv.captureStream(fps);
  const stream = new MediaStream([...vs.getVideoTracks(), ...dest.stream.getAudioTracks()]);
  // Prefer H.264 + AAC; this Chromium build has no AAC encoder, so H.264 + Opus is the fallback.
  const types = ['video/mp4;codecs=avc1.640028,mp4a.40.2', 'video/mp4;codecs=avc1.640028,opus', 'video/mp4;codecs=avc1,opus', 'video/mp4', 'video/webm;codecs=vp9,opus'];
  const mime = types.find(m => MediaRecorder.isTypeSupported(m));
  const rec = new MediaRecorder(stream, { mimeType: mime, videoBitsPerSecond: opts.vbr || 9_000_000, audioBitsPerSecond: 192000 });
  const chunks = [];
  rec.ondataavailable = e => { if (e.data.size) chunks.push(e.data); };
  render(0);
  // opts.music: synthesized background music (default true)
  // opts.voice: ArrayBuffer of a voiceover audio file (mp3/m4a/wav/ogg), starts at 0s
  const voiceBuf = opts.voice ? await ac.decodeAudioData(opts.voice.slice(0)) : null;
  const T0 = ac.currentTime + 0.25;
  // keep a continuous (silent) audio signal so MediaRecorder never stalls on an idle audio track
  const keep = ac.createConstantSource(); keep.offset.value = 0; keep.connect(dest); keep.start();
  if (opts.music !== false) buildAudio(ac, dest, T0);
  if (voiceBuf) {
    const buf = voiceBuf;
    const src = ac.createBufferSource(); src.buffer = buf;
    const vg = ac.createGain(); vg.gain.value = opts.voiceGain || 1;
    src.connect(vg); vg.connect(dest); src.start(T0);
  }
  rec.start(1000);
  let frames = 0, slow = 0;
  await new Promise(res => {
    const loop = () => {
      const t = ac.currentTime - T0;
      const a = performance.now();
      render(Math.max(0, t));
      if (performance.now() - a > 1000 / fps) slow++;
      frames++;
      if (t < TOTAL + 0.15) requestAnimationFrame(loop); else res();
    };
    loop();
  });
  await new Promise(res => { rec.onstop = res; rec.stop(); });
  ac.close();
  return { blob: new Blob(chunks, { type: mime.split(';')[0] }), mime, frames, slow };
}

window.render = render; window.record = record; window.TOTAL = TOTAL; window.SCENES = SCENES;
render(0);
