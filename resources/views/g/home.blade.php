@extends('layouts.public')

{{-- Home page of the redesign (concept G). The same content blocks and SEO as the current home page, a different layout. --}}
@section('title', __('Изработка на сайтове и маркетинг'))
@section('meta_description', __('Създаваме бързи уебсайтове, оптимизираме присъствието ви в Google и проследяваме откъде идват запитванията ви.'))

@section('g_lean', '1')

@push('head')
@include('partials.home-ld')
@if(\App\Support\Subscription\PlanCatalog::active())
@vite(['resources/css/g-sub.css'])
@else
@vite('resources/js/g-pk.js')
@endif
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
        'still' => ['ai_agents' => 'svc-ai-agents-2', 'shopping' => 'svc-shopping-1', 'software' => 'svc-software-2', 'website' => 'kreo-2', 'seo' => 'svc-seo-1', 'google' => 'svc-google-3', 'email' => 'svc-email-4', 'support' => 'svc-support-3'][$p['service'] ?? ''] ?? 'svc-ai-agents-3',
        'href' => filled($p['service'] ?? null) && isset($servicePages[$p['service']]) ? \App\Http\Controllers\PageController::serviceUrl($p['service']) : lroute('services'),
    ])->values();
    // Empty by default (the owners, 26.12.2026): the headline goes straight to the buttons. The line shows only when it is filled in the admin.
    $heroLead = $hero['g_highlight'] ?? null;

    // Proof: only what really exists. A Google rating needs a review count, testimonials a quote, results a value and a text.
    $rating = (float) ($reviews['rating'] ?? 0);
    $reviewCount = (int) ($reviews['count'] ?? 0);
    $testimonials = collect((array) ($trust['testimonials'] ?? []))->filter(fn ($t) => filled($t['quote'] ?? null))->values();
    $results = collect((array) ($trust['results'] ?? []))->filter(fn ($r) => filled($r['value'] ?? null) && filled($r['text'] ?? null))->values();
    // The subscription model (CREATIUM_CATALOG=2027): its own hero text and buttons, and its plan cards.
    $subOn = \App\Support\Subscription\PlanCatalog::active();
    $subText = $subOn ? (array) site('subscription') : [];

    $hasProof = $reviewCount > 0 || $testimonials->isNotEmpty() || $results->isNotEmpty();

@endphp

@section('content')

<section class="g-sc" data-g-scene aria-label="{{ __('Начало') }}">
    <div class="g-sc-stage">
        <div class="g-sc-dark">
            <canvas class="g-sc-topo" aria-hidden="true"></canvas>
            <div class="g-wrap">
                <div class="g-sc-in">
                    <div class="g-sc-hero">
                        <div class="g-sc-wm" aria-hidden="true">Creat<span class="g-sc-i">ı<span class="g-dot"></span></span>um <b>Lab</b></div>
                        <div class="g-sc-ht">
                            @if($subOn)
                            @php $subAccent = \App\Support\Subscription\PlanCatalog::fill($subText['hero_accent']); @endphp
                            <h1 class="g-h">{!! str_replace(e($subAccent), '<em>' . e($subAccent) . '</em>', e(\App\Support\Subscription\PlanCatalog::fill($subText['hero_title']))) !!}</h1>
                            <p class="g-sc-lead">{{ $subText['hero_lead'] }}</p>
                            <div class="g-sc-btns">
                                <a class="g-btn" href="{{ lroute('packages') }}">{{ $subText['hero_packages'] }}<i></i></a>
                                <a class="g-btn g-ghost" href="#proekti">{{ $subText['hero_projects'] }}<i></i></a>
                            </div>
                            @php
                                $subStart = \App\Support\Subscription\PlanCatalog::plans()->where('is_custom', false)->sortBy('monthly')->first();
                                $subQuote = $subStart ? \App\Support\Subscription\PlanCatalog::quote($subStart, 'monthly', $subStart->min_term_months, false) : null;
                            @endphp
                            @if($subQuote)
                                <p class="g-sc-terms">{{ strtr($subText['hero_terms'], [':months' => $subStart->min_term_months, ':total' => \App\Support\Subscription\PlanCatalog::price($subStart, $subQuote['total'])]) }}@if($subStart->buyout_price !== null) {{ strtr($subText['hero_buyout'], [':price' => \App\Support\Subscription\PlanCatalog::money($subStart->buyout_price)]) }}@endif</p>
                            @endif
                            <p class="g-sc-check"><a href="{{ lroute('site-check') }}">{{ $subText['hero_check'] }}</a></p>
                            @else
                            <h1 class="g-h">{!! $accent($hero['title'], $hero['accent'] ?? []) !!}</h1>
                            @if(filled($heroLead))<p class="g-sc-lead">{{ $heroLead }}</p>@endif
                            <div class="g-sc-btns">
                                <a class="g-btn" href="{{ g_offer_url() }}">{{ __('Изпратете запитване') }}<i></i></a>
                                <a class="g-btn g-ghost" href="{{ lroute('site-check') }}">{{ __('Проверете сайта си') }}<i></i></a>
                            </div>
                            <nav class="g-sc-links" aria-label="{{ __('Още от нас') }}">
                                <a href="{{ lroute('portfolio') }}"><x-icon name="display" />{{ __('Проекти') }}</a>
                                <a href="{{ lroute('packages') }}"><x-icon name="tags" />{{ __('Цени и пакети') }}</a>
                                <a href="{{ lroute('services') }}"><x-icon name="rocket" />{{ __('Основни услуги') }}</a>
                            </nav>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- With the subscription model the projects follow the first screen and the services come after them. --}}
@unless($subOn)
@include('partials.g.home-services')
@endunless

{{-- Projects right after the hero: the real public projects as bands (at most two, the same partial as /proekti, a laptop and a phone that scroll);
     without any real project the earlier cards of the industry sites stay, so the block is never empty. --}}
@php
    $homeBands = $projects->take(2)->values();
    $subCases = [];
    if ($subOn) {
        // The two case study projects first, each with its short text and a link to its page.
        foreach (['pokrivi-burgas', 'lasepro'] as $slug) {
            $match = (string) config("creatium.case_studies.$slug.match");
            if ($found = $projects->first(fn ($p) => str_ends_with((string) parse_url((string) $p->website_url, PHP_URL_HOST), $match))) {
                $subCases[$found->id] = $subText['projects'][$slug];
            }
        }
        $homeBands = $projects->sortByDesc(fn ($p) => isset($subCases[$p->id]))->take(2)->values();
        if (count($subCases) === 2) {
            $homeBands = collect(array_keys($subCases))->map(fn ($id) => $projects->firstWhere('id', $id));
        }
    }
@endphp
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
        @include('partials.g.project-band', ['project' => $project, 'n' => $loop->iteration, 'level' => 'h3', 'priority' => false, 'text' => $subCases[$project->id] ?? null, 'caseLabel' => isset($subCases[$project->id]) ? $subText['project_button'] : null])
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

@if($subOn)
@include('partials.g.home-services')
@endif

{{-- How we work: the four steps of the website service told with Kreo (a sticky 3D story on a wide screen, a list with stills elsewhere) --}}
@include('partials.g.kreo-story')

{{-- Packages: the same cards as on /paketi (partials/g/pk-plans) with the monthly / yearly switch beside the heading --}}
@if($subOn)
<section class="g-s" id="paketi">
    <div class="g-wrap">
        <div class="g-sh"><span class="g-mono g-kick">{{ $subText['kick'] }}</span><h2 class="g-h">{{ $subText['title'] }}</h2></div>
        <div data-billing="monthly">@include('partials.g.sub-cards')</div>
    </div>
</section>
@else
@php
    $homeSwitch = ! empty($billing['enabled']) && collect(\App\Support\GPlans::cards($plans, $billing))->contains(fn ($card) => $card['yearly'] !== null);
@endphp
<section class="g-s g-pk-home" id="paketi" data-g-billing="m" data-g-billing-root>
    <div class="g-wrap">
        <div class="g-pk-home-h">
            <h2 class="g-h">{{ $plans['g_title'] ?? __('План за всеки етап от вашия бизнес') }}</h2>
            @if($homeSwitch)
                <div class="g-pk-tg">
                    <div class="g-tog g-pk-seg" role="group" aria-label="{{ __('Плащане') }}"><span class="g-pk-th" aria-hidden="true"></span><button type="button" data-b="m" aria-pressed="true">{{ __('Месечно') }}</button><button type="button" data-b="y" aria-pressed="false">{{ __('Годишно') }}</button></div>
                    @if(filled($plans['g_yearly_note'] ?? null))<span class="g-mono g-pk-free">{{ $plans['g_yearly_note'] }}</span>@endif
                </div>
            @endif
        </div>
        @include('partials.g.pk-plans', ['planTag' => 'h3'])
    </div>
</section>
@endif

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

{{-- Our goal (fifth round, 13.11.2026, instead of "The agency"): one sentence and a short text --}}
<section class="g-band" id="tsel">
    <div class="g-wrap">
        <canvas class="g-globe" data-g-globe aria-hidden="true"></canvas>
        <p class="g-mono g-goal-k">{{ __('Нашата цел') }}</p>
        <div class="g-goal">
            <h2 class="g-h">{!! $accent($trust['g_goal_title'] ?? $trust['agency_title'] ?? '', $trust['g_goal_accent'] ?? $trust['agency_accent'] ?? []) !!}</h2>
            @if(filled($trust['g_goal_text'] ?? null))<p class="g-goal-text">{{ $trust['g_goal_text'] }}</p>@endif
        </div>
    </div>
</section>

{{-- Contact: the one form of design G (third round), with the heading, the text, the phone and the email beside it --}}
@include('partials.g.contact-section', ['anchor' => 'kontakt'])
@endsection
