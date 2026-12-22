@extends('admin.layout')

@section('title', 'Абонаментни планове')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Абонаментни планове</h2>
    <p class="text-sm text-gray-500 mt-1">{{ \App\Support\Subscription\PlanCatalog::active() ? 'Сайтът показва тези планове.' : 'Новият модел е изключен. Сайтът още показва сегашните пакети.' }}</p>
</div>

<div class="bg-white rounded-lg shadow overflow-x-auto">
    <table class="min-w-full">
        <thead>
            <tr><th>План</th><th>Месечно</th><th>Годишно</th><th>Откупуване</th><th>Минимален срок</th><th></th></tr>
        </thead>
        <tbody>
            @foreach($plans as $plan)
                <tr>
                    <td><span class="font-medium">{{ $plan->name }}</span> <span class="text-gray-500 text-sm">{{ $plan->slug }}</span>@if($plan->is_recommended) <span class="text-sm">препоръчан</span>@endif</td>
                    <td>{{ $plan->is_custom ? 'Индивидуална оферта' : '€' . $plan->monthly }}</td>
                    <td>{{ $plan->yearlyPrice() !== null ? '€' . $plan->yearlyPrice() : '' }}</td>
                    <td>{{ $plan->buyout_price !== null ? '€' . $plan->buyout_price : '' }}</td>
                    <td>{{ $plan->min_term_months }} месеца</td>
                    <td><a href="{{ route('admin.plans.edit', $plan) }}" class="adm-btn ghost sm">Редактирай</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
