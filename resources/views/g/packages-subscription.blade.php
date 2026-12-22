@extends('layouts.public')

{{-- /paketi with the subscription model (CREATIUM_CATALOG=2027). Cards, calculator, comparison, extra costs, questions, contact form. --}}
@php
    $catalog = \App\Support\Subscription\PlanCatalog::class;
    $t = (array) site('subscription');
    $locale = app()->getLocale() === 'en' ? 'en' : 'bg';
    $plans = $catalog::plans();
    $standard = $plans->where('is_custom', false)->values();
    $money = fn (int $n) => $catalog::money($n);
    $matrix = $catalog::matrix();
    $default = $standard->firstWhere('is_recommended', true) ?? $standard->first();
    $period = $default ? (collect($catalog::PERIODS)->first(fn ($m) => $m >= max($default->min_term_months, 24)) ?? 36) : 24;
    $first = $default ? ($matrix["{$default->slug}|monthly|{$period}|0"] ?? null) : null;
    $faq = collect((array) $t['faq'])->map(fn ($item) => ['q' => $catalog::fill($item['q']), 'a' => $catalog::fill($item['a'])])->all();
    // Услугите, въведени само за някои планове, стават редове „Да / Не“ в сравнението.
    $featureRows = $standard->flatMap(fn ($p) => $p->features[$locale] ?? [])->unique()->values();
    $limitRows = $standard->flatMap(fn ($p) => collect($catalog::limits($p, $locale))->filter(fn ($l) => $l['value'] !== '')->pluck('label'))->unique()->values();
@endphp

@section('title', $catalog::fill($t['seo_title']))
@section('meta_description', $catalog::fill($t['meta_description']))
@section('g_lean', 'inner')

@push('head')
    @if($offers = $catalog::schema())
        <script type="application/ld+json">{!! json_encode($offers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif
    <script type="application/ld+json">{!! json_encode([
        '@' . 'context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($faq)->map(fn ($i) => ['@type' => 'Question', 'name' => $i['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a']]])->all(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @vite(['resources/css/g-sub.css', 'resources/js/g-sub.js'])
@endpush

@section('content')
<div data-sub-root data-billing="monthly">
<section class="g-ph g-sub-head" id="paketi">
    <div class="g-wrap">
        <span class="g-mono g-kick">{{ $t['kick'] }}</span>
        <h1 class="g-h">{{ $t['title'] }}</h1>
        <p class="g-lead">{{ $catalog::fill($t['lead']) }}</p>
        <div class="g-sub-seg" role="group" aria-label="{{ $t['billing'] }}">
            <button type="button" data-sub-toggle="monthly" aria-pressed="true">{{ $t['monthly'] }}</button>
            <button type="button" data-sub-toggle="yearly" aria-pressed="false">{{ $t['yearly'] }}</button>
        </div>
        <p class="g-sub-note">{{ $t['yearly_note'] }}</p>
    </div>
</section>

<section class="g-sub-plans" id="plans">
    <div class="g-wrap">
        <h2 class="g-h g-sub-q-title">{{ $t['cards_title'] }}</h2>
        @if(config('creatium.launch_offer') && ! app()->isProduction())<p class="g-sub-offer">{{ $t['launch_offer'] }}</p>@endif
        @include('partials.g.sub-cards', ['planTag' => 'h3', 'full' => true])
        @if($standard->contains('email_forwarding', true))<p class="g-sub-foot">{{ $t['email_note'] }}</p>@endif
    </div>
</section>
</div>

@if($default)
<section class="g-s g-sub-calc" id="kalkulator" data-sub-calc>
    <div class="g-wrap">
        <div class="g-sh"><span class="g-mono g-kick">{{ $t['calc_kick'] }}</span><h2 class="g-h">{{ $t['calc_title'] }}</h2></div>
        <div class="g-sub-calc-in">
            <form class="g-sub-form" onsubmit="return false">
                <fieldset>
                    <legend>{{ $t['calc_plan'] }}</legend>
                    @foreach($plans as $plan)
                        <label><input type="radio" name="calc_plan" value="{{ $plan->slug }}" data-custom="{{ (int) $plan->is_custom }}" data-term="{{ $plan->min_term_months }}" data-buyout="{{ (int) ($plan->buyout_price !== null) }}" @checked($plan->is($default))><span>{{ $plan->name }}</span></label>
                    @endforeach
                </fieldset>
                <fieldset data-calc-numbers>
                    <legend>{{ $t['billing'] }}</legend>
                    <label><input type="radio" name="calc_billing" value="monthly" checked><span>{{ $t['monthly'] }}</span></label>
                    <label><input type="radio" name="calc_billing" value="yearly"><span>{{ $t['yearly'] }}</span></label>
                </fieldset>
                <fieldset data-calc-numbers>
                    <legend>{{ $t['calc_period'] }}</legend>
                    @foreach($catalog::PERIODS as $months)
                        <label><input type="radio" name="calc_period" value="{{ $months }}" @checked($months === $period)><span>{{ strtr($t['calc_months'], [':months' => $months]) }}</span></label>
                    @endforeach
                </fieldset>
                <fieldset data-calc-numbers>
                    <legend>{{ $t['calc_end'] }}</legend>
                    <label><input type="radio" name="calc_end" value="0" checked><span>{{ $t['calc_continue'] }}</span></label>
                    <label><input type="radio" name="calc_end" value="1"><span>{{ $t['calc_buyout'] }}</span></label>
                </fieldset>
            </form>
            <div class="g-sub-result" aria-live="polite">
                <dl data-calc-numbers>
                    <div><dt>{{ $t['calc_first'] }}</dt><dd data-out="first">{{ $first['first'] ?? '' }}</dd></div>
                    <div><dt>{{ $t['calc_subscription'] }}</dt><dd data-out="subscription">{{ $first['subscription'] ?? '' }}</dd></div>
                    <div data-row="saving" hidden><dt>{{ $t['calc_saving'] }}</dt><dd data-out="saving"></dd></div>
                    <div data-row="buyout" hidden><dt>{{ $t['calc_buyout_price'] }}</dt><dd data-out="buyout"></dd></div>
                    <div class="is-total"><dt>{{ $t['calc_total'] }}</dt><dd data-out="total">{{ $first['total'] ?? '' }}</dd></div>
                </dl>
                <p data-calc-numbers data-out="note" data-stays="{{ $t['calc_stays'] }}" data-buyout="{{ $t['calc_after_buyout'] }}">{{ strtr($t['calc_stays'], [':months' => $period]) }}</p>
                <p class="g-sub-small" data-calc-numbers>{{ $t['calc_separate'] }}</p>
                <p data-calc-custom hidden>{{ $t['calc_custom'] }}</p>
                @foreach($standard as $plan)
                    <div class="g-sub-inc" data-inc="{{ $plan->slug }}" @unless($plan->is($default)) hidden @endunless>
                        <p class="g-mono g-sub-lh">{{ $t['included'] }} {{ $plan->name }}</p>
                        <ul class="g-sub-list">@foreach(array_merge($catalog::included($plan, $locale), $catalog::limitLines($plan, $locale)) as $line)<li>{{ $line }}</li>@endforeach</ul>
                    </div>
                @endforeach
                <p class="g-sub-small">{{ $t['calc_estimate'] }}</p>
                <a class="g-btn" data-calc-cta data-base="{{ lroute('packages') }}" href="{{ lroute('packages') }}?plan={{ $default->slug }}#oferta" data-pricing-cta data-plan-slug="{{ $default->slug }}">{{ $t['custom_button'] }} <i aria-hidden="true"></i></a>
            </div>
        </div>
        <script type="application/json" data-sub-matrix>{!! json_encode($matrix, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>
    </div>
</section>

<section class="g-s" id="sravnenie" data-sub-compare>
    <div class="g-wrap">
        <div class="g-sh"><span class="g-mono g-kick">{{ $t['compare_kick'] }}</span><h2 class="g-h">{{ $t['compare_title'] }}</h2></div>
        {{-- One table. On a phone each row becomes a label with the three plans under it (g-sub.css), so nothing is squeezed or scrolls sideways. --}}
        @php
            $rows = [
                [$t['row_monthly'], fn ($p) => $catalog::price($p, $p->monthly)],
                [$t['row_yearly'], fn ($p) => $catalog::price($p, $p->yearlyPrice())],
                [$t['row_term'], fn ($p) => strtr($t['calc_months'], [':months' => $p->min_term_months])],
                [$t['row_buyout'], fn ($p) => $p->buyout_price !== null ? $money($p->buyout_price) : $t['in_offer']],
            ];
            foreach ($limitRows as $label) {
                $rows[] = [$label, fn ($p) => collect($catalog::limits($p, $locale))->firstWhere('label', $label)['value'] ?? $t['in_offer']];
            }
            foreach ($featureRows as $line) {
                $rows[] = [$line, fn ($p) => in_array($line, $p->features[$locale] ?? [], true) ? $t['yes'] : $t['no']];
            }
            $rows[] = [$t['email_row'], fn ($p) => $p->email_forwarding ? $t['yes'] : $t['no']];
        @endphp
        <table class="g-sub-t">
            <thead><tr><td></td>@foreach($standard as $plan)<th scope="col" @class(['is-rec' => $plan->is_recommended])>{{ $plan->name }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($rows as [$label, $value])
                    <tr><th scope="row">{{ $label }}</th>@foreach($standard as $plan)<td data-plan="{{ $plan->name }}">{{ $value($plan) }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif

<section class="g-s" id="razhodi">
    <div class="g-wrap">
        <div class="g-sh"><span class="g-mono g-kick">{{ $t['extra_kick'] }}</span><h2 class="g-h">{{ $t['extra_title'] }}</h2></div>
        <ul class="g-sub-extra">@foreach((array) $t['extra'] as $item)<li><h3>{{ $item['title'] }}</h3><p>{{ $item['text'] }}</p></li>@endforeach</ul>
        <div class="g-sub-lists">
            <div><h3>{{ $t['not_included_title'] }}</h3><ul class="g-sub-list">@foreach((array) $t['not_included'] as $line)<li>{{ $line }}</li>@endforeach</ul></div>
            @if($catalog::showRules())
                <div data-sub-rules><h3>{{ $t['rules_title'] }}</h3>@unless($catalog::RULES_APPROVED)<p class="g-mono g-sub-lh">{{ $t['rules_draft'] }}</p>@endunless<ul class="g-sub-list">@foreach((array) $t['rules'] as $line)<li>{{ $line }}</li>@endforeach</ul></div>
            @endif
        </div>
    </div>
</section>

<section class="g-s g-pk-faq" id="vaprosi">
    <div class="g-wrap">
        <div class="g-sh"><span class="g-mono g-kick">{{ $t['faq_kick'] }}</span><h2 class="g-h">{{ $t['faq_title'] }}</h2></div>
        <div class="g-sub-qs">
            @foreach($faq as $item)<details class="g-sub-q" @if($loop->first) open @endif><summary>{{ $item['q'] }}</summary><p>{{ $item['a'] }}</p></details>@endforeach
        </div>
        @include('partials.price-article-link', ['slug' => 'kolko-struva-sait', 'text' => __('Колко струва изработката на уеб сайт и от какво зависи цената')])
    </div>
</section>

@include('partials.g.contact-section', ['anchor' => 'oferta'])
@endsection
