{{--
    THE contact form of design G (third round, 16.11.2026: one form everywhere, on the home page, /kontakti and /paketi). It posts to the contact route with a hidden form=g.
    Two steps: 1. the basic data, 2. a package or separate directions plus an optional budget; the booking stays in a collapsed block.
    Preselected by ?paket=N (a package, the index in plans.g_items) and ?napravleniya=google,seo (directions); #service-<key> ticks a direction too.
--}}
@php
    $gPlans = \App\Support\GPlans::cards(app(\App\Support\Content::class)->withDefaults('plans'));
    $directions = (array) site('contact_directions_g');
    $budgets = (array) site('contact_budgets_g');
    $fromUrlPlans = request()->filled('paket') && collect($gPlans)->contains(fn ($card) => (string) $card['index'] === (string) request('paket')) ? [(string) request('paket')] : [];
    $fromUrlDirections = array_values(array_intersect(array_keys($directions), array_filter(explode(',', (string) request('napravleniya')))));
    $oldPlans = array_map('strval', (array) old('g_plans', $fromUrlPlans));
    $oldDirections = (array) old('g_directions', $fromUrlDirections);
    $oldBudget = old('budget', array_key_first($budgets));
    $bookingOpen = filled(old('consultation')) || $errors->has('consultation');
    $firstPhone = g_phones()[0] ?? null;
    // The subscription model: plans are chosen by their stable slug (?plan=slug) and there is no old budget list.
    $subPlans = \App\Support\Subscription\PlanCatalog::active() ? \App\Support\Subscription\PlanCatalog::plans() : null;
    if ($subPlans) {
        $gPlans = [];
        $budgets = [];
        $subText = (array) site('subscription');
        // Only the slug and the billing cycle come from the address, never a price. An old ?paket= link keeps its meaning as „not sure“ plus the old name.
        $legacyIndex = request()->filled('paket') && ctype_digit((string) request('paket')) ? (int) request('paket') : null;
        $legacyCard = $legacyIndex === null ? null : collect(\App\Support\GPlans::cards(app(\App\Support\Content::class)->legacy('plans')))->firstWhere('index', $legacyIndex);
        $oldSlug = (string) old('plan_slug', $subPlans->contains('slug', request('plan')) ? request('plan') : ($legacyCard ? 'unsure' : ''));
        $oldBilling = old('billing_cycle', request('billing') === 'yearly' ? 'yearly' : 'monthly');
    }
@endphp
<span id="contact-form"></span>
<div id="g-contact-form" class="g-fbox">
    @if(session('success'))
        <div class="g-thanks" role="status" tabindex="-1">
            <p class="g-mono">{{ __('Изпратено') }}</p>
            <h2 class="g-h">{{ __('Благодарим!') }}</h2>
            <p>{{ session('success') }}</p>
            @unless($subPlans)
            <ol class="g-next">
                <li><b>{{ __('Преглеждаме запитването') }}</b><span>{{ __('Прочитаме какво търсите и подготвяме въпросите си.') }}</span></li>
                <li><b>{{ __('Свързваме се с вас') }}</b><span>{{ __('По имейл или телефон, както сте оставили.') }}</span></li>
                <li><b>{{ __('Уговаряме разговор') }}</b><span>{{ __('Предлагаме следващата стъпка и ясна оферта.') }}</span></li>
            </ol>
            @endunless
            @if($firstPhone)
                <p class="g-hint">{{ __('Бързате ли? Обадете се на') }} <a href="{{ \App\Support\Phone::tel($firstPhone) }}">{{ $firstPhone }}</a>.</p>
            @endif
        </div>
    @else
        <form action="{{ lroute('contact.submit') }}" method="POST" novalidate class="g-f" data-contact-form>
            @csrf
            <input type="hidden" name="form" value="g">
            <div class="g-trap" aria-hidden="true">
                <label for="website">{{ __('Не попълвайте това поле') }}</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>
            <p class="g-hint g-req">{{ __('Полетата със звезда са задължителни.') }}</p>
            @if(session('lead_error'))<p class="g-err" role="alert">{{ session('lead_error') }}</p>@endif

            <section class="g-fstep" aria-labelledby="gf-step-1">
                <{{ $stepTag ?? 'h3' }} class="g-fstep-h" id="gf-step-1"><span class="g-mono">1.</span> {{ __('Основни данни') }}</{{ $stepTag ?? 'h3' }}>
                <div class="g-fgrid">
                    <div class="g-fld">
                        <label for="business_site">{{ __('Име на бизнеса или уебсайт') }}@unless($subPlans) <b aria-hidden="true">*</b>@endunless</label>
                        <input class="g-in" type="text" id="business_site" name="business_site" value="{{ old('business_site') }}" {{ $subPlans ? '' : 'required' }} maxlength="255" autocomplete="organization"@error('business_site') aria-invalid="true" aria-describedby="err-business_site"@enderror>
                        <p class="g-hint">{{ __('Ако имате сайт, ще го прегледаме предварително, за да сме максимално полезни в разговора.') }}</p>
                        @error('business_site')<p class="g-err" id="err-business_site">{{ $message }}</p>@enderror
                    </div>
                    <div class="g-fld">
                        <label for="email">{{ __('Имейл') }}@unless($subPlans) <b aria-hidden="true">*</b>@endunless</label>
                        <input class="g-in" type="email" id="email" name="email" value="{{ old('email') }}" {{ $subPlans ? '' : 'required' }} maxlength="255" autocomplete="email" placeholder="{{ __('ime@firma.bg') }}"@error('email') aria-invalid="true" aria-describedby="err-email"@enderror>
                        @if($subPlans)<p class="g-hint">{{ $subText['form_contact'] }}</p>@endif
                        @error('email')<p class="g-err" id="err-email">{{ $message }}</p>@enderror
                    </div>
                    <div class="g-fld">
                        <label for="name">{{ __('Вашето име') }}</label>
                        <input class="g-in" type="text" id="name" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name"@error('name') aria-invalid="true" aria-describedby="err-name"@enderror>
                        @error('name')<p class="g-err" id="err-name">{{ $message }}</p>@enderror
                    </div>
                    <div class="g-fld">
                        <label for="phone">{{ __('Телефон') }}</label>
                        <input class="g-in" type="tel" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" placeholder="{{ __('08X XXX XXXX') }}"@error('phone') aria-invalid="true" aria-describedby="err-phone"@enderror>
                        <p class="g-hint">{{ __('Оставете номер, ако предпочитате да ви се обадим или да се свържем с вас по Viber или WhatsApp.') }}</p>
                        @error('phone')<p class="g-err" id="err-phone">{{ $message }}</p>@enderror
                    </div>
                </div>
                @if($subPlans)
                    <div class="g-fld">
                        <label for="business_about">{{ $subText['form_about'] }} <b aria-hidden="true">*</b></label>
                        <input class="g-in" type="text" id="business_about" name="business_about" value="{{ old('business_about') }}" required maxlength="200"@error('business_about') aria-invalid="true" aria-describedby="err-business_about"@enderror>
                        @error('business_about')<p class="g-err" id="err-business_about">{{ $message }}</p>@enderror
                    </div>
                @endif
            </section>

            <section class="g-fstep" aria-labelledby="gf-step-2">
                <{{ $stepTag ?? 'h3' }} class="g-fstep-h" id="gf-step-2"><span class="g-mono">2.</span> {{ __('Избор на посока или пакет') }}</{{ $stepTag ?? 'h3' }}>
                <p class="g-fq">{{ __('Кой вариант е най-близо до нуждите ви?') }}</p>
                <p class="g-hint g-fq-hint">{{ __('Можете да изберете пакет или отделни направления.') }}</p>

                @if($subPlans)
                    <fieldset class="g-fld g-opts"@error('plan_slug') data-g-invalid tabindex="-1" aria-describedby="err-plan_slug"@enderror>
                        <legend>{{ $subText['form_plan'] }}</legend>
                        <div class="g-chips">
                            @foreach($subPlans as $plan)
                                <label class="g-chip-opt"><input type="radio" name="plan_slug" value="{{ $plan->slug }}" @checked($oldSlug === $plan->slug)><span>{{ $plan->name }} <small>({{ $plan->is_custom ? $subText['custom'] : \App\Support\Subscription\PlanCatalog::price($plan, $plan->monthly) . $subText['per_month'] }})</small></span></label>
                            @endforeach
                            <label class="g-chip-opt"><input type="radio" name="plan_slug" value="unsure" @checked($oldSlug === 'unsure')><span>{{ $subText['form_unsure'] }}</span></label>
                        </div>
                        @error('plan_slug')<p class="g-err" id="err-plan_slug">{{ $message }}</p>@enderror
                        <p class="g-hint"><a href="{{ lroute('packages') }}#sravnenie">{{ $subText['compare_title'] }}</a></p>
                    </fieldset>
                    <fieldset class="g-fld g-opts">
                        <legend>{{ $subText['form_billing'] }}</legend>
                        <div class="g-chips">
                            @foreach(['monthly', 'yearly'] as $cycle)
                                <label class="g-chip-opt"><input type="radio" name="billing_cycle" value="{{ $cycle }}" @checked($oldBilling === $cycle)><span>{{ $subText[$cycle] }}</span></label>
                            @endforeach
                        </div>
                    </fieldset>
                    @if($legacyCard)<input type="hidden" name="legacy_package" value="{{ $legacyIndex }}">@endif
                @endif

                {{-- Two bordered dropdowns with checkboxes (<details>, so they open without JavaScript); the script below writes the choice in the summary. --}}
                @if($gPlans || $directions)
                    <div class="g-fgrid">
                        @if($gPlans)
                            <fieldset class="g-fld g-opts"@error('g_plans.*') data-g-invalid tabindex="-1" aria-describedby="err-g_plans"@enderror>
                                <legend>{{ __('Готови пакети') }}</legend>
                                <details class="g-pick" data-g-pick data-empty="{{ __('Изберете пакет') }}">
                                    <summary class="g-in"><span data-g-pick-label>{{ __('Изберете пакет') }}</span></summary>
                                    <div class="g-pick-list">
                                        @foreach($gPlans as $card)
                                            <label class="g-pick-opt"><input type="checkbox" name="g_plans[]" value="{{ $card['index'] }}" @checked(in_array((string) $card['index'], $oldPlans, true)) data-label="{{ \App\Support\GPlans::label($card) }}"><span>{{ \App\Support\GPlans::label($card) }}@if(\App\Support\GPlans::priceLine($card) !== '') <small>{{ \App\Support\GPlans::priceLine($card) }}</small>@endif</span></label>
                                        @endforeach
                                    </div>
                                </details>
                                @error('g_plans.*')<p class="g-err" id="err-g_plans">{{ $message }}</p>@enderror
                            </fieldset>
                        @endif
                        @if($directions)
                            <fieldset class="g-fld g-opts"@error('g_directions.*') data-g-invalid tabindex="-1" aria-describedby="err-g_directions"@enderror>
                                <legend>{{ __('Или конкретни направления') }}</legend>
                                <details class="g-pick" data-g-pick data-empty="{{ __('Изберете услуги') }}">
                                    <summary class="g-in"><span data-g-pick-label>{{ __('Изберете услуги') }}</span></summary>
                                    <div class="g-pick-list">
                                        @foreach($directions as $key => $direction)
                                            <label class="g-pick-opt"><input type="checkbox" name="g_directions[]" value="{{ $key }}" @checked(in_array($key, $oldDirections, true)) data-label="{{ $direction }}"><span>{{ $direction }}</span></label>
                                        @endforeach
                                    </div>
                                </details>
                                @error('g_directions.*')<p class="g-err" id="err-g_directions">{{ $message }}</p>@enderror
                            </fieldset>
                        @endif
                    </div>
                @endif

                @if($budgets)
                    <div class="g-fld">
                        <label for="budget">{{ __('Ориентировъчен месечен бюджет') }}</label>
                        <select class="g-in" id="budget" name="budget"@error('budget') aria-invalid="true" aria-describedby="err-budget"@enderror>
                            @foreach($budgets as $key => $label)
                                <option value="{{ $key }}"{{ (string) $oldBudget === (string) $key ? ' selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('budget')<p class="g-err" id="err-budget">{{ $message }}</p>@enderror
                    </div>
                @endif
            </section>

            <details class="g-more-fields" data-booking-details{{ $bookingOpen ? ' open' : '' }}>
                <summary><span>{{ __('Искате ли да запазите час за разговор? (по желание)') }}</span><i aria-hidden="true"></i></summary>
                @include('partials.g.booking')
            </details>

            <div class="g-fld">
                <label class="g-chk">
                    <input type="checkbox" name="consent" value="1" required {{ old('consent') ? 'checked' : '' }}@error('consent') aria-invalid="true" aria-describedby="err-consent"@enderror>
                    <span>{!! __('Запознат/а съм с :link.', ['link' => '<a href="' . e(lroute('privacy')) . '" target="_blank">' . e(__('Политиката за поверителност')) . '</a>']) !!}</span>
                </label>
                @error('consent')<p class="g-err" id="err-consent">{{ $message }}</p>@enderror
            </div>
            @include('partials.turnstile')
            <button type="submit" class="g-btn g-big">{{ __('Изпратете') }}</button>
        </form>
        @include('partials.g.form-feedback', ['box' => '#g-contact-form'])
    @endif
</div>
<script>
    (function () {
        var form = document.querySelector('#g-contact-form [data-contact-form]');
        var box = document.getElementById('g-contact-form');
        if (!form) return;
        var details = form.querySelector('[data-booking-details]');

        // The two dropdowns: the summary shows what is ticked, a click outside or Esc closes them, one is open at a time.
        var picks = Array.prototype.slice.call(form.querySelectorAll('[data-g-pick]'));
        function syncPicks() {
            picks.forEach(function (pick) {
                var on = Array.prototype.map.call(pick.querySelectorAll('input:checked'), function (input) { return input.dataset.label; });
                pick.querySelector('[data-g-pick-label]').textContent = on.length ? on.join(', ') : pick.dataset.empty;
            });
        }
        picks.forEach(function (pick) {
            pick.addEventListener('change', syncPicks);
            pick.addEventListener('toggle', function () { if (pick.open) picks.forEach(function (other) { if (other !== pick) other.open = false; }); });
            pick.addEventListener('keydown', function (e) { if (e.key === 'Escape' && pick.open) { pick.open = false; pick.querySelector('summary').focus(); } });
            // On a phone the open list pushes the page, so closing the other one can move this one under the sticky header (no scroll anchoring in older Safari).
            pick.querySelector('summary').addEventListener('click', function () { setTimeout(function () { if (pick.open && pick.getBoundingClientRect().top < 70) pick.closest('fieldset').scrollIntoView({ block: 'start' }); }, 50); });
            // Tab out of the list closes it. Not focusout: a press on an option gives the focus to <main tabindex="-1">, and the list would close before the click.
            pick.addEventListener('keydown', function (e) { if (e.key === 'Tab') setTimeout(function () { if (!pick.contains(document.activeElement)) pick.open = false; }, 0); });
        });
        document.addEventListener('click', function (e) { picks.forEach(function (pick) { if (!pick.contains(e.target)) pick.open = false; }); });
        syncPicks();

        // #konsultatsiya opens the booking; #service-<key> ticks that direction. The form is shown from its top.
        function fromHash() {
            var m = location.hash.match(/^#service-([a-z_-]+)$/);
            if (m) {
                var c = form.querySelector('input[name="g_directions[]"][value="' + m[1] + '"]');
                if (c) { c.checked = true; syncPicks(); }
                box.scrollIntoView({ block: 'start' });
                return;
            }
            if (location.hash === '#konsultatsiya' && details) {
                details.open = true;
                details.scrollIntoView({ block: 'start' });
            }
        }
        fromHash();
        if (location.hash.length > 1) {
            if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
            window.addEventListener('load', function () { requestAnimationFrame(fromHash); });
        }
        window.addEventListener('hashchange', fromHash);
        document.addEventListener('click', function (e) {
            var a = e.target.closest('a[href$="#konsultatsiya"]');
            if (a && a.pathname === location.pathname && location.hash === '#konsultatsiya') setTimeout(fromHash, 0);
        });
    })();
</script>
@if(session('success'))
    <script>
        (function () {
            var box = document.getElementById('g-contact-form');
            box.scrollIntoView({ block: 'center' });
            var thanks = box.querySelector('.g-thanks');
            if (thanks) thanks.focus({ preventScroll: true });
        })();
    </script>
@endif
