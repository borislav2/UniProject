@extends('admin.layout')

@section('title', 'Календар на блога')

@section('content')
@php
    $weekdays = ['Пон', 'Вто', 'Сря', 'Чет', 'Пет', 'Съб', 'Нед'];
    $moveHint = 'Влачете чернова или насрочена статия към друг ден. Часът остава същият.';
@endphp
<div class="cal" data-calendar data-token="{{ csrf_token() }}">
    <div class="cal-bar">
        <div class="cal-nav">
            <a href="{{ route('admin.posts.calendar', ['m' => $prev]) }}" class="adm-btn ghost sm" aria-label="Предишен месец"><x-icon name="arrow-left" /></a>
            <h2>{{ $monthLabel }}</h2>
            <a href="{{ route('admin.posts.calendar', ['m' => $next]) }}" class="adm-btn ghost sm" aria-label="Следващ месец"><x-icon name="arrow-right" /></a>
            <a href="{{ route('admin.posts.calendar') }}" class="adm-btn ghost sm" @if($isCurrentMonth) aria-current="date" @endif>Днес</a>
        </div>
        <div class="cal-bar-links">
            <a href="{{ route('admin.posts.index') }}" class="adm-btn ghost sm">Списък</a>
            <a href="{{ route('admin.posts.create') }}" class="adm-btn sm"><x-icon name="plus" /> Нова статия</a>
        </div>
    </div>

    <p class="cal-gaps {{ $gapCount > 0 ? 'warn' : 'ok' }}" data-gap-note data-total="{{ \App\Http\Controllers\Admin\PostCalendarController::GAP_DAYS }}">
        @if($gapCount > 0)
            <b data-gap-count>{{ $gapCount }}</b> от следващите {{ \App\Http\Controllers\Admin\PostCalendarController::GAP_DAYS }} дни са без статия (маркирани са в календара).
        @else
            Всеки от следващите {{ \App\Http\Controllers\Admin\PostCalendarController::GAP_DAYS }} дни има статия.
        @endif
    </p>

    <p class="cal-hint">{{ $moveHint }}
        @if($undated > 0) <a href="{{ route('admin.posts.index') }}">{{ $undated }} {{ $undated === 1 ? 'чернова е' : 'чернови са' }} без дата.</a>@endif
    </p>
    <div class="cal-msg" data-cal-msg role="alert" hidden></div>

    @if(count($legend))
        <ul class="cal-legend" aria-label="Категории">
            @foreach($legend as $item)<li><i class="cal-c{{ $item['color'] }}"></i>{{ $item['name'] }}</li>@endforeach
        </ul>
    @endif

    {{-- Голям екран: мрежа по седмици. --}}
    <div class="cal-grid" role="grid" aria-label="{{ $monthLabel }}">
        @foreach($weekdays as $w)<div class="cal-wd" role="columnheader">{{ $w }}</div>@endforeach
        @foreach($days as $day)
            <div class="cal-day {{ $day['inMonth'] ? '' : 'out' }} {{ $day['isToday'] ? 'today' : '' }} {{ $day['past'] ? 'past' : '' }} {{ $day['gap'] ? 'gap' : '' }}"
                 data-day="{{ $day['date'] }}" @if($day['inWindow']) data-window @endif role="gridcell">
                <span class="cal-num">{{ $day['day'] }}</span>
                <span class="cal-gap-label">Няма статия</span>
                @foreach($day['chips'] as $chip)
                    @include('admin.posts._calendar-chip', ['chip' => $chip])
                @endforeach
            </div>
        @endforeach
    </div>

    {{-- Телефон: седмичен списък (дни със статии и дупките напред). --}}
    <div class="cal-agenda">
        @php $shown = 0; @endphp
        @foreach($days as $day)
            @if($day['inMonth'] && (count($day['chips']) || $day['gap']))
                @php $shown++; $d = \Carbon\Carbon::parse($day['date'])->locale('bg'); @endphp
                <section class="cal-ag-day {{ $day['gap'] ? 'gap' : '' }} {{ $day['isToday'] ? 'today' : '' }}">
                    <h3>{{ $d->isoFormat('dd, D MMMM') }}@if($day['isToday']) <em>днес</em>@endif</h3>
                    @forelse($day['chips'] as $chip)
                        @include('admin.posts._calendar-chip', ['chip' => $chip, 'agenda' => true])
                    @empty
                        <p class="cal-gap-label show">Няма статия</p>
                    @endforelse
                </section>
            @endif
        @endforeach
        @if($shown === 0)<p class="td-quiet">Няма статии през този месец.</p>@endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var root = document.querySelector('[data-calendar]');
    if (!root) return;
    var token = root.dataset.token, msg = root.querySelector('[data-cal-msg]');
    var dragged = null;

    function say(text) { msg.textContent = text; msg.hidden = !text; }

    function refreshGaps() {
        var count = 0;
        root.querySelectorAll('.cal-day[data-window]').forEach(function (cell) {
            var filled = cell.querySelector('.cal-chip[data-kind="scheduled"], .cal-chip[data-kind="published"]');
            cell.classList.toggle('gap', !filled);
            if (!filled) count++;
        });
        var note = root.querySelector('[data-gap-note]');
        if (note) {
            note.classList.toggle('warn', count > 0);
            note.classList.toggle('ok', count === 0);
            note.textContent = count > 0
                ? count + ' от следващите ' + note.dataset.total + ' дни са без статия (маркирани са в календара).'
                : 'Всеки от следващите ' + note.dataset.total + ' дни има статия.';
        }
    }

    root.querySelectorAll('.cal-grid .cal-chip[draggable="true"]').forEach(function (chip) {
        chip.addEventListener('dragstart', function (e) {
            dragged = chip;
            chip.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', chip.dataset.id);
        });
        chip.addEventListener('dragend', function () {
            chip.classList.remove('dragging');
            root.querySelectorAll('.cal-day.over').forEach(function (c) { c.classList.remove('over'); });
            dragged = null;
        });
    });

    root.querySelectorAll('.cal-day').forEach(function (cell) {
        cell.addEventListener('dragover', function (e) { if (dragged) { e.preventDefault(); cell.classList.add('over'); } });
        cell.addEventListener('dragleave', function () { cell.classList.remove('over'); });
        cell.addEventListener('drop', function (e) {
            e.preventDefault();
            cell.classList.remove('over');
            if (!dragged || dragged.closest('.cal-day') === cell) return;
            var chip = dragged, from = chip.closest('.cal-day');
            say('');
            chip.classList.add('busy');
            fetch(chip.dataset.move, {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ date: cell.dataset.day })
            }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
              .then(function (res) {
                  chip.classList.remove('busy');
                  if (!res.ok || !res.j.ok) { say((res.j && res.j.message) || 'Не успях да преместя статията.'); return; }
                  // Подреждаме по час в новия ден.
                  var siblings = Array.prototype.slice.call(cell.querySelectorAll('.cal-chip'));
                  var before = siblings.find(function (s) { return s.dataset.time > chip.dataset.time; });
                  cell.insertBefore(chip, before || null);
                  refreshGaps();
              })
              .catch(function () { chip.classList.remove('busy'); say('Няма връзка. Статията не е преместена.'); });
        });
    });
})();
</script>
@endpush
