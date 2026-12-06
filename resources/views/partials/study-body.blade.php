{{-- Числата на /izsledvane-na-saitove: $study (App\Support\Seo\SiteStudy::get()), $text (site('site_study')), $date, $g = дизайн G. Без имена и адреси на сайтове. --}}
@php
    $areaLabels = collect(\App\Support\SiteCheck\IssueCatalog::AREAS)->mapWithKeys(fn ($a) => [$a => \App\Support\SiteCheck\IssueCatalog::areaLabel($a)]);
    $bar = fn (int $v) => '<span class="' . ($g ? 'g-meter' : 'block h-2 rounded-full bg-gray-200 dark:bg-white/10 overflow-hidden') . '" aria-hidden="true"><span class="' . ($g ? '' : 'block h-full rounded-full bg-brand-600') . '" style="display:block;height:100%;width:' . max(0, min(100, $v)) . '%;' . ($g ? 'background:var(--g-ink)' : '') . '"></span></span>';
    $h2 = $g ? '' : 'text-2xl font-bold text-gray-900 dark:text-white';
    $muted = $g ? 'g-mute' : 'text-gray-600 dark:text-gray-400';
    $row = $g ? 'g-study-row' : 'grid gap-1 py-3 border-b border-gray-200 dark:border-white/10';
@endphp
<div class="{{ $g ? 'g-prose g-study' : 'space-y-10 text-gray-700 dark:text-gray-300 leading-relaxed' }}">
    <div class="{{ $g ? 'g-study-stats' : 'grid grid-cols-1 sm:grid-cols-3 gap-4' }}">
        @foreach([[$study['sites'], $text['stat_sites'] ?? ''], [$study['average'], $text['stat_average'] ?? ''], [$date, $text['stat_updated'] ?? '']] as [$value, $label])
            <p class="{{ $g ? 'g-study-stat' : 'rounded-xl border border-gray-200 dark:border-white/10 p-4' }}"><strong class="{{ $g ? '' : 'block text-3xl font-bold text-gray-900 dark:text-white' }}">{{ $value }}</strong> <span class="{{ $muted }}">{{ $label }}</span></p>
        @endforeach
    </div>

    <section aria-labelledby="study-top">
        <h2 id="study-top" class="{{ $h2 }}">{{ $text['top_title'] ?? '' }}</h2>
        <p class="{{ $muted }}">{{ $text['top_text'] ?? '' }}</p>
        <ol class="{{ $g ? 'g-study-list' : 'mt-4 list-none p-0' }}">
            @foreach($study['top'] as $item)
                <li class="{{ $row }}">
                    <span class="font-medium">{{ \App\Support\Seo\SiteStudy::issueTitle($item['key']) }}</span>
                    <span class="{{ $muted }}">{{ strtr($text['share_of'] ?? '', [':share' => $item['share']]) }}</span>
                    {!! $bar($item['share']) !!}
                </li>
            @endforeach
        </ol>
    </section>

    <section aria-labelledby="study-areas">
        <h2 id="study-areas" class="{{ $h2 }}">{{ $text['areas_title'] ?? '' }}</h2>
        <p class="{{ $muted }}">{{ $text['areas_text'] ?? '' }}</p>
        <ul class="{{ $g ? 'g-study-list' : 'mt-4 list-none p-0' }}">
            @foreach($study['areas'] as $area => $score)
                <li class="{{ $row }}">
                    <span class="font-medium">{{ $areaLabels[$area] ?? $area }}</span>
                    <span class="{{ $muted }}">{{ $score }} / 100</span>
                    {!! $bar($score) !!}
                </li>
            @endforeach
        </ul>
    </section>

    @if(! empty($study['industries']))
        <section aria-labelledby="study-industry">
            <h2 id="study-industry" class="{{ $h2 }}">{{ $text['industry_title'] ?? '' }}</h2>
            <p class="{{ $muted }}">{{ strtr($text['industry_text'] ?? '', [':min' => \App\Support\Seo\SiteStudy::MIN_INDUSTRY]) }}</p>
            @foreach($study['industries'] as $industry)
                <h3 class="{{ $g ? '' : 'mt-6 text-lg font-semibold text-gray-900 dark:text-white' }}">{{ __(\App\Support\Outreach\BusinessSearch::CATEGORIES[$industry['key']]['label'] ?? $industry['key']) }} <span class="{{ $muted }}">({{ strtr($text['industry_sites'] ?? '', [':n' => $industry['sites']]) }})</span></h3>
                <ul class="{{ $g ? 'g-study-list' : 'list-none p-0' }}">
                    @foreach($industry['top'] as $item)
                        <li class="{{ $row }}">
                            <span class="font-medium">{{ \App\Support\Seo\SiteStudy::issueTitle($item['key']) }}</span>
                            <span class="{{ $muted }}">{{ strtr($text['share_of'] ?? '', [':share' => $item['share']]) }}</span>
                            {!! $bar($item['share']) !!}
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </section>
    @endif

    <section aria-labelledby="study-method">
        <h2 id="study-method" class="{{ $h2 }}">{{ $text['method_title'] ?? '' }}</h2>
        <ul class="{{ $g ? '' : 'mt-3 list-disc pl-6 space-y-2' }}">
            @foreach((array) ($text['method'] ?? []) as $line)
                <li>{{ strtr($line, [':date' => $date]) }}</li>
            @endforeach
        </ul>
    </section>

    <section aria-labelledby="study-cta">
        <h2 id="study-cta" class="{{ $h2 }}">{{ $text['cta_title'] ?? '' }}</h2>
        <p>{{ $text['cta_text'] ?? '' }}</p>
        <p><a class="{{ $g ? 'g-btn' : 'inline-flex items-center rounded-xl bg-brand-950 px-5 py-3 font-semibold text-white hover:bg-brand-800' }}" href="{{ lroute('site-check') }}">{{ $text['cta_button'] ?? '' }}</a></p>
    </section>
</div>
