<?php

namespace App\Support\Subscription;

use App\Models\Plan;
use App\Support\PlanBilling;
use Illuminate\Support\Collection;

/**
 * Единственият източник на цени, условия и изчисления за абонаментния модел. Страниците, формата, JSON-LD и калкулаторът
 * четат оттук. Калкулаторът в браузъра получава готовите резултати и не смята нищо сам.
 */
class PlanCatalog
{
    public const PERIODS = [12, 24, 36];

    /**
     * Търговските условия (срок, годишна отстъпка, откупуване, прекратяване, ДДС) още не са одобрени (SUBSCRIPTION-OPEN-QUESTIONS.md).
     * Докато е false, новият модел не се показва в production дори с CREATIUM_CATALOG=2027; нужна е нарочна промяна в кода.
     */
    public const TERMS_APPROVED = false;

    /** Правилата за редакциите и обхвата са проект. Докато не са одобрени, не се показват в production и не влизат в оферти. */
    public const RULES_APPROVED = false;

    public static function showRules(): bool
    {
        return self::RULES_APPROVED || ! app()->isProduction();
    }

    /**
     * Услугите на плана за кратък изглед. Когато планът съдържа всичко от предишния стандартен, показва „Всичко от X“ и само
     * новото. Ако администраторът промени списъците така, че това вече не е вярно, показва пълния списък.
     */
    public static function summary(Plan $plan, string $locale): array
    {
        $full = self::included($plan, $locale);
        $standard = self::plans()->where('is_custom', false)->values();
        $i = $standard->search(fn ($p) => $p->is($plan));
        if (! $i) {
            return $full;
        }
        $previous = $standard[$i - 1];
        $before = self::included($previous, $locale);
        if (! $before || array_diff($before, $full)) {
            return $full;
        }

        return array_values(array_merge(
            [strtr((string) config(($locale === 'en' ? 'creatium_en' : 'creatium') . '.subscription.all_from'), [':plan' => $previous->name])],
            array_diff($full, $before),
        ));
    }

    /** Публичният сайт ползва новия каталог само с изричния превключвател и в дизайн Г (другият дизайн остава със сегашните пакети). */
    public static function active(): bool
    {
        return config('creatium.catalog') === '2027' && (self::TERMS_APPROVED || ! app()->isProduction());
    }

    /** @return Collection<int, Plan> */
    public static function plans(): Collection
    {
        return Plan::query()->where('is_public', true)->orderBy('sort')->orderBy('id')->get();
    }

    public static function money(int $amount): string
    {
        return str_replace(PlanBilling::THIN_SPACE, "\u{00A0}", PlanBilling::money($amount));
    }

    /** Сума по плана, с „от“ / „from“ при начална цена (и за производните суми). Цената за откупуване е фиксирана и минава през money(). */
    public static function price(Plan $plan, int $amount): string
    {
        return ($plan->price_from ? (app()->getLocale() === 'en' ? 'from ' : 'от ') : '') . self::money($amount);
    }

    public static function lowestMonthly(): ?int
    {
        return self::plans()->where('is_custom', false)->min('monthly');
    }

    public static function minTerm(): int
    {
        return (int) (self::plans()->where('is_custom', false)->min('min_term_months') ?? 12);
    }

    /** Текст от `subscription.*` с попълнени :price (най-ниската месечна) и :months (минималният срок). */
    public static function fill(string $text): string
    {
        $price = self::lowestMonthly();

        return strtr($text, [':price' => $price === null ? '' : self::money($price), ':months' => (string) self::minTerm()]);
    }

    /**
     * Прогнозна сума за период. При откупуване абонаментът се брои само до края на минималния срок, после се добавя цената
     * за откупуване и нищо повече. Null при индивидуална оферта, период под минималния срок или откупуване без зададена цена.
     *
     * @return array{first:int, paid_months:int, subscription:int, saving:int, buyout:int, total:int}|null
     */
    public static function quote(Plan $plan, string $billing, int $months, bool $buyout): ?array
    {
        if ($plan->is_custom || $plan->monthly === null || $months < $plan->min_term_months || ($buyout && $plan->buyout_price === null)) {
            return null;
        }

        $paid = $buyout ? $plan->min_term_months : $months;
        if ($billing === PlanBilling::YEARLY) {
            $years = (int) ceil($paid / 12);
            $subscription = $years * $plan->yearlyPrice();
            $saving = max(0, $years * 12 * $plan->monthly - $subscription);
        } else {
            $subscription = $paid * $plan->monthly;
            $saving = 0;
        }
        $price = $buyout ? $plan->buyout_price : 0;

        $first = $billing === PlanBilling::YEARLY ? $plan->yearlyPrice() : $plan->monthly;

        return ['first' => $first, 'paid_months' => $paid, 'subscription' => $subscription, 'saving' => $saving, 'buyout' => $price, 'total' => $subscription + $price];
    }

    /** Всички възможни резултати за калкулатора, с ключ „slug|billing|months|buyout“ и готови за показване суми. */
    public static function matrix(): array
    {
        $matrix = [];
        foreach (self::plans() as $plan) {
            foreach ([PlanBilling::MONTHLY, PlanBilling::YEARLY] as $billing) {
                foreach (self::PERIODS as $months) {
                    foreach ([false, true] as $buyout) {
                        if ($q = self::quote($plan, $billing, $months, $buyout)) {
                            $matrix["{$plan->slug}|{$billing}|{$months}|" . (int) $buyout] = [
                                'first' => self::price($plan, $q['first']),
                                'subscription' => self::price($plan, $q['subscription']),
                                'saving' => $q['saving'] > 0 ? self::money($q['saving']) : null,
                                'buyout' => $buyout ? self::money($q['buyout']) : null,
                                'total' => self::price($plan, $q['total']),
                                'paid' => $q['paid_months'],
                            ];
                        }
                    }
                }
            }
        }

        return $matrix;
    }

    /** Лимитите на плана в езика: ред „Етикет | стойност“ дава ред в сравнението, ред без черта е само текст в картата. */
    public static function limits(Plan $plan, string $locale): array
    {
        return collect($plan->limits[$locale] ?? [])->map(function ($line) {
            [$label, $value] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');

            return ['label' => $label, 'value' => $value];
        })->all();
    }

    /** Включените услуги по плана: въведените в „Абонаментни планове“ и фирменият имейл. Едно място за всички изгледи. */
    public static function included(Plan $plan, string $locale): array
    {
        $t = (array) config($locale === 'en' ? 'creatium_en.subscription' : 'creatium.subscription');

        return array_values(array_merge($plan->features[$locale] ?? [], $plan->email_forwarding ? [$t['email']] : []));
    }

    /** Лимитите като редове „Етикет стойност“ (празен списък, докато не са въведени). */
    public static function limitLines(Plan $plan, string $locale): array
    {
        return array_map(fn ($l) => trim($l['label'] . ' ' . $l['value']), self::limits($plan, $locale));
    }

    /** OfferCatalog за JSON-LD. Индивидуалната оферта не получава измислена цена и затова няма Offer. */
    public static function schema(): ?array
    {
        $items = [];
        foreach (self::plans() as $plan) {
            if ($plan->is_custom || $plan->monthly === null) {
                continue;
            }
            $items[] = [
                '@type' => 'Service',
                'name' => $plan->name,
                'url' => lroute('packages'),
                'provider' => ['@id' => \App\Support\Schema::organizationId()],
                'offers' => ['@type' => 'Offer', 'priceCurrency' => 'EUR', 'url' => lroute('packages'), 'priceSpecification' => [
                    ['@type' => 'UnitPriceSpecification', ($plan->price_from ? 'minPrice' : 'price') => $plan->monthly, 'priceCurrency' => 'EUR', 'unitCode' => 'MON', 'billingDuration' => 'P1M'],
                    ['@type' => 'UnitPriceSpecification', ($plan->price_from ? 'minPrice' : 'price') => $plan->yearlyPrice(), 'priceCurrency' => 'EUR', 'unitCode' => 'ANN', 'billingDuration' => 'P1Y'],
                ]],
            ];
        }

        return $items ? [
            '@' . 'context' => 'https://schema.org',
            '@type' => 'OfferCatalog',
            'name' => ((array) site('subscription'))['title'] ?? '',
            'url' => lroute('packages'),
            'itemListElement' => $items,
        ] : null;
    }
}
