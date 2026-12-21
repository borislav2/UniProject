@extends('layouts.public')

{{-- A real project as a case study (current design). Only public facts; the results block shows only when real numbers exist. --}}
@section('title', $study['title'])
@section('breadcrumb', $study['name'])

@php
    $host = \App\Support\CaseStudies::host($study['url']);
    $desktop = $shots['desktop'];
    $mobile = $shots['mobile'];
    $image = $desktop ? $desktop['src'] : (is_file(public_path($study['image'])) ? asset($study['image']) : null);
    $results = collect((array) ($study['results'] ?? []))->filter(fn ($r) => filled($r['value'] ?? null) && filled($r['text'] ?? null));
@endphp

@section('content')
@include('partials/page-header', ['eyebrow' => __('Реален проект'), 'heading' => $study['title'], 'sub' => $study['lead']])

<section class="py-16 md:py-20 bg-white dark:bg-ink-950">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-10 lg:grid-cols-[1.4fr_1fr] lg:items-start">
        <div class="flex items-end gap-4">
            @if($image)
                <img src="{{ $image }}" alt="{{ __('Началната страница на :host', ['host' => $host]) }}" width="{{ $desktop['width'] ?? 960 }}" height="{{ $desktop['height'] ?? 600 }}" class="w-full rounded-3xl border border-gray-200 object-cover object-top shadow-xl shadow-brand-900/10 dark:border-white/10 {{ $mobile ? 'max-w-[78%]' : '' }}" fetchpriority="high">
            @endif
            @if($mobile)
                <img src="{{ $mobile['src'] }}" alt="{{ __('Мобилната версия на :host', ['host' => $host]) }}" width="{{ $mobile['width'] }}" height="{{ $mobile['height'] }}" class="w-[22%] rounded-2xl border border-gray-200 object-cover object-top dark:border-white/10" loading="lazy">
            @endif
        </div>
        <div>
            <dl class="space-y-4">
                @foreach($study['facts'] as [$label, $value])
                    <div><dt class="text-xs font-bold uppercase tracking-wider text-brand-600 dark:text-brand-300">{{ $label }}</dt><dd class="mt-1 font-semibold text-brand-950 dark:text-white">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <a href="{{ $study['url'] }}" target="_blank" rel="noopener" class="mt-6 inline-flex items-center gap-2 font-semibold text-brand-700 hover:text-brand-900 dark:text-brand-300 dark:hover:text-white">{{ __('Посетете сайта') }} {{ $host }} <x-icon name="arrow-right" class="text-xs" /></a>
        </div>
    </div>
</section>

<section class="py-16 md:py-20 bg-brand-50/60 dark:bg-ink-900">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $study['task_title'] }}</h2>
        <div class="mt-5 space-y-4 leading-relaxed text-gray-600 dark:text-gray-300">@foreach($study['task'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div>
    </div>
</section>

<section class="py-16 md:py-20 bg-white dark:bg-ink-950">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $study['features_title'] }}</h2>
        <ol class="mt-6 space-y-5">
            @foreach($study['features'] as [$title, $text])
                <li class="flex gap-4"><span class="w-8 h-8 shrink-0 rounded-full border-2 border-brand-600 inline-flex items-center justify-center text-sm font-bold text-brand-600 dark:border-brand-300 dark:text-brand-300">{{ $loop->iteration }}</span><div><h3 class="font-semibold text-brand-950 dark:text-white">{{ $title }}</h3><p class="mt-1 leading-relaxed text-gray-600 dark:text-gray-300">{{ $text }}</p></div></li>
            @endforeach
        </ol>
    </div>
</section>

<section class="py-16 md:py-20 bg-brand-50/60 dark:bg-ink-900">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $study['path_title'] }}</h2>
        <ol class="mt-6 space-y-5">
            @foreach($study['path'] as [$title, $text])
                <li class="flex gap-4"><span class="w-8 h-8 shrink-0 rounded-full border-2 border-brand-600 inline-flex items-center justify-center text-sm font-bold text-brand-600 dark:border-brand-300 dark:text-brand-300">{{ $loop->iteration }}</span><div><h3 class="font-semibold text-brand-950 dark:text-white">{{ $title }}</h3><p class="mt-1 leading-relaxed text-gray-600 dark:text-gray-300">{{ $text }}</p></div></li>
            @endforeach
        </ol>
        <h2 class="mt-12 text-2xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $study['tech_title'] }}</h2>
        <ul class="mt-4 flex flex-wrap gap-2">@foreach($study['tech'] as $item)<li class="rounded-lg bg-white px-3 py-1.5 text-sm text-gray-700 dark:bg-white/10 dark:text-gray-200">{{ $item }}</li>@endforeach</ul>
    </div>
</section>

<section class="py-16 md:py-20 bg-white dark:bg-ink-950">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $study['results_title'] }}</h2>
        @if($results->isNotEmpty())
            <ul class="mt-6 grid gap-4 sm:grid-cols-2">@foreach($results as $r)<li class="rounded-2xl border border-gray-200 p-5 dark:border-white/10"><strong class="block text-2xl text-brand-950 dark:text-white">{{ $r['value'] }}</strong><span class="text-gray-600 dark:text-gray-300">{{ $r['text'] }}</span></li>@endforeach</ul>
        @else
            <p class="mt-4 text-gray-600 dark:text-gray-300">{{ $study['note'] }}</p>
        @endif
        <h2 class="mt-12 text-2xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $study['related_title'] }}</h2>
        <ul class="mt-4 space-y-2">@foreach($services as $s)<li><a href="{{ $s['href'] }}" class="font-semibold text-brand-700 hover:text-brand-900 dark:text-brand-300 dark:hover:text-white">{{ $s['label'] }}</a></li>@endforeach
            <li><a href="{{ lroute('portfolio') }}" class="font-semibold text-brand-700 hover:text-brand-900 dark:text-brand-300 dark:hover:text-white">{{ __('Всички проекти') }}</a></li></ul>
    </div>
</section>

<section class="py-16 md:py-20 bg-brand-50/60 dark:bg-ink-900">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $study['cta_title'] }}</h2>
        <p class="mt-4 text-gray-600 dark:text-gray-300">{{ $study['cta_text'] }}</p>
        <a href="{{ lroute('packages') }}#oferta" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-brand-600 px-6 py-3 font-semibold text-white hover:bg-brand-700">{{ $study['cta_button'] }}</a>
    </div>
</section>
@endsection
