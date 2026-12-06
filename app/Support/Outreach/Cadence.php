<?php

namespace App\Support\Outreach;

use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\OutreachSetting;
use App\Models\OutreachSuppression;
use App\Support\Admin\BusinessKeys;
use App\Support\Admin\BusinessMatch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Каденция вместо две писма (ADMIN-PLAN 1.5). След първото писмо (ден 0) следващите стъпки идват по дни: покана в LinkedIn (ден 2, ако
 * има профил), второто писмо (ден 4, съществуващото напомняне) и обаждане (ден 7, ако има телефон). Нищо не излиза само: всяка стъпка
 * е задача в „Днес“ на човека, който е пуснал писмото, с пряко действие, и се отбелязва като направена или пропусната. За бизнес, на
 * когото не се пише по имейл (Markets::emailRule), няма писмо, а само стъпките за LinkedIn и обаждане, от деня, в който е пренасочен.
 * Дните и включените стъпки са в config creatium.outreach.cadence, с корекция от „Автопилот“ (outreach_settings, ключ cadence).
 */
class Cadence
{
    /** Стъпките, които са задачи: ключ => [етикет, по-кратко пояснение]. Първото писмо (ден 0) е самото писмо. */
    public const STEPS = [
        'linkedin' => ['Покана в LinkedIn', 'профилът им е в LinkedIn'],
        'followup' => ['Второ писмо', 'напомняне по имейл'],
        'call' => ['Обаждане', 'има телефон'],
    ];

    /** @return array<string, array{enabled: bool, day: int}> */
    public static function settings(): array
    {
        $defaults = (array) config('creatium.outreach.cadence.steps');
        $saved = (array) OutreachSetting::get('cadence', []);
        $out = [];
        foreach (array_keys(self::STEPS) as $step) {
            $d = (array) ($defaults[$step] ?? []);
            $s = (array) ($saved[$step] ?? []);
            $default = $step === 'followup' ? ($d['day'] ?? (int) config('creatium.outreach.followup_after_days')) : ($d['day'] ?? 1);
            $out[$step] = [
                'enabled' => (bool) ($s['enabled'] ?? $d['enabled'] ?? true),
                'day' => max(1, min(60, (int) ($s['day'] ?? $default))),
            ];
        }

        return $out;
    }

    /** @param array<string, array{enabled?: mixed, day?: mixed}> $values */
    public static function saveSettings(array $values): void
    {
        $clean = [];
        foreach (array_keys(self::STEPS) as $step) {
            $clean[$step] = ['enabled' => ! empty($values[$step]['enabled']), 'day' => max(1, min(60, (int) ($values[$step]['day'] ?? 1)))];
        }
        OutreachSetting::put('cadence', $clean);
    }

    /** След колко дни от първото писмо е второто (и най-рано може да се прати напомняне). */
    public static function followupDays(): int
    {
        return self::settings()['followup']['day'];
    }

    /** Започва каденцията (първото писмо или пренасочването към обаждане или LinkedIn). Само първия път. */
    public static function start(OutreachProspect $prospect, ?int $userId): void
    {
        if (! $prospect->cadence_started_at) {
            $prospect->forceFill(['cadence_started_at' => now(), 'cadence_started_by' => $userId])->save();
        }
    }

    /** Денят 0: началото на каденцията, а за по-стари писма датата на изпращането. */
    public static function anchor(OutreachProspect $prospect): ?Carbon
    {
        return ($prospect->cadence_started_at ?? $prospect->sent_at)?->copy()->timezone('Europe/Sofia')->startOfDay();
    }

    /** Кой отговаря: който е пуснал писмото или е пренасочил бизнеса; иначе този, който го е одобрил. */
    public static function owner(OutreachProspect $prospect): ?int
    {
        return $prospect->cadence_started_by ?? $prospect->approved_by;
    }

    /** Отбелязва стъпка като направена (done) или пропусната (skipped). */
    public static function mark(OutreachProspect $prospect, string $step, string $result, ?int $userId): void
    {
        abort_unless(isset(self::STEPS[$step]) && in_array($result, ['done', 'skipped'], true), 404);
        $state = (array) $prospect->cadence_state;
        $state[$step] = ['status' => $result, 'at' => now()->toIso8601String(), 'by' => $userId];
        $prospect->forceFill(['cadence_state' => $state])->save();
    }

    /** Записът в списъка за обаждане за бизнеса (един на бизнес), създаден при нужда. Не променя статуса на бизнеса. */
    public static function callFor(OutreachProspect $prospect, string $note = 'От каденцията, ден за обаждане.'): OutreachCall
    {
        $host = $prospect->website ? preg_replace('/^www\./', '', (string) parse_url($prospect->website, PHP_URL_HOST)) : null;
        $finding = $prospect->findings[0] ?? null;
        $finding = $finding ? ($prospect->mailLanguage() === 'en' ? (OutreachProspect::findingTextEn($finding)[0] ?? null) : $finding['title']) : null;
        $call = OutreachCall::firstOrNew(['external_id' => 'prospect:' . $prospect->id]);
        if (! $call->exists) {
            $call->fill([
                'name' => $prospect->displayName(),
                'phone' => $prospect->phone,
                'industry' => $prospect->industry,
                'city' => $prospect->city,
                'country' => $prospect->country ?: 'bg',
                'language' => $prospect->mailLanguage(),
                'source_url' => $prospect->website && str_starts_with($prospect->website, 'https://') ? $prospect->website : null,
                'note' => trim(implode("\n", array_filter([
                    $note,
                    $host ? 'Сайт ' . $host : null,
                    $prospect->company_evidence ? 'На сайта пише ' . $prospect->company_evidence : null,
                    $finding ? 'Finding ' . $finding : null,
                ]))),
            ])->save();
        }

        return $call;
    }

    /**
     * Задачите от каденцията за днес и просрочените (най-много overdue_days дни), най-просрочените първи. $userId = null е целият екип;
     * иначе са задачите на човека и на бизнесите без отговорник.
     *
     * @return Collection<int, array{prospect: OutreachProspect, step: string, day: int, due: Carbon, overdue: bool, action: array}>
     */
    public static function tasks(?int $userId = null): Collection
    {
        $settings = array_filter(self::settings(), fn ($s) => $s['enabled']);
        if (! $settings) {
            return collect();
        }
        $today = now('Europe/Sofia')->startOfDay();
        $overdueDays = (int) config('creatium.outreach.cadence.overdue_days', 10);
        $maxDay = max(array_column($settings, 'day'));
        $from = $today->copy()->subDays($maxDay + $overdueDays)->utc();

        $prospects = OutreachProspect::whereIn('status', ['sent', 'routed'])->whereNull('project_id')->whereNull('unsubscribed_at')
            ->whereRaw('coalesce(cadence_started_at, sent_at) >= ?', [$from->toDateTimeString()])
            ->when($userId, fn ($q) => $q->where(fn ($w) => $w->whereRaw('coalesce(cadence_started_by, approved_by) = ?', [$userId])->orWhereRaw('coalesce(cadence_started_by, approved_by) is null')))
            ->get();
        if ($prospects->isEmpty()) {
            return collect();
        }
        $matches = BusinessMatch::forMany($prospects);
        $suppressed = array_flip(OutreachSuppression::whereIn('email', $prospects->pluck('email'))->pluck('email')->all());

        $tasks = collect();
        foreach ($prospects as $prospect) {
            $anchor = self::anchor($prospect);
            $found = $matches[$prospect->id] ?? collect();
            if (! $anchor || isset($suppressed[$prospect->email]) || self::stopped($anchor, $found)) {
                continue;
            }
            foreach ($settings as $step => $s) {
                $due = $anchor->copy()->addDays($s['day']);
                if ($due->gt($today) || $due->lt($today->copy()->subDays($overdueDays))) {
                    continue;
                }
                if (isset(((array) $prospect->cadence_state)[$step])) {
                    continue;
                }
                if ($action = self::applies($prospect, $step, $found)) {
                    $tasks->push(['prospect' => $prospect, 'step' => $step, 'day' => $s['day'], 'due' => $due, 'overdue' => $due->lt($today), 'action' => $action]);
                }
            }
        }

        return $tasks->sortBy([['overdue', 'desc'], fn ($a, $b) => $a['due']->timestamp <=> $b['due']->timestamp])->values();
    }

    /**
     * Спира ли каденцията: вече е отговорил (статусът го изключва по-горе), стал е запитване, или с бизнеса някой вече е говорил
     * извън нашата каденция (преди първото ни писмо, или в запитване, или със знак за интерес или отказ в обаждане или LinkedIn).
     */
    private static function stopped(Carbon $anchor, Collection $found): bool
    {
        foreach ($found as $match) {
            if (! $match['talked']) {
                continue;
            }
            if ($match['type'] === 'project' || $match['type'] === 'prospect') {
                return true;
            }
            if ($match['at'] && $match['at']->copy()->timezone('Europe/Sofia')->lt($anchor)) {
                return true;
            }
            if ($match['type'] === 'call' && in_array($match['status'] ?? null, ['interested', 'client', 'not_interested'], true)) {
                return true;
            }
            if ($match['type'] === 'linkedin' && in_array($match['status'] ?? null, ['replied', 'not_interested'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Има ли смисъл от стъпката за този бизнес сега, и какво е преките ѝ действие: [вид, етикет, адрес]. null = не се показва
     * (няма профил или телефон, не е за този канал, вече е направена от каденцията).
     */
    private static function applies(OutreachProspect $prospect, string $step, Collection $found): ?array
    {
        $routed = $prospect->status === 'routed';
        $emailAllowed = ! $routed && Markets::emailAllowed($prospect);

        return match ($step) {
            'followup' => $prospect->status === 'sent' && $emailAllowed && ! $prospect->followup_sent_at && ! $prospect->followup_not_before?->isFuture()
                ? ['post', 'Напомни', route('admin.outreach.follow-up', $prospect)]
                : null,
            'linkedin' => self::linkedinAction($prospect, $found, $emailAllowed),
            'call' => self::callAction($prospect, $found),
            default => null,
        };
    }

    private static function linkedinAction(OutreachProspect $prospect, Collection $found, bool $emailAllowed): ?array
    {
        $row = $found->firstWhere('type', 'linkedin');
        if ($row) {
            // Поканата вече е изпратена или е по-нататък: стъпката е направена.
            return $row['talked'] ? null : ['get', 'Отвори в LinkedIn', $row['url']];
        }
        // Без запис в LinkedIn се показва само за бизнес, на когото не се пише по имейл: добавя се на ръка с попълнени данни.
        if ($emailAllowed) {
            return null;
        }

        return ['get', 'Добави в LinkedIn', route('admin.linkedin.index', array_filter([
            'company' => $prospect->displayName(), 'city' => $prospect->city, 'industry' => $prospect->industry,
            'website' => $prospect->website, 'email' => $prospect->email, 'phone' => $prospect->phone,
        ]))];
    }

    private static function callAction(OutreachProspect $prospect, Collection $found): ?array
    {
        if (BusinessKeys::phones($prospect->phone, $prospect->country) === []) {
            return null;
        }
        $row = $found->firstWhere('type', 'call');
        if ($row) {
            return $row['talked'] ? null : ['get', 'Отвори обаждането', $row['url']];
        }

        return ['post', 'Към обаждане', route('admin.outreach.cadence.call', $prospect)];
    }
}
