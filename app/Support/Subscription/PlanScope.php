<?php

namespace App\Support\Subscription;

use App\Models\Plan;

/** Първоначалното попълване на услугите и лимитите. Пише само в празно поле за даден език, затова повторение не презаписва нищо. */
class PlanScope
{
    public static function fill(): int
    {
        $filled = 0;
        foreach (require database_path('data/subscription/plan-scope.php') as $slug => $scope) {
            if (! ($plan = Plan::query()->where('slug', $slug)->first())) {
                continue;
            }
            foreach ($scope as $field => $languages) {
                $value = $plan->{$field} ?? [];
                foreach ($languages as $locale => $lines) {
                    if (empty($value[$locale])) {
                        $value[$locale] = $lines;
                        $filled++;
                    }
                }
                $plan->{$field} = $value;
            }
            $plan->save();
        }

        return $filled;
    }
}
