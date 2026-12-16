// Motivation reel v5 - CHALKBOARD (1080x1920, 30 fps, 39 s).
// Everything is drawn onto a "chalk layer" which gets a speckle mask (chalk
// texture) and is composited on a textured blackboard. Scene timings match
// ../voiceover/lines.json. render(t) draws a frame; renderVideo() encodes it.
const W = 1080, H = 1920, FPS = 30;
const main = document.getElementById('c'), m = main.getContext('2d');
const layer = document.createElement('canvas'); layer.width = W; layer.height = H;
let g = layer.getContext('2d');
const HANDLE = '@kamleshchopra7611';
const MK = 'Permanent Marker', CV = 'Caveat';
const COL = { wh: '#F4F1E8', yl: '#FFE066', pk: '#FF8FB8', bl: '#8CD5FF', gr: '#9BEA8F', or: '#FFB36B', rd: '#FF6B6B' };

// ---------- math ----------
const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
const prog = (t, a, b) => clamp((t - a) / (b - a));
const eo = x => 1 - Math.pow(1 - x, 3), eio = x => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
const eback = x => { if (x <= 0) return 0; if (x >= 1) return 1; const c = 1.9; return 1 + (c + 1) * Math.pow(x - 1, 3) + c * Math.pow(x - 1, 2); };
const lerp = (a, b, x) => a + (b - a) * x;
const rnd = i => { const r = Math.sin(i * 12.9898 + 78.233) * 43758.5453; return r - Math.floor(r); };
const TAU = Math.PI * 2;

// ---------- textures ----------
let BOARD, NOISE;
function prebake() {
  BOARD = document.createElement('canvas'); BOARD.width = W; BOARD.height = H;
  const b = BOARD.getContext('2d');
  const gr = b.createRadialGradient(W / 2, H * 0.42, 200, W / 2, H / 2, H * 0.75); gr.addColorStop(0, '#26302A'); gr.addColorStop(1, '#151B17');
  b.fillStyle = gr; b.fillRect(0, 0, W, H);
  const id = b.getImageData(0, 0, W, H); for (let i = 0; i < id.data.length; i += 4) { const n = (rnd(i * 0.37) - 0.5) * 16; id.data[i] += n; id.data[i + 1] += n; id.data[i + 2] += n; } b.putImageData(id, 0, 0);
  // eraser smudges + ghost writing
  b.strokeStyle = '#fff';
  for (let i = 0; i < 26; i++) { b.globalAlpha = 0.018 + rnd(i) * 0.02; b.lineWidth = 60 + rnd(i * 2) * 120; b.lineCap = 'round'; b.beginPath(); const x = rnd(i * 3) * W, y = rnd(i * 5) * H; b.moveTo(x, y); b.bezierCurveTo(x + 300, y - 80, x - 100, y + 120, x + rnd(i * 7) * 500 - 250, y + rnd(i * 9) * 200); b.stroke(); }
  b.globalAlpha = 0.035; b.fillStyle = '#fff'; b.font = `90px "${CV}"`;
  ['a² + b² = c²', 'E = mc²', 'x = 7', 'Σ 1%', '∫ dx', '365 din', 'π ≈ 3.14'].forEach((s, i) => b.fillText(s, 80 + rnd(i * 11) * 700, 200 + i * 240 + rnd(i) * 60));
  b.globalAlpha = 1;
  // wooden frame + chalk tray
  const wood = b.createLinearGradient(0, 0, W, 0); wood.addColorStop(0, '#7A4E2A'); wood.addColorStop(0.5, '#93633A'); wood.addColorStop(1, '#6E4423');
  b.strokeStyle = wood; b.lineWidth = 44; b.strokeRect(22, 22, W - 44, H - 44);
  b.strokeStyle = 'rgba(0,0,0,0.45)'; b.lineWidth = 6; b.strokeRect(44, 44, W - 88, H - 88);
  b.fillStyle = '#5E3A1E'; b.fillRect(30, H - 92, W - 60, 46); b.fillStyle = 'rgba(255,255,255,0.08)'; b.fillRect(30, H - 92, W - 60, 6);
  [['#F4F1E8', 120], ['#FFE066', 210], ['#FF8FB8', 300], ['#8CD5FF', 860]].forEach(([c, x]) => { b.fillStyle = c; b.beginPath(); b.roundRect(x, H - 82, 80, 20, 8); b.fill(); });
  // speckle mask for chalk texture
  NOISE = document.createElement('canvas'); NOISE.width = 512; NOISE.height = 512;
  const n = NOISE.getContext('2d'), nd = n.createImageData(512, 512);
  for (let i = 0; i < nd.data.length; i += 4) { const r = rnd(i * 1.7 + 3); nd.data[i + 3] = r > 0.82 ? 200 + r * 55 : r > 0.6 ? 70 : 0; }
  n.putImageData(nd, 0, 0);
}

// ---------- chalk primitives ----------
let TIP = null; // current chalk tip {x,y,col}
function F(sz, fam, wt = 400) { g.font = `${wt} ${sz}px "${fam}"`; }
function measure(s, sz, fam, wt = 400) { F(sz, fam, wt); return g.measureText(s).width; }
function fitSz(s, maxW, sz, fam, wt = 400) { const w = measure(s, sz, fam, wt); return w > maxW ? sz * maxW / w : sz; }
// write text with a left-to-right reveal; p in [0..1]
function write(s, x, y, sz, fam, col, p, al = 'center', rot = 0, wt = 400, maxW = 940) {
  if (p <= 0) return; sz = fitSz(s, maxW, sz, fam, wt); F(sz, fam, wt);
  const w = g.measureText(s).width, x0 = al === 'center' ? x - w / 2 : al === 'right' ? x - w : x;
  g.save(); g.translate(x, y); g.rotate(rot); g.translate(-x, -y);
  if (p < 1) { g.beginPath(); g.rect(x0 - 30, y - sz * 1.2, (w + 60) * p, sz * 2.4); g.clip(); }
  g.fillStyle = col; g.textAlign = al; g.textBaseline = 'middle';
  g.fillText(s, x, y); g.globalAlpha = 0.3; g.fillText(s, x + 2, y + 3);
  g.restore();
  if (p < 1) { const tx = x0 + w * p, c = Math.cos(rot), sn = Math.sin(rot); TIP = { x: x + (tx - x) * c, y: y + (tx - x) * sn + sz * 0.15, col }; }
}
function path(pts, p, col, lw = 8) {
  if (p <= 0 || pts.length < 2) return;
  const n = Math.max(2, Math.ceil(pts.length * p));
  g.save(); g.strokeStyle = col; g.lineWidth = lw; g.lineCap = 'round'; g.lineJoin = 'round'; g.beginPath();
  for (let i = 0; i < n && i < pts.length; i++) i ? g.lineTo(pts[i][0], pts[i][1]) : g.moveTo(pts[i][0], pts[i][1]);
  g.stroke(); g.globalAlpha = 0.3; g.lineWidth = lw * 0.6; g.translate(1.5, 2); g.stroke(); g.restore();
  if (p < 1) { const q = pts[Math.min(n, pts.length) - 1]; TIP = { x: q[0], y: q[1], col }; }
}
function line(x0, y0, x1, y1, s = 1, n = 24, amp = 4) { const a = []; for (let i = 0; i <= n; i++) { const k = i / n; a.push([lerp(x0, x1, k) + (rnd(s * 31 + i) - 0.5) * amp * 0.6, lerp(y0, y1, k) + Math.sin(k * 7 + s) * amp]); } return a; }
function ellipse(cx, cy, rx, ry, s = 1, turns = 1.08) { const a = []; const N = 70; for (let i = 0; i <= N; i++) { const th = -0.6 + i / N * TAU * turns, j = 1 + (rnd(s + i) - 0.5) * 0.06 + i / N * 0.05; a.push([cx + Math.cos(th) * rx * j, cy + Math.sin(th) * ry * j]); } return a; }
function rect(x, y, w, h, s = 1) { return [...line(x, y, x + w, y, s, 12), ...line(x + w, y, x + w, y + h, s + 1, 12), ...line(x + w, y + h, x, y + h, s + 2, 12), ...line(x, y + h, x, y - 4, s + 3, 12)]; }
function arrow(x0, y0, x1, y1, p, col, lw = 8, s = 1) {
  path(line(x0, y0, x1, y1, s, 20, 3), prog(p, 0, 0.75), col, lw);
  const q = prog(p, 0.75, 1); if (q <= 0) return; const a = Math.atan2(y1 - y0, x1 - x0), L = 46;
  path([[x1 - Math.cos(a - 0.5) * L, y1 - Math.sin(a - 0.5) * L], [x1, y1], [x1 - Math.cos(a + 0.5) * L, y1 - Math.sin(a + 0.5) * L]], q, col, lw);
}
function star(cx, cy, r, p, col, lw = 6) { const a = []; for (let i = 0; i <= 5; i++) { const th = -Math.PI / 2 + i * TAU * 2 / 5; a.push([cx + Math.cos(th) * r, cy + Math.sin(th) * r]); } path(a, p, col, lw); }
function heart(cx, cy, s, p, col, lw = 7) { const a = []; for (let i = 0; i <= 60; i++) { const t = i / 60 * TAU; a.push([cx + s * 16 * Math.pow(Math.sin(t), 3) / 16, cy - s * (13 * Math.cos(t) - 5 * Math.cos(2 * t) - 2 * Math.cos(3 * t) - Math.cos(4 * t)) / 16]); } path(a, p, col, lw); }
function check(x, y, s, p, col = COL.gr, lw = 10) { path([[x - s * 0.5, y], [x - s * 0.15, y + s * 0.4], [x + s * 0.55, y - s * 0.5]], p, col, lw); }
function cross(x, y, s, p, col = COL.rd, lw = 10) { path(line(x - s, y - s, x + s, y + s, 3, 10, 3), prog(p, 0, 0.5), col, lw); path(line(x + s, y - s, x - s, y + s, 4, 10, 3), prog(p, 0.5, 1), col, lw); }
function scribble(x, y, w, h, p, col, lw = 7, s = 1) { const a = []; const n = 14; for (let i = 0; i <= n; i++) a.push([x + (i % 2 ? w : 0) + (rnd(s + i) - 0.5) * 20, y + i / n * h]); path(a, p, col, lw); }
function sparks(cx, cy, r, p, col, n = 8, lw = 6) { for (let i = 0; i < n; i++) { const a = i / n * TAU + 0.3, k = eo(p); path([[cx + Math.cos(a) * r, cy + Math.sin(a) * r], [cx + Math.cos(a) * (r + 50 * k), cy + Math.sin(a) * (r + 50 * k)]], p > 0 ? 1 : 0, col, lw); } }
function hatch(x, y, w, h, level, col, gap = 22, lw = 6, s = 1) {
  if (level <= 0) return; g.save(); g.beginPath(); g.rect(x, y + h * (1 - level), w, h * level); g.clip();
  g.strokeStyle = col; g.lineWidth = lw; g.lineCap = 'round'; g.beginPath();
  for (let k = -h; k < w + h; k += gap) { g.moveTo(x + k, y + h + 5); g.lineTo(x + k + h, y - 5); }
  g.stroke(); g.restore();
}
function stickman(x, y, s, pose, col = COL.wh, lw = 8) {
  // y = feet position. pose 0 = stand, 1 = jump (arms up), 2 = victory
  g.save(); g.strokeStyle = col; g.lineWidth = lw; g.lineCap = 'round'; g.lineJoin = 'round';
  const hip = [x, y - s * 0.9], neck = [x, y - s * 1.75];
  g.beginPath(); g.arc(x, y - s * 2.05, s * 0.3, 0, TAU); g.stroke();
  g.beginPath(); g.moveTo(...neck); g.lineTo(...hip); g.stroke();
  const legSpread = pose === 1 ? 0.55 : 0.32, armUp = pose ? -1 : 0.6;
  g.beginPath(); g.moveTo(...hip); g.lineTo(x - s * legSpread, y - (pose === 1 ? s * 0.25 : 0)); g.moveTo(...hip); g.lineTo(x + s * legSpread, y - (pose === 1 ? s * 0.15 : 0)); g.stroke();
  g.beginPath(); g.moveTo(x, y - s * 1.55); g.lineTo(x - s * 0.6, y - s * (1.55 - armUp * 0.5)); g.moveTo(x, y - s * 1.55); g.lineTo(x + s * 0.6, y - s * (1.55 - armUp * 0.5)); g.stroke();
  g.restore();
}

// ---------- scenes ----------
const SCENES = []; const S = (dur, draw) => SCENES.push({ dur, draw });

// 0 HOOK
S(3.0, lt => {
  const pop = eback(prog(lt, 0, 0.35));
  g.save(); g.translate(W / 2, 520); g.scale(lerp(1.4, 1, pop), lerp(1.4, 1, pop)); g.rotate(-0.06 + Math.sin(lt * 9) * 0.01 * (1 - prog(lt, 0, 1)));
  write('RUKO!', 0, 0, 300, MK, COL.yl, eo(prog(lt, 0, 0.45)), 'center', 0, 400, 900); g.restore();
  for (let i = 0; i < 6; i++) { const a = -2.6 + i * 0.32 + (i > 2 ? 2.3 : 0), r1 = 330, r2 = 420, k = eo(prog(lt, 0.4 + i * 0.03, 0.6 + i * 0.03)); path([[W / 2 + Math.cos(a) * r1, 520 + Math.sin(a) * r1 * 0.55], [W / 2 + Math.cos(a) * lerp(r1, r2, k), 520 + Math.sin(a) * lerp(r1, r2, k) * 0.55]], k > 0 ? 1 : 0, COL.or, 8); }
  path(ellipse(W / 2, 525, 450, 210, 3), eo(prog(lt, 0.45, 0.9)), COL.pk, 11);
  write('Scroll mat karo...', W / 2, 860, 120, CV, COL.wh, eo(prog(lt, 0.8, 1.3)), 'center', 0, 700);
  path(line(250, 935, 830, 935, 2, 30, 5), eo(prog(lt, 1.25, 1.5)), COL.bl, 7);
  // clock doodle
  const cx = W / 2, cy = 1210, r = 135, ca = eo(prog(lt, 1.3, 1.75));
  path(ellipse(cx, cy, r, r, 9, 1.02), ca, COL.wh, 8);
  if (ca >= 1) { const sw = prog(lt, 1.75, 2.95); path([[cx, cy], [cx + Math.cos(-Math.PI / 2 + sw * TAU) * r * 0.75, cy + Math.sin(-Math.PI / 2 + sw * TAU) * r * 0.75]], 1, COL.yl, 9); path([[cx, cy], [cx + r * 0.45, cy]], 1, COL.wh, 9); }
  write('sirf 39 sec', cx, cy + 215, 90, MK, COL.yl, eo(prog(lt, 1.8, 2.2)), 'center', -0.04);
  sparks(W / 2, 520, 470, prog(lt, 0.5, 0.9), COL.yl, 0);
});

// 1 LOG KYA KAHENGE
S(4.0, lt => {
  write('Log kya kahenge?', W / 2, 250, 130, MK, COL.wh, eo(prog(lt, 0, 0.5)), 'center', -0.03);
  path(line(200, 340, 880, 335, 5, 30, 4), eo(prog(lt, 0.45, 0.7)), COL.yl, 7);
  const items = [['Tumse nahi hoga.', 'relative ji'], ['Ye sab time waste hai.', 'dost'], ['Log kya kahenge?', 'society']];
  items.forEach(([s, who], i) => {
    const y = 560 + i * 260, a = 0.5 + i * 0.4, x = i % 2 ? 560 : 520;
    // speech bubble
    const bw = 820, bh = 170;
    path([...line(x - bw / 2, y - bh / 2, x + bw / 2, y - bh / 2, i, 16), ...line(x + bw / 2, y - bh / 2, x + bw / 2, y + bh / 2, i + 1, 8), ...line(x + bw / 2, y + bh / 2, x - bw / 2 + 140, y + bh / 2, i + 2, 14), [x - bw / 2 + 110, y + bh / 2 + 55], ...line(x - bw / 2 + 90, y + bh / 2, x - bw / 2, y + bh / 2, i + 3, 4), ...line(x - bw / 2, y + bh / 2, x - bw / 2, y - bh / 2 - 3, i + 4, 8)], eo(prog(lt, a, a + 0.35)), COL.bl, 6);
    write(who + ':', x - bw / 2 + 40, y - 40, 54, CV, COL.bl, eo(prog(lt, a + 0.2, a + 0.4)), 'left', 0, 700);
    write(s, x - bw / 2 + 40, y + 25, 78, CV, COL.wh, eo(prog(lt, a + 0.3, a + 0.7)), 'left', 0, 700, 740);
    const hit = prog(lt, 2.25 + i * 0.13, 2.5 + i * 0.13);
    if (hit > 0) { const w = Math.min(740, measure(s, 78, CV, 700)); path(line(x - bw / 2 + 30, y + 30, x - bw / 2 + 60 + w, y + 20, 7 + i, 20, 6), eo(hit), COL.rd, 9); cross(x + bw / 2 - 70, y, 34, hit, COL.rd, 9); }
  });
  const st = prog(lt, 2.9, 3.3);
  if (st > 0) {
    g.save(); g.translate(W / 2, 1360); g.rotate(-0.08); const k = lerp(1.6, 1, eback(st)); g.scale(k, k);
    path(rect(-330, -80, 660, 160, 8), 1, COL.yl, 10); path(rect(-312, -64, 624, 128, 9), 1, COL.yl, 5);
    write('IGNORE KARO', 0, 6, 100, MK, COL.yl, 1); g.restore();
    sparks(W / 2, 1360, 380, prog(lt, 3.0, 3.3), COL.yl, 10);
  }
});

// 2 1% RULE
S(4.4, lt => {
  write('Roz sirf 1% better', W / 2, 250, 120, MK, COL.wh, eo(prog(lt, 0, 0.5)), 'center', -0.02);
  const cp = eio(prog(lt, 0.6, 2.8)), val = Math.pow(1.01, 365 * cp);
  write(val.toFixed(val < 10 ? 2 : 1) + 'x', W / 2, 470, 210, MK, COL.yl, eo(prog(lt, 0.4, 0.7)), 'center', -0.04);
  if (lt > 2.8) path(ellipse(W / 2, 475, 330, 140, 6), eo(prog(lt, 2.8, 3.2)), COL.pk, 10);
  // axes
  const gx = 170, gy = 1360, gw = 760, gh = 640;
  arrow(gx, gy, gx, gy - gh - 30, eo(prog(lt, 0.3, 0.6)), COL.wh, 7, 1);
  arrow(gx, gy, gx + gw + 30, gy, eo(prog(lt, 0.35, 0.65)), COL.wh, 7, 2);
  const best = [], worst = [];
  for (let i = 0; i <= 60; i++) { const k = i / 60; best.push([gx + k * gw, gy - (Math.pow(1.01, 365 * k) / 37.8) * gh]); worst.push([gx + k * gw, gy - 40 + k * 30]); }
  path(worst, cp, COL.wh, 5); path(best, cp, COL.yl, 11);
  if (cp > 0.02) { const q = best[Math.min(60, Math.round(cp * 60))]; g.fillStyle = COL.yl; g.beginPath(); g.arc(q[0], q[1], 16, 0, TAU); g.fill(); }
  write(`Din ${Math.round(365 * cp)}`, gx + 10, gy + 60, 64, CV, COL.wh, eo(prog(lt, 0.6, 0.9)), 'left', 0, 700);
  write('1% worse = 0.03x', gx + gw, gy - 90, 60, CV, COL.bl, eo(prog(lt, 2.9, 3.3)), 'right', 0, 700);
  write('saal baad 37 guna aage!', W / 2 - 40, gy - gh - 40, 76, CV, COL.gr, eo(prog(lt, 3.1, 3.6)), 'center', -0.03, 700);
  star(gx + gw - 20, gy - gh + 10, 40, eo(prog(lt, 3.4, 3.7)), COL.yl);
});

// 3 MOTIVATION vs DISCIPLINE
S(4.2, lt => {
  write('Motivation vs Discipline', W / 2, 240, 105, MK, COL.wh, eo(prog(lt, 0, 0.5)), 'center', -0.02);
  const bat = (x, label, lvl, col, a, s) => {
    const y = 420, w = 330, h = 600;
    path(rect(x, y, w, h, s), eo(prog(lt, a, a + 0.45)), COL.wh, 9);
    path(rect(x + w / 2 - 60, y - 45, 120, 45, s + 5), eo(prog(lt, a + 0.3, a + 0.5)), COL.wh, 8);
    hatch(x + 18, y + 18, w - 36, h - 36, lvl, col, 24, 7, s);
    write(label, x + w / 2, y + h + 75, 76, MK, col, eo(prog(lt, a + 0.4, a + 0.7)));
    write(Math.round(lvl * 100) + '%', x + w / 2, y + h + 170, 96, MK, col, eo(prog(lt, a + 0.5, a + 0.8)));
  };
  const lvl = lt < 0.9 ? 1 : 1 - 0.88 * eio(prog(lt, 0.9, 2.6));
  const mcol = lvl < 0.35 ? COL.rd : lvl < 0.65 ? COL.or : COL.gr;
  bat(130, 'Motivation', Math.min(lvl, eo(prog(lt, 0.4, 0.9))), mcol, 0.3, 1);
  bat(620, 'Discipline', eo(prog(lt, 0.6, 1.1)), COL.gr, 0.5, 7);
  if (lvl < 0.5) write('ugh...', 300, 470, 64, CV, COL.rd, eo(prog(lt, 2.0, 2.3)), 'center', 0.1, 700);
  // streak
  'MTWTFSS'.split('').forEach((d, i) => {
    const x = 150 + i * 130, y = 1380;
    path(rect(x - 45, y - 45, 90, 90, 20 + i), eo(prog(lt, 1.6 + i * 0.05, 1.9 + i * 0.05)), COL.wh, 6);
    write(d, x, y + 90, 54, CV, COL.wh, eo(prog(lt, 1.7 + i * 0.05, 2.0 + i * 0.05)), 'center', 0, 700);
    check(x, y, 70, eo(prog(lt, 2.0 + i * 0.17, 2.25 + i * 0.17)));
  });
  write('7/7 streak!', W / 2, 1260, 70, MK, COL.yl, eo(prog(lt, 3.3, 3.7)), 'center', -0.04);
});

// 4 FAIL = SEEKHNA (stick figure climbs)
S(4.2, lt => {
  write('Fail hona = Seekhna', W / 2, 240, 110, MK, COL.wh, eo(prog(lt, 0, 0.5)), 'center', -0.02);
  const labels = ['Fail', 'Seekho', 'Phir Try', 'JEET'], cols = [COL.rd, COL.or, COL.bl, COL.yl];
  const sx = 110, base = 1400, sw = 215, sh = 175;
  const pts = [[sx, base]]; for (let i = 0; i < 4; i++) { pts.push([sx + i * sw, base - (i + 1) * sh]); pts.push([sx + (i + 1) * sw, base - (i + 1) * sh]); }
  pts.push([sx + 4 * sw, base]);
  path(pts.flatMap((p, i) => i ? line(pts[i - 1][0], pts[i - 1][1], p[0], p[1], i, 8, 2) : []), eo(prog(lt, 0.3, 1.2)), COL.wh, 9);
  labels.forEach((l, i) => write(l, sx + i * sw + sw / 2, base - (i + 1) * sh + 70, i === 3 ? 76 : 58, i === 3 ? MK : CV, cols[i], eo(prog(lt, 0.7 + i * 0.15, 1.0 + i * 0.15)), 'center', 0, 700, 200));
  // stick figure jumps step to step
  const land = i => [sx + i * sw + sw / 2, base - (i + 1) * sh - 6];
  const jt = prog(lt, 1.4, 3.0) * 3, i = Math.min(2, Math.floor(jt)), f = clamp(jt - i);
  const [ax, ay] = land(i), [bx, by] = land(i + 1), k = eio(f);
  const px = lerp(ax, bx, k), py = lerp(ay, by, k) - Math.sin(Math.PI * f) * 150;
  if (lt > 1.1) stickman(px, py, 88, lt > 3.0 ? 2 : f > 0.1 && f < 0.9 ? 1 : 0, COL.wh, 8);
  // trophy doodle
  const tp = eo(prog(lt, 3.0, 3.5)), tx = land(3)[0] + 10, ty = land(3)[1] - 330;
  if (tp > 0) {
    path([...line(tx - 70, ty - 70, tx + 70, ty - 70, 1, 8), ...line(tx + 70, ty - 70, tx + 40, ty + 20, 2, 6), ...line(tx + 40, ty + 20, tx - 40, ty + 20, 3, 6), ...line(tx - 40, ty + 20, tx - 70, ty - 70, 4, 6)], tp, COL.yl, 9);
    path(line(tx, ty + 20, tx, ty + 70, 5, 4), tp, COL.yl, 9); path(line(tx - 50, ty + 75, tx + 50, ty + 75, 6, 6), tp, COL.yl, 9);
    path(ellipse(tx - 85, ty - 35, 22, 32, 7, 0.6), tp, COL.yl, 7); path(ellipse(tx + 85, ty - 35, 22, 32, 8, 0.6), tp, COL.yl, 7);
    sparks(tx, ty - 20, 120, prog(lt, 3.3, 3.6), COL.yl, 9);
    star(tx - 220, ty + 40, 35, eo(prog(lt, 3.5, 3.8)), COL.pk); star(tx - 120, ty - 150, 28, eo(prog(lt, 3.6, 3.9)), COL.bl);
  }
});

// 5 COMPARISON
S(4.2, lt => {
  write('Comparison band karo', W / 2, 240, 105, MK, COL.wh, eo(prog(lt, 0, 0.5)), 'center', -0.02);
  const book = (x, who, ch, col, a, s) => {
    const y = 420, w = 370, h = 470;
    path([...line(x, y, x + w, y + 10, s, 10), ...line(x + w, y + 10, x + w, y + h, s + 1, 10), ...line(x + w, y + h, x, y + h - 10, s + 2, 10), ...line(x, y + h - 10, x, y, s + 3, 10)], eo(prog(lt, a, a + 0.45)), col, 9);
    path(line(x + 40, y + 5, x + 40, y + h - 10, s + 4, 10), eo(prog(lt, a + 0.3, a + 0.5)), col, 6);
    write(who, x + w / 2 + 20, y + 90, 64, CV, COL.wh, eo(prog(lt, a + 0.3, a + 0.6)), 'center', 0, 700);
    write('Chapter', x + w / 2 + 20, y + 200, 72, MK, col, eo(prog(lt, a + 0.4, a + 0.7)));
    write(ch, x + w / 2 + 20, y + 340, 160, MK, col, eo(prog(lt, a + 0.5, a + 0.8)));
  };
  book(110, 'Tumhara', '1', COL.yl, 0.3, 1); book(600, 'Unka', '20', COL.bl, 0.6, 9);
  write('vs', W / 2, 650, 90, MK, COL.pk, eo(prog(lt, 1.2, 1.5)));
  cross(W / 2, 650, 120, eo(prog(lt, 2.1, 2.5)), COL.rd, 14);
  write('Asli competition:', W / 2, 1060, 72, CV, COL.wh, eo(prog(lt, 2.4, 2.8)), 'center', 0, 700);
  write('Kal ka tum', 240, 1210, 80, CV, COL.wh, eo(prog(lt, 2.6, 3.0)), 'center', 0, 700);
  arrow(410, 1215, 540, 1215, eo(prog(lt, 2.9, 3.2)), COL.pk, 9, 3);
  write('Aaj ka tum', 790, 1205, 78, MK, COL.yl, eo(prog(lt, 3.1, 3.5)), 'center', -0.04);
  path(line(660, 1270, 960, 1265, 4, 20, 5), eo(prog(lt, 3.5, 3.8)), COL.yl, 7);
});

// 6 AAJ SE SHURU
S(4.2, lt => {
  write('Aaj se shuru karo', W / 2, 240, 115, MK, COL.wh, eo(prog(lt, 0, 0.5)), 'center', -0.02);
  write('KAL', 300, 520, 200, MK, COL.wh, eo(prog(lt, 0.3, 0.65)), 'center', 0.04);
  scribble(160, 430, 280, 180, eo(prog(lt, 0.7, 1.05)), COL.rd, 10, 4);
  arrow(440, 520, 580, 520, eo(prog(lt, 1.0, 1.2)), COL.wh, 9, 5);
  const ap = eback(prog(lt, 1.15, 1.45));
  g.save(); g.translate(790, 515); g.scale(ap || 0.001, ap || 0.001); write('AAJ', 0, 0, 230, MK, COL.yl, 1, 'center', -0.06); g.restore();
  path(ellipse(790, 520, 230, 140, 6), eo(prog(lt, 1.45, 1.8)), COL.pk, 10);
  sparks(790, 520, 260, prog(lt, 1.5, 1.8), COL.yl, 8);
  ['Ek goal likho', 'Phone side mein rakho', 'Pehla step aaj lo'].forEach((s, i) => {
    const y = 850 + i * 190, a = 1.5 + i * 0.25;
    path(rect(130, y - 50, 100, 100, 30 + i), eo(prog(lt, a, a + 0.25)), COL.wh, 7);
    write(s, 280, y, 86, CV, COL.wh, eo(prog(lt, a + 0.1, a + 0.5)), 'left', 0, 700, 680);
    check(185, y - 5, 90, eo(prog(lt, 2.3 + i * 0.35, 2.6 + i * 0.35)), COL.gr, 12);
  });
});

// 7 QUOTE (words synced with the voice)
const QUOTE = [['Sapne', 'woh', '*nahi'], ['jo', '*neend', 'mein', 'aayein,'], ['sapne', 'woh', 'hain'], ['jo', '*neend', '*na', '*aane', '*de.']];
const QT = (() => { const fl = QUOTE.flat(), wt = fl.map(w => w.length + 2), tot = wt.reduce((a, b) => a + b, 0); let acc = 0; return fl.map((w, i) => { const t0 = 0.15 + acc / tot * 3.0; acc += wt[i]; return t0; }); })();
S(4.0, lt => {
  write('\u201C', 170, 380, 300, MK, COL.pk, eo(prog(lt, 0, 0.3)));
  let wi = 0;
  QUOTE.forEach((ln, li) => {
    const sz = 108, sp = measure(' ', sz, CV, 700) * 1.1, ws = ln.map(w => measure(w.replace('*', ''), sz, CV, 700));
    const tot = ws.reduce((a, b) => a + b, 0) + sp * (ln.length - 1); let x = W / 2 - tot / 2;
    const y = 560 + li * 150 + (li > 1 ? 50 : 0);
    ln.forEach((w, j) => { const t0 = QT[wi++], hl = w.startsWith('*'); write(w.replace('*', ''), x, y, sz, CV, hl ? COL.yl : COL.wh, eo(prog(lt, t0, t0 + 0.25)), 'left', 0, 700); x += ws[j] + sp; });
  });
  path(line(260, 1110, 830, 1105, 3, 30, 6), eo(prog(lt, 3.2, 3.6)), COL.yl, 8);
  write('— Dr. A.P.J. Abdul Kalam', W / 2, 1230, 76, CV, COL.bl, eo(prog(lt, 2.7, 3.3)), 'center', 0, 700);
  heart(160, 1260, 40, eo(prog(lt, 3.3, 3.7)), COL.pk); star(930, 400, 40, eo(prog(lt, 1.0, 1.3)), COL.yl); star(880, 1320, 30, eo(prog(lt, 3.4, 3.7)), COL.bl);
});

// 8 CTA
S(4.6, lt => {
  write('Ye video tumhare liye tha?', W / 2, 230, 92, MK, COL.wh, eo(prog(lt, 0, 0.55)), 'center', -0.02);
  // big speech bubble with YES
  const bx = W / 2, by = 560;
  path([...ellipse(bx, by, 380, 200, 2, 0.93), [bx - 260, by + 290], [bx - 200, by + 170]], eo(prog(lt, 0.4, 0.9)), COL.wh, 9);
  write('Comment karo', bx, by - 90, 74, CV, COL.wh, eo(prog(lt, 0.7, 1.1)), 'center', 0, 700);
  const yp = eback(prog(lt, 1.0, 1.35)); g.save(); g.translate(bx, by + 40); g.scale(yp || 0.001, yp || 0.001); write('"YES"', 0, 0, 200, MK, COL.yl, 1, 'center', -0.05); g.restore();
  sparks(bx, by + 30, 270, prog(lt, 1.1, 1.4), COL.yl, 10);
  // follow box
  path(rect(130, 920, 820, 190, 7), eo(prog(lt, 1.4, 1.9)), COL.pk, 9);
  write('Follow', W / 2, 970, 80, MK, COL.pk, eo(prog(lt, 1.6, 1.9)));
  write(HANDLE, W / 2, 1060, 72, CV, COL.wh, eo(prog(lt, 1.8, 2.3)), 'center', 0, 700);
  arrow(980, 820, 920, 920, eo(prog(lt, 2.2, 2.5)), COL.yl, 8, 6);
  // like share save doodles
  heart(250, 1310, 55, eo(prog(lt, 2.9, 3.3)), COL.rd, 9);
  path([[470, 1300], [610, 1250], [560, 1380], [530, 1320], [470, 1300]], eo(prog(lt, 3.1, 3.5)), COL.bl, 9);
  path([[780, 1240], [880, 1240], [880, 1380], [830, 1340], [780, 1380], [780, 1240]], eo(prog(lt, 3.3, 3.7)), COL.yl, 9);
  ['Like', 'Share', 'Save'].forEach((s, i) => write(s, 250 + i * 290, 1430, 60, CV, COL.wh, eo(prog(lt, 3.1 + i * 0.2, 3.4 + i * 0.2)), 'center', 0, 700));
});

// 9 END CARD
S(2.2, lt => {
  path(ellipse(W / 2, 640, 230, 230, 4, 1.03), eo(prog(lt, 0, 0.5)), COL.yl, 12);
  write('KC', W / 2, 650, 220, MK, COL.yl, eo(prog(lt, 0.2, 0.6)), 'center', -0.05);
  write('Kamlesh Chopra', W / 2, 1000, 120, MK, COL.wh, eo(prog(lt, 0.4, 0.9)), 'center', -0.02);
  write(HANDLE, W / 2, 1120, 74, CV, COL.bl, eo(prog(lt, 0.7, 1.1)), 'center', 0, 700);
  write('Follow for daily motivation', W / 2, 1260, 80, CV, COL.yl, eo(prog(lt, 0.9, 1.4)), 'center', 0, 700);
  path(line(200, 1320, 880, 1315, 9, 30, 6), eo(prog(lt, 1.3, 1.6)), COL.pk, 8);
  star(230, 470, 44, eo(prog(lt, 0.5, 0.8)), COL.pk); star(860, 520, 36, eo(prog(lt, 0.6, 0.9)), COL.bl); star(800, 860, 30, eo(prog(lt, 0.7, 1.0)), COL.yl);
});

let acc = 0; for (const s of SCENES) { s.start = acc; acc += s.dur; }
const TOTAL = acc;

// ---------- voice-synced captions (chalk style) ----------
const VO = [
  [0.10, 2.95, 'Ruko! Give up karne wale ho? Toh ye video tumhare liye hai.'],
  [3.20, 3.80, 'Log kahenge, tumse nahi hoga. Mat ruko, kaam ko bolne do.'],
  [7.15, 4.17, 'Roz sirf 1% better bano, saal ke end mein 37 guna aage.'],
  [11.55, 3.33, 'Motivation aata-jaata hai, discipline roz kaam aata hai.'],
  [15.75, 4.06, 'Har failure ek seedhi hai. Girna haar nahi, rukna haar hai.'],
  [19.95, 4.04, 'Apna Chapter 1, kisi ke Chapter 20 se mat milao. Kal se behtar bano.'],
  [24.15, 3.80, 'Kal nahi, aaj se. Goal likho, aur pehla step lo.'],
  [32.35, 5.72, 'Agar ye video tumhare liye tha, toh comment karo YES, aur follow karo, roz ki motivation ke liye.'],
];
const SUBS = [];
VO.forEach(([s, d, text]) => {
  const words = text.split(' '), wts = words.map(w => w.replace(/[^\w%]/g, '').length + 2 + (/[,.?!]$/.test(w) ? 3 : 0)), tot = wts.reduce((a, b) => a + b, 0);
  let t = s; const ws = words.map((w, i) => { const dd = d * wts[i] / tot, o = { w, t0: t, t1: t + dd }; t += dd; return o; });
  let cur = []; ws.forEach((o, i) => { cur.push(o); const len = cur.map(c => c.w).join(' ').length; if (/[,.?!]$/.test(o.w) || cur.length >= 3 || len > 15 || i === ws.length - 1) { SUBS.push(cur); cur = []; } });
});
SUBS.forEach((grp, i) => { const nx = SUBS[i + 1], last = grp[grp.length - 1].t1 + 0.35; grp.end = nx ? Math.min(nx[0].t0, last) : last; });
function captions(t) {
  const grp = SUBS.find(gp => t >= gp[0].t0 && t < gp.end); if (!grp) return;
  const sz = 100; F(sz, MK);
  const sp = g.measureText(' ').width * 1.2, ws = grp.map(o => g.measureText(o.w).width), tot = ws.reduce((a, b) => a + b, 0) + sp * (grp.length - 1);
  const k = Math.min(1, 900 / tot), y = 1665;
  g.save(); g.translate(W / 2, y); g.scale(k, k);
  let x = -tot / 2;
  grp.forEach((o, i) => {
    const active = t >= o.t0 && t < o.t1, said = t >= o.t1;
    const p = eo(prog(t, o.t0 - 0.02, o.t0 + 0.12));
    g.save(); g.translate(x + ws[i] / 2, 0); const s = active ? 1 + 0.12 * eback(prog(t, o.t0, o.t0 + 0.15)) : 1; g.scale(s, s); g.rotate(active ? -0.04 : 0);
    g.globalAlpha = said || active ? 1 : 0.45;
    write(o.w, 0, 0, sz, MK, active ? COL.yl : COL.wh, said || active ? 1 : p > 0 ? 1 : 1, 'center', 0, 400, 2000);
    if (active) path(line(-ws[i] / 2, 55, ws[i] / 2, 52, Math.round(o.t0 * 10), 12, 4), prog(t, o.t0, o.t0 + 0.15), COL.pk, 8);
    g.restore(); x += ws[i] + sp;
  });
  g.restore();
}

// ---------- compositing ----------
function render(t) {
  if (!BOARD) prebake();
  t = clamp(t, 0, TOTAL - 1e-4); TIP = null;
  let si = SCENES.findIndex(s => t >= s.start && t < s.start + s.dur); if (si < 0) si = SCENES.length - 1;
  const sc = SCENES[si], lt = t - sc.start;
  g.setTransform(1, 0, 0, 1, 0, 0); g.globalAlpha = 1; g.globalCompositeOperation = 'source-over'; g.clearRect(0, 0, W, H);
  // gentle camera push per scene
  const z = 1 + 0.03 * eio(lt / sc.dur);
  g.save(); g.translate(W / 2, H * 0.45); g.scale(z, z); g.translate(-W / 2, -H * 0.45);
  sc.draw(lt);
  g.restore();
  // eraser wipe at scene end
  let eraser = null;
  if (si < SCENES.length - 1) {
    const e = prog(lt, sc.dur - 0.32, sc.dur);
    if (e > 0) {
      const ex = lerp(-150, W + 150, eio(e));
      g.save(); g.globalCompositeOperation = 'destination-out'; g.beginPath(); g.moveTo(0, 0);
      for (let y = 0; y <= H; y += 80) g.lineTo(ex + Math.sin(y * 0.02) * 60, y);
      g.lineTo(0, H); g.closePath(); g.fillStyle = 'rgba(0,0,0,0.93)'; g.fill(); g.restore();
      eraser = { x: ex, y: H * 0.45 + Math.sin(e * 9) * 500 };
      TIP = null;
    }
  }
  captions(t);
  // chalk texture
  g.save(); g.globalCompositeOperation = 'destination-out'; g.globalAlpha = 0.55;
  const ox = Math.floor(rnd(Math.floor(t * 6)) * 200), oy = Math.floor(rnd(Math.floor(t * 6) + 1) * 200);
  for (let y = -oy; y < H; y += 512) for (let x = -ox; x < W; x += 512) g.drawImage(NOISE, x, y);
  g.restore();
  // composite
  m.globalAlpha = 1; m.drawImage(BOARD, 0, 0); m.drawImage(layer, 0, 0);
  // chalk stick + dust at the writing tip
  if (TIP) {
    const { x, y, col } = TIP;
    for (let i = 0; i < 14; i++) { const k = i / 14, dx = (rnd(i + Math.floor(t * 30)) - 0.5) * 50, dy = k * k * 130 + rnd(i * 3) * 20; m.fillStyle = `rgba(244,241,232,${0.5 * (1 - k)})`; m.beginPath(); m.arc(x + dx, y + 10 + dy, 2 + rnd(i * 7) * 3, 0, TAU); m.fill(); }
    m.save(); m.translate(x, y); m.rotate(-0.75); m.fillStyle = 'rgba(0,0,0,0.35)'; m.fillRect(6, -6, 150, 34);
    m.fillStyle = col; m.beginPath(); m.roundRect(0, -14, 150, 30, 8); m.fill(); m.fillStyle = 'rgba(255,255,255,0.35)'; m.fillRect(10, -12, 130, 6); m.restore();
  }
  if (eraser) {
    const { x, y } = eraser;
    for (let i = 0; i < 26; i++) { m.fillStyle = `rgba(244,241,232,${0.25 * rnd(i)})`; m.beginPath(); m.arc(x - 60 - rnd(i * 5) * 220, y + (rnd(i * 3) - 0.5) * 300 + rnd(i) * 80, 3 + rnd(i * 9) * 6, 0, TAU); m.fill(); }
    m.save(); m.translate(x, y); m.rotate(0.1);
    m.fillStyle = 'rgba(0,0,0,0.4)'; m.fillRect(-80, -150, 180, 320);
    m.fillStyle = '#8B5A2B'; m.beginPath(); m.roundRect(-90, -160, 170, 300, 20); m.fill();
    m.fillStyle = '#3A3A44'; m.fillRect(-90, 90, 170, 50); m.fillStyle = 'rgba(255,255,255,0.15)'; m.fillRect(-80, -150, 150, 14);
    m.restore();
  }
  // progress bar (chalk line)
  m.fillStyle = 'rgba(255,224,102,0.9)'; m.fillRect(60, 60, (W - 120) * t / TOTAL, 8);
}

async function renderVideo(opts = {}) {
  const N = Math.round(TOTAL * FPS), chunks = []; let desc = null, err = null;
  const enc = new VideoEncoder({ output: (c, mt) => { if (mt && mt.decoderConfig && mt.decoderConfig.description && !desc) desc = new Uint8Array(mt.decoderConfig.description); const b = new Uint8Array(c.byteLength); c.copyTo(b); chunks.push({ b, key: c.type === 'key', ts: c.timestamp }); }, error: e => { err = e; } });
  enc.configure({ codec: 'avc1.640028', width: W, height: H, bitrate: opts.bitrate || 12_000_000, framerate: FPS, avc: { format: 'avc' }, latencyMode: 'quality' });
  for (let i = 0; i < N; i++) {
    if (err) throw err; render(i / FPS);
    const fr = new VideoFrame(main, { timestamp: Math.round(i * 1e6 / FPS), duration: Math.round(1e6 / FPS) });
    enc.encode(fr, { keyFrame: i % 60 === 0 }); fr.close();
    while (enc.encodeQueueSize > 6) await new Promise(r => setTimeout(r, 2));
  }
  await enc.flush(); enc.close(); if (err) throw err;
  let bin = ''; desc.forEach(v => { bin += String.fromCharCode(v); });
  const meta = { w: W, h: H, fps: FPS, sizes: chunks.map(c => c.b.length), keys: chunks.map(c => (c.key ? 1 : 0)), ts: chunks.map(c => c.ts), desc: btoa(bin) };
  const mj = new TextEncoder().encode(JSON.stringify(meta)), hdr = new Uint8Array(4); new DataView(hdr.buffer).setUint32(0, mj.length);
  return new Blob([hdr, mj, ...chunks.map(c => c.b)]);
}

window.ready = Promise.all([MK, CV].map(f => document.fonts.load(`700 40px "${f}"`))).then(() => TOTAL);
window.render = render; window.renderVideo = renderVideo; window.SCENES = SCENES; window.TOTAL = TOTAL;
