{{-- Home: the team with its real photos and roles, then why Creatium Lab (final copy, 02.01.2027). Texts in home_trust.g_team_text and g_why, people in `team`. --}}
@php
    $people = collect((array) site('team'))->filter(fn ($m) => filled($m['name'] ?? null) && ! empty($m['image']) && is_file(public_path($m['image'])));
    $why = collect((array) ($trust['g_why'] ?? []))->filter(fn ($w) => filled($w['title'] ?? null));
@endphp
@if($people->isNotEmpty())
<section class="g-s" id="ekip" aria-labelledby="g-ekip-h">
    <div class="g-wrap">
        <div class="g-sh g-sh-split">
            <h2 class="g-h" id="g-ekip-h">{{ __('Екипът') }}</h2>
            <div class="g-sh-text g-wide g-paras">@foreach((array) ($trust['g_team_text'] ?? []) as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div>
        </div>
        <ul class="g-hteam">
            @foreach($people as $member)
                <li><img src="{{ asset($member['image']) }}" alt="{{ $member['name'] }}" width="360" height="360" loading="lazy" decoding="async"><b>{{ $member['name'] }}</b><span>{{ filled($member['g_role'] ?? null) ? $member['g_role'] : ($member['role'] ?? '') }}</span></li>
            @endforeach
        </ul>
        <div class="g-more"><a class="g-btn g-ghost" href="{{ lroute('about') }}">{{ __('За нас') }}<i></i></a></div>
    </div>
</section>
@endif
@if($why->isNotEmpty())
<section class="g-s" id="zashto" aria-labelledby="g-why-h">
    <div class="g-wrap">
        <div class="g-sh"><h2 class="g-h" id="g-why-h">{{ $trust['g_why_title'] ?? '' }}</h2></div>
        <div class="g-why">
            @foreach($why as $item)<div><h3 class="g-h">{{ $item['title'] }}</h3><p>{{ $item['text'] ?? '' }}</p></div>@endforeach
        </div>
    </div>
</section>
@endif
