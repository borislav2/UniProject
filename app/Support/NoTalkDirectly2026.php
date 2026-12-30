<?php

namespace App\Support;

use App\Models\ContentBlock;

/**
 * Собствениците (30.12.2026): „Говорите направо с нас“ и подобните да ги няма никъде. В редакциите от админа сменя само цели низове, които са
 * точно старите по подразбиране, маха точните стари редове за доверие и пази копие в `<ключ>:backup-2026-12-30b`.
 */
class NoTalkDirectly2026
{
    public const BACKUP = 'backup-2026-12-30b';

    public const TEXTS = [
        'Израснахме с технологиите и работим бързо. Говорите направо с нас, получавате ясен план и всеки месец знаете какво е свършено.' => 'Израснахме с технологиите и работим бързо. Получавате ясен план и всеки месец знаете какво е свършено.',
        'We grew up with technology and we work fast. You talk to us directly, get a clear plan and know every month what has been done.' => 'We grew up with technology and we work fast. You get a clear plan and know every month what has been done.',
        'Гарантираме техническа сигурност, актуални промени и директна връзка с нас, когато ви трябва съдействие.' => 'Гарантираме техническа сигурност, актуални промени и съдействие, когато ви трябва.',
        'We guarantee technical security, up-to-date changes and a direct line to us whenever you need help.' => 'We guarantee technical security, up-to-date changes and help whenever you need it.',
    ];

    /** Редове ['icon', 'text'], които отпадат. */
    public const GONE = ['Говорите директно с нас, без посредници', 'Говорите директно с нас', 'You talk to us directly, with no middlemen', 'You talk to us directly'];

    /** @return array<int, string> променените записи */
    public static function apply(): array
    {
        $changed = [];
        foreach (ContentBlock::whereIn('key', ['about', 'home_problem', 'home_engine', 'home_trust', 'plans'])->get() as $block) {
            $new = self::replace((array) $block->value);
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

    private static function replace(array $data): array
    {
        $list = array_is_list($data);
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = self::TEXTS[$value] ?? $value;
            } elseif (is_array($value) && $list && in_array($value['text'] ?? null, self::GONE, true)) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = self::replace($value);
            }
        }

        return $list ? array_values($data) : $data;
    }
}
