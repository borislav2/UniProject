<?php

namespace App\Support\Seo;

use App\Support\Content;
use App\Support\GPlans;
use App\Support\Subscription\PlanCatalog;

/**
 * Частите от статията за цената, които са различни при двата модела (SEO фаза 3): заместителите [[price:answer]],
 * [[price:types]], [[price:payments]] и [[price:faq]]. Условията и имената идват от активния каталог, а сумите от същите
 * източници като /paketi. Затова при legacy никога не се показват новите цени, а при новия модел старите.
 */
class PriceBlocks
{
    public static function render(string $name, string $locale): string
    {
        $locale = $locale === 'en' ? 'en' : 'bg';
        $cards = GPlans::cards((array) app(Content::class)->get('plans', $locale));
        $cards = array_values(array_filter($cards, fn ($c) => $c['monthly_n'] !== null));
        if ($cards === []) {
            return '';
        }
        $new = PlanCatalog::active();

        return match ($name) {
            'answer' => self::answer($cards, $locale, $new),
            'types' => self::types($cards, $locale, $new),
            'payments' => self::payments($cards, $locale, $new),
            'faq' => self::faq($cards, $locale, $new),
            default => '',
        };
    }

    /** „от €200“ / „€39“: началната дума идва от самия план. */
    private static function sum(array $card, ?int $amount): string
    {
        $from = filled($card['from'] ?? null) ? $card['from'] . ' ' : '';

        return $from . PlanCatalog::money((int) $amount);
    }

    private static function answer(array $cards, string $locale, bool $new): string
    {
        $c = $cards[0];
        $m = self::sum($c, $c['monthly_n']);
        $y = self::sum($c, $c['yearly_n']);
        $label = GPlans::label($c);
        if ($new) {
            $term = PlanCatalog::minTerm();

            return $locale === 'en'
                ? "A website with us starts **$m a month** (the $label plan), or $y a year when paid yearly. There is no upfront fee and the minimum term is $term months. The domain, the advertising budget and paid outside services are paid separately."
                : "Изработката на сайт при нас започва **$m на месец** (план $label), или $y на година при годишно плащане. Няма първоначална такса, а минималният срок е $term месеца. Домейнът, рекламният бюджет и платените външни услуги се плащат отделно.";
        }

        return $locale === 'en'
            ? "A website with us starts **$m a month** (the $label package), or $y a year when paid yearly. That covers the website, hosting and maintenance. The domain, the advertising budget and outside services are paid separately."
            : "Изработката на сайт при нас започва **$m на месец** (пакет $label), или $y на година при годишно плащане. В сумата са сайтът, хостингът и поддръжката. Домейнът, рекламният бюджет и външните услуги се плащат отделно.";
    }

    private static function types(array $cards, string $locale, bool $new): string
    {
        $en = $locale === 'en';
        $quote = $en ? 'individual quote' : 'по оферта';
        $rows = [$en ? '| Type of website | How it is quoted | Per month |' : '| Какъв сайт | Как се оферира | На месец |', '| --- | --- | --- |'];
        if ($new) {
            $plans = PlanCatalog::plans()->where('is_custom', false)->values();
            foreach ($plans as $i => $plan) {
                $pages = collect(PlanCatalog::limits($plan, $locale))->firstWhere('label', $en ? 'Pages' : 'Брой страници')['value'] ?? '';
                $kind = $pages !== '' ? ($en ? "Website with $pages pages" : "Сайт с $pages страници") : ($en ? 'Business website' : 'Фирмен сайт');
                $rows[] = "| $kind | {$plan->name} | " . self::sum($cards[$i] ?? [], (int) $plan->monthly) . ' |';
            }
            if ($custom = PlanCatalog::plans()->firstWhere('is_custom', true)) {
                $rows[] = ($en ? '| Larger scope' : '| По-голям обхват') . " | {$custom->name} | $quote |";
            }
            $rows[] = $en ? "| Online shop | not part of the plans | $quote |" : "| Онлайн магазин | не е част от плановете | $quote |";
            $rows[] = $en ? "| Custom software | not part of the plans | $quote |" : "| Софтуер по поръчка | не е част от плановете | $quote |";

            return implode("\n", $rows);
        }
        $first = $cards[0];
        $rows[] = '| ' . ($en ? 'Brochure or company website' : 'Визитка или фирмен сайт') . ' | ' . GPlans::label($first) . ' | ' . self::sum($first, $first['monthly_n']) . ' |';
        if (isset($cards[1])) {
            $rows[] = '| ' . ($en ? 'Website together with advertising and email' : 'Сайт заедно с реклама и имейли') . ' | ' . GPlans::label($cards[1]) . ' | ' . self::sum($cards[1], $cards[1]['monthly_n']) . ' |';
        }
        $rows[] = $en ? "| Online shop | individual quote | $quote |" : "| Онлайн магазин | индивидуална оферта | $quote |";
        $rows[] = $en ? "| Custom software | individual quote | $quote |" : "| Софтуер по поръчка | индивидуална оферта | $quote |";

        return implode("\n", $rows);
    }

    private static function payments(array $cards, string $locale, bool $new): string
    {
        $en = $locale === 'en';
        $rows = [$en ? '| Package | 12 monthly payments | One yearly payment | You save |' : '| Пакет | 12 месечни вноски | Едно годишно плащане | Спестявате |', '| --- | --- | --- | --- |'];
        foreach ($cards as $c) {
            $twelve = $c['monthly_n'] * 12;
            $rows[] = '| ' . GPlans::label($c) . ' | ' . self::sum($c, $twelve) . ' | ' . self::sum($c, $c['yearly_n']) . ' | ' . PlanCatalog::money(max(0, $twelve - $c['yearly_n'])) . ' |';
        }
        $table = implode("\n", $rows);
        $intro = $en
            ? "- **Monthly** means one payment every month.\n- **Yearly** means you pay for the whole year at once and use 12 months while paying for fewer.\n\nTotal cost for 12 months, both ways\n\n"
            : "- **Месечно** плащате една вноска всеки месец.\n- **Годишно** плащате сумата за цялата година наведнъж и ползвате 12 месеца, а плащате за по-малко.\n\nОбщ разход за 12 месеца по двата начина\n\n";

        if ($new) {
            $buyout = PlanCatalog::plans()->where('is_custom', false)->filter(fn ($p) => $p->buyout_price !== null)
                ->map(fn ($p) => $p->name . ' ' . PlanCatalog::money((int) $p->buyout_price))->implode(', ');
            $term = PlanCatalog::minTerm();
            $tail = $en
                ? "The minimum term is $term months. After it the subscription continues month by month and ends with 30 days notice."
                : "Минималният срок е $term месеца. След него абонаментът продължава месец за месец и се прекратява с 30 дни предизвестие.";
            if ($buyout !== '') {
                $tail .= $en ? " After the term you can also buy the website, if you wish. $buyout." : " След срока можете и да откупите сайта, по избор. $buyout.";
            }
        } else {
            $first = GPlans::label($cards[0]);
            $tail = $en
                ? "The price of $first includes the website, hosting and maintenance. The higher packages add advertising, email communication and broader work on visibility."
                : "В цената на $first са включени сайтът, хостингът и поддръжката. По-високите пакети добавят реклама, имейл комуникация и по-широка работа по видимостта.";
        }

        return $intro . $table . "\n\n" . $tail;
    }

    private static function faq(array $cards, string $locale, bool $new): string
    {
        $en = $locale === 'en';
        $c = $cards[0];
        $label = GPlans::label($c);
        $m = self::sum($c, $c['monthly_n']);
        $y = self::sum($c, $c['yearly_n']);
        $list = implode(', ', array_map(fn ($x) => GPlans::label($x) . ' ' . self::sum($x, $x['monthly_n']), $cards));
        $packages = $en ? '/en/packages' : '/paketi';

        if ($new) {
            $start = PlanCatalog::plans()->where('is_custom', false)->first();
            $features = $start ? implode("\n", array_map(fn ($line) => "- $line", PlanCatalog::included($start, $locale))) : '';
            $included = $en
                ? "It depends on the plan. This is what $label includes.\n\n$features\n\nThe other plans are on the [packages]($packages) page."
                : "Зависи от плана. Ето какво включва $label.\n\n$features\n\nОстаналите планове са на страницата с [пакетите]($packages).";
        } else {
            $service = $en ? '/en/services/website-design' : '/uslugi/izrabotka-na-sait';
            $included = $en
                ? "The subscription covers hosting, security, regular backups and updates, and the marketing work in the chosen package. The detailed list is in the section above and on the [website design]($service) page."
                : "Абонаментът покрива хостинга, сигурността, редовните архиви и обновления, както и маркетинговите дейности според избрания пакет. Подробният списък е в раздела по-горе и в страницата за [изработка на сайт]($service).";
        }

        return $en
            ? "### How much does a website cost for a small business?\n\nWith us $label is $m a month, or $y a year when paid yearly. An online shop and custom software are quoted individually.\n\n### How much does a website cost per month?\n\n$list. A larger scope is quoted individually. See the [prices]($packages).\n\n### What is included in the monthly price?\n\n$included"
            : "### Колко струва изработка на сайт за малък бизнес?\n\nПри нас $label е $m на месец или $y на година при годишно плащане. Онлайн магазин и собствен софтуер се оферират индивидуално.\n\n### Колко струва сайт на месец?\n\n$list на месец. По-голям обхват се оферира индивидуално. Вижте [цените]($packages).\n\n### Какво е включено в месечната цена?\n\n$included";
    }
}
