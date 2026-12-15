<?php

namespace App\Support;

use App\Models\ContentBlock;
use App\Models\Post;

final class PackagePrices2026
{
    // Match only the previous defaults. Keep custom copy and existing offers intact.
    private const COPY = [
        'Цената е фиксирана и я знаете, преди да започнем. Core Изграждане е от €500 на месец, Pro Ускорение е от €800 на месец, а Enterprise Партньорство е от €1 200 на месец, по индивидуална оферта. При годишно плащане получавате 2 месеца безплатно, тоест €5 000, €8 000 и €12 000 на година. Какво точно получавате и в какъв срок, пишем в офертата.',
        'Плащането е месечно, по абонамент. Core Изграждане е от €500 на месец, Pro Ускорение от €800 на месец, а Enterprise Партньорство от €1 200 на месец според индивидуалната оферта. Можете да платите и годишно, като за 12 месеца плащате 10.',
        'Бърз, модерен сайт с форми за запитване, резервации и онлайн плащане. Фиксирана цена от €500 на месец и одобрение преди пускане.',
        'Свързваме домейна, настройваме служебните имейли и внедряваме проследяване на всяко обаждане и запитване. Цялото изграждане и последващата техническа грижа са обединени в пакет Core Изграждане от €500 на месец.',
        'Пакет Core Изграждане е от €500 на месец. В цената са сайтът, хостингът и поддръжката. При годишно плащане получавате 2 месеца безплатно.',
        'от €500 / месец',
        'от €800 / месец',
        'от €1 200 / месец',
        'Плащате месечен абонамент според избрания пакет. Core Изграждане е от €500 / месец, Pro Ускорение от €800 / месец, а Enterprise Партньорство от €1 200 / месец според индивидуалната оферта.',
        'Годишният абонамент е €5 000 вместо €6 000 за Core Изграждане, €8 000 вместо €9 600 за Pro Ускорение и €12 000 вместо €14 400 за Enterprise Партньорство. Плаща се веднъж за 12 месеца.',
        'The price is fixed and you know it before we start. Core Build is from €500 a month, Pro Accelerate is from €800 a month and Enterprise Partnership is from €1,200 a month under a custom quote. With yearly billing you get 2 months free, that is €5,000, €8,000 and €12,000 a year. What exactly you get and by when is written in the quote.',
        'Payment is monthly, as a subscription. Core Build is from €500 a month, Pro Accelerate from €800 a month and Enterprise Partnership from €1,200 a month under a custom quote. You can also pay yearly and pay for 10 months instead of 12.',
        'A fast, modern website with enquiry forms, bookings and online payments. Fixed price from €500 a month and your approval before launch.',
        'We connect the domain, set up business email and add tracking for every call and enquiry. The whole build and the technical care that follows come together in the Core Build package from €500 a month.',
        'from €500 / month',
        'from €800 / month',
        'from €1,200 / month',
        'You pay a monthly subscription according to the package you choose. Core Build is from €500 / month, Pro Accelerate from €800 / month and Enterprise Partnership from €1,200 / month under a custom quote.',
        'The yearly subscription is €5,000 instead of €6,000 for Core Build, €8,000 instead of €9,600 for Pro Accelerate and €12,000 instead of €14,400 for Enterprise Partnership. It is paid once for 12 months.',
        'Цена за изработка на сайт с пакети от €500',
        'Website design prices with packages from €500',
        'Core Изграждане от €500/месец, Pro Ускорение от €800/месец и Enterprise Партньорство от €1 200/месец. Фиксирана цена и 2 месеца безплатно при годишен план.',
        'Core Build from €500/month, Pro Accelerate from €800/month and Enterprise Partnership from €1,200/month. Fixed price, 2 months free with yearly billing.',
        'Пакети и цени за сайт и дигитален маркетинг от €500',
        'Website and digital marketing packages and prices from €500',
        'Изработка на сайтове и дигитален маркетинг от €500',
        'Website design and digital marketing from €500',
        'Изграждане от €500, Ускорение от €800 и Партньорство от €1 200 на месец. Ясна структура за изграждане, поддръжка и устойчив растеж.',
        'Build from €500, Accelerate from €800 and Partnership from €1,200 a month. A clear structure for building, maintaining and growing steadily.',
    ];

    private const PARAGRAPHS = [
        'Пакетът Core Изграждане е от €500 на месец. Той включва бърз сайт с чист код, който работи добре на телефон, настройка на профила ви в Google, лого и основна визуална идентичност, написани текстове за основните страници и настроено проследяване на запитванията. Хостингът, сертификатът за сигурност и ежедневните резервни копия също са включени. Пакетът е за нов или малък бизнес, който още няма добро присъствие онлайн.',
        'Пакетът Pro Ускорение е от €800 на месец. Той съдържа всичко от първия пакет и добавя реклама в Google и Meta, целеви страници за конкретни оферти, имейл кампании, събиране на добри отзиви в Google и по-точно проследяване на това откъде идват клиентите. Подхожда на бизнес, който вече има работещ продукт и иска да привлича нови клиенти всеки ден.',
        'Пакетът Enterprise Партньорство е от €1 200 на месец и се определя с оферта. Той е за утвърдени фирми, онлайн магазини и бизнеси, които продават на други бизнеси и искат да растат по-бързо. В него влизат съгласуван рекламен микс, работа по цената за нов клиент и по средната поръчка, автоматизирани имейл серии, свързани с вашия търговски екип, и личен маркетинг стратег.',
        'Ако платите за цяла година, плащате за 10 месеца вместо за 12. Така годишните суми са €5 000, €8 000 и €12 000 за трите пакета. Рекламният бюджет във Facebook и Instagram не е включен в цената и се плаща от вас директно на Meta. Подробно какво влиза във всеки пакет ще намерите на страницата с [пакети и цени](/paketi).',
        'The Core Build package is from €500 a month. It includes a fast website built with clean code that works well on a phone, the setup of your Google profile, a logo and a basic visual identity, written texts for the main pages and tracking set up for your enquiries. The hosting, the security certificate and the daily backups are included as well. The package is for a new or small business that does not yet have a good presence online.',
        'The Pro Accelerate package is from €800 a month. It contains everything in the first package and adds advertising in Google and Meta, landing pages for specific offers, email campaigns, collecting good reviews in Google and more accurate tracking of where your customers come from. It suits a business that already has a working product and wants to bring in new customers every day.',
        'The Enterprise Partnership package is from €1,200 a month and is set by an offer. It is for established companies, online shops and businesses that sell to other businesses and want to grow faster. It brings a coordinated advertising mix, work on the cost of a new customer and on the average order, automated email series connected to your sales team and a personal marketing strategist.',
        'If you pay for a whole year, you pay for 10 months instead of 12. That makes the yearly amounts €5,000, €8,000 and €12,000 for the three packages. The advertising budget in Facebook and Instagram is not included in the price and you pay it directly to Meta. You will find the details of what each package includes on the [packages and prices](/en/packages) page.',
    ];

    private static function reprice(string $text): string
    {
        return strtr($text, [
            '€500' => '€200', '€800' => '€400', '€1 200' => '€600', '€1,200' => '€600',
            '€5 000' => '€2 000', '€8 000' => '€4 000', '€12 000' => '€6 000',
            '€5,000' => '€2,000', '€8,000' => '€4,000', '€12,000' => '€6,000',
            '€6 000' => '€2 400', '€9 600' => '€4 800', '€14 400' => '€7 200',
            '€6,000' => '€2,400', '€9,600' => '€4,800', '€14,400' => '€7,200',
        ]);
    }

    public static function transform(array $value): array
    {
        array_walk_recursive($value, function (&$item) {
            if (is_string($item) && in_array($item, self::COPY, true)) {
                $item = self::reprice($item);
            }
        });

        $tiers = ['CORE' => [500, 200], 'PRO' => [800, 400], 'ENTERPRISE' => [1200, 600]];
        foreach ($value['g_items'] ?? [] as $i => $card) {
            $tier = $tiers[strtoupper($card['tag'] ?? '')] ?? null;
            if (! $tier) {
                continue;
            }
            [$old, $new] = $tier;
            foreach (['monthly' => 1, 'yearly' => 10] as $key => $factor) {
                if ((string) ($card[$key] ?? '') === (string) ($old * $factor)) {
                    $value['g_items'][$i][$key] = $new * $factor;
                }
            }
        }

        return $value;
    }

    public static function apply(): void
    {
        foreach (ContentBlock::all() as $block) {
            if (str_contains($block->key, ':backup-') || (! isset(Content::BLOCKS[$block->key]) && ! str_starts_with($block->key, 'seo:'))) {
                continue;
            }
            $value = self::transform((array) $block->value);
            if ($value !== $block->value) {
                ContentBlock::firstOrCreate(
                    ['key' => $block->key . ':backup-2026-12-15', 'locale' => $block->locale],
                    ['value' => $block->value]
                );
                $block->update(['value' => $value]);
            }
        }

        $post = Post::where('slug->bg', 'kolko-struva-sait-za-malak-biznes-2026')->first();
        if ($post && is_array($post->body)) {
            $map = [];
            foreach (self::PARAGRAPHS as $line) {
                $map[$line] = self::reprice($line);
            }
            $post->body = array_map(fn ($body) => is_string($body) ? strtr($body, $map) : $body, $post->body);
            if ($post->isDirty('body')) {
                $post->save();
            }
        }
        app(Content::class)->flush();
    }
}
