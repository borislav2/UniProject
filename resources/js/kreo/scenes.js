/*
 * What Kreo shows on every service page: four stations per service, in the order of service_pages.<key>.g_process.
 * kreo: [x, z, turn], l / r: arms [forward (minus is up), out], head: [turn], cam: {x, y, w, h}. build(group) puts the props and returns move(k, time):
 * k = 0 to 1 while the station comes into view, time = seconds for the loops. No words and no figures in the pictures.
 */
import { Group } from 'three';
import { makeRobot } from './robot.js';
import {
    GREY, HOT, INK, PALE, SLATE, at, block, bubble, cable, clamp, drum, envelope, gear, led, lens, lerp, loop, phone, pin, pop, screen, shield, slab, smooth, star, stay, tick,
} from './kit.js';

// Kreo to the right of the props, pointing at them, and the mirrored pose.
const RIGHT = { kreo: [1.45, 0.45, -0.85], l: [-1.5, 0.15], r: [0.05, 0.14], head: [0.22] };
const LEFT = { kreo: [-1.45, 0.45, 0.85], l: [0.05, 0.14], r: [-1.5, 0.15], head: [-0.22] };
const BOTH = { l: [-1.3, 0.1], r: [-1.3, 0.1] };

const size = (o, k) => o.scale.setScalar(Math.max(0.001, k));
const add = (g, ...items) => { g.add(...items); return items; };

function helper(body, x, z, turn, scale = 0.86) {
    const r = makeRobot({ body, eyes: body === 'orange' ? '#ffffff' : '#ECEEF0', mood: 'happy' });
    r.position.set(x, 0, z);
    r.rotation.y = turn;
    r.scale.setScalar(scale);
    r.userData.live = (time, shift = 0) => {
        r.position.y = Math.abs(Math.sin(time * 1.9 + shift)) * 0.02;
        r.userData.head.rotation.z = Math.sin(time * 1.3 + shift) * 0.05;
        r.userData.eyes.scale.y = ((time + shift) % 4.1) < 0.13 ? 0.12 : 1;
    };

    return r;
}

function rack(units = 4, color = '#15171D') {
    const g = new Group();
    const lamps = [];
    const body = block(0.86, units * 0.3 + 0.14, 0.6, color, 0.04, 0.35);
    body.position.y = (units * 0.3 + 0.14) / 2;
    g.add(body);
    for (let i = 0; i < units; i++) {
        const face = block(0.74, 0.22, 0.04, '#F2F3F5', 0.015, 0.4);
        face.position.set(0, 0.22 + i * 0.3, 0.3);
        g.add(face);
        for (let n = 0; n < 3; n++) { const l = led(0.018, n ? '#9AA1AC' : '#FF5A33'); l.position.set(0.18 + n * 0.07, 0.22 + i * 0.3, 0.326); g.add(l); if (!n) lamps.push(l); }
        for (let n = 0; n < 4; n++) { const s = block(0.05, 0.09, 0.01, '#C9CDD3', 0.004, 0.5); s.position.set(-0.28 + n * 0.08, 0.22 + i * 0.3, 0.324); g.add(s); }
    }
    g.userData.live = (time) => lamps.forEach((l, i) => l.scale.setScalar(0.8 + 0.7 * smooth(Math.sin(time * 4 + i * 1.7) * 0.5 + 0.5)));

    return g;
}

const siteCard = (w = 0.62, hot = false) => slab(w, w * 0.72, (p, a, b) => {
    p.box(hot ? HOT : INK, 0, 0, a, b * 0.16, 0);
    p.box(hot ? '#F9C9BD' : GREY, a * 0.08, b * 0.28, a * 0.38, b * 0.3, 5);
    p.text([a * 0.36, a * 0.28, a * 0.32], a * 0.54, b * 0.3, b * 0.12, GREY, b * 0.055);
    p.box(HOT, a * 0.08, b * 0.72, a * 0.3, b * 0.13, 4);
}, { px: 320 });

// ---- AI agents

const aiTask = {
    ...RIGHT, cam: { w: 3.9 },
    build(g) {
        const kinds = [
            (p, a, b) => { p.frame(INK, a * 0.3, b * 0.2, a * 0.4, b * 0.34, 6, 5); p.line(INK, [[a * 0.3, b * 0.22], [a * 0.5, b * 0.4], [a * 0.7, b * 0.22]], 5); },
            (p, a, b) => { p.box('#ffffff', a * 0.28, b * 0.16, a * 0.44, b * 0.34, 10); p.dot(HOT, a * 0.4, b * 0.33, 5); p.dot(HOT, a * 0.5, b * 0.33, 5); p.dot(HOT, a * 0.6, b * 0.33, 5); p.frame('#ffffff', a * 0.28, b * 0.16, a * 0.44, b * 0.34, 10, 4); },
            (p, a, b) => { p.frame(INK, a * 0.32, b * 0.16, a * 0.36, b * 0.38, 4, 5); p.text([a * 0.22, a * 0.16, a * 0.22], a * 0.39, b * 0.25, b * 0.09, INK, 4); },
            (p, a, b) => { p.frame(INK, a * 0.31, b * 0.18, a * 0.38, b * 0.36, 6, 5); p.line(INK, [[a * 0.31, b * 0.29], [a * 0.69, b * 0.29]], 5); p.dot(INK, a * 0.42, b * 0.41, 4); p.dot(INK, a * 0.56, b * 0.41, 4); },
            (p, a, b) => { p.dot(INK, a * 0.5, b * 0.26, 12); p.box(INK, a * 0.36, b * 0.38, a * 0.28, b * 0.16, 14); },
            (p, a, b) => { p.line(INK, [[a * 0.34, b * 0.5], [a * 0.34, b * 0.36]], 9); p.line(INK, [[a * 0.5, b * 0.5], [a * 0.5, b * 0.2]], 9); p.line(INK, [[a * 0.66, b * 0.5], [a * 0.66, b * 0.3]], 9); },
        ];
        const cards = kinds.map((icon, i) => {
            const hot = i === 1;
            const c = slab(0.62, 0.74, (p, a, b) => { if (hot) p.box(HOT, 0, 0, a, b, 0); icon(p, a, b); p.text([a * 0.56, a * 0.38], a * 0.2, b * 0.68, b * 0.11, hot ? '#F9C9BD' : GREY, 8); }, { depth: 0.05, edge: hot ? HOT : '#ffffff', px: 300 });
            c.userData.home = [-1.25 + (i % 3) * 0.76, i < 3 ? 1.62 : 0.78, -0.25];
            add(g, c);

            return c;
        });

        return (k, time) => cards.forEach((c, i) => {
            const [x, y, z] = c.userData.home;
            const chosen = i === 1;
            const lift = chosen ? smooth(Math.sin(time * 1.2) * 0.5 + 0.7) : 0;
            c.position.set(x, y + Math.sin(time * 1.1 + i) * 0.018, z + lift * 0.45);
            c.rotation.y = chosen ? 0.16 * lift : 0;
            size(c, pop(k, i, 6) * (1 + lift * 0.14));
        });
    },
};

const aiConnect = {
    kreo: [0, 0.3, 0], l: [-0.5, 1.15], r: [-0.5, 1.15], head: [0], cam: { x: 0, w: 4.3, h: 2.8, y: 1.08 },
    build(g) {
        const icons = [
            (p, a, b) => { p.frame(INK, a * 0.24, b * 0.26, a * 0.52, b * 0.5, 8, 6); p.line(INK, [[a * 0.24, b * 0.42], [a * 0.76, b * 0.42]], 6); p.tick(a * 0.5, b * 0.59, a * 0.2); },
            (p, a, b) => { p.frame(INK, a * 0.2, b * 0.3, a * 0.6, b * 0.42, 6, 6); p.line(INK, [[a * 0.2, b * 0.32], [a * 0.5, b * 0.54], [a * 0.8, b * 0.32]], 6); },
            (p, a, b) => { p.dot(INK, a * 0.5, b * 0.38, a * 0.12); p.box(INK, a * 0.28, b * 0.55, a * 0.44, b * 0.2, a * 0.1); },
            (p, a, b) => { p.box(HOT, a * 0.2, b * 0.26, a * 0.6, b * 0.38, 14); p.line(HOT, [[a * 0.36, b * 0.6], [a * 0.32, b * 0.76], [a * 0.5, b * 0.62]], 8); p.dot('#fff', a * 0.36, b * 0.45, 5); p.dot('#fff', a * 0.5, b * 0.45, 5); p.dot('#fff', a * 0.64, b * 0.45, 5); },
        ];
        const spots = [[-1.45, 1.72], [-1.45, 0.72], [1.45, 1.72], [1.45, 0.72]];
        const tiles = icons.map((icon, i) => add(g, at(slab(0.64, 0.64, icon, { depth: 0.1, px: 300, r: 0.045 }), spots[i][0], spots[i][1], -0.1, spots[i][0] < 0 ? 0.25 : -0.25))[0]);
        const wires = spots.map(([x, y]) => add(g, cable([Math.sign(x) * 1.12, y, -0.1], [Math.sign(x) * 0.3, 0.78, 0.2], 0.12))[0]);

        return (k, time) => {
            tiles.forEach((o, i) => { size(o, pop(k, i, 4)); o.position.y = spots[i][1] + Math.sin(time * 1.2 + i * 1.4) * 0.025; });
            wires.forEach((w, i) => { w.visible = k > 0.7; w.userData.move(i % 2 ? loop(time, 1.8, i * 0.21) : 1 - loop(time, 1.8, i * 0.21)); });
        };
    },
};

const aiTeach = {
    ...RIGHT, kreo: [0.62, -0.1, -0.55], cam: { w: 4.3, x: 0.1 },
    build(g) {
        add(g, at(screen(1.55, 1.05, (p, a, b) => {
            [0, 1, 2].forEach((i) => {
                const y = b * (0.14 + i * 0.27);
                p.box(PALE, a * 0.06, y, a * 0.88, b * 0.2, 10);
                p.dot(i === 1 ? HOT : INK, a * 0.15, y + b * 0.1, 11);
                p.text([a * 0.42, a * 0.3], a * 0.24, y + b * 0.055, 18, '#C3C8D0', 8);
                p.tick(a * 0.85, y + b * 0.1, 26);
            });
        }, { y: 1.42 }), -0.55, 0, -0.65, 0.12));
        const pupils = [add(g, helper('ink', -1.35, 0.75, 0.75, 0.8))[0], add(g, helper('orange', 1.75, 0.6, -1.0, 0.8))[0]];
        const book = add(g, at(slab(0.42, 0.3, (p, a, b) => { p.text([a * 0.34, a * 0.28, a * 0.34], a * 0.08, b * 0.24, b * 0.2, GREY, 8); p.text([a * 0.34, a * 0.34, a * 0.22], a * 0.56, b * 0.24, b * 0.2, GREY, 8); p.line(INK, [[a / 2, 4], [a / 2, b - 4]], 4); }), -1.08, 0.72, 1.05, 0.5))[0];
        book.rotation.x = -0.7;
        const idea = add(g, bubble(0.4, 0.3, (p, a, b) => p.tick(a / 2, b / 2, 46, '#ffffff'), HOT))[0];

        return (k, time) => {
            pupils.forEach((r, i) => { size(r, 0.8 * pop(k, i, 2)); r.userData.live(time, i * 2); });
            size(book, pop(k));
            const s = loop(time, 5);
            const who = pupils[Math.floor(time / 5) % 2];
            idea.position.set(who.position.x, 1.62 + smooth(s * 3) * 0.08, who.position.z);
            size(idea, stay(s) * k);
        };
    },
};

const aiLaunch = {
    ...LEFT, kreo: [-1.55, 0.2, 0.85], cam: { w: 4.4, x: 0 },
    build(g) {
        const desk = add(g, at(block(1.5, 0.07, 0.7), 0.75, 0.62, 0.15))[0];
        [-0.68, 0.68].forEach((x) => add(g, at(block(0.07, 0.6, 0.6), 0.75 + x, 0.3, 0.15)));
        const agent = add(g, helper('orange', 0.75, -0.4, 0, 1))[0];
        add(g, at(slab(0.62, 0.38, (p, a, b) => { p.box(SLATE, 0, 0, a, b, 0); p.box(HOT, a * 0.38, b * 0.36, a * 0.24, b * 0.28, 8); }, { edge: SLATE }), 0.75, 0.85, 0.3)).forEach((o) => { o.rotation.x = -0.15; });
        const asks = [0, 1, 2].map((i) => add(g, bubble(0.58, 0.32, (p, a, b) => p.text([a * 0.68, a * 0.44], a * 0.14, b * 0.28, b * 0.26, GREY, 10), '#ffffff'))[0]);
        const done = [0, 1, 2].map((i) => add(g, bubble(0.36, 0.3, (p, a, b) => p.tick(a / 2, b / 2, 44, '#ffffff'), HOT, true))[0]);
        const glass = add(g, at(lens(0.2), -0.72, 1.15, 0.75))[0];

        return (k, time) => {
            size(desk, 1);
            agent.userData.live(time);
            glass.position.y = 1.15 + Math.sin(time * 1.4) * 0.05;
            size(glass, pop(k));
            asks.forEach((o, i) => { const s = loop(time, 4.5, i / 3); o.position.set(-0.32 + i * 0.04, 0.95 + s * 1.25, 0.05); size(o, stay(s) * k); });
            done.forEach((o, i) => { const s = loop(time, 4.5, i / 3 - 0.12); o.position.set(1.72 - i * 0.04, 0.9 + s * 1.25, 0.05); size(o, stay(s) * k); });
        };
    },
};

// ---- Google Shopping

const product = (color = HOT) => {
    // A shopping box with a lid band: any product, not one brand.
    const g = new Group();
    const b = block(0.44, 0.38, 0.36, '#ffffff', 0.03);
    const band = block(0.45, 0.09, 0.37, color, 0.02);
    band.position.y = 0.08;
    g.add(b, band);

    return g;
};

const shopReview = {
    ...RIGHT, cam: { w: 4 },
    build(g) {
        const board = at(screen(2.1, 1.35, (p, a, b) => {
            p.box(INK, 0, 0, a, b * 0.12, 0);
            p.dot(HOT, a * 0.05, b * 0.06, 8);
            [0, 1, 2, 3].forEach((i) => { const y = b * (0.17 + i * 0.205); p.box(PALE, a * 0.04, y, a * 0.92, b * 0.175, 8); p.box('#ffffff', a * 0.06, y + 8, b * 0.13, b * 0.13, 6); p.text([a * 0.34, a * 0.2], a * 0.2, y + b * 0.05, 18, '#C3C8D0', 8); });
        }, { y: 1.3 }), -0.4, 0, -0.35, 0.1);
        add(g, board);
        const marks = [0, 1, 2, 3].map((i) => { const y = 1.3 + 1.35 * (0.5 - 0.17 - i * 0.205 - 0.0875); const bad = led(0.055, '#A9AFB9'); const good = tick(0.17); [bad, good].forEach((m) => { m.position.set(0.78, y, 0.08); board.add(m); }); return [bad, good]; });
        const glass = add(g, lens(0.2))[0];

        return (k, time) => {
            const s = loop(time, 7);
            const row = clamp(s * 5.2, 0, 4);
            marks.forEach(([bad, good], i) => { const ok = smooth((row - i - 0.55) * 5); size(bad, 1 - ok); size(good, pop(ok)); });
            glass.position.set(0.28 + Math.sin(time * 1.5) * 0.05, lerp(1.72, 0.9, clamp(row / 3)), 0.12);
            size(glass, pop(k));
        };
    },
};

const shopData = {
    ...LEFT, cam: { w: 4.1, x: 0 },
    build(g) {
        const stand = add(g, at(drum(0.55, 0.6, 0.3), 0.55, 0.15, 0))[0];
        const box = add(g, product())[0];
        const tags = [[-0.42, 1.72], [1.42, 1.72], [-0.36, 0.86], [1.5, 0.92]].map(([x, y], i) => {
            const o = slab(0.6, 0.26, (p, a, b) => { p.dot(INK, a * 0.12, b / 2, 7); if (i === 3) { [HOT, INK, '#A9AFB9'].forEach((c, n) => p.dot(c, a * (0.36 + n * 0.2), b / 2, 15)); } else if (i === 2) { [0, 1, 2, 3, 4].forEach((n) => p.line(INK, [[a * (0.3 + n * 0.14), b * 0.72], [a * (0.3 + n * 0.14), b * (n % 2 ? 0.48 : 0.28)]], 5)); } else p.text(i ? [a * 0.52, a * 0.34] : [a * 0.56], a * 0.26, b * (i ? 0.3 : 0.42), b * 0.28, i ? GREY : INK, i ? 9 : 13); }, { px: 320 });
            o.userData.home = [x, y];
            add(g, o);

            return o;
        });
        const wires = tags.map((o) => { const [x, y] = o.userData.home; const w = cable([x + (x < 0.55 ? 0.3 : -0.3), y, 0], [x < 0.55 ? 0.24 : 0.86, 1.02, 0.1], 0.03); add(g, w); return w; });

        return (k, time) => {
            size(stand, 1);
            box.position.set(0.55, 0.72 + Math.sin(time * 1.4) * 0.04, 0);
            box.rotation.y = time * 0.6;
            size(box, 1.5);
            tags.forEach((o, i) => { const [x, y] = o.userData.home; o.position.set(x, y + Math.sin(time * 1.3 + i) * 0.02, 0); size(o, pop(k, i, 4)); });
            wires.forEach((w, i) => { w.visible = k > 0.75; w.userData.move(loop(time, 2, i / 4)); });
        };
    },
};

const shopBudget = {
    ...RIGHT, kreo: [1.75, 0.5, -0.8], cam: { w: 4.4, x: 0.15 },
    build(g) {
        const heights = [0.5, 1.05, 0.75];
        const cols = heights.map((h, i) => {
            const x = -1.25 + i * 0.82;
            const hot = i === 1;
            const base = add(g, at(block(0.62, h, 0.6, hot ? HOT : '#ffffff'), x, h / 2, 0))[0];
            const items = [0, 1].map((n) => { const o = product(hot ? INK : '#A9AFB9'); o.position.set(x, h + 0.16 + n * 0.32, 0); o.scale.setScalar(0.8); o.rotation.y = n * 0.25; add(g, o); return o; });

            return { base, items, x, h };
        });
        const coins = Array.from({ length: 6 }, () => { const c = drum(0.095, 0.095, 0.03, HOT, 0.2); c.rotation.x = Math.PI / 2; add(g, c); return c; });

        return (k, time) => {
            cols.forEach((c, i) => { const s = smooth(k * 1.6 - i * 0.2); c.base.scale.y = Math.max(0.01, s); c.base.position.y = (c.h * s) / 2; c.items.forEach((o, n) => { size(o, 0.8 * pop(clamp((k - 0.4) / 0.6), i + n, 4)); }); });
            coins.forEach((o, i) => { const s = loop(time, 3, i / 6); const col = cols[[1, 1, 2, 1, 0, 1][i]]; o.position.set(col.x + Math.sin(i * 9) * 0.08, lerp(2.5, col.h + 0.8, s * s), 0.05); o.rotation.z = time * 3 + i; size(o, stay(s) * k); });
        };
    },
};

const bars = (g, x0, z, heights, step = 0.36, w = 0.24) => heights.map((h, i) => { const o = block(w, 1, w, i === heights.length - 1 ? HOT : '#ffffff', 0.03); o.position.set(x0 + i * step, 0, z); o.userData.h = h; g.add(o); return o; });
const grow = (list, k, time) => list.forEach((o, i) => { const s = smooth(k * 1.8 - i * 0.16) * (1 + Math.sin(time * 1.6 + i) * 0.02); o.scale.y = Math.max(0.01, o.userData.h * s); o.position.y = o.scale.y / 2; });

const shopMeasure = {
    ...LEFT, kreo: [-1.6, 0.45, 0.75], cam: { w: 4.4, x: 0 },
    build(g) {
        const list = bars(g, -0.55, -0.1, [0.4, 0.62, 0.8, 1.12, 1.5]);
        const bag = add(g, new Group())[0];
        bag.add(at(block(0.6, 0.62, 0.32, INK, 0.05), 0, 0.31, 0));
        const loopTop = lens(0.15).children[0];
        loopTop.position.set(0, 0.66, 0);
        bag.add(loopTop);
        const face = tick(0.24);
        face.position.set(0, 0.32, 0.18);
        bag.add(face);
        bag.position.set(1.7, 0, 0.35);
        const coins = Array.from({ length: 4 }, () => { const c = drum(0.1, 0.1, 0.03, HOT, 0.2); c.rotation.x = Math.PI / 2; add(g, c); return c; });

        return (k, time) => {
            grow(list, k, time);
            size(bag, pop(k));
            coins.forEach((o, i) => { const s = loop(time, 3.2, i / 4); o.position.set(lerp(0.9, 1.7, s), 1.62 + Math.sin(s * Math.PI) * 0.45 - s * 0.95, 0.35 * s); o.rotation.z = time * 3; size(o, stay(s) * k); });
        };
    },
};

// ---- Software

const softMap = {
    ...RIGHT, cam: { w: 4 },
    build(g) {
        add(g, at(slab(2.25, 1.45, (p, a, b) => p.frame(PALE, 4, 4, a - 8, b - 8, 8, 6), { depth: 0.05, px: 160 }), -0.4, 1.32, -0.45, 0.08));
        [-1.3, 0.5].forEach((x) => add(g, at(drum(0.02, 0.02, 0.62, '#3A3F49'), x, 0.31, -0.45)));
        const spots = [[-1.12, 1.72], [-0.4, 1.72], [0.32, 1.72], [0.32, 1.02], [-0.4, 1.02], [-1.12, 1.02]];
        const notes = spots.map(([x, y], i) => add(g, at(slab(0.42, 0.36, (p, a, b) => { p.box(i % 5 === 0 ? HOT : i % 2 ? '#E7E9EC' : INK, 0, 0, a, b, 0); p.text([a * 0.62, a * 0.42], a * 0.18, b * 0.3, b * 0.25, i % 5 === 0 ? '#F9C9BD' : i % 2 ? '#A9AFB9' : '#5B616C', 9); }, { px: 300, edge: i % 5 === 0 ? HOT : i % 2 ? '#E7E9EC' : INK }), x, y, -0.36, 0.08))[0]);
        const wires = spots.slice(0, 5).map(([x, y], i) => { const [u, v] = spots[i + 1]; return add(g, cable([x, y, -0.33], [u, v, -0.33], 0, '#6B717C'))[0]; });

        return (k, time) => {
            notes.forEach((o, i) => size(o, pop(k, i, 6)));
            const run = loop(time, 5) * 5;
            wires.forEach((w, i) => { w.visible = k > 0.8; w.children[1].visible = Math.floor(run) === i; w.userData.move(run - i); });
        };
    },
};

const softProto = {
    ...LEFT, cam: { w: 4.1, x: 0 },
    build(g) {
        const wire = (p, a, b) => { p.frame('#A9AFB9', a * 0.06, b * 0.07, a * 0.88, b * 0.86, 8, 4); p.line('#A9AFB9', [[a * 0.06, b * 0.22], [a * 0.94, b * 0.22]], 4); };
        add(g, at(screen(1.85, 1.2, wire, { y: 1.3 }), 0.5, 0, -0.35, -0.12));
        const parts = [[-0.42, 1.18, 0.6, 0.62, HOT], [0.36, 1.4, 0.78, 0.2, INK], [0.24, 1.12, 0.54, 0.16, '#C9CDD3'], [0.36, 0.9, 0.78, 0.12, '#E1E4E8']].map(([x, y, w, h, c]) => { const o = block(w, h, 0.06, c, 0.02); const q = new Group(); q.position.set(0.5, 0, -0.35); q.rotation.y = -0.12; o.userData.home = [x, y]; q.add(o); add(g, q); return o; });
        const hand = add(g, at(phone(0.8, (p, a, b) => { p.box(INK, 0, 0, a, b * 0.12, 0); p.box(HOT, a * 0.1, b * 0.2, a * 0.8, b * 0.24, 6); p.text([a * 0.7, a * 0.5], a * 0.1, b * 0.52, b * 0.08, GREY, 8); p.box(INK, a * 0.1, b * 0.76, a * 0.8, b * 0.12, 6); }), 1.72, 0.62, 0.55, -0.4))[0];

        return (k, time) => {
            parts.forEach((o, i) => { const [x, y] = o.userData.home; const s = smooth(k * 1.8 - i * 0.2); const nudge = stay(clamp(loop(time, 8, -i / 4) * 4)) * (loop(time, 8, -i / 4) < 0.25 ? 1 : 0); o.position.set(x, y, 0.08 + (1 - s) * 0.9 + nudge * 0.16); size(o, Math.max(0.001, s)); });
            size(hand, pop(k));
            hand.position.y = 0.62 + Math.sin(time * 1.4) * 0.03;
        };
    },
};

const softBuild = {
    ...RIGHT, ...BOTH, kreo: [1.55, 0.5, -0.85], cam: { w: 4.2, x: 0.05 },
    build(g) {
        const plan = [[-0.95, 0.25, INK], [-0.4, 0.25, '#ffffff'], [0.15, 0.25, '#ffffff'], [-0.95, 0.8, '#ffffff'], [-0.4, 0.8, HOT], [0.15, 0.8, INK], [-0.4, 1.35, '#ffffff']];
        const cubes = plan.map(([x, y, c], i) => { const o = block(0.52, 0.52, 0.52, c, 0.05); o.userData.home = [x, y]; add(g, o); return o; });
        const icon = tick(0.26, '#ffffff');
        icon.position.z = 0.29;
        cubes[4].add(icon);
        const cog = gear(0.17, HOT);
        cog.position.z = 0.29;
        cubes[0].add(cog);
        const cog2 = gear(0.17, INK);
        cog2.position.z = 0.29;
        cubes[2].add(cog2);

        return (k, time) => {
            const top = loop(time, 4.5);
            cubes.forEach((o, i) => {
                const [x, y] = o.userData.home;
                const s = smooth(k * 2 - i * 0.14);
                const last = i === cubes.length - 1 ? 1 - smooth(clamp((top - 0.1) / 0.25)) : 0;
                o.position.set(x, y + (1 - s) * 1.6 + last * 0.55, 0);
                o.rotation.y = last * 0.6;
                size(o, clamp(s * 1.5, 0.001, 1));
            });
            cog.rotation.z = time * 0.8;
            cog2.rotation.z = -time * 0.8;
        };
    },
};

const softStart = {
    ...LEFT, kreo: [-1.75, 0.35, 0.85], cam: { w: 4.6, x: 0 },
    build(g) {
        const board = at(screen(1.95, 1.2, (p, a, b) => {
            p.box(INK, 0, 0, a * 0.18, b, 0);
            [0, 1, 2, 3].forEach((i) => p.dot(i ? '#5B616C' : HOT, a * 0.09, b * (0.16 + i * 0.18), 9));
            [0, 1, 2].forEach((i) => p.box(i ? PALE : '#FBE3DC', a * (0.23 + i * 0.25), b * 0.1, a * 0.22, b * 0.28, 8));
            p.line(HOT, [[a * 0.24, b * 0.84], [a * 0.38, b * 0.72], [a * 0.52, b * 0.76], [a * 0.68, b * 0.58], [a * 0.92, b * 0.48]], 8);
        }, { y: 1.42 }), 0.05, 0, -0.75, 0.02);
        add(g, board);
        const team = [add(g, helper('ink', 0.72, 0.35, -0.75, 0.86))[0], add(g, helper('orange', 1.62, 0.2, -0.95, 0.86))[0]];
        const oks = team.map(() => add(g, bubble(0.36, 0.3, (p, a, b) => p.tick(a / 2, b / 2, 44, '#ffffff'), HOT, true))[0]);

        return (k, time) => {
            team.forEach((r, i) => { size(r, 0.86 * pop(k, i, 2)); r.userData.live(time, i * 1.7); r.userData.arms.r.rotation.x = -0.4 - Math.sin(time * 2 + i) * 0.2; });
            oks.forEach((o, i) => { const s = loop(time, 5, i / 2); o.position.set(team[i].position.x + 0.1, 1.72 + s * 0.08, team[i].position.z); size(o, stay(s) * k); });
        };
    },
};

// ---- SEO and AI visibility

const seoReview = {
    ...RIGHT, cam: { w: 4 },
    build(g) {
        add(g, at(screen(2.05, 1.35, (p, a, b) => {
            p.box(INK, 0, 0, a, b * 0.12, 0);
            p.box(PALE, a * 0.05, b * 0.2, a * 0.42, b * 0.44, 8);
            p.text([a * 0.4, a * 0.34, a * 0.38, a * 0.22], a * 0.54, b * 0.23, b * 0.11, GREY, 11);
            [0, 1, 2].forEach((i) => p.box(PALE, a * (0.05 + i * 0.31), b * 0.72, a * 0.28, b * 0.2, 8));
            p.box(HOT, a * 0.54, b * 0.66 - 22, a * 0.2, 20, 4);
        }, { y: 1.3 }), -0.4, 0, -0.35, 0.08));
        const spots = [[-0.95, 1.4], [0.18, 1.52], [-1.02, 0.78], [0.22, 0.78]];
        const marks = spots.map(([x, y]) => add(g, at(tick(0.22), x, y, -0.18))[0]);
        const glass = add(g, lens(0.26))[0];

        return (k, time) => {
            const s = loop(time, 8) * 4;
            const i = Math.floor(s);
            const f = smooth((s - i) * 1.6);
            const [ax, ay] = spots[(i + 3) % 4];
            const [bx, by] = spots[i];
            glass.position.set(lerp(ax, bx, f), lerp(ay, by, f), 0.1);
            size(glass, pop(k));
            marks.forEach((m, n) => { const own = i > n || (i === n && f > 0.9); m.userData.s = own ? 1 : 0; size(m, own ? pop(clamp((s - n - 0.55) * 4)) : 0.001); });
        };
    },
};

const seoContent = {
    ...LEFT, cam: { w: 4.2, x: 0 },
    build(g) {
        const asks = [0, 1, 2].map((i) => add(g, bubble(0.5, 0.42, (p, a, b) => {
            const x = p.x;
            x.fillStyle = '#ffffff';
            x.font = `600 ${b * 0.72}px Onest, sans-serif`;
            x.textAlign = 'center';
            x.fillText('?', a / 2, b * 0.76);
        }, i === 1 ? HOT : SLATE))[0]);
        const pages = [0, 1, 2].map((i) => add(g, slab(0.72, 0.98, (p, a, b) => {
            p.box(i === 1 ? HOT : INK, a * 0.1, b * 0.08, a * 0.62, 16, 4);
            p.box(PALE, a * 0.1, b * 0.2, a * 0.8, b * 0.24, 6);
            p.text([a * 0.8, a * 0.72, a * 0.8, a * 0.5], a * 0.1, b * 0.52, b * 0.085, GREY, 9);
            p.tick(a * 0.8, b * 0.88, 28);
        }))[0]);

        return (k, time) => {
            asks.forEach((o, i) => { o.position.set(-0.3 + i * 0.86, 1.98 + Math.sin(time * 1.6 + i * 1.3) * 0.04, -0.05); size(o, pop(k, i, 3)); });
            pages.forEach((o, i) => { const s = smooth(k * 1.8 - 0.3 - i * 0.2); o.position.set(-0.3 + i * 0.86, lerp(0.2, 0.98, s) + Math.sin(time * 1.2 + i) * 0.02, lerp(0.9, 0, s)); o.rotation.set((1 - s) * -1.2, 0.05 * (1 - i), 0); size(o, Math.max(0.001, s)); });
        };
    },
};

const seoTech = {
    ...RIGHT, kreo: [1.72, 0.45, -0.85], cam: { w: 4.3, x: 0.15 },
    build(g) {
        add(g, at(screen(1.7, 1.25, (p, a, b) => {
            p.box(INK, 0, 0, a, b, 0);
            const rows = [[0.08, 0.2, HOT], [0.14, 0.36, '#ECEEF0'], [0.2, 0.26, '#7D8490'], [0.2, 0.44, '#7D8490'], [0.14, 0.3, '#ECEEF0'], [0.2, 0.36, HOT], [0.14, 0.18, '#ECEEF0'], [0.08, 0.14, HOT]];
            rows.forEach(([x, w, c], i) => p.box(c, a * x, b * (0.12 + i * 0.1), a * w, 10, 5));
        }, { y: 1.3 }), -0.75, 0, -0.4, 0.14));
        const cogs = [[0.55, 1.62, 0.36, HOT, 1], [0.98, 1.2, 0.27, '#ffffff', -1.33], [0.42, 0.98, 0.24, INK, -1.5]].map(([x, y, r, c, v]) => { const o = gear(r, c); o.userData.v = v; add(g, at(o, x, y, -0.15)); return o; });
        const cubes = [0, 1, 2].map((i) => add(g, block(0.2, 0.2, 0.2, i % 2 ? HOT : '#ffffff', 0.03))[0]);

        return (k, time) => {
            cogs.forEach((o, i) => { size(o, pop(k, i, 3)); o.rotation.z = time * 0.7 * o.userData.v; });
            cubes.forEach((o, i) => { const s = loop(time, 2.4, i / 3); o.position.set(lerp(-1.6, 0.9, s), 0.32 + Math.abs(Math.sin(s * Math.PI * 3)) * 0.12, 0.7); o.rotation.y = s * 4; size(o, stay(s) * k); });
        };
    },
};

const seoTrust = {
    ...LEFT, kreo: [-1.75, 0.5, 0.85], cam: { w: 4.6, x: 0.05, y: 1.1, h: 2.8 },
    build(g) {
        const main = add(g, at(siteCard(1.0, true), 0.5, 1.15, 0))[0];
        const spots = [[-0.55, 1.95], [1.55, 1.95], [-0.5, 0.45], [1.6, 0.5], [0.5, 2.15], [0.55, 0.22]];
        const others = spots.map(([x, y], i) => add(g, at(siteCard(0.5), x, y, -0.2 - (i % 2) * 0.15))[0]);
        const wires = spots.map(([x, y]) => add(g, cable([x, y, -0.15], [0.5 + Math.sign(x - 0.5) * 0.3, 1.15 + Math.sign(y - 1.1) * 0.25, -0.05], 0))[0]);
        const s1 = add(g, at(star(0.17), 0.95, 1.55, 0.12))[0];

        return (k, time) => {
            size(main, 1 + Math.sin(time * 2) * 0.012);
            others.forEach((o, i) => { o.position.y = spots[i][1] + Math.sin(time * 1.1 + i * 2) * 0.015; size(o, pop(k, i, 6)); });
            wires.forEach((w, i) => { w.visible = k > 0.75; w.userData.move(loop(time, 2.2, i / 6)); });
            size(s1, pop(k));
            s1.rotation.y = Math.sin(time * 1.5) * 0.6;
        };
    },
};

// ---- Google profile and reviews

const mapTile = (w, h) => slab(w, h, (p, a, b) => {
    p.box('#EDEFF2', 0, 0, a, b, 0);
    p.box('#DCE1E6', a * 0.62, b * 0.08, a * 0.3, b * 0.3, 14);
    p.box('#E2E6EA', a * 0.08, b * 0.62, a * 0.24, b * 0.28, 14);
    [[[0, 0.46], [0.4, 0.5], [1, 0.42]], [[0.42, 0], [0.4, 0.5], [0.5, 1]], [[0, 0.2], [0.42, 0.24]], [[0.46, 0.76], [1, 0.7]]].forEach((r) => p.line('#ffffff', r.map(([x, y]) => [a * x, b * y]), 20));
}, { depth: 0.06, px: 200 });

const mapReview = {
    ...RIGHT, cam: { w: 4.1 },
    build(g) {
        const map = add(g, at(mapTile(2.4, 1.7), -0.35, 0.72, -0.05))[0];
        map.rotation.x = -0.95;
        const spots = [[-1.15, 0.86, -0.1], [-0.35, 0.98, -0.2], [0.42, 0.9, -0.15]];
        const pins = spots.map(([x, y, z], i) => add(g, at(pin(i === 1 ? 0.85 : 0.42, i === 1 ? HOT : '#A9AFB9'), x, y, z))[0]);
        const glass = add(g, lens(0.2))[0];
        const ok = add(g, tick(0.3))[0];

        return (k, time) => {
            pins.forEach((o, i) => { const s = pop(k, i, 3); size(o, s); o.position.y = spots[i][1] + (i === 1 ? Math.abs(Math.sin(time * 2)) * 0.07 : 0) + (1 - clamp(s)) * 0.8; });
            glass.position.set(-0.75 + Math.sin(time * 0.9) * 0.75, 1.0, 0.75);
            size(glass, pop(k));
            ok.position.set(0.18, 1.72, -0.1);
            size(ok, pop(k, 3, 4) * (1 + Math.sin(time * 2) * 0.04));
        };
    },
};

const mapPhotos = {
    ...LEFT, ...{ l: [-1.5, 0], r: [-1.5, 0] }, kreo: [-1.45, 0.5, 0.7], cam: { w: 4.3, x: 0 },
    build(g) {
        const scenes = [
            (p, a, b) => { p.box('#DCE1E6', 0, 0, a, b, 0); p.box(INK, a * 0.2, b * 0.4, a * 0.6, b * 0.6, 0); p.box(HOT, a * 0.16, b * 0.32, a * 0.68, b * 0.16, 4); p.box('#ffffff', a * 0.42, b * 0.62, a * 0.16, b * 0.38, 0); },
            (p, a, b) => { p.box('#FBE3DC', 0, 0, a, b, 0); [[0.3, INK], [0.5, HOT], [0.7, INK]].forEach(([x, c]) => { p.dot(c, a * x, b * 0.42, b * 0.1); p.box(c, a * x - b * 0.13, b * 0.56, b * 0.26, b * 0.5, b * 0.1); }); },
            (p, a, b) => { p.box('#EDEFF2', 0, 0, a, b, 0); p.dot(HOT, a * 0.75, b * 0.28, b * 0.12); p.x.fillStyle = INK; p.x.beginPath(); p.x.moveTo(0, b); p.x.lineTo(a * 0.35, b * 0.4); p.x.lineTo(a * 0.6, b * 0.75); p.x.lineTo(a * 0.75, b * 0.55); p.x.lineTo(a, b); p.x.fill(); },
            (p, a, b) => { p.box('#ffffff', 0, 0, a, b, 0); p.dot(INK, a * 0.5, b * 0.55, b * 0.3); p.dot('#ffffff', a * 0.5, b * 0.55, b * 0.22); p.dot(HOT, a * 0.5, b * 0.55, b * 0.13); },
        ];
        const photos = scenes.map((draw, i) => {
            const f = new Group();
            f.add(slab(0.94, 0.7, (p, a, b) => p.box('#ffffff', 0, 0, a, b, 0), { depth: 0.04 }));
            const pic = slab(0.84, 0.6, draw, { depth: 0.02 });
            pic.position.z = 0.025;
            f.add(pic);
            f.userData.home = [i % 2 ? 1.45 : 0.42, i < 2 ? 1.72 : 0.92];
            add(g, f);

            return f;
        });
        const cam = add(g, new Group())[0];
        cam.add(block(0.4, 0.27, 0.16, INK, 0.04));
        const barrel = drum(0.09, 0.1, 0.14, '#3A3F49');
        barrel.rotation.x = Math.PI / 2;
        barrel.position.z = 0.13;
        const flash = led(0.045);
        flash.position.set(0.13, 0.17, 0.02);
        cam.add(barrel, flash);
        at(cam, -1.02, 0.86, 0.95, 0.75);

        return (k, time) => {
            const shot = loop(time, 1.8);
            size(cam, pop(k));
            size(flash, shot < 0.12 ? 2.6 : 1);
            const now = Math.floor(time / 1.8) % 4;
            photos.forEach((o, i) => { const [x, y] = o.userData.home; o.position.set(x, y, -0.25 + (i === now ? stay(shot) * 0.18 : 0)); o.rotation.z = (i % 2 ? -1 : 1) * 0.025; size(o, pop(k, i, 4)); });
        };
    },
};

const mapStars = {
    ...RIGHT, kreo: [1.6, 0.4, -0.75], cam: { w: 4.3, x: 0.05 },
    build(g) {
        const qr = add(g, at(slab(0.86, 1.12, (p, a, b) => {
            p.box(HOT, 0, 0, a, b * 0.14, 0);
            const n = 11;
            const s = (a * 0.76) / n;
            const ox = a * 0.12;
            const oy = b * 0.25;
            for (let i = 0; i < n; i++) for (let j = 0; j < n; j++) { const c = (i < 4 && j < 4) || (i > 6 && j < 4) || (i < 4 && j > 6); if (!c && (i * 7 + j * 13 + i * j) % 3 === 0) p.box(INK, ox + i * s, oy + j * s, s, s, 0); }
            [[0, 0], [8, 0], [0, 8]].forEach(([i, j]) => { p.box(INK, ox + i * s, oy + j * s, 3 * s, 3 * s, 2); p.box('#ffffff', ox + (i + 0.6) * s, oy + (j + 0.6) * s, 1.8 * s, 1.8 * s, 0); p.box(INK, ox + (i + 1) * s, oy + (j + 1) * s, s, s, 0); });
        }, { depth: 0.05 }), -1.15, 0.72, 0.1, 0.25))[0];
        add(g, at(block(0.9, 0.12, 0.4, INK), -1.15, 0.06, 0.05, 0.25));
        const mobile = add(g, at(phone(1.25, (p, a, b) => {
            p.box(PALE, 0, 0, a, b, 0);
            p.box('#ffffff', a * 0.08, b * 0.08, a * 0.84, b * 0.4, 10);
            p.dot(INK, a * 0.5, b * 0.18, 18);
            p.text([a * 0.5], a * 0.25, b * 0.28, 10, GREY, 9);
            p.text([a * 0.6, a * 0.4], a * 0.2, b * 0.35, 18, GREY, 7);
            p.box(HOT, a * 0.12, b * 0.8, a * 0.76, b * 0.1, 8);
        }), 0.05, 0.82, 0.1, -0.05))[0];
        const stars = [0, 1, 2, 3, 4].map(() => add(g, star(0.16))[0]);

        return (k, time) => {
            size(qr, pop(k, 0, 2));
            size(mobile, pop(k, 1, 2));
            const s = loop(time, 5);
            stars.forEach((o, i) => { const on = pop(clamp((s - 0.06 - i * 0.07) * 9)) * (1 - smooth((s - 0.92) / 0.08)); o.position.set(-0.75 + i * 0.4, 1.85 + Math.sin(i / 4 * Math.PI) * 0.16, 0.15); o.rotation.y = Math.sin(time * 1.6 + i * 0.5) * 0.35; size(o, on * k); });
        };
    },
};

const mapLive = {
    ...LEFT, cam: { w: 4.2, x: 0 },
    build(g) {
        const mobile = add(g, at(phone(1.7, (p, a, b) => {
            p.box(PALE, 0, 0, a, b, 0);
            p.box('#DCE1E6', 0, 0, a, b * 0.24, 0);
            p.box(INK, a * 0.08, b * 0.29, a * 0.5, 16, 4);
            [0, 1, 2, 3, 4].forEach((i) => p.star(a * (0.13 + i * 0.1), b * 0.36, 11));
            [0, 1].forEach((i) => { p.box('#ffffff', a * 0.06, b * (0.42 + i * 0.27), a * 0.88, b * 0.24, 10); p.box(i ? INK : HOT, a * 0.12, b * (0.45 + i * 0.27), a * 0.28, b * 0.18, 6); p.text([a * 0.4, a * 0.3, a * 0.36], a * 0.48, b * (0.475 + i * 0.27), b * 0.045, GREY, 8); });
        }), 0.45, 1.02, 0, -0.08))[0];
        const says = add(g, bubble(0.74, 0.44, (p, a, b) => { [0, 1, 2, 3, 4].forEach((i) => p.star(a * (0.17 + i * 0.165), b * 0.32, 13)); p.text([a * 0.66], a * 0.14, b * 0.64, 10, GREY, 9); }, '#ffffff', true))[0];
        const reply = add(g, bubble(0.66, 0.36, (p, a, b) => p.text([a * 0.68, a * 0.44], a * 0.14, b * 0.3, b * 0.26, '#F9C9BD', 10), HOT))[0];

        return (k, time) => {
            size(mobile, pop(k));
            const s = loop(time, 5.2);
            says.position.set(1.55, 1.55 + Math.sin(time) * 0.02, 0.15);
            size(says, stay(s) * k);
            reply.position.set(1.5, 0.88 + Math.sin(time + 1) * 0.02, 0.35);
            size(reply, stay(clamp((s - 0.25) / 0.75)) * k);
        };
    },
};

// ---- Email

const mailTech = {
    ...RIGHT, cam: { w: 4.2 },
    build(g) {
        const guard = add(g, at(shield(1.25), 0.1, 1.15, 0))[0];
        const letters = [0, 1, 2].map(() => add(g, envelope(0.52))[0]);
        const rings = [0, 1, 2].map((i) => add(g, at(block(0.34, 0.34, 0.1, i === 2 ? HOT : '#ffffff', 0.05), -1.55 + i * 0.5, 0.22, 0.6))[0]);
        rings.forEach((o, i) => { const m = tick(0.2, i === 2 ? '#ffffff' : HOT); m.position.z = 0.07; o.add(m); });

        return (k, time) => {
            size(guard, pop(k) * (1 + Math.sin(time * 2) * 0.012));
            guard.rotation.y = Math.sin(time * 0.8) * 0.18;
            letters.forEach((o, i) => { const s = loop(time, 4.2, i / 3); o.position.set(lerp(-1.7, 0.1, s), 1.35 + Math.sin(s * Math.PI) * 0.35, lerp(0.3, -0.35, s)); o.rotation.set(0, 0.35, 0.08); size(o, stay(s) * k); });
            rings.forEach((o, i) => { size(o, pop(k, i, 3)); });
        };
    },
};

const mailList = {
    ...LEFT, cam: { w: 4.2, x: 0 },
    build(g) {
        const cards = Array.from({ length: 6 }, (_, i) => add(g, slab(0.86, 0.44, (p, a, b) => {
            const off = i === 3;
            p.dot(off ? GREY : i % 2 ? HOT : INK, a * 0.18, b * 0.42, b * 0.17);
            p.box(off ? GREY : i % 2 ? HOT : INK, a * 0.08, b * 0.62, a * 0.2, b * 0.18, b * 0.09);
            p.text([a * 0.36, a * 0.28], a * 0.36, b * 0.34, b * 0.24, off ? '#ECEEF0' : GREY, 10);
        }, { depth: 0.05 }))[0]);
        const marks = cards.map((c, i) => { const m = i === 3 ? led(0.04, '#A9AFB9') : tick(0.17); m.position.set(0.33, 0, 0.05); c.add(m); return m; });

        return (k, time) => cards.forEach((o, i) => {
            const x = i % 2 ? 1.42 : 0.42;
            const y = 1.78 - Math.floor(i / 2) * 0.56;
            const out = i === 3 ? smooth(Math.sin(time * 0.9) * 1.4) : 0;
            o.position.set(x + out * 0.18, y - out * 0.08 + Math.sin(time * 1.2 + i) * 0.012, -out * 0.35);
            o.rotation.z = -out * 0.12;
            size(o, pop(k, i, 6));
            size(marks[i], pop(clamp(k * 2 - 1), i, 6) * (1 + Math.sin(time * 2 + i) * 0.05));
        });
    },
};

const mailWrite = {
    ...RIGHT, ...BOTH, kreo: [1.35, 0.3, -0.95], cam: { w: 4 },
    build(g) {
        add(g, at(slab(1.35, 1.7, (p, a, b) => { p.dot(HOT, a * 0.14, b * 0.1, 15); p.text([a * 0.3], a * 0.24, b * 0.085, 10, INK, 13); }, { depth: 0.04 }), -0.35, 1.12, -0.3, 0.1));
        const widths = [0.95, 1.05, 0.7, 1.0, 0.86, 0.5];
        const rows = widths.map((w, i) => { const o = block(w, 0.055, 0.02, i === 5 ? HOT : '#C3C8D0', 0.01, 0.5); const q = at(new Group(), -0.35, 1.55 - i * 0.17, -0.27, 0.1); o.userData.w = w; q.add(o); add(g, q); return o; });
        const pen = add(g, new Group())[0];
        const stick = drum(0.035, 0.035, 0.5, HOT);
        stick.position.y = 0.32;
        const nib = drum(0.035, 0.004, 0.1, INK);
        nib.position.y = 0.03;
        pen.add(stick, nib);
        pen.rotation.set(0.5, 0, -0.55);
        [-1.25, 0.55].forEach((x) => add(g, at(block(0.05, 0.32, 0.3, INK), -0.35 + (x > 0 ? 0.45 : -0.45), 0.16, -0.3, 0.1)));

        return (k, time) => {
            const s = loop(time, 8) * 7.4;
            rows.forEach((o, i) => { const f = clamp(s - i); o.scale.x = Math.max(0.001, f); o.position.x = -0.55 + (o.userData.w * f) / 2; });
            const i = Math.min(5, Math.floor(s));
            pen.position.set(-0.9 + widths[i] * clamp(s - i), 1.55 - i * 0.17 + Math.abs(Math.sin(time * 18)) * 0.02 * (s < 6 ? 1 : 0), -0.14);
            size(pen, pop(k));
        };
    },
};

const mailMeasure = {
    ...LEFT, kreo: [-1.7, 0.45, 0.8], cam: { w: 4.5, x: 0 },
    build(g) {
        const list = bars(g, -0.62, -0.15, [0.42, 0.7, 0.95, 1.35], 0.38, 0.26);
        const box = add(g, new Group())[0];
        box.add(at(block(0.78, 0.6, 0.6, INK, 0.12), 0, 0.95, 0), at(drum(0.05, 0.05, 0.66, '#3A3F49'), 0, 0.33, 0), at(block(0.5, 0.05, 0.02, '#ffffff', 0.01), 0, 1.02, 0.3));
        const flag = at(block(0.05, 0.36, 0.05, HOT, 0.02), 0.43, 1.2, 0);
        box.add(flag);
        at(box, 1.45, 0, 0, -0.25);
        const letters = [0, 1, 2].map((i) => add(g, envelope(0.42, i === 1))[0]);
        const answer = add(g, bubble(0.56, 0.36, (p, a, b) => p.text([a * 0.66, a * 0.42], a * 0.15, b * 0.3, b * 0.26, '#F9C9BD', 10), HOT))[0];

        return (k, time) => {
            grow(list, k, time);
            size(box, pop(k));
            letters.forEach((o, i) => { const s = loop(time, 4.2, i / 3); o.position.set(lerp(0.35, 1.4, s), 1.85 - s * 0.7 + Math.sin(s * Math.PI) * 0.25, lerp(0.9, 0.35, s)); o.rotation.y = -0.2; size(o, stay(s) * k * (1 - s * 0.35)); });
            const r = loop(time, 4.2, 0.5);
            answer.position.set(1.5, 1.72 + r * 0.12, -0.05);
            size(answer, stay(r) * k);
        };
    },
};

// ---- Support and hosting

const careReview = {
    ...RIGHT, cam: { w: 4.2 },
    build(g) {
        add(g, at(screen(1.6, 1.15, (p, a, b) => {
            [0, 1, 2, 3].forEach((i) => { p.frame('#C3C8D0', a * 0.08, b * (0.12 + i * 0.21), b * 0.12, b * 0.12, 5, 4); p.text([a * (0.6 - (i % 2) * 0.14)], a * 0.24, b * (0.155 + i * 0.21), 10, GREY, 11); });
        }, { y: 1.3 }), -0.85, 0, -0.3, 0.12));
        const marks = [0, 1, 2, 3].map((i) => { const q = at(new Group(), -0.85, 1.3, -0.3, 0.12); const m = tick(0.17); m.position.set(-0.62, 1.15 * (0.5 - 0.17 - i * 0.21) - 0.01, 0.07); q.add(m); add(g, q); return m; });
        const machine = add(g, at(rack(4), 0.45, 0, -0.25, -0.12))[0];
        const glass = add(g, lens(0.22))[0];

        return (k, time) => {
            const s = loop(time, 7);
            marks.forEach((m, i) => size(m, pop(clamp((s - 0.08 - i * 0.16) * 8)) * (1 - smooth((s - 0.95) / 0.05))));
            machine.userData.live(time);
            glass.position.set(0.42 + Math.sin(time) * 0.15, 0.75 + Math.sin(time * 0.7) * 0.35, 0.25);
            size(glass, pop(k));
        };
    },
};

const careMove = {
    ...LEFT, kreo: [-1.62, 0.45, 0.85], cam: { w: 4.7, x: 0, y: 1.1, h: 2.8 },
    build(g) {
        const old = add(g, at(rack(2, '#A9AFB9'), -0.42, 0, -0.15, 0.2))[0];
        const fresh = add(g, at(rack(5), 1.52, 0, -0.15, -0.2))[0];
        const sites = [0, 1, 2].map((i) => add(g, siteCard(0.56, i === 1))[0]);
        const ok = add(g, tick(0.3))[0];

        return (k, time) => {
            old.userData.live(time * 0.4);
            fresh.userData.live(time);
            size(fresh, pop(k));
            // The pages leave the old machine and land in the new one, one after another.
            sites.forEach((o, i) => { const s = loop(time, 5.4, i / 3); o.position.set(lerp(-0.42, 1.5, s), lerp(0.95, 1.75, s) + Math.sin(s * Math.PI) * 0.5, 0.1); o.rotation.y = lerp(0.3, -0.2, s); size(o, stay(s) * k); });
            ok.position.set(2.12, 1.72 + Math.sin(time * 1.4) * 0.02, 0.2);
            size(ok, pop(k));
        };
    },
};

const careWatch = {
    ...LEFT, cam: { w: 4.3, x: 0 },
    build(g) {
        const machine = add(g, at(rack(5), 0.2, 0, -0.35, 0.1))[0];
        const guard = add(g, at(shield(0.78), 0.2, 1.0, 0.25))[0];
        const pulse = at(screen(1.05, 0.62, (p, a, b) => { p.box(INK, 0, 0, a, b, 0); p.line('#3A3F49', [[0, b * 0.55], [a, b * 0.55]], 3); p.line(HOT, [[0, b * 0.55], [a * 0.3, b * 0.55], [a * 0.38, b * 0.25], [a * 0.47, b * 0.82], [a * 0.55, b * 0.42], [a * 0.61, b * 0.55], [a, b * 0.55]], 7); }, { y: 1.55 }), 1.45, 0, -0.3, -0.2);
        add(g, pulse);
        const beat = led(0.05);
        beat.position.set(0, 1.52, 0.06);
        pulse.add(beat);
        const discs = [0, 1, 2].map((i) => add(g, at(drum(0.27, 0.27, 0.12, i === 2 ? HOT : '#ffffff'), 1.35, 0.08 + i * 0.16, 0.45))[0]);

        return (k, time) => {
            machine.userData.live(time);
            size(guard, pop(k) * (1 + Math.sin(time * 2.4) * 0.02));
            guard.rotation.y = Math.sin(time * 0.9) * 0.25;
            const s = loop(time, 2.2);
            const y = s < 0.3 || s > 0.62 ? 0.55 : s < 0.38 ? lerp(0.55, 0.25, (s - 0.3) / 0.08) : s < 0.47 ? lerp(0.25, 0.82, (s - 0.38) / 0.09) : s < 0.55 ? lerp(0.82, 0.42, (s - 0.47) / 0.08) : lerp(0.42, 0.55, (s - 0.55) / 0.07);
            beat.position.set(1.05 * (s - 0.5), 1.55 + 0.62 * (0.5 - y), 0.05);
            const d = loop(time, 5);
            discs.forEach((o, i) => { o.position.y = 0.08 + i * 0.16 + (i === 2 ? (1 - smooth(clamp(d * 4))) * 0.9 : 0); size(o, pop(k, i, 3)); });
        };
    },
};

const careChange = {
    ...RIGHT, cam: { w: 4.2 },
    build(g) {
        const board = at(screen(1.95, 1.3, (p, a, b) => {
            p.box(INK, 0, 0, a, b * 0.13, 0);
            p.box(PALE, a * 0.05, b * 0.2, a * 0.44, b * 0.5, 8);
            p.text([a * 0.36, a * 0.28, a * 0.32], a * 0.55, b * 0.24, b * 0.12, GREY, 12);
            p.box(PALE, a * 0.55, b * 0.58, a * 0.3, b * 0.12, 6);
            p.text([a * 0.85, a * 0.6], a * 0.05, b * 0.79, b * 0.09, GREY, 10);
        }, { y: 1.22 }), -0.2, 0, -0.35, 0.08);
        add(g, board);
        const fresh = slab(0.86, 0.64, (p, a, b) => { p.box('#FBE3DC', 0, 0, a, b, 0); p.dot(HOT, a * 0.72, b * 0.3, b * 0.13); p.x.fillStyle = INK; p.x.beginPath(); p.x.moveTo(0, b); p.x.lineTo(a * 0.32, b * 0.42); p.x.lineTo(a * 0.55, b * 0.74); p.x.lineTo(a * 0.7, b * 0.58); p.x.lineTo(a, b); p.x.fill(); });
        const button = block(0.6, 0.16, 0.05, HOT, 0.02);
        board.add(fresh, button);
        const ask = add(g, bubble(0.7, 0.42, (p, a, b) => p.text([a * 0.68, a * 0.52], a * 0.14, b * 0.3, b * 0.26, GREY, 11), '#ffffff'))[0];
        const ok = add(g, bubble(0.36, 0.3, (p, a, b) => p.tick(a / 2, b / 2, 44, '#ffffff'), HOT))[0];

        return (k, time) => {
            const s = loop(time, 6.5);
            ask.position.set(-1.3, 1.95 + Math.sin(time) * 0.02, 0.35);
            size(ask, stay(clamp(s / 0.9)) * k);
            const f = smooth((s - 0.22) / 0.16) * (1 - smooth((s - 0.94) / 0.06));
            fresh.position.set(-0.45, 1.22 + 0.06, 0.07 + (1 - f) * 0.9);
            size(fresh, f);
            const f2 = smooth((s - 0.36) / 0.12) * (1 - smooth((s - 0.94) / 0.06));
            button.position.set(0.39, 1.22 - 0.18, 0.06 + (1 - f2) * 0.7);
            size(button, f2);
            ok.position.set(0.72, 2.05, 0.1);
            size(ok, stay(clamp((s - 0.45) / 0.5)) * k);
        };
    },
};

export const SCENES = {
    ai_agents: [aiTask, aiConnect, aiTeach, aiLaunch],
    shopping: [shopReview, shopData, shopBudget, shopMeasure],
    software: [softMap, softProto, softBuild, softStart],
    seo: [seoReview, seoContent, seoTech, seoTrust],
    google: [mapReview, mapPhotos, mapStars, mapLive],
    email: [mailTech, mailList, mailWrite, mailMeasure],
    support: [careReview, careMove, careWatch, careChange],
};
