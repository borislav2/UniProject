<?php

namespace App\Support\Outreach;

use App\Models\OutreachCall;
use Illuminate\Support\Carbon;

/**
 * Търговски приоритет на обаждане: прозрачно число от 0 до 100, сметнато само от потвърдени сигнали (config
 * creatium.outreach.commercial). Не е вероятност за покупка и не изхвърля никого: ниското число само слага бизнеса по-назад.
 *
 * Автоматични сигнали (от данните, които вече имаме): няма собствен сайт, поне 20 отзива, поне 50 отзива (още точки),
 * оценка над 4,3, бранш с по-висока стойност. Ръчни сигнали (социална мрежа, скорошни отзиви, платена реклама, разширяване)
 * носят точки само когато някой ги е потвърдил с източник и дата (commercial_signals). Нищо не се измисля: непознатото
 * не носи точки и се показва като „липсва информация“, различно от „не е изпълнено“ (например 0 отзива).
 * Не се дублира score на опашката (мобилен номер и пасване на бранша): търговският приоритет е отделна колона.
 */
class CommercialScore
{
    public const LABELS = [
        'no_website' => 'Няма собствен сайт',
        'reviews_20' => 'Поне 20 отзива',
        'reviews_50' => 'Поне 50 отзива',
        'rating' => 'Оценка над 4,3',
        'high_value' => 'Бранш с по-висока стойност',
        'social_active' => 'Активна социална мрежа',
        'recent_reviews' => 'Скорошни отзиви',
        'paid_ads' => 'Платена реклама',
        'expansion' => 'Разширяване на бизнеса',
    ];

    /** Сигнали, които не се виждат от наличните данни: потвърждават се ръчно с източник и дата. */
    public const MANUAL = ['social_active', 'recent_reviews', 'paid_ads', 'expansion'];

    /**
     * @return array{earned: int, max: int, rows: list<array{key: string, label: string, max: int, earned: int, state: string, evidence: ?string, manual: bool}>, reasons: list<string>, missing: list<string>}
     */
    public static function for(OutreachCall $call): array
    {
        $w = (array) config('creatium.outreach.commercial.weights');
        $rows = [];
        $add = function (string $key, string $state, ?string $evidence = null) use (&$rows, $w) {
            $max = (int) ($w[$key] ?? 0);
            $rows[] = [
                'key' => $key,
                'label' => self::LABELS[$key],
                'max' => $max,
                'earned' => $state === 'earned' ? $max : 0,
                'state' => $state,
                'evidence' => $evidence,
                'manual' => in_array($key, self::MANUAL, true),
            ];
        };

        // Собствен сайт: потвърдено само когато търсенето е записало „без сайт“. Стар ред без този знак е непознат, не „има сайт“.
        $add('no_website', $call->no_site ? 'earned' : 'unknown', $call->no_site
            ? ($call->site_url ? 'Само страница в социална мрежа или платформа' : 'В картата няма сайт')
            : 'Не е проверено в търсене без сайт');

        $reviews = $call->reviews_count;
        $min = (int) config('creatium.outreach.commercial.reviews_min', 20);
        $more = (int) config('creatium.outreach.commercial.reviews_more', 50);
        foreach (['reviews_20' => $min, 'reviews_50' => $more] as $key => $threshold) {
            if ($reviews === null) {
                $add($key, 'unknown', 'Няма данни за отзиви');
            } else {
                $add($key, $reviews >= $threshold ? 'earned' : 'not_met', $reviews . ' ' . ($reviews === 1 ? 'отзив' : 'отзива'));
            }
        }

        $above = (float) config('creatium.outreach.commercial.rating_above', 4.3);
        if ($call->rating === null) {
            $add('rating', 'unknown', 'Няма оценка в картата');
        } else {
            $add('rating', $call->rating > $above ? 'earned' : 'not_met', 'Оценка ' . self::number($call->rating));
        }

        $hv = self::highValue($call);
        $add('high_value', $hv['state'], $hv['evidence']);

        foreach (self::MANUAL as $key) {
            $signal = self::valid($call->commercial_signals[$key] ?? null);
            $add($key, $signal ? 'earned' : 'unknown', $signal
                ? 'Потвърдено на ' . Carbon::parse($signal['date'])->format('d.m.Y') . ', източник ' . $signal['source']
                : 'Не е потвърдено');
        }

        $earned = (int) min(100, array_sum(array_column($rows, 'earned')));

        return [
            'earned' => $earned,
            'max' => (int) array_sum($w),
            'rows' => $rows,
            'reasons' => array_values(array_map(fn ($r) => $r['label'] . ($r['evidence'] ? ' (' . $r['evidence'] . ')' : ''), array_filter($rows, fn ($r) => $r['state'] === 'earned'))),
            'missing' => array_values(array_map(fn ($r) => $r['label'], array_filter($rows, fn ($r) => $r['state'] === 'unknown'))),
        ];
    }

    /** Бранш с по-висока стойност: дума от списъка във вида на бизнеса или в категорията от картата. @return array{state: string, evidence: ?string} */
    public static function highValue(OutreachCall $call): array
    {
        $haystack = mb_strtolower(trim($call->industry . ' ' . $call->maps_category));
        if ($haystack === '') {
            return ['state' => 'unknown', 'evidence' => 'Няма вид бизнес'];
        }
        foreach ((array) config('creatium.outreach.commercial.high_value_industries') as $word) {
            $word = mb_strtolower(trim((string) $word));
            if ($word !== '' && str_contains($haystack, $word)) {
                return ['state' => 'earned', 'evidence' => $call->industryLabel() ?: $call->maps_category];
            }
        }

        return ['state' => 'not_met', 'evidence' => $call->industryLabel() ?: $call->maps_category];
    }

    /**
     * Записва или маха ръчно потвърден сигнал. Без източник и дата не се записва: точки се дават само за потвърдено.
     *
     * @throws \InvalidArgumentException
     */
    public static function confirm(OutreachCall $call, string $key, bool $verified, ?string $source, ?string $date, ?int $userId = null): void
    {
        if (! in_array($key, self::MANUAL, true)) {
            throw new \InvalidArgumentException('Непознат сигнал.');
        }
        $signals = (array) $call->commercial_signals;
        if (! $verified) {
            unset($signals[$key]);
        } else {
            $source = trim((string) $source);
            if ($source === '' || ! $date || ! ($d = Carbon::createFromFormat('Y-m-d', $date)) || $d->isFuture()) {
                throw new \InvalidArgumentException('Потвърденият сигнал има нужда от източник и дата, които не са в бъдещето.');
            }
            $signals[$key] = ['verified' => true, 'source' => mb_substr($source, 0, 255), 'date' => $d->toDateString(), 'by' => $userId];
        }
        $call->commercial_signals = $signals ?: null;
        $call->save();
    }

    /** @return array{verified: true, source: string, date: string}|null */
    private static function valid(mixed $signal): ?array
    {
        if (! is_array($signal) || empty($signal['verified']) || blank($signal['source'] ?? null) || blank($signal['date'] ?? null)) {
            return null;
        }
        try {
            return Carbon::parse($signal['date'])->isFuture() ? null : $signal;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function number(float $value): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.'));
    }
}
