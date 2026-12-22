{{-- One contextual sentence to an article about prices. $slug is the Bulgarian slug; nothing when the article is not visible in this language. --}}
@php
    $priceLocale = app()->getLocale() === 'en' ? 'en' : 'bg';
    $pricePost = \App\Models\Post::visible($priceLocale)->where('slug->bg', $slug)->first();
@endphp
@if($pricePost)
    <p class="{{ $class ?? 'g-sub-foot' }}" data-price-article><a href="{{ lroute('blog.show', ['slug' => $pricePost->tr('slug', $priceLocale)]) }}">{{ $text }}</a></p>
@endif
