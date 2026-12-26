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
    $hasProjects = $projects->isNotEmpty();
    // The first project picture on the page (above the fold) is the LCP element: high priority, never lazy; the strip below then loads lazily.
    $priorityId = $projects->first(fn ($p) => \App\Support\ProjectShots::for($p)['desktop'] !== null)?->id;
    $gFirstImage = $priorityId === null;
    $ideasTitle = $trust['g_ideas_title'] ?? __('Идеи за вашия бранш');
@endphp

@section('content')
@if($hasProjects)
    @include('partials.g.page-head', ['heading' => $trust['g_portfolio_title'] ?? __('Нашите проекти'), 'sub' => $trust['g_portfolio_lead'] ?? null])
@else
    @include('partials.g.page-head', ['heading' => __('Разгледайте работата ни')])
@endif

<div data-portfolio-grid>
    @foreach($projects as $project)
        @include('partials.g.project-band', ['project' => $project, 'n' => $loop->iteration, 'level' => 'h2', 'priority' => $project->id === $priorityId])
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
                {{-- The one industry page without a card in the strip above; the footer no longer lists the industries. --}}
                @if(app()->getLocale() === 'bg')<p><a class="g-link" href="{{ route('industry', 'malak-biznes') }}">{{ config('creatium.industry_pages.malak-biznes.title') }}</a></p>@endif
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
