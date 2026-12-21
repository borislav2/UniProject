<?php

namespace App\Support\Admin;

use App\Models\ClientOffer;
use App\Models\OutreachCall;
use App\Models\OutreachCallLog;
use App\Support\Outreach\CallOutcomes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Резултати от обажданията (21.12.2026), върху историята outreach_call_logs. Различава УНИКАЛНИТЕ бизнеси от повторените
 * опити: „набрани бизнеси“ са различни обаждания с поне един опит в периода, „опити“ са всички редове. Проценти са спрямо
 * набраните бизнеси, никога спрямо опитите. Всяка група показва размера си; под creatium.outreach.commercial.small_sample
 * (20) бизнеса е „малка извадка“, а под min_rate_sample (5) процент не се показва изобщо (няма вид на заключение от 2 обаждания).
 * Делене на нула няма: празна група е „няма данни“.
 */
class CallAnalytics
{
    public const RANGES = [
        '0-24' => ['0 до 24', 0, 24],
        '25-49' => ['25 до 49', 25, 49],
        '50-74' => ['50 до 74', 50, 74],
        '75-100' => ['75 до 100', 75, 100],
        'none' => ['без оценка', null, null],
    ];

    /** Метриките на екрана: ключ => етикет. */
    public const METRICS = [
        'contacted' => 'Набрани бизнеси',
        'attempts' => 'Опити за обаждане',
        'answered' => 'Вдигнали',
        'meaningful' => 'Смислени разговори',
        'interested' => 'С интерес',
        'demo_requested' => 'Поискали демо',
        'demo_sent' => 'Изпратено демо',
        'meetings' => 'Уговорени срещи',
        'pricing' => 'Разговор за цена',
        'offers_requested' => 'Поискали оферта',
        'offers_sent' => 'Изпратени оферти',
        'won' => 'Спечелени',
    ];

    /**
     * @param  array{from?: ?string, to?: ?string, industry?: ?string, city?: ?string, range?: ?string}  $filters
     * @return array<string, mixed>
     */
    public static function report(array $filters = []): array
    {
        $calls = self::calls($filters);
        $offers = self::offerProjects($calls);
        $calls = $calls->map(fn (array $c) => $c + ['offer_sent' => $c['project_id'] && $offers->has($c['project_id'])]);

        return [
            'filters' => $filters,
            'summary' => self::metrics($calls),
            'objections' => self::objections($calls),
            'by_industry' => self::breakdown($calls, fn ($c) => $c['industry'] ? (OutreachCall::INDUSTRIES[mb_strtolower($c['industry'])] ?? $c['industry']) : 'Без вид'),
            'by_city' => self::breakdown($calls, fn ($c) => $c['city'] ?: 'Без град', 15),
            'by_score' => self::breakdown($calls, fn ($c) => self::rangeLabel($c['score']), null, array_column(self::RANGES, 0)),
            'small_sample' => (int) config('creatium.outreach.commercial.small_sample', 20),
            'min_rate_sample' => (int) config('creatium.outreach.commercial.min_rate_sample', 5),
        ];
    }

    /** Филтрите за екрана: нормализирани, само известни стойности. @return array{from: ?string, to: ?string, industry: ?string, city: ?string, range: ?string} */
    public static function filters(array $input): array
    {
        $date = function ($v) {
            try {
                return filled($v) ? Carbon::createFromFormat('Y-m-d', (string) $v)->toDateString() : null;
            } catch (\Throwable) {
                return null;
            }
        };

        return [
            'from' => $date($input['from'] ?? null),
            'to' => $date($input['to'] ?? null),
            'industry' => filled($input['industry'] ?? null) ? (string) $input['industry'] : null,
            'city' => filled($input['city'] ?? null) ? (string) $input['city'] : null,
            'range' => isset(self::RANGES[$input['range'] ?? '']) ? $input['range'] : null,
        ];
    }

    /**
     * Един ред на обаждане с опитите му в периода.
     *
     * @return Collection<int, array{id: int, attempts: int, outcomes: list<string>, kinds: list<string>, industry: ?string, city: ?string, score: ?int, project_id: ?int, offer_sent?: bool}>
     */
    private static function calls(array $filters): Collection
    {
        $query = OutreachCallLog::query()
            ->join('outreach_calls as c', 'c.id', '=', 'outreach_call_logs.outreach_call_id')
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('outreach_call_logs.created_at', '>=', Carbon::parse($v, 'Europe/Sofia')->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('outreach_call_logs.created_at', '<=', Carbon::parse($v, 'Europe/Sofia')->endOfDay()->utc()))
            ->when($filters['industry'] ?? null, fn ($q, $v) => $q->where('c.industry', $v))
            ->when($filters['city'] ?? null, fn ($q, $v) => $q->where('c.city', $v))
            ->when($filters['range'] ?? null, function ($q, $v) {
                [, $min, $max] = self::RANGES[$v];

                return $min === null ? $q->whereNull('c.commercial_score') : $q->whereBetween('c.commercial_score', [$min, $max]);
            });

        return $query->get(['outreach_call_logs.outreach_call_id as call_id', 'outreach_call_logs.outcome', 'outreach_call_logs.kind', 'c.industry', 'c.city', 'c.commercial_score', 'c.project_id'])
            ->groupBy('call_id')
            ->map(fn (Collection $rows, $id) => [
                'id' => (int) $id,
                'attempts' => $rows->count(),
                'outcomes' => $rows->pluck('outcome')->unique()->values()->all(),
                'kinds' => $rows->pluck('kind')->unique()->values()->all(),
                'industry' => $rows->first()->industry,
                'city' => $rows->first()->city,
                'score' => $rows->first()->commercial_score === null ? null : (int) $rows->first()->commercial_score,
                'project_id' => $rows->first()->project_id ? (int) $rows->first()->project_id : null,
            ])->values();
    }

    /** Проектите с поне една изпратена онлайн оферта (един запрос). @return Collection<int, true> */
    private static function offerProjects(Collection $calls): Collection
    {
        $ids = $calls->pluck('project_id')->filter()->unique()->values();

        return $ids->isEmpty() ? collect() : ClientOffer::whereIn('project_id', $ids)->distinct()->pluck('project_id')->mapWithKeys(fn ($id) => [(int) $id => true]);
    }

    /**
     * Метриките за група обаждания. Всеки бизнес се брои веднъж, колкото и пъти да е набиран.
     *
     * @param  Collection<int, array<string, mixed>>  $calls
     * @return array<string, int>
     */
    public static function metrics(Collection $calls): array
    {
        $has = fn (array $c, array $outcomes) => array_intersect($c['outcomes'], $outcomes) !== [];

        return [
            'contacted' => $calls->count(),
            'attempts' => (int) $calls->sum('attempts'),
            'answered' => $calls->filter(fn ($c) => array_diff($c['outcomes'], CallOutcomes::NOT_ANSWERED) !== [])->count(),
            'meaningful' => $calls->filter(fn ($c) => array_intersect($c['kinds'], [CallOutcomes::KIND_OBJECTION, CallOutcomes::KIND_STAGE]) !== [])->count(),
            'interested' => $calls->filter(fn ($c) => $has($c, CallOutcomes::INTEREST))->count(),
            'demo_requested' => $calls->filter(fn ($c) => $has($c, ['demo_requested', 'demo_sent']))->count(),
            'demo_sent' => $calls->filter(fn ($c) => $has($c, ['demo_sent']))->count(),
            'meetings' => $calls->filter(fn ($c) => $has($c, ['meeting_scheduled']))->count(),
            'pricing' => $calls->filter(fn ($c) => $has($c, ['pricing_requested']))->count(),
            'offers_requested' => $calls->filter(fn ($c) => $has($c, ['offer_requested']))->count(),
            'offers_sent' => $calls->filter(fn ($c) => ! empty($c['offer_sent']))->count(),
            'won' => $calls->filter(fn ($c) => $has($c, ['won']))->count(),
        ];
    }

    /** Най-честите възражения: колко различни бизнеса са ги казали. @return list<array{key: string, label: string, count: int, rate: ?array}> */
    private static function objections(Collection $calls): array
    {
        $total = $calls->count();
        $keys = array_keys(array_filter(CallOutcomes::OUTCOMES, fn ($o) => $o[1] === CallOutcomes::KIND_OBJECTION));

        return collect($keys)->map(fn ($key) => [
            'key' => $key,
            'label' => CallOutcomes::label($key),
            'count' => $calls->filter(fn ($c) => in_array($key, $c['outcomes'], true))->count(),
        ])->filter(fn ($r) => $r['count'] > 0)->sortByDesc('count')->values()->map(fn ($r) => $r + ['rate' => self::rate($r['count'], $total)])->all();
    }

    /**
     * Групиране по вид, град или обхват на приоритета: метриките и размерът на всяка група.
     *
     * @param  list<string>|null  $order  фиксиран ред на групите (иначе по брой набрани)
     * @return list<array{label: string, metrics: array<string, int>, interested_rate: ?array, won_rate: ?array}>
     */
    private static function breakdown(Collection $calls, \Closure $key, ?int $limit = null, ?array $order = null): array
    {
        $groups = $calls->groupBy($key)->map(fn (Collection $group, $label) => ['label' => (string) $label, 'metrics' => self::metrics($group)]);
        $groups = $order
            ? collect($order)->map(fn ($label) => $groups[$label] ?? ['label' => $label, 'metrics' => self::metrics(collect())])
            : $groups->sortByDesc(fn ($g) => $g['metrics']['contacted'])->values();
        if ($limit) {
            $groups = $groups->take($limit);
        }

        return $groups->map(fn ($g) => $g + [
            'interested_rate' => self::rate($g['metrics']['interested'], $g['metrics']['contacted']),
            'won_rate' => self::rate($g['metrics']['won'], $g['metrics']['contacted']),
        ])->values()->all();
    }

    /**
     * Процент със знаците за честност: null без данни; „малка“ под small_sample; „недостатъчна“ под min_rate_sample (тогава
     * процентът не се показва). Никога не дели на нула.
     *
     * @return array{value: ?int, num: int, den: int, small: bool, insufficient: bool}|null
     */
    public static function rate(int $num, int $den): ?array
    {
        if ($den <= 0) {
            return null;
        }
        $insufficient = $den < (int) config('creatium.outreach.commercial.min_rate_sample', 5);

        return [
            'value' => $insufficient ? null : (int) round($num / $den * 100),
            'num' => $num,
            'den' => $den,
            'small' => $den < (int) config('creatium.outreach.commercial.small_sample', 20),
            'insufficient' => $insufficient,
        ];
    }

    private static function rangeLabel(?int $score): string
    {
        if ($score === null) {
            return self::RANGES['none'][0];
        }
        foreach (self::RANGES as [$label, $min, $max]) {
            if ($min !== null && $score >= $min && $score <= $max) {
                return $label;
            }
        }

        return self::RANGES['none'][0];
    }
}
