@extends('layouts.public')

{{-- „Изработка на сайт за …“ in design G (Bulgarian only): the concept, what the site must have, problems and solutions, the package, the FAQ. --}}
@section('title', $page['title'])
@section('breadcrumb', $page['title'])
@section('g_lean', 'inner')

@section('content')
@include('partials.g.page-head', ['heading' => $page['title'], 'sub' => $page['lead']])

<section class="g-s g-tight">
    <div class="g-wrap g-sys{{ $demo ? ' g-ind' : '' }}">
        @if($demo)
        <div class="g-sh">
            <a href="{{ route('demo.show', $demo['slug']) }}" target="_blank" rel="noopener" class="g-frame-link">
                <div class="g-frame">
                    @if(is_file(public_path('images/demos/' . $demo['slug'] . '.webp')))
                        <img src="{{ demo_img($demo['slug']) }}" srcset="{{ demo_srcset($demo['slug']) }}" sizes="(min-width: 900px) 40vw, 100vw" alt="Сайт за {{ $demo['industry'] }}" width="960" height="600" loading="eager" decoding="async">
                    @endif
                </div>
            </a>
            <p class="g-case-links"><a class="g-link" href="{{ route('demo.show', $demo['slug']) }}" target="_blank" rel="noopener">{{ isset($page['real_project']) ? ($page['real_project']['more_title']) : 'Вижте сайта' }}<x-icon name="arrow-right" class="g-ar" /></a></p>
        </div>
        @endif
        <div>
            <h2 class="g-h g-rows-h">{{ $page['must_have_title'] }}</h2>
            <ol class="g-rows">
                @foreach($page['must_have'] as [$title, $text])
                    <li><h3>{{ $title }}</h3><p>{{ $text }}</p></li>
                @endforeach
            </ol>
        </div>
    </div>
</section>

@include('partials.industry-real')

@include('partials.industry-structure')

<section class="g-s g-tight">
    <div class="g-wrap">
        <div class="g-sh">
            <h2 class="g-h">Къде губите клиенти и как го оправяме</h2>
        </div>
        <div class="g-two-cols">
            <div class="g-col">
                <h3 class="g-col-h">Къде се губят клиенти</h3>
                <ol class="g-rows g-rows-tight">
                    @foreach($content['problems'] as [$title, $text])<li><h3>{{ $title }}</h3><p>{{ $text }}</p></li>@endforeach
                </ol>
            </div>
            <div class="g-col">
                <h3 class="g-col-h">Как го оправя сайтът</h3>
                <ol class="g-rows g-rows-tight">
                    @foreach($content['solutions'] as [$title, $text])<li><h3>{{ $title }}</h3><p>{{ $text }}</p></li>@endforeach
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="g-s g-tight">
    <div class="g-wrap">
        <div class="g-pkgcard">
            <div>
                <p class="g-mono g-mute">Подходящ пакет</p>
                <h2 class="g-h">{{ $plan['name'] ?? 'Индивидуална оферта' }}</h2>
                @if($plan)
                    <ul class="g-pkg-list">@foreach($plan['prices'] as $price)<li>{{ $price }}</li>@endforeach</ul>
                @endif
                <p class="g-pkg-note">{{ $content['package']['why'] }}</p>
            </div>
            <div class="g-cta">
                <a class="g-btn" href="{{ lroute('contact') }}#konsultatsiya">Запазете час за разговор</a>
                <a class="g-btn g-ghost" href="{{ lroute('packages') }}">Вижте пакетите</a>
                @if(\App\Support\Subscription\PlanCatalog::active() && request()->path() === 'izrabotka-na-sait-za-malak-biznes')
                    @php $subText = (array) site('subscription'); @endphp
                    <div class="g-sub-explain">
                        <h2 class="g-h">{{ $subText['cost_title'] }}</h2>
                        <p>{{ \App\Support\Subscription\PlanCatalog::fill($subText['cost_text']) }}</p>
                        <a class="g-btn g-ghost" href="{{ lroute('packages') }}#kalkulator">{{ $subText['cost_button'] }}</a>
                        <p>{{ $subText['cost_examples'] }}</p>
                        <ul>@foreach(array_slice((array) site('demos'), 0, 5) as $demo)<li><a href="{{ route('demo.show', $demo['slug']) }}">{{ $demo['industry'] }}</a></li>@endforeach</ul>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="g-s g-tight">
    <div class="g-wrap g-sys">
        <div class="g-sh">
            <h2 class="g-h">Често задавани въпроси</h2>
        </div>
        @include('partials.g.faq', ['items' => $content['faq']])
    </div>
</section>

@if($slug === 'malak-biznes')
<div class="g-wrap">@include('partials.price-article-link', ['slug' => 'kolko-struva-sait-za-malak-biznes-2026', 'text' => __('Как да планирате бюджет за сайт на малък бизнес'), 'class' => 'g-sub-foot'])</div>
@endif

@include('partials.read-more', ['blogCategory' => $page['blog_category'] ?? null])

<section class="g-s g-tight g-last">
    <div class="g-wrap">
        <div class="g-sh"><h2 class="g-h g-sub-h">Сайт за друг бранш</h2></div>
        <div class="g-links">
            @foreach($others as $otherSlug => $other)
                <a href="{{ route('industry', $otherSlug) }}"><span>{{ $other['title'] }}</span><x-icon name="arrow-right" class="g-ar" /></a>
            @endforeach
            <a href="{{ \App\Http\Controllers\PageController::serviceUrl('website') }}"><span>Изработка на сайт за всеки бизнес</span><x-icon name="arrow-right" class="g-ar" /></a>
        </div>
    </div>
</section>

{{-- '@' . 'context': Blade иначе чете @context като своя директива и поврежда ключа. --}}
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Service',
            'name' => $page['title'],
            'description' => $page['seo_description'],
            'serviceType' => 'Изработка на сайт',
            'audience' => ['@type' => 'BusinessAudience', 'name' => $page['menu']],
            'areaServed' => ['@type' => 'Country', 'name' => 'Bulgaria'],
            'url' => url()->current(),
            'provider' => \App\Support\Schema::provider(),
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($qa) => ['@type' => 'Question', 'name' => $qa[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]]], $content['faq']),
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
</script>
@endsection
