{{-- Numbered page links under a paginated list (blog, categories). $posts = paginator, $design = 'g' or 'current'. Linking every page keeps all posts within three clicks of the home page. --}}
@php
    $pnClass = ($design ?? 'current') === 'g' ? 'g-pages' : 'flex flex-wrap items-center justify-center gap-2 order-last basis-full sm:order-none sm:basis-auto';
    $pnLink = ($design ?? 'current') === 'g' ? 'g-page' : 'inline-flex h-10 min-w-10 items-center justify-center rounded-lg border border-gray-200 px-2 text-sm font-semibold text-brand-950 hover:border-brand-300 dark:border-white/15 dark:text-white';
    $pnNow = ($design ?? 'current') === 'g' ? 'g-page is-now' : 'inline-flex h-10 min-w-10 items-center justify-center rounded-lg bg-brand-950 px-2 text-sm font-semibold text-white dark:bg-white dark:text-brand-950';
@endphp
<span class="{{ $pnClass }}">
    @foreach(page_numbers($posts->currentPage(), $posts->lastPage()) as $n)
        @if($n === $posts->currentPage())
            <span class="{{ $pnNow }}" aria-current="page"><span class="{{ ($design ?? 'current') === 'g' ? 'g-sr' : 'sr-only' }}">{{ __('Страница') }} </span>{{ $n }}</span>
        @else
            <a class="{{ $pnLink }}" href="{{ page_url($posts, $n) }}" aria-label="{{ __('Страница') }} {{ $n }}">{{ $n }}</a>
        @endif
    @endforeach
</span>
