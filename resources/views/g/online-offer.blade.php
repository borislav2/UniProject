@extends('layouts.public')

{{-- Онлайн офертата от писмата offer-* (ADMIN-PLAN 2.1), дизайн Г. Случаен адрес, noindex. Числата са от снимката в client_offers (App\Support\OnlineOffers). --}}
@php
    $who = $offer->business ?: ($offer->client_name ?: '');
    $isDone = $offer->accepted_at || $done === 'accepted';
@endphp
@section('title', $text['eyebrow'] ?? 'Offer')
@section('meta_description', '')
@section('g_lean', 'inner')

@section('content')
@include('partials.g.page-head', [
    'heading' => str_replace(':business', $who, (string) ($text['heading'] ?? '')),
    'sub' => str_replace(':name', $offer->client_name ?: $who, (string) ($text['lead'] ?? '')),
    'note' => $text['eyebrow'] ?? null,
])
<section class="g-s g-last">
    <div class="g-wrap g-narrow">
        @if($done === 'asked')<p class="g-of-flash" role="status">{{ $text['asked_text'] }}</p>@endif
        @if($isDone)<p class="g-of-flash" role="status"><strong>{{ $text['done_title'] }}</strong> {{ $text['accepted_text'] }}</p>@endif

        <div class="g-of-price">
            <p class="g-mono g-mute">{{ $text['package_label'] }}</p>
            <h2 class="g-h">{{ $package }}</h2>
            @if($monthly)
                <div class="g-of-nums">
                    <div><p class="g-mono g-mute">{{ $text['monthly_label'] }}</p><p class="g-of-big">@if($offer->price_from){{ __('от') }} @endif{{ $monthly }}<small>{{ $text['per_month'] }}</small></p></div>
                    @if($yearly)<div><p class="g-mono g-mute">{{ $text['yearly_label'] }}</p><p class="g-of-big">@if($offer->price_from){{ __('от') }} @endif{{ $yearly }}<small>{{ $text['per_year'] }}</small></p><p class="g-mute">{{ $text['yearly_note'] }}</p></div>@endif
                </div>
            @elseif($offer->price_text)
                <p class="g-of-big">{{ $offer->price_text }}</p>
            @endif
            @if($offer->valid_until)<p class="g-mute">{{ str_replace(':date', $offer->valid_until->format('d.m.Y'), $text['valid_until']) }}</p>@endif
        </div>

        @if($card && count($card['groups']))
            <h2 class="g-h g-of-h">{{ $text['includes_title'] }}</h2>
            @foreach($card['groups'] as $group)
                <div class="g-prose g-of-group">
                    <h3>{{ $group['title'] }}</h3>
                    <ul>@foreach($group['points'] as $point)<li><strong>{{ $point['title'] }}</strong>@if(filled($point['text'] ?? null)) {{ $point['text'] }}@endif</li>@endforeach</ul>
                </div>
            @endforeach
        @endif

        @if(filled($guarantee['text'] ?? null))
            <div class="g-of-guarantee">
                <h2 class="g-h g-of-h">{{ $guarantee['title'] ?? __('Гаранция') }}</h2>
                <p>{{ $guarantee['text'] }}</p>
                @if(filled($guarantee['note'] ?? null))<p class="g-mute">{{ $guarantee['note'] }}</p>@endif
            </div>
        @endif

        @if(count($steps))
            <h2 class="g-h g-of-h">{{ $stepsTitle ?: $text['steps_title'] }}</h2>
            <ol class="g-of-steps">@foreach($steps as $step)<li><strong>{{ $step['title'] }}</strong>@if(filled($step['text'] ?? null))<span>{{ $step['text'] }}</span>@endif</li>@endforeach</ol>
        @endif

        @unless($isDone)
            <div class="g-of-actions">
                <form method="POST" action="{{ route((app()->getLocale() === 'en' ? 'en.' : '') . 'online-offer.accept', $offer->token) }}">
                    @csrf
                    <button type="submit" class="g-btn g-big">{{ $text['accept'] }}</button>
                    <p class="g-mute">{{ $text['accept_note'] }}</p>
                </form>
            </div>
        @endunless

        <details class="g-of-q" @if($errors->any()) open @endif>
            <summary class="g-btn g-ghost">{{ $text['question'] }}</summary>
            <form method="POST" action="{{ route((app()->getLocale() === 'en' ? 'en.' : '') . 'online-offer.question', $offer->token) }}">
                @csrf
                <label for="of-message" class="g-mono g-mute">{{ $text['question_label'] }}</label>
                <textarea id="of-message" name="message" class="g-in" rows="4" maxlength="2000" required>{{ old('message') }}</textarea>
                @error('message')<p class="g-err" role="alert">{{ $message }}</p>@enderror
                <button type="submit" class="g-btn">{{ $text['question_send'] }}</button>
            </form>
        </details>
    </div>
</section>
@endsection
