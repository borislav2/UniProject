{{-- The approach and the main directions under the hero, each with its Kreo scene (final copy, 02.01.2027) --}}
@if($parts->isNotEmpty())
<section class="g-s g-svc-home" aria-label="{{ __('Услуги') }}">
    <div class="g-wrap">
        @if(filled($trust['g_approach_title'] ?? null))
        <div class="g-sh g-sh-split">
            <h2 class="g-h">{{ $trust['g_approach_title'] }}</h2>
            <div class="g-sh-text g-wide g-paras">@foreach((array) ($trust['g_approach'] ?? []) as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div>
        </div>
        @endif
        <nav class="g-parts">
            @foreach($parts as $part)
                <a href="{{ $part['href'] }}"><span class="g-part-i" aria-hidden="true">@include('partials.g.kreo-still', ['base' => $part['still'], 'wide' => 720, 'height' => 540, 'sizes' => '(min-width: 1200px) 580px, (min-width: 640px) 46vw, 92vw', 'alt' => __('Роботът Крео показва услугата') . ' ' . $part['label']])</span><span class="g-part-t"><b>{{ $part['label'] }}</b>@if(filled($part['text']))<small>{{ $part['text'] }}</small>@endif</span></a>
            @endforeach
        </nav>
    </div>
</section>
@endif

