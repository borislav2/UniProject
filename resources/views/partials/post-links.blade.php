{{--
    A short row of article links under a post, a service, an industry page, /paketi or /proverka-na-sait (internal link weaving).
    Needs $posts (Post collection, nothing is rendered when empty) and $title; $moreUrl and $moreLabel add a link to the blog hub.
    The title is the h2, the cards are h3, so the heading order stays valid. Both designs.
--}}
@if($posts->isNotEmpty())
    @if(\App\Support\Design::is('g'))
        <section class="g-s g-tight g-related">
            <div class="g-wrap">
                <div class="g-sh"><h2 class="g-h g-sub-h">{{ $title }}</h2></div>
                <div class="g-posts">
                    @foreach($posts as $post)
                        @include('g.blog._card', ['heading' => 'h3'])
                    @endforeach
                </div>
                @if(! empty($moreUrl))
                    <p class="g-related-more"><a class="g-link" href="{{ $moreUrl }}">{{ $moreLabel }}</a></p>
                @endif
            </div>
        </section>
    @else
        <section class="py-16 md:py-20 bg-brand-50/60 dark:bg-ink-900">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 mb-10 dark:text-white">{{ $title }}</h2>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                    @foreach($posts as $post)
                        @include('blog._card', ['heading' => 'h3'])
                    @endforeach
                </div>
                @if(! empty($moreUrl))
                    <p class="mt-8"><a href="{{ $moreUrl }}" class="inline-flex items-center gap-2 font-semibold text-brand-700 hover:text-brand-900 dark:text-brand-300 dark:hover:text-white">{{ $moreLabel }} <x-icon name="arrow-right" class="text-xs" /></a></p>
                @endif
            </div>
        </section>
    @endif
@endif
