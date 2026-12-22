@extends('admin.layout')

@section('title', 'План ' . $plan->name)

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800">План {{ $plan->name }}</h2>
    <p class="text-sm text-gray-500 mt-1">Идентификатор {{ $plan->slug }} (не се променя). {{ \App\Support\Subscription\PlanCatalog::active() ? 'Промяната се вижда веднага на сайта.' : 'Новият модел е изключен, затова сайтът не се променя.' }}</p>
</div>

<div class="bg-white rounded-lg shadow p-6">
    <form action="{{ route('admin.plans.update', $plan) }}" method="POST">
        @csrf
        @method('PUT')

        @if($errors->any())<div class="adm-flash err" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach([
                'name' => ['Име', 'text'],
                'monthly' => ['Месечна цена (€)', 'number'],
                'yearly' => ['Годишна цена (€), празно = месечната по платените месеци', 'number'],
                'yearly_months' => ['Платени месеци при годишно предплащане', 'number'],
                'buyout_price' => ['Цена за откупуване (€)', 'number'],
                'min_term_months' => ['Минимален срок (12, 24 или 36 месеца)', 'number'],
                'sort' => ['Ред', 'number'],
            ] as $field => [$label, $type])
                <div>
                    <label for="{{ $field }}" class="block text-sm font-medium text-gray-700 mb-2">{{ $label }}</label>
                    <input type="{{ $type }}" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $plan->$field) }}" class="w-full px-3 py-2 border rounded-lg">
                </div>
            @endforeach

            <div class="space-y-2">
                @foreach(['is_custom' => 'Индивидуална оферта (без цени)', 'price_from' => 'Цената е начална (показва се с „от“)', 'is_recommended' => 'Препоръчан пакет (само един)', 'is_public' => 'Показва се на сайта (в новия модел)', 'email_forwarding' => 'Настройка на фирмен имейл с препращане (Cloudflare Email Routing), когато е приложимо'] as $field => $label)
                    <label class="flex items-start gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="{{ $field }}" value="1" class="mt-1" @checked($errors->any() ? old($field) : $plan->$field)> <span>{{ $label }}</span>
                    </label>
                @endforeach
                <p class="text-sm text-gray-500">Препращането не е пощенска кутия и не включва SMTP. DNS и MX записите се настройват ръчно след съгласие на клиента.</p>
            </div>

            @foreach(['bg' => 'български', 'en' => 'английски'] as $lang => $language)
                <div class="space-y-3">
                    <div>
                        <label for="audience_{{ $lang }}" class="block text-sm font-medium text-gray-700 mb-2">За кого е ({{ $language }})</label>
                        <input type="text" name="audience_{{ $lang }}" id="audience_{{ $lang }}" value="{{ old("audience_$lang", $plan->audience[$lang] ?? '') }}" class="w-full px-3 py-2 border rounded-lg">
                    </div>
                    <div>
                        <label for="features_{{ $lang }}" class="block text-sm font-medium text-gray-700 mb-2">Включени услуги ({{ $language }}), по една на ред</label>
                        <textarea name="features_{{ $lang }}" id="features_{{ $lang }}" rows="6" class="w-full px-3 py-2 border rounded-lg">{{ old("features_$lang", implode("\n", $plan->features[$lang] ?? [])) }}</textarea>
                    </div>
                    <div>
                        <label for="limits_{{ $lang }}" class="block text-sm font-medium text-gray-700 mb-2">Лимити ({{ $language }}), по един на ред. „Етикет | стойност“ добавя ред в сравнението</label>
                        <textarea name="limits_{{ $lang }}" id="limits_{{ $lang }}" rows="4" class="w-full px-3 py-2 border rounded-lg">{{ old("limits_$lang", implode("\n", $plan->limits[$lang] ?? [])) }}</textarea>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8 flex justify-end gap-3">
            <a href="{{ route('admin.plans.index') }}" class="adm-btn ghost">Отказ</a>
            <button type="submit" class="adm-btn">Запази</button>
        </div>
    </form>
</div>
@endsection
