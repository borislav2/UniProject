// Design G, /paketi: contour lines (drawn once), scroll reveal, the price that counts between the monthly and the yearly figure,
// the 60 that counts up, the comparison tabs on a phone and the five steps lighting up one after another.
// Everything has a plain fallback in the markup, and nothing moves with prefers-reduced-motion.
const RM = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const root = document.documentElement;
const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
const ease = (t) => 1 - Math.pow(1 - t, 3);

// ---- reveal ----
(function reveal() {
    const items = Array.from(document.querySelectorAll('[data-pk-rv]'));
    if (RM || !items.length || !('IntersectionObserver' in window)) return;
    root.classList.add('g-pk-rv-on');
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-in');
            io.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -8% 0px' });
    const groups = new Map();
    items.forEach((el) => {
        const parent = el.parentElement;
        const n = groups.get(parent) || 0;
        groups.set(parent, n + 1);
        el.style.setProperty('--pk-d', `${Math.min(n, 5) * 80}ms`);
        io.observe(el);
    });
})();

// ---- contour lines: marching squares on a fixed field, drawn when first seen and again on a width or theme change ----
function field(x, y, seed) {
    const u = x * 0.0105 + seed, v = y * 0.0105;
    return Math.sin(u * 1.3 + Math.sin(v * 0.9) * 1.5) + Math.cos(v * 1.15 - Math.cos(u * 0.7) * 1.4) * 0.9 + Math.sin((u + v) * 0.55) * 0.6;
}
function drawTopo(cv, index) {
    const W = cv.clientWidth, H = cv.clientHeight;
    if (!W || !H) return;
    const kind = cv.dataset.pkTopo;
    const onDark = kind !== 'hero';
    const dark = root.classList.contains('dark');
    const ink = onDark || dark ? '236,238,240' : '12,14,18';
    const accent = onDark || dark ? '255,90,51' : '232,67,27';
    const alpha = kind === 'card' ? 0.09 : onDark ? 0.1 : 0.15;
    const dpr = Math.min(window.devicePixelRatio || 1, W < 768 ? 1.5 : 2);
    cv.width = Math.round(W * dpr);
    cv.height = Math.round(H * dpr);
    const c = cv.getContext('2d');
    if (!c) return;
    c.scale(dpr, dpr);
    const cell = W < 600 ? 18 : kind === 'card' ? 20 : 24, nx = Math.ceil(W / cell) + 2, ny = Math.ceil(H / cell) + 2, seed = index * 2.3;
    const g = [];
    for (let j = 0; j < ny; j++) {
        g[j] = [];
        for (let i = 0; i < nx; i++) g[j][i] = field(i * cell, j * cell, seed);
    }
    // The headline area keeps no accent line, so the text stays easy to read.
    let skip = null;
    const text = cv.parentElement && cv.parentElement.querySelector('.g-pk-hero-in, .g-pk-gr-in > div:last-child, .g-pk-cta-in');
    if (kind !== 'card' && text) {
        const a = cv.getBoundingClientRect(), t = text.getBoundingClientRect();
        skip = { x: t.left - a.left - 20, y: t.top - a.top - 20, w: t.width * (kind === 'hero' ? 0.8 : 0.7), h: t.height + 40 };
    }
    const n = kind === 'card' ? 11 : 13, accentLevel = kind === 'card' ? 7 : 8;
    for (let li = 0; li < n; li++) {
        const L = -2.1 + li * (4.2 / (n - 1)), isA = li === accentLevel;
        c.beginPath();
        for (let j = 0; j < ny - 1; j++) {
            for (let i = 0; i < nx - 1; i++) {
                const a = g[j][i], b = g[j][i + 1], d = g[j + 1][i], e = g[j + 1][i + 1], P = [], x = i * cell, y = j * cell;
                const t = (u, v) => (L - u) / (v - u);
                if ((a < L) !== (b < L)) P.push([x + t(a, b) * cell, y]);
                if ((b < L) !== (e < L)) P.push([x + cell, y + t(b, e) * cell]);
                if ((d < L) !== (e < L)) P.push([x + t(d, e) * cell, y + cell]);
                if ((a < L) !== (d < L)) P.push([x, y + t(a, d) * cell]);
                for (let k = 0; k + 1 < P.length; k += 2) {
                    if (isA && skip) {
                        const mx = (P[k][0] + P[k + 1][0]) / 2, my = (P[k][1] + P[k + 1][1]) / 2;
                        if (mx > skip.x && mx < skip.x + skip.w && my > skip.y && my < skip.y + skip.h) continue;
                    }
                    c.moveTo(P[k][0], P[k][1]);
                    c.lineTo(P[k + 1][0], P[k + 1][1]);
                }
            }
        }
        if (isA && kind !== 'card') { c.strokeStyle = `rgba(${accent},.95)`; c.lineWidth = 1.8; }
        else if (isA) { c.strokeStyle = `rgba(${accent},.55)`; c.lineWidth = 1.4; }
        else { c.strokeStyle = `rgba(${ink},${(alpha * (0.55 + 0.45 * Math.sin(li * 1.3))).toFixed(3)})`; c.lineWidth = 1; }
        c.stroke();
    }
}
(function topo() {
    const canvases = Array.from(document.querySelectorAll('[data-pk-topo]')).filter((cv) => cv.getContext);
    if (!canvases.length) return;
    const widths = new Map();
    const run = (cv, i) => { widths.set(cv, cv.clientWidth); drawTopo(cv, i); };
    const seen = new Set();
    const draw = (cv, i) => (window.requestIdleCallback ? window.requestIdleCallback(() => run(cv, i), { timeout: 1500 }) : setTimeout(() => run(cv, i), 100));
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const i = canvases.indexOf(entry.target);
            seen.add(entry.target);
            io.unobserve(entry.target);
            draw(entry.target, i);
        }), { rootMargin: '200px' });
        canvases.forEach((cv) => io.observe(cv));
    } else {
        canvases.forEach((cv, i) => { seen.add(cv); draw(cv, i); });
    }
    let timer = 0;
    const redraw = () => { clearTimeout(timer); timer = setTimeout(() => canvases.forEach((cv, i) => { if (seen.has(cv)) run(cv, i); }), 150); };
    window.addEventListener('resize', () => {
        clearTimeout(timer);
        timer = setTimeout(() => canvases.forEach((cv, i) => { if (seen.has(cv) && cv.clientWidth !== widths.get(cv)) run(cv, i); }), 200);
    });
    new MutationObserver(redraw).observe(root, { attributes: true, attributeFilter: ['class'] });
})();

// ---- the price counts from one figure to the other (the switch itself is in g-bar.js and the CSS) ----
(function prices() {
    const boxes = Array.from(document.querySelectorAll('[data-pk-price]'));
    if (!boxes.length) return;
    const fmt = (n) => String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    const state = boxes.map((box) => ({ el: box.querySelector('[data-pk-num]'), m: Number(box.dataset.m), y: Number(box.dataset.y), v: 0 }));
    let frame = 0;
    const go = (to) => {
        cancelAnimationFrame(frame);
        const from = state.map((s) => s.v), start = performance.now(), dur = 720;
        const paint = (p) => state.forEach((s, i) => { s.v = from[i] + (to - from[i]) * p; s.el.textContent = fmt(s.m + (s.y - s.m) * s.v); });
        if (RM) { paint(1); return; }
        const tick = (now) => {
            const p = clamp((now - start) / dur, 0, 1);
            paint(ease(p));
            if (p < 1) frame = requestAnimationFrame(tick);
        };
        frame = requestAnimationFrame(tick);
    };
    document.querySelectorAll('[data-g-billing-root] .g-tog button').forEach((button) => button.addEventListener('click', () => go(button.dataset.b === 'y' ? 1 : 0)));
})();

// ---- the 60 counts up when the band comes into view ----
(function count() {
    const el = document.querySelector('[data-pk-count]');
    if (!el || RM || !('IntersectionObserver' in window)) return;
    const target = Number(el.dataset.pkCount);
    const io = new IntersectionObserver((entries) => {
        if (!entries[0].isIntersecting) return;
        io.disconnect();
        const start = performance.now();
        const tick = (now) => {
            const p = clamp((now - start) / 1100, 0, 1);
            el.textContent = String(Math.round(target * ease(p)));
            if (p < 1) requestAnimationFrame(tick);
        };
        el.textContent = '0';
        requestAnimationFrame(tick);
    }, { threshold: 0.4 });
    io.observe(el);
})();

// ---- comparison: on a phone one package at a time ----
(function tabs() {
    const wrap = document.querySelector('[data-pk-tabs]');
    const table = document.querySelector('[data-pk-table]');
    if (!wrap || !table) return;
    const buttons = Array.from(wrap.querySelectorAll('button'));
    buttons.forEach((button) => button.addEventListener('click', () => {
        table.setAttribute('data-col', button.dataset.c);
        buttons.forEach((other) => other.setAttribute('aria-pressed', other === button ? 'true' : 'false'));
    }));
})();

// ---- the five steps light up one after another once, until the visitor touches them ----
(function steps() {
    const list = document.querySelector('[data-pk-steps]');
    if (!list || RM || !('IntersectionObserver' in window)) return;
    const items = Array.from(list.children);
    let stopped = false, timer = 0, index = -1;
    const light = (i) => {
        list.setAttribute('data-active', String(i + 1));
        items.forEach((item, k) => { item.classList.toggle('is-reached', k <= i); item.classList.toggle('is-active', k === i); });
    };
    const clear = () => {
        list.removeAttribute('data-active');
        items.forEach((item) => item.classList.remove('is-reached', 'is-active'));
    };
    const stop = () => { stopped = true; clearTimeout(timer); };
    ['pointerenter', 'focusin', 'touchstart', 'click'].forEach((type) => list.addEventListener(type, stop, { passive: true }));
    const next = () => {
        if (stopped) return;
        index += 1;
        if (index >= items.length) { timer = setTimeout(() => { if (!stopped) clear(); }, 1600); return; }
        light(index);
        timer = setTimeout(next, 1500);
    };
    const io = new IntersectionObserver((entries) => {
        if (!entries[0].isIntersecting) return;
        io.disconnect();
        timer = setTimeout(next, 400);
    }, { threshold: 0.5 });
    io.observe(list);
})();
