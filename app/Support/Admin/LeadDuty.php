<?php

namespace App\Support\Admin;

use App\Models\OutreachSetting;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Дежурен за новите запитвания (ADMIN-PLAN 2.5): по ред на тримата от екипа.
 * Настройката е в outreach_settings, ключ lead_duty: ['mode' => 'lead'|'day', 'user_ids' => [...]].
 * Без записан списък дежурни са хората с профил dev, sales или brand (общият профил „Админ“ не дежури).
 *  - lead: всяко ново запитване отива при следващия по ред (след последния, взел запитване; пази се в lead_duty_state);
 *  - day: един човек за цял ден, сменя се всеки ден по реда на списъка (по датата в София).
 */
class LeadDuty
{
    public const MODES = ['lead' => 'По запитване (всяко следващо е за следващия)', 'day' => 'По ден (един човек за целия ден)'];

    /** @return array{mode: string, user_ids: list<int>} */
    public static function settings(): array
    {
        $saved = OutreachSetting::get('lead_duty', []);
        $saved = is_array($saved) ? $saved : [];

        return [
            'mode' => array_key_exists($saved['mode'] ?? null, self::MODES) ? $saved['mode'] : 'lead',
            'user_ids' => array_values(array_map('intval', $saved['user_ids'] ?? [])),
        ];
    }

    public static function save(string $mode, array $userIds): void
    {
        OutreachSetting::put('lead_duty', [
            'mode' => array_key_exists($mode, self::MODES) ? $mode : 'lead',
            'user_ids' => User::whereIn('id', array_map('intval', $userIds))->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all(),
        ]);
    }

    /** Дежурните по ред на id. @return Collection<int, User> */
    public static function members(): Collection
    {
        $ids = self::settings()['user_ids'];
        $query = $ids ? User::whereIn('id', $ids) : User::whereIn('profile', ['dev', 'sales', 'brand']);

        return $query->orderBy('id')->get(['id', 'name', 'profile']);
    }

    /**
     * Кой дежури сега. mode lead: следващият след последния; $advance = true запомня избора (не при суха проба).
     * Връща null, когато няма дежурни.
     */
    public static function onDuty(bool $advance = true): ?User
    {
        $members = self::members();
        if ($members->isEmpty()) {
            return null;
        }

        if (self::settings()['mode'] === 'day') {
            $day = intdiv(now('Europe/Sofia')->startOfDay()->getTimestamp() + now('Europe/Sofia')->utcOffset() * 60, 86400);

            return $members->values()[$day % $members->count()];
        }

        $state = OutreachSetting::get('lead_duty_state', []);
        $last = (int) (is_array($state) ? ($state['last_user_id'] ?? 0) : 0);
        $next = $members->first(fn (User $u) => $u->id > $last) ?? $members->first();
        if ($advance) {
            OutreachSetting::put('lead_duty_state', ['last_user_id' => $next->id]);
        }

        return $next;
    }
}
