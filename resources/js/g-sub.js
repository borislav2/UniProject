// Subscription model (CREATIUM_CATALOG=2027): the billing switch, the calculator and its dataLayer events. All amounts come ready from
// the server (PlanCatalog::matrix()); nothing is calculated here. Events carry only the choice (plan, billing, period, buyout), no personal data.
const dl = (window.dataLayer = window.dataLayer || []);
const track = (event, data = {}) => dl.push({ event, price_catalog: '2027', ...data });

const root = document.querySelector('[data-sub-root]');
if (root) {
    const buttons = root.querySelectorAll('[data-sub-toggle]');
    buttons.forEach((button) => button.addEventListener('click', () => {
        if (root.dataset.billing === button.dataset.subToggle) return;
        root.dataset.billing = button.dataset.subToggle;
        root.querySelectorAll('a[data-plan-slug]').forEach((a) => { a.href = a.href.replace(/billing=(monthly|yearly)/, `billing=${button.dataset.subToggle}`); });
        buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        track('pricing_billing_change', { billing_cycle: button.dataset.subToggle });
    }));
}

const calc = document.querySelector('[data-sub-calc]');
if (calc) {
    const form = calc.querySelector('.g-sub-form');
    const matrix = JSON.parse(calc.querySelector('[data-sub-matrix]').textContent);
    const out = (name) => calc.querySelector(`[data-out="${name}"]`);
    const picked = (name) => form.querySelector(`input[name="${name}"]:checked`);
    let started = false;
    let timer = null;

    const state = () => ({
        plan_slug: picked('calc_plan').value,
        billing_cycle: picked('calc_billing').value,
        period_months: Number(picked('calc_period').value),
        buyout_selected: picked('calc_end').value === '1',
    });

    const render = () => {
        const plan = picked('calc_plan');
        const custom = plan.dataset.custom === '1';
        // Periods shorter than the minimum term and a buyout without a price cannot be chosen.
        form.querySelectorAll('input[name="calc_period"]').forEach((input) => { input.disabled = !custom && Number(input.value) < Number(plan.dataset.term); });
        if (picked('calc_period')?.disabled || !picked('calc_period')) {
            form.querySelector('input[name="calc_period"]:not(:disabled)').checked = true;
        }
        const buyout = form.querySelector('input[name="calc_end"][value="1"]');
        buyout.disabled = !custom && plan.dataset.buyout !== '1';
        if (buyout.disabled && buyout.checked) form.querySelector('input[name="calc_end"][value="0"]').checked = true;

        calc.querySelectorAll('[data-inc]').forEach((el) => { el.hidden = el.dataset.inc !== plan.value; });
        calc.querySelectorAll('[data-calc-numbers]').forEach((el) => { el.hidden = custom; });
        calc.querySelector('[data-calc-custom]').hidden = !custom;
        const cta = calc.querySelector('[data-calc-cta]');
        cta.href = `${cta.dataset.base}?plan=${plan.value}&billing=${picked('calc_billing').value}#oferta`;
        cta.dataset.planSlug = plan.value;
        if (custom) return;

        const s = state();
        const q = matrix[`${s.plan_slug}|${s.billing_cycle}|${s.period_months}|${s.buyout_selected ? 1 : 0}`];
        if (!q) return;
        out('first').textContent = q.first;
        out('subscription').textContent = q.subscription;
        out('total').textContent = q.total;
        ['saving', 'buyout'].forEach((key) => {
            calc.querySelector(`[data-row="${key}"]`).hidden = !q[key];
            out(key).textContent = q[key] || '';
        });
        const note = out('note');
        note.textContent = (s.buyout_selected ? note.dataset.buyout : note.dataset.stays).replace(':months', q.paid);
    };

    form.addEventListener('change', (event) => {
        if (!started) { started = true; track('pricing_calculator_start', state()); }
        render();
        if (event.target.name === 'calc_end' && event.target.value === '1') track('pricing_buyout_select', state());
        if (event.target.name === 'calc_billing') track('pricing_billing_change', state());
        clearTimeout(timer);
        timer = setTimeout(() => {
            const s = state();
            track('pricing_calculator_result', picked('calc_plan').dataset.custom === '1' ? { plan_slug: s.plan_slug } : s);
        }, 900);
    });
    render();
}

const compare = document.querySelector('[data-sub-compare]');
if (compare && 'IntersectionObserver' in window) {
    const seen = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) { seen.disconnect(); track('pricing_compare_view'); }
    }, { threshold: 0.3 });
    seen.observe(compare.querySelector('table'));
}
