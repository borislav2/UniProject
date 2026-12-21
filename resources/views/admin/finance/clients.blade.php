@extends('admin.layout')

@section('title', 'Клиенти и плащания')

@section('content')
@php
    $eur = fn ($cents) => '€' . number_format($cents / 100, 2, ',', ' ');
    $ref = fn () => \App\Http\Controllers\Admin\FinanceController::reference();
    $today = \App\Support\Finance\Ledger::today();
    $in = 'px-3 py-2 border rounded-lg max-w-full';
    $types = ['subscription' => 'абонамент', 'one_off' => 'еднократна услуга', 'buyout' => 'откупуване'];
    $states = ['expected' => 'очаквано', 'paid' => 'получено', 'cancelled' => 'отменено'];
@endphp
<style>.fin-clients select { max-width: 100%; min-width: 0; } .fin-clients form, .fin-clients label { min-width: 0; max-width: 100%; }</style>
<div class="fin-clients">
<div class="mb-4"><a href="{{ route('admin.finance.index') }}" class="adm-btn ghost sm">Към таблото</a></div>
<h2 class="text-2xl font-bold text-gray-800 mb-4">Клиенти и плащания</h2>
@if($errors->any())<div class="adm-flash err" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

<form method="POST" action="{{ route('admin.finance.clients.store') }}" class="bg-white rounded-lg shadow p-4 mb-4 flex flex-wrap gap-3 items-end">
    @csrf<input type="hidden" name="reference" value="{{ $ref() }}">
    <label class="text-sm min-w-0 max-w-full">Нов клиент<input name="name" required class="block {{ $in }}"></label>
    <label class="text-sm min-w-0 max-w-full">Имейл<input type="email" name="email" class="block {{ $in }}"></label>
    <label class="text-sm min-w-0 max-w-full">Телефон<input name="phone" class="block {{ $in }}"></label>
    <label class="text-sm min-w-0 max-w-full">Проект<select name="project_id" class="block {{ $in }}"><option value="">без</option>@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach</select></label>
    <label class="text-sm flex items-center gap-1"><input type="checkbox" name="is_existing" value="1"> стар клиент</label>
    <label class="text-sm flex items-center gap-1"><input type="checkbox" name="is_test" value="1"> тестов</label>
    <button class="adm-btn sm">Добави</button>
</form>

@foreach($clients as $client)
    <div class="bg-white rounded-lg shadow p-4 mb-3">
        <h3 class="font-bold">№{{ $client->id }} {{ $client->name }}@if($client->is_test) <span class="text-sm text-gray-500">тестов</span>@endif @if($client->is_existing)<span class="text-sm text-gray-500">стар клиент</span>@endif</h3>
        @foreach($client->subscriptions as $s)
            <div class="flex flex-wrap items-center gap-2 text-sm py-1 min-w-0">
                <span>{{ $s->plan_slug }} · {{ $s->billing_cycle === 'yearly' ? 'годишно' : 'месечно' }} · {{ $eur($s->amount_cents) }} · от {{ $s->started_on->format('d.m.Y') }} · {{ ['active' => 'действащ', 'ended' => 'приключен', 'bought_out' => 'откупен'][$s->status] }}</span>
                @if($s->status === 'active')
                    <form method="POST" action="{{ route('admin.finance.subscriptions.end', $s) }}" class="flex flex-wrap gap-2">@csrf<input type="date" name="ended_on" value="{{ $today }}" class="{{ $in }}"><button class="adm-btn ghost sm">Приключи</button></form>
                @endif
            </div>
        @endforeach
        @foreach($client->payments->sortByDesc('id') as $p)
            <div class="flex flex-wrap items-center gap-2 text-sm py-1 border-t">
                <span class="flex-1">{{ $types[$p->type] }} · {{ $eur($p->amount_cents) }} · {{ $states[$p->status] }} · {{ ($p->received_on ?? $p->due_on)?->format('d.m.Y') }}@if($p->refunds->isNotEmpty()) · върнати {{ $eur($p->refunds->sum('amount_cents')) }}@endif</span>
                @if($p->status === 'expected')
                    <form method="POST" action="{{ route('admin.finance.payments.receive', $p) }}" class="flex flex-wrap gap-2">@csrf<input type="date" name="received_on" value="{{ $today }}" class="{{ $in }}"><button class="adm-btn ghost sm">Получено</button></form>
                @elseif($p->refundableCents() > 0)
                    <details><summary class="cursor-pointer">Възстанови</summary>
                        <form method="POST" action="{{ route('admin.finance.payments.refund', $p) }}" class="flex flex-wrap gap-2 mt-1">@csrf<input type="hidden" name="reference" value="{{ $ref() }}"><input type="number" step="0.01" min="0.01" max="{{ $p->refundableCents() / 100 }}" name="amount" required class="{{ $in }}" aria-label="Сума"><input type="date" name="refunded_on" value="{{ $today }}" class="{{ $in }}"><button class="adm-btn sm">Запиши</button></form>
                    </details>
                @endif
            </div>
        @endforeach
        <details class="mt-2"><summary class="cursor-pointer text-sm">Добави абонамент, плащане или проект</summary>
            <form method="POST" action="{{ route('admin.finance.subscriptions.store', $client) }}" class="flex flex-wrap gap-2 items-end mt-2">
                @csrf<input type="hidden" name="reference" value="{{ $ref() }}">
                <label class="text-sm min-w-0 max-w-full">План<select name="plan_slug" class="block {{ $in }}">@foreach($plans as $plan)<option value="{{ $plan->slug }}">{{ $plan->name }}</option>@endforeach</select></label>
                <label class="text-sm min-w-0 max-w-full">Вид<select name="billing_cycle" class="block {{ $in }}"><option value="monthly">месечно</option><option value="yearly">годишно</option></select></label>
                <label class="text-sm min-w-0 max-w-full">Сума за вноска €<input type="number" step="0.01" min="0.01" name="amount" required class="block {{ $in }}"></label>
                <label class="text-sm min-w-0 max-w-full">Начало<input type="date" name="started_on" value="{{ $today }}" class="block {{ $in }}"></label>
                <button class="adm-btn sm">Нов абонамент</button>
            </form>
            <form method="POST" action="{{ route('admin.finance.payments.store', $client) }}" class="flex flex-wrap gap-2 items-end mt-2">
                @csrf<input type="hidden" name="reference" value="{{ $ref() }}">
                <label class="text-sm min-w-0 max-w-full">Вид<select name="type" class="block {{ $in }}"><option value="one_off">еднократна услуга</option><option value="buyout">откупуване</option></select></label>
                <label class="text-sm min-w-0 max-w-full">Абонамент (при откупуване)<select name="subscription_id" class="block {{ $in }}"><option value="">няма</option>@foreach($client->subscriptions as $s)<option value="{{ $s->id }}">{{ $s->plan_slug }}</option>@endforeach</select></label>
                <label class="text-sm min-w-0 max-w-full">Сума €<input type="number" step="0.01" min="0.01" name="amount" required class="block {{ $in }}"></label>
                <label class="text-sm min-w-0 max-w-full">Дата<input type="date" name="due_on" value="{{ $today }}" class="block {{ $in }}"></label>
                <label class="text-sm flex items-center gap-1"><input type="checkbox" name="received" value="1"> получено</label>
                <button class="adm-btn sm">Добави плащане</button>
            </form>
            @if($projects->isNotEmpty())
                <form method="POST" action="{{ route('admin.finance.clients.project', $client) }}" class="flex flex-wrap gap-2 mt-2">@csrf<select name="project_id" class="{{ $in }}">@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach</select><button class="adm-btn ghost sm">Свържи проект</button></form>
            @endif
        </details>
    </div>
@endforeach
{{ $clients->links() }}
</div>
@endsection
