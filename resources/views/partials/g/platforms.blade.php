{{--
    „Работим с водещите платформи“ (18.11.2026): an endless strip of platform names (creatium.platforms, each with its one colour sign from App\Support\BrandIcons) on the G service pages and /uslugi.
    The list is written twice for the loop, the second copy is aria-hidden. It never pauses (owners, 30.12.2026); under reduced motion it does not move and the list wraps.
--}}
@php($platforms = array_values(array_filter((array) config('creatium.platforms'))))
@if($platforms)
<section class="g-plat" aria-labelledby="g-plat-h" data-g-plat>
    <div class="g-wrap g-plat-top">
        <p class="g-mono g-mute g-plat-h" id="g-plat-h">{{ __('Работим с водещите платформи') }}</p>
    </div>
    <div class="g-plat-view">
        <ul class="g-plat-track">
            @foreach($platforms as $platform)<li>{!! \App\Support\BrandIcons::svg($platform) !!}<span>{{ $platform }}</span></li>@endforeach
            @foreach($platforms as $platform)<li aria-hidden="true">{!! \App\Support\BrandIcons::svg($platform) !!}<span>{{ $platform }}</span></li>@endforeach
        </ul>
    </div>
</section>
@endif
