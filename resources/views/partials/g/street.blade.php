{{-- The street of „За нас“ (30.12.2026): a different building per service, drawn to show what happens inside (CSS only, .g-st in g-pages.css). Each building is a link.
     Classes: w wall, d shade of the wall, r roof and dark parts, l lit window, o accent, p white. The wall colour comes from --w. --}}
@php
    // service key => [wall colour, drawing in 200 x 244, the ground is at 242]
    $houses = [
        // a robot: antenna, eyes, a mouth for a door
        'ai_agents' => ['#DDE4EB', '<path class="r" d="M97 30h6v28h-6z"/><circle class="o" cx="100" cy="24" r="10"/><path class="d" d="M8 104h16v52H8zM176 104h16v52h-16z"/><rect class="w" x="24" y="56" width="152" height="186" rx="26"/><rect class="r" x="42" y="78" width="116" height="66" rx="18"/><path class="s" d="M62 116q10-18 20 0M118 116q10-18 20 0"/><path class="r" d="M74 178h52v64H74z"/><path class="l" d="M80 184h18v58H80zM102 184h18v58h-18z"/><circle class="o" cx="44" cy="196" r="5"/><circle class="o" cx="156" cy="196" r="5"/>'],
        // a shopping bag with a shop window
        'shopping' => ['#F4A78D', '<path class="h" d="M66 96V62a34 34 0 0 1 68 0v34"/><path class="w" d="M26 92h148l12 150H14z"/><path class="p" d="M36 132h128v18a10.700 10.700 0 0 1-21.300 0 10.700 10.700 0 0 1-21.300 0 10.700 10.700 0 0 1-21.400 0 10.700 10.700 0 0 1-21.300 0 10.700 10.700 0 0 1-21.300 0 10.700 10.700 0 0 1-21.400 0z"/><path class="l" d="M36 170h72v50H36z"/><path class="r" d="M122 170h38v72h-38z"/><path class="l" d="M128 176h26v34h-26z"/><path class="o" d="M46 200h20v20H46z"/><path class="r" d="M74 190h24v30H74z"/>'],
        // a workshop: saw-tooth roof, chimney with smoke, a big gear
        'software' => ['#C9CED6', '<path class="r" d="M150 40h22v80h-22z"/><circle class="p" cx="164" cy="24" r="9"/><circle class="p" cx="180" cy="12" r="6"/><path class="r" d="M8 128 56 88v40l48-40v40l48-40v40h40v12H8z"/><path class="w" d="M12 134h176v108H12z"/><circle class="g" cx="66" cy="188" r="30"/><circle class="o" cx="66" cy="188" r="26"/><circle class="w" cx="66" cy="188" r="10"/><path class="r" d="M116 164h58v78h-58z"/><path class="l" d="M122 170h46v12h-46zM122 188h46v12h-46zM122 206h46v12h-46z"/>'],
        // a browser window still being built, with a crane
        'website' => ['#FFFFFF', '<path class="r" d="M156 20h8v222h-8zM60 28h124v8H60zM160 8l24 20h-48z"/><path class="t" d="M76 36v36"/><path class="o" d="M58 70h36v22H58z"/><path class="b" d="M12 108h136v134H12z"/><path class="r" d="M12 108h136v22H12z"/><circle class="o" cx="24" cy="119" r="4"/><circle class="p" cx="37" cy="119" r="4"/><circle class="p" cx="50" cy="119" r="4"/><path class="l" d="M26 144h108v34H26z"/><path class="d" d="M26 190h46v8H26zM26 204h34v8H26z"/><path class="r" d="M92 190h42v52H92z"/><path class="l" d="M98 196h30v46H98z"/>'],
        // a lighthouse with its beam
        'seo' => ['#F7F3EE', '<path class="beam" d="M112 52 200 18v72zM88 52 0 18v72z"/><path class="r" d="M100 8 130 36H70z"/><path class="l" d="M78 36h44v32H78z"/><path class="r" d="M66 68h68v8H66z"/><path class="b" d="M74 76h52l18 166H56z"/><path class="o" d="M71 104h58l4 32H67zM64 168h72l4 32H60z"/><path class="r" d="M86 206h28v36H86z"/><path class="l" d="M93 144h14v18H93z"/>'],
        // a house under a map pin with a row of stars
        'google' => ['#F0C9A4', '<path class="o" d="M100 4a34 34 0 0 1 34 34c0 24-34 56-34 56S66 62 66 38a34 34 0 0 1 34-34z"/><circle class="p" cx="100" cy="38" r="13"/><path class="r" d="M10 128 44 92h112l34 36z"/><path class="w" d="M20 128h160v114H20z"/><path class="r" d="M34 138h132v24H34z"/><path class="star" d="M50 142l2.500 5.500 6 .6-4.500 4 1.300 6-5.300-3.100-5.300 3.100 1.300-6-4.500-4 6-.6zM75 142l2.500 5.500 6 .6-4.500 4 1.300 6-5.300-3.100-5.300 3.100 1.300-6-4.500-4 6-.6zM100 142l2.500 5.500 6 .6-4.500 4 1.300 6-5.300-3.100-5.300 3.100 1.300-6-4.500-4 6-.6zM125 142l2.500 5.500 6 .6-4.500 4 1.300 6-5.300-3.100-5.300 3.100 1.300-6-4.500-4 6-.6zM150 142l2.500 5.500 6 .6-4.500 4 1.300 6-5.300-3.100-5.300 3.100 1.300-6-4.500-4 6-.6z"/><path class="l" d="M34 176h40v40H34zM126 176h40v40h-40z"/><path class="r" d="M84 182h32v60H84z"/>'],
        // a post office: an envelope for a facade, a letter box in front
        'email' => ['#E9E2D6', '<path class="r" d="M50 14h6v66h-6z"/><path class="o" d="M56 16h44l-10 13 10 13H56z"/><path class="b" d="M20 78h160v164H20z"/><path class="d" d="M20 78h160l-80 66z"/><path class="t" d="M20 78l80 66 80-66"/><circle class="o" cx="100" cy="140" r="13"/><path class="l" d="M36 168h30v44H36z"/><path class="r" d="M82 176h36v66H82z"/><path class="r" d="M150 212h8v30h-8z"/><path class="o" d="M134 196a20 20 0 0 1 40 0v20h-40z"/><path class="r" d="M142 198h24v4h-24z"/>'],
        // a guard tower: battlements, a shield, a clock that never stops
        'support' => ['#A9B4C0', '<path class="r" d="M97 4h5v44h-5z"/><path class="o" d="M102 6h30l-8 9 8 9h-30z"/><path class="w" d="M42 48h22v14h16V48h40v14h16V48h22v42H42zM54 90h92v152H54z"/><path class="d" d="M42 82h116v8H42z"/><circle class="p" cx="100" cy="118" r="20"/><path class="t" d="M100 106v12l9 6"/><path class="o" d="M100 150l24 8v16c0 16-11 26-24 32-13-6-24-16-24-32v-16z"/><path class="c" d="M89 176l8 8 15-16"/><path class="w" d="M8 170h46v72H8zM146 170h46v72h-46z"/><path class="r" d="M4 162h54v10H4zM142 162h54v10h-54z"/><path class="l" d="M20 186h22v28H20zM158 186h22v28h-22z"/><path class="r" d="M84 214h32v28H84z"/>'],
    ];
@endphp
<ul class="g-st">
    @foreach(site('service_pages') as $key => $service)
        @php [$wall, $drawing] = $houses[$key] ?? $houses['google']; @endphp
        <li style="--n: {{ $loop->index }}; --w: {{ $wall }}">
            <a href="{{ \App\Http\Controllers\PageController::serviceUrl($key) }}">
                <svg viewBox="0 0 200 244" aria-hidden="true" focusable="false">{!! $drawing !!}</svg>
                <span>{{ $service['menu'] }}</span>
            </a>
        </li>
    @endforeach
</ul>
