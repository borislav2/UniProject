{{--
    The three packages on /paketi in design G (packages redesign, 30.11.2026): the middle plan dark, the price counts between the monthly and the yearly figure
    (resources/js/g-pk.js; without JavaScript both prices are in the text), a short list of ticks per card and "Какво включва" with the full groups.
    Data: plans.g_items (GPlans), the short texts plans.items[i] (audience, card_items, badge, button) in the same order, plans.g_cards_note. Needs $plans and $billing.
--}}
@php
    $pkCards = \App\Support\GPlans::cards($plans, $billing);
    $pkItems = array_values((array) ($plans['items'] ?? []));
    $pkRec = collect($pkItems)->search(fn ($p) => ! empty($p['highlighted']));
    $pkBadge = collect($pkItems)->pluck('badge')->filter()->first() ?: __('Препоръчваме');
    $pkNote = filled($plans['g_yearly_note'] ?? null) ? $plans['g_yearly_note'] : null;
    $pkTick = '<svg width="18" height="18" viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 11.5l5 5L19 5.5"/></svg>';
@endphp
@if($pkCards)
<div class="g-pk-grid">
    @foreach($pkCards as $card)
        @php
            $item = $pkItems[$card['index']] ?? [];
            $isRec = $card['index'] === $pkRec;
            $ticks = collect((array) ($item['card_items'] ?? []))->filter()->take(5)->values();
            if ($ticks->isEmpty()) {
                $ticks = collect($card['groups'])->flatMap(fn ($g) => collect($g['points'])->pluck('title'))->take(5)->values();
            }
            $short = filled($item['audience'] ?? null) ? $item['audience'] : $card['audience'];
            $tier = $card['tag'] !== '' ? mb_convert_case($card['tag'], MB_CASE_TITLE, 'UTF-8') : '';
            $label = filled($item['button'] ?? null) ? $item['button'] : __('Изпратете запитване');
            $hasYear = $card['yearly'] !== null;
        @endphp
        <article id="paket-{{ $card['index'] }}" class="g-pk-card {{ $isRec ? 'is-ft' : '' }}" data-plan="{{ $card['index'] }}" data-pk-rv>
            @if($isRec)<canvas class="g-pk-cv" data-pk-topo="card" aria-hidden="true"></canvas>@endif
            <div class="g-pk-top">@if($isRec)<span class="g-pk-badge g-mono">{{ $pkBadge }}</span>@endif</div>
            <{{ $planTag ?? 'h2' }} class="g-pk-name">@if($tier !== '')<b>{{ $tier }}</b>@endif{{ $card['name'] }}</{{ $planTag ?? 'h2' }}>
            <p class="g-pk-aud">{{ $short }}</p>
            @if($card['monthly'] !== null)
                <div class="g-pk-price" @if($hasYear) data-pk-price data-m="{{ $card['monthly_n'] }}" data-y="{{ $card['yearly_n'] }}" @endif>
                    @if($card['from'] !== '')<span class="g-pk-fr g-mono">{{ $card['from'] }}</span>@endif
                    <span class="g-pk-cur">€</span><span class="g-pk-num" data-pk-num>{{ number_format((int) $card['monthly_n'], 0, '', "\u{00A0}") }}</span>
                    <span class="g-pk-per"><span data-bv="m">{{ __('/месец') }}</span>@if($hasYear)<span data-bv="y">{{ __('/година') }}</span>@endif</span>
                </div>
                <p class="g-pk-save">
                    @if($hasYear)
                        <span data-bv="m">{{ $card['yearly'] }} {{ __('/година') }}@if($pkNote), {{ \Illuminate\Support\Str::lower($pkNote) }}@endif</span>
                        <span data-bv="y">@if($card['full_year'])<s>{{ $card['full_year'] }}</s> @endif @if($pkNote)<b>{{ $pkNote }}</b>@endif</span>
                    @endif
                </p>
            @else
                <div class="g-pk-price"></div><p class="g-pk-save"></p>
            @endif
            <a class="g-btn g-pk-btn" href="{{ g_offer_url($card['index']) }}">{{ $label }} <i aria-hidden="true"></i></a>
            <ul class="g-pk-inc">
                @foreach($ticks as $tick)
                    <li>{!! $pkTick !!}<span>{{ $tick }}</span></li>
                @endforeach
            </ul>
            @if($card['groups'] || filled($card['audience']))
                <details class="g-pk-more">
                    <summary><span>{{ $plans['g_includes_label'] ?? __('Какво включва') }}</span><i aria-hidden="true"></i></summary>
                    <div class="g-pk-more-in">
                        @if(filled($card['audience']))<p class="g-pk-for">{{ $card['audience'] }}</p>@endif
                        @foreach($card['groups'] as $group)
                            <div class="g-pk-grp">
                                <p class="g-pk-grp-h">{{ $group['title'] }}</p>
                                <ul>
                                    @foreach($group['points'] as $point)
                                        <li><b>{{ $point['title'] }}</b>@if(filled($point['text'] ?? null))<span>{{ $point['text'] }}</span>@endif</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </article>
    @endforeach
</div>
@if(filled($plans['g_cards_note'] ?? null))<p class="g-pk-note">{{ $plans['g_cards_note'] }}</p>@endif
@endif
