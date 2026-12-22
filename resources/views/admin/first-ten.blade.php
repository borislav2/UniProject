@extends('admin.layout')

@section('title', 'Първите 10')

@section('content')
@if($errors->any())<div class="adm-flash err" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Първите 10 платени клиента</h2>
    <p class="text-sm text-gray-500 mt-1">{{ $configured ? 'Начало на кампанията ' . \Carbon\Carbon::parse($configured)->format('d.m.Y') : 'Начална дата не е зададена (CREATIUM_CAMPAIGN_START).' }}</p>
</div>

<form method="GET" class="bg-white rounded-lg shadow p-4 mb-4 flex flex-wrap gap-3 items-end">
    <label class="text-sm">От<input type="date" name="from" value="{{ $from }}" class="block px-3 py-2 border rounded-lg"></label>
    <label class="text-sm">До<input type="date" name="to" value="{{ $to }}" class="block px-3 py-2 border rounded-lg"></label>
    <label class="text-sm">План<select name="plan" class="block px-3 py-2 border rounded-lg"><option value="">Всички</option>@foreach($plans as $p)<option value="{{ $p->slug }}" @selected($plan === $p->slug)>{{ $p->name }}</option>@endforeach</select></label>
    <button type="submit" class="adm-btn ghost">Покажи</button>
</form>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
    <div class="bg-white rounded-lg shadow p-5"><p class="text-sm text-gray-500">Запитвания за сайт (по новите планове)</p><p class="text-3xl font-bold">{{ $inquiries }}</p></div>
    <div class="bg-white rounded-lg shadow p-5"><p class="text-sm text-gray-500">Изпратени онлайн оферти</p><p class="text-3xl font-bold">{{ $offers ?? '' }}</p>@if($offers === null)<p class="text-sm text-gray-500">Офертите още не пазят план, затова без филтър.</p>@endif</div>
    <div class="bg-white rounded-lg shadow p-5"><p class="text-sm text-gray-500">Различни нови платили клиенти, цел {{ $goals['clients'] }}</p><p class="text-3xl font-bold">{{ $report['clients'] }}</p></div>
    <div class="bg-white rounded-lg shadow p-5"><p class="text-sm text-gray-500">Получени суми от тях след възстановявания, цел €{{ number_format($goals['receipts'], 0, '.', ' ') }}</p><p class="text-3xl font-bold">€{{ number_format($report['money'], 0, '.', ' ') }}</p></div>
</div>
<p class="text-sm text-gray-500 mb-4">Броят се само записаните в <a class="underline" href="{{ route('admin.finance.clients') }}">клиенти и плащания</a>. Очакваните вноски и неплатените оферти не са постъпления.</p>

<div class="bg-white rounded-lg shadow p-5">
    <h3 class="font-bold">Стартова кампания: участници с годишен план ({{ count($campaign) }} от {{ \App\Support\Subscription\FirstTenReport::CLIENT_GOAL }})</h3>
    <p class="text-sm text-gray-500 mb-2">{{ config('creatium.launch_offer') ? 'Кампанията е включена за преглед.' : 'Кампанията е изключена и не се показва на сайта.' }} Бонусът е ръчен преглед в Google и три препоръки, до 30 минути на клиент.</p>
    @forelse($campaign as $row)
        <div class="border-t py-3 text-sm">
            <b>{{ $loop->iteration }}. {{ $row['client']->name }}</b> · {{ $row['plan'] }} · платил на {{ \Carbon\Carbon::parse($row['first_paid_on'])->format('d.m.Y') }} · €{{ number_format($row['received'], 0, '.', ' ') }} · месечен еквивалент €{{ number_format($row['monthly_equivalent'], 2, ',', ' ') }}
            @if($row['client']->bonus_status === 'done')
                <p>Прегледът е направен на {{ $row['client']->bonus_done_on?->format('d.m.Y') }} за {{ $row['client']->bonus_minutes }} минути.</p>
                <p style="white-space:pre-line">{{ $row['client']->bonus_note }}</p>
            @else
                <details><summary class="cursor-pointer">Отбележи прегледа</summary>
                    <form method="POST" action="{{ route('admin.finance.bonus', $row['client']) }}" class="grid gap-2 mt-2">
                        @csrf
                        <label>Трите препоръки<textarea name="bonus_note" rows="4" required class="block w-full px-3 py-2 border rounded-lg"></textarea></label>
                        <div class="flex gap-2 items-end"><label>Минути<input type="number" name="bonus_minutes" min="1" max="30" required class="block px-3 py-2 border rounded-lg"></label><label>Дата<input type="date" name="bonus_done_on" value="{{ \App\Support\Finance\Ledger::today() }}" class="block px-3 py-2 border rounded-lg"></label><button class="adm-btn sm">Запиши</button></div>
                    </form>
                </details>
            @endif
        </div>
    @empty
        <p class="text-sm text-gray-500">Още няма клиент с платен годишен план.</p>
    @endforelse
</div>
@endsection
