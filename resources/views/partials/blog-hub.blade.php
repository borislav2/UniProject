{{--
    Topic hub on the first page of a blog category: the intro, „Започнете оттук“ (hand picked posts) and a link to the matching service.
    Needs $hub (BlogController::hub()). Cards are h3 under the h2 of the start block. Both designs.
--}}
@if(\App\Support\Design::is('g'))
    <div class="g-prose g-blog-intro g-hub-intro">
        @foreach($hub['intro'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
    </div>
    @if($hub['start']->isNotEmpty())
        <div class="g-hub-start">
            <h2 class="g-h g-sub-h">{{ $hub['start_title'] }}</h2>
            <div class="g-posts">
                @foreach($hub['start'] as $post)
                    @include('g.blog._card', ['heading' => 'h3'])
                @endforeach
            </div>
        </div>
    @endif
    @if($hub['service'])
        <p class="g-hub-service">{{ $hub['service']['text'] }} <a class="g-link" href="{{ $hub['service']['url'] }}">{{ $hub['service']['label'] }}</a></p>
    @endif
@else
    <div class="mb-12 max-w-3xl space-y-4 text-lg leading-relaxed text-gray-600 dark:text-gray-300">
        @foreach($hub['intro'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
    </div>
    @if($hub['start']->isNotEmpty())
        <div class="mb-12">
            <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-brand-950 mb-8 dark:text-white">{{ $hub['start_title'] }}</h2>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($hub['start'] as $post)
                    @include('blog._card', ['heading' => 'h3'])
                @endforeach
            </div>
        </div>
    @endif
    @if($hub['service'])
        <p class="mb-12 max-w-3xl text-gray-600 dark:text-gray-300">{{ $hub['service']['text'] }} <a href="{{ $hub['service']['url'] }}" class="font-semibold text-brand-700 underline dark:text-brand-300">{{ $hub['service']['label'] }}</a></p>
    @endif
@endif
