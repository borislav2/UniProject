<?php

namespace App\Support\Subscription;

use Carbon\CarbonImmutable;

/**
 * Изчисленията на отчета „Първите 10“. Работи с редове плащания, не с базата: днес `client_payments` няма постоянен клиентски
 * идентификатор, план, вид плащане и възстановявания, затова истински клиенти и суми още не се броят (вижте admin/first-ten).
 *
 * Ред: client_id, plan_slug, billing_cycle, paid_on (Y-m-d), amount (евро), refunded (евро), is_test.
 */
class FirstTenReport
{
    public const CLIENT_GOAL = 10;

    public const MONEY_GOAL = 2000;

    /** Полетата, без които отчетът не може да брои реални плащания. */
    public const MISSING = [
        'Постоянен клиентски идентификатор (един клиент с няколко проекта)',
        'План (plan_slug) и вид плащане при всяко плащане',
        'Възстановени суми',
        'Отметка за тестов запис',
        'Връзка между запитване, оферта и плащане (за процент на конверсия)',
    ];

    /**
     * Нов клиент е този, чието първо потвърдено плащане изобщо е в периода и е по нов план. Сумите са неговите плащания в периода
     * минус възстановяванията. Клиент с изцяло върнати пари не се брои. Редове без идентификатор не се гадаят по име или имейл.
     *
     * @return array{clients:int, money:float, without_id:int, rows:array<int, array{client_id:string, plan:string, received:float, monthly_equivalent:?float}>}
     */
    public static function compute(array $payments, string $from, string $to, ?string $plan = null): array
    {
        $real = array_values(array_filter($payments, fn ($p) => empty($p['is_test'])));
        $withoutId = count(array_filter($real, fn ($p) => blank($p['client_id'] ?? null)));
        $byClient = [];
        foreach ($real as $p) {
            if (filled($p['client_id'] ?? null)) {
                $byClient[(string) $p['client_id']][] = $p;
            }
        }

        $rows = [];
        foreach ($byClient as $id => $list) {
            usort($list, fn ($a, $b) => strcmp($a['paid_on'], $b['paid_on']));
            $first = $list[0];
            $newPlan = filled($first['plan_slug'] ?? null) && ! str_starts_with($first['plan_slug'], 'legacy-');
            if (! $newPlan || $first['paid_on'] < $from || $first['paid_on'] > $to || ($plan && $first['plan_slug'] !== $plan)) {
                continue;
            }
            $received = 0.0;
            foreach ($list as $p) {
                if ($p['paid_on'] >= $from && $p['paid_on'] <= $to) {
                    $received += (float) $p['amount'] - (float) ($p['refunded'] ?? 0);
                }
            }
            if ($received <= 0) {
                continue;
            }
            $rows[] = [
                'client_id' => (string) $id,
                'plan' => $first['plan_slug'],
                'received' => round($received, 2),
                'monthly_equivalent' => ($first['billing_cycle'] ?? null) === 'yearly' ? round((float) $first['amount'] / 12, 2) : null,
            ];
        }

        return ['clients' => count($rows), 'money' => round(array_sum(array_column($rows, 'received')), 2), 'without_id' => $withoutId, 'rows' => $rows];
    }

    /** Измислени редове за макета. Никъде не се смесват с реалните числа. */
    public static function sample(): array
    {
        $day = fn (int $back) => CarbonImmutable::now()->subDays($back)->toDateString();

        return [
            ['client_id' => 'A', 'plan_slug' => 'start', 'billing_cycle' => 'monthly', 'paid_on' => $day(40), 'amount' => 39],
            ['client_id' => 'A', 'plan_slug' => 'start', 'billing_cycle' => 'monthly', 'paid_on' => $day(10), 'amount' => 39],
            ['client_id' => 'B', 'plan_slug' => 'business', 'billing_cycle' => 'yearly', 'paid_on' => $day(20), 'amount' => 790],
            ['client_id' => 'C', 'plan_slug' => 'pro', 'billing_cycle' => 'monthly', 'paid_on' => $day(5), 'amount' => 149, 'refunded' => 149],
        ];
    }
}
