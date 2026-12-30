{{-- A Kreo still as the first visual of a service page. The theme class picks the light or the dark file; the light one loads at once (first screen).
     $base = file name in public/images/kreo without size and theme, $wide / $narrow / $height = its real sizes, $label = the alt text. --}}
@php
    $url = fn (int $w, string $theme = '') => asset("images/kreo/$base-$w$theme.webp") . '?v=' . (@filemtime(public_path("images/kreo/$base-$w$theme.webp")) ?: 1);
@endphp
<figure class="g-bv g-bv-still"><img class="g-kreo-light" src="{{ $url($wide) }}" srcset="{{ $url($narrow) }} {{ $narrow }}w, {{ $url($wide) }} {{ $wide }}w" sizes="(min-width: 960px) 560px, calc(100vw - 32px)" alt="{{ $label }}" width="{{ $wide }}" height="{{ $height }}" fetchpriority="high" decoding="async"><img class="g-kreo-dark" src="{{ $url($wide, '-dark') }}" srcset="{{ $url($narrow, '-dark') }} {{ $narrow }}w, {{ $url($wide, '-dark') }} {{ $wide }}w" sizes="(min-width: 960px) 560px, calc(100vw - 32px)" alt="{{ $label }}" width="{{ $wide }}" height="{{ $height }}" loading="lazy" decoding="async"></figure>
