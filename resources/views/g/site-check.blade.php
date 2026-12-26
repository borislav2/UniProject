@extends('layouts.public')

{{-- /proverka-na-sait in design G (owners' brief, 18.11.2026, section 9). A dark head with the headline and the request form beside it, the report mock-up with the four
     things we get for the client, the four points of the check and the FAQ. The check is both automatic (the report by email within minutes) and personal
     (a specialist writes within two working days, see App\Support\SiteCheck\ReviewDue). All texts come from config site_check_page (BG and EN). --}}
@php
    $sc = (array) site('site_check_page');
    $goals = (array) ($sc['goals'] ?? []);
    $faq = array_values((array) ($sc['faq'] ?? []));
    $different = array_values((array) ($sc['different'] ?? []));
@endphp
@section('title', $sc['seo_title'] ?? __('Безплатна проверка на сайт за SEO, скорост и Google'))
@section('meta_description', $sc['meta_description'] ?? '')
@section('g_lean', 'inner')

@section('content')
<section class="g-ph g-ph-dark g-ph-vis-on g-ph-check">
    <div class="g-wrap">
        <div class="g-ph-text">
            <h1 class="g-h">{{ $sc['title'] ?? '' }}</h1>
            <p class="g-lead">{{ $sc['text'] ?? '' }}</p>
        </div>
        <div class="g-ph-vis">
            <div id="site-check-form" class="g-fbox">
                @if(session('site_check_sent'))
                    <div class="g-thanks" role="status" tabindex="-1" data-g-thanks>
                        <p class="g-mono">{{ __('Изпратено') }}</p>
                        <h2 class="g-h">{{ $sc['thanks_title'] ?? '' }}</h2>
                        <p>{{ strtr($sc['thanks_text'] ?? '', [':domain' => session('site_check_domain', ''), ':email' => session('site_check_sent')]) }}</p>
                        {{-- The report is prepared after the response and comes by email, so the bar only shows that work is going on and never says that it is done. --}}
                        <div class="g-run">
                            <p class="g-run-h"><i aria-hidden="true"></i>{{ $sc['running_title'] ?? '' }}</p>
                            <div class="g-run-bar" aria-hidden="true"><span></span></div>
                            <ul class="g-run-steps">@foreach((array) ($sc['running_steps'] ?? []) as $step)<li>{{ $step }}</li>@endforeach</ul>
                            <p class="g-run-note">{{ $sc['running_note'] ?? '' }}</p>
                        </div>
                        <a class="g-btn g-ghost" href="{{ lroute('site-check') }}">{{ __('Проверете друг сайт') }}</a>
                    </div>
                    <script>(function () { var t = document.querySelector('#site-check-form [data-g-thanks]'); if (t) { t.scrollIntoView({ block: 'center' }); t.focus({ preventScroll: true }); } })();</script>
                @else
                    <form action="{{ lroute('site-check.submit') }}" method="POST" class="g-f" novalidate>
                        @csrf
                        @if(! empty($letterNote))<p class="g-hint">{{ $letterNote }}</p>@endif
                        <div class="g-trap" aria-hidden="true">
                            <label for="website">{{ __('Не попълвайте това поле') }}</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="g-fld">
                            <label for="domain">{{ $sc['domain_label'] ?? '' }}</label>
                            <input class="g-in" type="text" id="domain" name="domain" value="{{ old('domain', $prefill ?? '') }}" required inputmode="url" autocomplete="url" autocapitalize="off" spellcheck="false" placeholder="{{ __('vashiyatsait.bg') }}"@error('domain') aria-invalid="true" aria-describedby="err-domain"@enderror>
                            @error('domain')<p class="g-err" id="err-domain">{{ $message }}</p>@enderror
                        </div>
                        <div class="g-fld">
                            <label for="email">{{ $sc['email_label'] ?? '' }}</label>
                            <input class="g-in" type="email" id="email" name="email" value="{{ old('email', $prefillEmail ?? '') }}" required autocomplete="email"@error('email') aria-invalid="true" aria-describedby="err-email"@enderror>
                            @error('email')<p class="g-err" id="err-email">{{ $message }}</p>@enderror
                        </div>
                        <div class="g-fld">
                            <label for="goal">{{ $sc['goal_label'] ?? '' }}</label>
                            <select class="g-in" id="goal" name="goal"@error('goal') aria-invalid="true" aria-describedby="err-goal"@enderror>
                                <option value="">{{ $sc['goal_placeholder'] ?? '' }}</option>
                                @foreach($goals as $key => $label)<option value="{{ $key }}" @selected((string) old('goal') === (string) $key)>{{ $label }}</option>@endforeach
                            </select>
                            @error('goal')<p class="g-err" id="err-goal">{{ $message }}</p>@enderror
                        </div>
                        <div class="g-fld">
                            <label class="g-chk">
                                <input type="checkbox" name="consent" value="1" {{ old('consent') ? 'checked' : '' }}@error('consent') aria-invalid="true" aria-describedby="err-consent"@enderror>
                                <span>{!! __('Съгласявам се да ми изпратите отчета на този имейл и да се свържете с мен за него. Може да получа до три кратки писма за отчета и мога да се отпиша с едно кликване. Прочетох :link.', ['link' => '<a href="' . e(lroute('privacy')) . '" target="_blank">' . e(__('Политиката за поверителност')) . '</a>']) !!}</span>
                            </label>
                            @error('consent')<p class="g-err" id="err-consent">{{ $message }}</p>@enderror
                        </div>
                        @include('partials.turnstile')
                        <button type="submit" class="g-btn g-big">{{ $sc['button'] ?? '' }}</button>
                        <p class="g-promise">{{ $sc['promise'] ?? '' }}</p>
                    </form>
                    @include('partials.g.form-feedback', ['box' => '#site-check-form'])
                @endif
            </div>
        </div>
    </div>
</section>

<section class="g-s">
    <div class="g-wrap g-sys">
        <div class="g-sh">
            <p class="g-mono g-mute">{{ $sc['different_label'] ?? '' }}</p>
            <h2 class="g-h">{{ $sc['different_title'] ?? '' }}</h2>
            <div class="g-check-vis">@include('partials.g.site-check-visual', ['kind' => 'report'])</div>
        </div>
        <ol class="g-rows g-rows-tight g-numbered">
            @foreach($different as $item)
                <li><span class="g-n g-mono" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span><h3>{{ $item['title'] ?? '' }}</h3><p>{{ $item['text'] ?? '' }}</p></li>
            @endforeach
        </ol>
    </div>
</section>

@include('partials.site-check-explain')

{{-- „След проверката“: двете платени стъпки по желание. Без бутони, защото поръчката иска отчет (линкът в имейла). --}}
@php
    $after = (array) site('site_check_offers.after');
    $fixOffer = \App\Support\SiteCheck\Offers::text('fix');
    $monitorOffer = \App\Support\SiteCheck\Offers::text('monitor');
@endphp
<section class="g-s">
    <div class="g-wrap g-sys">
        <div class="g-sh">
            <h2 class="g-h">{{ $after['title'] ?? '' }}</h2>
            <p class="g-lead">{{ $after['text'] ?? '' }}</p>
        </div>
        <ol class="g-rows g-rows-tight g-numbered">
            <li><span class="g-n g-mono" aria-hidden="true">01</span><h3>{{ $fixOffer['name'] ?? '' }}, {{ \App\Support\SiteCheck\Offers::priceLine('fix') }}</h3><p>{{ \App\Support\SiteCheck\Offers::fill((string) ($after['fix_text'] ?? ''), 'fix') }}</p></li>
            <li><span class="g-n g-mono" aria-hidden="true">02</span><h3>{{ $monitorOffer['name'] ?? '' }}, {{ \App\Support\SiteCheck\Offers::priceLine('monitor') }}</h3><p>{{ \App\Support\SiteCheck\Offers::fill((string) ($after['monitor_text'] ?? ''), 'monitor') }}</p></li>
        </ol>
    </div>
</section>

<section class="g-s g-last">
    <div class="g-wrap g-sys">
        <div class="g-sh">
            <div class="g-check-vis">@include('partials.g.site-check-visual', ['kind' => 'points'])</div>
        </div>
        <div>
            <h2 class="g-h g-sub-h g-faq-h">{{ $sc['faq_title'] ?? '' }}</h2>
            @include('partials.g.faq', ['items' => $faq])
        </div>
    </div>
</section>

{{-- '@' . 'context': Blade иначе чете @context като своя директива и поврежда ключа. --}}
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(fn ($qa) => ['@type' => 'Question', 'name' => $qa['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa['a']]], $faq),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
</script>
@endsection
