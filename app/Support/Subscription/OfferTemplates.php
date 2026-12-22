<?php

namespace App\Support\Subscription;

use App\Support\OnlineOffers;

/** Новите клиентски оферти по абонаментния модел: четирите плана с цени и условия от PlanCatalog. Старите изпратени писма не се пипат. */
class OfferTemplates
{
    public static function apply(array $templates): array
    {
        $plans = PlanCatalog::plans()->values();
        $base = $templates['offer-active'];
        $offers = [];

        foreach (OnlineOffers::SUBSCRIPTION_TEMPLATES as $key => $index) {
            if (! ($plan = $plans->get($index))) {
                continue;
            }
            $price = $plan->is_custom ? null : PlanCatalog::price($plan, $plan->monthly);
            $fields = $base['fields'];
            $set = function (string $field, string $value) use (&$fields) {
                if (isset($fields[$field])) {
                    $fields[$field]['default'] = $value;
                }
            };
            $set('price', '');
            $set('monthly_price', $plan->is_custom ? 'по оферта' : ($plan->price_from ? 'от ' : '') . $plan->monthly);
            $set('monthly_label', $plan->is_custom ? 'Индивидуална оферта' : 'Месечен абонамент');
            $set('payment', 'Без първоначална такса. Първата вноска е при подписване.');
            $set('yearly_terms', $plan->is_custom ? '' : 'Абонаментът за година напред е ' . PlanCatalog::price($plan, $plan->yearlyPrice()) . ', тоест 10 месечни такси за 12 месеца.');
            $set('subscription_terms', $plan->is_custom ? '' : "Минимален срок {$plan->min_term_months} месеца, после месец за месец с 30 дни предизвестие. Домейнът се плаща от Вас. Откупуване след срока за " . PlanCatalog::money((int) $plan->buyout_price) . '. Отделно се договарят ' . implode(', ', (array) config('creatium.subscription.not_included')) . '.');
            $set('guarantee', '');
            $set('outcomes', implode("\n", array_merge(PlanCatalog::included($plan, 'bg'), PlanCatalog::limitLines($plan, 'bg'))));
            $set('deadline', 'Уточняваме заедно, според обхвата');
            $set('ps', '');

            $offers[$key] = [
                'label' => 'Оферта: ' . $plan->name,
                'description' => $plan->name . ($price ? ": $price на месец, абонамент." : ': индивидуална оферта.') . ' Всичко се редактира преди изпращане.',
                'subject' => 'Предложение за {business} | Creatium Lab',
                'package' => $key === 'offer-pro' ? 'active' : $templates[$key]['package'],
                'fields' => $fields,
            ] + ($templates[$key] ?? $base);
        }

        $out = [];
        foreach ($templates as $key => $template) {
            if (isset($offers[$key]) || isset(OnlineOffers::SUBSCRIPTION_TEMPLATES[$key])) {
                continue;
            }
            $out[$key] = $template;
        }
        if (isset($out['inquiry-reply'])) {
            $out['inquiry-reply']['description'] = 'Първи отговор: подходът ни, въпроси към клиента, плановете и какво следва.';
        }

        return array_slice($out, 0, 1, true) + $offers + $out;
    }
}
