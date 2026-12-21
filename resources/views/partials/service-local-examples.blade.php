{{-- Местни примери на страница за услуга: `service_pages.<key>.local_examples` (SEO фаза 2.1). `{link}` в текста става връзка към страницата за бранша
     (`industry` + `link_text`); те са само на български, затова на английски текстът е без връзки. Общо за двата дизайна. --}}
@php
    $ex = $page['local_examples'] ?? null;
    $g = \App\Support\Design::is('g');
    $render = function (array $item) use ($g) {
        $text = e($item['text']);
        if (! empty($item['industry']) && app()->getLocale() === 'bg' && config('creatium.industry_pages.'.$item['industry'])) {
            $class = $g ? 'g-link' : 'font-semibold text-brand-700 underline underline-offset-2 hover:text-brand-900 dark:text-brand-300 dark:hover:text-white';
            $text = str_replace('{link}', '<a class="'.$class.'" href="'.e(route('industry', $item['industry'])).'">'.e($item['link_text']).'</a>', $text);
        }
        return $text;
    };
@endphp
@if($ex)
@if($g)
<section class="g-s g-tight g-svc-sec" aria-labelledby="local-examples">
    <div class="g-wrap">
        <div class="g-sh"><h2 class="g-h" id="local-examples">{{ $ex['title'] }}</h2><p class="g-lead">{{ $ex['intro'] }}</p></div>
        <ul class="g-rows g-rows-tight">@foreach($ex['items'] as $item)<li><h3>{{ $item['title'] }}</h3><p>{!! $render($item) !!}</p></li>@endforeach</ul>
    </div>
</section>
@else
<section class="py-16 md:py-20 bg-white dark:bg-ink-950" aria-labelledby="local-examples">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 id="local-examples" class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 dark:text-white">{{ $ex['title'] }}</h2>
        <p class="mt-3 leading-relaxed text-gray-600 dark:text-gray-300">{{ $ex['intro'] }}</p>
        <ul class="mt-8 grid gap-6 sm:grid-cols-2">@foreach($ex['items'] as $item)<li><h3 class="font-semibold text-brand-950 dark:text-white">{{ $item['title'] }}</h3><p class="mt-1 leading-relaxed text-gray-600 dark:text-gray-300">{!! $render($item) !!}</p></li>@endforeach</ul>
    </div>
</section>
@endif
@endif
