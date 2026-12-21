<?php

namespace App\Support\Finance;

use App\Models\Finance\Client;
use App\Models\Finance\Expense;
use App\Models\Finance\FundMove;
use App\Models\Finance\Payment;
use App\Models\Finance\Refund;
use App\Models\Finance\Subscription;
use App\Support\Subscription\FirstTenReport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Единственото място със сметките на финансовото табло. Тестовите записи не влизат в никоя сума. Приходите не са печалба.
 * Не издава фактури и не смята данъци.
 */
class Ledger
{
    public const FUNDS = ['registration' => 'Фонд за регистрация', 'advertising' => 'Фонд за реклама', 'reserve' => 'Резерв'];

    public const CATEGORIES = ['Хостинг и домейни', 'Софтуер и услуги', 'Реклама', 'Регистрация и такси', 'Подизпълнители', 'Друго'];

    public static function today(): string
    {
        return now('Europe/Sofia')->toDateString();
    }

    /** Получени, възстановени и чисти за периода, в центове. */
    public static function money(?string $from = null, ?string $to = null): array
    {
        $to ??= self::today();
        $between = fn ($q, string $column) => $q->when($from, fn ($q) => $q->whereDate($column, '>=', $from))->whereDate($column, '<=', $to);
        $received = (int) $between(Payment::query()->where('status', 'paid')->where('is_test', false)->whereRelation('client', 'is_test', false), 'received_on')->sum('amount_cents');
        $refunded = (int) $between(Refund::query()->whereHas('payment', fn ($q) => $q->where('is_test', false)->whereRelation('client', 'is_test', false)), 'refunded_on')->sum('amount_cents');

        return ['received' => $received, 'refunded' => $refunded, 'net' => $received - $refunded];
    }

    /** Свободни пари: получени минус върнати, минус разходи извън фондове, минус сложеното във фондове. */
    public static function available(): int
    {
        return self::money()['net']
            - (int) Expense::query()->where('is_test', false)->whereNull('fund')->sum('amount_cents')
            - (int) FundMove::query()->sum('amount_cents');
    }

    public static function fundBalance(string $fund): int
    {
        return (int) FundMove::query()->where('fund', $fund)->sum('amount_cents') - (int) Expense::query()->where('is_test', false)->where('fund', $fund)->sum('amount_cents');
    }

    /** MRR от действащите абонаменти (годишните / 12), ARR = 12 × MRR, и броят абонати. */
    public static function recurring(): array
    {
        // Само абонаменти, по които вече са дошли пари: записан, но неплатен абонамент не е приход.
        $active = Subscription::query()->where('status', 'active')->whereRelation('client', 'is_test', false)
            ->whereIn('id', Payment::query()->where('status', 'paid')->whereNotNull('subscription_id')->select('subscription_id'))->get();
        $mrr = (int) round($active->sum(fn (Subscription $s) => $s->monthlyCents()));

        return ['mrr' => $mrr, 'arr' => (int) round($active->sum(fn (Subscription $s) => $s->monthlyCents()) * 12), 'subscribers' => $active->pluck('client_id')->unique()->count()];
    }

    public static function expected(bool $overdue)
    {
        return Payment::query()->with('client')->where('status', 'expected')->where('is_test', false)->whereRelation('client', 'is_test', false)
            ->whereDate('due_on', $overdue ? '<' : '>=', self::today())->orderBy('due_on')->limit(50)->get();
    }

    /** Отчетът за новите платени клиенти от реалните плащания. */
    public static function newClients(?string $from = null, ?string $to = null, ?string $plan = null): array
    {
        $legacy = DB::table('client_payments')->join('projects', 'projects.id', '=', 'client_payments.project_id')->whereNotNull('projects.client_id')->pluck('projects.client_id')->flip();
        $rows = Payment::query()->with(['client', 'subscription', 'refunds'])->where('status', 'paid')->get()->map(fn (Payment $p) => [
            'client_id' => (string) $p->client_id,
            'type' => $p->type,
            'plan_slug' => $p->subscription?->plan_slug,
            'billing_cycle' => $p->billing_cycle,
            'paid_on' => $p->received_on->toDateString(),
            'amount' => $p->amount_cents / 100,
            'refunded' => $p->refunds->sum('amount_cents') / 100,
            'is_test' => $p->is_test || $p->client->is_test,
            'existing' => $p->client->is_existing || isset($legacy[$p->client_id]),
        ])->all();

        return FirstTenReport::compute($rows, $from ?? '2000-01-01', $to ?? self::today(), $plan);
    }

    /** Участниците в стартовата кампания: първите 10 нови клиенти, чието първо плащане е годишен абонамент, по дата. */
    public static function campaign(?string $from = null): array
    {
        $rows = collect(self::newClients($from)['rows'])->where('billing_cycle', 'yearly')->sortBy([['first_paid_on', 'asc'], ['client_id', 'asc']])->take(FirstTenReport::CLIENT_GOAL);
        $clients = Client::query()->whereIn('id', $rows->pluck('client_id'))->get()->keyBy('id');

        return $rows->map(fn ($row) => $row + ['client' => $clients[(int) $row['client_id']]])->values()->all();
    }

    /** Нов абонамент с първата очаквана вноска (при подписване). Повторно изпратена форма връща същия. */
    public static function subscribe(array $data): Subscription
    {
        return DB::transaction(function () use ($data) {
            if ($existing = Subscription::query()->where('reference', $data['reference'])->first()) {
                return $existing;
            }
            $subscription = Subscription::create($data);
            self::expect($subscription, $subscription->started_on->toDateString());

            return $subscription;
        });
    }

    private static function expect(Subscription $s, string $due): void
    {
        Payment::query()->firstOrCreate(['reference' => "sub:{$s->id}:{$due}"], [
            'client_id' => $s->client_id, 'project_id' => $s->project_id, 'subscription_id' => $s->id, 'type' => 'subscription',
            'billing_cycle' => $s->billing_cycle, 'amount_cents' => $s->amount_cents, 'due_on' => $due, 'status' => 'expected',
            'is_test' => (bool) $s->client->is_test,
        ]);
    }

    /** Отбелязва получени пари. Следващата вноска по действащ абонамент става очаквана; откупуването приключва абонамента. */
    public static function markPaid(Payment $payment, string $receivedOn): void
    {
        DB::transaction(function () use ($payment, $receivedOn) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'expected') {
                return;
            }
            $payment->update(['status' => 'paid', 'received_on' => $receivedOn]);
            $s = $payment->subscription;
            if (! $s || $s->status !== 'active') {
                return;
            }
            if ($payment->type === 'subscription') {
                $due = CarbonImmutable::parse($payment->due_on ?? $receivedOn);
                self::expect($s, ($s->billing_cycle === 'yearly' ? $due->addYearNoOverflow() : $due->addMonthNoOverflow())->toDateString());
            } elseif ($payment->type === 'buyout') {
                self::end($s, $receivedOn, 'bought_out');
            }
        });
    }

    /** Край на абонамент: бъдещите очаквани вноски се отменят, получените остават. Неустойки не се начисляват. */
    public static function end(Subscription $s, string $on, string $status = 'ended'): void
    {
        $s->update(['status' => $status, 'ended_on' => $on]);
        Payment::query()->where('subscription_id', $s->id)->where('type', 'subscription')->where('status', 'expected')->whereDate('due_on', '>=', $on)
            ->get()->each->update(['status' => 'cancelled']);
    }

    public static function refund(Payment $payment, int $cents, string $on, string $reference, ?string $note = null): Refund
    {
        return DB::transaction(function () use ($payment, $cents, $on, $reference, $note) {
            if ($existing = Refund::query()->where('reference', $reference)->first()) {
                return $existing;
            }
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($cents < 1 || $cents > $payment->refundableCents()) {
                throw ValidationException::withMessages(['amount' => 'Възстановяването не може да надвишава получената и още невърната сума.']);
            }

            return Refund::create(['payment_id' => $payment->id, 'amount_cents' => $cents, 'refunded_on' => $on, 'reference' => $reference, 'note' => $note]);
        });
    }

    /** Захранване или връщане на фонд само с реално налични пари, без двойно броене. */
    public static function move(string $fund, int $cents, string $on, string $reference, ?string $note = null): void
    {
        DB::transaction(function () use ($fund, $cents, $on, $reference, $note) {
            if (FundMove::query()->where('reference', $reference)->exists()) {
                return;
            }
            if ($cents > 0 && $cents > self::available()) {
                throw ValidationException::withMessages(['amount' => 'Няма толкова свободни пари.']);
            }
            if ($cents === 0 || ($cents < 0 && -$cents > self::fundBalance($fund))) {
                throw ValidationException::withMessages(['amount' => 'Във фонда няма толкова пари.']);
            }
            FundMove::create(['fund' => $fund, 'amount_cents' => $cents, 'moved_on' => $on, 'reference' => $reference, 'note' => $note]);
        });
    }
}
