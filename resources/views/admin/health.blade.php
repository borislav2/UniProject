@extends('admin.layout')

@section('title', 'Здраве на системата')

@php
    $badge = ['ok' => ['Работи', 'bg-green-100 text-green-800'], 'warn' => ['Внимание', 'bg-amber-100 text-amber-800'], 'off' => ['Изключено', 'bg-gray-100 text-gray-600']];
@endphp

@section('content')
@php
    $all = collect($checks)->flatten(1);
    $order = ['warn' => 0, 'off' => 1, 'ok' => 2];
@endphp
<p class="mb-5 text-sm text-gray-600">Всичко, което трябва да е настроено, на едно място. Редовете със „Внимание“ са за човека, който настройва сървъра: до всеки има сгънато пояснение с точната команда (пуска се като потребител <code>deploy</code> в папката на сайта).</p>
<div class="td-kpis mb-6" style="--cols: 3">
    <div class="td-kpi {{ $all->where('state', 'warn')->count() ? 'hot' : '' }}"><small>За внимание</small><b>{{ $all->where('state', 'warn')->count() }}</b></div>
    <div class="td-kpi"><small>Работи</small><b>{{ $all->where('state', 'ok')->count() }}</b></div>
    <div class="td-kpi"><small>Изключено по желание</small><b>{{ $all->where('state', 'off')->count() }}</b></div>
</div>
<section class="mb-6 rounded-lg bg-white shadow" data-readiness>
    @php $missing = collect($readiness)->where('ok', false)->count(); @endphp
    <h2 class="flex flex-wrap items-baseline justify-between gap-2 border-b px-5 py-3 font-semibold text-gray-800">
        <span>Готовност за продажби</span>
        <span class="text-sm font-normal {{ $missing ? 'text-amber-700' : 'text-green-700' }}">{{ $missing ? $missing . ' от ' . count($readiness) . ' още не са настроени' : 'Всичко е настроено' }}</span>
    </h2>
    <ul class="divide-y">
        @foreach($readiness as $item)
            <li class="flex items-start justify-between gap-3 px-5 py-3 text-sm" @if(! $item['ok']) style="box-shadow: inset 3px 0 0 var(--accent)" @endif>
                <div class="min-w-0">
                    <p class="font-semibold text-gray-900">{{ $item['name'] }}</p>
                    <p class="text-gray-600">{{ $item['text'] }}</p>
                    @if($item['fix'])
                        <details class="mt-1 text-xs text-gray-500">
                            <summary class="cursor-pointer">За този, който настройва сървъра</summary>
                            <p class="mt-1">Как: <code class="rounded bg-gray-100 px-1">{{ $item['fix'] }}</code></p>
                        </details>
                    @endif
                </div>
                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item['ok'] ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">{{ $item['ok'] ? 'Готово' : 'Липсва' }}</span>
            </li>
        @endforeach
    </ul>
</section>
<div class="grid gap-6 lg:grid-cols-2">
    @foreach($checks as $group => $items)
        @php $items = collect($items)->sortBy(fn ($c) => $order[$c['state']] ?? 3)->values()->all(); @endphp
        <section class="rounded-lg bg-white shadow">
            <h2 class="border-b px-5 py-3 font-semibold text-gray-800">{{ $group }}</h2>
            <ul class="divide-y">
                @foreach($items as $check)
                    <li class="flex items-start justify-between gap-3 px-5 py-3 text-sm" @if($check['state'] === 'warn') style="box-shadow: inset 3px 0 0 var(--accent)" @endif>
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-900">{{ $check['name'] }}</p>
                            <p class="text-gray-600">{{ $check['text'] }}</p>
                            @if($check['fix'])
                                <details class="mt-1 text-xs text-gray-500">
                                    <summary class="cursor-pointer">За този, който настройва сървъра</summary>
                                    <p class="mt-1">Как: <code class="rounded bg-gray-100 px-1">{{ $check['fix'] }}</code></p>
                                </details>
                            @endif
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge[$check['state']][1] }}">{{ $badge[$check['state']][0] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
@endsection
