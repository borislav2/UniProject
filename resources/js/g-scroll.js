// Design G home, the scroll intro. The big wordmark's "i" is a map pin: scrolling lifts it into a phone, four steps play (search, found, the
// site, the inquiry), the camera goes through a portal and the dark stage gives way to the page with a short closing line.
// Markup and static fallback: resources/views/g/home.blade.php, styles: g-scroll.css. Plain JS, no libraries. The headline is server-rendered;
// this file only enhances. No pinning with prefers-reduced-motion (the CSS then shows the hero, the steps as a list and a still phone).
//
// Two independent jobs:
//  - topo(): the contour lines behind everything drift and morph slowly (time based, 30 fps, one small canvas), paused off screen and in a hidden tab.
//  - story(): the pinned timeline, driven only by scroll progress. Per frame: one getBoundingClientRect (read first), then transforms and opacity.
const mq = (q) => window.matchMedia(q);
const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
const lerp = (a, b, t) => a + (b - a) * t;
const lin = (t) => t;
const eio = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const eo = (t) => 1 - Math.pow(1 - t, 3);
const ei = (t) => t * t * t;
const eob = (t) => 1 + 2.9 * Math.pow(t - 1, 3) + 1.9 * Math.pow(t - 1, 2);
const seg = (p, a, b, f = eio) => f(clamp((p - a) / (b - a)));
const win = (t, a, b, fi = 0.35, fo = 0.3) => Math.min(seg(t, a, a + fi, lin), 1 - seg(t, b - fo, b, lin));
const reduce = mq('(prefers-reduced-motion: reduce)');
const shared = { p: 0, on: false, done: false }; // scroll progress of the story, read by the contour lines (parallax)

// Style writes only when a value changed.
const touched = new Set(); // elements the script wrote to (cleared when the pinned layout is switched off)
function put(el, prop, v) {
    const c = el._c || (el._c = {});
    if (c[prop] === v) return;
    c[prop] = v;
    touched.add(el);
    if (prop.charCodeAt(0) === 45) el.style.setProperty(prop, v); else el.style[prop] = v;
}
const tf = (el, x, y, s, o) => {
    put(el, 'transform', `translate(${x.toFixed(1)}px,${y.toFixed(1)}px) scale(${s.toFixed(3)})`);
    put(el, 'opacity', o.toFixed(3));
};
const vis = (el, on) => put(el, 'visibility', on ? 'visible' : 'hidden');

// ---- contour lines: closed rings with slowly changing wobble, drawn on a small canvas at 30 fps ----
// Each ring k has radius k * step and wobbles with three harmonics whose phase moves with time. The angle-addition formula keeps the
// per-point work to a few multiplications (sin/cos of the phase are computed once per ring, the per-angle tables once).
function topo(root, stage) {
    const cv = root.querySelector('.g-sc-topo');
    const c = cv && cv.getContext && cv.getContext('2d', { alpha: true });
    if (!c) return;
    const N = 120, A = { c: [], s: [], c2: [], s2: [], c3: [], s3: [], c5: [], s5: [] };
    for (let i = 0; i <= N; i++) {
        const a = (i / N) * Math.PI * 2;
        A.c.push(Math.cos(a)); A.s.push(Math.sin(a));
        A.c2.push(Math.cos(2 * a)); A.s2.push(Math.sin(2 * a));
        A.c3.push(Math.cos(3 * a)); A.s3.push(Math.sin(3 * a));
        A.c5.push(Math.cos(5 * a)); A.s5.push(Math.sin(5 * a));
    }
    let W = 0, H = 0, dpr = 1, rings = 0, step = 40, last = 0, raf = 0, seen = true, timer = 0;

    function size() {
        W = cv.clientWidth;
        H = cv.clientHeight;
        if (!W || !H) return false;
        dpr = Math.min(window.devicePixelRatio || 1, W < 768 ? 1.5 : 1.25);
        cv.width = Math.round(W * dpr);
        cv.height = Math.round(H * dpr);
        step = Math.max(26, Math.min(W, H) / 15);
        rings = Math.min(32, Math.ceil((Math.hypot(W, H) * 0.78) / step));
        return true;
    }

    function draw(t) {
        if (!W) return;
        c.setTransform(dpr, 0, 0, dpr, 0, 0);
        c.clearRect(0, 0, W, H);
        const P = shared.p, wide = W >= 768;
        // The centre drifts a little with time and moves with the scroll (parallax): from the middle toward the phone, and upward.
        const cx = W * lerp(0.5, wide ? 0.68 : 0.5, clamp(P * 7)) + Math.sin(t * 0.18) * W * 0.04;
        const cy = H * (0.56 - P * 0.42) + Math.cos(t * 0.13) * H * 0.02;
        const ph1 = t * 0.32, ph2 = -t * 0.24, ph3 = t * 0.17;
        for (let k = 1; k <= rings; k++) {
            const r = k * step, a1 = ph1 + k * 0.35, a2 = ph2 + k * 0.5;
            const c1 = Math.cos(a1), s1 = Math.sin(a1), c2 = Math.cos(a2), s2 = Math.sin(a2), c3 = Math.cos(ph3), s3 = Math.sin(ph3);
            c.beginPath();
            for (let i = 0; i <= N; i++) {
                const w = 1 + 0.11 * (A.s3[i] * c1 + A.c3[i] * s1) + 0.06 * (A.s5[i] * c2 + A.c5[i] * s2) + 0.03 * (A.s2[i] * c3 + A.c2[i] * s3);
                const x = cx + A.c[i] * r * w, y = cy + A.s[i] * r * w * 1.18;
                if (i) c.lineTo(x, y); else c.moveTo(x, y);
            }
            c.strokeStyle = k % 6 === 2 ? 'rgba(255,90,51,.26)' : `rgba(236,238,240,${(0.055 + 0.03 * Math.sin(k + t * 0.4)).toFixed(3)})`;
            c.lineWidth = 1;
            c.stroke();
        }
    }

    const staticDraw = () => { if (size()) draw(3); };
    function loop(now) {
        raf = 0;
        if (!seen || document.hidden || shared.done || reduce.matches) return;
        raf = requestAnimationFrame(loop);
        if (now - last < 33) return; // 30 fps
        last = now;
        draw(now / 1000);
    }
    const kick = () => { if (!raf && seen && !document.hidden && !shared.done && !reduce.matches && W) raf = requestAnimationFrame(loop); };

    const start = () => {
        if (!size()) return;
        if (reduce.matches) draw(3); else kick();
    };
    if (document.readyState === 'complete') start(); else window.addEventListener('load', start, { once: true });
    // Off screen or hidden tab: no frames at all.
    if ('IntersectionObserver' in window) new IntersectionObserver((e) => { seen = e[0].isIntersecting; if (seen) kick(); }, { rootMargin: '80px' }).observe(stage);
    document.addEventListener('visibilitychange', kick);
    window.addEventListener('resize', () => {
        clearTimeout(timer);
        timer = setTimeout(() => { if (size()) { if (reduce.matches || !raf) draw(reduce.matches ? 3 : performance.now() / 1000); kick(); } }, 150);
    });
    // The theme switch toggles .dark on <html>: draw once more (the stage is dark in both themes, the page around it changes).
    new MutationObserver(() => { clearTimeout(timer); timer = setTimeout(() => { if (size()) draw(reduce.matches ? 3 : performance.now() / 1000); }, 60); }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    const change = () => { if (reduce.matches) { cancelAnimationFrame(raf); raf = 0; staticDraw(); } else kick(); };
    reduce.addEventListener ? reduce.addEventListener('change', change) : reduce.addListener && reduce.addListener(change);
    root.addEventListener('g-sc-done', () => { cancelAnimationFrame(raf); raf = 0; });
    root.addEventListener('g-sc-back', kick);
}

// ---- the pinned story ----
function story(root) {
    const $ = (s) => root.querySelector(s);
    const dark = $('.g-sc-dark'), hero = $('.g-sc-hero'), wm = $('.g-sc-wm'), ht = $('.g-sc-ht'), hint = $('.g-sc-hint'), txt = $('.g-sc-txt'), prog = $('.g-sc-prog');
    const viz = $('.g-sc-viz'), cam = $('.g-sc-cam'), phone = $('.g-sc-ph');
    const el = { trk: $('.g-sc-ph .trk'), thumb: $('.g-sc-ph .thumb'), typed: $('.g-sc-typed'), me: $('.g-sc-ph .row.me'), btn: $('.g-sc-ph .btn3'), btnT: $('.g-sc-ph .btn3 span'),
        toast: $('.g-sc-ph .toast'), pin: $('.g-sc-pin'), rest: $('.g-pin-rest'), glow: $('.g-sc-glow'), rip: $('.g-sc-rip'), ring: $('.g-sc-ring'), flash: $('.g-sc-flash'),
        paper: $('.g-sc-paper'), end: $('.g-sc-end') };
    if (!dark || !hero || !wm || !ht || !txt || !viz || !cam || !phone || Object.values(el).some((v) => !v)) return;
    const stp = [...root.querySelectorAll('.g-sc-stp')], bars = prog ? [...prog.children] : [], bs = [...root.querySelectorAll('.g-sc-ph .bars i')];
    if (stp.length !== 4) return; // the design is made for four steps; anything else stays the static list
    const pinDisc = el.pin.querySelector('i'), pinSh = el.pin.querySelector('s');
    const WORD = el.typed.textContent, SENT = el.btnT.dataset.sent || el.btnT.textContent, LABEL = el.btnT.textContent;
    const TT = 14; // timeline length in "seconds" (scroll progress 0..1 maps to 0..TT)
    const PH_W = 360, PH_H = 780, VP = 44, PANEL = 736;
    const TR = [[4.0, 4.8], [6.6, 7.4], [9.0, 9.8]]; // the three panel scrolls
    const STEPS = [[1.9, 4.2], [4.4, 6.8], [7.0, 9.3], [9.5, 11.8]];
    let fullW = 0, tw = 0, on = false, raf = 0, cur = 0, target = 0, range = 1, lastP = -1, VW = 0, VH = 0, ws = 1, ox = 0, oy = 0, rx = 0, ry0 = 0, rh = 48, btnW = 236, FW = 0, FH = 0, ready = false;

    // Offsets by layout only (transforms of the hero do not matter): position of an element inside the dark stage.
    const offs = (e) => { let x = 0, y = 0; for (let n = e; n && n !== dark; n = n.offsetParent) { x += n.offsetLeft; y += n.offsetTop; } return [x, y]; };
    function measure() { // reads only
        range = Math.max(1, root.offsetHeight - root.querySelector('.g-sc-stage').offsetHeight);
        VW = viz.clientWidth;
        VH = viz.clientHeight;
        ws = Math.min(VW / 400, VH / 820, 1.12);
        ox = viz.offsetLeft + VW / 2;
        oy = viz.offsetTop + VH / 2;
        const [px, py] = offs(el.rest);
        rh = el.rest.offsetHeight;
        rx = px; // the resting pin is shifted by translate(-50%,-100%) from its layout box, so the layout corner is its tip
        ry0 = py;
        const keep = el.typed.textContent;
        el.typed.textContent = WORD;
        fullW = el.typed.offsetWidth;
        el.typed.textContent = keep;
        btnW = el.btn.offsetWidth;
        FW = dark.clientWidth;
        FH = dark.clientHeight;
    }

    // ---- the pin ----
    // Anchors are written in phone coordinates (a point of a panel, minus the scroll) and turned into stage pixels with the camera.
    const scrollAt = (t) => { let v = 0; TR.forEach(([a, b], i) => { if (t >= a) v = i + eio(seg(t, a, b)); }); return v; };
    const at = (px, py, panel, s) => [ox + ws * (px - PH_W / 2), oy + ws * (VP + panel * PANEL + py - s * PANEL - PH_H / 2)];
    const anchors = (t, s) => ({
        rest: [rx, ry0],
        caret: at(74 + tw, 156, 0, s),
        card: at(282, 440, 1, s),
        btn: at(44 + btnW * 0.72, 58 + 238 + 16, 2, s),
        toast: at(270, 62, 3, s),
        mid: [ox, oy],
    });
    const KF = [
        { t: 0, a: 'rest', H: 0, s: 1, ry: 0, hov: 0 },
        { t: 0.4, a: 'rest', H: 0, s: 1, ry: 0, hov: 0 },
        { t: 2.0, a: 'caret', H: 68, ry: Math.PI * 2, hov: 7, arc: 120 },
        { t: 3.7, a: 'caret', H: 68, ry: Math.PI * 2, hov: 7 },
        { t: 4.9, a: 'card', H: 68, ry: Math.PI * 2, hov: 7, arc: 50 },
        { t: 6.4, a: 'card', H: 68, ry: Math.PI * 2, hov: 3 },
        { t: 7.5, a: 'btn', H: 68, ry: Math.PI * 2, hov: 7, arc: 50 },
        { t: 8.8, a: 'btn', H: 68, ry: Math.PI * 2, hov: 7 },
        { t: 9.9, a: 'toast', H: 68, ry: Math.PI * 2, hov: 7, arc: 40 },
        { t: 11.4, a: 'toast', H: 68, ry: Math.PI * 2, hov: 7 },
        { t: 12.1, a: 'mid', H: 100, ry: Math.PI * 2, hov: 0, arc: 30 },
        { t: 12.7, a: 'mid', H: 620, s: 1, ry: Math.PI * 2, hov: 0, e: ei },
    ];
    function pinState(t, A) {
        let i = 0;
        while (i < KF.length - 2 && t >= KF[i + 1].t) i++;
        const a = KF[i], b = KF[i + 1], u = clamp((t - a.t) / (b.t - a.t)), e = (b.e || eio)(u);
        const pa = A[a.a], pb = A[b.a];
        const Ha = a.s ? (a.H || rh) : a.H * ws, Hb = b.s ? (b.H || rh) : b.H * ws;
        return { x: lerp(pa[0], pb[0], e), y: lerp(pa[1], pb[1], e) - Math.sin(Math.PI * u) * (b.arc || 0) * Math.max(ws, 0.7), H: lerp(Ha, Hb, e),
            ry: lerp(a.ry, b.ry, e), hov: lerp(a.hov, b.hov, e) * ws };
    }

    function renderPin(t, s) {
        const P = pinState(t, anchors(t, s));
        const fade = 1 - seg(t, 12.3, 12.7, lin);
        const sc = P.H / 48.4;
        put(el.pin, 'transform', `translate(${P.x.toFixed(1)}px,${(P.y - P.hov).toFixed(1)}px) scale(${sc.toFixed(3)})`);
        put(el.pin, 'opacity', fade.toFixed(3));
        // the disc turns with the pin: it moves sideways and narrows, the other face takes over behind the edge
        const c = Math.cos(P.ry), sn = Math.sin(P.ry);
        put(pinDisc, 'transform', `translateX(${(sn * Math.sign(c || 1) * 0.3).toFixed(3)}em) scaleX(${Math.max(0.1, Math.abs(c)).toFixed(3)})`);
        const down = seg(t, 2.1, 2.4, lin) * (1 - seg(t, 11.8, 12.1, lin));
        put(pinSh, 'opacity', (down * 0.55 * clamp(1 - (P.hov / ws - 4) / 18)).toFixed(3));
        // ripple at every touchdown
        let ro = 0, rs = 0;
        [2.0, 4.9, 7.5, 9.9].forEach((t0) => { const u = (t - t0) / 0.6; if (u > 0 && u < 1) { ro = Math.max(ro, (1 - u) * 0.7); rs = 0.3 + eo(u) * 1.1; } });
        put(el.rip, 'transform', `translate(${P.x.toFixed(1)}px,${P.y.toFixed(1)}px) scale(${rs.toFixed(3)})`);
        put(el.rip, 'opacity', ro.toFixed(3));
    }

    function render(Pg) {
        const t = Pg * TT;
        // hero: the text goes first, then the wordmark (the pin has left it by then)
        const ho = 1 - seg(t, 0.1, 0.9), wo = 1 - seg(t, 0.7, 1.5);
        put(ht, 'opacity', ho.toFixed(3));
        put(ht, 'transform', `translateY(${((1 - ho) * -18).toFixed(1)}px)`);
        vis(ht, ho > 0.001);
        put(wm, 'opacity', wo.toFixed(3));
        put(wm, 'transform', `translateY(${((1 - wo) * -30).toFixed(1)}px)`);
        vis(wm, wo > 0.001);
        if (hint) put(hint, 'opacity', (1 - seg(Pg, 0, 0.03, lin)).toFixed(3));

        // steps
        stp.forEach((e, i) => {
            const o = win(t, STEPS[i][0], STEPS[i][1]);
            put(e, 'opacity', o.toFixed(3));
            put(e, 'transform', `translateY(${((1 - o) * 10).toFixed(1)}px)`);
        });
        bars.forEach((e, i) => {
            put(e, '--f', clamp((t - STEPS[i][0]) / (STEPS[i][1] - STEPS[i][0])).toFixed(3));
        });
        put(prog, 'opacity', (seg(t, 1.8, 2.2, lin) * (1 - seg(t, 11.6, 12.0, lin))).toFixed(3));

        // phone: rises, scrolls through its four panels, then the camera goes through it
        const pa = eo(seg(t, 0.9, 1.9)), zoom = ei(seg(t, 11.9, 12.8)), s = scrollAt(t);
        put(cam, 'transform', `translate(${(VW / 2).toFixed(1)}px,${(VH / 2).toFixed(1)}px) scale(${ws.toFixed(4)})`);
        const po = seg(t, 0.95, 1.3, lin) * (1 - seg(t, 12.5, 12.8, lin));
        put(phone, 'transform', `perspective(1400px) translateY(${((1 - pa) * 640).toFixed(1)}px) rotateX(${((1 - pa) * 16).toFixed(2)}deg) scale(${lerp(1, 5, zoom).toFixed(3)})`);
        put(phone, 'opacity', po.toFixed(3));
        vis(viz, po > 0.001);
        put(el.glow, 'opacity', ((0.35 + 0.65 * pa) * (1 - zoom)).toFixed(3));
        put(el.glow, 'transform', `scale(${(1 + zoom * 0.5).toFixed(3)})`);
        put(el.trk, 'transform', `translateY(${(-s * PANEL).toFixed(1)}px)`);
        const moving = TR.some(([a, b]) => t > a - 0.1 && t < b + 0.2);
        put(el.thumb, 'top', (14 + (s / 3) * (PH_H - VP - 28 - 120)).toFixed(1) + 'px');
        put(el.thumb, 'opacity', (moving ? 0.85 : 0.25).toFixed(2));

        // step 1: typing (the pin follows the caret), step 2: the business is highlighted in place, step 3: the button is pressed, step 4: inquiry and report
        const n = Math.round(seg(t, 2.05, 3.1, lin) * WORD.length);
        if (el.typed._n !== n) { el.typed._n = n; el.typed.textContent = WORD.slice(0, n); }
        tw = (fullW * n) / Math.max(1, WORD.length);
        put(el.me, '--h', seg(t, 4.9, 5.7, lin).toFixed(3));
        const pr = seg(t, 8.8, 8.95, lin) * (1 - seg(t, 8.95, 9.2, lin));
        put(el.btn, 'transform', `scale(${(1 - 0.06 * pr).toFixed(3)})`);
        const sent = t > 8.95 ? SENT : LABEL;
        if (el.btnT.textContent !== sent) el.btnT.textContent = sent;
        const ti = seg(t, 10.0, 10.55, lin);
        put(el.toast, 'transform', `translateY(${((1 - eob(ti)) * -70).toFixed(1)}px)`);
        put(el.toast, 'opacity', clamp(ti * 3).toFixed(3));
        bs.forEach((e, i) => put(e, 'transform', `scaleY(${eo(seg(t, 10.5 + i * 0.08, 11.2 + i * 0.08, lin)).toFixed(3)})`));

        renderPin(t, s);

        // portal: a ring and a flash from the middle of the phone, then the paper and the closing line
        const ru = seg(t, 11.9, 13.0, lin), fu = seg(t, 12.1, 12.5, lin), fd = seg(t, 12.75, 13.05, lin);
        put(el.ring, 'transform', `translate(${ox.toFixed(1)}px,${oy.toFixed(1)}px) scale(${(0.3 + ru * 4.5).toFixed(3)})`);
        put(el.ring, 'opacity', (ru > 0 && ru < 1 ? (1 - ru) * 0.9 : 0).toFixed(3));
        const big = (Math.hypot(FW, FH) / 100) * 1.7;
        put(el.flash, 'transform', `translate(${ox.toFixed(1)}px,${oy.toFixed(1)}px) scale(${(1 + fu * big).toFixed(2)})`);
        put(el.flash, 'opacity', (fu * (1 - fd)).toFixed(3));
        const pp = seg(t, 12.45, 13.0, lin);
        put(el.paper, 'opacity', pp.toFixed(3));
        vis(el.paper, pp > 0);
        const eu = seg(t, 12.9, 13.6, eo);
        put(el.end, 'opacity', eu.toFixed(3));
        put(el.end, 'transform', `translateY(${((1 - eu) * 16).toFixed(1)}px)`);
        vis(el.end, eu > 0);
        // once the paper covers the stage nothing behind it needs painting or drawing
        const gone = pp >= 1;
        if (gone !== shared.done) {
            shared.done = gone;
            vis(dark, !gone);
            root.dispatchEvent(new Event(gone ? 'g-sc-done' : 'g-sc-back'));
        }
        shared.p = Pg;
    }

    function tick() {
        raf = 0;
        if (!on) return;
        const top = root.getBoundingClientRect().top; // the only layout read of the frame
        target = clamp(-top / range);
        cur += (target - cur) * 0.14;
        if (Math.abs(target - cur) < 0.0004) cur = target;
        if (cur !== lastP) { lastP = cur; render(cur); }
        if (cur !== target) raf = requestAnimationFrame(tick);
    }
    const schedule = () => { if (on && !raf) raf = requestAnimationFrame(tick); };

    function enable() {
        if (on) return;
        on = true;
        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', onResize);
        root.classList.add('is-on');
        raf = requestAnimationFrame(() => { // after the class took effect: measure, then draw the current frame
            raf = 0;
            measure();
            const top = root.getBoundingClientRect().top;
            cur = target = clamp(-top / range);
            lastP = -1;
            render(cur);
            lastP = cur;
            root.classList.add('is-ready'); // the flying pin sits exactly on the resting one: swap them
            ready = true;
        });
    }
    function disable() {
        if (!on) return;
        on = false;
        window.removeEventListener('scroll', schedule);
        window.removeEventListener('resize', onResize);
        root.classList.remove('is-on', 'is-ready');
        if (raf) cancelAnimationFrame(raf);
        raf = 0;
        shared.done = false;
        shared.p = 0;
        // leave no inline state behind: the base layout is pure CSS
        touched.forEach((e) => { for (const k in e._c) e.style.removeProperty(k); e._c = null; });
        touched.clear();
        el.typed._n = undefined;
        el.typed.textContent = WORD;
        el.btnT.textContent = LABEL;
        root.dispatchEvent(new Event('g-sc-back'));
    }
    let rs = 0;
    function onResize() {
        if (rs) return;
        rs = requestAnimationFrame(() => { rs = 0; measure(); lastP = -1; schedule(); });
    }

    if (!reduce.matches) enable();
    const change = () => (reduce.matches ? disable() : enable());
    reduce.addEventListener ? reduce.addEventListener('change', change) : reduce.addListener && reduce.addListener(change);
    // Fonts change the size of the wordmark and the text: measure again once they are ready.
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => { if (on && ready) onResize(); });
}

const root = document.querySelector('[data-g-scene]');
if (root) {
    const stage = root.querySelector('.g-sc-stage') || root;
    topo(root, stage);
    story(root);
}
