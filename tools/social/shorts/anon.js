// „Анонимни сайтове“: a support group for abandoned websites. The advert is only the last three seconds, and the slow site ends it.
import { T, RoundedBoxGeometry, gloss, clamp, lerp, HOT, INK, TL, L, ev, S, key, sky, std, mesh, box, ball, rod, V, bump, ease, blink, tex, label, picture, speak, aim, limb, glove, face, pose, kreo, words, hook, subtitles, run } from './stage.js';

// ---- the room ----
const room = new T.Group(); S.add(room);
const wall = (color, w, h, x, y, z) => { const m = new T.Mesh(new T.PlaneGeometry(w, h), std(color, 0.9)); m.position.set(x, y, z); m.receiveShadow = true; room.add(m); return m; };
wall('#8a9a86', 14, 5, 0, 3.6, -3); wall('#4c5c4d', 14, 1.15, 0, 0.55, -2.98); room.add(box(14, 0.06, 0.06, std('#d9d2bd'), 0, 1.14, -2.95));
const wood = tex(1024, 1024, (x) => { x.fillStyle = '#8a5f38'; x.fillRect(0, 0, 1024, 1024); for (let r = 0; r < 8; r++) for (let c = 0; c < 4; c++) { x.fillStyle = ['#a8774a', '#9c6b40', '#b28253', '#a37145'][(r * 3 + c * 5) % 4]; x.fillRect(c * 400 - (r % 2) * 200, r * 128, 397, 125); } }); wood.wrapS = wood.wrapT = T.RepeatWrapping; wood.repeat.set(4, 4);
{ const f = new T.Mesh(new T.PlaneGeometry(14, 14), new T.MeshStandardMaterial({ map: wood, roughness: 0.45 })); f.rotation.x = -Math.PI / 2; f.receiveShadow = true; room.add(f); }
room.add(box(2.3, 0.95, 0.06, std('#7a5230'), 0, 2.3, -2.94), picture(2.2, 0.85, tex(1100, 425, (x) => { x.fillStyle = '#23402f'; x.fillRect(0, 0, 1100, 425); label(x, 'АНОНИМНИ', 135, 550, 110, 1000, '#fdfbf2'); label(x, 'САЙТОВЕ', 135, 550, 245, 1000, '#fdfbf2'); label(x, 'всеки четвъртък, носете бисквитки', 48, 550, 360, 1000, '#ffd257'); }), 0, 2.3, -2.9));
const lamp = new T.SpotLight('#ffdca8', 60, 14, 0.75, 0.7, 1.4); lamp.position.set(0, 5, 1); lamp.target.position.set(0, 0, -0.3); room.add(lamp, lamp.target);

// ---- the sites ----
const metal = std('#8f98a5', 0.3, 0.8);
function chair(x, z, turn) { const g = new T.Group(); g.position.set(x, 0, z); g.rotation.y = turn; const seat = std('#c9502f', 0.6); g.add(box(0.62, 0.05, 0.5, seat, 0, 0.42, 0), box(0.62, 0.34, 0.05, seat, 0, 0.95, -0.27)); for (const s of [-1, 1]) g.add(rod(0.02, 0.42, metal, s * 0.27, 0.21, 0.2), rod(0.02, 1.1, metal, s * 0.27, 0.55, -0.27)); room.add(g); return g; }
function site({ paper, bar, draw, limbs = '#e9e6de', lid = '#e6e3da', shoe = '#1b1d24', glasses }) {
    const g = new T.Group(), b = new T.Group(); g.add(b); room.add(g);
    b.add(mesh(new RoundedBoxGeometry(1, 0.8, 0.14, 5, 0.045), std(paper, 0.5))); const f = picture(0.95, 0.75, tex(1140, 900, (x, w, h) => { x.fillStyle = paper; x.fillRect(0, 0, w, h); x.fillStyle = bar; x.fillRect(0, 0, w, 110); draw(x, w, h); }), 0, 0, 0.0715); b.add(f);
    const set = face(b, { z: 0.085, y: -0.05, scale: 0.92, lid }), arm = { l: limb(limbs), r: limb(limbs) }, leg = { l: limb(limbs), r: limb(limbs) }, hands = { l: glove(), r: glove() }, feet = {};
    for (const s of ['l', 'r']) { feet[s] = ball(0.1, gloss(shoe, 0.3), 0, 0, 0, 0.85, 0.55, 1.35); g.add(arm[s], leg[s], hands[s], feet[s]); } hands.l.scale.x = -1;
    if (glasses) for (const s of [-1, 1]) b.add(mesh(new T.TorusGeometry(0.15, 0.014, 10, 36), std(INK, 0.3), s * 0.152, 0.06, 0.17));
    g.userData = { b, set: (p) => {
        const q = pose(p), sit = p.sit !== false, hl = p.hl || [-0.3, 0.52, 0.36], hr = p.hr || [0.3, 0.52, 0.36]; b.position.set(0, (sit ? 0.9 : 1.0) + q.y, 0); b.rotation.set(q.lean, q.turn, q.tilt); set(q); g.updateMatrixWorld(true); const at = (x, y) => g.worldToLocal(b.localToWorld(V(x, y, 0)));
        for (const [s, k, h, r] of [['l', -1, hl, q.rl], ['r', 1, hr, q.rr]]) { hands[s].position.set(...h); hands[s].rotation.z = r; arm[s].userData.to(at(k * 0.48, -0.1), V(...h), V(k * 0.12, -0.1, 0.02)); feet[s].position.set(k * 0.19, 0.055, sit ? 0.42 : 0.05); leg[s].userData.to(at(k * 0.19, -0.38), V(k * 0.19, 0.09, sit ? 0.38 : 0), sit ? V(0, 0.26, 0.22) : V(k * 0.03, 0, 0.03), 0.038); }
    } }; return g;
}
const dotsBar = (x) => ['#ff5f57', '#febc2e', '#28c840'].forEach((c, i) => { x.fillStyle = c; x.beginPath(); x.arc(60 + i * 58, 56, 19, 0, 7); x.fill(); });
const left = (x, s, px, a, b, c) => { x.font = `800 ${px}px Geo`; x.textAlign = 'left'; x.textBaseline = 'middle'; x.fillStyle = c; x.fillText(s, a, b); };
const old = site({ paper: '#c3c3c3', bar: '#0a1f8f', lid: '#9a9a9a', limbs: '#c3c3c3', draw: (x, w, h) => {
    left(x, 'Моят сайт', 58, 34, 58, '#fff'); [0, 1, 2].forEach((i) => { x.fillStyle = '#c3c3c3'; x.fillRect(w - 90 - i * 84, 24, 66, 62); x.fillStyle = '#222'; x.fillRect(w - 74 - i * 84, 66, 34, 8); });
    x.fillStyle = '#12124a'; x.fillRect(24, 130, w - 48, h - 154); x.fillStyle = '#fff'; for (let i = 0; i < 70; i++) x.fillRect(40 + (i * 397) % (w - 90), 145 + (i * 211) % (h - 190), 5, 5); label(x, 'ДОБРЕ ДОШЛИ!!!', 92, w / 2, 196, 900, '#fff200');
    for (let i = 0; i < 20; i++) { x.fillStyle = i % 2 ? '#111' : '#ffcc00'; x.beginPath(); x.moveTo(24 + i * 56, h - 26); x.lineTo(80 + i * 56, h - 26); x.lineTo(110 + i * 56, h - 74); x.lineTo(54 + i * 56, h - 74); x.fill(); }
    x.strokeStyle = 'rgba(255,255,255,.75)'; x.lineWidth = 4; for (let i = 0; i < 6; i++) { const a = Math.PI / 2 + i * 0.314; x.beginPath(); x.moveTo(w - 24, 130); x.lineTo(w - 24 + Math.cos(a) * 250, 130 + Math.sin(a) * 250); x.stroke(); } for (let r = 60; r < 250; r += 48) { x.beginPath(); x.arc(w - 24, 130, r, Math.PI / 2, Math.PI); x.stroke(); } } });
const digits = [3, 4].map((n) => tex(700, 200, (x) => { x.fillStyle = '#0b0b0b'; x.fillRect(0, 0, 700, 200); [...'00000' + n].forEach((c, i) => { x.fillStyle = '#1d1d1d'; x.fillRect(22 + i * 110, 22, 104, 156); label(x, c, 140, 74 + i * 110, 106, 100, c === '0' ? '#2f9a4a' : '#5dff86'); }); }));
const counter = new T.Group(); counter.position.set(0, -0.47, 0.06); old.userData.b.add(counter); const cf = new T.Mesh(new T.PlaneGeometry(0.62, 0.177), new T.MeshBasicMaterial({ map: digits[1], toneMapped: false })); cf.position.z = 0.032; counter.add(box(0.67, 0.21, 0.06, std('#2a2a2a', 0.4), 0, 0, 0), cf);
const host = site({ paper: '#fff6ee', bar: HOT, glasses: true, limbs: '#ffd9c9', draw: (x) => dotsBar(x) });
const pad = new T.Group(); host.add(pad); pad.add(box(0.3, 0.4, 0.03, std('#7a5230'), 0, 0, 0), box(0.25, 0.33, 0.01, std('#ffffff'), 0, -0.01, 0.02));
const lost = site({ paper: '#eef4ff', bar: '#3b6fd8', limbs: '#cfdcf7', draw: (x, w, h) => { dotsBar(x); label(x, '404', 190, w / 2, h - 110, 700, '#3b6fd8'); } });
const pop = site({ paper: '#f3fbf4', bar: '#2f9a6a', limbs: '#cfe9d8', draw: (x) => dotsBar(x) });
{ const c = new T.Group(); c.position.set(0.02, -0.2, 0.2); c.rotation.z = -0.03; pop.userData.b.add(c); c.add(box(1.06, 0.36, 0.03, std('#ffffff', 0.4), 0, 0, 0), picture(1.02, 0.33, tex(1020, 330, (x) => { label(x, 'Приемате ли', 78, 510, 60, 960, INK); label(x, 'бисквитките?', 78, 510, 145, 960, INK); x.fillStyle = '#2f9a6a'; x.beginPath(); x.roundRect(260, 205, 500, 100, 50); x.fill(); label(x, 'ПРИЕМАМ', 60, 510, 258, 420, '#fff'); }), 0, 0, 0.017)); }
const slow = site({ paper: '#ffffff', bar: '#c9ced6', limbs: '#dfe3e8', draw: (x) => dotsBar(x) });
const spin = new T.Group(); spin.position.set(0, 0.62, 0); slow.userData.b.add(spin); const segs = Array.from({ length: 10 }, (_, i) => { const a = (i / 10) * Math.PI * 2, m = new T.Mesh(new T.CapsuleGeometry(0.018, 0.05, 6, 12), new T.MeshBasicMaterial({ color: '#ffffff', toneMapped: false })); m.position.set(Math.sin(a) * 0.1, Math.cos(a) * 0.1, 0); m.rotation.z = -a; spin.add(m); return m; });
const seats = [[host, -1.02, 0.25, 0.75], [lost, -0.62, -1.15, 0.3], [slow, 0.62, -1.15, -0.3], [pop, 1.02, 0.25, -0.75]];
seats.forEach(([g, x, z, r]) => { g.scale.setScalar(0.82); g.position.set(x, 0, z); g.rotation.y = r; chair(x - Math.sin(r) * 0.12, z - Math.cos(r) * 0.12, r).scale.setScalar(0.82); });
old.scale.setScalar(0.82); const oldChair = chair(0, -0.55, 0); oldChair.scale.setScalar(0.82);
const K = kreo(); room.add(K); // Kreo waits in the last row, out of sight until the question
{ const cup = new T.Group(); cup.add(rod(0.05, 0.12, std('#ffffff', 0.4), 0, 0, 0, 0.062), mesh(new T.TorusGeometry(0.035, 0.01, 8, 20), std('#ffffff', 0.4), 0.065, 0, 0)); cup.position.set(0, -0.36, 0.1); K.userData.arms.l.add(cup); }

const END = ev.tag;
function frame(t) {
    const so = speak('old', t), all = speak('all', t), sh = speak('host', t), sl = speak('slow', t), talk = speak('kreo', t), wide = (d = 0) => aim(0, 1.75, 9.6 - d, 0, 1.15, -0.4);
    const reveal = t >= ev.look && t < ev.count - 0.75, late = t >= L.al1.start - 0.25, left3 = t >= ev.count; cf.material.map = digits[left3 ? 0 : 1];
    key.intensity = 1.5; sky.intensity = 0.45; key.position.set(-2.2, 4.8, 5.2); key.target.position.set(0, 0.7, -0.3); room.visible = true;
    const nerv = Math.sin(t * 17) * 0.008, toOld = (x) => (late ? [x > 0 ? -0.2 : 0.8, 0.1] : [x > 0 ? -0.75 : 0.75, 0.15]);
    // the old site: ashamed, then proud, then alone
    const proud = t >= L.as2.start - 0.1 && t < L.as3.start, sad = t >= L.as3.start - 0.05 && t < L.ah2.start, drop = left3 ? Math.exp(-(t - ev.count) * 6) : 0;
    old.position.set(0, 0, 0.35); old.visible = !reveal; 
    old.userData.set({ sit: false, open: so, lids: sad ? 0.35 : blink(t, 0.5), y: nerv + (proud ? 0.03 : 0), tilt: sad ? 0.05 : nerv, look: left3 ? [0, -0.9] : proud ? [0.1, 0.35] : sad ? [0.45, -0.6] : t < L.as1.end ? [Math.sin(t * 3) * 0.4, -0.2] : [0, 0.1], brow: proud ? -0.05 : -0.42, browY: proud ? 0.06 : 0.02, mood: proud || (t > L.ah1.start && t < L.as2.start) ? 0.8 : -0.8,
        hl: proud || t > ev.look ? [-0.42, 0.58, 0.28] : [-0.12, 0.42, 0.34], hr: proud || t > ev.look ? [0.42, 0.58, 0.28] : [0.12, 0.42, 0.34] }); counter.scale.setScalar(1 + 0.3 * drop + (proud ? 0.08 * Math.sin(t * 14) ** 2 : 0));
    // the group
    const impressed = t > L.as2.end - 0.5 && t < L.as3.start + 0.3 ? 0.08 : 0;
    host.userData.set({ open: Math.max(all, sh), lids: blink(t, 1.1), look: toOld(-1), tilt: 0.05 * ease(t, L.ah2.start - 0.2, L.ah2.start), browY: 0.02 + impressed, mood: 0.6, hl: [-0.12, 0.62, 0.4], hr: [0.2, 0.6, 0.42] }); pad.position.set(0.02, 0.68, 0.36); pad.rotation.x = -0.7;
    lost.userData.set({ open: all, lids: blink(t, 1.9), look: [0.75, 0.1 + 0.2 * Math.sin(t * 2)], brow: -0.2, browY: 0.03 + impressed, tilt: -0.05 });
    pop.userData.set({ open: all, lids: blink(t, 0.2), look: toOld(1), brow: 0.05, browY: 0.02 + impressed, tilt: 0.03 });
    const awake = late ? bump(t, L.al1.start - 0.2, 0.3) : 0; slow.userData.set({ open: sl, lids: awake ? 0 : 0.5, look: awake ? [-0.3, 0.1] : [0, 0], brow: 0, browY: 0.07 * awake, mood: awake ? 1 : 0.05, hr: [0.3 + 0.3 * awake, 0.52 + 0.75 * awake + 0.06 * Math.sin(t * 16) * awake, 0.34], tilt: 0.05 * awake });
    spin.visible = !(late && t > L.al1.start - 0.2); segs.forEach((m, i) => { m.material.color.setScalar(1).multiplyScalar(0.25 + 0.75 * ((((i / 10 - t * 0.9) % 1) + 1) % 1)); });
    // Kreo, last row
    K.visible = reveal; const up = ease(t, ev.hand, ev.hand + 0.9) * (1 - ease(t, L.ak1.start - 0.15, L.ak1.start + 0.2)); K.userData.set(t, { x: 0, z: -1.9, talk, look: t < ev.hand ? [Math.sin(t * 5) > 0 ? 0.9 : -0.9, 0] : [0, 0], r: [0, 0, 0.25 + 2.5 * up], l: [-0.75, 0, -0.25], head: [0, 0, -0.08 * up], blink: t < ev.hand }); K.userData.arms.r.scale.y = 1 + 1.2 * up; K.userData.hands.r.scale.y = 1 / (1 + 1.2 * up); // the arm grows over the heads

    if (t < L.ah1.start - 0.12) aim(0, 1.05, lerp(5.9, 5.3, ease(t, 0, L.as1.end)), 0, 0.62, 0.35);
    else if (t < ev.load) { wide(0.3 * ease(t, L.ah1.start, ev.load)); }
    else if (t < L.as2.start - 0.12) { const x = slow.position.x; old.visible = false; aim(x - 0.9, 1.15, lerp(2.75, 2.6, t - ev.load), x, 0.88, -1.1); }
    else if (t < L.as3.start - 0.1) aim(0, 0.95, lerp(5.0, 4.6, ease(t, L.as2.start, L.as2.end)), 0, 0.6, 0.35);
    else if (t < L.ah2.start - 0.12) aim(0, 0.95, 4.5, 0, 0.66, 0.35);
    else if (t < L.ah2.end + 0.35) { old.visible = false; aim(-0.1, 1.05, 4.6, -1.0, 0.74, 0.25); }
    else if (t < ev.look) { wide(); }
    else if (reveal) { const c = t >= L.ak1.start - 0.12; [host, lost, pop, slow].forEach((g) => { g.visible = false; }); aim(0, 1.5, c ? 2.6 : lerp(5.4, 4.4, ease(t, ev.look, L.ak1.start)), 0, c ? 1.28 : 1.12, -1.9); if (!c) seats.forEach(([g], i) => { g.visible = i === 1 || i === 2; }); }
    else if (t < END - 0.02) aim(0, 0.9, lerp(5.0, 4.0, ease(t, ev.count - 0.75, L.as4.end)), 0, 0.55, 0.35);
    else if (!late) wide(0.5);
    else { const x = slow.position.x; aim(x - 0.75, 1.2, 3.4, x, 0.92, -1.1); old.visible = false; }
    if (!reveal) seats.forEach(([g]) => { g.visible = true; }); pop.visible &&= !late; oldChair.visible = old.visible;
}
const TONE = { old: '#ffe14d', all: '#ffffff', host: '#ff8a5f', slow: '#8fd3ff', kreo: '#ff8a5f' };
run(frame, (t) => {
    if (t < L.as1.end + 0.1) hook(['Сбирка на', 'изоставените сайтове']);
    if (t >= ev.load && t < L.as2.start - 0.12) words(['Зарежда' + '.'.repeat(1 + (Math.floor((t - ev.load) * 4) % 3))], 1290, 96, '#8fd3ff');
    subtitles(t, TONE);
    if (t > END && t < L.al1.start - 0.1) { const k = 0.86 + 0.14 * bump(t, END, 0.28); words(['Не оставяйте', 'сайта си сам.'], 1290, 92, '#fff', k); words(['creatiumlab.com'], 1450, 56, '#ff8a5f', k); }
    if (t > L.al1.end + 0.2) words(['creatiumlab.com'], 1300, 64, '#ff8a5f');
}, [[ev.count, 0.08, 0.012], [L.ah1.start, 0.05, 0], [L.ak1.start, 0.06, 0], [L.al1.start, 0.06, 0]], 'rgba(6,8,10,.55)');
