{{-- A real project as the main example of an industry page (SEO фаза 1): `industry_pages.<slug>.real_project` (+ `audiences`). Nothing renders when the page has none.
     Needs $page. Shared by both designs; the demo site of the industry stays as an extra example in the page's first section. --}}
@php
    $real = $page['real_project'] ?? null;
    $study = $real ? \App\Support\CaseStudies::find($real['case'], 'bg') : null;
    $studyProject = $study ? \App\Support\CaseStudies::project($study) : null;
    $studyShots = $studyProject ? \App\Support\ProjectShots::for($studyProject) : null;
    $realImage = $studyShots['desktop']['src'] ?? ($study && is_file(public_path($study['image'])) ? asset($study['image']) : null);
    $audiences = (array) ($page['audiences'] ?? []);
    $g = \App\Support\Design::is('g');
@endphp
@if($real && $study)
@if($g)
<section class="g-s g-tight">
    <div class="g-wrap g-sys g-ind">
        <div class="g-sh">
            @if($realImage)
            <a href="{{ \App\Support\CaseStudies::url($real['case']) }}" class="g-frame-link"><div class="g-frame"><img src="{{ $realImage }}" alt="{{ __('Началната страница на :host', ['host' => \App\Support\CaseStudies::host($study['url'])]) }}" width="960" height="600" loading="lazy" decoding="async"></div></a>
            @endif
            <p class="g-case-links"><a class="g-link" href="{{ \App\Support\CaseStudies::url($real['case']) }}">{{ $real['case_link'] }}<x-icon name="arrow-right" class="g-ar" /></a></p>
        </div>
        <div>
            <h2 class="g-h g-rows-h">{{ $real['title'] }}</h2>
            <div class="g-prose"><p>{{ $real['text'] }}</p></div>
            <h3 class="g-col-h" style="margin-top:28px">{{ $real['form_title'] }}</h3>
            <div class="g-prose"><p>{{ $real['form_text'] }}</p></div>
        </div>
    </div>
</section>
@if($audiences)
<section class="g-s g-tight">
    <div class="g-wrap">
        <div class="g-sh"><h2 class="g-h">{{ $page['audiences_title'] }}</h2></div>
        <ol class="g-rows g-rows-tight">@foreach($audiences as [$title, $text])<li><h3>{{ $title }}</h3><p>{{ $text }}</p></li>@endforeach</ol>
    </div>
</section>
@endif
@else
<section class="py-16 md:py-20 bg-brand-50/60 dark:bg-ink-900">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-10 lg:grid-cols-2 lg:items-center">
        @if($realImage)
        <a href="{{ \App\Support\CaseStudies::url($real['case']) }}" class="block overflow-hidden rounded-3xl border border-gray-200 bg-gray-100 shadow-xl shadow-brand-900/10 dark:border-white/10 dark:bg-white/5"><img src="{{ $realImage }}" alt="{{ __('Началната страница на :host', ['host' => \App\Support\CaseStudies::host($study['url'])]) }}" width="960" height="600" loading="lazy" class="aspect-[8/5] w-full object-cover object-top"></a>
        @endif
        <div>
            <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $real['title'] }}</h2>
            <p class="mt-4 leading-relaxed text-gray-600 dark:text-gray-300">{{ $real['text'] }}</p>
            <h3 class="mt-6 text-lg font-bold text-brand-950 dark:text-white">{{ $real['form_title'] }}</h3>
            <p class="mt-2 leading-relaxed text-gray-600 dark:text-gray-300">{{ $real['form_text'] }}</p>
            <a href="{{ \App\Support\CaseStudies::url($real['case']) }}" class="mt-5 inline-flex items-center gap-2 font-semibold text-brand-700 hover:text-brand-900 dark:text-brand-300 dark:hover:text-white">{{ $real['case_link'] }} <x-icon name="arrow-right" class="text-xs" /></a>
        </div>
    </div>
</section>
@if($audiences)
<section class="py-16 md:py-20 bg-white dark:bg-ink-950">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $page['audiences_title'] }}</h2>
        <ul class="mt-6 space-y-5">@foreach($audiences as [$title, $text])<li><h3 class="font-semibold text-brand-950 dark:text-white">{{ $title }}</h3><p class="mt-1 leading-relaxed text-gray-600 dark:text-gray-300">{{ $text }}</p></li>@endforeach</ul>
    </div>
</section>
@endif
@endif
@endif
