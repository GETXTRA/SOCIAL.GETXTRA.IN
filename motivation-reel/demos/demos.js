// 5 style demos (10 s each, 1080x1920, 30 fps). Same content in every demo so
// they can be compared: Hook -> 1% rule -> Quote -> CTA.
// render(themeId, t, frame) draws one frame; renderVideo(themeId) encodes it.
const W = 1080, H = 1920, FPS = 30, DUR = 10;
const cv = document.getElementById('c'), g = cv.getContext('2d');
const HANDLE = '@kamleshchopra7611';
const SEG = { hook: [0, 2.6], rule: [2.6, 5.6], quote: [5.6, 8.2], cta: [8.2, 10] };

// ---------- helpers ----------
const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
const prog = (t, a, b) => clamp((t - a) / (b - a));
const eo = x => 1 - Math.pow(1 - x, 3), eo5 = x => 1 - Math.pow(1 - x, 5);
const eio = x => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
const eback = x => { if (x <= 0) return 0; if (x >= 1) return 1; const c = 1.9; return 1 + (c + 1) * Math.pow(x - 1, 3) + c * Math.pow(x - 1, 2); };
const lerp = (a, b, x) => a + (b - a) * x;
const rnd = i => { const r = Math.sin(i * 12.9898 + 78.233) * 43758.5453; return r - Math.floor(r); };
const TAU = Math.PI * 2;
const counterVal = p => Math.pow(1.01, 365 * p);
const counterStr = p => { const v = counterVal(p); return v.toFixed(v < 10 ? 2 : 1) + 'x'; };
function F(sz, fam, wt = 400) { g.font = `${wt} ${sz}px "${fam}"`; }
function T(s, x, y, sz, fam, col = '#fff', wt = 400, al = 'center') { F(sz, fam, wt); g.fillStyle = col; g.textAlign = al; g.textBaseline = 'middle'; g.fillText(s, x, y); }
function fit(s, maxW, sz, fam, wt = 400) { F(sz, fam, wt); const w = g.measureText(s).width; return w > maxW ? sz * maxW / w : sz; }
function rr(x, y, w, h, r) { g.beginPath(); g.roundRect(x, y, w, h, r); }
function seg(t, k) { const [a, b] = SEG[k]; return t >= a && t < b ? t - a : null; }
function softDot(x, y, r, c) { const gr = g.createRadialGradient(x, y, 0, x, y, r); gr.addColorStop(0, c); gr.addColorStop(1, 'rgba(0,0,0,0)'); g.fillStyle = gr; g.fillRect(x - r, y - r, 2 * r, 2 * r); }
function tag(label, col, fam = 'Outfit', bg = 'rgba(0,0,0,0.5)') {
  F(30, fam, 700); const w = g.measureText(label).width + 44;
  g.fillStyle = bg; rr(W - w - 36, 40, w, 56, 28); g.fill(); T(label, W - w / 2 - 36, 69, 30, fam, col, 700);
}

// ================= 1. KINETIC (Swiss minimal typography) =================
const KINETIC = {
  name: 'DEMO 1 · KINETIC',
  draw(t) {
    const RED = '#FF2D2D';
    // invert flashes on beats
    const inv = [0.0, 2.6, 5.6, 8.2].some(b => t >= b && t < b + 0.07);
    g.fillStyle = inv ? '#fff' : '#000'; g.fillRect(0, 0, W, H);
    const fg = inv ? '#000' : '#fff';
    // thin grid lines
    g.strokeStyle = inv ? 'rgba(0,0,0,0.12)' : 'rgba(255,255,255,0.07)'; g.lineWidth = 2;
    for (let x = 90; x < W; x += 300) { g.beginPath(); g.moveTo(x, 0); g.lineTo(x, H); g.stroke(); }
    let lt;
    if ((lt = seg(t, 'hook')) != null) {
      const words = [['RUKO!', 0, RED, 380], ['SCROLL', 0.55, fg, 230], ['MAT', 0.8, fg, 230], ['KARO.', 1.05, fg, 230]];
      if (lt < 0.55) { const p = eo5(prog(lt, 0, 0.18)); g.save(); g.translate(W / 2, H / 2); g.scale(lerp(2.2, 1, p), lerp(2.2, 1, p)); T('RUKO!', 0, 0, fit('RUKO!', 960, 380, 'Anton'), 'Anton', RED); g.restore(); }
      else {
        words.slice(1).forEach(([w, a, c, sz], i) => {
          const p = eo5(prog(lt, a, a + 0.2)); if (p <= 0) return;
          g.save(); g.beginPath(); g.rect(0, 560 + i * 270 - 130, W, 260); g.clip();
          T(w, 90, 560 + i * 270 + (1 - p) * 260, fit(w, 900, sz, 'Anton'), 'Anton', c, 400, 'left'); g.restore();
        });
        const p = eo(prog(lt, 1.5, 1.8)); g.fillStyle = RED; g.fillRect(90, 1380, 900 * p, 16);
        const p2 = prog(lt, 1.7, 1.95); g.globalAlpha = p2; T('YE VIDEO TUMHARE LIYE HAI', 90, 1470, 54, 'Space Grotesk', fg, 700, 'left'); g.globalAlpha = 1;
      }
    } else if ((lt = seg(t, 'rule')) != null) {
      T('ROZ', 90, 420, 150, 'Anton', fg, 400, 'left');
      const p1 = eo5(prog(lt, 0.1, 0.35)); g.save(); g.beginPath(); g.rect(0, 480, W, 260); g.clip(); T('1% BETTER', 90, 610 + (1 - p1) * 260, 200, 'Anton', RED, 400, 'left'); g.restore();
      const cp = eio(prog(lt, 0.4, 2.3));
      T(counterStr(cp).toUpperCase(), 90, 1060, fit('37.8X', 900, 470, 'Anton'), 'Anton', fg, 400, 'left');
      g.fillStyle = fg; g.fillRect(90, 1330, 900 * cp, 10);
      T(`DIN ${Math.round(365 * cp)} / 365`, 90, 1410, 52, 'Space Grotesk', fg, 700, 'left');
      g.globalAlpha = prog(lt, 2.3, 2.6); T('= SAAL BAAD 37 GUNA AAGE', 90, 1500, 52, 'Space Grotesk', RED, 700, 'left'); g.globalAlpha = 1;
    } else if ((lt = seg(t, 'quote')) != null) {
      const ws = [['GIRNA', fg], ['HAAR', fg], ['NAHI,', fg], ['RUKNA', RED], ['HAAR', RED], ['HAI.', RED]];
      ws.forEach(([w, c], i) => {
        const a = 0.1 + i * 0.3, p = eo5(prog(lt, a, a + 0.22)); if (p <= 0) return;
        const y = 380 + i * 225 + (i > 2 ? 60 : 0);
        g.save(); g.beginPath(); g.rect(0, y - 115, W, 230); g.clip(); T(w, 90, y + (1 - p) * 230, 210, 'Anton', c, 400, 'left'); g.restore();
      });
    } else if ((lt = seg(t, 'cta')) != null) {
      const p = eo5(prog(lt, 0, 0.25));
      g.fillStyle = RED; g.fillRect(0, H * (1 - p) * 0.5, W, 760 * p);
      T('COMMENT', 90, 220 + 180, 190, 'Anton', '#000', 400, 'left');
      T('"YES"', 90, 230 + 380, 260, 'Anton', '#fff', 400, 'left');
      const p2 = eo(prog(lt, 0.4, 0.7)); g.globalAlpha = p2;
      T('FOLLOW', 90, 1000, 170, 'Anton', fg, 400, 'left');
      T(HANDLE, 90, 1150, 66, 'Space Grotesk', fg, 700, 'left');
      g.fillStyle = fg; g.fillRect(90, 1215, 900 * eo(prog(lt, 0.6, 1.0)), 8);
      g.globalAlpha = 1;
    }
    tag(this.name, inv ? '#000' : '#fff', 'Space Grotesk', inv ? 'rgba(0,0,0,0.08)' : 'rgba(255,255,255,0.1)');
  },
};

// ================= 2. NEON (cyberpunk synthwave) =================
function neon(s, x, y, sz, fam, col, flick = 1, wt = 800, al = 'center') {
  F(sz, fam, wt); g.textAlign = al; g.textBaseline = 'middle';
  g.save(); g.globalAlpha *= flick;
  g.shadowColor = col; g.shadowBlur = 60; g.fillStyle = col; g.fillText(s, x, y);
  g.shadowBlur = 25; g.fillText(s, x, y);
  g.shadowBlur = 0; g.fillStyle = '#fff'; g.globalAlpha *= 0.85; g.fillText(s, x, y);
  g.restore();
}
const flicker = (t, seed) => (Math.floor(t * 30 + seed) % 23 === 0 || Math.floor(t * 30 + seed) % 31 === 0 ? 0.35 : 1);
const NEON = {
  name: 'DEMO 2 · NEON',
  draw(t) {
    const PINK = '#FF2BD6', CYAN = '#22F0FF', PUR = '#8B5CF6';
    g.fillStyle = '#05010C'; g.fillRect(0, 0, W, H);
    softDot(W / 2, 1400, 900, 'rgba(139,92,246,0.25)');
    // sun
    g.save(); const sy = 1420; const sg = g.createLinearGradient(0, sy - 320, 0, sy + 40); sg.addColorStop(0, '#FFE14D'); sg.addColorStop(1, '#FF2BD6');
    g.fillStyle = sg; g.beginPath(); g.arc(W / 2, sy, 280, Math.PI, 0); g.fill();
    g.fillStyle = '#05010C'; for (let i = 0; i < 7; i++) { const yy = sy - 40 - i * 42 + ((t * 30) % 42); g.fillRect(W / 2 - 330, yy, 660, 6 + i * 1.2); }
    g.restore();
    // perspective grid floor
    g.save(); g.fillStyle = '#05010C'; g.fillRect(0, 1420, W, H - 1420);
    g.strokeStyle = PINK; g.shadowColor = PINK; g.shadowBlur = 14; g.lineWidth = 3;
    const hz = 1420, vp = W / 2;
    for (let i = -12; i <= 12; i++) { g.beginPath(); g.moveTo(vp, hz); g.lineTo(vp + i * 260, H); g.stroke(); }
    for (let k = 0; k < 14; k++) { const z = ((k + (t * 1.6) % 1) / 14); const y = hz + Math.pow(z, 2.2) * (H - hz); g.globalAlpha = z; g.beginPath(); g.moveTo(0, y); g.lineTo(W, y); g.stroke(); }
    g.restore();
    let lt;
    const shift = Math.sin(t * 40) > 0.97 ? 14 : 3;
    if ((lt = seg(t, 'hook')) != null) {
      const on = prog(lt, 0, 0.1) * flicker(t, 3) * (lt < 0.25 && Math.floor(lt * 40) % 2 ? 0.3 : 1);
      F(330, 'Orbitron', 900);
      g.save(); g.globalCompositeOperation = 'lighter'; g.globalAlpha = 0.6 * on;
      T('RUKO!', W / 2 - shift * 3, 520, fit('RUKO!', 960, 300, 'Orbitron', 900), 'Orbitron', '#ff0040', 900);
      T('RUKO!', W / 2 + shift * 3, 520, fit('RUKO!', 960, 300, 'Orbitron', 900), 'Orbitron', '#00e5ff', 900); g.restore();
      neon('RUKO!', W / 2, 520, fit('RUKO!', 960, 300, 'Orbitron', 900), 'Orbitron', PINK, on, 900);
      neon('SCROLL MAT KARO', W / 2, 760, 70, 'Orbitron', CYAN, prog(lt, 0.6, 0.75) * flicker(t, 11), 700);
      const p = prog(lt, 1.3, 1.5);
      if (p > 0) { g.save(); g.strokeStyle = CYAN; g.shadowColor = CYAN; g.shadowBlur = 30; g.lineWidth = 6; g.globalAlpha = p; rr(110, 860, 860, 140, 70); g.stroke(); g.restore(); neon('YE VIDEO TUMHARE LIYE HAI', W / 2, 930, 46, 'Orbitron', '#fff', p, 700); }
    } else if ((lt = seg(t, 'rule')) != null) {
      neon('ROZ 1% BETTER', W / 2, 330, 84, 'Orbitron', CYAN, prog(lt, 0, 0.15) * flicker(t, 7), 800);
      const cp = eio(prog(lt, 0.3, 2.3));
      neon(counterStr(cp).toUpperCase(), W / 2, 640, fit('37.8X', 900, 300, 'Orbitron', 900), 'Orbitron', PINK, 1, 900);
      // segmented bar
      for (let i = 0; i < 20; i++) { const on = i / 20 < cp; g.save(); g.fillStyle = on ? CYAN : 'rgba(34,240,255,0.12)'; if (on) { g.shadowColor = CYAN; g.shadowBlur = 20; } rr(120 + i * 43, 860, 34, 70, 6); g.fill(); g.restore(); }
      neon(`DIN ${Math.round(365 * cp)} / 365`, W / 2, 990, 44, 'Orbitron', '#fff', 0.9, 600);
    } else if ((lt = seg(t, 'quote')) != null) {
      neon('GIRNA HAAR NAHI,', W / 2, 520, fit('GIRNA HAAR NAHI,', 950, 96, 'Orbitron', 900), 'Orbitron', CYAN, prog(lt, 0.1, 0.25) * flicker(t, 5), 900);
      neon('RUKNA', W / 2, 720, 170, 'Orbitron', PINK, prog(lt, 0.9, 1.05) * flicker(t, 17), 900);
      neon('HAAR HAI.', W / 2, 900, 130, 'Orbitron', PINK, prog(lt, 1.2, 1.35) * flicker(t, 23), 900);
    } else if ((lt = seg(t, 'cta')) != null) {
      const p = prog(lt, 0, 0.15);
      neon('COMMENT', W / 2, 400, 110, 'Orbitron', CYAN, p * flicker(t, 2), 900);
      neon('"YES"', W / 2, 610, 230, 'Orbitron', PINK, p * flicker(t, 9), 900);
      const p2 = prog(lt, 0.4, 0.55);
      g.save(); g.globalAlpha = p2; g.strokeStyle = PINK; g.shadowColor = PINK; g.shadowBlur = 30; g.lineWidth = 6; rr(100, 820, 880, 170, 85); g.stroke(); g.restore();
      neon('FOLLOW ' + HANDLE, W / 2, 905, fit('FOLLOW ' + HANDLE, 800, 48, 'Orbitron', 700), 'Orbitron', '#fff', p2, 700);
    }
    // scanlines
    g.fillStyle = 'rgba(0,0,0,0.22)'; for (let y = 0; y < H; y += 6) g.fillRect(0, y, W, 2);
    tag(this.name, CYAN, 'Orbitron', 'rgba(5,1,12,0.7)');
  },
};

// ================= 3. LUXURY (black & gold, serif) =================
function goldFill(y0, y1) { const gr = g.createLinearGradient(0, y0, 0, y1); gr.addColorStop(0, '#FFF1C1'); gr.addColorStop(0.45, '#E8B04B'); gr.addColorStop(0.55, '#B8862B'); gr.addColorStop(1, '#F6D27A'); return gr; }
function goldText(s, x, y, sz, a = 1, wt = 700, shine = -1) {
  F(sz, 'Cinzel', wt); g.textAlign = 'center'; g.textBaseline = 'middle';
  g.save(); g.globalAlpha *= a; g.shadowColor = 'rgba(232,176,75,0.45)'; g.shadowBlur = 30; g.fillStyle = goldFill(y - sz / 2, y + sz / 2); g.fillText(s, x, y); g.shadowBlur = 0;
  if (shine > 0 && shine < 1) { const w = g.measureText(s).width, sx = x - w / 2 - 150 + shine * (w + 300); const sg = g.createLinearGradient(sx - 80, 0, sx + 80, 0); sg.addColorStop(0, 'rgba(255,255,255,0)'); sg.addColorStop(0.5, 'rgba(255,255,255,0.85)'); sg.addColorStop(1, 'rgba(255,255,255,0)'); g.fillStyle = sg; g.fillText(s, x, y); }
  g.restore();
}
function ornament(y, w, a) { g.save(); g.globalAlpha *= a; g.strokeStyle = '#C9973A'; g.lineWidth = 2; g.beginPath(); g.moveTo(W / 2 - w, y); g.lineTo(W / 2 - 30, y); g.moveTo(W / 2 + 30, y); g.lineTo(W / 2 + w, y); g.stroke(); g.fillStyle = '#E8B04B'; g.beginPath(); g.moveTo(W / 2, y - 14); g.lineTo(W / 2 + 14, y); g.lineTo(W / 2, y + 14); g.lineTo(W / 2 - 14, y); g.closePath(); g.fill(); g.restore(); }
const LUXURY = {
  name: 'DEMO 3 · LUXURY GOLD',
  draw(t) {
    g.fillStyle = '#050403'; g.fillRect(0, 0, W, H);
    softDot(W / 2, 760, 900, 'rgba(201,151,58,0.13)');
    // gold dust
    for (let i = 0; i < 70; i++) { const x = rnd(i) * W + Math.sin(t * 0.5 + i) * 20, y = (rnd(i + 9) * H - t * (20 + rnd(i) * 40) + H * 2) % H; softDot(x, y, 4 + rnd(i * 3) * 8, `rgba(246,210,122,${0.25 + 0.35 * Math.abs(Math.sin(t * 1.5 + i))})`); }
    // frame
    g.strokeStyle = 'rgba(201,151,58,0.55)'; g.lineWidth = 2; g.strokeRect(50, 50, W - 100, H - 100); g.strokeRect(66, 66, W - 132, H - 132);
    g.save(); g.translate(0, 250);
    let lt;
    if ((lt = seg(t, 'hook')) != null) {
      const a = eo(prog(lt, 0, 0.6));
      g.save(); g.translate(W / 2, 640); g.scale(lerp(1.12, 1, a), lerp(1.12, 1, a)); g.translate(-W / 2, -640);
      goldText('RUKO', W / 2, 640, 280, a, 800, prog(lt, 0.6, 1.5)); g.restore();
      ornament(830, 330, eo(prog(lt, 0.5, 0.9)));
      g.globalAlpha = eo(prog(lt, 0.8, 1.3)); T('Scroll mat karo', W / 2, 930, 62, 'Cinzel', '#EDE3CF', 500); g.globalAlpha = 1;
      g.globalAlpha = eo(prog(lt, 1.3, 1.8)); T('ye video tumhare liye hai', W / 2, 1020, 46, 'Cinzel', '#A89878', 400); g.globalAlpha = 1;
    } else if ((lt = seg(t, 'rule')) != null) {
      const a = eo(prog(lt, 0, 0.5));
      g.globalAlpha = a; T('THE 1% RULE', W / 2, 400, 54, 'Cinzel', '#C9973A', 700); g.globalAlpha = 1; ornament(470, 260, a);
      const cp = eio(prog(lt, 0.4, 2.4));
      goldText(counterStr(cp), W / 2, 720, 260, a, 800, prog(lt, 2.4, 3.0));
      // thin progress arc
      g.save(); g.strokeStyle = 'rgba(201,151,58,0.2)'; g.lineWidth = 3; g.beginPath(); g.arc(W / 2, 720, 400, Math.PI * 0.75, Math.PI * 2.25); g.stroke();
      g.strokeStyle = '#E8B04B'; g.shadowColor = '#E8B04B'; g.shadowBlur = 16; g.beginPath(); g.arc(W / 2, 720, 400, Math.PI * 0.75, Math.PI * 0.75 + Math.PI * 1.5 * cp); g.stroke(); g.restore();
      g.globalAlpha = a; T(`Din ${Math.round(365 * cp)} of 365`, W / 2, 1010, 46, 'Cinzel', '#EDE3CF', 500); g.globalAlpha = 1;
    } else if ((lt = seg(t, 'quote')) != null) {
      g.globalAlpha = 0.35 * eo(prog(lt, 0, 0.5)); T('\u201C', W / 2, 430, 300, 'Cinzel', '#C9973A', 700); g.globalAlpha = 1;
      g.globalAlpha = eo(prog(lt, 0.2, 0.8)); T('Girna haar nahi,', W / 2, 640, 84, 'Cinzel', '#EDE3CF', 500); g.globalAlpha = 1;
      goldText('rukna haar hai.', W / 2, 790, 96, eo(prog(lt, 0.9, 1.5)), 700, prog(lt, 1.5, 2.3));
      ornament(940, 220, eo(prog(lt, 1.4, 1.9)));
    } else if ((lt = seg(t, 'cta')) != null) {
      const a = eo(prog(lt, 0, 0.5));
      g.globalAlpha = a; T('Comment', W / 2, 520, 70, 'Cinzel', '#EDE3CF', 500); g.globalAlpha = 1;
      goldText('YES', W / 2, 690, 230, a, 800, prog(lt, 0.4, 1.2));
      ornament(860, 300, a);
      g.globalAlpha = eo(prog(lt, 0.4, 0.9)); T('Follow', W / 2, 960, 52, 'Cinzel', '#A89878', 500); T(HANDLE, W / 2, 1040, 50, 'Cinzel', '#E8B04B', 700); g.globalAlpha = 1;
    }
    g.restore();
    tag(this.name, '#E8B04B', 'Cinzel', 'rgba(5,4,3,0.8)');
  },
};

// ================= 4. BRUTAL (bold yellow / black, stickers) =================
function block(x, y, w, h, fill, rot = 0, off = 16) {
  g.save(); g.translate(x + w / 2, y + h / 2); g.rotate(rot);
  g.fillStyle = '#000'; g.fillRect(-w / 2 + off, -h / 2 + off, w, h);
  g.fillStyle = fill; g.fillRect(-w / 2, -h / 2, w, h); g.lineWidth = 8; g.strokeStyle = '#000'; g.strokeRect(-w / 2, -h / 2, w, h);
  g.restore();
}
function sticker(s, x, y, sz, fill, col, rot, p) {
  if (p <= 0) return; F(sz, 'Archivo Black'); const w = g.measureText(s).width + sz * 0.8, h = sz * 1.5;
  g.save(); g.translate(x, y); g.rotate(rot); const k = eback(p); g.scale(k, k);
  g.fillStyle = '#000'; g.fillRect(-w / 2 + 12, -h / 2 + 12, w, h); g.fillStyle = fill; g.fillRect(-w / 2, -h / 2, w, h); g.lineWidth = 7; g.strokeStyle = '#000'; g.strokeRect(-w / 2, -h / 2, w, h);
  T(s, 0, 4, sz, 'Archivo Black', col); g.restore();
}
function marquee(y, s, t, fill, col, speed = 300) {
  g.fillStyle = fill; g.fillRect(0, y, W, 90); g.fillStyle = '#000'; g.fillRect(0, y, W, 7); g.fillRect(0, y + 83, W, 7);
  F(48, 'Archivo Black'); const unit = g.measureText(s + '  /  ').width; let x = -((t * speed) % unit);
  g.fillStyle = col; g.textAlign = 'left'; g.textBaseline = 'middle'; while (x < W) { g.fillText(s + '  /  ', x, y + 47); x += unit; }
}
const BRUTAL = {
  name: 'DEMO 4 · BRUTAL POP',
  draw(t) {
    const Y = '#FFE600', P = '#FF4FA3', B = '#3B82F6';
    g.fillStyle = Y; g.fillRect(0, 0, W, H);
    // halftone dots
    g.fillStyle = 'rgba(0,0,0,0.08)'; for (let y = 0; y < H; y += 36) for (let x = (y / 36) % 2 ? 18 : 0; x < W; x += 36) { g.beginPath(); g.arc(x, y, 5, 0, TAU); g.fill(); }
    marquee(150, 'MOTIVATION DAILY', t, '#000', Y);
    marquee(1700, 'COMMENT YES  •  FOLLOW ' + HANDLE.toUpperCase(), t, P, '#000', -260);
    let lt;
    if ((lt = seg(t, 'hook')) != null) {
      const p = eback(prog(lt, 0, 0.3)), sh = lt < 0.4 ? Math.sin(lt * 90) * 10 * (1 - lt / 0.4) : 0;
      g.save(); g.translate(W / 2 + sh, 640); g.scale(p, p); g.rotate(-0.06);
      block(-470, -200, 940, 400, '#000', 0, 22); T('RUKO!', 0, 10, fit('RUKO!', 860, 300, 'Archivo Black'), 'Archivo Black', Y); g.restore();
      sticker('SCROLL MAT KARO', W / 2 - 40, 1010, 66, P, '#000', 0.05, prog(lt, 0.6, 0.9));
      sticker('YE VIDEO TUMHARE LIYE HAI', W / 2 + 20, 1230, 46, '#fff', '#000', -0.04, prog(lt, 1.1, 1.4));
      sticker('!!', 900, 380, 90, B, '#fff', 0.2, prog(lt, 0.4, 0.7));
    } else if ((lt = seg(t, 'rule')) != null) {
      sticker('ROZ 1% BETTER', W / 2, 420, 80, '#fff', '#000', -0.05, prog(lt, 0, 0.3));
      const cp = eio(prog(lt, 0.3, 2.3));
      g.save(); g.translate(W / 2, 780); g.rotate(0.03); block(-450, -210, 900, 420, B, 0, 22); T(counterStr(cp).toUpperCase(), 0, 10, fit('37.8X', 800, 280, 'Archivo Black'), 'Archivo Black', '#fff'); g.restore();
      // chunky bar chart
      for (let i = 0; i < 8; i++) { const v = counterVal((i + 1) / 8 * cp) / 37.8, h = 40 + v * 380 * clamp(cp * 8 - i); block(120 + i * 108, 1520 - h, 80, h, i === 7 ? P : '#fff', 0, 10); }
      sticker(`DIN ${Math.round(365 * cp)}`, 850, 1060, 50, P, '#000', 0.1, prog(lt, 0.5, 0.8));
    } else if ((lt = seg(t, 'quote')) != null) {
      sticker('GIRNA', 360, 520, 120, '#fff', '#000', -0.06, prog(lt, 0.1, 0.35));
      sticker('HAAR NAHI,', 600, 720, 100, '#fff', '#000', 0.04, prog(lt, 0.35, 0.6));
      sticker('RUKNA', 420, 990, 150, '#000', Y, -0.04, prog(lt, 0.9, 1.2));
      sticker('HAAR HAI.', 640, 1220, 130, P, '#000', 0.05, prog(lt, 1.2, 1.5));
    } else if ((lt = seg(t, 'cta')) != null) {
      sticker('COMMENT', W / 2, 500, 110, '#fff', '#000', -0.05, prog(lt, 0, 0.25));
      g.save(); const p = eback(prog(lt, 0.15, 0.45)); g.translate(W / 2, 790); g.scale(p, p); g.rotate(0.05); block(-380, -180, 760, 360, P, 0, 22); T('"YES"', 0, 10, 220, 'Archivo Black', '#000'); g.restore();
      sticker('FOLLOW ' + HANDLE.toUpperCase(), W / 2, 1150, 46, '#000', Y, -0.03, prog(lt, 0.5, 0.8));
    }
    tag(this.name, '#000', 'Archivo Black', '#fff');
  },
};

// ================= 5. CHALKBOARD (hand-drawn) =================
let CHALK = null;
function makeChalk() {
  const c = document.createElement('canvas'); c.width = 540; c.height = 960; const x = c.getContext('2d');
  x.fillStyle = '#1D2420'; x.fillRect(0, 0, 540, 960);
  const id = x.getImageData(0, 0, 540, 960); for (let i = 0; i < id.data.length; i += 4) { const n = (rnd(i) - 0.5) * 18; id.data[i] += n; id.data[i + 1] += n; id.data[i + 2] += n; } x.putImageData(id, 0, 0);
  x.globalAlpha = 0.025; x.strokeStyle = '#fff'; for (let i = 0; i < 18; i++) { x.lineWidth = 10 + rnd(i) * 30; x.beginPath(); x.moveTo(rnd(i * 3) * 540, rnd(i * 5) * 960); x.quadraticCurveTo(rnd(i * 7) * 540, rnd(i * 11) * 960, rnd(i * 13) * 540, rnd(i * 17) * 960); x.stroke(); }
  CHALK = c;
}
// "write" text with a left-to-right wipe and slight jitter
function chalkText(s, x, y, sz, fam, col, p, al = 'center', rot = 0) {
  if (p <= 0) return; F(sz, fam, 700); const w = g.measureText(s).width;
  const x0 = al === 'center' ? x - w / 2 : x;
  g.save(); g.translate(x, y); g.rotate(rot); g.translate(-x, -y);
  g.beginPath(); g.rect(x0 - 20, y - sz, (w + 40) * p, sz * 2); g.clip();
  g.fillStyle = col; g.textAlign = al; g.textBaseline = 'middle'; g.globalAlpha *= 0.92; g.fillText(s, x, y);
  g.globalAlpha *= 0.35; g.fillText(s, x + 2, y + 2);
  g.restore();
}
function wobblyLine(pts, p, col, lw = 8) {
  g.save(); g.strokeStyle = col; g.lineWidth = lw; g.lineCap = 'round'; g.lineJoin = 'round'; g.globalAlpha = 0.9; g.beginPath();
  const n = Math.max(2, Math.floor(pts.length * p)); for (let i = 0; i < n; i++) { const [x, y] = pts[i]; i ? g.lineTo(x, y) : g.moveTo(x, y); } g.stroke(); g.restore();
}
function ellipsePts(cx, cy, rx, ry, seed) { const a = []; for (let i = 0; i <= 64; i++) { const th = i / 60 * TAU - 0.5, j = 1 + (rnd(seed + i) - 0.5) * 0.05; a.push([cx + Math.cos(th) * rx * j, cy + Math.sin(th) * ry * j]); } return a; }
function linePts(x0, y0, x1, y1, seed) { const a = []; for (let i = 0; i <= 30; i++) { const k = i / 30; a.push([lerp(x0, x1, k), lerp(y0, y1, k) + Math.sin(k * 9 + seed) * 5]); } return a; }
const CHALKBOARD = {
  name: 'DEMO 5 · CHALKBOARD',
  draw(t) {
    if (!CHALK) makeChalk();
    g.drawImage(CHALK, 0, 0, W, H);
    // wooden frame
    g.strokeStyle = '#6B4423'; g.lineWidth = 40; g.strokeRect(20, 20, W - 40, H - 40); g.strokeStyle = '#4A2E17'; g.lineWidth = 6; g.strokeRect(40, 40, W - 80, H - 80);
    const WH = '#F2EFE6', YL = '#FFE27A', PK = '#FF9AB8', BL = '#8FD3FF';
    let lt;
    if ((lt = seg(t, 'hook')) != null) {
      chalkText('RUKO!', W / 2, 560, 300, 'Permanent Marker', YL, eo(prog(lt, 0, 0.45)), 'center', -0.05);
      wobblyLine(ellipsePts(W / 2, 560, 440, 210, 3), eo(prog(lt, 0.45, 0.85)), PK, 10);
      chalkText('Scroll mat karo...', W / 2, 870, 110, 'Caveat', WH, eo(prog(lt, 0.8, 1.3)));
      chalkText('ye video tumhare liye hai', W / 2, 1010, 90, 'Caveat', BL, eo(prog(lt, 1.3, 1.9)));
      wobblyLine(linePts(220, 1070, 860, 1070, 2), eo(prog(lt, 1.8, 2.2)), BL, 6);
    } else if ((lt = seg(t, 'rule')) != null) {
      chalkText('Roz sirf 1% better', W / 2, 360, 110, 'Caveat', WH, eo(prog(lt, 0, 0.5)));
      const cp = eio(prog(lt, 0.5, 2.3));
      // hand-drawn axes + curve
      wobblyLine(linePts(160, 1350, 940, 1350, 1), eo(prog(lt, 0.3, 0.6)), WH, 6);
      wobblyLine([[160, 1350], [158, 1100], [161, 850], [160, 700]], eo(prog(lt, 0.3, 0.6)), WH, 6);
      const curve = []; for (let i = 0; i <= 60; i++) { const k = i / 60; curve.push([160 + k * 760, 1340 - (counterVal(k) / 37.8) * 600 + Math.sin(i) * 2]); }
      wobblyLine(curve, cp, YL, 10);
      chalkText(counterStr(cp), 560, 560, 190, 'Permanent Marker', YL, eo(prog(lt, 0.5, 0.8)), 'center', -0.04);
      chalkText('1 saal', 860, 1410, 64, 'Caveat', WH, eo(prog(lt, 1.8, 2.2)));
      if (lt > 2.3) wobblyLine(ellipsePts(560, 560, 300, 140, 8), eo(prog(lt, 2.3, 2.8)), PK, 8);
    } else if ((lt = seg(t, 'quote')) != null) {
      chalkText('Girna haar nahi,', W / 2, 620, 130, 'Caveat', WH, eo(prog(lt, 0.1, 0.8)));
      chalkText('RUKNA', W / 2, 840, 200, 'Permanent Marker', PK, eo(prog(lt, 0.9, 1.3)), 'center', -0.03);
      chalkText('haar hai.', W / 2, 1040, 150, 'Caveat', YL, eo(prog(lt, 1.3, 1.8)));
      wobblyLine(linePts(300, 1130, 780, 1130, 5), eo(prog(lt, 1.8, 2.2)), YL, 8);
    } else if ((lt = seg(t, 'cta')) != null) {
      chalkText('Comment karo', W / 2, 520, 110, 'Caveat', WH, eo(prog(lt, 0, 0.4)));
      chalkText('"YES"', W / 2, 760, 250, 'Permanent Marker', YL, eo(prog(lt, 0.3, 0.7)), 'center', -0.04);
      wobblyLine(ellipsePts(W / 2, 760, 360, 190, 11), eo(prog(lt, 0.7, 1.1)), PK, 10);
      chalkText('follow ' + HANDLE, W / 2, 1060, 74, 'Caveat', BL, eo(prog(lt, 0.8, 1.4)));
    }
    tag(this.name, '#1D2420', 'Permanent Marker', '#F2EFE6');
  },
};

const THEMES = [KINETIC, NEON, LUXURY, BRUTAL, CHALKBOARD];

function render(id, t, frame = 0) {
  g.setTransform(1, 0, 0, 1, 0, 0); g.globalAlpha = 1; g.globalCompositeOperation = 'source-over'; g.shadowBlur = 0;
  g.save(); THEMES[id].draw(t); g.restore();
  // segment fade to black at cuts (except kinetic which uses hard cuts)
  if (id !== 0) {
    let a = 0; for (const b of [2.6, 5.6, 8.2]) a = Math.max(a, 1 - Math.abs(t - b) / 0.12);
    a = Math.max(a, prog(t, DUR - 0.35, DUR));
    if (a > 0) { g.fillStyle = `rgba(0,0,0,${clamp(a)})`; g.fillRect(0, 0, W, H); }
  }
}

async function renderVideo(id, opts = {}) {
  const N = Math.round(DUR * FPS), chunks = []; let desc = null, err = null;
  const enc = new VideoEncoder({ output: (c, m) => { if (m && m.decoderConfig && m.decoderConfig.description && !desc) desc = new Uint8Array(m.decoderConfig.description); const b = new Uint8Array(c.byteLength); c.copyTo(b); chunks.push({ b, key: c.type === 'key', ts: c.timestamp }); }, error: e => { err = e; } });
  enc.configure({ codec: 'avc1.640028', width: W, height: H, bitrate: opts.bitrate || 10_000_000, framerate: FPS, avc: { format: 'avc' }, latencyMode: 'quality' });
  for (let i = 0; i < N; i++) {
    if (err) throw err; render(id, i / FPS, i);
    const fr = new VideoFrame(cv, { timestamp: Math.round(i * 1e6 / FPS), duration: Math.round(1e6 / FPS) });
    enc.encode(fr, { keyFrame: i % 60 === 0 }); fr.close();
    while (enc.encodeQueueSize > 6) await new Promise(r => setTimeout(r, 2));
  }
  await enc.flush(); enc.close(); if (err) throw err;
  let bin = ''; desc.forEach(v => { bin += String.fromCharCode(v); });
  const meta = { w: W, h: H, fps: FPS, sizes: chunks.map(c => c.b.length), keys: chunks.map(c => (c.key ? 1 : 0)), ts: chunks.map(c => c.ts), desc: btoa(bin) };
  const mj = new TextEncoder().encode(JSON.stringify(meta)), hdr = new Uint8Array(4); new DataView(hdr.buffer).setUint32(0, mj.length);
  return new Blob([hdr, mj, ...chunks.map(c => c.b)]);
}

window.ready = document.fonts.ready.then(() => Promise.all(['Anton', 'Orbitron', 'Cinzel', 'Archivo Black', 'Permanent Marker', 'Caveat', 'Space Grotesk', 'Outfit'].map(f => document.fonts.load(`700 40px "${f}"`))));
window.render = render; window.renderVideo = renderVideo; window.THEMES = THEMES;
