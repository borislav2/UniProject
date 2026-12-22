<?php

namespace App\Support\Seo;

use App\Support\Content;
use App\Support\GPlans;
use App\Support\PlanBilling;

/**
 * Цени в статия, без твърдо написани суми (SEO фаза 1, 21.12.2026). В тялото на статия (Markdown) може да има заместители,
 * които се попълват при показване от същия източник като /paketi (`plans.g_items`, `plans.billing`), на езика на страницата:
 *
 *  [[plans_table]]        таблица с пакетите, цена на месец и на година
 *  [[plan:N:monthly]]     „€200“   (N е номерът на пакета от нула; също yearly, name, label, from, price_line)
 *  [[plan_includes:N]]    какво включва пакетът, по групи
 *  [[free_months]]        колко месеца са безплатни при годишно плащане
 *  [[price:X]]            готов блок от статията за цената според каталога (answer, types, payments, faq), вж. PriceBlocks
 *
 * Така цената в статията се сменя там, където се сменя на сайта, и никога не остава стара. Непознат или липсващ заместител
 * (например пакет без цена) се маха заедно с мястото си: по-добре празно, отколкото измислена сума. Статия без заместители
 * не се пипа. Само за показване: записаният в базата текст остава какъвто е.
 */
class PostPlaceholders
{
    public static function has(?string $markdown): bool
    {
        return $markdown !== null && str_contains($markdown, '[[') && preg_match('/\[\[(plans_table|subscription_table|price:|plan:|plan_includes:|free_months)/', $markdown) === 1;
    }

    /** Общите суми за 12, 24 и 36 месеца по план, от PlanCatalog. Без включен нов модел редът остава празен. */
    private static function subscriptionTable(bool $en): string
    {
        $catalog = \App\Support\Subscription\PlanCatalog::class;
        if (! $catalog::active()) {
            return '';
        }
        $head = $en ? '| Package | 12 months | 24 months | 36 months | With a buyout |' : '| Пакет | 12 месеца | 24 месеца | 36 месеца | С откупуване |';
        $rows = [$head, '| --- | --- | --- | --- | --- |'];
        foreach ($catalog::plans()->where('is_custom', false) as $plan) {
            $cells = [];
            foreach ($catalog::PERIODS as $months) {
                $q = $catalog::quote($plan, 'monthly', $months, false);
                $cells[] = $q ? $catalog::price($plan, $q['total']) : '';
            }
            $buy = $catalog::quote($plan, 'monthly', $plan->min_term_months, true);
            $rows[] = '| ' . $plan->name . ' | ' . implode(' | ', $cells) . ' | ' . ($buy ? $catalog::price($plan, $buy['total']) : '') . ' |';
        }

        return implode("\n", $rows);
    }

    public static function expand(?string $markdown, ?string $locale = null): string
    {
        $markdown = (string) $markdown;
        if (! self::has($markdown)) {
            return $markdown;
        }
        $locale ??= app()->getLocale();
        $plans = (array) app(Content::class)->get('plans', $locale);
        $cards = GPlans::cards($plans);
        $months = PlanBilling::config($plans)['yearly_months'];
        $en = $locale === 'en';

        $markdown = (string) preg_replace_callback('/\[\[price:(\w+)\]\]/', fn ($m) => PriceBlocks::render($m[1], $locale), $markdown);
        $markdown = str_replace('[[free_months]]', (string) (12 - $months), $markdown);
        $markdown = str_replace('[[plans_table]]', self::table($cards, $en), $markdown);
        $markdown = str_replace('[[subscription_table]]', self::subscriptionTable($en), $markdown);
        $markdown = preg_replace_callback('/\[\[plan_includes:(\d+)\]\]/', fn ($m) => self::includes($cards[(int) $m[1]] ?? null), $markdown);

        return (string) preg_replace_callback('/\[\[plan:(\d+):(\w+)\]\]/', function ($m) use ($cards) {
            $card = $cards[(int) $m[1]] ?? null;

            return $card ? (string) match ($m[2]) {
                'monthly' => $card['monthly'] ?? '',
                'yearly' => $card['yearly'] ?? '',
                'name' => $card['name'],
                'label' => GPlans::label($card),
                'from' => $card['from'] ?? '',
                'price_line' => GPlans::priceLine($card),
                default => '',
            } : '';
        }, $markdown);
    }

    /**
     * Кратък текст извън статия (отговор на въпрос, мета описание). Празно „от“ не оставя двоен интервал.
     */
    public static function inline(?string $text): string
    {
        $text = (string) $text;

        return self::has($text) ? (string) preg_replace('/ {2,}/', ' ', self::expand($text)) : $text;
    }

    /** @param list<array<string, mixed>> $cards */
    private static function table(array $cards, bool $en): string
    {
        $rows = [];
        foreach ($cards as $card) {
            if (blank($card['monthly'] ?? null)) {
                continue;
            }
            $from = filled($card['from'] ?? null) ? $card['from'] . ' ' : '';
            $rows[] = '| ' . GPlans::label($card) . ' | ' . $from . $card['monthly'] . ' | ' . (filled($card['yearly'] ?? null) ? $from . $card['yearly'] : '') . ' |';
        }
        if ($rows === []) {
            return '';
        }

        return implode("\n", array_merge([
            $en ? '| Package | Per month | Per year, paid yearly |' : '| Пакет | На месец | На година при годишно плащане |',
            '| --- | --- | --- |',
        ], $rows));
    }

    /** @param array<string, mixed>|null $card */
    private static function includes(?array $card): string
    {
        if (! $card || $card['groups'] === []) {
            return '';
        }

        return implode("\n", array_map(
            fn ($group) => '- **' . $group['title'] . '** ' . implode(', ', array_map(fn ($p) => rtrim((string) $p['title'], '.'), $group['points'])) . '.',
            $card['groups']
        ));
    }
}
