<?php

namespace App\Support\Subscription;

use App\Models\Plan;

/**
 * При включен абонаментен модел сменя САМО изрично изброените полета от съдържанието (config `creatium_subscription`) и
 * смята пакетите от PlanCatalog. Записите в админа и config файловете не се променят, изключването връща всичко.
 */
class ContentOverlay
{
    /** Стари цени, имена и обещания. Ползва се само за SEO override записите и за проверката, не за замяна. */
    public const STALE = '/€\s?(200|400|600|500|800|2 000|4 000|6 000)(?![\s.,]?\d)|Core Изграждане|Core Build|Pro Ускорение|Pro Accelerate|Enterprise Партньорство|Enterprise Partnership|капаро|60 дни|60 days|взимате всичко|first day|първия ден/u';

    /** Старият препоръчан пакет на демо сайт или бранш към новия план. */
    private const PACKAGES = [
        'Core Изграждане' => 'start', 'Core Build' => 'start',
        'Pro Ускорение' => 'business', 'Pro Accelerate' => 'business',
        'Enterprise Партньорство' => 'enterprise', 'Enterprise Partnership' => 'enterprise',
    ];

    public static function apply(string $top, string $locale, mixed $value): mixed
    {
        $locale = $locale === 'en' ? 'en' : 'bg';
        if ($top === 'plans') {
            return self::plans((array) $value, $locale);
        }

        foreach ((array) config("creatium_subscription.$locale") as $path => $replacement) {
            [$key, $rest] = array_pad(explode('.', $path, 2), 2, null);
            if ($key !== $top) {
                continue;
            }
            $replacement = self::fill($replacement);
            if ($rest === null) {
                $value = $replacement;
            } elseif (is_array($value) && data_get($value, $rest) !== null) {
                data_set($value, $rest, $replacement);
            }
        }

        // Демо сайтовете и браншовете препоръчват пакет по име, и в текста за него: само тези полета минават към новите имена.
        if (in_array($top, ['demos', 'industry_pages'], true) && is_array($value)) {
            $plans = PlanCatalog::plans()->keyBy('slug');
            $names = array_filter(array_map(fn ($slug) => $plans->get($slug)?->name, self::PACKAGES));
            foreach ($value as &$item) {
                foreach (['package.name', 'package.why'] as $path) {
                    if (is_string($text = data_get($item, $path))) {
                        data_set($item, $path, strtr($text, $names));
                    }
                }
                foreach ((array) ($item['faq'] ?? []) as $i => $pair) {
                    $item['faq'][$i] = array_map(fn ($t) => strtr($t, $names), (array) $pair);
                }
            }
            unset($item);
        }

        return $value;
    }

    private static function fill(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($v) => self::fill($v), $value);
        }

        return is_string($value) ? PlanCatalog::fill($value) : $value;
    }

    /** Блокът `plans` в същата форма, в която го четат чатът, llms.txt, услугите, презентацията, статиите и офертите. */
    private static function plans(array $plans, string $locale): array
    {
        $t = (array) config($locale === 'en' ? 'creatium_en.subscription' : 'creatium.subscription');
        $fixed = (array) config("creatium_subscription.$locale");
        $from = $locale === 'en' ? 'from' : 'от';
        $items = $cards = [];

        foreach (PlanCatalog::plans() as $plan) {
            /** @var Plan $plan */
            $points = PlanCatalog::included($plan, $locale);
            $limits = PlanCatalog::limitLines($plan, $locale);
            $all = array_merge($points, $limits);
            $short = array_merge(PlanCatalog::summary($plan, $locale), $limits);
            $price = $plan->is_custom ? $t['custom'] : ($plan->price_from ? $from . ' ' : '') . PlanCatalog::money($plan->monthly) . ($locale === 'en' ? ' / month' : ' / месец');
            $audience = (string) ($plan->audience[$locale] ?? '') ?: ($plan->is_custom ? $t['custom_text'] : '');
            $items[] = [
                'name' => $plan->name, 'badge' => $plan->is_recommended ? $t['recommended'] : '', 'highlighted' => $plan->is_recommended,
                'audience' => $audience, 'prices' => [$price], 'deposit' => '', 'year_total' => '', 'upgrade_note' => '',
                'button' => strtr($t['choose'], [':plan' => $plan->name]), 'card_items' => $short,
                'build_title' => $t['included'], 'build_items' => $all, 'monthly_title' => '', 'monthly_items' => [],
            ];
            $cards[] = [
                'name' => $plan->name, 'tag' => '', 'from' => $plan->is_custom || ! $plan->price_from ? '' : $from,
                'monthly' => $plan->is_custom ? null : $plan->monthly, 'yearly' => $plan->yearlyPrice(), 'audience' => $audience,
                'groups' => array_values(array_filter([
                    ['title' => $t['included'], 'points' => array_map(fn ($p) => ['title' => $p, 'text' => ''], $points)],
                    $limits ? ['title' => $t['limits'], 'points' => array_map(fn ($p) => ['title' => $p, 'text' => ''], $limits)] : null,
                ])),
            ];
        }

        return [
            'items' => $items,
            'g_items' => $cards,
            'guarantee' => [],
            'compare' => [],
            'compare_note' => '',
            'g_yearly_note' => $t['yearly_note'],
            'billing' => ['yearly_months' => (int) (PlanCatalog::plans()->first()?->yearly_months ?? 10), 'yearly_label' => $t['yearly_note'], 'note' => ''],
            'trust' => $fixed['plans_trust'] ?? [],
            'terms' => array_merge(self::fill($fixed['plans_terms'] ?? []), [
                ['title' => $t['not_included_title'], 'text' => implode(', ', $t['not_included']) . '.'],
            ]),
        ] + $plans;
    }
}
