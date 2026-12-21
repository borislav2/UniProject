{{-- /proverka-na-sait, what the check really does (SEO фаза 1): the areas, what the score means, the limits, what happens with the data and a link to the own data study.
     All texts are config site_check_page (BG and EN). Shared by both designs; nothing renders when the keys are missing. --}}
@php
    $sc = (array) site('site_check_page');
    $g = \App\Support\Design::is('g');
    $checks = (array) ($sc['checks'] ?? []);
    $scoreText = (array) ($sc['score_text'] ?? []);
    $limits = (array) ($sc['limits'] ?? []);
    $study = \App\Support\Seo\SiteStudy::available();
    $intro = strtr((string) ($sc['checks_intro'] ?? ''), [':pages' => (string) config('creatium.site_check.crawl_limit')]);
@endphp
@if($checks)
@if($g)
<section class="g-s">
    <div class="g-wrap g-narrow">
        <h2 class="g-h g-rows-h">{{ $sc['checks_title'] }}</h2>
        <p class="g-lead">{{ $intro }}</p>
        <ol class="g-rows g-rows-tight g-numbered">
            @foreach($checks as [$title, $text])
                <li><span class="g-n g-mono" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span><h3>{{ $title }}</h3><p>{{ $text }}</p></li>
            @endforeach
        </ol>
        @if(filled($sc['report_note'] ?? null))<p class="g-mute g-cs-sub">{{ $sc['report_note'] }}</p>@endif
    </div>
</section>
<section class="g-s g-tight">
    <div class="g-wrap g-narrow">
        <h2 class="g-h g-rows-h">{{ $sc['score_title'] }}</h2>
        <div class="g-prose">@foreach($scoreText as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div>
        <h2 class="g-h g-rows-h g-cs-sub">{{ $sc['limits_title'] }}</h2>
        <ul class="g-prose g-bullets">@foreach($limits as $item)<li>{{ $item }}</li>@endforeach</ul>
        <h2 class="g-h g-rows-h g-cs-sub">{{ $sc['data_title'] }}</h2>
        <div class="g-prose"><p>{{ $sc['data_text'] }} <a class="g-link" href="{{ lroute('privacy') }}">{{ __('Политика за поверителност') }}</a>.</p>
        @if($study)<p><a class="g-link" href="{{ lroute('website-study') }}">{{ $sc['study_text'] }}<x-icon name="arrow-right" class="g-ar" /></a></p>@endif</div>
    </div>
</section>
@else
<section class="py-16 md:py-20 bg-white dark:bg-ink-950">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $sc['checks_title'] }}</h2>
        <p class="mt-3 leading-relaxed text-gray-600 dark:text-gray-300">{{ $intro }}</p>
        <ol class="mt-6 space-y-5">@foreach($checks as [$title, $text])<li><h3 class="font-semibold text-brand-950 dark:text-white">{{ $title }}</h3><p class="mt-1 leading-relaxed text-gray-600 dark:text-gray-300">{{ $text }}</p></li>@endforeach</ol>
        @if(filled($sc['report_note'] ?? null))<p class="mt-6 text-sm text-gray-500 dark:text-gray-400">{{ $sc['report_note'] }}</p>@endif
        <h2 class="mt-12 text-2xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $sc['score_title'] }}</h2>
        <div class="mt-4 space-y-3 leading-relaxed text-gray-600 dark:text-gray-300">@foreach($scoreText as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div>
        <h2 class="mt-12 text-2xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $sc['limits_title'] }}</h2>
        <ul class="mt-4 list-disc space-y-2 pl-5 text-gray-600 dark:text-gray-300">@foreach($limits as $item)<li>{{ $item }}</li>@endforeach</ul>
        <h2 class="mt-12 text-2xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $sc['data_title'] }}</h2>
        <p class="mt-4 leading-relaxed text-gray-600 dark:text-gray-300">{{ $sc['data_text'] }} <a class="font-semibold text-brand-700 hover:text-brand-900 dark:text-brand-300" href="{{ lroute('privacy') }}">{{ __('Политика за поверителност') }}</a>.</p>
        @if($study)<p class="mt-3"><a class="font-semibold text-brand-700 hover:text-brand-900 dark:text-brand-300" href="{{ lroute('website-study') }}">{{ $sc['study_text'] }}</a></p>@endif
    </div>
</section>
@endif
@endif
