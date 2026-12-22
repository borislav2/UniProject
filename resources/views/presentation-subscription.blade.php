@php
    // Презентацията за абонаментния модел: 12 слайда 1600×900. Цените, сроковете и плановете идват от PlanCatalog, текстовете от
    // `subscription.deck` (без суми в тях). PDF: node tools/presentation/render.mjs. Проект за преглед, докато условията не са одобрени.
    use App\Support\Subscription\PlanCatalog;
    $sub = (array) site('subscription');
    $t = (array) $sub['deck'];
    $locale = app()->getLocale() === 'en' ? 'en' : 'bg';
    $plans = PlanCatalog::plans();
    $standard = $plans->where('is_custom', false)->values();
    $custom = $plans->firstWhere('is_custom', true);
    $cheapest = $standard->sortBy('monthly')->first();
    $start = $cheapest ? PlanCatalog::quote($cheapest, 'monthly', $cheapest->min_term_months, false) : null;
    $contact = (array) config('creatium.contact');
    $domain = \Illuminate\Support\Str::after($contact['email'], '@');
    $web = 'https://' . $domain;
    $team = array_filter((array) site('team'), fn ($m) => filled($m['name'] ?? null));
    $demos = array_slice((array) site('demos'), 0, 6);
    $draft = ! PlanCatalog::TERMS_APPROVED;
    // QR кодът води към страницата за контакт на езика на презентацията; прави се на място, без външна услуга.
    $qr = function (string $url): string {
        $writer = new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(240, 2), new \BaconQrCode\Renderer\Image\SvgImageBackEnd()));

        return 'data:image/svg+xml;base64,' . base64_encode($writer->writeString($url));
    };
    $mark = fn () => $draft ? '<span class="gp-draft">' . e($t['draft']) . '</span>' : '';
    $page = 1;
    $foot = function () use (&$page) { return '<div class="gp-foot"><span>Creatium Lab</span><span>' . str_pad((string) ++$page, 2, '0', STR_PAD_LEFT) . ' / 12</span></div>'; };
    $num = fn (int $i) => str_pad((string) $i, 2, '0', STR_PAD_LEFT);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $t['page_title'] }}</title>
    @vite(['resources/css/presentation.css'])
</head>
<body class="gp-deck gp-v3" data-catalog="2027" data-draft="{{ $draft ? '1' : '0' }}">

{{-- 1 --}}
<section class="gp-slide is-ink">
    {!! $mark() !!}
    <div class="gp-pad is-between">
        <img src="{{ asset('images/logo-g-dark-352.webp') }}" alt="Creatium Lab" class="gp-logo">
        <div>
            @if($cheapest)
                <h1 class="gp-h is-xl">{{ strtr($t['cover_title'], [':min_monthly' => PlanCatalog::money($cheapest->monthly)]) }}</h1>
            @endif
            <p class="gp-lead">{{ $t['cover_lead'] }}</p>
            @if($start)
                <p class="gp-note">{{ strtr($t['cover_term'], [':term' => $cheapest->min_term_months, ':min_total' => PlanCatalog::money($start['total'])]) }}</p>
            @endif
        </div>
        <div class="gp-contacts">
            <a href="{{ $web }}">{{ $domain }}</a>
            <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
            @foreach($contact['phones'] as $phone)<a href="{{ \App\Support\Phone::tel($phone) }}">{{ $phone }}</a>@endforeach
        </div>
    </div>
</section>

{{-- 2 --}}
<section class="gp-slide">
    {!! $mark() !!}
    <div class="gp-pad">
        <p class="gp-k">{{ $t['need_k'] }}</p>
        <h2 class="gp-h is-l">{{ $t['need_title'] }}</h2>
        <div class="gp-grid c3 gp-push is-big">
            @foreach($t['need'] as $card)
                <div class="gp-card {{ $loop->last ? 'is-solid' : '' }}"><span class="gp-num">{{ $num($loop->iteration) }}</span><h3 style="margin-top:22px;">{{ $card['title'] }}</h3><p>{{ $card['text'] }}</p></div>
            @endforeach
        </div>
    </div>
    {!! $foot() !!}
</section>

{{-- 3 --}}
<section class="gp-slide is-ink">
    {!! $mark() !!}
    <div class="gp-pad">
        <p class="gp-k">{{ $t['path_k'] }}</p>
        <h2 class="gp-h is-l">{{ $t['path_title'] }}</h2>
        <div class="gp-engine" style="margin-bottom:24px;">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><g stroke="rgba(236,238,240,.35)" stroke-width="1" fill="none"><path d="M50 50 L22 22" vector-effect="non-scaling-stroke"/><path d="M50 50 L78 22" vector-effect="non-scaling-stroke"/><path d="M50 50 L22 78" vector-effect="non-scaling-stroke"/><path d="M50 50 L78 78" vector-effect="non-scaling-stroke"/></g></svg>
            <div class="gp-core"><span class="gp-core-ico"><x-icon name="cogs" /></span><span>{{ $t['path_center'] }}</span></div>
            @foreach($t['path'] as $step)
                <div class="gp-node"><span class="ico"><x-icon name="check" /></span><span><span class="gp-num" style="display:block;margin-bottom:8px;">{{ $num($loop->iteration) }}</span><b>{{ $step }}</b></span></div>
            @endforeach
        </div>
    </div>
    {!! $foot() !!}
</section>

{{-- 4 --}}
<section class="gp-slide is-surface">
    {!! $mark() !!}
    <div class="gp-pad">
        <p class="gp-k">{{ $t['scope_k'] }}</p>
        <h2 class="gp-h is-m">{{ $t['scope_title'] }}</h2>
        <div class="gp-grid c3 is-scope">
            @foreach($standard as $plan)
                <div class="gp-card is-tight">
                    <p class="gp-k">{{ $plan->name }}</p>
                    <ul class="gp-list is-dense">
                        @foreach(PlanCatalog::summary($plan, $locale) as $line)<li><span class="tick"><x-icon name="check" /></span><span>{{ $line }}</span></li>@endforeach
                        @if(empty($plan->features[$locale] ?? []))<li><span class="tick"></span><span><b>{{ $t['scope_pending'] }}</b></span></li>@endif
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
    {!! $foot() !!}
</section>

{{-- 5 --}}
<section class="gp-slide">
    {!! $mark() !!}
    <div class="gp-pad is-price">
        <p class="gp-k">{{ $t['compare_k'] }}</p>
        <h2 class="gp-h is-m">{{ $t['compare_title'] }}</h2>
        @php
            // Само това, което се различава: лимитите и услугите, които Start няма.
            $limitRows = $standard->flatMap(fn ($p) => collect(PlanCatalog::limits($p, $locale))->filter(fn ($l) => $l['value'] !== '')->pluck('label'))->unique()->values();
            $common = $standard->first()?->features[$locale] ?? [];
            $extraRows = $standard->flatMap(fn ($p) => $p->features[$locale] ?? [])->unique()->reject(fn ($f) => $standard->every(fn ($p) => in_array($f, $p->features[$locale] ?? [], true)))->values();
        @endphp
        <table class="gp-compare">
            <thead><tr><td></td>@foreach($standard as $plan)<th>{{ $plan->name }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($limitRows as $label)
                    <tr><th>{{ $label }}</th>@foreach($standard as $plan)<td>{{ collect(PlanCatalog::limits($plan, $locale))->firstWhere('label', $label)['value'] ?? $sub['in_offer'] }}</td>@endforeach</tr>
                @endforeach
                @foreach($extraRows as $line)
                    <tr><th>{{ $line }}</th>@foreach($standard as $plan)<td>{{ in_array($line, $plan->features[$locale] ?? [], true) ? $sub['yes'] : $sub['no'] }}</td>@endforeach</tr>
                @endforeach
                <tr><th>{{ $sub['email_row'] }}</th>@foreach($standard as $plan)<td>{{ $plan->email_forwarding ? $sub['yes'] : $sub['no'] }}</td>@endforeach</tr>
            </tbody>
        </table>
        @if($common)<p class="gp-note">{{ $t['compare_all'] }}</p>@endif
    </div>
    {!! $foot() !!}
</section>

{{-- 6 --}}
<section class="gp-slide is-surface">
    {!! $mark() !!}
    <div class="gp-pad">
        <p class="gp-k">{{ $sub['not_included_title'] }}</p>
        <h2 class="gp-h is-m">{{ $t['separate_title'] }}</h2>
        <div class="gp-grid c2" style="margin-top:30px;">
            <div class="gp-card is-tight">
                <p class="gp-k">{{ $sub['not_included_title'] }}</p>
                <ul class="gp-list is-dense">
                    @foreach((array) $sub['not_included'] as $line)<li><span class="gp-num">{{ $num($loop->iteration) }}</span><span>{{ $line }}</span></li>@endforeach
                </ul>
            </div>
            @if(PlanCatalog::showRules())
                <div class="gp-card is-tight" data-deck-rules>
                    <p class="gp-k">{{ $sub['rules_title'] }}@unless(PlanCatalog::RULES_APPROVED) · {{ $sub['rules_draft'] }}@endunless</p>
                    <ul class="gp-list is-dense">
                        @foreach((array) $sub['rules'] as $line)<li><span class="tick"><x-icon name="check" /></span><span>{{ $line }}</span></li>@endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
    {!! $foot() !!}
</section>

{{-- 7 --}}
<section class="gp-slide">
    {!! $mark() !!}
    <div class="gp-pad">
        <p class="gp-k">{{ $t['work_k'] }}</p>
        <h2 class="gp-h is-m">{{ $t['work_title'] }}</h2>
        <div class="gp-grid c2" style="margin-top:30px;">
            @foreach($t['work'] as $slug => $work)
                @php $url = $web . $t['projects_path'] . $slug; @endphp
                <div class="gp-work">
                    <a href="{{ $url }}"><img src="{{ asset((string) config("creatium.case_studies.$slug.image")) }}" alt="{{ $work['name'] }}"></a>
                    <div><h3>{{ $work['name'] }}</h3><p>{{ $work['text'] }}</p><a class="gp-link" href="{{ $url }}">{{ $t['work_button'] }}</a></div>
                </div>
            @endforeach
        </div>
    </div>
    {!! $foot() !!}
</section>

{{-- 8 --}}
<section class="gp-slide is-ink">
    {!! $mark() !!}
    <div class="gp-pad">
        <p class="gp-k">{{ $t['steps_k'] }}</p>
        <h2 class="gp-h is-l">{{ $t['steps_title'] }}</h2>
        <div class="gp-grid c2" style="margin-top:36px;gap:24px;">
            @foreach($t['steps'] as $step)
                <div class="gp-card"><span class="gp-num">{{ $num($loop->iteration) }}</span><h3 style="margin-top:12px;">{{ $step['title'] }}</h3><p>{{ $step['text'] }}</p></div>
            @endforeach
        </div>
    </div>
    {!! $foot() !!}
</section>

{{-- 9 --}}
<section class="gp-slide is-surface">
    {!! $mark() !!}
    <div class="gp-pad is-price">
        <p class="gp-k">{{ $t['price_k'] }}</p>
        <h2 class="gp-h is-m">{{ $t['price_title'] }}</h2>
        <div class="gp-grid c3" style="margin-top:20px;">
            @foreach($standard as $plan)
                <div class="gp-plan {{ $plan->is_recommended ? 'is-hi' : '' }}">
                    @if($plan->is_recommended)<span class="gp-badge">{{ $sub['recommended'] }}</span>@else<span class="gp-badge-gap"></span>@endif
                    <h3>{{ $plan->name }}</h3>
                    <p class="aud">{{ $plan->audience[$locale] ?? '' }}</p>
                    <dl>
                        <dt>{{ $t['monthly'] }}</dt><dd class="big">{{ PlanCatalog::price($plan, $plan->monthly) }}</dd>
                        <dt>{{ strtr($t['term_total'], [':term' => $plan->min_term_months]) }}</dt><dd>{{ PlanCatalog::price($plan, $plan->monthly * $plan->min_term_months) }}</dd>
                        <div class="alt"><dt>{{ $t['or'] }} {{ \Illuminate\Support\Str::lower($t['yearly']) }}</dt><dd>{{ PlanCatalog::price($plan, $plan->yearlyPrice()) }}</dd></div>
                        @if($plan->buyout_price !== null)<div class="alt"><dt>{{ $t['buyout'] }}</dt><dd>{{ PlanCatalog::money($plan->buyout_price) }}</dd></div>@endif
                    </dl>
                </div>
            @endforeach
        </div>
        @if($custom)<p class="gp-note">{{ $custom->name }}, {{ $t['custom'] }}.</p>@endif
    </div>
    {!! $foot() !!}
</section>

{{-- 10 --}}
<section class="gp-slide is-ink">
    {!! $mark() !!}
    <div class="gp-pad">
        <p class="gp-k">{{ $t['demos_k'] }}</p>
        <h2 class="gp-h is-m">{{ $t['demos_title'] }}</h2>
        <div class="gp-grid c3 is-demos">
            @foreach($demos as $demo)
                <a class="gp-demo" href="{{ $web . '/demo/' . $demo['slug'] }}">
                    <span class="gp-tag">{{ $t['demo'] }}</span>
                    <div class="shot">@if(is_file(public_path('images/demos/' . $demo['slug'] . '.webp')))<img src="{{ demo_img($demo['slug']) }}" alt="">@endif</div>
                    <div class="meta"><b>{{ $demo['industry'] }}</b></div>
                </a>
            @endforeach
        </div>
        <p class="gp-note">{{ $t['demos_text'] }}</p>
    </div>
    {!! $foot() !!}
</section>

{{-- 11 --}}
<section class="gp-slide">
    {!! $mark() !!}
    <div class="gp-pad">
        <div style="display:grid;grid-template-columns:7fr 5fr;gap:72px;flex:1;">
            <div>
                <p class="gp-k">{{ $t['buyout_k'] }}</p>
                <h2 class="gp-h is-l">{{ $t['buyout_title'] }}</h2>
                <p class="gp-lead">{{ $t['buyout_text'] }}</p>
            </div>
            <div style="display:flex;flex-direction:column;gap:20px;justify-content:center;">
                <p class="gp-k">{{ $t['team'] }}</p>
                @foreach($team as $member)
                    <div class="gp-person">
                        @if(filled($member['image'] ?? null) && is_file(public_path($member['image'])))<img src="{{ asset($member['image']) }}" alt="">@endif
                        <div><b>{{ $member['name'] }}</b><span>{{ $member['role'] }}</span></div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    {!! $foot() !!}
</section>

{{-- 12 --}}
<section class="gp-slide is-ink">
    {!! $mark() !!}
    <div class="gp-pad is-between">
        <img src="{{ asset('images/logo-g-dark-352.webp') }}" alt="Creatium Lab" class="gp-logo">
        <div style="display:flex;flex-direction:column;">
            <p class="gp-k">{{ $t['contact_k'] }}</p>
            <h2 class="gp-h is-xl" style="font-size:80px;">{{ $t['contact_title'] }}</h2>
            <p class="gp-lead">{{ $t['contact_text'] }}</p>
            <a class="gp-btn" href="{{ $web . $t['contact_path'] }}">{{ $t['contact_button'] }}</a>
        </div>
        <a class="gp-qr" href="{{ $web . $t['contact_path'] }}"><img src="{{ $qr($web . $t['contact_path']) }}" alt="{{ $domain . $t['contact_path'] }}" width="240" height="240"></a>
        <div class="gp-contacts">
            <p><span>{{ $t['site'] }}</span><a href="{{ $web . $t['contact_path'] }}">{{ $domain . $t['contact_path'] }}</a></p>
            <p><span>{{ $t['email'] }}</span><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></p>
            @foreach($contact['phones'] as $phone)
                <p><span>{{ $t['phone'] }}</span><a href="{{ \App\Support\Phone::tel($phone) }}">{{ $phone }}</a></p>
            @endforeach
        </div>
    </div>
</section>

</body>
</html>
