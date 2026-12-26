{{-- Website service, visuals of the brief. $slot = hero (phone and desktop with floating badges). $v = g_vis[$slot], $page = the service page. --}}
@switch($slot)
    @case('hero')
        <figure class="g-bv g-bv-web">
            <figcaption class="g-sr">{{ $v['label'] }}</figcaption>
            @include('partials.g.service-visual', ['key' => 'website'])
            <ul class="g-bv-chips">
                @foreach((array) $v['badges'] as $badge)<li class="c{{ $loop->iteration }}">{{ $badge }}</li>@endforeach
            </ul>
        </figure>
        @break
@endswitch
