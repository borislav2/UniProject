// What the shorts share: renderer, light, captions, Kreo and a small box hero with a face. Every frame is a function of the time only, so frames render in parallel.
import * as T from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { makeRobot, gloss, radialTexture } from '/resources/js/kreo/robot.js';
import { clamp, lerp, smooth, HOT, INK } from '/resources/js/kreo/kit.js';
export { T, RoundedBoxGeometry, gloss, radialTexture, clamp, lerp, HOT, INK };

export const W = 1080, H = 1920;
export const TL = await (await fetch('/__timeline.json')).json();
await Promise.all([document.fonts.load('800 60px Geo', 'Абв'), document.fonts.load('800 60px Geo', 'abc!')]);
export const L = Object.fromEntries(TL.lines.map((l) => [l.id, l])), ev = TL.ev;
export const out = document.getElementById('out').getContext('2d');
const gl = document.createElement('canvas');
const R = new T.WebGLRenderer({ canvas: gl, antialias: true, preserveDrawingBuffer: true });
R.setSize(W, H, false); R.shadowMap.enabled = true; R.shadowMap.type = T.PCFSoftShadowMap; R.toneMapping = T.ACESFilmicToneMapping; R.toneMappingExposure = 1.15;
export const S = new T.Scene(), cam = new T.PerspectiveCamera(30, W / H, 0.1, 60);
S.environment = new T.PMREMGenerator(R).fromScene(new RoomEnvironment(), 0.04).texture; S.environmentIntensity = 0.55; S.background = new T.Color('#10131a');
export const key = new T.DirectionalLight('#fff3e6', 2.4); key.castShadow = true; key.shadow.mapSize.set(1536, 1536); key.shadow.bias = -0.0006; key.shadow.normalBias = 0.02; key.shadow.radius = 5;
Object.assign(key.shadow.camera, { left: -3.4, right: 3.4, top: 3.6, bottom: -1.6, near: 0.5, far: 16 }); key.position.set(-2.2, 4.4, 5.2);
export const sky = new T.HemisphereLight('#dfe6ff', '#4a3a30', 0.6);
S.add(key, key.target, sky);

export const std = (color, roughness = 0.6, metalness = 0) => new T.MeshStandardMaterial({ color, roughness, metalness });
export const mesh = (geo, mat, x = 0, y = 0, z = 0) => { const m = new T.Mesh(geo, mat); m.position.set(x, y, z); m.castShadow = m.receiveShadow = true; return m; };
export const box = (w, h, d, mat, x, y, z, r = 0.02) => mesh(new RoundedBoxGeometry(w, h, d, 3, r), mat, x, y, z);
export const ball = (r, mat, x, y, z, sx = 1, sy = 1, sz = 1) => { const m = mesh(new T.SphereGeometry(r, 32, 24), mat, x, y, z); m.scale.set(sx, sy, sz); return m; };
export const rod = (r, h, mat, x, y, z, r2 = r) => mesh(new T.CylinderGeometry(r2, r, h, 32), mat, x, y, z);
export const V = (x, y, z) => new T.Vector3(x, y, z);
export const bump = (t, a, d = 0.35) => { const k = (t - a) / d; return k <= 0 ? 0 : k >= 1 ? 1 : 1 + 2.7 * (k - 1) ** 3 + 1.7 * (k - 1) ** 2; };
export const ease = (t, a, b) => smooth((t - a) / (b - a));
export const blink = (t, s = 0) => { const k = ((t + s) % 2.7) / 0.16; return k < 1 ? Math.sin(k * Math.PI) : 0; };
export function tex(w, h, draw) { const c = document.createElement('canvas'); c.width = w; c.height = h; draw(c.getContext('2d'), w, h); const t = new T.CanvasTexture(c); t.colorSpace = T.SRGBColorSpace; t.anisotropy = 8; return t; }
export const label = (x, text, px, cx, cy, max, color) => { x.font = `800 ${px}px Geo`; const k = Math.min(1, max / x.measureText(text).width); x.font = `800 ${px * k}px Geo`; x.fillStyle = color; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(text, cx, cy); };
export const picture = (w, h, map, x = 0, y = 0, z = 0) => { const m = new T.Mesh(new T.PlaneGeometry(w, h), new T.MeshStandardMaterial({ map, roughness: 0.6, transparent: true })); m.position.set(x, y, z); m.receiveShadow = true; return m; };
const env = (l, t) => { const k = (t - l.start) * TL.fps; if (k < 0 || k >= l.env.length) return 0; const a = Math.floor(k); return (l.env[Math.max(0, a - 1)] + l.env[a] * 2 + (l.env[a + 1] || 0)) / 4; };
export const speak = (h, t) => TL.lines.reduce((s, l) => (l.hero === h ? Math.max(s, env(l, t)) : s), 0);
export const aim = (px, py, pz, tx, ty, tz) => { cam.position.set(px, py, pz); cam.lookAt(tx, ty, tz); };

export function limb(color, rough = 0.5) { // an arm or a leg, bent between two points
    const m = mesh(new T.BufferGeometry(), std(color, rough));
    m.userData.to = (a, b, bend, r = 0.034) => { m.geometry.dispose(); m.geometry = new T.TubeGeometry(new T.QuadraticBezierCurve3(a, a.clone().lerp(b, 0.5).add(bend), b), 18, r, 12); };
    return m;
}
export function glove(color = '#ffffff') {
    const g = new T.Group(), skin = std(color, 0.5); g.add(ball(0.075, skin, 0, 0, 0, 1, 1, 0.7));
    for (let i = -1; i <= 1; i++) { const f = mesh(new T.CapsuleGeometry(0.026, 0.06, 6, 12), skin, i * 0.046, 0.075, 0.02); f.rotation.z = -i * 0.18; g.add(f); }
    const th = mesh(new T.CapsuleGeometry(0.025, 0.04, 6, 12), skin, 0.085, 0.005, 0.02); th.rotation.z = -1; g.add(th);
    return g;
}
/** Eyes, brows and a mouth on a flat front; returns set(pose). */
export function face(b, { z = 0.09, y = 0, lid = '#e6e3da', scale = 1, brow = '#1b1d24' } = {}) {
    const g = new T.Group(); g.position.set(0, y, z); g.scale.setScalar(scale); b.add(g); const eyes = [], brows = [];
    for (const s of [-1, 1]) {
        const e = new T.Group(); e.position.set(s * 0.165, 0.12, 0); g.add(e); e.add(ball(0.135, gloss('#ffffff', 0.12), 0, 0, 0, 1, 1.12, 0.55));
        const pupil = new T.Group(), pm = ball(0.066, gloss('#0b0c10', 0.05), 0, 0, 0, 1, 1, 0.4), hi = new T.Mesh(new T.SphereGeometry(0.02, 12, 10), new T.MeshBasicMaterial({ color: '#fff', toneMapped: false })); hi.position.set(0.024, 0.03, 0.022); pupil.add(pm, hi); e.add(pupil);
        const up = mesh(new T.SphereGeometry(0.146, 32, 20, 0, Math.PI * 2, 0, Math.PI / 2), std(lid, 0.5)); up.scale.set(1, 1.12, 0.6); e.add(up);
        const br = mesh(new T.CapsuleGeometry(0.022, 0.15, 8, 14), std(brow, 0.6), s * 0.17, 0.32, 0.03); g.add(br); eyes.push({ pupil, up }); brows.push(br);
    }
    const mouth = new T.Group(); mouth.position.set(0, -0.155, 0.005); g.add(mouth);
    const hole = new T.Mesh(new T.SphereGeometry(0.1, 32, 22), std('#3a0d10', 0.7)), tongue = new T.Mesh(new T.SphereGeometry(0.06, 24, 16), gloss('#e2574c', 0.3)), lip = new T.Mesh(new T.TorusGeometry(0.08, 0.013, 10, 30, Math.PI), std('#22242c', 0.6)); mouth.add(hole, tongue, lip);
    return (q) => {
        eyes.forEach((e) => { e.pupil.position.set(q.look[0] * 0.062, q.look[1] * 0.07, 0.062 - 0.014 * Math.hypot(...q.look)); const c = clamp(q.lids); e.up.rotation.x = lerp(-1.35, 0.72, c); e.up.visible = c > 0.2; });
        brows.forEach((br, i) => { br.rotation.z = Math.PI / 2 + (i ? 1 : -1) * q.brow; br.position.y = 0.315 + q.browY; });
        const o = clamp(q.open); hole.visible = tongue.visible = o > 0.07; lip.visible = !hole.visible; hole.scale.set(1 - o * 0.12, 0.18 + o * 0.95, 0.32); tongue.position.set(0, -0.055 * o, 0.012); tongue.scale.set(1, 0.18 + o * 0.6, 0.34);
        lip.rotation.z = q.mood > 0 ? Math.PI : 0; lip.position.y = q.mood > 0 ? 0.03 : -0.05; lip.scale.y = Math.max(0.12, Math.abs(q.mood) * 0.7);
    };
}
const POSE = { y: 0, tilt: 0, turn: 0, lean: 0, look: [0, 0], lids: 0, brow: 0, browY: 0, open: 0, mood: 1, rl: 0, rr: 0 };
export const pose = (p) => ({ ...POSE, ...p });

/** Kreo with a mouth; set({x, z, turn, talk, l, r, head, eyes: 'arc' or 'dot', look}). */
export function kreo() {
    const g = makeRobot({ mood: 'happy' }), U = g.userData; g.scale.setScalar(1.12);
    const lamp = new T.MeshBasicMaterial({ color: '#FF7A52', toneMapped: false }), mouth = new T.Mesh(new RoundedBoxGeometry(0.16, 0.03, 0.02, 4, 0.01), lamp); mouth.position.set(0, -0.1, 0.3); U.head.add(mouth);
    const arcs = [...U.eyes.children], dots = [-1, 1].map((s) => { const m = new T.Mesh(new T.CapsuleGeometry(0.034, 0.05, 8, 16), lamp); m.position.x = s * 0.12; U.eyes.add(m); return m; });
    U.set = (t, p) => {
        const q = { x: 0, y: 0, z: 0, turn: 0, talk: 0, l: [0, 0, -0.18], r: [0, 0, 0.18], head: [0, 0, 0], eyes: 'dot', look: [0, 0], blink: true, ...p };
        g.position.set(q.x, q.y, q.z); g.rotation.y = q.turn; U.head.rotation.set(...q.head); U.arms.l.rotation.set(...q.l); U.arms.r.rotation.set(...q.r);
        arcs.forEach((m) => { m.visible = q.eyes === 'arc'; }); dots.forEach((m) => { m.visible = q.eyes === 'dot'; }); U.eyes.position.set(q.look[0] * 0.06, 0.01 + q.look[1] * 0.04, 0.3); U.eyes.scale.y = q.blink ? 1 - 0.88 * blink(t, 0.9) : 1;
        mouth.scale.set(0.6 + q.talk * 0.5, 0.45 + q.talk * 3.2, 1);
    };
    return g;
}

// ---- 2D on top ----
export function words(rows, y, px, color, k = 1, max = 940) {
    out.save(); out.translate(W / 2, y); out.scale(k, k); out.textAlign = 'center'; out.textBaseline = 'middle'; out.lineJoin = 'round';
    out.font = `800 ${px}px Geo`; const f = Math.min(1, max / Math.max(...rows.map((r) => out.measureText(r).width))); out.font = `800 ${px * f}px Geo`; const gap = px * f * 1.16;
    rows.forEach((r, i) => { const yy = (i - (rows.length - 1) / 2) * gap; out.strokeStyle = INK; out.lineWidth = px * f * 0.24; out.strokeText(r, 0, yy); out.fillStyle = color; out.fillText(r, 0, yy); });
    out.restore();
}
export function hook(rows, k = 1) { // the orange sign of the first seconds: the clip is understood without sound
    out.save(); out.translate(W / 2, 290); out.rotate(-0.03); out.scale(k, k); out.font = '800 88px Geo'; const f = Math.min(1, 820 / Math.max(...rows.map((r) => out.measureText(r).width))); out.font = `800 ${88 * f}px Geo`; const w = Math.max(...rows.map((r) => out.measureText(r).width)) + 90, h = rows.length * 100 * f + 50;
    out.fillStyle = HOT; out.beginPath(); out.roundRect(-w / 2, -h / 2, w, h, 34); out.fill(); out.fillStyle = '#fff'; out.textAlign = 'center'; out.textBaseline = 'middle'; rows.forEach((r, i) => out.fillText(r, 0, (i - (rows.length - 1) / 2) * 100 * f + 4)); out.restore();
}
function karaoke(l, part, t, color, y) { // two rows at most; the spoken word is in the colour of the hero
    const first = part ? l.caption[0].split(' ').length : 0, ws = l.caption[part].split(' ').map((w, i) => ({ w, at: l.words[first + i] })), rows = [];
    out.font = '800 104px Geo'; const wide = (r) => out.measureText(r.map((x) => x.w).join('  ')).width;
    if (wide(ws) > 860 && ws.length > 1) { let k = 1; for (let i = 1; i < ws.length; i++) if (Math.max(wide(ws.slice(0, i)), wide(ws.slice(i))) < Math.max(wide(ws.slice(0, k)), wide(ws.slice(k)))) k = i; rows.push(ws.slice(0, k), ws.slice(k)); } else rows.push(ws);
    const px = 104 * Math.min(1, 880 / Math.max(...rows.map(wide))), active = ws.filter((x) => t >= x.at - 0.04).at(-1) || ws[0];
    out.save(); out.textAlign = 'center'; out.textBaseline = 'middle'; out.lineJoin = 'round'; out.font = `800 ${px}px Geo`; const gap = out.measureText(' ').width * 1.7;
    rows.forEach((r, i) => { let x = W / 2 - (r.reduce((s, it) => s + out.measureText(it.w).width, 0) + gap * (r.length - 1)) / 2; for (const it of r) { const w = out.measureText(it.w).width, on = it === active, k = on ? 0.92 + 0.1 * bump(t, it.at - 0.06, 0.16) : 1; out.save(); out.translate(x + w / 2, y + i * px * 1.2); out.scale(k, k); out.strokeStyle = INK; out.lineWidth = px * 0.26; out.strokeText(it.w, 0, 0); out.fillStyle = on ? color : '#fff'; out.fillText(it.w, 0, 0); out.restore(); x += w + gap; } });
    out.restore();
}
export function subtitles(t, tone, y = 1300) {
    const shown = TL.lines.filter((l) => l.caption[0]);
    shown.forEach((l, n) => { const next = shown[n + 1]?.start ?? 1e9; if (t >= l.start - 0.04 && t <= Math.min(l.end + 0.18, next - 0.04)) karaoke(l, l.cut && t >= l.cut - 0.03 ? 1 : 0, t, tone[l.hero], y); });
}
/** frame(t) places everything and the camera; over(t) draws on top. hits = [[time, zoom, shake]]. */
export function run(frame, over, hits = [], vignette = 'rgba(4,6,12,.5)') {
    window.shot = (n, type = 'image/jpeg', q = 0.93) => {
        const t = n / TL.fps, hit = (a, amp, d) => (t >= a ? amp * Math.exp(-(t - a) * d) : 0);
        frame(t); cam.zoom = 1 + hits.reduce((s, h) => s + hit(h[0], h[1], 7), 0); cam.updateProjectionMatrix(); const k = hits.reduce((s, h) => s + hit(h[0], h[2] || 0, 9), 0); cam.position.x += Math.sin(t * 95) * k; cam.position.y += Math.cos(t * 83) * k;
        R.render(S, cam); out.drawImage(gl, 0, 0);
        const v = out.createRadialGradient(W / 2, H * 0.45, H * 0.32, W / 2, H * 0.45, H * 0.72); v.addColorStop(0, 'rgba(0,0,0,0)'); v.addColorStop(1, vignette); out.fillStyle = v; out.fillRect(0, 0, W, H);
        over(t); return document.getElementById('out').toDataURL(type, q);
    };
    window.ready = true;
}
