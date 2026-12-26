@extends('admin.layout')

@section('title', 'Резултати от обажданията')

@section('content')
@include('admin.outreach._tabs')
@php
    $s = $report['summary'];
    $small = $report['small_sample'];
    // Процент със знак за малка извадка; под минималния размер процент не се показва.
    $rate = function (?array $r) {
        if ($r === null) return '<span class="text-gray-400">няма данни</span>';
        if ($r['insufficient']) return '<span class="text-gray-500" title="Твърде малко бизнеси за процент">' . $r['num'] . ' от ' . $r['den'] . '</span>';
        return '<span class="font-semibold text-gray-900">' . $r['value'] . '%</span>' . ($r['small'] ? ' <span class="text-amber-700" title="Малка извадка, не правете изводи">*</span>' : '') . ' <span class="text-xs text-gray-500">(' . $r['num'] . ' от ' . $r['den'] . ')</span>';
    };
@endphp

<section class="mb-6 rounded-lg bg-white p-5 shadow">
    <h2 class="text-lg font-bold text-gray-900">Какво става с обажданията</h2>
    <p class="mt-2 text-sm text-gray-700">Броим <strong>различни бизнеси</strong>, а не обаждания: един бизнес, набран три пъти, е един бизнес и три опита. Процентите са спрямо набраните бизнеси. Звездичка значи малка извадка (под {{ $small }} бизнеса), а под {{ $report['min_rate_sample'] }} не показваме процент, защото няма какво да се заключи.</p>
    <form method="GET" action="{{ route('admin.outreach.results') }}" class="mt-4 flex flex-wrap items-end gap-3 text-sm">
        <label class="flex flex-col gap-1">От <input type="date" name="from" value="{{ $filters['from'] }}" class="rounded border border-gray-300 px-2 py-1.5"></label>
        <label class="flex flex-col gap-1">До <input type="date" name="to" value="{{ $filters['to'] }}" class="rounded border border-gray-300 px-2 py-1.5"></label>
        <label class="flex flex-col gap-1">Вид
            <select name="industry" class="rounded border border-gray-300 px-2 py-1.5"><option value="">Всички</option>@foreach($industries as $i)<option value="{{ $i }}" @selected($filters['industry'] === $i)>{{ \App\Models\OutreachCall::INDUSTRIES[mb_strtolower($i)] ?? $i }}</option>@endforeach</select>
        </label>
        <label class="flex flex-col gap-1">Град
            <select name="city" class="rounded border border-gray-300 px-2 py-1.5"><option value="">Всички</option>@foreach($cities as $c)<option value="{{ $c }}" @selected($filters['city'] === $c)>{{ $c }}</option>@endforeach</select>
        </label>
        <label class="flex flex-col gap-1">Търговски приоритет
            <select name="range" class="rounded border border-gray-300 px-2 py-1.5"><option value="">Всички</option>@foreach(\App\Support\Admin\CallAnalytics::RANGES as $key => [$label])<option value="{{ $key }}" @selected($filters['range'] === $key)>{{ $label }}</option>@endforeach</select>
        </label>
        <button class="adm-btn">Покажи</button>
        <span class="flex flex-wrap gap-2 text-xs">
            @foreach(['7' => '7 дни', '30' => '30 дни', '90' => '90 дни'] as $d => $l)<a href="{{ route('admin.outreach.results', ['days' => $d]) }}" class="rounded-full border border-gray-300 px-2.5 py-1 text-gray-700 hover:bg-gray-50">{{ $l }}</a>@endforeach
            <a href="{{ route('admin.outreach.results') }}" class="rounded-full border border-gray-300 px-2.5 py-1 text-gray-700 hover:bg-gray-50">Всичко</a>
        </span>
    </form>
</section>

<section class="mb-6 rounded-lg bg-white p-5 shadow" data-summary>
    <h3 class="font-bold text-gray-900">Общо</h3>
    @if($s['contacted'] === 0)
        <p class="mt-2 text-sm text-gray-600">Няма записани обаждания за тези филтри.</p>
    @else
        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead><tr class="text-left text-xs uppercase text-gray-500"><th class="py-2 pr-4">Показател</th><th class="py-2 pr-4">Бизнеси</th><th class="py-2">От набраните</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach(\App\Support\Admin\CallAnalytics::METRICS as $key => $label)
                    <tr data-metric="{{ $key }}">
                        <td class="py-2 pr-4 text-gray-800">{{ $label }}@if($key === 'attempts') <span class="text-xs text-gray-500">(повторните опити се броят тук)</span>@endif</td>
                        <td class="py-2 pr-4 font-semibold text-gray-900">{{ $s[$key] }}</td>
                        <td class="py-2">@if(! in_array($key, ['contacted', 'attempts'], true)){!! $rate(\App\Support\Admin\CallAnalytics::rate($s[$key], $s['contacted'])) !!}@else<span class="text-gray-400">&nbsp;</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-xs text-gray-500">„Смислени разговори“ са тези с възражение или етап на продажбата. „Изпратени оферти“ са онлайн оферти към запитване, направено от обаждане. Стари обаждания без история влизат с един ред от последния им статус.</p>
    @endif
</section>

<section class="mb-6 rounded-lg bg-white p-5 shadow" data-objections>
    <h3 class="font-bold text-gray-900">Най-чести възражения</h3>
    @forelse($report['objections'] as $o)
        <p class="mt-2 text-sm text-gray-800">{{ $o['label'] }} <span class="font-semibold">{{ $o['count'] }}</span> @if($o['rate']) <span class="text-gray-500">({!! $rate($o['rate']) !!} от набраните)</span>@endif</p>
    @empty
        <p class="mt-2 text-sm text-gray-600">Още няма записани възражения.</p>
    @endforelse
</section>

@foreach(['by_industry' => 'По вид бизнес', 'by_city' => 'По град', 'by_score' => 'По търговски приоритет'] as $key => $title)
    <section class="mb-6 rounded-lg bg-white p-5 shadow" data-breakdown="{{ $key }}">
        <h3 class="font-bold text-gray-900">{{ $title }}</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead><tr class="text-left text-xs uppercase text-gray-500"><th class="py-2 pr-4">Група</th><th class="py-2 pr-3">Бизнеси</th><th class="py-2 pr-3">Опити</th><th class="py-2 pr-3">Вдигнали</th><th class="py-2 pr-3">С интерес</th><th class="py-2 pr-3">Демо</th><th class="py-2 pr-3">Срещи</th><th class="py-2 pr-3">Спечелени</th><th class="py-2">Интерес от набраните</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse($report[$key] as $row)
                    @php($m = $row['metrics'])
                    <tr>
                        <td class="py-2 pr-4 font-semibold text-gray-900">{{ $row['label'] }}</td>
                        <td class="py-2 pr-3">{{ $m['contacted'] }}</td><td class="py-2 pr-3">{{ $m['attempts'] }}</td><td class="py-2 pr-3">{{ $m['answered'] }}</td>
                        <td class="py-2 pr-3">{{ $m['interested'] }}</td><td class="py-2 pr-3">{{ $m['demo_requested'] }}</td><td class="py-2 pr-3">{{ $m['meetings'] }}</td><td class="py-2 pr-3">{{ $m['won'] }}</td>
                        <td class="py-2">{!! $rate($row['interested_rate']) !!}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-3 text-gray-500">Няма данни.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endforeach
@endsection
