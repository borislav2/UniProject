/*
 * The prop kit of the service stories (service.js): painted panels, cards, icons cut from flat shapes, cables with a moving pulse. White, ink and one orange,
 * no words and no figures in the pictures (the text of a step is real HTML beside the scene), so one set of stills serves both languages.
 */
import {
    BoxGeometry, CanvasTexture, CatmullRomCurve3, ConeGeometry, CylinderGeometry, ExtrudeGeometry, Group, Mesh, MeshBasicMaterial, MeshStandardMaterial, Path, SRGBColorSpace,
    Shape, SphereGeometry, TubeGeometry, Vector3,
} from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { gloss } from './robot.js';

export const INK = '#0C0E12';
export const SLATE = '#2E333E'; // painted dark cards: seen on the light and on the dark page
export const HOT = '#E8431B';
export const GREY = '#DDE0E5';
export const PALE = '#F1F3F5';

export const clamp = (v, lo = 0, hi = 1) => Math.min(hi, Math.max(lo, v));
export const lerp = (a, b, k) => a + (b - a) * k;
export const smooth = (k) => { const c = clamp(k); return c * c * (3 - 2 * c); };
/** The n-th item of a row that appears one after another while k goes from 0 to 1; a small overshoot at the end. */
export const pop = (k, n = 0, count = 1) => {
    const c = clamp(k * (1 + (count - 1) * 0.35) - n * 0.35);

    return c === 0 ? 0.001 : 1 + 2.2 * (c - 1) ** 3 + 1.2 * (c - 1) ** 2;
};
/** 0 to 1 and again, every `every` seconds, shifted by `shift` (0 to 1). */
export const loop = (time, every, shift = 0) => (((time / every + shift) % 1) + 1) % 1;
/** 0 at both ends of a loop, 1 in the middle: things that appear, stay and leave. */
export const stay = (k) => smooth(k / 0.15) * (1 - smooth((k - 0.85) / 0.15));

const shade = (m) => { m.castShadow = true; m.receiveShadow = true; return m; };

/** A canvas texture; draw(p, w, h) gets a small painter that works in pixels of w by h. */
function paint(w, h, draw, scale = 2) {
    const c = document.createElement('canvas');
    c.width = w * scale;
    c.height = h * scale;
    const x = c.getContext('2d');
    x.scale(scale, scale);
    x.lineCap = x.lineJoin = 'round';
    const p = {
        x,
        box(color, a, b, bw, bh, r = 6) { x.fillStyle = color; x.beginPath(); x.roundRect(a, b, bw, bh, r); x.fill(); },
        frame(color, a, b, bw, bh, r = 6, line = 4) { x.strokeStyle = color; x.lineWidth = line; x.beginPath(); x.roundRect(a, b, bw, bh, r); x.stroke(); },
        dot(color, a, b, r) { x.fillStyle = color; x.beginPath(); x.arc(a, b, r, 0, 7); x.fill(); },
        line(color, points, line = 6) { x.strokeStyle = color; x.lineWidth = line; x.beginPath(); points.forEach(([a, b], i) => (i ? x.lineTo(a, b) : x.moveTo(a, b))); x.stroke(); },
        tick(a, b, s = 30, color = HOT) { p.line(color, [[a - s / 2, b], [a - s / 8, b + s / 2.6], [a + s / 2, b - s / 2.4]], s / 4.5); },
        cross(a, b, s = 24, color = '#8A9099') { p.line(color, [[a - s / 2, b - s / 2], [a + s / 2, b + s / 2]], s / 5); p.line(color, [[a + s / 2, b - s / 2], [a - s / 2, b + s / 2]], s / 5); },
        star(a, b, r, color = HOT) {
            x.fillStyle = color;
            x.beginPath();
            for (let i = 0; i < 10; i++) { const q = i % 2 ? r * 0.45 : r; const g = -Math.PI / 2 + (i * Math.PI) / 5; x.lineTo(a + Math.cos(g) * q, b + Math.sin(g) * q); }
            x.closePath();
            x.fill();
        },
        text(rows, a, b, gap = 18, color = GREY, th = 8) { rows.forEach((len, i) => p.box(color, a, b + i * gap, len, th, th / 2)); },
    };
    x.fillStyle = '#fff';
    x.fillRect(0, 0, w, h);
    draw(p, w, h);
    const t = new CanvasTexture(c);
    t.colorSpace = SRGBColorSpace;
    t.anisotropy = 8;

    return t;
}

/** A thin slab with a painted front: card, sheet, screen. px = pixels per unit. */
export function slab(w, h, draw, { depth = 0.03, edge = '#ffffff', px = 220, r = 0.02 } = {}) {
    const side = new MeshStandardMaterial({ color: edge, roughness: 0.4 });
    const front = new MeshBasicMaterial({ map: paint(Math.round(w * px), Math.round(h * px), draw), toneMapped: false });

    return shade(new Mesh(new RoundedBoxGeometry(w, h, depth, 4, Math.min(r, depth / 2.1)), [side, side, side, side, front, side]));
}

/** A framed screen on a foot; its picture sits in front of an ink frame. Returns the group, origin on the floor. */
export function screen(w, h, draw, { y = 1.25, px = 260 } = {}) {
    const g = new Group();
    const dark = new MeshStandardMaterial({ color: '#15171D', roughness: 0.35 });
    const frame = shade(new Mesh(new RoundedBoxGeometry(w + 0.09, h + 0.09, 0.06, 4, 0.025), dark));
    const face = new Mesh(new BoxGeometry(w, h, 0.004), new MeshBasicMaterial({ map: paint(Math.round(w * px), Math.round(h * px), draw), toneMapped: false }));
    frame.position.y = face.position.y = y;
    face.position.z = 0.033;
    const foot = Math.max(0.05, y - h / 2 - 0.02);
    const stem = shade(new Mesh(new CylinderGeometry(0.035, 0.035, foot, 18), new MeshStandardMaterial({ color: '#3A3F49', roughness: 0.4 })));
    stem.position.y = foot / 2;
    const base = shade(new Mesh(new CylinderGeometry(0.26, 0.28, 0.03, 40), new MeshStandardMaterial({ color: '#3A3F49', roughness: 0.4 })));
    base.position.y = 0.016;
    g.add(frame, face, stem, base);

    return g;
}

export const block = (w, h, d, color = '#ffffff', r = 0.03, rough = 0.32) => shade(new Mesh(new RoundedBoxGeometry(w, h, d, 4, Math.min(r, Math.min(w, h, d) / 2.1)), gloss(color, rough)));
export const drum = (r1, r2, h, color = '#ffffff', rough = 0.3) => shade(new Mesh(new CylinderGeometry(r1, r2, h, 44), gloss(color, rough)));
const ball = (r, color = HOT, rough = 0.2) => shade(new Mesh(new SphereGeometry(r, 28, 20), gloss(color, rough)));
export const led = (r, color = '#FF5A33') => new Mesh(new SphereGeometry(r, 14, 10), new MeshBasicMaterial({ color, toneMapped: false }));

function cut(shape, depth, color, rough = 0.25) {
    const geo = new ExtrudeGeometry(shape, { depth, bevelEnabled: true, bevelThickness: 0.012, bevelSize: 0.012, bevelSegments: 3, curveSegments: 20 });
    geo.translate(0, 0, -depth / 2);

    return shade(new Mesh(geo, gloss(color, rough)));
}

export function star(r = 0.16, color = HOT) {
    const s = new Shape();
    for (let i = 0; i < 10; i++) { const q = i % 2 ? r * 0.5 : r; const g = Math.PI / 2 + (i * Math.PI) / 5; if (i) s.lineTo(Math.cos(g) * q, Math.sin(g) * q); else s.moveTo(Math.cos(g) * q, Math.sin(g) * q); }

    return cut(s, 0.05, color);
}

export function shield(size = 0.5, color = HOT) {
    const s = new Shape();
    const w = size * 0.42;
    s.moveTo(0, size * 0.52);
    s.quadraticCurveTo(w * 0.6, size * 0.42, w, size * 0.38);
    s.lineTo(w, 0);
    s.quadraticCurveTo(w * 0.95, -size * 0.36, 0, -size * 0.55);
    s.quadraticCurveTo(-w * 0.95, -size * 0.36, -w, 0);
    s.lineTo(-w, size * 0.38);
    s.quadraticCurveTo(-w * 0.6, size * 0.42, 0, size * 0.52);
    const g = new Group();
    const t = tick(size * 0.42, '#ffffff');
    t.position.z = 0.06;
    g.add(cut(s, 0.07, color), t);

    return g;
}

export function gear(r = 0.24, color = '#ffffff', teeth = 9) {
    const s = new Shape();
    const n = teeth * 4;
    for (let i = 0; i < n; i++) { const q = i % 4 < 2 ? r : r * 0.78; const a = (i / n) * Math.PI * 2; if (i) s.lineTo(Math.cos(a) * q, Math.sin(a) * q); else s.moveTo(q, 0); }
    s.holes.push(new Path().absarc(0, 0, r * 0.34, 0, Math.PI * 2, true));

    return cut(s, 0.07, color, 0.3);
}

export function tick(size = 0.2, color = HOT) {
    const curve = new CatmullRomCurve3([[-0.5, 0], [-0.33, -0.17], [-0.14, -0.36], [0.16, 0.02], [0.5, 0.42]].map(([a, b]) => new Vector3(a * size, b * size, 0)), false, 'catmullrom', 0.05);

    return shade(new Mesh(new TubeGeometry(curve, 30, size * 0.1, 10), gloss(color, 0.25)));
}

export function pin(size = 0.5, color = HOT) {
    const g = new Group();
    const head = ball(size * 0.3, color);
    head.position.y = size * 0.72;
    const tip = shade(new Mesh(new ConeGeometry(size * 0.262, size * 0.6, 40), gloss(color, 0.2)));
    tip.rotation.x = Math.PI;
    tip.position.y = size * 0.3;
    const eye = ball(size * 0.12, '#ffffff');
    eye.position.set(0, size * 0.74, size * 0.23);
    g.add(head, tip, eye);

    return g;
}

export const envelope = (w = 0.6, hot = false) => slab(w, w * 0.64, (p, a, b) => {
    p.box(hot ? HOT : '#ffffff', 0, 0, a, b, 0);
    p.line(hot ? '#ffffff' : INK, [[4, 6], [a / 2, b * 0.56], [a - 4, 6]], a / 34);
    p.frame(hot ? HOT : GREY, 2, 2, a - 4, b - 4, 4, 4);
}, { depth: 0.035, edge: hot ? HOT : '#ffffff', px: 300 });

/** A speech bubble: a rounded card with a tail; draw paints its inside. */
export function bubble(w, h, draw, color = '#ffffff', flip = false) {
    const g = new Group();
    const card = slab(w, h, (p, a, b) => { p.box(color, 0, 0, a, b, 0); draw(p, a, b); }, { depth: 0.05, edge: color, r: 0.024 });
    const tail = shade(new Mesh(new ConeGeometry(0.06, 0.14, 4), new MeshStandardMaterial({ color, roughness: 0.4 })));
    tail.position.set((flip ? -1 : 1) * w * 0.28, -h / 2 - 0.045, 0);
    tail.rotation.x = Math.PI;
    tail.scale.z = 0.35;
    g.add(card, tail);

    return g;
}

/** A phone that stands on its own. */
export function phone(h, draw) {
    const w = h * 0.5;
    const g = new Group();
    const body = shade(new Mesh(new RoundedBoxGeometry(w + 0.07, h + 0.07, 0.08, 5, 0.035), gloss('#15171D', 0.25)));
    const face = new Mesh(new BoxGeometry(w, h, 0.004), new MeshBasicMaterial({ map: paint(Math.round(w * 300), Math.round(h * 300), draw), toneMapped: false }));
    face.position.z = 0.042;
    g.add(body, face);

    return g;
}

/** A cable between two points with a pulse; move(k) puts the pulse at k (0 to 1). */
export function cable(from, to, sag = 0.18, color = '#9AA1AC') {
    const a = new Vector3(...from);
    const b = new Vector3(...to);
    const mid = a.clone().lerp(b, 0.5);
    mid.y -= sag;
    const curve = new CatmullRomCurve3([a, mid, b]);
    const g = new Group();
    const wire = new Mesh(new TubeGeometry(curve, 32, 0.012, 8), new MeshStandardMaterial({ color, roughness: 0.5 }));
    const pulse = led(0.038);
    g.add(wire, pulse);
    g.userData.move = (k) => { curve.getPoint(clamp(k), pulse.position); };
    g.userData.move(0.5);

    return g;
}

/** A lens with a handle, for the checks. */
export function lens(r = 0.17) {
    const g = new Group();
    const ringCurve = new CatmullRomCurve3(Array.from({ length: 24 }, (_, i) => new Vector3(Math.cos((i / 24) * Math.PI * 2) * r, Math.sin((i / 24) * Math.PI * 2) * r, 0)), true);
    const ring = shade(new Mesh(new TubeGeometry(ringCurve, 60, r * 0.13, 10, true), gloss('#15171D', 0.25)));
    const glass = new Mesh(new CylinderGeometry(r, r, 0.01, 40), new MeshBasicMaterial({ color: '#FF7A52', transparent: true, opacity: 0.22, depthWrite: false, toneMapped: false }));
    glass.rotation.x = Math.PI / 2;
    const grip = shade(new Mesh(new CylinderGeometry(r * 0.14, r * 0.17, r * 1.5, 16), gloss(HOT, 0.25)));
    grip.rotation.z = Math.PI / 4;
    grip.position.set(r * 1.22, -r * 1.22, 0);
    g.add(ring, glass, grip);

    return g;
}

export const at = (o, x, y, z = 0, ry = 0) => { o.position.set(x, y, z); o.rotation.y = ry; return o; };
