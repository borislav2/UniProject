{{-- The six services as a two column hairline list under the hero --}}
@if($parts->isNotEmpty())
<section class="g-s g-svc-home" aria-label="{{ __('Услуги') }}">
    <div class="g-wrap">
        <nav class="g-parts">
            @foreach($parts as $part)
                <a href="{{ $part['href'] }}"><b>{{ $part['label'] }}</b>@if(filled($part['text']))<small>{{ $part['text'] }}</small>@endif</a>
            @endforeach
        </nav>
    </div>
</section>
@endif

