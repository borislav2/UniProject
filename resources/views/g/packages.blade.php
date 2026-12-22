@extends('layouts.public')

{{-- /paketi in design G (packages redesign, 30.11.2026): hero with contour lines and the Месечно / Годишно switch, three plans (the middle one dark), the comparison,
     the guarantee band, the five steps, the questions, the closing call and the one contact form (#oferta). --}}
@section('title', __('Пакети и цени за уебсайт и маркетинг'))
@section('meta_description', __('Изграждане от €200, Ускорение от €400 и Партньорство от €600 на месец. Ясна структура за изграждане, поддръжка и устойчив растеж.'))
@section('g_lean', 'inner')

@push('head')
    @if($packagesLd = \App\Support\Schema::packages((array) $plans))
        <script type="application/ld+json">{!! json_encode($packagesLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif
    @if(! empty($faq))
        <script type="application/ld+json">{!! json_encode([
            '@' . 'context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($faq)->map(fn ($item) => ['@type' => 'Question', 'name' => $item['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']]])->values()->all(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif
    @vite('resources/js/g-pk.js')
@endpush

@php
    $pad = fn ($n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    $gSteps = collect((array) ($plans['g_steps'] ?? []))->filter(fn ($s) => filled($s['title'] ?? null))->values();
    $cards = \App\Support\GPlans::cards($plans, $billing);
    $planItems = array_values((array) ($plans['items'] ?? []));
    $recIndex = collect($planItems)->search(fn ($p) => ! empty($p['highlighted']));
    $canSwitch = ! empty($billing['enabled']) && collect($cards)->contains(fn ($c) => $c['yearly'] !== null);

    // The headline with the owners' accent words in colour.
    $titleHtml = e($plans['g_title'] ?? __('План за всеки етап от вашия бизнес'));
    foreach (array_filter((array) ($plans['g_title_accent'] ?? [])) as $word) {
        $titleHtml = str_replace(e($word), '<em>' . e($word) . '</em>', $titleHtml);
    }
    $tick = '<svg width="18" height="18" viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 11.5l5 5L19 5.5"/></svg>';
    $phone = collect(g_phones())->first();
@endphp

@section('content')
<div data-g-billing="m" data-g-billing-root>
<section class="g-ph g-pk-hero" id="paketi">
    <canvas class="g-pk-cv" data-pk-topo="hero" aria-hidden="true"></canvas>
    <div class="g-wrap g-pk-hero-in">
        <span class="g-mono g-kick" data-pk-rv>{{ __('Пакети') }}</span>
        <h1 class="g-h" data-pk-rv>{!! $titleHtml !!}</h1>
        @if(filled($plans['g_subtitle'] ?? null))<p class="g-lead" data-pk-rv>{{ $plans['g_subtitle'] }}</p>@endif
        @if($canSwitch)
            <div class="g-pk-tg" data-pk-rv>
                <div class="g-tog g-pk-seg" role="group" aria-label="{{ __('Плащане') }}"><span class="g-pk-th" aria-hidden="true"></span><button type="button" data-b="m" aria-pressed="true">{{ __('Месечно') }}</button><button type="button" data-b="y" aria-pressed="false">{{ __('Годишно') }}</button></div>
                @if(filled($plans['g_yearly_note'] ?? null))<span class="g-mono g-pk-free">{{ $plans['g_yearly_note'] }}</span>@endif
            </div>
            <p class="g-tognote" data-pk-rv>{{ __('Цените са в евро.') }} @if(filled($plans['g_yearly_note'] ?? null)){{ __('Годишно плащане') }}, {{ \Illuminate\Support\Str::lower($plans['g_yearly_note']) }}.@endif</p>
        @endif
    </div>
</section>

<section class="g-pk-plans" id="plans">
    <div class="g-wrap">
        @include('partials.g.pk-plans', ['planTag' => 'h2'])
    </div>
</section>
</div>

@if(! empty($plans['compare']) && $cards)
<section class="g-s g-pk-cmp" id="sravnenie">
    <div class="g-wrap">
        <div class="g-sh">
            <span class="g-mono g-kick" data-pk-rv>{{ __('Сравнение') }}</span>
            <h2 class="g-h" data-pk-rv>{{ $plans['compare_title'] ?? __('Какво включва всеки пакет') }}</h2>
        </div>
        <div class="g-pk-tabs" role="group" aria-label="{{ __('Избор на пакет') }}" data-pk-tabs>
            @foreach($cards as $card)
                <button type="button" data-c="{{ $loop->index }}" aria-pressed="{{ ($recIndex === $card['index'] || ($recIndex === false && $loop->first)) ? 'true' : 'false' }}">{{ \App\Support\GPlans::label($card) }}</button>
            @endforeach
        </div>
        <div class="g-pk-tw" data-pk-rv>
            <table class="g-pk-t" data-col="{{ $recIndex === false ? 0 : $recIndex }}" data-pk-table>
                <thead>
                    <tr>
                        <th scope="col"><span class="g-sr">{{ __('Какво включва') }}</span></th>
                        @foreach($cards as $card)
                            <th scope="col" class="c{{ $loop->index }} {{ $card['index'] === $recIndex ? 'is-ft' : '' }}">{{ \App\Support\GPlans::label($card) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($plans['compare'] as $row)
                        <tr>
                            <th scope="row">{{ $row['label'] }}</th>
                            @foreach($cards as $card)
                                @php
                                    $value = trim((string) (($row['values'] ?? [])[$loop->index] ?? ''));
                                @endphp
                                <td class="c{{ $loop->index }} {{ $card['index'] === $recIndex ? 'is-ft' : '' }}">
                                    @if(strtolower($value) === 'yes')
                                        {!! $tick !!}<span class="g-sr">{{ __('Да') }}</span>
                                    @elseif(strtolower($value) === 'no' || $value === '')
                                        <span class="g-pk-no" aria-hidden="true"></span><span class="g-sr">{{ __('Не') }}</span>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(filled($plans['compare_note'] ?? null))<p class="g-pk-cmp-note">{{ $plans['compare_note'] }}</p>@endif
    </div>
</section>
@endif

@if(filled($plans['guarantee']['text'] ?? null))
<section class="g-pk-gr" id="garantsiya">
    <canvas class="g-pk-cv" data-pk-topo="band" aria-hidden="true"></canvas>
    <div class="g-wrap g-pk-gr-in">
        @if(filled($plans['g_guarantee_days'] ?? null))
            <div class="g-pk-big" aria-hidden="true"><span data-pk-count="{{ (int) $plans['g_guarantee_days'] }}">{{ (int) $plans['g_guarantee_days'] }}</span>@if(filled($plans['g_guarantee_unit'] ?? null))<small>{{ $plans['g_guarantee_unit'] }}</small>@endif</div>
        @endif
        <div>
            <span class="g-mono g-kick" data-pk-rv>{{ __('Гаранция') }}</span>
            <h2 class="g-h" data-pk-rv>{{ $plans['guarantee']['title'] ?? __('Гаранция') }}</h2>
            <p class="g-pk-gr-text" data-pk-rv>{{ $plans['guarantee']['text'] }}</p>
            @if(filled($plans['guarantee']['note'] ?? null))<p class="g-pk-gr-note" data-pk-rv>{{ $plans['guarantee']['note'] }}</p>@endif
        </div>
    </div>
</section>
@endif

@if($gSteps->isNotEmpty())
<section class="g-s" id="stapki">
    <div class="g-wrap">
        <div class="g-sh">
            <span class="g-mono g-kick" data-pk-rv>{{ __('Как започваме') }}</span>
            <h2 class="g-h">{{ $plans['g_steps_title'] ?? __('Нашите 5 стъпки') }}</h2>
        </div>
        <ol class="g-steps" data-pk-steps>
            @foreach($gSteps as $step)
                <li tabindex="0"><span class="g-n g-mono">{{ $pad($loop->iteration) }}</span><h3>{{ $step['title'] }}</h3><p>{{ $step['text'] ?? '' }}</p></li>
            @endforeach
        </ol>
    </div>
</section>
@endif

@if(! empty($faq))
<section class="g-s g-pk-faq" id="vaprosi">
    <div class="g-wrap g-pk-faq-g">
        <div class="g-sh">
            <span class="g-mono g-kick">{{ __('Въпроси') }}</span>
            <h2 class="g-h">{{ $plans['faq_title'] ?? __('Въпроси') }}</h2>
            <a class="g-pk-all" href="{{ lroute('faq') }}">{{ __('Всички въпроси') }}</a>
        </div>
        <div class="g-pk-qs">
            @foreach($faq as $item)
                <details class="g-pk-q" @if($loop->first) open @endif>
                    <summary><span>{{ $item['q'] }}</span><i aria-hidden="true"></i></summary>
                    <p>{{ $item['a'] }}</p>
                </details>
            @endforeach
        </div>
        @include('partials.price-article-link', ['slug' => 'kolko-struva-sait', 'text' => __('Колко струва изработката на уеб сайт и от какво зависи цената')])
    </div>
</section>
@endif

@include('partials.read-more', ['blogCategory' => ((array) site('blog_read_more'))['packages'] ?? null])

<section class="g-pk-cta" id="razgovor">
    <canvas class="g-pk-cv" data-pk-topo="band" aria-hidden="true"></canvas>
    <div class="g-wrap g-pk-cta-in">
        <span class="g-mono g-kick">{{ __('Контакт') }}</span>
        <h2 class="g-h">{{ $plans['call_title'] ?? __('Предпочитате разговор?') }}</h2>
        @if(filled($plans['call_text'] ?? null))<p>{{ $plans['call_text'] }}</p>@endif
        <div class="g-pk-cta-row">
            <a class="g-btn g-pk-on-dark" href="{{ g_offer_url() }}">{{ __('Изпратете запитване') }} <i aria-hidden="true"></i></a>
            <a class="g-btn g-ghost g-pk-on-dark" href="{{ lroute('site-check') }}">{{ __('Проверете сайта си') }}</a>
            @if($phone)<a class="g-pk-tel" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>@endif
        </div>
    </div>
</section>

@include('partials.g.contact-section', ['anchor' => 'oferta'])
@endsection
