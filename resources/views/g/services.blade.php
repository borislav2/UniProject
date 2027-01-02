@extends('layouts.public')

{{-- /uslugi in design G: the eight services with a Kreo scene, one sentence, Kreo's own short explanation and at most four inclusions each (no price or package here since 26.12.2026), then the interactive panel and the next step. The funnel is gone (third round, 16.11.2026). --}}
@section('title', __('Уеб разработка, SEO и дигитален маркетинг'))
@section('meta_description', __('Услуги на Creatium Lab за уебсайтове, онлайн магазини, SEO, GEO, Google Maps, реклама, съдържание, поддръжка и автоматизации.'))
@section('g_lean', 'inner')

@php
    // The services in plain words, each from service_pages (what it is, what we do, what you get, the package). Every service of the list, in its order.
    $services = collect((array) site('service_pages'));
    // The Kreo scene of each service (the stills of the process on its page, tools/kreo/render.mjs).
    $gStills = ['ai_agents' => 'svc-ai-agents-2', 'shopping' => 'svc-shopping-1', 'software' => 'svc-software-2', 'website' => 'kreo-2', 'seo' => 'svc-seo-1', 'google' => 'svc-google-3', 'email' => 'svc-email-4', 'support' => 'svc-support-3'];
    $gPage = app(\App\Support\Content::class)->withDefaults('services_page');
@endphp

@php
    // A link from the page head to the interactive panel at the bottom, with the panel's own heading as the label (no new copy).
    $gJump = \Illuminate\Support\Facades\Blade::render('<a class="g-link g-jump" href="#sistema"><span>{{ $label }}</span><x-icon name="arrow-right" class="g-ar g-ar-down" /></a>', ['label' => \App\Support\GPanel::texts()['title']]);
@endphp

@section('content')
@include('partials.g.page-head', ['heading' => filled($gPage['g_title'] ?? null) ? $gPage['g_title'] : $page['title'], 'sub' => filled($gPage['g_text'] ?? null) ? $gPage['g_text'] : $page['intro'], 'more' => (array) ($gPage['g_more'] ?? []), 'actions' => $gJump, 'dark' => true])

@include('partials.g.platforms')

<section class="g-s">
    <div class="g-wrap">
        <div class="g-svc-list">
            @foreach($services as $key => $service)
                <article id="{{ $service['slug'] }}" class="g-svc" data-g-service="{{ $key }}">
                    <div class="g-svc-vis">@include('partials.g.kreo-still', ['base' => $gStills[$key], 'wide' => 720, 'height' => 540, 'alt' => __('Роботът Крео показва услугата') . ' ' . $service['menu']])</div>
                    <div class="g-svc-body">
                    <div class="g-svc-main">
                        <h2 class="g-h">{{ $service['g_card_title'] ?? $service['menu'] }}</h2>
                        @if(filled($service['g_card'] ?? null))<p class="g-svc-card">{{ $service['g_card'] }}</p>@else<p class="g-svc-tag">{{ filled($service['g_what'] ?? null) ? $service['g_what'] : $service['lead'] }}</p>@endif
                        @if(filled($service['g_kreo'] ?? null))
                        <div class="g-svc-kreo"><p class="g-mono">{{ __('Крео обяснява') }}</p><p>{{ $service['g_kreo'] }}</p></div>
                        @endif
                        <a class="g-link" href="{{ \App\Http\Controllers\PageController::serviceUrl($key) }}">{{ __('Научете повече') }}</a>
                    </div>
                    <div class="g-svc-inc">
                        <h3 class="g-mono g-mute">{{ __('Какво правим') }}</h3>
                        <ul class="g-list">
                            @foreach(array_slice((array) ($service['g_includes'] ?? $service['includes']), 0, 4) as $item)<li><span>{{ $item }}</span></li>@endforeach
                        </ul>
                    </div>
                    </div>
                </article>
            @endforeach
            {{-- A service without a page of its own: the button leads to the form. --}}
            @if(filled($gPage['g_brand']['title'] ?? null))
                <article id="brand" class="g-svc" data-g-service-brand>
                    <div class="g-svc-vis">@include('partials.g.kreo-still', ['base' => 'svc-ai-agents-3', 'wide' => 720, 'height' => 540, 'alt' => __('Роботът Крео показва услугата') . ' ' . $gPage['g_brand']['title']])</div>
                    <div class="g-svc-body">
                    <div class="g-svc-main">
                        <h2 class="g-h">{{ $gPage['g_brand']['title'] }}</h2>
                        <p class="g-svc-card">{{ $gPage['g_brand']['text'] ?? '' }}</p>
                        <a class="g-link" href="{{ g_offer_url() }}">{{ __('Обсъдете проекта си') }}</a>
                    </div>
                    <div class="g-svc-inc">
                        <h3 class="g-mono g-mute">{{ __('Какво правим') }}</h3>
                        <ul class="g-list">
                            @foreach((array) ($gPage['g_brand']['includes'] ?? []) as $item)<li><span>{{ $item }}</span></li>@endforeach
                        </ul>
                    </div>
                    </div>
                </article>
            @endif
        </div>
    </div>
</section>

@include('partials.g.panel')

<section class="g-closer">
    <div class="g-wrap">
        <div class="g-closer-in">
            <p class="g-closer-t g-h">{{ $page['cta_title'] }}</p>
            <div class="g-closer-a"><a class="g-btn" href="{{ lroute('contact') }}#kontakt">{{ $page['cta_button'] }}<i></i></a></div>
        </div>
        <div class="g-closer-sub">
            <p><b>{{ __('Проверете сайта си за минута') }}</b> {{ __('Въведете адреса и имейл и ще получите отчет за HTTPS, скоростта на сървъра, заглавията за Google, телефона и още.') }}</p>
            <a class="g-link" href="{{ lroute('site-check') }}">{{ __('Безплатна проверка на сайт') }}</a>
        </div>
    </div>
</section>
@endsection
