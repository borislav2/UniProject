<?php

namespace App\Support;

use App\Models\ContentBlock;

/** „За нас“ (30.12.2026): заглавието казва какво правим, въведението е кратко, без разказ. Сменя само точни стари текстове в редакциите от админа. */
class AboutShort2026
{
    public const BACKUP = 'backup-2026-12-30d';

    public const TEXTS = [
        'Ние сме дигитална агенция' => 'Сайт, реклама и автоматизации от един екип',
        'Помагаме на фирми в България и в чужбина да ги намират и избират онлайн. Правим сайта, бранда, рекламите и автоматизациите така, че да работят заедно.' => 'Creatium Lab е дигитална агенция за фирми в България и в чужбина.',
        'Израснахме с технологиите и работим бързо. Получавате ясен план и всеки месец знаете какво е свършено.' => 'Ясен план преди старта. Отчет всеки месец. Всичко изработено остава ваше.',
        'We are a digital agency' => 'Website, ads and automations from one team',
        'We help companies in Bulgaria and abroad get found and chosen online. We build the website, the brand, the ads and the automations so that they work together.' => 'Creatium Lab is a digital agency for companies in Bulgaria and abroad.',
        'We grew up with technology and we work fast. You get a clear plan and know every month what has been done.' => 'A clear plan before the start. A report every month. Everything we make stays yours.',
    ];

    public static function apply(): void
    {
        foreach (ContentBlock::where('key', 'about')->get() as $block) {
            $value = (array) $block->value;
            $new = $value;
            foreach (array_intersect(['g_intro_title', 'g_intro'], array_keys($value)) as $field) {
                $new[$field] = is_array($value[$field])
                    ? array_map(fn ($text) => is_string($text) ? (self::TEXTS[$text] ?? $text) : $text, $value[$field])
                    : (self::TEXTS[$value[$field] ?? ''] ?? $value[$field]);
            }
            if ($new === $value) {
                continue;
            }
            ContentBlock::firstOrCreate(['key' => 'about:' . self::BACKUP, 'locale' => $block->locale], ['value' => $value]);
            $block->update(['value' => $new]);
        }
        app(Content::class)->flush();
    }
}
