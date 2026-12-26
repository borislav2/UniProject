{{-- A Kreo still as the first visual of a service page. The head is dark in both themes, so only the -dark files are used, and they load at once (first screen).
     $base = file name in public/images/kreo without size and theme, $wide / $narrow / $height = its real sizes, $label = the alt text. --}}
@php
    $url = fn (int $w) => asset("images/kreo/$base-$w-dark.webp") . '?v=' . (@filemtime(public_path("images/kreo/$base-$w-dark.webp")) ?: 1);
@endphp
<figure class="g-bv g-bv-still"><img src="{{ $url($wide) }}" srcset="{{ $url($narrow) }} {{ $narrow }}w, {{ $url($wide) }} {{ $wide }}w" sizes="(min-width: 960px) 560px, calc(100vw - 32px)" alt="{{ $label }}" width="{{ $wide }}" height="{{ $height }}" fetchpriority="high" decoding="async"></figure>
