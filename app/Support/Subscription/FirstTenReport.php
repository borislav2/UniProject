<?php

namespace App\Support\Subscription;

use Carbon\CarbonImmutable;

/**
 * Правилото „нов платил клиент“. Редовете идват от Finance\Ledger (клиент, вид, план, дата, евро).
 *
 * Ред: client_id, type, plan_slug, billing_cycle, paid_on (Y-m-d), amount, refunded, is_test, existing.
 */
class FirstTenReport
{
    public const CLIENT_GOAL = 10;

    public const MONEY_GOAL = 2000;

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
            // Стар клиент: отбелязан като такъв или с каквото и да е плащане преди периода.
            if ($list[0]['paid_on'] < $from || array_filter($list, fn ($p) => ! empty($p['existing']))) {
                continue;
            }
            $first = null;
            foreach ($list as $p) {
                if (($p['type'] ?? 'subscription') === 'subscription') {
                    $first = $p;
                    break;
                }
            }
            $newPlan = $first && filled($first['plan_slug'] ?? null) && ! str_starts_with($first['plan_slug'], 'legacy-');
            if (! $newPlan || $first['paid_on'] > $to || ($plan && $first['plan_slug'] !== $plan)) {
                continue;
            }
            $received = 0.0;
            foreach ($list as $p) {
                if ($p['paid_on'] <= $to) {
                    $received += (float) $p['amount'] - (float) ($p['refunded'] ?? 0);
                }
            }
            if ($received <= 0) {
                continue;
            }
            $rows[] = [
                'client_id' => (string) $id,
                'plan' => $first['plan_slug'],
                'billing_cycle' => $first['billing_cycle'] ?? null,
                'first_paid_on' => $first['paid_on'],
                'received' => round($received, 2),
                'monthly_equivalent' => ($first['billing_cycle'] ?? null) === 'yearly' ? round((float) $first['amount'] / 12, 2) : null,
            ];
        }

        return ['clients' => count($rows), 'money' => round(array_sum(array_column($rows, 'received')), 2), 'without_id' => $withoutId, 'rows' => $rows];
    }
}
