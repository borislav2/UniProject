<?php

namespace App\Support;

use App\Models\ContentBlock;

/**
 * Агенцията работи онлайн и не се представя като фирма от един град (собствениците, 30.12.2026). В редакциите от админа сменя само цели
 * низове, които са точно старите по подразбиране, и пази копие в `<ключ>:backup-2026-12-30`.
 */
class OnlineAgency2026
{
    public const BACKUP = 'backup-2026-12-30';

    public const TEXTS = [
        'Ние сме дигитална агенция от София' => 'Ние сме дигитална агенция',
        'Creatium Lab е екип от {count} души в София, {names}.' => 'Creatium Lab е екип от {count} души, {names}.',
        'Работите ли с бизнеси извън София?' => 'Работите ли с бизнеси от цяла България?',
        'Да. Работим с бизнеси от цяла България. Разговорите и прегледите са онлайн, така че мястото няма значение.' => 'Да. Разговорите и прегледите са онлайн, така че мястото няма значение.',
        'We are a digital agency from Sofia' => 'We are a digital agency',
        'Creatium Lab is a team of {count} people in Sofia, {names}.' => 'Creatium Lab is a team of {count} people, {names}.',
        'Do you work with businesses outside Sofia?' => 'Do you work with businesses all over Bulgaria?',
        'Yes. We work with businesses all over Bulgaria. Calls and reviews happen online, so location does not matter.' => 'Yes. Calls and reviews happen online, so location does not matter.',
    ];

    /** @return array<int, string> променените записи */
    public static function apply(): array
    {
        $changed = [];
        foreach (ContentBlock::whereIn('key', ['about', 'questions'])->get() as $block) {
            $new = (array) $block->value;
            array_walk_recursive($new, function (&$text) {
                $text = is_string($text) ? (self::TEXTS[$text] ?? $text) : $text;
            });
            if ($new === $block->value) {
                continue;
            }
            ContentBlock::firstOrCreate(['key' => $block->key . ':' . self::BACKUP, 'locale' => $block->locale], ['value' => $block->value]);
            $block->update(['value' => $new]);
            $changed[] = "$block->key/$block->locale";
        }
        if ($changed) {
            app(Content::class)->flush();
        }

        return $changed;
    }
}
