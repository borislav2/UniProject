@extends('layouts.public')

{{-- Home page of the redesign (concept G). The same content blocks and SEO as the current home page, a different layout. --}}
@section('title', __('Изработка на сайтове и дигитален маркетинг от €500'))
@section('meta_description', __('Сайт, който носи запитвания, плюс видимост в Google, Google Maps и ChatGPT. За бизнеси в България, с фиксирана цена и калкулатор на ползата.'))

@section('g_lean', '1')

@push('head')
@include('partials.home-ld')
@vite(['resources/js/g-scroll.js', 'resources/js/g-3d.js'])
<link rel="preload" href="{{ rescue(fn () => \Illuminate\Support\Facades\Vite::asset('resources/fonts/g/geologica-wordmark.woff2'), '', false) }}" as="font" type="font/woff2" crossorigin>
@vite(['resources/js/g-kreo.js'])
@endpush

@php
    // Заглавието и думите в цвят (home_hero.accent, trust.agency_accent): текстът се екранира, после думите се обвиват в <em>.
    $accent = function (string $text, $words) {
        $text = e($text);
        foreach (array_filter((array) $words) as $word) {
            $text = preg_replace('/(?<![\p{L}])(' . preg_quote(e($word), '/') . ')(?![\p{L}])/u', '<em>$1</em>', $text, 1);
        }

        return $text;
    };

    // The six services of the first screen (owners' audit, November 2026): number, title, text and the service page each one links to (empty = all services).
    $servicePages = (array) config('creatium.service_pages');
    $parts = collect((array) ($trust['g_parts'] ?? []))->filter(fn ($p) => filled($p['title'] ?? null))->map(fn ($p) => [
        'label' => $p['title'],
        'text' => $p['text'] ?? '',
        'href' => filled($p['service'] ?? null) && isset($servicePages[$p['service']]) ? \App\Http\Controllers\PageController::serviceUrl($p['service']) : lroute('services'),
    ])->values();
    $heroLead = filled($hero['g_highlight'] ?? null) ? $hero['g_highlight'] : ($hero['highlight'] ?? null);

    // Proof: only what really exists. A Google rating needs a review count, testimonials a quote, results a value and a text.
    $rating = (float) ($reviews['rating'] ?? 0);
    $reviewCount = (int) ($reviews['count'] ?? 0);
    $testimonials = collect((array) ($trust['testimonials'] ?? []))->filter(fn ($t) => filled($t['quote'] ?? null))->values();
    $results = collect((array) ($trust['results'] ?? []))->filter(fn ($r) => filled($r['value'] ?? null) && filled($r['text'] ?? null))->values();
    $hasProof = $reviewCount > 0 || $testimonials->isNotEmpty() || $results->isNotEmpty();

@endphp

@section('content')

{{-- Hero, the scroll intro. First screen: a dark stage with the big wordmark (its "i" is a map pin), the headline, the sub line and both buttons. With JavaScript
     (and no reduced motion) the stage stays pinned: the pin lifts into a phone and four steps play (search, found, the site, the inquiry), the camera goes
     through a portal and the stage gives way to the page with a short closing line. Without JavaScript, or with reduced motion, it is the same markup as a
     hero, the four steps as a list and a still phone. The headline is plain server text (the LCP), nothing starts hidden. Behaviour: resources/js/g-scroll.js,
     styles: resources/css/g-scroll.css. Mock-up labels are decorative (aria-hidden) and go through __(). --}}
@php
    $storyQuery = (string) ($hero['g_story_query'] ?? '');
    $storySteps = collect((array) ($hero['g_story'] ?? []))->filter(fn ($step) => filled($step['title'] ?? null))->values();
    $stepOf = sprintf('%02d', $storySteps->count());
    $svgSearch = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/></svg>';
    $svgCheck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10" stroke-width="1.6"/><path d="M7.5 12.5l3 3 6-6.5"/></svg>';
    $bars = [35, 50, 42, 66, 58, 90];
@endphp
<section class="g-sc" data-g-scene aria-label="{{ __('Начало') }}">
    <div class="g-sc-stage">
        <div class="g-sc-dark">
            <canvas class="g-sc-topo" aria-hidden="true"></canvas>
            <div class="g-wrap">
                <div class="g-sc-in">
                    <div class="g-sc-hero">
                        <div class="g-sc-wm" aria-hidden="true">Creat<span class="g-sc-i">ı<span class="g-pin g-pin-rest"><b></b><i></i></span></span>um <b>Lab</b></div>
                        <div class="g-sc-ht">
                            <h1 class="g-h">{!! $accent($hero['title'], $hero['accent'] ?? []) !!}</h1>
                            @if(filled($heroLead))<p class="g-sc-lead">{{ $heroLead }}</p>@endif
                            <div class="g-sc-btns">
                                <a class="g-btn" href="{{ g_offer_url() }}">{{ __('Изпратете запитване') }}<i></i></a>
                                <a class="g-btn g-ghost" href="{{ lroute('site-check') }}">{{ __('Проверете сайта си') }}<i></i></a>
                            </div>
                        </div>
                    </div>
                    @if($storySteps->isNotEmpty())
                    <div class="g-sc-txt">
                        <div class="g-sc-prog" aria-hidden="true">@foreach($storySteps as $step)<i></i>@endforeach</div>
                        <ol class="g-sc-stk">
                            @foreach($storySteps as $step)
                                <li class="g-sc-stp"><span class="g-mono" data-of="{{ $stepOf }}">{{ sprintf('%02d', $loop->iteration) }}</span><h2>{{ $step['title'] }}</h2>@if(filled($step['text'] ?? null))<p>{{ $step['text'] }}</p>@endif</li>
                            @endforeach
                        </ol>
                    </div>
                    @endif
                    @if(filled($hero['g_story_hint'] ?? null))<div class="g-sc-hint" aria-hidden="true"><span class="g-mono">{{ $hero['g_story_hint'] }}</span><i></i></div>@endif
                </div>
            </div>
            @if($storySteps->count() === 4)
            {{-- The stage: a decorative phone, four panels (search, results, the site, the inquiry) that the script scrolls through --}}
            <div class="g-sc-viz" aria-hidden="true"><i class="g-sc-glow"></i><div class="g-sc-cam"><div class="g-sc-ph">
                <div class="sb"><span>9:41</span><i></i></div><i class="isl"></i>
                <div class="vp"><div class="trk">
                    <div class="pn p1"><i class="rg"></i>
                        <div class="chips"><span class="chip on">{{ __('Сайтове') }}</span><span class="chip">{{ __('Карти') }}</span><span class="chip">{{ __('AI асистент') }}</span></div>
                        <div class="mono">{{ __('Търсене') }}</div>
                        <div class="pill"><span class="ic">{!! $svgSearch !!}</span><span class="qt"><span class="g-sc-typed">{{ $storyQuery }}</span><b class="g-sc-caret"></b></span></div>
                    </div>
                    <div class="pn p2">
                        <div class="pill sm"><span class="ic">{!! $svgSearch !!}</span><span class="qt">{{ $storyQuery }}</span></div>
                        <div class="ai"><div class="aih"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.2 6.3L21 10l-6.8 1.7L12 18l-2.2-6.3L3 10l6.8-1.7z"/></svg><span class="mono">{{ __('AI отговор') }}</span></div><i class="sk" style="width:92%"></i><span class="tag">{{ __('Вашата счетоводна кантора') }}</span><i class="sk" style="width:70%"></i></div>
                        <div class="mono rl">{{ __('Резултати') }}</div>
                        <div class="row" style="top:242px"><i class="fav"></i><div class="tt"><i class="sk" style="width:62%"></i><i class="sk s2"></i></div><i class="sk s3"></i></div>
                        <div class="row" style="top:340px"><i class="fav"></i><div class="tt"><i class="sk" style="width:55%"></i><i class="sk s2"></i></div><i class="sk s3"></i></div>
                        <div class="row me" style="top:438px"><i class="fav">{{ mb_substr(__('Вашата счетоводна кантора'), 0, 1) }}</i><div class="tt"><b>{{ __('Вашата счетоводна кантора') }}</b><small>{{ __('Вашият сайт') }}</small></div><i class="sk s3"></i></div>
                    </div>
                    <div class="pn p3">
                        <div class="sbar"><i></i><span>{{ __('Вашата счетоводна кантора') }}</span></div>
                        <div class="h3"><i class="rg"></i><h3>{{ __('Вашата счетоводна кантора') }}</h3><p>{{ __('Ясен сайт, който се чете лесно на телефон.') }}</p><div class="btn3"><span data-sent="{{ __('Изпратено') }}">{{ __('Изпратете запитване') }}</span></div></div>
                        <div class="cl">@foreach([0, 1, 2] as $n)<div>{!! $svgCheck !!}<span><i class="sk" style="width:{{ [86, 64, 76][$n] }}%"></i><i class="sk s2"></i></span></div>@endforeach</div>
                    </div>
                    <div class="pn p4">
                        <div class="mono ql">{{ __('Запитвания') }}</div>
                        <div class="toast"><span class="mi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></span><b>{{ __('Ново запитване') }}</b><small>{{ __('от формата на сайта ви, преди малко') }}</small><i class="dt"></i></div>
                        <div class="old"><i class="sk" style="width:50%"></i><i class="sk s2"></i></div>
                        <div class="rep"><div class="mono">{{ __('Отчет за месеца') }}</div><small>{{ __('Пращаме го всеки месец') }}</small><div class="bars">@foreach($bars as $n => $h)<i class="{{ $n === 5 ? 'hi' : '' }}" style="height:{{ $h }}%"></i>@endforeach</div></div>
                    </div>
                </div><i class="thumb"></i></div>
            </div></div></div>
            <i class="g-pin g-sc-pin" aria-hidden="true"><b></b><i></i><s></s></i>
            <i class="g-sc-rip" aria-hidden="true"></i><i class="g-sc-ring" aria-hidden="true"></i><i class="g-sc-flash" aria-hidden="true"></i>
            @endif
        </div>
        <div class="g-sc-paper" aria-hidden="true"></div>
        <div class="g-sc-end"><div class="g-wrap"><div class="g-sc-endin">
            @if(filled($heroLead))<p>{{ $heroLead }}</p>@endif
            <div class="g-sc-btns">
                <a class="g-btn" href="{{ g_offer_url() }}">{{ __('Изпратете запитване') }}<i></i></a>
                <a class="g-btn g-ghost" href="{{ lroute('site-check') }}">{{ __('Проверете сайта си') }}<i></i></a>
            </div>
        </div></div></div>
    </div>
</section>

{{-- The six services as a two column hairline list under the hero --}}
@if($parts->isNotEmpty())
<section class="g-s g-svc-home" aria-label="{{ __('Услуги') }}">
    <div class="g-wrap">
        <nav class="g-parts">
            @foreach($parts as $part)
                <a href="{{ $part['href'] }}"><b>{{ $part['label'] }}</b>@if(filled($part['text']))<small>{{ $part['text'] }}</small>@endif</a>
            @endforeach
        </nav>
    </div>
</section>
@endif

{{-- Projects right after the hero: the real public projects as bands (at most two, the same partial as /proekti, a laptop and a phone that scroll);
     without any real project the earlier cards of the industry sites stay, so the block is never empty. --}}
@php $homeBands = $projects->take(2)->values(); @endphp
@if($homeBands->isNotEmpty())
@push('head')
@vite('resources/js/g-portfolio.js')
@endpush
<section id="proekti" aria-labelledby="g-proekti-h">
    <div class="g-pbh">
        <div class="g-wrap">
            <div class="g-sh g-sh-split">
                <h2 class="g-h" id="g-proekti-h">{{ $trust['g_projects_title'] ?? __('Проекти, създадени с мисъл за растеж') }}</h2>
                @php $realText = $trust['g_projects_real_text'] ?? null; @endphp
                @if(filled($realText))<p class="g-sh-text g-wide">{{ $realText }}</p>@endif
            </div>
        </div>
    </div>
    @foreach($homeBands as $project)
        @include('partials.g.project-band', ['project' => $project, 'n' => $loop->iteration, 'level' => 'h3', 'priority' => false])
    @endforeach
    <div class="g-pbm">
        <div class="g-wrap g-more">
            <a class="g-btn g-ghost" href="{{ lroute('portfolio') }}">{{ __('Всички проекти') }}<i></i></a>
        </div>
    </div>
</section>
@elseif(! empty($demos))
<section class="g-s" id="proekti">
    <div class="g-wrap">
        <div class="g-sh g-sh-split">
            <h2 class="g-h">{{ $trust['g_projects_title'] ?? __('Проекти, създадени с мисъл за растеж') }}</h2>
            @if(filled($trust['g_projects_subtitle'] ?? null))<p class="g-sh-text g-wide">{{ $trust['g_projects_subtitle'] }}</p>@endif
        </div>
        @php
            // At most 9 cards (3 x 3): real projects first, concept sites fill the rest. Phones (below 760px) show 3: the first two real
            // projects plus concept sites up to 3. All are rendered; g.css hides the rest (g-m-hide), no JS.
            $gProjects = $projects->take(9)->values();
            $gDemos = collect($demos)->take(max(0, 9 - $gProjects->count()))->values();
            $phoneDemos = 3 - min(2, $gProjects->count());
        @endphp
        <div class="g-work g-laptops" data-g-projects data-g-laptops>
            @foreach($gProjects as $project)
                <article class="g-card{{ $loop->index >= 2 ? ' g-m-hide' : '' }}{{ $loop->index === 8 ? ' g-t-hide' : '' }}">
                    @if($project->website_url)<a href="{{ $project->website_url }}" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">@endif
                        <figure>
                            <div class="g-frame">
                                @if($project->screenshot)<img src="{{ asset($project->screenshot) }}"@if($gSet = project_srcset($project->screenshot)) srcset="{{ $gSet }}" sizes="(min-width: 1100px) min(33vw, 400px), (min-width: 760px) 50vw, calc(100vw - 50px)"@endif alt="{{ $project->name }}" width="960" height="600" loading="lazy" decoding="async">@else<div class="g-noimg g-mono">{{ $project->name }}</div>@endif
                            </div>
                            <figcaption><strong>{{ $project->name }}</strong><span class="g-cat">{{ $project->category->name }}</span></figcaption>
                        </figure>
                    @if($project->website_url)</a>@endif
                    <p class="g-micro">{{ \Illuminate\Support\Str::limit((string) $project->description, 130) }}</p>
                    @php
$industryLink = g_industry_link();
@endphp
                    <div class="g-case-links">
                        @if($project->website_url)<a class="g-link" href="{{ $project->website_url }}" target="_blank" rel="noopener">{{ __('Вижте сайта') }}<x-icon name="arrow-right" class="g-ar" /></a>@endif
                        <a class="g-link g-sub" href="{{ $industryLink['href'] }}">{{ $industryLink['label'] }}</a>
                    </div>
                </article>
            @endforeach
            @foreach($gDemos as $demo)
                @php
$industryLink = g_industry_link($demo);
@endphp
                <article class="g-card{{ $loop->index >= $phoneDemos ? ' g-m-hide' : '' }}{{ $gProjects->count() + $loop->index === 8 ? ' g-t-hide' : '' }}">
                    <a href="{{ route('demo.show', $demo['slug']) }}" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">
                        <figure>
                            <div class="g-frame"><img src="{{ demo_img($demo['slug']) }}" srcset="{{ demo_srcset($demo['slug']) }}" sizes="(min-width: 1100px) min(33vw, 400px), (min-width: 760px) 50vw, calc(100vw - 50px)" alt="{{ $demo['name'] }}, {{ $demo['industry'] }}" width="960" height="600" loading="lazy" decoding="async"></div>
                            <figcaption><strong>{{ $demo['industry'] }}</strong></figcaption>
                        </figure>
                    </a>
                    <p class="g-micro">{{ filled($demo['g_micro'] ?? null) ? $demo['g_micro'] : ($demo['description'] ?? '') }}</p>
                    <div class="g-case-links">
                        <a class="g-link" href="{{ route('demo.show', $demo['slug']) }}" target="_blank" rel="noopener">{{ __('Вижте сайта') }}<x-icon name="arrow-right" class="g-ar" /></a>
                        <a class="g-link g-sub" href="{{ $industryLink['href'] }}">{{ $industryLink['label'] }}</a>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="g-more">
            <a class="g-btn g-ghost" href="{{ lroute('portfolio') }}">{{ __('Всички проекти') }}<i></i></a>
        </div>
    </div>
</section>
@endif

{{-- How we work: the four steps of the website service told with Kreo (a sticky 3D story on a wide screen, a list with stills elsewhere) --}}
@include('partials.g.kreo-story')

{{-- Packages: three equal cards, monthly or yearly, with the groups of what is included --}}
<section class="g-s" id="paketi">
    <div class="g-wrap">
        <div class="g-sh">
            <h2 class="g-h">{{ $plans['g_title'] ?? __('План за всеки етап от вашия бизнес') }}</h2>
            @if(filled($plans['g_subtitle'] ?? null))<p class="g-sh-text g-under">{{ $plans['g_subtitle'] }}</p>@endif
        </div>
        @include('partials.g.plan-cards', ['gTilt' => true])
    </div>
</section>

{{-- Proof: rendered only when there is a Google rating, a testimonial or a result (nothing is made up) --}}
@if($hasProof)
<section class="g-s" id="dokazatelstva">
    <div class="g-wrap">
        <div class="g-sh">
            <h2 class="g-h">{{ __('Доверие, което можете да проверите') }}</h2>
        </div>
        <div class="g-proof">
            @if($reviewCount > 0)
                <div>
                    @if($rating > 0)<span class="g-big">{{ number_format($rating, 1, app()->getLocale() === 'en' ? '.' : ',', '') }} / 5</span>@endif
                    @php
                        $ratingText = __('Оценка в Google от :count отзива', ['count' => $reviewCount]);
                    @endphp
                    <p>@if(filled($reviews['url'] ?? null))<a href="{{ $reviews['url'] }}" target="_blank" rel="noopener">{{ $ratingText }}</a>@else{{ $ratingText }}@endif</p>
                </div>
            @endif
            @foreach($results as $result)
                <div><span class="g-big">{{ $result['value'] }}</span><p>{{ $result['text'] }}</p></div>
            @endforeach
            @foreach($testimonials as $testimonial)
                <figure>
                    <blockquote>{{ $testimonial['quote'] }}</blockquote>
                    @if(filled($testimonial['name'] ?? null) || filled($testimonial['business'] ?? null))
                        <cite><b>{{ $testimonial['name'] ?? '' }}</b>@if(filled($testimonial['name'] ?? null) && filled($testimonial['business'] ?? null)), @endif{{ $testimonial['business'] ?? '' }}</cite>
                    @endif
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Our goal (fifth round, 13.11.2026, instead of "The agency"): one sentence, a short text and the three promises --}}
<section class="g-band" id="tsel">
    <div class="g-wrap">
        <canvas class="g-globe" data-g-globe aria-hidden="true"></canvas>
        <p class="g-mono g-goal-k">{{ __('Нашата цел') }}</p>
        <div class="g-goal">
            <h2 class="g-h">{!! $accent($trust['g_goal_title'] ?? $trust['agency_title'] ?? '', $trust['g_goal_accent'] ?? $trust['agency_accent'] ?? []) !!}</h2>
            @if(filled($trust['g_goal_text'] ?? null))<p class="g-goal-text">{{ $trust['g_goal_text'] }}</p>@endif
        </div>
        @if(! empty($trust['agency_facts']))
            <div class="g-pr">
                @foreach($trust['agency_facts'] as $fact)
                    <p><b>{{ $fact['title'] }}</b><span>{{ $fact['text'] ?? '' }}</span></p>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- Contact: the one form of design G (third round), with the heading, the text, the phone and the email beside it --}}
@include('partials.g.contact-section', ['anchor' => 'kontakt'])
@endsection
