@extends('layouts.public')

{{-- Личен доклад за сайта на потенциален клиент, дизайн Г. Подписан адрес, noindex (OutreachReportController). --}}
@php
    $name = $text['name'] ?? '';
    $heading = $done ? __('Благодарим ви') : __('Проверката на сайта ви');
@endphp
@section('title', $heading)
@section('meta_description', __('Кратка автоматична проверка на сайта ви и трите най-важни неща за оправяне.'))
@section('g_lean', 'inner')

@section('content')
@include('partials.g.page-head', [
    'heading' => $heading,
    'sub' => $done
        ? __('Получихме заявката ви за „:offer“. Ще ви пишем в рамките на един работен ден.', ['offer' => $name])
        : __(':domain получи :score от 100. Ето трите най-важни неща за оправяне и какво вече е наред.', ['domain' => $domain, 'score' => $score]),
])
<section class="g-s g-last">
    <div class="g-wrap g-narrow">
        <div class="g-prose">
            @if($done)
                <p>{{ __('Сайт') }} {{ $domain }}. {{ \App\Support\SiteCheck\Offers::priceLine($offer) }}.</p>
                <p><a class="g-btn g-ghost" href="{{ lroute('home') }}">{{ __('Към началото') }}</a></p>
            @else
                <h2>{{ __('Най-важното за оправяне') }}</h2>
                @if(count($top))
                    <ol>@foreach($top as $item)<li><strong>{{ $item['title'] }}</strong>@if($item['detail'] !== '')<br>{{ $item['detail'] }}@endif</li>@endforeach</ol>
                @else
                    <p>{{ __('Не намерихме съществени проблеми. Сайтът ви е в добро състояние.') }}</p>
                @endif

                @if(count($fine))
                    <h2>{{ __('Какво вече е наред') }}</h2>
                    <ul>@foreach($fine as $item)<li>{{ $item }}</li>@endforeach</ul>
                @endif

                <p><small>{{ __('Проверката е автоматична и е направена на :date. Показва технически неща по сайта и не обещава позиции в Google.', ['date' => $checkedAt?->format('d.m.Y')]) }}</small></p>

                <h2>{{ $name }}</h2>
                <p><strong>{{ \App\Support\SiteCheck\Offers::priceLine($offer) }}.</strong> {{ \App\Support\SiteCheck\Offers::fill((string) ($text['days_line'] ?? ''), $offer) }}</p>
                <p>{{ \App\Support\SiteCheck\Offers::fill((string) ($text['credit'] ?? ''), $offer) }}</p>
                <p><small>{{ $text['note'] ?? '' }}</small></p>
                <form method="POST" action="{{ request()->fullUrl() }}">
                    @csrf
                    <button type="submit" class="g-btn g-big">{{ __('Искам да ги оправите') }}</button>
                </form>
            @endif
        </div>
    </div>
</section>
@endsection
