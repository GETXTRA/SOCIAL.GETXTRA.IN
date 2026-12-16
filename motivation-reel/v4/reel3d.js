// Motivation reel v4 - full 3D (Three.js), 1080x1920, pure black.
// render(t) draws one frame deterministically; renderVideo() encodes every
// frame (WebCodecs H.264, 30 fps) -> packed blob -> ../mux_h264.py -> MP4.
// Scene timings match ../voiceover/lines.json.
import * as THREE from 'three';
import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
import { UnrealBloomPass } from 'three/addons/postprocessing/UnrealBloomPass.js';
import { OutputPass } from 'three/addons/postprocessing/OutputPass.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { TextGeometry } from 'three/addons/geometries/TextGeometry.js';
import { TTFLoader } from 'three/addons/loaders/TTFLoader.js';
import { Font } from 'three/addons/loaders/FontLoader.js';

const W = 1080, H = 1920, FPS = 30;
const BRAND = { first: 'KAMLESH', last: 'CHOPRA', handle: '@kamleshchopra7611', initials: 'KC' };
const UI = '"Outfit", Arial, sans-serif';

// ---------- math ----------
const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
const prog = (t, a, b) => clamp((t - a) / (b - a));
const eo = x => 1 - Math.pow(1 - x, 3);
const eo5 = x => 1 - Math.pow(1 - x, 5);
const eio = x => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
const eback = x => { if (x <= 0) return 0; if (x >= 1) return 1; const c1 = 1.9, c3 = c1 + 1; return 1 + c3 * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2); };
const lerp = (a, b, x) => a + (b - a) * x;
const rnd = i => { const r = Math.sin(i * 12.9898 + 78.233) * 43758.5453; return r - Math.floor(r); };
const TAU = Math.PI * 2;

// ---------- renderer ----------
const glCanvas = document.getElementById('gl');
const out = document.getElementById('out');
const o = out.getContext('2d');
const renderer = new THREE.WebGLRenderer({ canvas: glCanvas, antialias: true, preserveDrawingBuffer: true, powerPreference: 'high-performance' });
renderer.setPixelRatio(1); renderer.setSize(W, H, false);
renderer.toneMapping = THREE.ACESFilmicToneMapping; renderer.toneMappingExposure = 0.9;
const scene = new THREE.Scene();
scene.background = new THREE.Color(0x000000);
scene.fog = new THREE.Fog(0x000000, 20, 48);
const pmrem = new THREE.PMREMGenerator(renderer);
scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
scene.environmentIntensity = 0.35;
const camera = new THREE.PerspectiveCamera(42, W / H, 0.1, 200);
const composer = new EffectComposer(renderer);
composer.addPass(new RenderPass(scene, camera));
const bloom = new UnrealBloomPass(new THREE.Vector2(W / 2, H / 2), 0.38, 0.35, 0.97);
composer.addPass(bloom);
composer.addPass(new OutputPass());

const key = new THREE.DirectionalLight(0xffffff, 1.1); key.position.set(4, 8, 10); scene.add(key);
const rim = new THREE.DirectionalLight(0xff7a2a, 1.6); rim.position.set(-8, 3, -6); scene.add(rim);
const warm = new THREE.PointLight(0xff6a13, 6, 30, 2); warm.position.set(0, -2, 6); scene.add(warm);

// ---------- materials ----------
const M = {
  face: new THREE.MeshPhysicalMaterial({ color: 0xdedee2, metalness: 0.05, roughness: 0.35, clearcoat: 0.5, emissive: 0xffffff, emissiveIntensity: 0.06 }),
  side: new THREE.MeshPhysicalMaterial({ color: 0xff5a10, metalness: 0.75, roughness: 0.28, clearcoat: 1, emissive: 0xff3300, emissiveIntensity: 0.12 }),
  hot: new THREE.MeshPhysicalMaterial({ color: 0xff6a13, metalness: 0.3, roughness: 0.25, clearcoat: 1, emissive: 0xff4a0a, emissiveIntensity: 0.9 }),
  hotSide: new THREE.MeshPhysicalMaterial({ color: 0xc2410c, metalness: 0.8, roughness: 0.3, emissive: 0x7a1d00, emissiveIntensity: 0.6 }),
  gold: new THREE.MeshPhysicalMaterial({ color: 0xffb347, metalness: 1, roughness: 0.18, clearcoat: 1, emissive: 0xff8a00, emissiveIntensity: 0.1 }),
  goldHot: new THREE.MeshPhysicalMaterial({ color: 0xffc46b, metalness: 0.6, roughness: 0.2, clearcoat: 1, emissive: 0xff9a1a, emissiveIntensity: 0.7 }),
  chrome: new THREE.MeshPhysicalMaterial({ color: 0x9a9aa6, metalness: 1, roughness: 0.15, clearcoat: 1 }),
  dark: new THREE.MeshPhysicalMaterial({ color: 0x141418, metalness: 0.5, roughness: 0.35, clearcoat: 0.6 }),
  darkSide: new THREE.MeshPhysicalMaterial({ color: 0x26262e, metalness: 0.8, roughness: 0.3 }),
  red: new THREE.MeshPhysicalMaterial({ color: 0xff2a2a, metalness: 0.3, roughness: 0.25, emissive: 0xff1010, emissiveIntensity: 1.0 }),
  glass: new THREE.MeshPhysicalMaterial({ color: 0x222230, metalness: 0.2, roughness: 0.05, clearcoat: 1, transparent: true, opacity: 0.28, depthWrite: false }),
  white: new THREE.MeshPhysicalMaterial({ color: 0xf2f2f2, metalness: 0.1, roughness: 0.3, emissive: 0xffffff, emissiveIntensity: 0.05 }),
};
const TEXT_WHITE = [M.face, M.side], TEXT_HOT = [M.hot, M.hotSide], TEXT_GOLD = [M.goldHot, M.gold], TEXT_CHROME = [M.chrome, M.darkSide];

// ---------- font / 3D text ----------
let font;
const TEXT_CACHE = new Map();
function textGeo(str, size) {
  const k = str + '|' + size;
  if (TEXT_CACHE.has(k)) return TEXT_CACHE.get(k);
  const depth = size * 0.32;
  const geo = new TextGeometry(str, { font, size, depth, curveSegments: 5, bevelEnabled: true, bevelThickness: size * 0.05, bevelSize: size * 0.03, bevelSegments: 3 });
  geo.computeBoundingBox(); const b = geo.boundingBox;
  geo.translate(-(b.max.x + b.min.x) / 2, -(b.max.y + b.min.y) / 2, -depth / 2);
  geo.userData.w = b.max.x - b.min.x;
  TEXT_CACHE.set(k, geo); return geo;
}
function text3d(str, size, mats = TEXT_WHITE) { const m = new THREE.Mesh(textGeo(str, size), mats); return m; }
function advance(ch, size) { const gl = font.data.glyphs[ch] || font.data.glyphs['?']; return gl.ha * size / font.data.resolution; }
// per-letter text: group with children carrying userData.base positions
function letters(str, size, mats = TEXT_WHITE, maxW = 5.5) {
  const g = new THREE.Group(); let x = 0; const items = [];
  for (const ch of str) {
    const a = advance(ch, size);
    if (ch !== ' ') { const m = text3d(ch, size, mats); m.position.x = x + a / 2; g.add(m); items.push(m); }
    x += a;
  }
  items.forEach(m => { m.position.x -= x / 2; m.userData.base = m.position.clone(); });
  const s = Math.min(1, maxW / x); g.scale.setScalar(s);
  g.userData.items = items; g.userData.width = x * s;
  return g;
}
// staggered drop-in for letter groups
function animLetters(g, lt, t0 = 0, step = 0.035, dur = 0.5, from = 'drop') {
  g.userData.items.forEach((m, i) => {
    const p = eo5(prog(lt, t0 + i * step, t0 + i * step + dur)), b = m.userData.base;
    m.visible = p > 0.001;
    if (from === 'drop') { m.position.set(b.x, b.y + (1 - p) * 1.6, b.z + (1 - p) * 3); m.rotation.set((1 - p) * -1.6, 0, 0); }
    else { m.position.set(b.x, b.y, b.z + (1 - p) * 8); m.rotation.set(0, (1 - p) * 1.2, 0); }
    m.scale.setScalar(lerp(0.4, 1, p));
  });
}
function title(group, str, y = 4.85) {
  const t = letters(str, 0.8, TEXT_WHITE, 5.4); t.position.y = y; group.add(t); return t;
}

// ---------- canvas-textured panels ----------
const PX = 220;
function panel(w, h, draw, opt = {}) {
  const g = new THREE.Group();
  const depth = opt.depth ?? 0.22, r = opt.radius ?? 0.2;
  const body = new THREE.Mesh(new RoundedBoxGeometry(w, h, depth, 4, Math.min(r, h / 2 - 0.01)), opt.mat || M.dark);
  g.add(body);
  const cv = document.createElement('canvas'); cv.width = Math.round(w * PX); cv.height = Math.round(h * PX);
  const x = cv.getContext('2d');
  const tex = new THREE.CanvasTexture(cv); tex.colorSpace = THREE.SRGBColorSpace; tex.anisotropy = 8;
  const face = new THREE.Mesh(new THREE.PlaneGeometry(w, h), new THREE.MeshBasicMaterial({ map: tex, transparent: true, toneMapped: false, depthWrite: false }));
  face.position.z = depth / 2 + 0.004; g.add(face);
  let last = null;
  g.userData = { body, face, redraw: (...a) => { const key = JSON.stringify(a); if (key === last) return; last = key; x.clearRect(0, 0, cv.width, cv.height); x.save(); draw(x, cv.width, cv.height, ...a); x.restore(); tex.needsUpdate = true; } };
  g.userData.redraw(0);
  return g;
}
// label = textured plane only (no body)
function label(w, h, draw) {
  const p = panel(w, h, draw); p.remove(p.userData.body); p.userData.face.position.z = 0; return p;
}
function cx(x, s, px, y, sz, color = '#fff', wt = 700, align = 'center') { x.font = `${wt} ${sz}px ${UI}`; x.fillStyle = color; x.textAlign = align; x.textBaseline = 'middle'; x.fillText(s, px, y); }
function edge(x, w, h, r, col, lw = 6) { x.strokeStyle = col; x.lineWidth = lw; x.beginPath(); x.roundRect(lw / 2, lw / 2, w - lw, h - lw, r); x.stroke(); }
function drawCheck(x, px, py, r, p) {
  if (p <= 0) { x.strokeStyle = 'rgba(255,255,255,0.25)'; x.lineWidth = r * 0.14; x.beginPath(); x.arc(px, py, r, 0, TAU); x.stroke(); return; }
  x.fillStyle = '#F97316'; x.beginPath(); x.arc(px, py, r * eback(clamp(p * 1.6)), 0, TAU); x.fill();
  const q = prog(p, 0.3, 1); if (q <= 0) return;
  x.strokeStyle = '#fff'; x.lineWidth = r * 0.24; x.lineCap = 'round'; x.lineJoin = 'round';
  const ax = px - r * 0.42, ay = py + r * 0.02, mx = px - r * 0.1, my = py + r * 0.34, ex = px + r * 0.45, ey = py - r * 0.32;
  x.beginPath(); x.moveTo(ax, ay);
  if (q < 0.4) { const k = q / 0.4; x.lineTo(lerp(ax, mx, k), lerp(ay, my, k)); } else { x.lineTo(mx, my); const k = (q - 0.4) / 0.6; x.lineTo(lerp(mx, ex, k), lerp(my, ey, k)); }
  x.stroke();
}
function avatarC(x, px, py, r, s, a = '#EA580C', b = '#FB923C') {
  const gr = x.createLinearGradient(px - r, py - r, px + r, py + r); gr.addColorStop(0, a); gr.addColorStop(1, b);
  x.fillStyle = gr; x.beginPath(); x.arc(px, py, r, 0, TAU); x.fill(); cx(x, s, px, py + r * 0.05, r * 0.8, '#fff', 900);
}

// ---------- shared FX ----------
const dotTex = (() => { const c = document.createElement('canvas'); c.width = c.height = 64; const x = c.getContext('2d'); const gr = x.createRadialGradient(32, 32, 0, 32, 32, 32); gr.addColorStop(0, 'rgba(255,255,255,1)'); gr.addColorStop(0.35, 'rgba(255,255,255,0.6)'); gr.addColorStop(1, 'rgba(255,255,255,0)'); x.fillStyle = gr; x.fillRect(0, 0, 64, 64); const t = new THREE.CanvasTexture(c); return t; })();

// background dust (always on)
const DUST_N = 520;
const dustGeo = new THREE.BufferGeometry(); dustGeo.setAttribute('position', new THREE.Float32BufferAttribute(new Float32Array(DUST_N * 3), 3));
const dust = new THREE.Points(dustGeo, new THREE.PointsMaterial({ color: 0xffa24a, size: 0.06, map: dotTex, transparent: true, opacity: 0.45, depthWrite: false, blending: THREE.AdditiveBlending }));
scene.add(dust);
function updateDust(t) {
  const p = dustGeo.attributes.position.array;
  for (let i = 0; i < DUST_N; i++) {
    const z = -28 + ((rnd(i * 3 + 2) * 36 + t * (1.2 + rnd(i) * 1.5)) % 36);
    p[i * 3] = (rnd(i * 3) - 0.5) * 22 + Math.sin(t * 0.4 + i) * 0.3;
    p[i * 3 + 1] = (rnd(i * 3 + 1) - 0.5) * 30 + Math.sin(t * 0.3 + i * 0.7) * 0.4 + t * 0.15;
    p[i * 3 + 2] = z;
  }
  dustGeo.attributes.position.needsUpdate = true;
}
// floor grid for depth
const grid = new THREE.GridHelper(80, 80, 0x3a1a08, 0x1a0c05); grid.position.y = -5.4; grid.material.transparent = true; grid.material.opacity = 0.7; scene.add(grid);

// burst particles (reusable pools)
function makeBurst(n, color = 0xffc070, size = 0.14) {
  const geo = new THREE.BufferGeometry(); geo.setAttribute('position', new THREE.Float32BufferAttribute(new Float32Array(n * 3), 3));
  const pts = new THREE.Points(geo, new THREE.PointsMaterial({ color, size, map: dotTex, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending }));
  pts.userData.n = n; pts.frustumCulled = false; return pts;
}
function updateBurst(pts, lt, t0, seed, speed = 9, life = 1.2, grav = -6) {
  const dt = lt - t0, p = pts.geometry.attributes.position.array, n = pts.userData.n;
  pts.visible = dt >= 0 && dt <= life;
  if (!pts.visible) return;
  for (let i = 0; i < n; i++) {
    const th = rnd(seed + i) * TAU, ph = Math.acos(2 * rnd(seed + i * 7) - 1), sp = speed * (0.35 + 0.65 * rnd(seed + i * 13));
    const k = (1 - Math.exp(-dt * 2.4)) / 2.4;
    p[i * 3] = Math.sin(ph) * Math.cos(th) * sp * k;
    p[i * 3 + 1] = Math.sin(ph) * Math.sin(th) * sp * k + 0.5 * grav * dt * dt;
    p[i * 3 + 2] = Math.cos(ph) * sp * k;
  }
  pts.geometry.attributes.position.needsUpdate = true;
  pts.material.opacity = 1 - dt / life;
}
function ring(color = 0xff7a2a) {
  const m = new THREE.Mesh(new THREE.TorusGeometry(1, 0.035, 8, 96), new THREE.MeshBasicMaterial({ color, transparent: true, toneMapped: false }));
  m.material.color.multiplyScalar(1.4); return m;
}
function updateRing(m, lt, t0, maxS = 8, dur = 0.8) {
  const k = prog(lt, t0, t0 + dur); m.visible = k > 0 && k < 1;
  m.scale.setScalar(lerp(0.6, maxS, eo(k))); m.material.opacity = 1 - k;
}

// ---------- scenes ----------
const SCENES = [];
function S(dur, build) { const group = new THREE.Group(); group.scale.setScalar(0.82); group.visible = false; scene.add(group); const s = { dur, group }; s.update = build(group); SCENES.push(s); }
const glitchAt = lt => (lt > 1.25 && lt < 1.33) || (lt > 2.05 && lt < 2.11) || (lt > 2.5 && lt < 2.56);

function buildScenes() {
  // 0 HOOK
  S(3.0, g => {
    const ruko = letters('RUKO!', 2.4, TEXT_HOT, 5.6); ruko.position.y = 2.4; g.add(ruko);
    const sub = letters('SCROLL MAT KARO...', 0.7, TEXT_WHITE, 5.3); sub.position.y = 0.35; g.add(sub);
    const rings = [ring(), ring(0xffc070)]; rings.forEach(r => { r.position.y = 2.4; g.add(r); });
    const burst = makeBurst(260); burst.position.set(0, 2.4, 0.5); g.add(burst);
    // 3D tick dial
    const dial = new THREE.Group(); dial.position.y = -2.15; g.add(dial);
    const ticks = [];
    for (let i = 0; i < 48; i++) { const a = Math.PI / 2 - i / 48 * TAU; const m = new THREE.Mesh(new THREE.BoxGeometry(0.07, 0.32, 0.12), M.darkSide); m.position.set(Math.cos(a) * 1.55, Math.sin(a) * 1.55, 0); m.rotation.z = a - Math.PI / 2; dial.add(m); ticks.push(m); }
    const num = text3d('39', 1.35, TEXT_WHITE); dial.add(num);
    return lt => {
      const slam = eo5(prog(lt, 0, 0.28));
      ruko.userData.items.forEach((m, i) => {
        const b = m.userData.base, gl = glitchAt(lt) ? (rnd(i * 9 + Math.floor(lt * 40)) - 0.5) * 0.9 : 0;
        m.visible = true;
        m.position.set(b.x + gl, b.y + (rnd(i + 3) - 0.5) * (1 - slam) * 2, b.z + (1 - slam) * 22);
        m.rotation.set((1 - slam) * (rnd(i) - 0.5) * 2, (1 - slam) * (rnd(i + 5) - 0.5) * 2, Math.sin(lt * 2 + i) * 0.03);
        m.scale.setScalar(1);
      });
      animLetters(sub, lt, 0.5, 0.025, 0.45);
      updateRing(rings[0], lt, 0.22, 9); updateRing(rings[1], lt, 0.32, 6, 0.9);
      updateBurst(burst, lt, 0.24, 11, 11, 1.4);
      const d = eback(prog(lt, 0.95, 1.4)); dial.scale.setScalar(Math.max(0.001, d)); dial.rotation.y = (1 - d) * 2;
      const sw = eio(prog(lt, 1.05, 2.95));
      ticks.forEach((m, i) => { const on = i / 48 < sw; m.material = on ? M.hot : M.darkSide; m.scale.y = on ? 1.25 : 1; });
      const shake = (1 - prog(lt, 0.2, 0.9)) * 0.35 + (glitchAt(lt) ? 0.25 : 0);
      return { pos: [Math.sin(lt * 71) * shake, 0.2 + Math.cos(lt * 63) * shake, lerp(13.5, 16, eo(prog(lt, 0, 3)))], look: [0, 0.3, 0], flash: 1 - prog(lt, 0.22, 0.6) };
    };
  });

  // 1 LOG KYA KAHENGE
  S(4.0, g => {
    const t = title(g, 'LOG KYA KAHENGE?');
    const data = [['R', '@relative_ji', 'Tumse nahi hoga.', '#5B6CFF', '#9B5BFF'], ['D', '@dost_99', 'Ye sab time waste hai.', '#20B486', '#4FD1A5'], ['S', '@society', 'Log kya kahenge?', '#FF4D7D', '#FF8A5B']];
    const bubbles = data.map((d, i) => {
      const p = panel(6.3, 1.3, (x, w, h, strike, red) => {
        if (red > 0) { x.fillStyle = `rgba(239,68,68,${0.16 * red})`; x.beginPath(); x.roundRect(0, 0, w, h, 44); x.fill(); }
        edge(x, w, h, 44, red > 0 ? `rgba(239,68,68,${0.5 + 0.5 * red})` : 'rgba(255,255,255,0.14)', 5);
        avatarC(x, 150, h / 2, 82, d[0], d[3], d[4]);
        cx(x, d[1], 270, h * 0.32, 50, '#A1A1AA', 600, 'left');
        cx(x, d[2], 270, h * 0.66, 76, '#fff', 700, 'left');
        if (strike > 0) { x.font = `700 76px ${UI}`; const tw = x.measureText(d[2]).width; x.strokeStyle = '#EF4444'; x.lineWidth = 12; x.lineCap = 'round'; x.beginPath(); x.moveTo(262, h * 0.66); x.lineTo(262 + (tw + 20) * strike, h * 0.66); x.stroke(); }
      });
      p.position.y = 2.65 - i * 1.6; g.add(p); return p;
    });
    const stamp = text3d('IGNORE KARO', 1.25, TEXT_HOT); stamp.position.set(0, 0.9, 0); g.add(stamp);
    const burst = makeBurst(200, 0xff8a3a); burst.position.set(0, 0.9, 0.5); g.add(burst);
    const rr = ring(); rr.position.set(0, 0.9, 0); g.add(rr);
    return lt => {
      animLetters(t, lt);
      bubbles.forEach((b, i) => {
        const p = eo5(prog(lt, 0.4 + i * 0.32, 0.95 + i * 0.32)), dir = i % 2 ? 1 : -1;
        const hit = prog(lt, 2.2 + i * 0.12, 2.45 + i * 0.12), fall = prog(lt, 2.85 + i * 0.05, 3.6 + i * 0.05);
        b.visible = p > 0.001;
        b.position.x = dir * (1 - p) * 9 + (hit > 0 && hit < 1 ? Math.sin(lt * 120) * 0.08 : 0);
        b.position.z = (1 - p) * -4 - fall * 6;
        b.position.y = 2.65 - i * 1.6 - fall * fall * 9;
        b.rotation.set(fall * (1.2 + i * 0.4), dir * (1 - p) * 1.1 + Math.sin(lt * 1.2 + i) * 0.06, dir * fall * 0.6);
        b.userData.redraw(Math.round(eo(hit) * 20) / 20, Math.round(hit * 10) / 10);
      });
      const s = prog(lt, 2.95, 3.25); stamp.visible = s > 0;
      stamp.position.z = (1 - eo5(s)) * 14; stamp.rotation.set(0, Math.sin(lt * 2) * 0.12, -0.12 + (1 - eo(s)) * 0.8);
      updateBurst(burst, lt, 3.2, 31, 9, 1.0); updateRing(rr, lt, 3.2, 7);
      return { pos: [Math.sin(lt * 0.5) * 1.6, 0.6, 16 - lt * 0.4], look: [0, 0.8, 0], flash: 0.6 * (1 - prog(lt, 3.2, 3.5)) * (lt > 3.2 ? 1 : 0) };
    };
  });

  // 2 1% DAILY RULE
  S(4.4, g => {
    const t = title(g, '1% DAILY RULE');
    const N = 14, bars = [];
    for (let i = 0; i < N; i++) {
      const mat = M.hot.clone(); const m = new THREE.Mesh(new RoundedBoxGeometry(0.4, 1, 0.4, 3, 0.08), mat);
      m.position.set(-3.1 + i * (6.2 / (N - 1)), 0, 0); g.add(m); bars.push(m);
    }
    const base = new THREE.Mesh(new RoundedBoxGeometry(7.2, 0.14, 1.2, 3, 0.06), M.chrome); base.position.y = -2.75; g.add(base);
    const counterHolder = new THREE.Group(); counterHolder.position.set(0, 3.0, 0.6); g.add(counterHolder);
    const dayLbl = label(3.4, 0.5, (x, w, h, d) => { x.fillStyle = 'rgba(255,255,255,0.08)'; x.beginPath(); x.roundRect(0, 0, w, h, h / 2); x.fill(); cx(x, `DIN ${d} / 365`, w / 2, h / 2 + 3, 58, '#F4F4F5', 700); });
    dayLbl.position.set(0, 1.85, 0.8); g.add(dayLbl);
    const worse = label(2.6, 0.45, x => cx(x, '1% worse = 0.03x', 286, 50, 52, '#A1A1AA', 600));
    worse.position.set(-2.1, -3.25, 0.6); g.add(worse);
    const tag = label(2.2, 0.55, (x, w, h) => { x.fillStyle = '#EA580C'; x.beginPath(); x.roundRect(0, 0, w, h, h / 2); x.fill(); cx(x, '37.8x', w / 2, h / 2 + 3, 82, '#fff', 900); });
    g.add(tag);
    return lt => {
      animLetters(t, lt);
      const cp = eio(prog(lt, 0.45, 2.8));
      bars.forEach((b, i) => {
        const day = 365 * (i + 1) / N, v = Math.pow(1.01, day);
        const appear = clamp((cp * N - i) * 1.5);
        const h = Math.max(0.05, (v / 37.8) * 4.3 * eo(appear) + 0.15);
        b.scale.y = h; b.position.y = -2.68 + h / 2; b.visible = appear > 0;
        b.material.emissiveIntensity = lerp(0.4, 2.8, i / (N - 1));
      });
      const val = Math.pow(1.01, 365 * cp), s = val.toFixed(val < 10 ? 2 : 1) + 'X';
      counterHolder.clear(); const c = text3d(s, 1.45, TEXT_GOLD); counterHolder.add(c);
      const pop = eback(prog(lt, 0.3, 0.7)); counterHolder.scale.setScalar(Math.max(0.001, pop));
      counterHolder.rotation.y = Math.sin(lt * 1.1) * 0.18;
      dayLbl.userData.redraw(Math.round(365 * cp)); dayLbl.scale.setScalar(Math.max(0.001, pop));
      const l = eback(prog(lt, 2.85, 3.25)); tag.visible = worse.visible = l > 0; tag.scale.setScalar(Math.max(0.001, l)); worse.scale.setScalar(Math.max(0.001, l));
      tag.position.set(2.4, -2.68 + 4.45 + 0.55, 0.5);
      const a = lerp(-0.55, 0.45, eio(prog(lt, 0, 4.4)));
      return { pos: [Math.sin(a) * 16, 1.2, Math.cos(a) * 16], look: [0, 0.6, 0] };
    };
  });

  // 3 MOTIVATION vs DISCIPLINE
  S(4.2, g => {
    const t = title(g, 'MOTIVATION VS DISCIPLINE');
    function battery(x0) {
      const b = new THREE.Group(); b.position.set(x0, 0.75, 0);
      b.add(new THREE.Mesh(new RoundedBoxGeometry(2.3, 4.3, 1.5, 4, 0.28), M.glass));
      const cap = new THREE.Mesh(new RoundedBoxGeometry(0.9, 0.3, 0.8, 3, 0.1), M.chrome); cap.position.y = 2.28; b.add(cap);
      const cells = [];
      for (let i = 0; i < 8; i++) { const c = new THREE.Mesh(new RoundedBoxGeometry(1.85, 0.4, 1.05, 3, 0.08), M.darkSide); c.position.y = -1.82 + i * 0.52; b.add(c); cells.push(c); }
      b.userData.cells = cells; g.add(b); return b;
    }
    const mot = battery(-1.75), dis = battery(1.75);
    const cg = new THREE.MeshPhysicalMaterial({ color: 0x22c55e, emissive: 0x22c55e, emissiveIntensity: 1.6, roughness: 0.3 });
    const ca = new THREE.MeshPhysicalMaterial({ color: 0xf59e0b, emissive: 0xf59e0b, emissiveIntensity: 1.8, roughness: 0.3 });
    const flame = new THREE.MeshPhysicalMaterial({ color: 0xffd27a, emissive: 0xffd27a, emissiveIntensity: 3.2, roughness: 0.3 });
    const lbl = (name) => label(3.2, 1.0, (x, w, h, pct, col) => { cx(x, name, w / 2, h * 0.3, 70, '#F4F4F5', 800); cx(x, pct + '%', w / 2, h * 0.74, 96, col, 900); });
    const lm = lbl('MOTIVATION'), ld = lbl('DISCIPLINE'); lm.position.set(-1.75, -2.15, 0.9); ld.position.set(1.75, -2.15, 0.9); g.add(lm, ld);
    const coins = [];
    for (let i = 0; i < 7; i++) {
      const c = panel(0.62, 0.62, (x, w, h, p) => { drawCheck(x, w / 2, h / 2, w * 0.42, p); }, { radius: 0.3, depth: 0.14 });
      c.position.set(-2.7 + i * 0.9, -3.25, 0.4); g.add(c); coins.push(c);
    }
    return lt => {
      animLetters(t, lt);
      [mot, dis].forEach((b, k) => { const p = eo5(prog(lt, 0.35 + k * 0.25, 0.9 + k * 0.25)); b.scale.setScalar(Math.max(0.001, p)); b.rotation.y = (1 - p) * (k ? -2 : 2) + Math.sin(lt * 0.9 + k) * 0.25; });
      const lvl = 1 - 0.88 * eio(prog(lt, 0.9, 2.6)), lit = lvl * 8;
      const col = lvl < 0.35 ? M.red : lvl < 0.65 ? ca : cg;
      mot.userData.cells.forEach((c, i) => { const on = i < Math.ceil(lit - 0.01); c.material = on ? col : M.darkSide; c.scale.x = on && i === Math.ceil(lit) - 1 && lt > 1 ? 0.92 + 0.08 * Math.abs(Math.sin(lt * 18)) : 1; });
      const sweep = (lt * 6) % 10;
      dis.userData.cells.forEach((c, i) => { c.material = Math.abs(sweep - i) < 0.8 ? flame : M.hot; });
      const pct = Math.round(lvl * 100);
      lm.userData.redraw(pct, lvl < 0.35 ? '#EF4444' : lvl < 0.65 ? '#F59E0B' : '#22C55E'); ld.userData.redraw(100, '#FB923C');
      const lp = eo(prog(lt, 0.8, 1.2)); lm.scale.setScalar(Math.max(0.001, lp)); ld.scale.setScalar(Math.max(0.001, lp));
      coins.forEach((c, i) => { const p = prog(lt, 1.9 + i * 0.17, 2.3 + i * 0.17), a = eo(prog(lt, 1.5 + i * 0.05, 1.9 + i * 0.05)); c.scale.setScalar(Math.max(0.001, a)); c.rotation.y = (1 - eo(p)) * Math.PI * 2 * (p > 0 ? 1 : 0); c.userData.redraw(Math.round(p * 20) / 20); });
      return { pos: [Math.sin(lt * 0.35 - 0.6) * 4, 1.4, 15.5], look: [0, 0.4, 0] };
    };
  });

  // 4 FAIL = SEEKHNA (3D stairs + trophy)
  S(4.2, g => {
    const t = title(g, 'FAIL HONA = SEEKHNA');
    const names = ['FAIL', 'SEEKHO', 'PHIR TRY', 'JEET'], steps = [];
    names.forEach((n, i) => {
      const h = 1.0 + i * 0.95, last = i === 3;
      const m = new THREE.Mesh(new RoundedBoxGeometry(1.55, h, 1.8, 4, 0.1), last ? M.goldHot : M.dark);
      m.position.set(-2.55 + i * 1.7, -3.2 + h / 2, 0); g.add(m);
      const l = label(1.5, 0.5, x => cx(x, n, 165, 55, last ? 84 : 66, last ? '#fff' : '#F4F4F5', 900));
      l.position.set(m.position.x, -3.2 + h - 0.42, 0.92); g.add(l);
      steps.push({ m, l, top: -3.2 + h, h });
    });
    const orb = new THREE.Mesh(new THREE.SphereGeometry(0.22, 32, 16), new THREE.MeshBasicMaterial({ color: new THREE.Color(4, 3, 2), toneMapped: false })); g.add(orb);
    const trail = [...Array(6)].map((_, k) => { const s = new THREE.Mesh(new THREE.SphereGeometry(0.2 - k * 0.025, 16, 8), new THREE.MeshBasicMaterial({ color: new THREE.Color(1.6, 0.8, 0.3), transparent: true, opacity: 0.4 - k * 0.06, toneMapped: false })); g.add(s); return s; });
    // trophy
    const trophy = new THREE.Group();
    const prof = [[0, 0], [0.55, 0], [0.55, 0.12], [0.2, 0.2], [0.12, 0.45], [0.12, 0.6], [0.6, 0.85], [0.68, 1.5], [0.62, 1.5], [0.55, 0.92], [0, 0.82]].map(p => new THREE.Vector2(p[0], p[1]));
    trophy.add(new THREE.Mesh(new THREE.LatheGeometry(prof, 48), M.gold));
    [-1, 1].forEach(s => { const h = new THREE.Mesh(new THREE.TorusGeometry(0.28, 0.06, 12, 32, Math.PI), M.gold); h.position.set(s * 0.68, 1.18, 0); h.rotation.z = s > 0 ? -Math.PI / 2 : Math.PI / 2; trophy.add(h); });
    const star = new THREE.Mesh(new THREE.OctahedronGeometry(0.2), M.goldHot); star.position.y = 1.85; trophy.add(star);
    trophy.position.set(steps[3].m.position.x, steps[3].top + 0.05, 0); g.add(trophy);
    // confetti
    const CN = 90, conf = new THREE.InstancedMesh(new THREE.PlaneGeometry(0.14, 0.08), new THREE.MeshBasicMaterial({ side: THREE.DoubleSide, toneMapped: false }), CN);
    const cols = [0xffc23d, 0xff6a13, 0xff2e63, 0xffffff, 0xff9c1f].map(c => new THREE.Color(c).multiplyScalar(1.6));
    for (let i = 0; i < CN; i++) conf.setColorAt(i, cols[i % cols.length]); g.add(conf);
    const dm = new THREE.Object3D(); const burst = makeBurst(160, 0xffd27a); burst.position.copy(trophy.position).add(new THREE.Vector3(0, 1, 0)); g.add(burst);
    const land = i => new THREE.Vector3(steps[i].m.position.x, steps[i].top + 0.24, 0);
    return lt => {
      animLetters(t, lt);
      steps.forEach((s, i) => { const p = eo5(prog(lt, 0.3 + i * 0.22, 0.85 + i * 0.22)); s.m.scale.y = Math.max(0.001, p); s.m.position.y = -3.2 + s.h * p / 2; s.l.visible = p > 0.95; });
      const jt = prog(lt, 1.4, 3.0) * 3, i = Math.min(2, Math.floor(jt)), f = clamp(jt - i);
      const posAt = tt => { const jj = prog(tt, 1.4, 3.0) * 3, ii = Math.min(2, Math.floor(jj)), ff = clamp(jj - ii); const v = land(ii).lerp(land(ii + 1), eio(ff)); v.y += Math.sin(Math.PI * ff) * 1.2; return v; };
      orb.visible = lt > 1.25; orb.position.copy(posAt(lt));
      trail.forEach((s, k) => { s.visible = orb.visible; s.position.copy(posAt(lt - (k + 1) * 0.03)); });
      const b = prog(lt, 3.0, 3.5); trophy.visible = b > 0; trophy.scale.setScalar(Math.max(0.001, eback(b))); trophy.rotation.y = lt * 1.6;
      updateBurst(burst, lt, 3.0, 51, 8, 1.1);
      const dt = lt - 3.0; conf.visible = dt > 0;
      for (let k = 0; k < CN; k++) {
        const a = -Math.PI / 2 + (rnd(k) - 0.5) * 2.6, sp = 5 + rnd(k * 5) * 7, dk = (1 - Math.exp(-dt * 2)) / 2;
        dm.position.set(trophy.position.x + Math.cos(a) * sp * dk * 0.6 + Math.sin(dt * 4 + k) * 0.2, trophy.position.y + 1.4 - Math.sin(a) * sp * dk - 2.2 * dt * dt, (rnd(k * 3) - 0.5) * 3 * dk);
        dm.rotation.set(dt * 6 + k, dt * 4 + k * 2, 0); dm.scale.setScalar(dt > 0 ? 1 : 0.0001); dm.updateMatrix(); conf.setMatrixAt(k, dm.matrix);
      }
      conf.instanceMatrix.needsUpdate = true;
      const a = lerp(0.7, 0.15, eio(prog(lt, 0, 4.2)));
      return { pos: [Math.sin(a) * 15.5, 2.2 - lt * 0.2, Math.cos(a) * 15.5], look: [0.2, 0.2, 0] };
    };
  });

  // 5 COMPARISON
  S(4.2, g => {
    const t = title(g, 'COMPARISON BAND KARO');
    function book(x0, who, ch, hot) {
      const b = new THREE.Group(); b.position.set(x0, 1.35, 0);
      const pages = new THREE.Mesh(new RoundedBoxGeometry(2.3, 3.0, 0.5, 3, 0.05), M.white); pages.position.set(0.06, 0, -0.04); b.add(pages);
      const cover = panel(2.45, 3.15, (x, w, h) => {
        const gr = x.createLinearGradient(0, 0, w, h); gr.addColorStop(0, hot ? '#EA580C' : '#3F3F46'); gr.addColorStop(1, hot ? '#9A3412' : '#18181B');
        x.fillStyle = gr; x.beginPath(); x.roundRect(0, 0, w, h, 30); x.fill(); x.fillStyle = 'rgba(0,0,0,0.25)'; x.fillRect(0, 0, 40, h);
        cx(x, who, w / 2, h * 0.3, 64, 'rgba(255,255,255,0.85)', 600); cx(x, 'CHAPTER', w / 2, h * 0.5, 74, '#fff', 800); cx(x, ch, w / 2, h * 0.7, 190, '#fff', 900);
      }, { depth: 0.12, radius: 0.08, mat: hot ? M.hotSide : M.darkSide });
      cover.position.z = 0.28; b.add(cover); g.add(b); return b;
    }
    const b1 = book(-1.75, 'TUMHARA', '1', true), b2 = book(1.75, 'UNKA', '20', false);
    const vs = text3d('VS', 0.9, TEXT_GOLD); vs.position.set(0, 1.35, 1.2); g.add(vs);
    const X = new THREE.Group(); [1, -1].forEach(s => { const m = new THREE.Mesh(new RoundedBoxGeometry(2.6, 0.32, 0.32, 3, 0.1), M.red); m.rotation.z = s * Math.PI / 4; X.add(m); }); X.position.set(0, 1.35, 1.6); g.add(X);
    const kal = text3d('KAL KA TUM', 0.5, TEXT_CHROME), aaj = text3d('AAJ KA TUM', 0.62, TEXT_GOLD);
    kal.position.set(-2.15, -1.95, 0); aaj.position.set(2.0, -1.95, 0); g.add(kal, aaj);
    const arrow = new THREE.Group();
    const shaft = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, 0.7, 16), M.hot); shaft.rotation.z = Math.PI / 2; arrow.add(shaft);
    const head = new THREE.Mesh(new THREE.ConeGeometry(0.17, 0.35, 24), M.hot); head.rotation.z = -Math.PI / 2; head.position.x = 0.5; arrow.add(head);
    arrow.position.set(-0.05, -1.95, 0.2); arrow.scale.setScalar(0.9); g.add(arrow);
    const burst = makeBurst(120, 0xff5050); burst.position.set(0, 1.35, 1.6); g.add(burst);
    return lt => {
      animLetters(t, lt);
      [b1, b2].forEach((b, k) => { const p = eo5(prog(lt, 0.35 + k * 0.3, 0.95 + k * 0.3)); b.visible = p > 0; b.position.y = 1.35 + (1 - p) * -6; b.rotation.set((1 - p) * 1.2, (k ? -1 : 1) * (0.35 + (1 - p) * 2) + Math.sin(lt * 0.8 + k) * 0.08, 0); });
      const v = eback(prog(lt, 1.3, 1.7)); vs.visible = v > 0 && lt < 2.25; vs.scale.setScalar(Math.max(0.001, v)); vs.rotation.y = lt * 1.5;
      const xs = prog(lt, 2.2, 2.45); X.visible = xs > 0; X.scale.setScalar(Math.max(0.001, lerp(3, 1, eo5(xs)))); X.position.z = 1.6 + (1 - eo5(xs)) * 6; X.rotation.y = Math.sin(lt * 2) * 0.2;
      updateBurst(burst, lt, 2.45, 71, 7, 0.9);
      const k1 = eo5(prog(lt, 2.5, 2.9)), k2 = eback(prog(lt, 2.8, 3.25)), ka = eo(prog(lt, 2.7, 3.0));
      kal.visible = k1 > 0; kal.position.x = -2.15 - (1 - k1) * 6; aaj.visible = k2 > 0; aaj.scale.setScalar(Math.max(0.001, k2)); aaj.rotation.y = Math.sin(lt * 1.6) * 0.2;
      arrow.visible = ka > 0; arrow.scale.set(Math.max(0.001, ka) * 0.9, 0.9, 0.9); arrow.position.x = -0.05 + Math.sin(lt * 5) * 0.06;
      return { pos: [Math.sin(lt * 0.4) * 2, 0.8, 15 + Math.cos(lt * 0.5) * 0.6], look: [0, 0.3, 0], flash: lt > 2.45 ? 0.45 * (1 - prog(lt, 2.45, 2.7)) : 0 };
    };
  });

  // 6 AAJ SE SHURU KARO
  S(4.2, g => {
    const t = title(g, 'AAJ SE SHURU KARO');
    const kal = letters('KAL', 2.0, TEXT_CHROME, 5); kal.position.y = 2.1; g.add(kal);
    const aaj = text3d('AAJ', 2.3, TEXT_GOLD); aaj.position.y = 2.1; g.add(aaj);
    const shards = new THREE.InstancedMesh(new THREE.TetrahedronGeometry(0.16), M.chrome, 70); g.add(shards);
    const burst = makeBurst(240, 0xffd27a); burst.position.set(0, 2.1, 0.5); g.add(burst);
    const rg = ring(0xffc070); rg.position.set(0, 2.1, 0); g.add(rg);
    const steps = ['Ek goal likho', 'Phone side mein rakho', 'Pehla step aaj lo'].map((s, i) => {
      const p = panel(6.3, 1.0, (x, w, h, done) => {
        edge(x, w, h, 40, done > 0 ? `rgba(249,115,22,${0.35 + 0.65 * done})` : 'rgba(255,255,255,0.14)', 6);
        x.fillStyle = '#EA580C'; x.beginPath(); x.arc(115, h / 2, 62, 0, TAU); x.fill(); cx(x, String(i + 1), 115, h / 2 + 4, 76, '#fff', 900);
        cx(x, s, 225, h / 2 + 3, 78, '#fff', 700, 'left'); drawCheck(x, w - 120, h / 2, 62, done);
      });
      p.position.y = -0.15 - i * 1.2; g.add(p); return p;
    });
    const dm = new THREE.Object3D();
    return lt => {
      animLetters(t, lt);
      const dt = lt - 0.95;
      kal.userData.items.forEach((m, i) => {
        const b = m.userData.base, a = eo5(prog(lt, 0.25, 0.6)), sh = prog(lt, 0.55, 0.95) * 0.12;
        if (dt < 0) { m.visible = a > 0; m.position.set(b.x + Math.sin(lt * 120 + i) * sh, b.y, b.z + (1 - a) * 6); m.rotation.set(0, (1 - a) * 1.5, 0); m.scale.setScalar(1); }
        else { m.visible = dt < 0.9; m.position.set(b.x * (1 + dt * 4) + (i - 1) * dt * 5, b.y + dt * 3 - 9 * dt * dt, b.z + dt * 7); m.rotation.set(dt * (4 + i), dt * (3 - i * 2), dt * 5); m.scale.setScalar(Math.max(0.001, 1 - dt)); }
      });
      shards.visible = dt > 0 && dt < 1.2;
      for (let k = 0; k < 70; k++) { const th = rnd(k) * TAU, sp = 4 + rnd(k * 3) * 8; dm.position.set(Math.cos(th) * sp * dt, 2.1 + Math.sin(th) * sp * dt * 0.7 - 6 * dt * dt, rnd(k * 7) * 6 * dt); dm.rotation.set(dt * 9 + k, dt * 7, k); dm.scale.setScalar(Math.max(0.001, 1 - dt / 1.2)); dm.updateMatrix(); shards.setMatrixAt(k, dm.matrix); }
      shards.instanceMatrix.needsUpdate = true;
      const k2 = prog(lt, 0.95, 1.25); aaj.visible = k2 > 0; aaj.scale.setScalar(Math.max(0.001, lerp(2.2, 1, eo5(k2)))); aaj.position.z = (1 - eo5(k2)) * 4; aaj.rotation.y = Math.sin(lt * 1.3) * 0.25;
      updateBurst(burst, lt, 0.98, 91, 11, 1.2); updateRing(rg, lt, 0.98, 8);
      steps.forEach((p, i) => { const a = eo5(prog(lt, 1.4 + i * 0.22, 1.9 + i * 0.22)), d = prog(lt, 2.3 + i * 0.35, 2.65 + i * 0.35); p.visible = a > 0; p.position.x = (1 - a) * -9; p.rotation.y = (1 - a) * -1.2 + Math.sin(lt + i) * 0.04; p.userData.redraw(Math.round(d * 20) / 20); });
      return { pos: [Math.sin(lt * 0.45 - 0.5) * 2.5, 1.0, 15.5 - lt * 0.3], look: [0, 0.5, 0], flash: dt > 0 ? 0.7 * (1 - prog(dt, 0, 0.3)) : 0 };
    };
  });

  // 7 QUOTE (synced to voice)
  S(4.0, g => {
    const head = label(4.2, 0.5, (x, w, h) => { x.letterSpacing = '22px'; cx(x, 'YAAD RAKHNA', w / 2 + 11, h / 2 + 3, 64, '#FB923C', 800); });
    head.position.set(0, 4.3, 0); g.add(head);
    const lines = [['SAPNE', 'WOH', '*NAHI'], ['JO', '*NEEND', 'MEIN', 'AAYEIN,'], ['SAPNE', 'WOH', 'HAIN'], ['JO', '*NEEND', '*NA', '*AANE', '*DE.']];
    const flat = lines.flat(), wts = flat.map(w => w.length + 2), tot = wts.reduce((a, b) => a + b, 0);
    let acc = 0; const times = flat.map((w, i) => { const t0 = 0.15 + acc / tot * 3.0; acc += wts[i]; return t0; });
    const words = []; let wi = 0;
    lines.forEach((ln, li) => {
      const size = 0.98, gap = advance(' ', size) * 1.2;
      const ms = ln.map(w => { const hl = w.startsWith('*'); const s = w.replace('*', ''); return { m: text3d(s, size, hl ? TEXT_GOLD : TEXT_WHITE), wdt: textGeo(s, size).userData.w }; });
      const total = ms.reduce((a, b) => a + b.wdt, 0) + gap * (ms.length - 1), sc = Math.min(1, 6.9 / total);
      let x = -total / 2;
      ms.forEach(({ m, wdt }) => { m.position.set((x + wdt / 2) * sc, 2.9 - li * 1.35 - (li > 1 ? 0.25 : 0), 0); m.scale.setScalar(sc); m.userData.base = m.position.clone(); m.userData.sc = sc; m.userData.t0 = times[wi++]; g.add(m); words.push(m); x += wdt + gap; });
    });
    const attr = label(5.2, 0.55, (x, w, h) => cx(x, '— Dr. A.P.J. Abdul Kalam', w / 2, h / 2, 74, '#E4E4E7', 600));
    attr.position.set(0, -2.75, 0); g.add(attr);
    const halo = new THREE.Mesh(new THREE.TorusGeometry(4.6, 0.025, 8, 160), new THREE.MeshBasicMaterial({ color: new THREE.Color(2.2, 1.2, 0.4), toneMapped: false, transparent: true, opacity: 0.6 }));
    halo.position.set(0, 0.8, -3); g.add(halo);
    return lt => {
      head.scale.setScalar(Math.max(0.001, eo(prog(lt, 0, 0.4))));
      words.forEach(m => { const p = eo5(prog(lt, m.userData.t0, m.userData.t0 + 0.35)), b = m.userData.base; m.visible = p > 0; m.position.set(b.x, b.y - (1 - p) * 0.4, b.z + (1 - p) * 4); m.rotation.x = (1 - p) * -1.2; m.scale.setScalar(m.userData.sc * lerp(0.6, 1, p)); });
      const a = eo(prog(lt, 2.7, 3.1)); attr.visible = a > 0; attr.position.z = (1 - a) * 2;
      halo.rotation.set(1.2 + Math.sin(lt * 0.3) * 0.1, lt * 0.15, 0); halo.scale.setScalar(lerp(0.7, 1, eo(prog(lt, 0, 1))));
      return { pos: [Math.sin(lt * 0.25) * 1.2, 0.9, lerp(18, 14.5, eio(prog(lt, 0, 4)))], look: [0, 0.6, 0], bars: eo(prog(lt, 0, 0.4)) * (1 - eo(prog(lt, 3.7, 4.0))) };
    };
  });

  // 8 CTA
  S(4.6, g => {
    const t = title(g, 'YE VIDEO TUMHARE LIYE THA?');
    const prof = panel(6.4, 1.95, (x, w, h, st) => {
      edge(x, w, h, 50, 'rgba(249,115,22,0.85)', 7);
      avatarC(x, 220, 200, 138, BRAND.initials); x.strokeStyle = '#FDBA74'; x.lineWidth = 10; x.beginPath(); x.arc(220, 200, 156, 0, TAU); x.stroke();
      cx(x, BRAND.handle.slice(1), 420, 150, 84, '#fff', 800, 'left'); cx(x, 'Daily Motivation | Mindset | Growth', 420, 250, 54, '#A1A1AA', 600, 'left');
      const bw = 600, bh = 120, bx = w / 2 - bw / 2 + 120, by = 315;
      if (st >= 1) { x.fillStyle = 'rgba(255,255,255,0.1)'; x.beginPath(); x.roundRect(bx, by, bw, bh, 60); x.fill(); x.strokeStyle = 'rgba(255,255,255,0.35)'; x.lineWidth = 4; x.stroke(); drawCheck(x, bx + 110, by + bh / 2, 32, st - 1); cx(x, 'Following', bx + bw / 2 + 40, by + bh / 2 + 3, 64, '#fff', 700); }
      else { const gr = x.createLinearGradient(bx, 0, bx + bw, 0); gr.addColorStop(0, '#EA580C'); gr.addColorStop(1, '#F97316'); x.fillStyle = gr; x.beginPath(); x.roundRect(bx, by, bw, bh, 60); x.fill(); cx(x, 'Follow', bx + bw / 2, by + bh / 2 + 3, 70, '#fff', 900); }
    });
    prof.position.y = 2.55; g.add(prof);
    const com = panel(6.4, 1.35, (x, w, h, n, cur) => {
      edge(x, w, h, 44, 'rgba(255,255,255,0.14)', 5);
      cx(x, 'Comments', 60, 60, 50, '#A1A1AA', 600, 'left'); avatarC(x, 130, 185, 66, 'U', '#5B6CFF', '#9B5BFF');
      cx(x, '@you', 230, 150, 46, '#A1A1AA', 600, 'left'); cx(x, 'YES'.slice(0, n) + (cur ? '|' : ''), 230, 215, 96, '#FDBA74', 900, 'left');
    });
    com.position.y = 0.6; g.add(com);
    const mkShape = pts => { const s = new THREE.Shape(); s.moveTo(...pts[0]); pts.slice(1).forEach(p => p.length === 6 ? s.bezierCurveTo(...p) : s.lineTo(...p)); return s; };
    const heart = mkShape([[0, -0.55], [-0.15, -0.42, -0.95, -0.02, -0.95, 0.42], [-0.95, 0.86, -0.42, 1.0, 0, 0.62], [0.42, 1.0, 0.95, 0.86, 0.95, 0.42], [0.95, -0.02, 0.15, -0.42, 0, -0.55]]);
    const plane = mkShape([[-0.85, 0.05], [0.9, 0.75], [0.25, -0.85], [0.02, -0.12]]);
    const mark = mkShape([[-0.55, 0.85], [0.55, 0.85], [0.55, -0.85], [0, -0.42], [-0.55, -0.85]]);
    const icons = [heart, plane, mark].map((sh, i) => {
      const geo = new THREE.ExtrudeGeometry(sh, { depth: 0.3, bevelEnabled: true, bevelThickness: 0.08, bevelSize: 0.06, bevelSegments: 4, curveSegments: 18 }); geo.center();
      const m = new THREE.Mesh(geo, i === 0 ? M.red : M.hot); m.scale.setScalar(0.62); m.position.set(-2.3 + i * 2.3, -1.65, 0.3); g.add(m);
      const l = label(1.6, 0.45, x => cx(x, ['Like', 'Share', 'Save'][i], 176, 52, 58, '#F4F4F5', 700)); l.position.set(m.position.x, -2.65, 0.3); g.add(l);
      return { m, l };
    });
    const hearts = [...Array(8)].map((_, k) => { const geo = new THREE.ExtrudeGeometry(heart, { depth: 0.15, bevelEnabled: false, curveSegments: 10 }); geo.center(); const m = new THREE.Mesh(geo, M.red); m.scale.setScalar(0.22); g.add(m); return m; });
    const tap = ring(0xffffff); g.add(tap);
    return lt => {
      animLetters(t, lt, 0, 0.022);
      const p = eo5(prog(lt, 0.3, 0.8)); prof.scale.setScalar(Math.max(0.001, p)); prof.rotation.set((1 - p) * -1, Math.sin(lt * 0.9) * 0.08, 0);
      prof.userData.redraw(lt > 1.35 ? 1 + Math.round(prog(lt, 1.35, 1.65) * 20) / 20 : 0);
      prof.position.z = lt > 1.22 && lt < 1.42 ? -0.25 : 0;
      tap.position.set(1.0, 1.75, 0.4); updateRing(tap, lt, 1.25, 1.4, 0.5); tap.rotation.set(0, 0, 0);
      const c = eo5(prog(lt, 1.7, 2.15)); com.scale.setScalar(Math.max(0.001, c)); com.rotation.y = (1 - c) * 1.2 + Math.sin(lt * 0.9 + 1) * 0.06;
      com.userData.redraw(Math.floor(prog(lt, 2.1, 2.55) * 3 + 0.001), lt < 2.65 && Math.floor(lt * 4) % 2 === 1);
      hearts.forEach((h, k) => { const dt = lt - 2.8 - k * 0.08; h.visible = dt > 0 && dt < 1.4; h.position.set(2.5 + Math.sin(dt * 5 + k) * 0.3 + (rnd(k) - 0.5) * 0.8, 0.6 + dt * 2.4, 0.6 + rnd(k * 3)); h.rotation.y = dt * 4; h.scale.setScalar(0.18 + rnd(k * 5) * 0.12); });
      icons.forEach(({ m, l }, i) => { const a = eback(prog(lt, 3.0 + i * 0.2, 3.45 + i * 0.2)); m.visible = l.visible = a > 0; m.scale.setScalar(Math.max(0.001, a) * 0.62); m.rotation.y = (1 - clamp(a)) * 6 + Math.sin(lt * 2 + i) * 0.35; });
      return { pos: [Math.sin(lt * 0.4) * 1.5, 0.9, 15.6 - lt * 0.2], look: [0, 0.4, 0] };
    };
  });

  // 9 END CARD
  S(2.2, g => {
    const coin = new THREE.Group(); coin.position.y = 2.0; g.add(coin);
    const disc = new THREE.Mesh(new THREE.CylinderGeometry(1.9, 1.9, 0.4, 96), M.gold); disc.rotation.x = Math.PI / 2; coin.add(disc);
    const rimT = new THREE.Mesh(new THREE.TorusGeometry(1.9, 0.12, 16, 96), M.goldHot); coin.add(rimT);
    const kc1 = text3d('KC', 1.5, TEXT_HOT); kc1.position.z = 0.28; coin.add(kc1);
    const kc2 = text3d('KC', 1.5, TEXT_HOT); kc2.position.z = -0.28; kc2.rotation.y = Math.PI; coin.add(kc2);
    const n1 = text3d(BRAND.first, 1.05, TEXT_WHITE), n2 = text3d(BRAND.last, 1.05, TEXT_GOLD);
    const w1 = textGeo(BRAND.first, 1.05).userData.w, w2 = textGeo(BRAND.last, 1.05).userData.w, gap = 0.35, tot = w1 + w2 + gap;
    const name = new THREE.Group(); n1.position.x = -tot / 2 + w1 / 2; n2.position.x = tot / 2 - w2 / 2; name.add(n1, n2); name.scale.setScalar(Math.min(1, 6.8 / tot)); name.position.y = -0.95; g.add(name);
    const handle = label(5, 0.5, (x, w, h) => cx(x, BRAND.handle, w / 2, h / 2, 72, '#A1A1AA', 600)); handle.position.y = -1.85; g.add(handle);
    const btn = panel(5.6, 0.85, (x, w, h) => cx(x, 'Follow for Daily Motivation', w / 2, h / 2 + 4, 82, '#fff', 800), { mat: M.hot, radius: 0.42, depth: 0.3 });
    btn.position.y = -3.0; g.add(btn);
    const burst = makeBurst(200, 0xffc070); burst.position.set(0, 2.0, 0); g.add(burst);
    return lt => {
      const p = eback(prog(lt, 0.05, 0.55)); coin.scale.setScalar(Math.max(0.001, p)); coin.rotation.y = (1 - eo(prog(lt, 0, 1.2))) * TAU * 1.5 + Math.sin(lt * 1.4) * 0.3;
      updateBurst(burst, lt, 0.2, 121, 9, 1.2);
      const a = eo5(prog(lt, 0.3, 0.75)); name.visible = a > 0; name.position.z = (1 - a) * 5; name.rotation.x = (1 - a) * -1;
      handle.visible = lt > 0.55; handle.scale.setScalar(Math.max(0.001, eo(prog(lt, 0.55, 0.85))));
      const b = eback(prog(lt, 0.6, 1.0)); btn.scale.setScalar(Math.max(0.001, b));
      return { pos: [0, 0.6, lerp(17, 15, eo(prog(lt, 0, 2.2)))], look: [0, 0.3, 0], fadeOut: prog(lt, 1.75, 2.2) };
    };
  });
}

// ---------- captions (voice-synced karaoke, 2D overlay) ----------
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
const KEYWORDS = new Set(['ruko', '37', 'yes', 'discipline', 'aaj', '1%', 'failure', 'behtar', 'motivation', 'follow', 'seedhi', 'haar', 'better', 'kaam', 'step']);
const SUBS = [];
VO.forEach(([s, d, text]) => {
  const words = text.split(' ');
  const wts = words.map(w => w.replace(/[^\w%]/g, '').length + 2 + (/[,.?!]$/.test(w) ? 3 : 0));
  const tot = wts.reduce((a, b) => a + b, 0); let t = s;
  const ws = words.map((w, i) => { const dd = d * wts[i] / tot; const ob = { w: w.toUpperCase(), key: KEYWORDS.has(w.toLowerCase().replace(/[^\w%]/g, '')), t0: t, t1: t + dd }; t += dd; return ob; });
  let cur = [];
  ws.forEach((ob, i) => { cur.push(ob); const len = cur.map(c => c.w).join(' ').length; if (/[,.?!]$/.test(ob.w) || cur.length >= 3 || len > 15 || i === ws.length - 1) { SUBS.push(cur); cur = []; } });
});
SUBS.forEach((grp, i) => { const next = SUBS[i + 1], last = grp[grp.length - 1].t1 + 0.35; grp.end = next ? Math.min(next[0].t0, last) : last; });

function subtitles(t) {
  const grp = SUBS.find(gp => t >= gp[0].t0 && t < gp.end); if (!grp) return;
  const p = eback(prog(t, grp[0].t0, grp[0].t0 + 0.16)), fade = 1 - prog(t, grp.end - 0.06, grp.end);
  const sz = 80; o.font = `900 ${sz}px ${UI}`;
  const space = o.measureText(' ').width + 34, widths = grp.map(w => o.measureText(w.w).width);
  const total = widths.reduce((a, b) => a + b, 0) + space * (grp.length - 1), k = total > 940 ? 940 / total : 1;
  o.save(); o.globalAlpha = fade; o.translate(W / 2, 1585); o.scale(p * k, p * k);
  o.textAlign = 'center'; o.textBaseline = 'middle'; o.lineJoin = 'round';
  let x = -total / 2;
  grp.forEach((w, i) => {
    const c = x + widths[i] / 2, active = t >= w.t0 && t < w.t1;
    o.save(); o.translate(c, 0);
    if (active) {
      const ap = eback(prog(t, w.t0, w.t0 + 0.12)); o.scale(1 + 0.1 * ap, 1 + 0.1 * ap); o.rotate(-0.025);
      const bw = widths[i] + 34, bh = sz * 1.22, gr = o.createLinearGradient(-bw / 2, 0, bw / 2, 0); gr.addColorStop(0, '#EA580C'); gr.addColorStop(1, '#F97316');
      o.fillStyle = gr; o.shadowColor = 'rgba(249,115,22,0.6)'; o.shadowBlur = 22; o.beginPath(); o.roundRect(-bw / 2, -bh / 2, bw, bh, 18); o.fill(); o.shadowBlur = 0;
      o.fillStyle = '#fff'; o.fillText(w.w, 0, 4);
    } else {
      o.strokeStyle = 'rgba(0,0,0,0.95)'; o.lineWidth = 14; o.strokeText(w.w, 0, 4);
      o.fillStyle = w.key ? '#FDBA74' : '#FFFFFF'; o.fillText(w.w, 0, 4);
    }
    o.restore(); x += widths[i] + space;
  });
  o.restore();
}

// ---------- timeline ----------
let TOTAL = 0;
function render(t, frame = 0) {
  t = clamp(t, 0, TOTAL - 1e-4);
  let si = SCENES.findIndex(s => t >= s.start && t < s.start + s.dur); if (si < 0) si = SCENES.length - 1;
  const s = SCENES[si], lt = t - s.start;
  SCENES.forEach((x, i) => { x.group.visible = i === si; });
  updateDust(t); grid.position.z = (t * 1.5) % 1;
  const cam = s.update(lt) || {};
  camera.position.set(...cam.pos); camera.lookAt(...cam.look);
  // cut transition: quick push-in at scene start
  const fin = si === 0 ? 1 : eo(prog(lt, 0, 0.35));
  camera.position.z += (1 - fin) * 3.5; camera.updateMatrixWorld();
  warm.intensity = 6 + 14 * (cam.flash || 0);
  bloom.strength = 0.38 + 0.35 * (cam.flash || 0);
  composer.render();
  // 2D composite
  o.globalAlpha = 1; o.drawImage(glCanvas, 0, 0);
  const fadeIn = si === 0 ? 1 : prog(lt, 0, 0.16), fadeOut = si === SCENES.length - 1 ? 1 - (cam.fadeOut || 0) : 1 - prog(lt, s.dur - 0.12, s.dur);
  const blk = 1 - Math.min(fadeIn, fadeOut);
  if (blk > 0) { o.fillStyle = `rgba(0,0,0,${blk})`; o.fillRect(0, 0, W, H); }
  if (cam.bars) { o.fillStyle = '#000'; o.fillRect(0, 0, W, 150 * cam.bars); o.fillRect(0, H - 150 * cam.bars, W, 150 * cam.bars); }
  if (cam.flash > 0) { o.fillStyle = `rgba(255,170,100,${0.18 * cam.flash})`; o.fillRect(0, 0, W, H); }
  subtitles(t);
  // progress bar
  const pw = W * t / TOTAL, gr = o.createLinearGradient(0, 0, W, 0); gr.addColorStop(0, '#EA580C'); gr.addColorStop(1, '#FDBA74');
  o.fillStyle = gr; o.fillRect(0, 0, pw, 10);
}

async function renderVideo(opts = {}) {
  const N = Math.round(TOTAL * FPS), chunks = []; let desc = null, err = null;
  const enc = new VideoEncoder({
    output: (chunk, meta) => { if (meta && meta.decoderConfig && meta.decoderConfig.description && !desc) desc = new Uint8Array(meta.decoderConfig.description); const b = new Uint8Array(chunk.byteLength); chunk.copyTo(b); chunks.push({ b, key: chunk.type === 'key', ts: chunk.timestamp }); },
    error: e => { err = e; },
  });
  enc.configure({ codec: 'avc1.640028', width: W, height: H, bitrate: opts.bitrate || 12_000_000, framerate: FPS, avc: { format: 'avc' }, latencyMode: 'quality' });
  const t0 = performance.now(), from = opts.from || 0, to = opts.to ?? N;
  for (let i = from; i < to; i++) {
    if (err) throw err;
    render(i / FPS, i);
    const fr = new VideoFrame(out, { timestamp: Math.round(i * 1e6 / FPS), duration: Math.round(1e6 / FPS) });
    enc.encode(fr, { keyFrame: i % 60 === 0 || i === from }); fr.close();
    while (enc.encodeQueueSize > 4) await new Promise(r => setTimeout(r, 2));
    if (opts.onProgress && i % 30 === 0) opts.onProgress(i, N, performance.now() - t0);
  }
  await enc.flush(); enc.close(); if (err) throw err;
  let bin = ''; desc.forEach(v => { bin += String.fromCharCode(v); });
  const meta = { w: W, h: H, fps: FPS, sizes: chunks.map(c => c.b.length), keys: chunks.map(c => (c.key ? 1 : 0)), ts: chunks.map(c => c.ts), desc: btoa(bin) };
  const mj = new TextEncoder().encode(JSON.stringify(meta)), hdr = new Uint8Array(4); new DataView(hdr.buffer).setUint32(0, mj.length);
  return { blob: new Blob([hdr, mj, ...chunks.map(c => c.b)]), frames: to - from, ms: Math.round(performance.now() - t0) };
}

// ---------- boot ----------
window.ready = (async () => {
  await Promise.all([500, 600, 700, 800, 900].map(w => document.fonts.load(`${w} 40px Outfit`)));
  font = new Font(await new TTFLoader().loadAsync('../fonts/BebasNeue-Regular.ttf'));
  buildScenes();
  let acc = 0; for (const s of SCENES) { s.start = acc; acc += s.dur; } TOTAL = acc;
  window.TOTAL = TOTAL; window.SCENES = SCENES;
  render(0);
  return TOTAL;
})();
window.render = render; window.renderVideo = renderVideo;
