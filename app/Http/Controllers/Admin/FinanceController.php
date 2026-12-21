<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Finance\Client;
use App\Models\Finance\Expense;
use App\Models\Finance\Payment;
use App\Models\Finance\Subscription;
use App\Models\Plan;
use App\Models\Project;
use App\Support\Finance\Goals;
use App\Support\Finance\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Финансовото табло и записите към него. Само роля admin (маршрутите). Нищо не плаща и не издава фактури. */
class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $from = $filters['from'] ?? config('creatium.campaign_start');
        $to = $filters['to'] ?? Ledger::today();
        $new = Ledger::newClients($from, null);
        $goals = Goals::get();

        return view('admin.finance.index', [
            'from' => $from, 'to' => $to,
            'money' => Ledger::money($from, $to),
            'recurring' => Ledger::recurring(),
            'newClients' => Ledger::newClients($from, $to)['clients'],
            'legacyMrr' => (int) round(Project::subscribers()->whereNull('client_id')->sum('monthly_fee') * 100),
            'available' => Ledger::available(),
            'progress' => [
                ['label' => Goals::LABELS['clients'], 'now' => $new['clients'], 'goal' => $goals['clients'], 'money' => false],
                ['label' => Goals::LABELS['receipts'], 'now' => $new['money'], 'goal' => $goals['receipts'], 'money' => true],
                ['label' => Goals::LABELS['registration'], 'now' => Ledger::fundBalance('registration') / 100, 'goal' => $goals['registration'], 'money' => true],
                ['label' => Goals::LABELS['advertising'], 'now' => Ledger::fundBalance('advertising') / 100, 'goal' => $goals['advertising'], 'money' => true],
            ],
            'goals' => $goals,
            'funds' => collect(Ledger::FUNDS)->map(fn ($label, $key) => ['label' => $label, 'balance' => Ledger::fundBalance($key)]),
            'upcoming' => Ledger::expected(false),
            'overdue' => Ledger::expected(true),
            'expenses' => Expense::query()->where('is_test', false)->whereDate('spent_on', '>=', $from ?? '2000-01-01')->whereDate('spent_on', '<=', $to)
                ->groupBy('category')->selectRaw('category, sum(amount_cents) as total')->pluck('total', 'category'),
        ]);
    }

    public function clients()
    {
        return view('admin.finance.clients', [
            'clients' => Client::query()->with(['subscriptions', 'payments.refunds'])->orderByDesc('id')->paginate(20),
            'plans' => Plan::query()->orderBy('sort')->get(),
            'projects' => Project::query()->whereNull('client_id')->orderByDesc('id')->limit(100)->get(['id', 'name']),
        ]);
    }

    public function storeClient(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255', 'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:40',
            'project_id' => 'nullable|exists:projects,id', 'reference' => 'required|string|max:64',
        ]);
        $client = Client::query()->firstOrCreate(['reference' => $data['reference']], [
            'name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null,
            'is_existing' => $request->boolean('is_existing'), 'is_test' => $request->boolean('is_test'),
        ]);
        if (! empty($data['project_id'])) {
            Project::query()->whereKey($data['project_id'])->whereNull('client_id')->update(['client_id' => $client->id]);
        }

        return back()->with('success', 'Клиент №' . $client->id . ' е записан.');
    }

    public function linkProject(Request $request, Client $client)
    {
        $data = $request->validate(['project_id' => 'required|exists:projects,id']);
        Project::query()->whereKey($data['project_id'])->whereNull('client_id')->update(['client_id' => $client->id]);

        return back()->with('success', 'Проектът е свързан.');
    }

    public function storeSubscription(Request $request, Client $client)
    {
        $data = $request->validate([
            'plan_slug' => ['required', Rule::exists('plans', 'slug')], 'billing_cycle' => 'required|in:monthly,yearly',
            'amount' => 'required|numeric|min:0.01|max:1000000', 'started_on' => 'required|date',
            'project_id' => ['nullable', Rule::exists('projects', 'id')->where('client_id', $client->id)], 'reference' => 'required|string|max:64',
        ]);
        Ledger::subscribe([
            'client_id' => $client->id, 'project_id' => $data['project_id'] ?? null, 'plan_slug' => $data['plan_slug'],
            'billing_cycle' => $data['billing_cycle'], 'amount_cents' => self::cents($data['amount']), 'started_on' => $data['started_on'],
            'min_term_months' => Plan::query()->where('slug', $data['plan_slug'])->value('min_term_months'), 'reference' => $data['reference'],
        ]);

        return back()->with('success', 'Абонаментът е записан с първа очаквана вноска.');
    }

    public function endSubscription(Request $request, Subscription $subscription)
    {
        $data = $request->validate(['ended_on' => 'required|date']);
        abort_unless($subscription->status === 'active', 422);
        Ledger::end($subscription, $data['ended_on']);

        return back()->with('success', 'Абонаментът е приключен. Бъдещите очаквани вноски са отменени, неустойки не се начисляват.');
    }

    /** Еднократна услуга или откупуване; „получено“ го записва направо като платено. */
    public function storePayment(Request $request, Client $client)
    {
        $data = $request->validate([
            'type' => 'required|in:one_off,buyout', 'amount' => 'required|numeric|min:0.01|max:1000000', 'due_on' => 'required|date',
            'subscription_id' => ['nullable', 'required_if:type,buyout', Rule::exists('subscriptions', 'id')->where('client_id', $client->id)],
            'note' => 'nullable|string|max:255', 'reference' => 'required|string|max:64',
        ]);
        $payment = Payment::query()->firstOrCreate(['reference' => $data['reference']], [
            'client_id' => $client->id, 'subscription_id' => $data['subscription_id'] ?? null, 'type' => $data['type'], 'billing_cycle' => 'once',
            'amount_cents' => self::cents($data['amount']), 'due_on' => $data['due_on'], 'note' => $data['note'] ?? null, 'is_test' => $client->is_test,
        ]);
        if ($request->boolean('received')) {
            Ledger::markPaid($payment, $data['due_on']);
        }

        return back()->with('success', 'Плащането е записано.');
    }

    public function receive(Request $request, Payment $payment)
    {
        $data = $request->validate(['received_on' => 'required|date|before_or_equal:' . Ledger::today()]);
        Ledger::markPaid($payment, $data['received_on']);

        return back()->with('success', 'Отбелязано като получено.');
    }

    public function refund(Request $request, Payment $payment)
    {
        $data = $request->validate(['amount' => 'required|numeric|min:0.01', 'refunded_on' => 'required|date', 'note' => 'nullable|string|max:255', 'reference' => 'required|string|max:64']);
        Ledger::refund($payment, self::cents($data['amount']), $data['refunded_on'], $data['reference'], $data['note'] ?? null);

        return back()->with('success', 'Възстановяването е записано.');
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(Ledger::CATEGORIES)], 'amount' => 'required|numeric|min:0.01|max:1000000', 'spent_on' => 'required|date',
            'fund' => ['nullable', Rule::in(array_keys(Ledger::FUNDS))], 'note' => 'nullable|string|max:255', 'reference' => 'required|string|max:64',
        ]);
        DB::transaction(function () use ($data, $request) {
            if (Expense::query()->where('reference', $data['reference'])->exists()) {
                return;
            }
            $cents = self::cents($data['amount']);
            if (! empty($data['fund']) && ! $request->boolean('is_test') && $cents > Ledger::fundBalance($data['fund'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Във фонда няма толкова пари.']);
            }
            Expense::create(['category' => $data['category'], 'amount_cents' => $cents, 'spent_on' => $data['spent_on'], 'fund' => $data['fund'] ?? null,
                'note' => $data['note'] ?? null, 'is_test' => $request->boolean('is_test'), 'reference' => $data['reference']]);
        });

        return back()->with('success', 'Разходът е записан.');
    }

    public function moveFund(Request $request)
    {
        $data = $request->validate(['fund' => ['required', Rule::in(array_keys(Ledger::FUNDS))], 'amount' => 'required|numeric', 'reference' => 'required|string|max:64', 'note' => 'nullable|string|max:255']);
        Ledger::move($data['fund'], (int) round((float) $data['amount'] * 100), Ledger::today(), $data['reference'], $data['note'] ?? null);

        return back()->with('success', 'Фондът е обновен.');
    }

    public function goals(Request $request)
    {
        Goals::set($request->validate(array_map(fn () => 'required|integer|min:1|max:1000000', Goals::DEFAULTS)));

        return back()->with('success', 'Целите са записани.');
    }

    public function bonus(Request $request, Client $client)
    {
        $data = $request->validate([
            'bonus_minutes' => 'required|integer|min:1|max:30', 'bonus_note' => 'required|string|max:3000', 'bonus_done_on' => 'required|date',
        ], ['bonus_minutes.max' => 'Прегледът е до 30 минути.']);
        abort_unless(in_array($client->id, array_column(Ledger::campaign(config('creatium.campaign_start')), 'client_id')), 422);
        $client->update($data + ['bonus_status' => 'done']);

        return back()->with('success', 'Прегледът е отбелязан.');
    }

    private static function cents(string|float|int $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public static function reference(): string
    {
        return (string) Str::uuid();
    }
}
