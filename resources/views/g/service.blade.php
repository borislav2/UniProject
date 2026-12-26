@extends('layouts.public')

{{--
    One service page in design G, built from the owners' brief (18.11.2026): the dark first screen (the title, the text, the button and visual 1),
    the strip of platforms, the problems, visual 2, the process (visual 3), the short form (#zapitvane), the questions and the latest articles when the service has a blog category of its own.
    Since the video review of 26.12.2026 there is no package box, price link, list of industries, local examples or list of other services here.
    The content is in service_pages.<key>.g_* (config/creatium.php and creatium_en.php); a missing part is simply left out.
--}}
@section('title', $page['title'])
@section('breadcrumb', $page['menu'])
@section('g_lean', 'inner')

@php
    $pad = fn ($n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    $vis = (array) ($page['g_vis'] ?? []);
    $problems = (array) ($page['g_problems'] ?? []);
    $steps = (array) ($page['g_process'] ?? []);
    $faq = ! empty($page['g_faq']) ? $page['g_faq'] : array_map(fn ($qa) => ['q' => $qa[0], 'a' => $qa[1]], $page['faq']);
    // The button leads to the short form further down the same page.
    $heroVisual = empty($vis['hero']) ? null : view('partials.g.svc.' . $key, ['slot' => 'hero', 'v' => $vis['hero'], 'page' => $page])->render();
    $actions = '<a class="g-btn" href="#zapitvane">' . e($page['g_button'] ?? __('Изпратете запитване')) . '<i></i></a>';
    $figure = fn ($slot) => empty($vis[$slot]) ? '' : view('partials.g.svc.' . $key, ['slot' => $slot, 'v' => $vis[$slot], 'page' => $page])->render();
@endphp

@section('content')
@include('partials.g.page-head', array_filter([
    'heading' => $page['g_hero_title'] ?? $page['title'],
    'sub' => $page['g_hero_text'] ?? (filled($page['g_what'] ?? null) ? $page['g_what'] : $page['lead']),
    'dark' => true,
    'actions' => $actions,
    'visualHtml' => $heroVisual,
    'visualKey' => $heroVisual ? null : $key,
], fn ($value) => $value !== null))

@include('partials.g.platforms')

@if($problems)
<section class="g-s g-tight g-svc-sec" id="problemi">
    <div class="g-wrap g-sys">
        <div class="g-sh">
            <h2 class="g-h">{{ $page['g_problems_title'] ?? __('Познато ли ви е?') }}</h2>
            @if(filled($page['g_problems_intro'] ?? null))<p class="g-sh-text">{{ $page['g_problems_intro'] }}</p>@endif
        </div>
        <ol class="g-rows g-numbered g-svc-rows">
            @foreach($problems as $problem)
                <li><span class="g-n g-mono">{{ $pad($loop->iteration) }}</span><h3>{{ $problem['title'] }}</h3><p>{{ $problem['text'] }}</p></li>
            @endforeach
        </ol>
        @if($key === 'ai_agents')
            {{-- The three robot team (sales, support, the internal team), a still rendered with tools/kreo; the names on the plates are the departments of the map below --}}
            <figure class="g-svc-fig g-svc-team">@include('partials.g.kreo-still', ['base' => 'team-' . (app()->getLocale() === 'en' ? 'en' : 'bg'), 'wide' => 1200, 'narrow' => 600, 'height' => 720, 'sizes' => '(min-width: 900px) 640px, calc(100vw - 32px)', 'alt' => __('Kreo и екипът от AI агенти')])</figure>
        @endif
    </div>
</section>
@endif

@if($figure('v2') !== '')
<section class="g-s g-tight g-svc-sec">
    <div class="g-wrap">{!! $figure('v2') !!}</div>
</section>
@endif

@if($steps)
<section class="g-s g-tight g-svc-sec" id="protses">
    <div class="g-wrap">
        <div class="g-sys">
            <div class="g-sh">
                <h2 class="g-h">{{ $page['g_process_title'] ?? __('Какво правим') }}</h2>
            </div>
            <ol class="g-rows g-numbered g-svc-rows">
                @foreach($steps as $step)
                    <li><span class="g-n g-mono">{{ $pad($loop->iteration) }}</span><h3>{{ $step['title'] }}</h3><p>{{ $step['text'] }}</p></li>
                @endforeach
            </ol>
        </div>
        @if($figure('v3') !== '')<div class="g-svc-fig g-svc-fig-wide">{!! $figure('v3') !!}</div>@endif
    </div>
</section>
@endif

<section class="g-s g-tight g-svc-sec g-svc-ask">
    <div class="g-wrap g-svc-ask-in">
        <div class="g-sh">
            <h2 class="g-h">{{ __('Разкажете ни за вашия бизнес') }}</h2>
            <p class="g-sh-text">{{ __('Стигат ни името на фирмата и имейл. Отговаряме до един работен ден.') }}</p>
            @if($key === 'website' && \App\Support\Subscription\PlanCatalog::active())
                <div class="g-sub-explain"><h3 class="g-h">{{ ((array) site('subscription'))['service_title'] }}</h3><p>{{ \App\Support\Subscription\PlanCatalog::fill(((array) site('subscription'))['service_text']) }}</p></div>
            @endif
        </div>
        @include('partials.g.svc.form', ['page' => $page])
    </div>
</section>

<section class="g-s g-tight g-svc-sec">
    <div class="g-wrap g-sys">
        <div class="g-sh">
            <h2 class="g-h">{{ __('Често задавани въпроси') }}</h2>
        </div>
        @include('partials.g.faq', ['items' => $faq])
    </div>
</section>

@include('partials.read-more', ['blogCategory' => $page['blog_category'] ?? null])

{{-- '@' . 'context': Blade иначе чете @context като своя директива и поврежда ключа. --}}
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Service',
            'name' => $page['title'],
            'description' => $page['seo_description'],
            'serviceType' => $page['menu'],
            'areaServed' => ['@type' => 'Country', 'name' => 'Bulgaria'],
            'url' => url()->current(),
            'provider' => \App\Support\Schema::provider(),
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($qa) => ['@type' => 'Question', 'name' => $qa['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa['a']]], array_values($faq)),
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
</script>
@endsection
