@php
    $counts = \App\Support\Admin\ClientTimeline::counts($timeline);
@endphp
<div data-timeline>
    <div class="tl-chips" role="group" aria-label="Филтър по вид">
        <button type="button" class="td-tab" data-tl-filter="all" aria-current="true">Всичко <i>{{ $timeline->count() }}</i></button>
        @foreach(\App\Support\Admin\ClientTimeline::TYPES as $type => $label)
            @if(! empty($counts[$type]))
                <button type="button" class="td-tab" data-tl-filter="{{ $type }}" aria-current="false">{{ $label }} <i>{{ $counts[$type] }}</i></button>
            @endif
        @endforeach
    </div>
    <ol class="tl-list">
        @foreach($timeline as $item)
            <li class="tl-item" data-tl-type="{{ $item['type'] }}">
                <span class="tl-dot tl-{{ $item['type'] }}"></span>
                <p class="tl-meta"><span class="font-semibold text-gray-700">{{ $item['kind'] }}</span> · {{ $item['at']->timezone('Europe/Sofia')->format('d.m.Y H:i') }}@if($item['user']) · {{ $item['user'] }}@endif</p>
                <p class="tl-text">{{ $item['text'] }}@if($item['url']) <a href="{{ $item['url'] }}" class="text-blue-600 hover:underline">Отвори</a>@endif</p>
            </li>
        @endforeach
    </ol>
</div>
<script>
(function () {
    var root = document.querySelector('[data-timeline]');
    if (!root) return;
    root.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-tl-filter]');
        if (!btn) return;
        var type = btn.getAttribute('data-tl-filter');
        root.querySelectorAll('[data-tl-filter]').forEach(function (b) { b.setAttribute('aria-current', b === btn ? 'true' : 'false'); });
        root.querySelectorAll('[data-tl-type]').forEach(function (li) { li.hidden = type !== 'all' && li.getAttribute('data-tl-type') !== type; });
    });
})();
</script>
