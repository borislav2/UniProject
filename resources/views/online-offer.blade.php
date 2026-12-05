@extends('layouts.public')

{{-- Онлайн офертата от писмата offer-* (ADMIN-PLAN 2.1), стар дизайн. Случаен адрес, noindex (OnlineOfferController). --}}
@php
    $who = $offer->business ?: ($offer->client_name ?: '');
    $isDone = $offer->accepted_at || $done === 'accepted';
    $btn = 'btn-shine inline-flex items-center justify-center gap-2 bg-brand-950 text-white py-3.5 px-8 rounded-xl font-semibold hover:bg-brand-800 transition-colors dark:bg-white dark:text-brand-950 dark:hover:bg-brand-100';
@endphp
@section('title', $text['eyebrow'] ?? 'Offer')
@section('meta_description', '')

@section('content')
@include('partials/page-header', [
    'heading' => str_replace(':business', $who, (string) ($text['heading'] ?? '')),
    'sub' => str_replace(':name', $offer->client_name ?: $who, (string) ($text['lead'] ?? '')),
])
<section class="py-16 md:py-24 bg-white dark:bg-ink-950">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 text-gray-700 leading-relaxed dark:text-gray-300">
        @if($done === 'asked')<p class="mb-6 font-semibold text-brand-950 dark:text-white" role="status">{{ $text['asked_text'] }}</p>@endif
        @if($isDone)<p class="mb-6 font-semibold text-brand-950 dark:text-white" role="status">{{ $text['done_title'] }}. {{ $text['accepted_text'] }}</p>@endif

        <p class="text-sm uppercase tracking-wide">{{ $text['package_label'] }}</p>
        <h2 class="text-2xl font-semibold text-brand-950 dark:text-white">{{ $package }}</h2>
        @if($monthly)
            <p class="mt-4 text-sm">{{ $text['monthly_label'] }}</p>
            <p class="text-3xl font-semibold text-brand-950 dark:text-white">@if($offer->price_from){{ __('от') }} @endif{{ $monthly }} <span class="text-base font-normal">{{ $text['per_month'] }}</span></p>
            @if($yearly)
                <p class="mt-4 text-sm">{{ $text['yearly_label'] }}</p>
                <p class="text-3xl font-semibold text-brand-950 dark:text-white">@if($offer->price_from){{ __('от') }} @endif{{ $yearly }} <span class="text-base font-normal">{{ $text['per_year'] }}</span></p>
                <p class="text-sm">{{ $text['yearly_note'] }}</p>
            @endif
        @elseif($offer->price_text)
            <p class="mt-4 text-2xl font-semibold text-brand-950 dark:text-white">{{ $offer->price_text }}</p>
        @endif
        @if($offer->valid_until)<p class="mt-3 text-sm">{{ str_replace(':date', $offer->valid_until->format('d.m.Y'), $text['valid_until']) }}</p>@endif

        @if($card && count($card['groups']))
            <h2 class="mt-10 text-xl font-semibold text-brand-950 dark:text-white">{{ $text['includes_title'] }}</h2>
            @foreach($card['groups'] as $group)
                <h3 class="mt-4 font-semibold text-brand-950 dark:text-white">{{ $group['title'] }}</h3>
                <ul class="mt-2 list-disc pl-5 space-y-1">@foreach($group['points'] as $point)<li><strong>{{ $point['title'] }}</strong>@if(filled($point['text'] ?? null)) {{ $point['text'] }}@endif</li>@endforeach</ul>
            @endforeach
        @endif

        @if(filled($guarantee['text'] ?? null))
            <h2 class="mt-10 text-xl font-semibold text-brand-950 dark:text-white">{{ $guarantee['title'] ?? __('Гаранция') }}</h2>
            <p class="mt-2">{{ $guarantee['text'] }}</p>
            @if(filled($guarantee['note'] ?? null))<p class="mt-1 text-sm">{{ $guarantee['note'] }}</p>@endif
        @endif

        @if(count($steps))
            <h2 class="mt-10 text-xl font-semibold text-brand-950 dark:text-white">{{ $stepsTitle ?: $text['steps_title'] }}</h2>
            <ol class="mt-2 list-decimal pl-5 space-y-2">@foreach($steps as $step)<li><strong>{{ $step['title'] }}</strong>@if(filled($step['text'] ?? null)) {{ $step['text'] }}@endif</li>@endforeach</ol>
        @endif

        @unless($isDone)
            <form method="POST" action="{{ route((app()->getLocale() === 'en' ? 'en.' : '') . 'online-offer.accept', $offer->token) }}" class="mt-10">
                @csrf
                <button type="submit" class="{{ $btn }}">{{ $text['accept'] }}</button>
                <p class="mt-2 text-sm">{{ $text['accept_note'] }}</p>
            </form>
        @endunless

        <details class="mt-8" @if($errors->any()) open @endif>
            <summary class="cursor-pointer font-semibold text-brand-700 dark:text-brand-300">{{ $text['question'] }}</summary>
            <form method="POST" action="{{ route((app()->getLocale() === 'en' ? 'en.' : '') . 'online-offer.question', $offer->token) }}" class="mt-4">
                @csrf
                <label for="of-message" class="block text-sm">{{ $text['question_label'] }}</label>
                <textarea id="of-message" name="message" rows="4" maxlength="2000" required class="mt-1 w-full rounded-xl border border-gray-300 p-3 text-gray-900">{{ old('message') }}</textarea>
                @error('message')<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                <button type="submit" class="{{ $btn }} mt-3">{{ $text['question_send'] }}</button>
            </form>
        </details>
    </div>
</section>
@endsection
