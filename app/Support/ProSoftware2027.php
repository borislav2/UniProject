<?php

namespace App\Support;

use App\Models\ContentBlock;

/**
 * Собствениците (22.12.2026): разработката на софтуер се договаря отделно и не е част от пакет Pro Ускорение. Маха я от
 * записаните в админа пакети само там, където текстът още е точно старият. Редактиран текст остава.
 */
final class ProSoftware2027
{
    public const REPLACE = [
        'Подходящо за бизнеси с работещ продукт, които търсят предвидимост. Фокусът тук не е просто да имате сайт, а активно да привличате нови клиенти всеки ден чрез реклами в Google и Meta, специализирани имейл кампании и персонализиран софтуер според нуждите на бизнеса.'
            => 'Подходящо за бизнеси с работещ продукт, които търсят предвидимост. Фокусът тук не е просто да имате сайт, а активно да привличате нови клиенти всеки ден чрез реклами в Google и Meta и специализирани имейл кампании.',
        'For businesses with a working product that look for predictability. The focus here is not just having a website, but actively attracting new customers every day through Google and Meta ads, dedicated email campaigns and custom software built around the needs of the business.'
            => 'For businesses with a working product that look for predictability. The focus here is not just having a website, but actively attracting new customers every day through Google and Meta ads and dedicated email campaigns.',
        'Управление на каналите, софтуер и кампании' => 'Управление на каналите и кампании',
        'Channel management, software and campaigns' => 'Channel management and campaigns',
    ];

    /** Точките, които се махат цели, ако заглавието и текстът им са непроменени. */
    public const POINTS = [
        ['Разработка на собствен софтуер', 'Изграждане на персонализирани софтуерни модули, скриптове и вътрешни инструменти за автоматизиране на работния процес.'],
        ['Custom software development', 'Building custom software modules, scripts and internal tools that automate your workflow.'],
    ];

    public static function transform(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_string($item)) {
                $value[$key] = self::REPLACE[$item] ?? $item;
            } elseif (is_array($item)) {
                if (isset($item['title'], $item['text']) && in_array([$item['title'], $item['text']], self::POINTS, true)) {
                    unset($value[$key]);
                    continue;
                }
                $kept = self::transform($item);
                // Списък, от който е махната точка, се преномерира; останалите масиви не се пипат.
                $value[$key] = array_is_list($item) && count($kept) < count($item) ? array_values($kept) : $kept;
            }
        }

        return $value;
    }

    public static function apply(): void
    {
        foreach (ContentBlock::query()->where('key', 'plans')->get() as $block) {
            $before = (array) $block->value;
            $value = self::transform($before);
            if ($value !== $before) {
                ContentBlock::firstOrCreate(['key' => 'plans:backup-2026-12-22', 'locale' => $block->locale], ['value' => $before]);
                $block->update(['value' => $value]);
            }
        }
        app(Content::class)->flush();
    }
}
