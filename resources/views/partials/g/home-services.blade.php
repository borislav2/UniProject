{{-- The six services under the hero, each with its Kreo scene (owners, 30.12.2026) --}}
@if($parts->isNotEmpty())
<section class="g-s g-svc-home" aria-label="{{ __('Услуги') }}">
    <div class="g-wrap">
        <nav class="g-parts">
            @foreach($parts as $part)
                <a href="{{ $part['href'] }}"><span class="g-part-i" aria-hidden="true">@include('partials.g.kreo-still', ['base' => $part['still'], 'wide' => 720, 'height' => 540, 'sizes' => '(min-width: 1000px) 400px, (min-width: 640px) 46vw, 92vw', 'alt' => __('Роботът Крео показва услугата') . ' ' . $part['label']])</span><span class="g-part-t"><b>{{ $part['label'] }}</b>@if(filled($part['text']))<small>{{ $part['text'] }}</small>@endif</span></a>
            @endforeach
        </nav>
    </div>
</section>
@endif

