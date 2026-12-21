<?php

namespace App\Support;

use App\Models\ContentBlock;

/**
 * SEO фаза 1 (21.12.2026): новото заглавие и подзаглавие на началната страница. В админ редакцията на `home_hero`
 * сменя само цели низове, които още са точно старите по подразбиране, и думата в цвят, ако още е старата. Преди това
 * копира записа в `home_hero:backup-2026-12-21` (никога не презаписва копие). Текст, който екипът е редактирал, не се пипа.
 * Същото за `seo:home`, ако е записан точно познатият стар текст на заглавието или описанието.
 */
class HomeHero2026
{
    public const OLD = [
        'bg' => [
            'title' => ['Дигитални решения, изградени с мисъл за вашия успех.'],
            'highlight' => ['Персонализирани сайтове. Брандиран маркетинг. Стратегически решения за повече клиенти.'],
            'g_highlight' => ['Брандиран маркетинг. Персонализирани сайтове. Стратегически решения за повече клиенти.', 'Персонализирани сайтове. Брандиран маркетинг. Стратегически решения за повече клиенти.'],
        ],
        'en' => [
            'title' => ['Digital solutions built with your success in mind.'],
            'highlight' => ['Custom websites. Branded marketing. Strategic solutions for more customers.'],
            'g_highlight' => ['Branded marketing. Custom websites. Strategic solutions for more customers.', 'Custom websites. Branded marketing. Strategic solutions for more customers.'],
        ],
    ];

    public const OLD_ACCENT = ['bg' => ['успех'], 'en' => ['success']];

    /** Старите текстове по подразбиране от изгледите на началната страница (до 21.12.2026). Тест ги брои за история на `OnePriceModel2026`. */
    public const RETIRED_VIEW_TEXTS = [
        'bg' => [
            'Изработка на сайтове и дигитален маркетинг от €200',
            'Изработка на уеб сайтове и дигитален маркетинг',
            'Сайт, който носи запитвания, плюс видимост в Google, Google Maps и ChatGPT. За бизнеси в България, с фиксирана цена и калкулатор на ползата.',
        ],
        'en' => [
            'Website design and digital marketing from €200',
        ],
    ];

    /** Старото заглавие и описание в `seo:home`, както са видени на живия сайт (21.12.2026). */
    public const OLD_SEO = [
        'bg' => [
            'title' => ['Уеб сайтове и дигитален маркетинг | Creatium Lab', 'Изработка на сайтове и дигитален маркетинг от €200', 'Изработка на сайтове и маркетинг'],
            'description' => ['Изработваме бързи уеб сайтове и онлайн магазини и водим дигитален маркетинг – SEO, реклами и социални мрежи. Свържете се за консултация.', 'Сайт, който носи запитвания, плюс видимост в Google, Google Maps и ChatGPT. За бизнеси в България, с фиксирана цена и калкулатор на ползата.'],
        ],
    ];

    public const NEW_SEO = [
        'bg' => [
            'title' => 'Изработка на сайтове и маркетинг | Creatium Lab',
            'description' => 'Създаваме бързи уебсайтове, оптимизираме присъствието ви в Google и проследяваме откъде идват запитванията ви.',
        ],
    ];

    public static function apply(): array
    {
        $changed = [];

        foreach (ContentBlock::where('key', 'home_hero')->get() as $block) {
            $locale = $block->locale;
            $value = (array) $block->value;
            $new = $value;
            $cfg = (array) config(($locale === 'en' ? 'creatium_en' : 'creatium').'.home_hero');
            foreach (self::OLD[$locale] ?? [] as $field => $olds) {
                if (in_array($value[$field] ?? null, $olds, true)) {
                    $new[$field] = $cfg[$field];
                }
            }
            if (in_array($value['accent'] ?? null, array_map(fn ($a) => [$a], self::OLD_ACCENT[$locale] ?? []), true) && ($new['title'] ?? null) === ($cfg['title'] ?? null)) {
                $new['accent'] = $cfg['accent'];
            }
            if ($new === $value) {
                continue;
            }
            self::backup('home_hero', $locale, $block->value);
            $block->update(['value' => $new]);
            $changed[] = "home_hero/$locale";
        }

        foreach (ContentBlock::where('key', 'seo:home')->get() as $block) {
            $locale = $block->locale;
            $value = (array) $block->value;
            $new = $value;
            foreach (self::OLD_SEO[$locale] ?? [] as $field => $olds) {
                foreach (['meta_'.$field, $field] as $k) {
                    if (in_array($value[$k] ?? null, $olds, true)) {
                        $new[$k] = self::NEW_SEO[$locale][$field];
                    }
                }
            }
            if ($new === $value) {
                continue;
            }
            self::backup('seo:home', $locale, $block->value);
            $block->update(['value' => $new]);
            $changed[] = "seo:home/$locale";
        }

        if ($changed) {
            app(Content::class)->flush();
        }

        return $changed;
    }

    private static function backup(string $key, string $locale, mixed $value): void
    {
        ContentBlock::firstOrCreate(['key' => $key.':backup-2026-12-21', 'locale' => $locale], ['value' => $value]);
    }
}
