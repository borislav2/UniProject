{{--
    The short form of every service page in design G (video review, 26.12.2026): business name or website and email are required, name and phone are optional.
    It posts to the contact route with form=g (the same validation, honeypot, consent, Turnstile and lead as the main G form) and a hidden direction of the service.
    $page = the service page.
--}}
@php
    $direction = $page['g_direction'] ?? 'website';
    $subText = \App\Support\Subscription\PlanCatalog::active() ? (array) site('subscription') : null;
@endphp
<div id="zapitvane" class="g-fbox g-svf">
    @if(session('success'))
        <div class="g-thanks" role="status" tabindex="-1" data-svf-thanks>
            <p class="g-mono">{{ __('Изпратено') }}</p>
            <h2 class="g-h">{{ __('Благодарим!') }}</h2>
            <p>{{ session('success') }}</p>
        </div>
        <script>document.addEventListener('DOMContentLoaded', function () { var t = document.querySelector('[data-svf-thanks]'); if (t) { t.scrollIntoView({ block: 'center' }); t.focus({ preventScroll: true }); } });</script>
    @else
        <form action="{{ lroute('contact.submit') }}" method="POST" novalidate class="g-f" data-svc-form>
            @csrf
            <input type="hidden" name="form" value="g">
            <input type="hidden" name="g_directions[]" value="{{ $direction }}">
            <div class="g-trap" aria-hidden="true">
                <label for="svf-website">{{ __('Не попълвайте това поле') }}</label>
                <input type="text" id="svf-website" name="website" tabindex="-1" autocomplete="off">
            </div>
            @if(session('lead_error'))<p class="g-err" role="alert">{{ session('lead_error') }}</p>@endif
            <div class="g-svf-row">
                <div class="g-fld">
                    <label for="svf-site">{{ __('Име на бизнеса или уебсайт') }} <b aria-hidden="true">*</b></label>
                    <input class="g-in" type="text" id="svf-site" name="business_site" value="{{ old('business_site') }}" required maxlength="255" autocomplete="organization"@error('business_site') aria-invalid="true" aria-describedby="svf-err-site"@enderror>
                    @error('business_site')<p class="g-err" id="svf-err-site">{{ $message }}</p>@enderror
                </div>
                <div class="g-fld">
                    <label for="svf-email">{{ __('Имейл') }} <b aria-hidden="true">*</b></label>
                    <input class="g-in" type="email" id="svf-email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"@error('email') aria-invalid="true" aria-describedby="svf-err-email"@enderror>
                    @error('email')<p class="g-err" id="svf-err-email">{{ $message }}</p>@enderror
                </div>
                <div class="g-fld">
                    <label for="svf-name">{{ __('Вашето име') }}</label>
                    <input class="g-in" type="text" id="svf-name" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name"@error('name') aria-invalid="true" aria-describedby="svf-err-name"@enderror>
                    @error('name')<p class="g-err" id="svf-err-name">{{ $message }}</p>@enderror
                </div>
                <div class="g-fld">
                    <label for="svf-phone">{{ __('Телефон') }}</label>
                    <input class="g-in" type="tel" id="svf-phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel"@error('phone') aria-invalid="true" aria-describedby="svf-err-phone"@enderror>
                    @error('phone')<p class="g-err" id="svf-err-phone">{{ $message }}</p>@enderror
                </div>
            </div>
            @if($subText)
                {{-- The subscription model asks every G form for one line about the business. --}}
                <div class="g-fld">
                    <label for="svf-about">{{ $subText['form_about'] ?? '' }} <b aria-hidden="true">*</b></label>
                    <input class="g-in" type="text" id="svf-about" name="business_about" value="{{ old('business_about') }}" required maxlength="200"@error('business_about') aria-invalid="true" aria-describedby="svf-err-about"@enderror>
                    @error('business_about')<p class="g-err" id="svf-err-about">{{ $message }}</p>@enderror
                </div>
            @endif
            <div class="g-fld">
                <label class="g-chk">
                    <input type="checkbox" name="consent" value="1" required {{ old('consent') ? 'checked' : '' }}@error('consent') aria-invalid="true" aria-describedby="svf-err-consent"@enderror>
                    <span>{!! __('Запознат/а съм с :link.', ['link' => '<a href="' . e(lroute('privacy')) . '" target="_blank">' . e(__('Политиката за поверителност')) . '</a>']) !!}</span>
                </label>
                @error('consent')<p class="g-err" id="svf-err-consent">{{ $message }}</p>@enderror
            </div>
            @include('partials.turnstile')
            <button type="submit" class="g-btn g-big">{{ $page['g_button'] ?? __('Изпратете запитване') }}<i></i></button>
        </form>
        @include('partials.g.form-feedback', ['box' => '#zapitvane'])
    @endif
</div>
