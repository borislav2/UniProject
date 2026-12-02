@extends('layouts.public')

{{-- /proekti in design G (portfolio redesign, 02.12.2026): every real project is a full-width band with its site in a laptop and a phone mock-up
     (the tall full-page screenshots scroll inside the frames, see resources/js/g-portfolio.js), then the industry sites as a swipeable strip.
     The text of a project is its own description and the link to its site, nothing else. --}}
@section('title', __('Проекти и сайтове за ресторант, хотел, салон и автосервиз'))
@section('meta_description', __('Сайтове за ресторант, хотел, салон, фитнес, зъболекар, адвокат, автосервиз, покриви, имоти и магазин. Вижте сайт, който носи запитвания.'))
@section('g_lean', 'inner')

@push('head')
    @vite('resources/js/g-portfolio.js')
@endpush

@php
    $trust = site('home_trust') ?? [];
    $gSizes = '(min-width: 1100px) 520px, (min-width: 760px) 44vw, 84vw';
    $hasProjects = $projects->isNotEmpty();
    $gFirstImage = true; // the first picture on the page (above the fold) is the LCP element: high priority, never lazy
    $ideasTitle = $trust['g_ideas_title'] ?? __('Идеи за вашия бранш');
@endphp

@section('content')
@if($hasProjects)
    @include('partials.g.page-head', ['heading' => $trust['g_portfolio_title'] ?? __('Реални проекти'), 'sub' => $trust['g_portfolio_lead'] ?? null])
@else
    @include('partials.g.page-head', ['heading' => __('Разгледайте работата ни')])
@endif

<div data-portfolio-grid>
    @foreach($projects as $project)
        @php
            $host = preg_replace('/^www\./', '', (string) parse_url((string) $project->website_url, PHP_URL_HOST));
            $shots = \App\Support\ProjectShots::for($project);
            $desktop = $shots['desktop'];
            $mobile = $shots['mobile'];
            $industryLink = g_industry_link();
            $label = $host !== '' ? $host : $project->name;
        @endphp
        <article class="g-pb {{ $loop->odd ? 'g-pb-dk' : 'g-pb-lt' }}{{ $loop->even ? ' g-pb-flip' : '' }}" id="projekt-{{ $project->id }}" data-g-band data-n="{{ sprintf('%02d', $loop->iteration) }}">
            <div class="g-wrap g-pb-g">
                <div class="g-pb-t">
                    <span class="g-mono g-pb-k">{{ sprintf('%02d', $loop->iteration) }} / {{ __('Реален проект') }}</span>
                    <h2 class="g-pb-name">{{ $project->name }}</h2>
                    <p class="g-pb-text">{{ $project->description }}</p>
                    <div class="g-pb-links">
                        @if($project->website_url)<a class="g-link" href="{{ $project->website_url }}" target="_blank" rel="noopener">{{ __('Посетете сайта') }} {{ $host }}<x-icon name="arrow-right" class="g-ar" /></a>@endif
                        <a class="g-link g-sub" href="{{ $industryLink['href'] }}">{{ $industryLink['label'] }}</a>
                    </div>
                </div>
                <div>
                    <div class="g-pb-scene{{ $mobile ? ' has-phone' : '' }}">
                        <div class="g-dev g-dev-desk" data-g-dev data-g-kind="desk"@if($desktop && $desktop['scroll']) data-g-scroll data-g-speed="170"@endif>
                            @if($project->website_url)<a class="g-dev-link" href="{{ $project->website_url }}" target="_blank" rel="noopener" aria-label="{{ __('Посетете сайта') }} {{ $host }}">@endif
                                <div class="g-dev-bar" aria-hidden="true"><i></i><i></i><i></i><span>{{ $label }}</span></div>
                                <div class="g-dev-vp">
                                    @if($desktop)
                                        <img class="g-dev-img" src="{{ $desktop['src'] }}"@if($desktop['srcset']) srcset="{{ $desktop['srcset'] }}" sizes="{{ $gSizes }}"@endif alt="{{ __('Началната страница на :host', ['host' => $label]) }}" width="{{ $desktop['width'] }}" height="{{ $desktop['height'] }}" @if($gFirstImage)fetchpriority="high" @else loading="lazy" @endif decoding="async">
                                        @php $gFirstImage = false; @endphp
                                        @if($desktop['scroll'])<span class="g-dev-hint g-mono" aria-hidden="true">{{ __('Посочете, за да разгледате страницата') }}</span>@endif
                                    @else
                                        <div class="g-noimg g-mono">{{ $project->name }}</div>
                                    @endif
                                </div>
                            @if($project->website_url)</a>@endif
                        </div>
                        @if($mobile)
                            <div class="g-dev g-dev-phone" data-g-dev data-g-kind="phone"@if($mobile['scroll']) data-g-scroll data-g-speed="95"@endif>
                                <div class="g-dev-vp">
                                    <img class="g-dev-img" src="{{ $mobile['src'] }}" alt="{{ __('Мобилната версия на :host', ['host' => $label]) }}" width="{{ $mobile['width'] }}" height="{{ $mobile['height'] }}" loading="lazy" decoding="async">
                                </div>
                            </div>
                        @endif
                        <button type="button" class="g-pb-tog" data-g-toggle hidden aria-pressed="false" data-pause="{{ __('Пауза') }}" data-resume="{{ __('Продължи') }}">{{ __('Пауза') }}</button>
                    </div>
                    <p class="g-pb-cap">{{ __('Снимки на живия сайт. Текстовете и снимките в него са на клиента.') }}</p>
                </div>
            </div>
        </article>
    @endforeach

    @if(! empty($demos))
        <section class="g-ideas" id="idei" aria-labelledby="g-ideas-h">
            <div class="g-wrap g-ideas-head">
                <div>
                    <h2 class="g-h" id="g-ideas-h">{{ $ideasTitle }}</h2>
                    @if(filled($trust['g_ideas_text'] ?? null))<p class="g-lead">{{ $trust['g_ideas_text'] }}</p>@endif
                </div>
                <div class="g-ideas-nav" data-g-strip-nav hidden>
                    <button type="button" class="g-ideas-btn" data-g-strip="-1" aria-label="{{ __('Предишни') }}"><x-icon name="arrow-right" class="g-ar g-ar-back" /></button>
                    <button type="button" class="g-ideas-btn" data-g-strip="1" aria-label="{{ __('Следващи') }}"><x-icon name="arrow-right" class="g-ar" /></button>
                </div>
            </div>
            <div class="g-strip" data-g-strip-track role="group" aria-label="{{ __('Сайтове по браншове') }}">
                @foreach($demos as $demo)
                    @php $industryLink = g_industry_link($demo); @endphp
                    <article class="g-idea">
                        <a class="g-idea-im" href="{{ route('demo.show', $demo['slug']) }}" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">
                            @if(is_file(public_path('images/demos/' . $demo['slug'] . '.webp')))
                                <img src="{{ demo_img($demo['slug']) }}" srcset="{{ demo_srcset($demo['slug']) }}" sizes="(min-width: 1000px) 520px, 84vw" alt="{{ $demo['name'] }}, {{ $demo['industry'] }}" width="960" height="600" @if($gFirstImage)fetchpriority="high" @else loading="lazy" @endif decoding="async">
                                @php $gFirstImage = false; @endphp
                            @endif
                        </a>
                        <span class="g-mono g-idea-ind">{{ $demo['industry'] }}</span>
                        <h3 class="g-idea-name">{{ $demo['name'] }}</h3>
                        <p class="g-idea-text">{{ filled($demo['g_micro'] ?? null) ? $demo['g_micro'] : $demo['description'] }}</p>
                        <div class="g-case-links">
                            <a class="g-link" href="{{ route('demo.show', $demo['slug']) }}" target="_blank" rel="noopener">{{ __('Вижте сайта') }}<x-icon name="arrow-right" class="g-ar" /></a>
                            <a class="g-link g-sub" href="{{ $industryLink['href'] }}">{{ $industryLink['label'] }}</a>
                        </div>
                    </article>
                @endforeach
            </div>
            @if(app()->getLocale() === 'en')
                <div class="g-wrap"><p class="g-hint g-after">{{ __('Сайтовете по браншове са на български.') }}</p></div>
            @endif
        </section>
    @endif

    @if($hasProjects || ! empty($demos))
        <section class="g-s g-last">
            <div class="g-wrap">
                <p class="g-after">{{ __('Ако искате вашият да е един от тях, пишете ни.') }} <a class="g-link" href="{{ lroute('contact') }}">{{ __('Свържете се с нас') }}</a></p>
            </div>
        </section>
    @else
        <section class="g-s g-last">
            <div class="g-wrap g-empty">
                <h2 class="g-h">{{ __('Тук скоро ще има проекти') }}</h2>
                <p>{{ __('Ако искате вашият да е един от тях, пишете ни.') }}</p>
                <a class="g-btn" href="{{ lroute('contact') }}">{{ __('Свържете се с нас') }}</a>
            </div>
        </section>
    @endif
</div>
@endsection
