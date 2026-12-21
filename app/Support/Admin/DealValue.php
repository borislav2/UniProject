<?php

namespace App\Support\Admin;

use App\Models\Project;
use App\Support\Content;
use App\Support\GPlans;
use App\Support\Plans;

/**
 * Очаквана месечна сума на запитване. Предложението идва от пакета, който клиентът е избрал (услуга „Оферта за Core Изграждане“
 * или старото „Оферта: Стартов двигател“), с месечната цена от `plans.g_items` (500, 800, „от“ 1 200). При няколко пакета се взема
 * най-ниската. Предложението се показва в полето като подсказка и никога не се записва само: сумата е това, което екипът въведе.
 */
class DealValue
{
    /** Предложената месечна сума в евро или null, когато в запитването няма разпознат пакет. */
    public static function suggestion(Project $project): ?int
    {
        $service = (string) $project->service;
        if (! preg_match('/^Оферта(?::| за)\s+(.+)$/u', $service, $m)) {
            return null;
        }
        $values = [];
        foreach (preg_split('/\s*,\s*/u', trim($m[1])) as $part) {
            $wanted = Plans::normalize($part);
            foreach (self::cards() as $card) {
                if (in_array($wanted, $card['names'], true)) {
                    $values[] = $card['monthly'];
                }
            }
        }

        return $values ? min($values) : null;
    }

    /** Сумата, с която запитването се брои: въведената, иначе нищо (предложението не се брои). */
    public static function entered(Project $project): ?int
    {
        return $project->expected_monthly;
    }

    /** „€200“ за показване. */
    public static function money(int $amount): string
    {
        return '€' . number_format($amount, 0, ',', ' ');
    }

    private static function cards(): array
    {
        // Плановете на абонаментния модел се разпознават по точното си име; старите пакети запазват старите си суми.
        $subscription = \App\Models\Plan::query()->whereNotNull('monthly')->get()
            ->map(fn ($plan) => ['names' => [Plans::normalize($plan->name)], 'monthly' => (int) $plan->monthly])->all();

        return collect(GPlans::cards(app(Content::class)->withDefaults('plans', 'bg')))
            ->filter(fn ($card) => ($card['monthly_n'] ?? null) !== null)
            ->map(fn ($card) => [
                'names' => array_values(array_unique([Plans::normalize(GPlans::label($card)), Plans::normalize($card['name'])])),
                'monthly' => (int) $card['monthly_n'],
            ])->values()->concat($subscription)->all();
    }
}
