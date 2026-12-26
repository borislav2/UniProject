{{-- Support and hosting service, visuals of the brief. $slot = hero (status dashboard). $v = g_vis[$slot]. --}}
@switch($slot)
    @case('hero')
        <figure class="g-bv g-bv-dash">
            <figcaption class="g-bv-cap g-mono"><i class="g-live" aria-hidden="true"></i>{{ $v['label'] }}</figcaption>
            <dl class="g-dash">
                @foreach((array) $v['tiles'] as $tile)
                    <div class="g-dash-tile">
                        <dt class="g-mono">{{ $tile['name'] }}</dt>
                        <dd><b>{{ $tile['value'] }}</b>@if(filled($tile['note'] ?? null))<span>{{ $tile['note'] }}</span>@endif</dd>
                    </div>
                @endforeach
            </dl>
        </figure>
        @break
@endswitch
