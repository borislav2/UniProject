@extends('admin.layout')

@section('title', 'Фирмени данни')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Фирмени данни</h2>
    <p class="text-sm text-gray-500 mt-1">Оставете празно, докато няма регистрирана фирма. Данните не се показват на сайта.</p>
</div>

<div class="adm-flash" role="status">Фактурирането и плащанията не са активни. Тук само се пазят настройките.</div>

<div class="bg-white rounded-lg shadow p-6">
    <form action="{{ route('admin.company.update') }}" method="POST" autocomplete="off">
        @csrf
        @method('PUT')

        @if($errors->any())<div class="adm-flash err" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="vat_status" class="block text-sm font-medium text-gray-700 mb-2">Регистрация по ДДС</label>
                <select name="vat_status" id="vat_status" class="w-full px-3 py-2 border rounded-lg">
                    @foreach(\App\Models\CompanyProfile::VAT_STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(old('vat_status', $company->vat_status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @foreach([
                'legal_name' => 'Юридическо наименование', 'eik' => 'ЕИК', 'vat_number' => 'ДДС номер', 'address' => 'Адрес',
                'representative' => 'Представител', 'iban' => 'IBAN', 'bank' => 'Банка',
                'invoice_prefix' => 'Фактуриране: префикс на номера', 'invoice_next_number' => 'Фактуриране: следващ номер',
                'payment_term_days' => 'Фактуриране: срок за плащане (дни)', 'invoice_note' => 'Фактуриране: бележка под фактурата',
            ] as $field => $label)
                <div>
                    <label for="{{ $field }}" class="block text-sm font-medium text-gray-700 mb-2">{{ $label }}</label>
                    <input type="text" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $company->$field) }}" class="w-full px-3 py-2 border rounded-lg">
                </div>
            @endforeach
        </div>

        <div class="mt-8 flex justify-end">
            <button type="submit" class="adm-btn">Запази</button>
        </div>
    </form>
</div>
@endsection
