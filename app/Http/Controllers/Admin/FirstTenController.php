<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientOffer;
use App\Models\Project;
use App\Support\Subscription\FirstTenReport;
use App\Support\Subscription\PlanCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class FirstTenController extends Controller
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'plan' => 'nullable|string|max:40']);
        $configured = config('creatium.campaign_start');
        $from = $filters['from'] ?? $configured;
        $to = $filters['to'] ?? now('Europe/Sofia')->toDateString();
        $plan = $filters['plan'] ?? null;

        // Реални числа: само това, което е записано надеждно. Тестовите адреси (example.*) не се броят.
        $period = fn ($query) => $query
            ->when($from, fn ($q) => $q->where('created_at', '>=', CarbonImmutable::parse($from, 'Europe/Sofia')->startOfDay()->utc()))
            ->where('created_at', '<=', CarbonImmutable::parse($to, 'Europe/Sofia')->endOfDay()->utc());
        $inquiries = $period(Project::query()->where('source', 'website')->whereNotNull('price_catalog'))
            ->where(fn ($q) => $q->whereNull('client_email')->orWhere('client_email', 'not like', '%@example.%'))
            ->when($plan, fn ($q) => $q->where('plan_slug', $plan))->count();
        $offers = $plan ? null : $period(ClientOffer::query())->count();

        $sampleFrom = CarbonImmutable::now()->subDays(60)->toDateString();

        return view('admin.first-ten', [
            'from' => $from, 'to' => $to, 'plan' => $plan, 'configured' => $configured,
            'plans' => PlanCatalog::plans(),
            'inquiries' => $inquiries,
            'offers' => $offers,
            'sample' => FirstTenReport::compute(FirstTenReport::sample(), $sampleFrom, CarbonImmutable::now()->toDateString()),
        ]);
    }
}
