@extends('layouts.public')

{{-- A real project as a case study in design G (SEO фаза 1): task, what the site includes, the visitor's path to an inquiry, related services.
     Only public facts from creatium.case_studies and the public fields of the project; the results block shows only when real numbers exist. --}}
@section('title', $study['title'])
@section('breadcrumb', $study['name'])
@section('g_lean', 'inner')

@php
    $host = \App\Support\CaseStudies::host($study['url']);
    $desktop = $shots['desktop'];
    $mobile = $shots['mobile'];
    $image = $desktop ? $desktop['src'] : (is_file(public_path($study['image'])) ? asset($study['image']) : null);
    $imgW = $desktop ? $desktop['width'] : 960;
    $imgH = $desktop ? $desktop['height'] : 600;
    $results = collect((array) ($study['results'] ?? []))->filter(fn ($r) => filled($r['value'] ?? null) && filled($r['text'] ?? null));
@endphp

@section('content')
@include('partials.g.page-head', ['heading' => $study['title'], 'sub' => $study['lead']])

<section class="g-s g-tight">
    <div class="g-wrap g-cs-top">
        <figure class="g-cs-shot">
            @if($image)
                <div class="g-frame"><img src="{{ $image }}" alt="{{ __('Началната страница на :host', ['host' => $host]) }}" width="{{ $imgW }}" height="{{ $imgH }}" loading="eager" decoding="async" fetchpriority="high"></div>
            @endif
            @if($mobile)
                <div class="g-cs-phone"><img src="{{ $mobile['src'] }}" alt="{{ __('Мобилната версия на :host', ['host' => $host]) }}" width="{{ $mobile['width'] }}" height="{{ $mobile['height'] }}" loading="lazy" decoding="async"></div>
            @endif
        </figure>
        <div class="g-cs-side">
            <dl class="g-cs-facts">
                @foreach($study['facts'] as [$label, $value])
                    <div><dt class="g-mono g-mute">{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
            <p class="g-case-links"><a class="g-link" href="{{ $study['url'] }}" target="_blank" rel="noopener">{{ __('Посетете сайта') }} {{ $host }}<x-icon name="arrow-right" class="g-ar" /></a></p>
        </div>
    </div>
</section>

<section class="g-s g-tight">
    <div class="g-wrap g-narrow">
        <h2 class="g-h g-rows-h">{{ $study['task_title'] }}</h2>
        <div class="g-prose">@foreach($study['task'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div>
    </div>
</section>

<section class="g-s g-tight">
    <div class="g-wrap g-narrow">
        <h2 class="g-h g-rows-h">{{ $study['features_title'] }}</h2>
        <ol class="g-rows">
            @foreach($study['features'] as [$title, $text])
                <li><h3>{{ $title }}</h3><p>{{ $text }}</p></li>
            @endforeach
        </ol>
    </div>
</section>

<section class="g-s g-tight">
    <div class="g-wrap g-narrow">
        <h2 class="g-h g-rows-h">{{ $study['path_title'] }}</h2>
        <ol class="g-rows">
            @foreach($study['path'] as [$title, $text])
                <li><h3>{{ $title }}</h3><p>{{ $text }}</p></li>
            @endforeach
        </ol>
        <h2 class="g-h g-rows-h g-cs-sub">{{ $study['tech_title'] }}</h2>
        <ul class="g-cs-list">@foreach($study['tech'] as $item)<li>{{ $item }}</li>@endforeach</ul>
    </div>
</section>

<section class="g-s g-tight">
    <div class="g-wrap g-narrow">
        <h2 class="g-h g-rows-h">{{ $study['results_title'] }}</h2>
        @if($results->isNotEmpty())
            <ul class="g-cs-results">@foreach($results as $r)<li><strong>{{ $r['value'] }}</strong><span>{{ $r['text'] }}</span></li>@endforeach</ul>
        @else
            <p class="g-mute">{{ $study['note'] }}</p>
        @endif
    </div>
</section>

<section class="g-s g-tight">
    <div class="g-wrap g-narrow">
        <h2 class="g-h g-rows-h">{{ $study['related_title'] }}</h2>
        <ul class="g-cs-list g-cs-links">@foreach($services as $s)<li><a class="g-link" href="{{ $s['href'] }}">{{ $s['label'] }}<x-icon name="arrow-right" class="g-ar" /></a></li>@endforeach
            <li><a class="g-link" href="{{ lroute('portfolio') }}">{{ __('Всички проекти') }}<x-icon name="arrow-right" class="g-ar" /></a></li></ul>
    </div>
</section>

<section class="g-s g-last">
    <div class="g-wrap g-narrow">
        <h2 class="g-h">{{ $study['cta_title'] }}</h2>
        <p class="g-lead">{{ $study['cta_text'] }}</p>
        <div class="g-cta"><a class="g-btn" href="{{ g_offer_url() }}">{{ $study['cta_button'] }}<i></i></a></div>
    </div>
</section>
@endsection
