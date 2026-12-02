// Design G, /proekti: the tall full-page screenshot scrolls inside the laptop and the phone frame, so the whole page is seen.
//  - a mouse (hover and a fine pointer): hovering or focusing the scene scrolls to the bottom, leaving returns to the top;
//  - a touch device: the screenshots scroll to the bottom and back by themselves while at least half of the frame is in view, slowly and in a loop,
//    a tap on a frame (or the Pause button) stops and resumes them; they stop when out of view or when the tab is hidden;
//  - prefers-reduced-motion: nothing moves by itself, the frame can be scrolled by hand.
// The distance comes from the natural height of the image (shown height minus the frame), so it always ends at the bottom of the page.
// Also: the previous / next buttons of the industry strip.
const RM = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const HOVER = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
const HOLD = 1400; // ms to rest at the top and at the bottom in the loop

class Shot {
    constructor(el) {
        this.el = el;
        this.vp = el.querySelector('.g-dev-vp');
        this.img = el.querySelector('.g-dev-img');
        this.speed = parseFloat(el.dataset.gSpeed) || 120;
        this.dist = 0;
        this.anim = null;
        this.inView = false;
    }

    measure() {
        return Math.max(0, Math.round(this.img.offsetHeight - this.vp.clientHeight));
    }

    // One way takes dist / speed seconds, kept between 4 s and 28 s.
    oneWay() {
        return Math.min(28000, Math.max(4000, (this.dist / this.speed) * 1000));
    }

    build(loop) {
        const dist = this.measure();
        if (this.anim && Math.abs(dist - this.dist) < 2) return;
        const old = this.anim;
        const fraction = old && old.effect.getComputedTiming().duration ? (old.currentTime || 0) / old.effect.getComputedTiming().duration : 0;
        const wasRunning = old && old.playState === 'running';
        if (old) old.cancel();
        this.anim = null;
        this.dist = dist;
        if (dist < 8) return;
        const t = this.oneWay();
        const down = `translate3d(0, ${-dist}px, 0)`;
        const top = 'translate3d(0, 0, 0)';
        if (loop) {
            const total = 2 * t + 2 * HOLD;
            this.anim = this.img.animate([
                { transform: top, offset: 0, easing: 'linear' },
                { transform: top, offset: HOLD / total, easing: 'ease-in-out' },
                { transform: down, offset: (HOLD + t) / total, easing: 'linear' },
                { transform: down, offset: (2 * HOLD + t) / total, easing: 'ease-in-out' },
                { transform: top, offset: 1 },
            ], { duration: total, iterations: Infinity });
        } else {
            this.anim = this.img.animate([{ transform: top }, { transform: down }], { duration: Math.min(t, 24000), easing: 'ease-in-out', fill: 'both' });
        }
        this.anim.pause();
        this.anim.currentTime = fraction * this.anim.effect.getComputedTiming().duration;
        if (wasRunning) this.anim.play();
    }

    play(rate = 1) {
        if (!this.anim) return;
        this.anim.playbackRate = rate;
        this.anim.play();
    }

    pause() {
        if (this.anim) this.anim.pause();
    }
}

const scenes = Array.from(document.querySelectorAll('.g-pb-scene')).map((scene) => ({
    scene,
    shots: Array.from(scene.querySelectorAll('[data-g-dev][data-g-scroll]')).map((el) => new Shot(el)),
    toggle: scene.querySelector('[data-g-toggle]'),
    userPaused: false,
})).filter((s) => s.shots.length);

scenes.forEach((s) => {
    if (RM) {
        // No movement of its own: the frame scrolls by hand (wheel, touch or scrollbar).
        s.shots.forEach((shot) => {
            shot.el.classList.add('is-manual');
            const hint = shot.el.querySelector('.g-dev-hint');
            if (hint) hint.remove();
        });
        return;
    }

    const loop = !HOVER;
    let sync = () => {};
    const rebuild = () => s.shots.forEach((shot) => shot.build(loop));
    let queued = false;
    const later = () => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => { queued = false; rebuild(); sync(); });
    };
    s.shots.forEach((shot) => {
        shot.img.addEventListener('load', later);
        if ('ResizeObserver' in window) {
            const ro = new ResizeObserver(later);
            ro.observe(shot.img);
            ro.observe(shot.vp);
        }
    });
    window.addEventListener('resize', later);
    rebuild();

    if (!loop) {
        // Mouse: hover or keyboard focus on the scene.
        const go = () => { s.shots.forEach((shot) => { shot.el.classList.add('is-hot'); shot.play(1); }); };
        const back = () => { s.shots.forEach((shot) => { shot.el.classList.remove('is-hot'); shot.play(-2.5); }); };
        s.scene.addEventListener('mouseenter', go);
        s.scene.addEventListener('mouseleave', back);
        s.scene.addEventListener('focusin', go);
        s.scene.addEventListener('focusout', (e) => { if (!s.scene.contains(e.relatedTarget)) back(); });
        return;
    }

    // Touch: automatic loop while in view.
    sync = () => {
        s.shots.forEach((shot) => {
            if (shot.inView && !s.userPaused && !document.hidden) shot.play(1); else shot.pause();
        });
    };
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                const shot = s.shots.find((x) => x.el === entry.target);
                shot.inView = entry.intersectionRatio >= 0.5 || entry.intersectionRect.height >= window.innerHeight * 0.5;
            });
            sync();
        }, { threshold: [0, 0.25, 0.5, 0.75, 1] });
        s.shots.forEach((shot) => io.observe(shot.el));
    }
    document.addEventListener('visibilitychange', sync);

    const setPaused = (value) => {
        s.userPaused = value;
        if (s.toggle) {
            s.toggle.setAttribute('aria-pressed', value ? 'true' : 'false');
            s.toggle.textContent = value ? s.toggle.dataset.resume : s.toggle.dataset.pause;
        }
        sync();
    };
    if (s.toggle) {
        s.toggle.hidden = false;
        s.toggle.addEventListener('click', () => setPaused(!s.userPaused));
    }
    // A tap on a frame toggles too (the laptop frame is a link to the site on a mouse, here the tap is the pause; the text link opens the site).
    s.shots.forEach((shot) => shot.el.addEventListener('click', (e) => {
        e.preventDefault();
        setPaused(!s.userPaused);
    }));
});

// ---- industry strip: previous / next ----
(function strip() {
    const track = document.querySelector('[data-g-strip-track]');
    const nav = document.querySelector('[data-g-strip-nav]');
    if (!track || !nav) return;
    const [prev, next] = Array.from(nav.querySelectorAll('[data-g-strip]'));
    const state = () => {
        const max = track.scrollWidth - track.clientWidth;
        nav.hidden = max < 8;
        prev.disabled = track.scrollLeft < 4;
        next.disabled = track.scrollLeft > max - 4;
    };
    nav.addEventListener('click', (e) => {
        const button = e.target.closest('[data-g-strip]');
        if (!button) return;
        const card = track.querySelector('.g-idea');
        const step = (card ? card.getBoundingClientRect().width : track.clientWidth * 0.8) + 20;
        track.scrollBy({ left: Number(button.dataset.gStrip) * step, behavior: RM ? 'auto' : 'smooth' });
    });
    track.addEventListener('scroll', state, { passive: true });
    window.addEventListener('resize', state);
    state();
})();
