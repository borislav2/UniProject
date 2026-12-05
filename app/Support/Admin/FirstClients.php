<?php

namespace App\Support\Admin;

use App\Models\LinkedinProspect;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\OutreachSetting;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Цел „Първите клиенти“ в „Днес“: колко подписани абонамента до коя дата и седмични действия на човек.
 * Настройките са в outreach_settings (ключ first_clients), без нови таблици. Показват се само броеве, без проценти на превръщане.
 *
 * Подписан абонамент от целта (Project::subscribers(), не отказан) е: спечелено запитване (stage = won), чийто етап е сменен
 * на или след началната дата на целта, или абонамент без етап (създаден директно в админа), създаден на или след нея.
 * Началната дата се въвежда във формата (по подразбиране денят на първото записване).
 *
 * Седмицата е от понеделник по София. Действията се броят от съществуващите таблици:
 *  - emails: първите писма до бизнеси, одобрени от човека (outreach_prospects.approved_by, sent_at);
 *  - calls: обаждания от списъка (outreach_calls.called_by, called_at);
 *  - linkedin: покани (linkedin_prospects.invited_by, invited_at);
 *  - checks: обаждания с резултат „Интерес“ или „Клиент“ (разговорът завършва с предложение за безплатната проверка на сайта).
 */
class FirstClients
{
    public const KEY = 'first_clients';

    /** Седмичните действия: ключ => [етикет, къс етикет]. */
    public const ACTIONS = [
        'emails' => ['Одобрени писма', 'писма'],
        'calls' => ['Обаждания', 'обаждания'],
        'linkedin' => ['Покани в LinkedIn', 'покани'],
        'checks' => ['Предложени проверки на сайт', 'проверки'],
    ];

    /** @return array{subscriptions: int, target_date: ?string, start_date: ?string, weekly: array<int, array<string, int>>} */
    public static function settings(): array
    {
        $saved = (array) OutreachSetting::get(self::KEY, []);
        $weekly = [];
        foreach ((array) ($saved['weekly'] ?? []) as $userId => $targets) {
            $weekly[(int) $userId] = array_map(fn ($key) => max(0, (int) ($targets[$key] ?? 0)), array_combine(array_keys(self::ACTIONS), array_keys(self::ACTIONS)));
        }

        return [
            'subscriptions' => max(0, (int) ($saved['subscriptions'] ?? 0)),
            'target_date' => $saved['target_date'] ?? null,
            'start_date' => $saved['start_date'] ?? null,
            'weekly' => $weekly,
        ];
    }

    public static function save(array $values): void
    {
        OutreachSetting::put(self::KEY, $values);
    }

    /** Целта е зададена, когато има брой абонамента и дата. */
    public static function isSet(?array $settings = null): bool
    {
        $settings ??= self::settings();

        return $settings['subscriptions'] > 0 && filled($settings['target_date']);
    }

    /** Подписаните абонамента от началната дата (виж определението горе). */
    public static function signed(?string $startDate): int
    {
        $start = $startDate ? Carbon::parse($startDate, 'Europe/Sofia')->startOfDay()->utc() : null;

        return Project::subscribers()->where(function ($q) use ($start) {
            $q->where(fn ($w) => $w->where('stage', 'won')->when($start, fn ($x) => $x->where('stage_changed_at', '>=', $start)))
                ->orWhere(fn ($w) => $w->whereNull('stage')->when($start, fn ($x) => $x->where('created_at', '>=', $start)));
        })->count();
    }

    public static function weekStart(): Carbon
    {
        return now('Europe/Sofia')->startOfWeek()->utc();
    }

    /** Направеното тази седмица от човека (null = целият екип). @return array<string, int> */
    public static function done(?int $userId, ?Carbon $from = null): array
    {
        $from ??= self::weekStart();
        $who = fn ($q, string $column) => $userId ? $q->where($column, $userId) : $q->whereNotNull($column);

        return [
            'emails' => $who(OutreachProspect::where('sent_at', '>=', $from), 'approved_by')->count(),
            'calls' => $who(OutreachCall::where('called_at', '>=', $from), 'called_by')->count(),
            'linkedin' => $who(LinkedinProspect::where('invited_at', '>=', $from), 'invited_by')->count(),
            'checks' => $who(OutreachCall::where('called_at', '>=', $from)->whereIn('status', ['interested', 'client']), 'called_by')->count(),
        ];
    }

    /**
     * Лентата за „Днес“ или null, докато целта не е зададена.
     *
     * @param  Collection<int, User>  $team
     * @return null|array{subscriptions: int, signed: int, target_date: Carbon, days_left: int, rows: list<array{name: string, done: array<string,int>, target: ?array<string,int>}>}
     */
    public static function strip(Collection $team, ?User $member): ?array
    {
        $settings = self::settings();
        if (! self::isSet($settings)) {
            return null;
        }
        $target = Carbon::parse($settings['target_date'], 'Europe/Sofia')->startOfDay();
        $from = self::weekStart();
        $people = $member ? collect([$member]) : $team;

        $rows = $people->map(fn (User $user) => [
            'name' => $user->name,
            'done' => self::done($user->id, $from),
            'target' => $settings['weekly'][$user->id] ?? null,
        ])->values()->all();

        if (! $member) {
            $sum = array_fill_keys(array_keys(self::ACTIONS), 0);
            foreach ($settings['weekly'] as $targets) {
                foreach ($targets as $key => $value) {
                    $sum[$key] += $value;
                }
            }
            array_unshift($rows, ['name' => 'Целият екип', 'done' => self::done(null, $from), 'target' => array_sum($sum) > 0 ? $sum : null]);
        }

        return [
            'subscriptions' => $settings['subscriptions'],
            'signed' => self::signed($settings['start_date']),
            'target_date' => $target,
            'days_left' => (int) max(0, now('Europe/Sofia')->startOfDay()->diffInDays($target, false)),
            'rows' => $rows,
        ];
    }
}
