{{-- The street of „За нас“ (30.12.2026): one shop per service (service_pages), the lights come on one after another (CSS only, .g-st in g-pages.css). Each shop is a link. --}}
@php
    // top of the wall, roof, upper windows; repeats when there are more services
    $houses = [
        [96, 'M2 98 100 36 198 98Z', []],
        [84, 'M4 86V66H196V86Z', []],
        [46, 'M4 48 28 14H172L196 48Z', [44, 122]],
        [92, 'M4 94V60L70 40V60L134 40V60L196 40V94Z', []],
        [52, 'M2 54 100 6 198 54Z', [83]],
        [84, 'M4 86V66H196V86Z', []],
        [46, 'M4 48V30H196V48Z', [44, 122]],
        [96, 'M2 98 100 36 198 98Z', []],
    ];
@endphp
<ul class="g-st">
    @foreach(site('service_pages') as $key => $service)
        @php [$top, $roof, $upper] = $houses[$loop->index % count($houses)]; $icon = \App\Support\Icons::get($service['icon'] ?? ''); @endphp
        <li style="--n: {{ $loop->index }}">
            <a href="{{ \App\Http\Controllers\PageController::serviceUrl($key) }}">
                <svg viewBox="0 0 200 244" aria-hidden="true" focusable="false">
                    <path class="st-wall" d="M10 {{ $top }}H190V242H10Z"/><path class="st-roof" d="{{ $roof }}"/>
                    @foreach($upper as $x)<path class="st-win" d="M{{ $x }} 78h34v36h-34z"/>@endforeach
                    <path class="st-win" d="M24 156H126V224H24Z"/>
                    @if($icon)<svg class="st-icon" x="53" y="168" width="44" height="44" viewBox="0 0 {{ $icon[0] }} {{ $icon[1] }}"><path d="{{ $icon[2] }}"/></svg>@endif
                    <path class="st-roof" d="M138 156H178V242H138Z"/><path class="st-win" d="M145 163H171V202H145Z"/>
                    <path class="st-awn" d="M18 130H126L132 148a9 9 0 0 1-19 0 9.5 9.5 0 0 1-19 0 9.5 9.5 0 0 1-19 0 9.5 9.5 0 0 1-19 0 9.5 9.5 0 0 1-19 0 9.5 9.5 0 0 1-19 0Z"/>
                    <circle class="st-halo" cx="158" cy="142" r="15"/><circle class="st-lamp" cx="158" cy="142" r="4.5"/>
                </svg>
                <span>{{ $service['menu'] }}</span>
            </a>
        </li>
    @endforeach
</ul>
