<?php

namespace App\Support\Admin;

use App\Models\Project;
use App\Models\User;
use App\Support\Notify\Telegram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Второ напомняне за запитване, което никой не е отворил (ADMIN-PLAN 2.5).
 * Кандидат: етап „Ново“, не е прочетено и не е отваряно от човек от екипа (projects.first_viewed_at, projects.read_at),
 * по-старо от config creatium.lead_reminders.after_minutes (30), не по-старо от max_age_hours (72) и още без напомняне.
 * Върви само в работно време по София (дни и часове в конфигурацията). За всяко: Telegram към дежурния (LeadDuty) и
 * бележка в историята. Запитване БЕЗ човек получава за водещ дежурния (assigned_to), така че „Без човек“ се празни по ред;
 * запитване с водещ напомня на него. Без настроен Telegram записването и водещият пак се правят, само съобщение няма.
 * Не праща нищо на клиента. Най-много per_tick напомняния на пускане.
 */
class LeadReminders
{
    public static function enabled(): bool
    {
        return (bool) config('creatium.lead_reminders.enabled');
    }

    public static function inWindow(?Carbon $now = null): bool
    {
        $now = ($now ?? now())->copy()->timezone('Europe/Sofia');
        $cfg = config('creatium.lead_reminders');

        return in_array($now->dayOfWeekIso, (array) $cfg['days'], true) && $now->hour >= (int) $cfg['from_hour'] && $now->hour < (int) $cfg['to_hour'];
    }

    public static function candidates(): Builder
    {
        $cfg = config('creatium.lead_reminders');

        return Project::query()->where('stage', 'new')
            ->whereNull('first_viewed_at')->whereNull('read_at')->whereNull('lead_reminded_at')
            ->where('created_at', '<=', now()->subMinutes((int) $cfg['after_minutes']))
            ->where('created_at', '>=', now()->subHours((int) $cfg['max_age_hours']))
            ->orderBy('created_at');
    }

    /**
     * @return Collection<int, array{project: Project, duty: ?User, assigned: bool}>
     */
    public function run(bool $dryRun = false, bool $ignoreHours = false): Collection
    {
        if (! $ignoreHours && ! self::inWindow()) {
            return collect();
        }

        $done = collect();
        foreach (self::candidates()->with('assignee')->limit((int) config('creatium.lead_reminders.per_tick'))->get() as $project) {
            $duty = $project->assignee ?? LeadDuty::onDuty(! $dryRun);
            $assign = $project->assigned_to === null && $duty !== null;
            $done->push(['project' => $project, 'duty' => $duty, 'assigned' => $assign]);
            if ($dryRun) {
                continue;
            }

            // Първо записваме, после пращаме: така едно запитване никога не получава две напомняния.
            $project->forceFill(['lead_reminded_at' => now()] + ($assign ? ['assigned_to' => $duty->id] : []))->save();
            $minutes = max(1, (int) $project->created_at->diffInMinutes(now()));
            $project->notes()->create([
                'user_id' => null,
                'kind' => 'stage',
                'body' => 'Никой не е отворил запитването ' . $minutes . ' минути.' . ($duty ? ' Дежурен: ' . $duty->name . ($assign ? ' (водещ)' : '') . '.' : ''),
            ]);
            Telegram::leadReminder($project, $duty, $minutes);
        }

        return $done;
    }
}
