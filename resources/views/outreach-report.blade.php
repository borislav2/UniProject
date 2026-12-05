@extends('layouts.public')

{{-- Личен доклад за сайта на потенциален клиент, стар дизайн. Подписан адрес, noindex (OutreachReportController). --}}
@php
    $name = $text['name'] ?? '';
    $heading = $done ? __('Благодарим ви') : __('Проверката на сайта ви');
@endphp
@section('title', $heading)
@section('meta_description', __('Кратка автоматична проверка на сайта ви и трите най-важни неща за оправяне.'))

@section('content')
@include('partials/page-header', [
    'heading' => $heading,
    'sub' => $done
        ? __('Получихме заявката ви за „:offer“. Ще ви пишем в рамките на един работен ден.', ['offer' => $name])
        : __(':domain получи :score от 100. Ето трите най-важни неща за оправяне и какво вече е наред.', ['domain' => $domain, 'score' => $score]),
])
<section class="py-16 md:py-24 bg-white dark:bg-ink-950">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 text-gray-700 leading-relaxed dark:text-gray-300">
        @if($done)
            <p>{{ __('Сайт') }} {{ $domain }}. {{ \App\Support\SiteCheck\Offers::priceLine($offer) }}.</p>
            <a href="{{ lroute('home') }}" class="mt-6 inline-flex items-center gap-2 font-semibold text-brand-700 hover:text-brand-900 dark:text-brand-300 dark:hover:text-white">{{ __('Към началото') }} <x-icon name="arrow-right" class="text-xs" /></a>
        @else
            <h2 class="text-xl font-bold text-brand-950 dark:text-white">{{ __('Най-важното за оправяне') }}</h2>
            @if(count($top))
                <ol class="mt-3 space-y-4">
                    @foreach($top as $i => $item)
                        <li><strong class="text-brand-950 dark:text-white">{{ $i + 1 }}. {{ $item['title'] }}</strong>@if($item['detail'] !== '')<br>{{ $item['detail'] }}@endif</li>
                    @endforeach
                </ol>
            @else
                <p class="mt-3">{{ __('Не намерихме съществени проблеми. Сайтът ви е в добро състояние.') }}</p>
            @endif

            @if(count($fine))
                <h2 class="mt-10 text-xl font-bold text-brand-950 dark:text-white">{{ __('Какво вече е наред') }}</h2>
                <ul class="mt-3 list-disc pl-5 space-y-1">@foreach($fine as $item)<li>{{ $item }}</li>@endforeach</ul>
            @endif

            <p class="mt-8 text-sm text-gray-500 dark:text-gray-400">{{ __('Проверката е автоматична и е направена на :date. Показва технически неща по сайта и не обещава позиции в Google.', ['date' => $checkedAt?->format('d.m.Y')]) }}</p>

            <div class="mt-10 rounded-xl border border-gray-200 p-6 dark:border-white/15">
                <h2 class="text-xl font-bold text-brand-950 dark:text-white">{{ $name }}</h2>
                <p class="mt-2 font-semibold text-brand-950 dark:text-white">{{ \App\Support\SiteCheck\Offers::priceLine($offer) }}. {{ \App\Support\SiteCheck\Offers::fill((string) ($text['days_line'] ?? ''), $offer) }}</p>
                <p class="mt-2">{{ \App\Support\SiteCheck\Offers::fill((string) ($text['credit'] ?? ''), $offer) }}</p>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ $text['note'] ?? '' }}</p>
                <form method="POST" action="{{ request()->fullUrl() }}" class="mt-5">
                    @csrf
                    <button type="submit" class="btn-shine inline-flex items-center justify-center gap-2 bg-brand-950 text-white py-3.5 px-8 rounded-xl font-semibold hover:bg-brand-800 transition-colors dark:bg-white dark:text-brand-950 dark:hover:bg-brand-100">{{ __('Искам да ги оправите') }}</button>
                </form>
            </div>
        @endif
    </div>
</section>
@endsection
