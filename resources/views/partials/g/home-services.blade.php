{{-- The six services as a two column hairline list under the hero --}}
@if($parts->isNotEmpty())
<section class="g-s g-svc-home" aria-label="{{ __('Услуги') }}">
    <div class="g-wrap">
        <nav class="g-parts">
            @foreach($parts as $part)
                <a href="{{ $part['href'] }}"><span class="g-part-i" aria-hidden="true"><x-icon :name="$part['icon']" /></span><span class="g-part-t"><b>{{ $part['label'] }}</b>@if(filled($part['text']))<small>{{ $part['text'] }}</small>@endif</span></a>
            @endforeach
        </nav>
    </div>
</section>
@endif

