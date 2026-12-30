{{-- The way back on every inner page of design G (owners, 30.12.2026): a service to the services, a project or an industry to the projects, a post to the blog, the rest to the home. A real link, so it works from Google too. --}}
@php
    $backRoute = \Illuminate\Support\Str::after((string) \Illuminate\Support\Facades\Route::currentRouteName(), 'en.');
    [$backTo, $backLabel] = match ($backRoute) {
        'services.show' => ['services', __('Назад към услугите')],
        'case-study', 'industry' => ['portfolio', __('Назад към проектите')],
        'blog.show', 'blog.category' => ['blog.index', __('Назад към блога')],
        'services', 'packages', 'portfolio', 'site-check', 'website-study', 'about', 'faq', 'contact', 'privacy', 'terms', 'cookies', 'blog.index' => ['home', __('Назад към началото')],
        default => [null, null],
    };
@endphp
@if($backTo)<nav class="g-back" aria-label="{{ __('Назад') }}"><div class="g-wrap"><a href="{{ lroute($backTo) }}"><x-icon name="arrow-right" />{{ $backLabel }}</a></div></nav>@endif
