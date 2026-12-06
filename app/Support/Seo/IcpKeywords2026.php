<?php

namespace App\Support\Seo;

use App\Models\SeoKeyword;

/**
 * 30 phrases with buying intent from tools/blog/ICP-KEYWORDS.md for the manual tracker (SEO, Ключови думи): bg, bg, high priority.
 * apply() inserts only phrases that are not there yet (compared with SeoKeyword::normalize), so a second run and hand added
 * words stay as they are. No positions: they come from Search Console. Migration 2026_12_06_000020 (skipped in tests).
 */
class IcpKeywords2026
{
    public const NOTE = 'Хипотеза от tools/blog/ICP-KEYWORDS.md, без данни за търсения';

    /** @var list<array{0: string, 1: string}> фраза, целева страница (услуга) */
    public const PHRASES = [
        ['изработка на сайт за малък бизнес', 'service:website'],
        ['изработка на уеб сайт цена', 'service:website'],
        ['изработка на сайт за ресторант', 'service:website'],
        ['изработка на сайт за къща за гости', 'service:website'],
        ['изработка на сайт за козметичен салон', 'service:website'],
        ['изработка на сайт за фитнес', 'service:website'],
        ['изработка на сайт за зъболекар', 'service:website'],
        ['изработка на сайт за адвокатска кантора', 'service:website'],
        ['изработка на сайт за автосервиз', 'service:website'],
        ['изработка на сайт за ремонт на покриви', 'service:website'],
        ['изработка на сайт за недвижими имоти', 'service:website'],
        ['изработка на онлайн магазин', 'service:shopping'],
        ['изработка на сайт София', 'service:website'],
        ['изработка на сайт Пловдив', 'service:website'],
        ['изработка на сайт Варна', 'service:website'],
        ['изработка на сайт Бургас', 'service:website'],
        ['изработка на сайт Русе', 'service:website'],
        ['изработка на сайт Стара Загора', 'service:website'],
        ['уеб агенция София', 'service:website'],
        ['seo агенция България', 'service:seo'],
        ['seo оптимизация на сайт цена', 'service:seo'],
        ['поддръжка на уеб сайт цена', 'service:support'],
        ['абонамент за поддръжка на сайт', 'service:support'],
        ['google бизнес профил настройка', 'service:google'],
        ['реклама в google за малък бизнес', 'service:google'],
        ['google ads агенция', 'service:google'],
        ['фейсбук реклама за малък бизнес', 'service:google'],
        ['имейл маркетинг агенция', 'service:email'],
        ['geo оптимизация на сайт', 'service:seo'],
        ['видимост в chatgpt услуга', 'service:seo'],
    ];

    /** @return int колко фрази са добавени */
    public static function apply(): int
    {
        $existing = SeoKeyword::where('locale', 'bg')->where('country', 'bg')->pluck('keyword')->map(fn ($k) => SeoKeyword::normalize($k))->all();
        $added = 0;
        foreach (self::PHRASES as [$phrase, $target]) {
            if (in_array(SeoKeyword::normalize($phrase), $existing, true)) {
                continue;
            }
            SeoKeyword::create(['keyword' => $phrase, 'locale' => 'bg', 'country' => 'bg', 'target' => $target, 'priority' => 'high', 'note' => self::NOTE]);
            $existing[] = SeoKeyword::normalize($phrase);
            $added++;
        }

        return $added;
    }
}
