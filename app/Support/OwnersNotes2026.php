<?php

namespace App\Support;

use App\Models\ContentBlock;

/** Бележки на собствениците (30.12.2026): текстът над проектите на началната е само „Сайтове на наши клиенти.“, и в редакциите от админа. */
class OwnersNotes2026
{
    public const BACKUP = 'backup-2026-12-30c';

    private const TEXTS = [
        'Сайтове на наши клиенти, показани на компютър и на телефон.' => 'Сайтове на наши клиенти.',
        'Websites of our clients, shown on a computer and on a phone.' => 'Websites of our clients.',
    ];

    public static function apply(): void
    {
        foreach (ContentBlock::where('key', 'home_trust')->get() as $block) {
            $value = (array) $block->value;
            $new = self::TEXTS[$value['g_projects_real_text'] ?? ''] ?? null;
            if ($new === null) {
                continue;
            }
            ContentBlock::firstOrCreate(['key' => 'home_trust:' . self::BACKUP, 'locale' => $block->locale], ['value' => $value]);
            $block->update(['value' => ['g_projects_real_text' => $new] + $value]);
        }
        app(Content::class)->flush();
    }
}
