{{-- „Прочетете още“: the three latest posts of the related blog category and a link to its hub. Needs $blogCategory (Bulgarian slug); nothing when there are no posts. --}}
@php($readMore = \App\Support\Seo\InternalLinks::readMore($blogCategory ?? null))
@if($readMore)
    @include('partials.post-links', [
        'posts' => $readMore['posts'],
        'title' => __('Прочетете още'),
        'moreUrl' => $readMore['url'],
        'moreLabel' => __('Всички статии от „:category“', ['category' => $readMore['name']]),
    ])
@endif
