<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Support\Iban;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function edit()
    {
        return view('admin.company.edit', ['company' => CompanyProfile::current()]);
    }

    public function update(Request $request)
    {
        $request->merge([
            'iban' => Iban::normalize($request->input('iban')),
            'vat_number' => Iban::normalize($request->input('vat_number')),
            'eik' => Iban::normalize($request->input('eik')),
        ]);

        $data = $request->validate([
            'legal_name' => 'nullable|string|max:255',
            'eik' => ['nullable', 'regex:/^(\d{9}|\d{13})$/'],
            'vat_status' => ['required', Rule::in(array_keys(CompanyProfile::VAT_STATUSES))],
            'vat_number' => ['nullable', 'regex:/^BG\d{9,10}$/', 'required_if:vat_status,registered', 'prohibited_if:vat_status,not_registered'],
            'address' => 'nullable|string|max:500',
            'representative' => 'nullable|string|max:255',
            'iban' => ['nullable', function ($attribute, $value, $fail) {
                if (! Iban::valid($value)) {
                    $fail('IBAN номерът не е валиден.');
                }
            }],
            'bank' => 'nullable|string|max:255',
            'invoice_prefix' => 'nullable|string|max:10',
            'invoice_next_number' => 'nullable|integer|min:1|max:9999999999',
            'payment_term_days' => 'nullable|integer|min:0|max:120',
            'invoice_note' => 'nullable|string|max:1000',
        ], [
            'eik.regex' => 'ЕИК е от 9 или 13 цифри.',
            'vat_number.regex' => 'ДДС номерът започва с BG и има 9 или 10 цифри.',
            'vat_number.required_if' => 'При регистрация по ДДС въведете ДДС номер.',
            'vat_number.prohibited_if' => 'Без регистрация по ДДС няма ДДС номер.',
        ]);

        $company = CompanyProfile::current();
        $company->fill($data + ['updated_by' => $request->user()->id])->save();

        return redirect()->route('admin.company.edit')->with('success', 'Фирмените данни са записани.');
    }
}
