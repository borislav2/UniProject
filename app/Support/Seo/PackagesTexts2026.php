<?php

namespace App\Support\Seo;

use App\Models\ContentBlock;
use App\Support\Content;

/**
 * Админ записите за /paketi (SEO задача 1, 21.12.2026): заглавието в `seo:packages` и отговорите с твърди суми в `questions`.
 * Само с командата `creatium:apply-packages-texts` (не с миграция). Сменя се само низ, който е точно познат стар текст;
 * всичко редактирано остава и се отчита. Преди запис редът се копира в `<ключ>:backup-paketi-2026-12-21`.
 */
class PackagesTexts2026
{
    public const BACKUP = ':backup-paketi-2026-12-21';

    public const OLD_TITLE = 'Пакети и Цени за Изработка на Сайт и Маркетинг | Creatium Lab';

    public const NEW_TITLE = 'Пакети и цени за уебсайт и маркетинг | Creatium Lab';

    /** Старите заглавия по подразбиране на изгледите на /paketi (история за тестовете на по-ранните миграции). */
    public const RETIRED_VIEW_TEXTS = [
        'bg' => ['Цена за изработка на сайт с пакети от €200', 'Пакети и цени за сайт и дигитален маркетинг от €200'],
        'en' => ['Website design prices with packages from €200', 'Website and digital marketing packages and prices from €200'],
    ];

    /** Старите отговори по подразбиране, по език и въпрос. Новият е отговорът на същия въпрос в config. */
    public const OLD_ANSWERS = [
        'bg' => [
            'Как се определя цената на проекта?' => 'Цената е фиксирана и я знаете, преди да започнем. Core Изграждане е от €200 на месец, Pro Ускорение е от €400 на месец, а Enterprise Партньорство е от €600 на месец, по индивидуална оферта. При годишно плащане получавате 2 месеца безплатно, тоест €2 000, €4 000 и €6 000 на година. Какво точно получавате и в какъв срок, пишем в офертата.',
            'Как протича процесът на плащане?' => 'Плащането е месечно, по абонамент. Core Изграждане е от €200 на месец, Pro Ускорение от €400 на месец, а Enterprise Партньорство от €600 на месец според индивидуалната оферта. Можете да платите и годишно, като за 12 месеца плащате 10.',
        ],
        'en' => [
            'How is the project budget set?' => 'The price is fixed and you know it before we start. Core Build is from €200 a month, Pro Accelerate is from €400 a month and Enterprise Partnership is from €600 a month under a custom quote. With yearly billing you get 2 months free, that is €2,000, €4,000 and €6,000 a year. What exactly you get and by when is written in the quote.',
            'How does payment work?' => 'Payment is monthly, as a subscription. Core Build is from €200 a month, Pro Accelerate from €400 a month and Enterprise Partnership from €600 a month under a custom quote. You can also pay yearly and pay for 10 months instead of 12.',
        ],
    ];

    /** @return array<string, string> стар отговор => нов отговор */
    public static function answers(string $locale): array
    {
        $new = collect((array) config($locale === 'en' ? 'creatium_en.questions' : 'creatium.questions'))->pluck('a', 'q');
        $map = [];
        foreach (self::OLD_ANSWERS[$locale] as $question => $old) {
            if (filled($new[$question] ?? null)) {
                $map[$old] = $new[$question];
            }
        }

        return $map;
    }

    /**
     * Какво би се направило. Статуси: change (ще се смени), applied (вече е новият текст), edited (редактиран, не се пипа),
     * default (няма админ запис или поле, важи текстът от кода).
     *
     * @return list<array{key: string, locale: string, status: string, old: ?string, new: ?string}>
     */
    public static function plan(): array
    {
        $rows = [];
        $title = self::row('seo:packages', 'bg')?->value['meta_title'] ?? null;
        $rows[] = [
            'key' => 'seo:packages', 'locale' => 'bg', 'old' => $title, 'new' => self::NEW_TITLE,
            'status' => match (true) {
                blank($title) => 'default',
                $title === self::OLD_TITLE => 'change',
                $title === self::NEW_TITLE => 'applied',
                default => 'edited',
            },
        ];

        foreach (['bg', 'en'] as $locale) {
            $map = self::answers($locale);
            $items = self::row('questions', $locale)?->value;
            if ($items === null) {
                $rows[] = ['key' => 'questions', 'locale' => $locale, 'status' => 'default', 'old' => null, 'new' => null];

                continue;
            }
            foreach ($items as $item) {
                $answer = (string) ($item['a'] ?? '');
                $status = match (true) {
                    isset($map[$answer]) => 'change',
                    in_array($answer, $map, true) => 'applied',
                    // другите отговори се отчитат само ако са на някой от двата въпроса или в тях има сума
                    isset(self::OLD_ANSWERS[$locale][$item['q'] ?? '']) || str_contains($answer, '€') => 'edited',
                    default => null,
                };
                if ($status) {
                    $rows[] = ['key' => 'questions', 'locale' => $locale, 'status' => $status, 'old' => $answer, 'new' => $map[$answer] ?? null];
                }
            }
        }

        return $rows;
    }

    /** @return list<string> сменените записи ("ключ/език") */
    public static function apply(): array
    {
        $changed = [];
        if ($row = self::row('seo:packages', 'bg')) {
            $value = $row->value;
            if (($value['meta_title'] ?? null) === self::OLD_TITLE) {
                $value['meta_title'] = self::NEW_TITLE;
                self::write($row, $value);
                $changed[] = 'seo:packages/bg';
            }
        }
        foreach (['bg', 'en'] as $locale) {
            if (! $row = self::row('questions', $locale)) {
                continue;
            }
            $map = self::answers($locale);
            $value = array_map(function ($item) use ($map) {
                if (isset($map[$item['a'] ?? ''])) {
                    $item['a'] = $map[$item['a']];
                }

                return $item;
            }, $row->value);
            if ($value !== $row->value) {
                self::write($row, $value);
                $changed[] = "questions/$locale";
            }
        }
        app(Content::class)->flush();

        return $changed;
    }

    /**
     * Връща само това, което командата е сменила: поле, което още е с новия текст и в копието е било със стария.
     * Редакции след прилагането остават.
     *
     * @return list<string>
     */
    public static function restore(): array
    {
        $restored = [];
        $row = self::row('seo:packages', 'bg');
        if ($row && ($row->value['meta_title'] ?? null) === self::NEW_TITLE
            && self::backups('seo:packages', 'bg')->contains(fn ($b) => ($b->value['meta_title'] ?? null) === self::OLD_TITLE)) {
            $row->update(['value' => ['meta_title' => self::OLD_TITLE] + $row->value]);
            $restored[] = 'seo:packages/bg';
        }
        foreach (['bg', 'en'] as $locale) {
            if (! $row = self::row('questions', $locale)) {
                continue;
            }
            $saved = self::backups('questions', $locale)->flatMap(fn ($b) => array_column($b->value, 'a'))->all();
            $back = array_flip(array_filter(self::answers($locale), fn ($new, $old) => in_array($old, $saved, true), ARRAY_FILTER_USE_BOTH));
            $value = array_map(function ($item) use ($back) {
                if (isset($back[$item['a'] ?? ''])) {
                    $item['a'] = $back[$item['a']];
                }

                return $item;
            }, $row->value);
            if ($value !== $row->value) {
                $row->update(['value' => $value]);
                $restored[] = "questions/$locale";
            }
        }
        app(Content::class)->flush();

        return $restored;
    }

    private static function row(string $key, string $locale): ?ContentBlock
    {
        return ContentBlock::where(['key' => $key, 'locale' => $locale])->first();
    }

    /** @return \Illuminate\Support\Collection<int, ContentBlock> */
    private static function backups(string $key, string $locale): \Illuminate\Support\Collection
    {
        return ContentBlock::where('locale', $locale)->where('key', 'like', $key . self::BACKUP . '%')->get();
    }

    /** Копие на реда (старо копие не се презаписва, различно състояние получава нов номер), после запис. */
    private static function write(ContentBlock $row, array $value): void
    {
        $backups = self::backups($row->key, $row->locale);
        if (! $backups->contains(fn ($b) => $b->value == $row->value)) {
            $suffix = $backups->isEmpty() ? '' : '-' . ($backups->count() + 1);
            ContentBlock::create(['key' => $row->key . self::BACKUP . $suffix, 'locale' => $row->locale, 'value' => $row->value]);
        }
        $row->update(['value' => $value]);
    }
}
