{{-- SEO service, visuals of the brief. $slot = hero (an AI answer that cites the brand). $v = g_vis[$slot]. --}}
@switch($slot)
    @case('hero')
        <figure class="g-bv g-bv-ai">
            <figcaption class="g-sr">{{ $v['label'] }}</figcaption>
            <div class="g-ai-top"><i aria-hidden="true"></i><span class="g-mono">{{ $v['assistant'] }}</span></div>
            <p class="g-ai-q">{{ $v['question'] }}</p>
            <div class="g-ai-a">
                <p>{{ $v['answer'] }}</p>
                <div class="g-ai-cite">
                    <b>{{ $v['brand'] }}</b>
                    <span class="g-ai-link">{{ $v['link'] }}</span>
                    <em class="g-mono">{{ $v['cited'] }}</em>
                </div>
                <span class="g-ai-line" aria-hidden="true"></span><span class="g-ai-line s" aria-hidden="true"></span>
            </div>
        </figure>
        @break
@endswitch
