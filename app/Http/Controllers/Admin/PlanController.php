<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlanController extends Controller
{
    public function index()
    {
        return view('admin.plans.index', ['plans' => Plan::query()->orderBy('sort')->orderBy('id')->get()]);
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.edit', ['plan' => $plan]);
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'monthly' => 'nullable|required_without:is_custom|integer|min:1|max:100000',
            'yearly' => 'nullable|integer|min:1|max:1000000',
            'yearly_months' => 'required|integer|min:1|max:12',
            'buyout_price' => 'nullable|integer|min:0|max:1000000',
            'min_term_months' => 'required|integer|in:12,24,36',
            'sort' => 'required|integer|min:0|max:100',
            'audience_bg' => 'nullable|string|max:500', 'audience_en' => 'nullable|string|max:500',
            'features_bg' => 'nullable|string|max:5000', 'features_en' => 'nullable|string|max:5000',
            'limits_bg' => 'nullable|string|max:2000', 'limits_en' => 'nullable|string|max:2000',
        ], ['monthly.required_without' => 'Въведете месечна цена или отбележете индивидуална оферта.']);

        $lines = fn (string $key) => array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) ($data[$key] ?? ''))), 'filled'));
        $custom = $request->boolean('is_custom');

        DB::transaction(function () use ($request, $plan, $data, $lines, $custom) {
            if ($request->boolean('is_recommended')) {
                Plan::query()->whereKeyNot($plan->id)->update(['is_recommended' => false]);
            }
            $plan->update([
                'name' => $data['name'],
                // Индивидуалната оферта няма цени.
                'monthly' => $custom ? null : ($data['monthly'] ?? null),
                'yearly' => $custom ? null : ($data['yearly'] ?? null),
                'buyout_price' => $custom ? null : ($data['buyout_price'] ?? null),
                'yearly_months' => $data['yearly_months'],
                'min_term_months' => $data['min_term_months'],
                'sort' => $data['sort'],
                'is_custom' => $custom,
                'price_from' => ! $custom && $request->boolean('price_from'),
                'is_recommended' => $request->boolean('is_recommended'),
                'is_public' => $request->boolean('is_public'),
                'email_forwarding' => $request->boolean('email_forwarding'),
                'audience' => ['bg' => trim((string) ($data['audience_bg'] ?? '')), 'en' => trim((string) ($data['audience_en'] ?? ''))],
                'features' => ['bg' => $lines('features_bg'), 'en' => $lines('features_en')],
                'limits' => ['bg' => $lines('limits_bg'), 'en' => $lines('limits_en')],
            ]);
        });

        return redirect()->route('admin.plans.index')->with('success', 'Планът „' . $plan->name . '“ е записан.');
    }
}
