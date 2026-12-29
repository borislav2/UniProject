// „Баба и роботът“: Kreo answers for a car service, a grandmother writes to him. The advert is only the last three seconds.
import { T, RoundedBoxGeometry, gloss, clamp, lerp, HOT, INK, W, TL, L, ev, out, S, key, sky, std, mesh, box, ball, rod, V, bump, ease, blink, tex, label, picture, speak, aim, limb, glove, face, pose, kreo, words, hook, subtitles, run } from './stage.js';

// ---- the car service ----
const shop = new T.Group(); S.add(shop);
const plain = (color, w, h, x, y, z) => { const m = new T.Mesh(new T.PlaneGeometry(w, h), std(color, 0.85)); m.position.set(x, y, z); m.receiveShadow = true; return m; };
shop.add(plain('#3f8f93', 12, 7, 0, 3.5, -1.8), plain('#2b6165', 12, 1.1, 0, 0.55, -1.78));
const tiles = tex(512, 512, (x) => { for (let r = 0; r < 4; r++) for (let c = 0; c < 4; c++) { x.fillStyle = (r + c) % 2 ? '#d9d5cb' : '#a9b0b2'; x.fillRect(c * 128, r * 128, 126, 126); } }); tiles.wrapS = tiles.wrapT = T.RepeatWrapping; tiles.repeat.set(4, 4);
{ const f = new T.Mesh(new T.PlaneGeometry(12, 12), new T.MeshStandardMaterial({ map: tiles, roughness: 0.4 })); f.rotation.x = -Math.PI / 2; f.receiveShadow = true; shop.add(f); }
shop.add(box(2.5, 0.55, 0.08, std('#f6c445', 0.5), 0, 2.72, -1.72), picture(2.4, 0.5, tex(1200, 250, (x) => label(x, 'АВТОСЕРВИЗ', 190, 600, 132, 1120, INK)), 0, 2.72, -1.67));
const steel = std('#c5ccd3', 0.25, 0.85), rubber = std('#1c1f24', 0.75);
for (let i = 0; i < 4; i++) { const w = mesh(new T.TorusGeometry(0.27, 0.12, 18, 40), rubber, 1.5, 0.14 + i * 0.23, -1.05); w.rotation.x = Math.PI / 2; shop.add(w); }
{ const board = new T.Group(); board.position.set(-1.25, 1.75, -1.72); shop.add(board); board.add(box(1.1, 0.95, 0.05, std('#d8a26a', 0.8), 0, 0, 0)); [0.5, 0.42, 0.34, 0.27].forEach((h, i) => { const g = new T.Group(); g.position.set(-0.36 + i * 0.24, 0.05, 0.05); g.add(box(0.05, h, 0.03, steel, 0, 0, 0, 0.012)); const r = mesh(new T.TorusGeometry(0.05, 0.022, 10, 24, 4.7), steel, 0, h / 2 + 0.04, 0); r.rotation.z = 2.35; g.add(r); board.add(g); }); }
const desk = new T.Group(); shop.add(desk); desk.add(box(2.3, 0.06, 0.62, std('#f1ede4', 0.35), 0, 0.72, 0.55), box(2.16, 0.7, 0.5, std(HOT, 0.5), 0, 0.35, 0.53), box(2.18, 0.05, 0.52, std(INK, 0.5), 0, 0.03, 0.53));
const laptop = new T.Group(); laptop.position.set(-0.62, 0.76, 0.55); laptop.rotation.y = 0.5; const lid = box(0.46, 0.3, 0.02, std('#20242c', 0.3), 0, 0.16, 0.12); lid.rotation.x = 0.25; laptop.add(box(0.46, 0.02, 0.3, std('#2b303a', 0.3), 0, 0, -0.05), lid); desk.add(laptop);

// ---- knitted things and jars ----
const knit = tex(1024, 512, (x) => {
    x.fillStyle = '#b3202c'; x.fillRect(0, 0, 1024, 512); const row = (y, h, c) => { x.fillStyle = c; x.fillRect(0, y, 1024, h); }; row(70, 26, '#fff4e0'); row(420, 26, '#fff4e0'); row(110, 12, '#1f6b4a'); row(395, 12, '#1f6b4a');
    for (let i = 0; i < 8; i++) { const cx = 64 + i * 128, cy = 258; x.fillStyle = '#fff4e0'; for (let a = -5; a <= 5; a++) for (let b = -5; b <= 5; b++) if (Math.abs(a) + Math.abs(b) === 5 || Math.abs(a) + Math.abs(b) < 2 || (Math.abs(a) === Math.abs(b) && Math.abs(a) < 4)) x.fillRect(cx + a * 11 - 5, cy + b * 20 - 9, 10, 18); }
    x.strokeStyle = 'rgba(0,0,0,.16)'; x.lineWidth = 2; for (let r = 0; r < 512; r += 10) for (let c = 0; c < 1024; c += 11) { x.beginPath(); x.moveTo(c, r); x.lineTo(c + 5.5, r + 7); x.lineTo(c + 11, r); x.stroke(); }
});
const wool = new T.MeshStandardMaterial({ map: knit, bumpMap: knit, bumpScale: 1.5, roughness: 0.95 }), red = std('#b3202c', 0.95), cream = std('#fff4e0', 0.95);
const K = kreo(), KU = K.userData; S.add(K);
const sweater = []; { const prof = []; for (let i = 3; i <= 22; i++) { const k = i / 24; prof.push(new T.Vector2(0.33 * Math.sin(Math.PI * (0.08 + k * 0.84)) ** 0.5, 0.2 + k * 0.62)); } const body = mesh(new T.LatheGeometry(prof, 64), wool); K.add(body); sweater.push(body);
  const col = mesh(new T.TorusGeometry(0.15, 0.06, 16, 40), red, 0, 0.8, 0); col.rotation.x = Math.PI / 2; const hem = mesh(new T.TorusGeometry(0.255, 0.035, 14, 48), red, 0, 0.29, 0); hem.rotation.x = Math.PI / 2; K.add(col, hem); sweater.push(col, hem);
  for (const s of ['l', 'r']) { const sl = mesh(new T.CapsuleGeometry(0.088, 0.17, 10, 24), wool, 0, -0.13, 0), cuff = mesh(new T.TorusGeometry(0.075, 0.03, 12, 28), cream, 0, -0.255, 0); cuff.rotation.x = Math.PI / 2; KU.arms[s].add(sl, cuff); sweater.push(sl, cuff); }
  for (const s of [-1, 1]) { const f = ball(0.115, red, s * 0.12, 0.05, 0.04, 1, 0.65, 1.35), p = ball(0.045, cream, s * 0.12, 0.13, 0.13); K.add(f, p); sweater.push(f, p); } }
const hat = new T.Group(); KU.head.add(hat); { const dome = mesh(new T.SphereGeometry(0.37, 40, 24, 0, Math.PI * 2, 0, Math.PI / 2), wool); dome.scale.set(0.97, 0.85, 0.82); const band = mesh(new T.TorusGeometry(0.345, 0.055, 16, 48), cream); band.rotation.x = Math.PI / 2; band.scale.y = 0.84; hat.add(dome, band, ball(0.1, cream, 0, 0.36, 0)); }
const jars = []; const sauce = gloss('#b8230f', 0.12), cap = std('#f4c542', 0.3, 0.5), tag = tex(512, 256, (x) => { x.fillStyle = '#fffaf0'; x.fillRect(0, 0, 512, 256); x.strokeStyle = '#b8230f'; x.lineWidth = 12; x.strokeRect(12, 12, 488, 232); label(x, 'Лютеница', 90, 256, 100, 440, '#8c1a0c'); label(x, 'от баба', 60, 256, 182, 400, INK); });
function jar() { const g = new T.Group(); g.add(rod(0.105, 0.22, sauce, 0, 0.11, 0), rod(0.108, 0.045, cap, 0, 0.245, 0)); const l = new T.Mesh(new T.CylinderGeometry(0.1065, 0.1065, 0.12, 32, 1, true, -1, 2), new T.MeshStandardMaterial({ map: tag, roughness: 0.7 })); l.position.y = 0.115; g.add(l); return g; }
const spots = [[0.3, 0, 0.62], ...[-0.95, -0.7, -0.45, 0.5, 0.75, 1.0].map((x) => [x, 0, 0.62]), ...[-0.83, -0.58, 0.63, 0.88].map((x) => [x, 0.27, 0.62]), [-0.7, 0.54, 0.62], [0.75, 0.54, 0.62]];
for (const p of spots) { const j = jar(); j.position.set(p[0], 0.75 + p[1], p[2]); shop.add(j); jars.push(j); }

// ---- grandmother and her kitchen ----
const home = new T.Group(); home.position.x = 40; S.add(home);
const paper = tex(512, 512, (x) => { x.fillStyle = '#f0d9a8'; x.fillRect(0, 0, 512, 512); for (let r = 0; r < 4; r++) for (let c = 0; c < 4; c++) { const a = c * 128 + (r % 2) * 64, b = r * 128 + 64; for (let i = 0; i < 5; i++) { x.fillStyle = '#d98a6a'; x.beginPath(); x.arc(a + Math.cos(i * 1.257) * 15, b + Math.sin(i * 1.257) * 15, 10, 0, 7); x.fill(); } x.fillStyle = '#f7c84a'; x.beginPath(); x.arc(a, b, 8, 0, 7); x.fill(); } }); paper.wrapS = paper.wrapT = T.RepeatWrapping; paper.repeat.set(5, 3);
{ const w = new T.Mesh(new T.PlaneGeometry(10, 6), new T.MeshStandardMaterial({ map: paper, roughness: 0.9 })); w.position.set(0, 3, -1.4); w.receiveShadow = true; const f = plain('#8a5a35', 10, 8, 0, 0, 0); f.rotation.x = -Math.PI / 2; home.add(w, f); }
const rug = tex(1024, 512, (x) => { const c = ['#8c1a1a', '#1c1f24', '#e3a92b', '#1f6b4a', '#fff4e0']; x.fillStyle = c[0]; x.fillRect(0, 0, 1024, 512); for (let r = 0; r < 3; r++) for (let i = 0; i < 6; i++) for (let k = 4; k >= 0; k--) { x.fillStyle = c[(k + i + r) % 5]; const a = 85 + i * 170, b = 85 + r * 170, s = 16 * (k + 1); x.beginPath(); x.moveTo(a, b - s); x.lineTo(a + s, b); x.lineTo(a, b + s); x.lineTo(a - s, b); x.fill(); } });
home.add(picture(2.1, 1.05, rug, 0, 2.35, -1.36), box(3.4, 0.05, 0.3, std('#7a4a2b', 0.6), 0, 1.62, -1.24));
for (let i = 0; i < 11; i++) { const j = jar(); j.position.set(-1.35 + i * 0.27, 1.645, -1.2); home.add(j); }
const cloth = tex(512, 512, (x) => { x.fillStyle = '#fff'; x.fillRect(0, 0, 512, 512); x.fillStyle = 'rgba(200,30,40,.55)'; for (let i = 0; i < 8; i++) { x.fillRect(i * 64, 0, 32, 512); x.fillRect(0, i * 64, 512, 32); } });
const table = new T.Group(); home.add(table); table.add(mesh(new RoundedBoxGeometry(2.3, 0.06, 0.95, 3, 0.02), new T.MeshStandardMaterial({ map: cloth, roughness: 0.8 }), 0, 0.68, 0.55)); { const front = new T.Mesh(new T.PlaneGeometry(2.3, 0.34), new T.MeshStandardMaterial({ map: cloth, roughness: 0.8, side: T.DoubleSide })); front.position.set(0, 0.52, 1.03); table.add(front, box(0.1, 0.66, 0.1, std('#7a4a2b'), -1, 0.33, 0.85), box(0.1, 0.66, 0.1, std('#7a4a2b'), 1, 0.33, 0.85)); }
const plate = new T.Group(); plate.position.set(0.52, 0.72, 0.68); table.add(plate); plate.add(rod(0.2, 0.03, gloss('#ffffff', 0.1), 0, 0, 0, 0.27)); { const pile = [[0, 0.09, 0], [0.12, 0.08, 0.04], [-0.12, 0.08, 0.03], [0.02, 0.08, 0.13], [0.05, 0.2, 0.02], [-0.06, 0.19, 0.05], [0, 0.3, 0.03]]; for (const p of pile) plate.add(ball(0.085, std('#8a4a22', 0.65), ...p, 1, 0.85, 1)); }
for (const [x, z] of [[-0.05, 0.85], [0.98, 0.8], [0.14, 0.55]]) { const j = jar(); j.position.set(x, 0.71, z); table.add(j); }
const G = new T.Group(), GB = new T.Group(); G.position.set(-0.62, 0, -0.05); home.add(G); G.add(GB);
const flesh = std('#f2c4a0', 0.65), dots = tex(512, 512, (x) => { x.fillStyle = '#c41f2e'; x.fillRect(0, 0, 512, 512); x.fillStyle = '#fff'; for (let r = 0; r < 8; r++) for (let c = 0; c < 8; c++) { x.beginPath(); x.arc(c * 64 + (r % 2) * 32 + 16, r * 64 + 32, 10, 0, 7); x.fill(); } }), scarf = new T.MeshStandardMaterial({ map: dots, roughness: 0.8 });
{ const prof = [[0.4, 0.1], [0.4, 0.4], [0.35, 0.65], [0.24, 0.85], [0.1, 0.95]].map(([a, b]) => new T.Vector2(a, b)); GB.add(mesh(new T.LatheGeometry(prof, 48), std('#3d5a80', 0.9)), ball(0.05, cream, 0, 0.74, 0.3), ball(0.05, cream, 0, 0.6, 0.355)); }
const GH = new T.Group(); GH.position.set(0, 1.18, 0.02); GB.add(GH);
GH.add(ball(0.31, flesh, 0, 0, 0, 1.03, 1, 1), ball(0.345, scarf, 0, 0.055, -0.1), ball(0.058, std('#efae88', 0.6), 0, -0.02, 0.32), ball(0.07, std('#ee9a86', 0.8), -0.19, -0.07, 0.225, 1, 0.8, 0.4), ball(0.07, std('#ee9a86', 0.8), 0.19, -0.07, 0.225, 1, 0.8, 0.4));
for (const s of [-1, 1]) { const k = mesh(new T.ConeGeometry(0.07, 0.22, 20), scarf, s * 0.09, -0.33, 0.2); k.rotation.z = s * 0.7; GH.add(k); const rim = mesh(new T.TorusGeometry(0.108, 0.011, 10, 36), std('#c9a24a', 0.25, 0.8), s * 0.125, 0.065, 0.335); GH.add(rim); }
GH.add(ball(0.055, scarf, 0, -0.29, 0.23), rod(0.008, 0.05, std('#c9a24a', 0.25, 0.8), 0, 0.075, 0.345));
const setFace = face(GH, { z: 0.27, y: -0.02, scale: 0.66, lid: '#e0ad88', brow: '#b9bcc4' });
const GA = { l: limb('#3d5a80', 0.9), r: limb('#3d5a80', 0.9) }, GHN = { l: glove('#f2c4a0'), r: glove('#f2c4a0') }; GHN.l.scale.x = -1; G.add(GA.l, GA.r, GHN.l, GHN.r);
const fork = new T.Group(); fork.add(rod(0.012, 0.3, steel, 0, 0.1, 0), box(0.07, 0.03, 0.015, steel, 0, 0.26, 0, 0.006), ...[-1, 0, 1].map((i) => rod(0.007, 0.09, steel, i * 0.026, 0.31, 0)), ball(0.085, std('#8a4a22', 0.65), 0, 0.38, 0, 1, 0.9, 1)); fork.children.at(-1).userData.food = true; G.add(fork);
function gran(q, hl, hr) {
    GB.rotation.set(q.lean, q.turn, q.tilt); GB.position.y = q.y; setFace(q); G.updateMatrixWorld(true); const at = (x, y, z) => G.worldToLocal(GB.localToWorld(V(x, y, z)));
    for (const [s, k, h] of [['l', -1, hl], ['r', 1, hr]]) { GHN[s].position.set(...h); GHN[s].rotation.z = 0; GA[s].userData.to(at(k * 0.3, 0.68, 0.05), V(...h), V(k * 0.14, -0.12, 0.04), 0.07); }
}

// ---- the chat bubble ----
function bubble(t) {
    const l = TL.lines.find((x) => x.hero === 'baba' && t >= x.start - 0.3 && t < x.end + 0.35 && x.start < ev.kitchen) || (t >= ev.again ? L.bb7 : null); if (!l) return;
    const k = bump(t, l.start - 0.3, 0.26), p = clamp((t - l.start) / (l.end - l.start)); out.save(); out.translate(W / 2, 290); out.scale(k, k); out.shadowColor = 'rgba(0,0,0,.35)'; out.shadowBlur = 40; out.shadowOffsetY = 12; out.fillStyle = '#fff'; out.beginPath(); out.roundRect(-450, -125, 900, 250, 70); out.fill(); out.shadowColor = 'transparent';
    out.save(); out.translate(-325, 0); out.beginPath(); out.arc(0, 0, 92, 0, 7); out.clip(); out.fillStyle = '#f7c84a'; out.fillRect(-100, -100, 200, 200); const c = (x, y, r, f, sy = 1) => { out.fillStyle = f; out.beginPath(); out.ellipse(x, y, r, r * sy, 0, 0, 7); out.fill(); };
    c(0, 110, 80, '#3d5a80', 0.8); c(0, -4, 70, '#c41f2e', 1.05); for (const [x, y] of [[-40, -45], [0, -64], [40, -45], [-60, 0], [60, 0]]) c(x, y, 6, '#fff'); c(0, 14, 52, '#f2c4a0', 0.98); c(-30, 30, 11, '#ee9a86'); c(30, 30, 11, '#ee9a86'); c(0, 20, 9, '#e59d78');
    const o = speak('baba', t); for (const s of [-1, 1]) { c(s * 20, 4, 6, INK); out.strokeStyle = '#b98f35'; out.lineWidth = 5; out.beginPath(); out.arc(s * 20, 4, 17, 0, 7); out.stroke(); } if (o > 0.08) c(0, 42, 12, '#7a1f1f', 0.3 + o * 0.7); else { out.strokeStyle = '#7a3b2a'; out.lineWidth = 5; out.lineCap = 'round'; out.beginPath(); out.arc(0, 32, 14, 0.4, 2.74); out.stroke(); } out.restore();
    out.fillStyle = INK; out.textAlign = 'left'; out.textBaseline = 'middle'; out.font = '800 62px Geo'; out.fillText('Баба', -205, -62); out.fillStyle = '#8a9099'; out.font = '800 34px Geo'; out.textAlign = 'right'; out.fillText('гласово', 390, -58);
    for (let i = 0; i < 26; i++) { const h = 16 + 62 * Math.abs(Math.sin(i * 1.7) * Math.cos(i * 0.63 + 1)), on = i / 26 < p; out.fillStyle = on ? HOT : '#cfd3da'; out.beginPath(); out.roundRect(-205 + i * 23, 42 - h / 2, 12, h, 6); out.fill(); } out.restore();
}

// ---- time ----
const END = ev.tag, hook1 = L.bb1.start - 0.35;
function frame(t) {
    const kitchen = t >= ev.kitchen; home.visible = kitchen; shop.visible = !kitchen; const talk = speak('kreo', t), o = speak('baba', t), dressed = t >= ev.dress;
    sweater.forEach((m) => { m.visible = dressed; }); hat.visible = t >= ev.hat - 0.3; KU.head.children.forEach((c) => { if (c.geometry?.type === 'CapsuleGeometry' || (c.position.y > 0.4 && c !== hat)) c.visible = t < ev.hat; });
    jars.forEach((j, i) => { j.visible = t >= (i ? ev.dress : ev.jar); }); jars[0].scale.set(1, 1, 1); laptop.visible = !dressed;
    key.position.set(-2.2, 4.4, 5.2); key.target.position.set(0, 0.7, 0); sky.intensity = 0.7;
    if (!kitchen) {
        const slow = Math.sin(t * 2.2) * 0.02;
        if (t < L.bb1.start - 0.05) { // cheerful, on his first day
            K.userData.set(t, { talk, eyes: 'arc', head: [-0.04 * talk, 0, 0.05 * Math.sin(t * 5)], r: [0, 0, 0.18 + 2.3 * ease(t, 0, 0.25) * (1 - ease(t, 0.9, 1.2)) + 0.18 * Math.sin(t * 17) * (t < 1 ? 1 : 0)] }); aim(0, 1.4, lerp(6.4, 6.1, t / hook1), 0, 1.22, 0);
        } else if (t < L.bk2.start - 0.1) { // he hears it, and thinks
            const a = ease(t, L.bb1.end + 0.1, L.bb1.end + 0.5); K.userData.set(t, { look: [0, 0.8 * (1 - a)], head: [-0.12 * (1 - a), 0, 0.22 * a] }); aim(0, 1.42, lerp(5.3, 5.0, ease(t, L.bb1.start, L.bk2.start)), 0, 1.3, 0);
        } else if (t < L.bb2.start - 0.15) { K.userData.set(t, { talk, head: [-0.03 * talk, 0, 0], l: [-0.9, 0, -0.35], r: [-0.9, 0, 0.35] }); aim(0, 1.42, 4.3, 0, 1.28, 0); }
        else if (t < ev.jar) { K.userData.set(t, { look: [0, 0.8], head: [-0.12, 0, 0] }); aim(0, 1.42, 5.2, 0, 1.3, 0); }
        else if (t < L.bk3.start - 0.1) { // the jar lands; he looks at the jar, then at us
            const d = t - ev.jar, us = d > 0.75; jars[0].position.y = 0.75; jars[0].scale.set(1 + 0.25 * Math.exp(-d * 14), 1 - 0.3 * Math.exp(-d * 14), 1 + 0.25 * Math.exp(-d * 14)); K.userData.set(t, { y: 0.05 * Math.exp(-d * 10), look: us ? [0, 0] : [0.8, -1], head: us ? [0, 0, 0] : [0.28, 0.35, 0], blink: us }); aim(0.05, 1.3, 4.3, 0.05, 1.12, 0);
        } else if (t < ev.dress) { const listen = t > L.bb3.start - 0.2; K.userData.set(t, { talk, look: listen ? [0, 0.8] : [0, 0], head: listen ? [-0.12, 0, 0.1 * ease(t, L.bb3.cut, L.bb3.cut + 0.3)] : [0.05 * talk, 0, 0] }); aim(0, 1.42, listen ? 5.4 : 5.0, 0, 1.28, 0); }
        else if (t < L.bk4.start - 0.12) { // dressed; the picture stands still
            const d = t - ev.dress; K.userData.set(t, { z: 1.25, look: d > 0.9 && d < 1.35 ? [-0.9, 0] : [0, 0], l: [0, 0, -0.75], r: [0, 0, 0.75], blink: d > 1.3 }); aim(0, 1.25, lerp(7.7, 7.55, d), 0, 0.98, 0.6);
        } else if (t < L.bk5.start - 0.35) { const listen = t > L.bb4.start - 0.2; K.userData.set(t, { z: 1.25, talk, look: listen ? [0, 0.8] : [0, 0], head: listen ? [-0.12, 0, 0] : [-0.04 * talk, 0, 0], l: [0, 0, -0.45], r: listen ? [0, 0, 0.45] : [-1.2, 0, 0.3] }); aim(0, 1.45, 6.0, 0, 1.3, 1.25); }
        else { // „Знам. Ще дойда аз.“, slowly closer; then the hat
            const a = ease(t, L.bk5.start - 0.3, L.bk5.end), f = clamp((t - ev.hat + 0.28) / 0.28), sq = t > ev.hat ? Math.exp(-(t - ev.hat) * 9) : 0; K.userData.set(t, { z: 1.25, talk, eyes: t > ev.hat + 0.55 ? 'arc' : 'dot', y: -0.05 * sq, look: t > L.bb5.start - 0.2 && t < ev.hat ? [0, 0.8] : [0, 0], head: [0.06 * sq + slow, 0, 0.08 * a], l: [0, 0, -0.35], r: [0, 0, 0.35] });
            hat.position.y = 0.23 + (1 - f * f) * 1.6; hat.scale.set(1 + 0.12 * sq, 1 - 0.22 * sq, 1 + 0.12 * sq); aim(0, 1.5, lerp(5.6, 4.6, a), 0, 1.36, 1.25);
        }
    } else {
        hat.position.y = 0.23; hat.scale.setScalar(1); key.position.set(37.6, 4.4, 5.2); key.target.position.set(40, 0.7, 0); const stare = t > L.bk6.end + 0.05 && t < ev.bite - 0.32, bite = ease(t, ev.bite - 0.22, ev.bite), after = t > ev.bite;
        const close = t >= L.bk6.start - 0.12 && t < L.bk6.end + 0.05, pop = after ? Math.abs(Math.sin((t - ev.bite) * 11)) * Math.exp(-(t - ev.bite) * 0.9) : 0, dance = t < L.bb6.start ? Math.sin(t * 13) : 0;
        K.userData.set(t, { x: 40.52, z: -0.1, talk: after ? 0.55 * pop : talk, eyes: after && t > ev.bite + 0.55 ? 'arc' : 'dot', turn: after || close ? 0 : -0.25, y: 0.05 + 0.02 * Math.abs(dance), look: stare ? [-0.9, 0] : close ? [0, 0] : [-0.7, 0], head: [after ? 0.06 * pop : 0, stare || (t > ev.bite - 0.3 && t < ev.bite + 0.3) ? -0.3 : 0, close ? 0 : 0.05 * dance], l: [-0.7, 0, -0.3], r: [-0.7, 0, 0.3], blink: !stare });
        const reach = lerp(ease(t, L.bb6.start - 0.1, L.bb6.start + 0.12) * 0.55, 1, bite) * (1 - ease(t, ev.bite + 0.15, ev.bite + 0.5)), hr = [lerp(0.4, 0.86, reach), lerp(0.82, 0.98, reach), lerp(0.5, 0.5, reach)];
        gran(pose({ look: stare ? [0.85, 0.05] : after && t > ev.bite + 0.6 ? [0.0, 0.05] : [0.8, 0.05], lids: stare ? 0.42 : after ? 0.1 + blink(t, 0.4) : blink(t, 0.4), brow: stare ? 0.28 : -0.1, browY: stare ? -0.05 : 0.03, open: o, mood: stare ? -0.35 : 1, y: 0.02 * Math.abs(dance) + 0.02 * o, tilt: 0.04 * dance - 0.05 * reach, turn: after && t > ev.bite + 0.6 ? 0.1 : 0.45 }), [-0.34, 0.8, 0.5], hr);
        fork.visible = t < ev.bite + 0.5; fork.position.set(...hr); fork.rotation.set(0.1, 0, lerp(-0.3, -1.0, reach)); fork.children.at(-1).visible = !after;
        if (close) aim(40.52, 1.45, 4.0, 40.52, 1.3, 0); else if (stare) { const k = clamp((t - L.bk6.end) / (ev.bite - L.bk6.end)); aim(39.52, 1.32, lerp(3.5, 2.8, k), 39.46, 1.24, 0); } else aim(40, 1.35, lerp(6.9, 6.6, ease(t, ev.kitchen, END + 2)), 40, 1.02, 0.1);
    }
}
const TONE = { baba: '#ffd257', kreo: '#ff8a5f' };
run(frame, (t) => {
    if (t < hook1) hook(['Първи работен ден', 'на робота']);
    bubble(t); subtitles(t, TONE);
    if (t > END) { const k = 0.86 + 0.14 * bump(t, END, 0.28); words(['Крео отговаря на всички.', 'Дори на баба.'], 1290, 84, '#fff', k); words(['creatiumlab.com'], 1440, 56, '#ff8a5f', k); }
}, [[ev.jar, 0.12, 0.035], [ev.dress, 0.1, 0.03], [ev.hat, 0.07, 0.015], [ev.kitchen, 0.08, 0], [ev.bite, 0.1, 0.02], ...TL.lines.map((l) => [l.start, 0.025, 0])], 'rgba(20,8,0,.35)');
