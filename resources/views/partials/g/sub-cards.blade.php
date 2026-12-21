{{-- The plan cards of the subscription model: standard plans as cards, the individual one as a wide band. Prices and terms come from PlanCatalog. --}}
@php
    $t = (array) site('subscription');
    $locale = app()->getLocale() === 'en' ? 'en' : 'bg';
    $all = \App\Support\Subscription\PlanCatalog::plans();
    $money = fn (int $n) => \App\Support\Subscription\PlanCatalog::money($n);
    $offer = fn ($plan) => lroute('packages') . '?plan=' . $plan->slug . '&billing=monthly#oferta';
    $full = $full ?? false;
@endphp
<div class="g-sub-cards" data-sub-billing="monthly">
    @foreach($all->where('is_custom', false)->values() as $i => $plan)
        <article class="g-sub-card {{ $plan->is_recommended ? 'is-rec' : '' }}" id="plan-{{ $plan->slug }}">
            @if($plan->is_recommended)<p class="g-mono g-sub-badge">{{ $t['recommended'] }}</p>@endif
            <{{ $planTag ?? 'h3' }} class="g-h g-sub-name">{{ $plan->name }}</{{ $planTag ?? 'h3' }}>
            @if(filled($plan->audience[$locale] ?? null))<p class="g-sub-aud">{{ $plan->audience[$locale] }}</p>@endif
            <p class="g-sub-price" data-b="monthly"><strong>{{ \App\Support\Subscription\PlanCatalog::price($plan, $plan->monthly) }}</strong><span>{{ $t['per_month'] }}</span></p>
            <p class="g-sub-price" data-b="yearly"><strong>{{ \App\Support\Subscription\PlanCatalog::price($plan, $plan->yearlyPrice()) }}</strong><span>{{ $t['per_year'] }}</span></p>
            <p class="g-sub-term" data-b="monthly">{{ strtr($t['term_total'], [':months' => $plan->min_term_months]) }} <b>{{ \App\Support\Subscription\PlanCatalog::price($plan, $plan->monthly * $plan->min_term_months) }}</b></p>
            <p class="g-sub-term" data-b="yearly">{{ strtr($t['term_total'], [':months' => $plan->min_term_months]) }} <b>{{ \App\Support\Subscription\PlanCatalog::price($plan, (int) ($plan->yearlyPrice() * $plan->min_term_months / 12)) }}</b></p>
            @if($plan->buyout_price !== null)<p class="g-sub-buyout">{{ strtr($t['buyout_line'], [':months' => $plan->min_term_months, ':price' => $money($plan->buyout_price)]) }}</p>@endif
            <ul class="g-sub-list">
                @foreach(array_merge((array) $t['base'], $plan->email_forwarding ? [$t['email']] : [], $plan->features[$locale] ?? []) as $line)<li>{{ $line }}</li>@endforeach
            </ul>
            @if($full)
                @php $limits = \App\Support\Subscription\PlanCatalog::limits($plan, $locale); @endphp
                <p class="g-mono g-sub-lh">{{ $t['limits'] }}</p>
                @if($limits)
                    <ul class="g-sub-limits">@foreach($limits as $limit)<li>{{ $limit['label'] }} <b>{{ $limit['value'] }}</b></li>@endforeach</ul>
                @else
                    <p class="g-sub-pending">{{ $t['limits_pending'] }}</p>
                @endif
            @endif
            <a class="g-btn {{ $plan->is_recommended ? '' : 'g-ghost' }}" href="{{ $offer($plan) }}" data-pricing-cta data-plan-slug="{{ $plan->slug }}" data-plan-index="{{ $i }}">{{ strtr($t['choose'], [':plan' => $plan->name]) }} <i aria-hidden="true"></i></a>
        </article>
    @endforeach
</div>
@foreach($all->where('is_custom', true) as $plan)
    <article class="g-sub-ent" id="plan-{{ $plan->slug }}">
        <div>
            <{{ $planTag ?? 'h3' }} class="g-h g-sub-name">{{ $plan->name }}</{{ $planTag ?? 'h3' }}>
            <p class="g-sub-ent-k">{{ $t['custom'] }}</p>
        </div>
        <p>{{ filled($plan->audience[$locale] ?? null) ? $plan->audience[$locale] : $t['custom_text'] }}</p>
        <a class="g-btn g-ghost" href="{{ $offer($plan) }}" data-pricing-cta data-plan-slug="{{ $plan->slug }}" data-plan-index="{{ $all->where('is_custom', false)->count() }}">{{ $t['custom_button'] }} <i aria-hidden="true"></i></a>
    </article>
@endforeach
