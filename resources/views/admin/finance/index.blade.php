@extends('admin.layout')

@section('title', 'Финанси')

@section('content')
@php
    $eur = fn ($cents) => '€' . number_format($cents / 100, 2, ',', ' ');
    $ref = fn () => \App\Http\Controllers\Admin\FinanceController::reference();
    $in = 'px-3 py-2 border rounded-lg max-w-full';
@endphp
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Финансово табло</h2>
        <p class="text-sm text-gray-500 mt-1">Приходите не са печалба. Тестовите записи не се броят. Не издава фактури и не смята данъци.</p>
    </div>
    <a href="{{ route('admin.finance.clients') }}" class="adm-btn">Клиенти и плащания</a>
</div>

@if($errors->any())<div class="adm-flash err" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

<form method="GET" class="flex flex-wrap gap-3 items-end mb-4">
    <label class="text-sm">От<input type="date" name="from" value="{{ $from }}" class="block {{ $in }}"></label>
    <label class="text-sm">До<input type="date" name="to" value="{{ $to }}" class="block {{ $in }}"></label>
    <button type="submit" class="adm-btn ghost">Покажи</button>
</form>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    @foreach([
        ['Получени в периода', $eur($money['received'])], ['Възстановени', $eur($money['refunded'])], ['MRR (месечен еквивалент)', $eur($recurring['mrr'])], ['ARR', $eur($recurring['arr'])],
        ['Активни абонати', $recurring['subscribers']], ['Нови платени клиенти в периода', $newClients], ['Свободни пари (всичко досега)', $eur($available)], ['Чисти в периода', $eur($money['net'])],
    ] as [$label, $value])
        <div class="bg-white rounded-lg shadow p-4"><p class="text-sm text-gray-500">{{ $label }}</p><p class="text-2xl font-bold">{{ $value }}</p></div>
    @endforeach
</div>
<p class="text-sm text-gray-500 mb-4">Годишно плащане от €790 е €790 постъпление и €65,83 месечен еквивалент. Двете не се събират.@if($legacyMrr > 0) Старите абонати от „Абонаменти“ без клиентски номер ({{ $eur($legacyMrr) }} на месец) не са включени тук.@endif</p>

<div class="bg-white rounded-lg shadow p-5 mb-4">
    <h3 class="font-bold mb-3">Цели</h3>
    <div class="grid md:grid-cols-2 gap-4">
        @foreach($progress as $p)
            @php $pct = $p['goal'] > 0 ? min(100, max(0, round($p['now'] / $p['goal'] * 100))) : 0; @endphp
            <div>
                <div class="flex justify-between text-sm"><span>{{ $p['label'] }}</span><b>{{ $p['money'] ? '€' . number_format($p['now'], 0, ',', ' ') : $p['now'] }} от {{ $p['money'] ? '€' . number_format($p['goal'], 0, ',', ' ') : $p['goal'] }}</b></div>
                <progress class="w-full" style="height:12px;accent-color:#2F7345" max="100" value="{{ $pct }}">{{ $pct }}%</progress>
            </div>
        @endforeach
    </div>
    <details class="mt-4"><summary class="cursor-pointer text-sm">Промени целите</summary>
        <form method="POST" action="{{ route('admin.finance.goals') }}" class="flex flex-wrap gap-3 items-end mt-3">
            @csrf
            @foreach(\App\Support\Finance\Goals::LABELS as $key => $label)<label class="text-sm">{{ $label }}<input type="number" name="{{ $key }}" value="{{ $goals[$key] }}" min="1" class="block {{ $in }}"></label>@endforeach
            <button class="adm-btn sm">Запази</button>
        </form>
    </details>
</div>

<div class="grid lg:grid-cols-2 gap-4 mb-4">
    @foreach([['Просрочени плащания', $overdue], ['Предстоящи плащания', $upcoming]] as [$title, $list])
        <div class="bg-white rounded-lg shadow p-5 overflow-x-auto">
            <h3 class="font-bold mb-2">{{ $title }} ({{ $list->count() }})</h3>
            @forelse($list as $payment)
                <form method="POST" action="{{ route('admin.finance.payments.receive', $payment) }}" class="flex flex-wrap items-center gap-2 py-2 border-b text-sm">
                    @csrf
                    <span class="flex-1">{{ $payment->client->name }} · {{ $eur($payment->amount_cents) }} · падеж {{ $payment->due_on?->format('d.m.Y') }}</span>
                    <input type="date" name="received_on" value="{{ \App\Support\Finance\Ledger::today() }}" class="{{ $in }}">
                    <button class="adm-btn ghost sm">Получено</button>
                </form>
            @empty
                <p class="text-sm text-gray-500">Няма.</p>
            @endforelse
        </div>
    @endforeach
</div>

<div class="grid lg:grid-cols-2 gap-4">
    <div class="bg-white rounded-lg shadow p-5">
        <h3 class="font-bold mb-2">Фондове и резерви</h3>
        @foreach($funds as $fund)<div class="flex justify-between py-1 text-sm"><span>{{ $fund['label'] }}</span><b>{{ $eur($fund['balance']) }}</b></div>@endforeach
        <form method="POST" action="{{ route('admin.finance.funds') }}" class="flex flex-wrap gap-2 items-end mt-3">
            @csrf<input type="hidden" name="reference" value="{{ $ref() }}">
            <label class="text-sm">Фонд<select name="fund" class="block {{ $in }}">@foreach(\App\Support\Finance\Ledger::FUNDS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
            <label class="text-sm">Сума € (минус връща)<input type="number" step="0.01" name="amount" required class="block {{ $in }}"></label>
            <button class="adm-btn sm">Разпредели</button>
        </form>
        <p class="text-sm text-gray-500 mt-2">Разпределят се само свободни пари. Едно евро не влиза в два фонда.</p>
    </div>
    <div class="bg-white rounded-lg shadow p-5">
        <h3 class="font-bold mb-2">Разходи по категории (в периода)</h3>
        @forelse($expenses as $category => $total)<div class="flex justify-between py-1 text-sm"><span>{{ $category }}</span><b>{{ $eur($total) }}</b></div>@empty<p class="text-sm text-gray-500">Няма.</p>@endforelse
        <form method="POST" action="{{ route('admin.finance.expenses') }}" class="flex flex-wrap gap-2 items-end mt-3">
            @csrf<input type="hidden" name="reference" value="{{ $ref() }}">
            <label class="text-sm">Категория<select name="category" class="block {{ $in }}">@foreach(\App\Support\Finance\Ledger::CATEGORIES as $category)<option>{{ $category }}</option>@endforeach</select></label>
            <label class="text-sm">Сума €<input type="number" step="0.01" min="0.01" name="amount" required class="block {{ $in }}"></label>
            <label class="text-sm">Дата<input type="date" name="spent_on" value="{{ \App\Support\Finance\Ledger::today() }}" class="block {{ $in }}"></label>
            <label class="text-sm">Платен от<select name="fund" class="block {{ $in }}"><option value="">свободните</option>@foreach(\App\Support\Finance\Ledger::FUNDS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
            <label class="text-sm flex items-center gap-1"><input type="checkbox" name="is_test" value="1"> тестов</label>
            <button class="adm-btn sm">Добави разход</button>
        </form>
    </div>
</div>
@endsection
