@extends('layouts.public')

{{-- /za-nas in design G (30.12.2026): who we are, the street with our services (partials/g/street), the team side by side, the invitation. Every text is in `about`, `team` and `service_pages`. --}}
@section('title', __('За нас и екипа зад вашия сайт и маркетинг'))
@section('meta_description', __('Creatium Lab прави сайтове и маркетинг за бизнеси в България, от първата страница до клиентите, които я намират в Google.'))
@section('g_lean', 'inner')

@push('head')
    {{-- Хората зад Creatium Lab като Person: име, роля, снимка и LinkedIn (App\Support\Schema). --}}
    <script type="application/ld+json">{!! json_encode(\App\Support\Schema::team((array) $team), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@php
    $intro = array_values(array_filter((array) ($about['g_intro'] ?? []), 'filled'));
    if (! $intro) {
        $intro = array_values(array_filter((array) ($about['paragraphs'] ?? []), 'filled'));
    }
    $founders = array_values(array_filter((array) $team, fn ($m) => filled($m['name'] ?? null) || filled($m['role'] ?? null)));
    $legal = config('creatium.legal');
    $legalLine = collect([
        $legal['company'] ?? null,
        ! empty($legal['eik']) ? __('ЕИК') . ' ' . $legal['eik'] : null,
        $legal['address'] ?? null,
    ])->filter()->implode(', ');
@endphp

@section('content')
<section class="g-ph g-ab-head">
    <div class="g-wrap">
        <h1 class="g-h">{{ $about['g_intro_title'] ?? __('Сайт, реклама и автоматизации от един екип') }}</h1>
        <div class="g-ab-lead">
            @foreach($intro as $paragraph)<p class="{{ $loop->first ? 'g-lead' : '' }}">{{ $paragraph }}</p>@endforeach
            <div class="g-cta">
                <a class="g-btn" href="{{ g_offer_url() }}">{{ __('Изпратете запитване') }}<i></i></a>
                @foreach(g_phones() as $phone)<a class="g-link" href="{{ \App\Support\Phone::tel($phone) }}">{{ $phone }}</a>@endforeach
            </div>
        </div>
    </div>
    @include('partials.g.street')
</section>

@if($founders)
<section class="g-s g-ab-team" id="ekip">
    <div class="g-wrap">
        <div class="g-ab-bar">
            <h2 class="g-h">{{ $about['g_founders_title'] ?? __('Екипът') }}</h2>
            @if(filled($teamLine = \App\Support\Geo\TeamFacts::line($about)))
                <p class="g-team-line" data-team-line>{{ $teamLine }}</p>
            @endif
        </div>
        {{-- One card per person, any number of members: photo or initials, name, role, one sentence, a few facts, what to ask about and LinkedIn. --}}
        <div class="g-team" data-g-team>
            @foreach($founders as $member)
                @php
                    $name = trim((string) ($member['name'] ?? ''));
                    $initials = collect(preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                    $hasPhoto = ! empty($member['image']) && is_file(public_path($member['image']));
                    $linkedin = str_starts_with((string) ($member['linkedin'] ?? ''), 'https://') ? $member['linkedin'] : null;
                    // The g_* texts belong to this design; a member without them keeps the normal fields.
                    $role = filled($member['g_role'] ?? null) ? $member['g_role'] : ($member['role'] ?? '');
                    $lead = filled($member['g_description'] ?? null) ? $member['g_description'] : ($member['description'] ?? '');
                    $bio = array_values(array_filter((array) (! empty($member['g_bio']) ? $member['g_bio'] : ($member['bio'] ?? [])), 'filled'));
                    $skills = array_values(array_filter((array) (! empty($member['g_skills']) ? $member['g_skills'] : ($member['skills'] ?? [])), 'filled'));
                @endphp
                <article class="g-member">
                    @if($hasPhoto)
                        <img src="{{ asset($member['image']) }}" alt="{{ $name !== '' ? $name : $role }}" width="360" height="360" loading="lazy" decoding="async">
                    @else
                        <span class="g-initials" aria-hidden="true">{{ $initials !== '' ? $initials : '·' }}</span>
                    @endif
                    <div class="g-member-id">
                        <div class="g-member-name">
                            @if($name !== '')<h3>{{ $name }}</h3>@endif
                            @if($linkedin)<a class="g-member-in" href="{{ $linkedin }}" target="_blank" rel="noopener">{!! \App\Support\BrandIcons::svg('LinkedIn') !!}<span class="g-sr">{{ __('Профил в LinkedIn') }}, {{ $name }}</span></a>@endif
                        </div>
                        <p class="g-role">{{ $role }}</p>
                    </div>
                    <div class="g-member-body">
                        @if(filled($lead))<p class="g-member-lead">{{ $lead }}</p>@endif
                        @if($skills)
                            <ul class="g-skills">
                                @foreach($skills as $skill)<li>{{ $skill }}</li>@endforeach
                            </ul>
                        @endif
                        @if($bio)
                            <details class="g-member-more">
                                <summary>{{ __('Още за работата') }}</summary>
                                @foreach($bio as $paragraph)<p class="g-member-bio">{{ $paragraph }}</p>@endforeach
                            </details>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

@include('partials.g.closer', ['text' => __('Искате да поговорим?'), 'label' => __('Пишете ни'), 'href' => lroute('contact') . '#kontakt', 'link' => ['label' => __('Към въпросите'), 'href' => lroute('faq')], 'note' => $legalLine])
@endsection
