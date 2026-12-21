@extends('admin.layout')

@section('title', 'Първите 10')

@section('content')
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
    <div class="bg-white rounded-lg shadow p-5"><p class="text-sm text-gray-500">Различни нови платили клиенти, цел {{ \App\Support\Subscription\FirstTenReport::CLIENT_GOAL }}</p><p class="text-xl font-bold">Няма надеждни данни</p></div>
    <div class="bg-white rounded-lg shadow p-5"><p class="text-sm text-gray-500">Получени суми след възстановявания, цел €{{ number_format(\App\Support\Subscription\FirstTenReport::MONEY_GOAL, 0, '.', ' ') }}</p><p class="text-xl font-bold">Няма надеждни данни</p></div>
</div>

<div class="adm-flash" role="status">
    <div>За реалните клиенти и суми липсват:
        <ul class="list-disc pl-5 mt-1">@foreach(\App\Support\Subscription\FirstTenReport::MISSING as $field)<li>{{ $field }}</li>@endforeach</ul>
        Схемата на плащанията не е променяна.
    </div>
</div>

<div class="bg-white rounded-lg shadow p-5 overflow-x-auto" style="border:2px dashed #b3b8c0">
    <p class="font-bold">МАКЕТ С ИЗМИСЛЕНИ ДАННИ</p>
    <p class="text-sm text-gray-500 mb-3">Така ще изглежда отчетът. Това не са клиенти и пари. Клиенти {{ $sample['clients'] }} от 10, получени €{{ number_format($sample['money'], 0, '.', ' ') }} от €2 000.</p>
    <table class="min-w-full">
        <thead><tr><th>Клиент</th><th>План</th><th>Постъпление</th><th>Месечен еквивалент</th></tr></thead>
        <tbody>
            @foreach($sample['rows'] as $row)
                <tr><td>{{ $row['client_id'] }}</td><td>{{ $row['plan'] }}</td><td>€{{ number_format($row['received'], 0, '.', ' ') }}</td><td>{{ $row['monthly_equivalent'] !== null ? '€' . number_format($row['monthly_equivalent'], 2, ',', ' ') : '' }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p class="text-sm text-gray-500 mt-2">Годишното плащане е едно постъпление. Месечният еквивалент не се добавя към него. Изцяло възстановеното плащане не се брои.</p>
</div>
@endsection
