{{-- Една статия в календара: час, заглавие, значка за състоянието; цветът е по категория. --}}
<a href="{{ $chip['url'] }}" class="cal-chip cal-c{{ $chip['color'] ?? 'x' }} {{ $chip['kind'] }}"
   data-id="{{ $chip['id'] }}" data-kind="{{ $chip['kind'] }}" data-time="{{ $chip['time'] }}" data-move="{{ $chip['move'] }}"
   @if(empty($agenda) && $chip['draggable']) draggable="true" @endif
   title="{{ $chip['title'] }}{{ $chip['category'] ? ' · ' . $chip['category'] : '' }}{{ $chip['author'] ? ' · ' . $chip['author'] : '' }}">
    <time>{{ $chip['time'] }}</time>
    <span class="cal-t">{{ $chip['title'] }}</span>
    <span class="cal-b">{{ $chip['badge'] }}</span>
</a>
