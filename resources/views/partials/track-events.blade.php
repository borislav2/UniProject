{{-- Conversion events for GTM (SEO фаза 1, 21.12.2026). Only pushes to dataLayer, so nothing is sent before GTM loads, and what GTM does with an event
     follows the Consent Mode state above. No personal data: no phone, email, address of a site, text typed in a form or query string.
     Existing events stay as they are (consent_update, generate_lead from the contact form, site check and chat, chat_open, chat_teaser_shown, chat_new).
     New: pricing_view, project_view, pricing_cta_click, phone_click, contact_click, form_start, audit_start and audit_complete
     (audit_complete = the request was accepted and the report is on its way by email, not that the report has been read). --}}
@php
    $trackRoute = (string) optional(request()->route())->getName();
    $trackSlug = (string) optional(request()->route())->parameter('slug');
    $trackView = null;
    if (in_array($trackRoute, ['packages', 'en.packages'], true)) {
        $trackView = ['event' => 'pricing_view', 'page_type' => 'packages'];
    } elseif (in_array($trackRoute, ['blog.show', 'en.blog.show'], true) && in_array($trackSlug, ['kolko-struva-sait', 'how-much-does-a-website-cost'], true)) {
        $trackView = ['event' => 'pricing_view', 'page_type' => 'price_article'];
    } elseif (in_array($trackRoute, ['portfolio', 'en.portfolio'], true)) {
        $trackView = ['event' => 'project_view', 'project' => 'list'];
    } elseif (in_array($trackRoute, ['case-study', 'en.case-study'], true)) {
        $trackView = ['event' => 'project_view', 'project' => $trackSlug];
    }
@endphp
<script>
(function () {
    var dl = window.dataLayer = window.dataLayer || [];
    function push(o) { dl.push(o); }
    @if($trackView)
    push(@json(\App\Support\Subscription\PlanCatalog::active() && $trackView['event'] === 'pricing_view' ? $trackView + ['price_catalog' => '2027'] : $trackView));
    @endif
    @if(session('site_check_sent'))
    push({event: 'audit_complete', audit_status: 'report_requested'});
    @endif
    function area(el) { return el.closest('header') ? 'header' : (el.closest('footer') ? 'footer' : (el.closest('[data-chat-panel]') ? 'chat' : 'content')); }
    document.addEventListener('click', function (e) {
        var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!a) return;
        var href = (a.getAttribute('href') || '').toLowerCase();
        if (href.indexOf('tel:') === 0) { push({event: 'phone_click', link_area: area(a)}); return; }
        var method = href.indexOf('mailto:') === 0 || href.indexOf('/cdn-cgi/l/email-protection') !== -1 ? 'email'
            : (href.indexOf('viber:') === 0 ? 'viber' : (href.indexOf('wa.me') !== -1 || href.indexOf('whatsapp') !== -1 ? 'whatsapp' : null));
        if (method) { push({event: 'contact_click', contact_method: method, link_area: area(a)}); return; }
        @if(\App\Support\Subscription\PlanCatalog::active())
        if (a.hasAttribute('data-plan-slug')) {
            var index = a.getAttribute('data-plan-index');
            push({event: 'pricing_cta_click', plan_slug: a.getAttribute('data-plan-slug'), plan_index: index === null ? null : Number(index), price_catalog: '2027', billing_cycle: (href.match(/billing=(monthly|yearly)/) || [])[1], link_area: area(a)});
            return;
        }
        @endif
        var m = href.match(/[?&]paket=(\d+)/);
        if (m || a.hasAttribute('data-pricing-cta')) { push({event: 'pricing_cta_click', plan_index: m ? Number(m[1]) : null, link_area: area(a)}); }
    }, true);
    function kind(form) {
        var action = (form.getAttribute('action') || '').toLowerCase();
        if (/proverka-na-sait|website-check/.test(action)) return 'site_check';
        if (/paketi\/oferta|packages\/quote/.test(action)) return 'quote';
        if (/kontakti|\/contact/.test(action)) return 'contact';
        return null;
    }
    var started = new WeakSet();
    document.addEventListener('focusin', function (e) {
        var form = e.target && e.target.closest ? e.target.closest('form') : null;
        if (!form || started.has(form)) return;
        var type = kind(form);
        if (!type) return;
        started.add(form);
        push({event: 'form_start', form_type: type});
    });
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form && form.getAttribute && kind(form) === 'site_check') { push({event: 'audit_start'}); }
    }, true);
})();
</script>
