{{-- „Примерна структура на сайта“ на страница за бранш: `industry_pages.<slug>.site_structure` (SEO фаза 2.1). Страниците с функциите и пътят до запитването.
     Нищо не се показва, ако страницата няма структура. Общо за двата дизайна. --}}
@php
    $st = $page['site_structure'] ?? null;
    $g = \App\Support\Design::is('g');
@endphp
@if($st)
@if($g)
<section class="g-s g-tight">
    <div class="g-wrap">
        <div class="g-sh"><h2 class="g-h">{{ $st['title'] }}</h2><p class="g-lead">{{ $st['intro'] }}</p></div>
        <div class="g-two-cols">
            <div class="g-col">
                <h3 class="g-col-h">{{ $st['pages_title'] }}</h3>
                <ul class="g-rows g-rows-tight">@foreach($st['pages'] as [$name, $text])<li><h3>{{ $name }}</h3><p>{{ $text }}</p></li>@endforeach</ul>
            </div>
            <div class="g-col">
                <h3 class="g-col-h">{{ $st['journey_title'] }}</h3>
                <ol class="g-rows g-rows-tight g-numbered">@foreach($st['journey'] as [$name, $text])<li><span class="g-n g-mono" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span><h3>{{ $name }}</h3><p>{{ $text }}</p></li>@endforeach</ol>
            </div>
        </div>
        <p class="g-mute">{{ $st['note'] }}</p>
    </div>
</section>
@else
<section class="py-16 md:py-20 bg-white dark:bg-ink-950">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $st['title'] }}</h2>
        <p class="mt-3 max-w-2xl leading-relaxed text-gray-600 dark:text-gray-300">{{ $st['intro'] }}</p>
        <div class="mt-8 grid gap-10 lg:grid-cols-2">
            <div>
                <h3 class="text-lg font-bold text-brand-950 dark:text-white">{{ $st['pages_title'] }}</h3>
                <ul class="mt-5 space-y-4">@foreach($st['pages'] as [$name, $text])<li><p class="font-semibold text-brand-950 dark:text-white">{{ $name }}</p><p class="mt-1 leading-relaxed text-gray-600 dark:text-gray-300">{{ $text }}</p></li>@endforeach</ul>
            </div>
            <div>
                <h3 class="text-lg font-bold text-brand-950 dark:text-white">{{ $st['journey_title'] }}</h3>
                <ol class="mt-5 space-y-4">@foreach($st['journey'] as [$name, $text])<li class="flex gap-4"><span class="w-8 h-8 shrink-0 rounded-full border-2 border-brand-600 inline-flex items-center justify-center text-sm font-bold text-brand-600 dark:border-brand-300 dark:text-brand-300">{{ $loop->iteration }}</span><div><p class="font-semibold text-brand-950 dark:text-white">{{ $name }}</p><p class="mt-1 leading-relaxed text-gray-600 dark:text-gray-300">{{ $text }}</p></div></li>@endforeach</ol>
            </div>
        </div>
        <p class="mt-8 text-sm text-gray-500 dark:text-gray-400">{{ $st['note'] }}</p>
    </div>
</section>
@endif
@endif
