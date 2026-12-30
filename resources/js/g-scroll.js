// Static contours at the edges of the hero. Only redraw when its size or the theme changes.
const canvas = document.querySelector('[data-g-scene] .g-sc-topo');
const ctx = canvas?.getContext('2d');
if (ctx) {
    const draw = () => {
        const { clientWidth: w, clientHeight: h } = canvas;
        const scale = Math.min(window.devicePixelRatio || 1, 2);
        const css = getComputedStyle(document.documentElement);
        const line = `rgba(${css.getPropertyValue('--g-canvas-ink')}, .14)`;
        const accent = `rgba(${css.getPropertyValue('--g-canvas-accent')}, .55)`;
        canvas.width = w * scale;
        canvas.height = h * scale;
        ctx.scale(scale, scale);
        for (const side of [-1, 1]) {
            ctx.save();
            ctx.translate(side === 1 ? 0 : w, 0);
            ctx.scale(side, 1);
            const reach = Math.min(w * .24, 380);
            for (let i = 0; i < 18; i++) {
                const x = reach * (1 - i / 19);
                ctx.beginPath();
                ctx.moveTo(x * .8, -1);
                ctx.bezierCurveTo(x * .1, h * .21, x * 1.6, h * .33, x * .55, h * .54);
                ctx.bezierCurveTo(-x * .3, h * .72, x * .9, h * .85, x * .3, h);
                ctx.strokeStyle = i === 9 ? accent : line;
                ctx.stroke();
            }
            ctx.restore();
        }
    };
    draw();
    // The theme switch changes the class on <html>.
    new MutationObserver(draw).observe(document.documentElement, { attributeFilter: ['class'] });
    if ('ResizeObserver' in window) new ResizeObserver(draw).observe(canvas);
    else window.addEventListener('resize', draw, { passive: true });
}
