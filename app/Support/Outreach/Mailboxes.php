<?php

namespace App\Support\Outreach;

use App\Models\ClientEmail;
use App\Models\OutreachProspect;
use App\Models\OutreachSetting;
use App\Support\Notify\Telegram;
use Illuminate\Support\Carbon;

/**
 * Пощенските кутии за писма до потенциални клиенти: списъкът (creatium.outreach.mailboxes, мейлъри outreach_N), загряването,
 * дневната квота на всяка, паузата между писмата, здравето (пауза при провали) и изборът на кутия за писмо.
 *
 * Без списък (OUTREACH_MAILBOXES) има една кутия „0“: старата единична поща `outreach`, без загряване и без пауза между писмата,
 * така че всичко работи точно както преди. Тук няма пароли: SMTP данните са само в config/mail.php.
 */
class Mailboxes
{
    /** Таванът на старата единична кутия: реалният лимит е creatium.outreach.daily_limit (виж Outreach::dailyLimit). */
    public const LEGACY_MAX = 500;

    /** @return list<array{id: string, mailer: string, address: ?string, name: string, signer: ?string, daily_max: int, start_date: ?string, legacy: bool}> */
    public static function all(): array
    {
        $list = (array) config('creatium.outreach.mailboxes', []);
        if ($list === []) {
            return [[
                'id' => '0', 'mailer' => 'outreach', 'address' => config('creatium.outreach.from_address'),
                'name' => (string) config('creatium.outreach.from_name'), 'signer' => null,
                'daily_max' => self::LEGACY_MAX, 'start_date' => null, 'legacy' => true,
            ]];
        }

        return array_map(fn ($mb) => $mb + ['legacy' => false], $list);
    }

    public static function legacy(): bool
    {
        return (array) config('creatium.outreach.mailboxes', []) === [];
    }

    /** Кутиите с адрес и SMTP сървър. @return list<array> */
    public static function usable(): array
    {
        return array_values(array_filter(self::all(), fn ($mb) => filled($mb['address']) && filled(config("mail.mailers.{$mb['mailer']}.host"))));
    }

    public static function find(?string $id): ?array
    {
        foreach (self::usable() as $mb) {
            if ($mb['id'] === (string) $id) {
                return $mb;
            }
        }

        return null;
    }

    // ---------------------------------------------------------------- загряване и квота

    /** Колко писма са излезли днес от кутията (старата кутия брои и писмата от преди списъка). */
    public static function sentToday(array $mb): int
    {
        return self::sentQuery($mb)->where('sent_at', '>=', now()->startOfDay())->count();
    }

    public static function lastSentAt(array $mb): ?Carbon
    {
        $at = self::sentQuery($mb)->max('sent_at');

        return $at ? Carbon::parse($at) : null;
    }

    private static function sentQuery(array $mb)
    {
        return ClientEmail::whereNotNull('outreach_prospect_id')->whereNotNull('sent_at')
            ->where(fn ($q) => $q->where('mailbox', $mb['id'])->when($mb['legacy'], fn ($q) => $q->orWhereNull('mailbox')));
    }

    /** Денят от загряването (1 е първият), null за кутия без загряване, 0 или по-малко преди началната дата. */
    public static function warmupDay(array $mb, ?Carbon $now = null): ?int
    {
        if ($mb['legacy']) {
            return null;
        }
        $today = ($now ?? now())->copy()->timezone('Europe/Sofia')->startOfDay();
        $start = filled($mb['start_date']) ? self::parseDate($mb['start_date']) : null;
        if (! $start) {
            // Без START_DATE загряването започва с първото писмо от кутията.
            $first = ClientEmail::whereNotNull('outreach_prospect_id')->whereNotNull('sent_at')->where('mailbox', $mb['id'])->min('sent_at');
            $start = $first ? Carbon::parse($first)->timezone('Europe/Sofia')->startOfDay() : $today;
        }

        return (int) $start->diffInDays($today, false) + 1;
    }

    private static function parseDate(string $date): ?Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d', trim($date), 'Europe/Sofia')->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /** Колко писма са позволени днес: min(daily_max, start + step * floor(дни от началото / every_days)); преди началната дата 0. */
    public static function allowedToday(array $mb, ?Carbon $now = null): int
    {
        $day = self::warmupDay($mb, $now);

        return $day === null ? $mb['daily_max'] : self::ramp($day - 1, $mb['daily_max']);
    }

    /** Чистата сметка на рампата за броя изминали дни от началото. */
    public static function ramp(int $daysSinceStart, int $dailyMax): int
    {
        if ($daysSinceStart < 0) {
            return 0;
        }
        $w = config('creatium.outreach.warmup');

        return min($dailyMax, (int) $w['start'] + (int) $w['step'] * intdiv($daysSinceStart, max(1, (int) $w['every_days'])));
    }

    public static function remaining(array $mb): int
    {
        return max(0, self::allowedToday($mb) - self::sentToday($mb));
    }

    // ---------------------------------------------------------------- пауза между писмата

    /** Секунди до следващото позволено писмо от кутията (0 = може сега). Старата единична кутия няма пауза. */
    public static function waitSeconds(array $mb): int
    {
        $spacing = (int) config('creatium.outreach.spacing_seconds');
        if ($mb['legacy'] || $spacing < 1) {
            return 0;
        }
        $last = self::lastSentAt($mb);

        return $last ? max(0, $last->getTimestamp() + $spacing - now()->getTimestamp()) : 0;
    }

    // ---------------------------------------------------------------- здраве

    public static function state(): array
    {
        return (array) OutreachSetting::get('mailbox_state', []);
    }

    public static function pausedUntil(array $mb): ?Carbon
    {
        $until = self::state()[$mb['id']]['paused_until'] ?? null;
        $until = $until ? Carbon::parse($until) : null;

        return $until && $until->isFuture() ? $until : null;
    }

    private static function remember(string $id, array $changes): void
    {
        $state = self::state();
        $state[$id] = $changes + ($state[$id] ?? []);
        OutreachSetting::put('mailbox_state', $state);
    }

    /** Неуспешно пращане: запомня грешката (без паролата) и проверява дали кутията не трябва да е на пауза. */
    public static function recordFailure(array $mb, string $error): void
    {
        self::remember($mb['id'], ['last_error' => mb_substr(self::scrub($mb, $error), 0, 250), 'last_error_at' => now()->toIso8601String()]);
        self::guard($mb);
    }

    public static function recordSuccess(array $mb): void
    {
        if (! empty(self::state()[$mb['id']]['last_error'])) {
            self::remember($mb['id'], ['last_error' => null]);
        }
    }

    /** Маха паролата и входното име от текст за грешка, преди да се запише или покаже. */
    public static function scrub(array $mb, string $text): string
    {
        foreach (['password', 'username'] as $key) {
            $secret = (string) config("mail.mailers.{$mb['mailer']}.{$key}");
            if (strlen($secret) >= 4) {
                $text = str_replace($secret, '***', $text);
            }
        }

        return $text;
    }

    /** Проверка на здравето: твърде много провали за последните дни или няколко подред слагат кутията на пауза. Връща true, ако я спре. */
    public static function guard(array $mb): bool
    {
        if (self::pausedUntil($mb)) {
            return false;
        }
        $h = config('creatium.outreach.mailbox_health');
        $from = now()->subDays((int) $h['window_days']);
        // След пауза старите провали не се броят втори път.
        $counted = ($c = self::state()[$mb['id']]['counted_from'] ?? null) ? Carbon::parse($c) : null;

        $attempts = fn () => ClientEmail::where('template', 'like', 'outreach%')->where('mailbox', $mb['id'])->where('created_at', '>=', $from)
            ->when($counted, fn ($q) => $q->where('created_at', '>', $counted));
        $total = $attempts()->count();
        $failed = $attempts()->whereNull('sent_at')->whereNotNull('error')->count();
        $need = (int) $h['consecutive_failures'];
        $last = $attempts()->latest('id')->limit($need)->get(['sent_at', 'error']);
        $streak = $last->count() >= $need && $last->every(fn ($e) => $e->sent_at === null && $e->error !== null);
        $rate = $total > 0 ? $failed / $total : 0;
        $tooMany = $total >= (int) $h['min_attempts'] && $rate > (float) $h['max_failure_rate'];

        if (! $streak && ! $tooMany) {
            return false;
        }

        $until = now()->addHours((int) $h['pause_hours']);
        $reason = $tooMany
            ? sprintf('%d от %d пращания са неуспешни (%s%%) за %d дни', $failed, $total, round($rate * 100, 1), $h['window_days'])
            : "{$need} неуспешни пращания подред";
        self::remember($mb['id'], ['paused_until' => $until->toIso8601String(), 'counted_from' => now()->toIso8601String(), 'paused_reason' => $reason]);

        Telegram::later('<b>Пощенска кутия на пауза</b>' . "\n" . e($mb['address']) . ' е спряна до ' . $until->timezone('Europe/Sofia')->format('d.m H:i') . '. ' . e($reason) . '.');

        return true;
    }

    // ---------------------------------------------------------------- избор

    /**
     * Коя кутия да изпрати писмото. Напомняне излиза от кутията, която е писала първо (при стара поща без запис: от „0“, ако я има).
     * Първо писмо: кутията с най-много оставаща квота днес, при равенство най-отдавна писала (редуване).
     *
     * mailbox = null и wait > 0: чака паузата между писмата. error: няма как да излезе сега (пауза или квота, blocked = минава с времето).
     *
     * @return array{mailbox: ?array, wait: int, error: ?string, blocked: bool}
     */
    public static function pick(?OutreachProspect $prospect = null, bool $followUp = false): array
    {
        $usable = self::usable();
        if ($usable === []) {
            return ['mailbox' => null, 'wait' => 0, 'error' => 'Пощата за потенциални клиенти не е настроена (OUTREACH_MAIL_*). Пуснете на сървъра bash deploy/configure-outreach-mail.sh.', 'blocked' => false];
        }

        $pinned = null;
        if ($followUp && $prospect) {
            $pinned = self::find($prospect->mailbox ?? (self::legacy() ? '0' : null));
        }

        $ok = [];
        $notes = [];
        foreach ($pinned ? [$pinned] : $usable as $mb) {
            if ($until = self::pausedUntil($mb)) {
                $notes[] = "{$mb['address']} е на пауза до " . $until->timezone('Europe/Sofia')->format('d.m H:i');
            } elseif (self::remaining($mb) < 1) {
                $notes[] = "{$mb['address']} е изчерпала квотата си за днес (" . self::allowedToday($mb) . ')';
            } else {
                $ok[] = $mb;
            }
        }

        if ($ok === []) {
            $text = self::legacy() && ! $pinned
                ? 'Дневният лимит от ' . Outreach::dailyLimit() . ' писма е достигнат. Продължете утре, за да не попаднем в спам.'
                : ($pinned ? 'Напомнянето излиза от кутията, от която е първото писмо: ' : 'Няма кутия, от която да излезе писмото: ') . implode('; ', $notes) . '. Опитайте по-късно.';

            return ['mailbox' => null, 'wait' => 0, 'error' => $text, 'blocked' => true];
        }

        $ready = array_values(array_filter($ok, fn ($mb) => self::waitSeconds($mb) === 0));
        if ($ready === []) {
            return ['mailbox' => null, 'wait' => min(array_map(fn ($mb) => self::waitSeconds($mb), $ok)), 'error' => null, 'blocked' => false];
        }

        usort($ready, function ($a, $b) {
            $byQuota = self::remaining($b) <=> self::remaining($a);

            return $byQuota !== 0 ? $byQuota : (self::lastSentAt($a)?->getTimestamp() ?? 0) <=> (self::lastSentAt($b)?->getTimestamp() ?? 0);
        });

        return ['mailbox' => $ready[0], 'wait' => 0, 'error' => null, 'blocked' => false];
    }

    /** Колко още писма могат да излязат днес от всички кутии (без паузираните), без общия таван. */
    public static function capacity(): int
    {
        $sum = 0;
        foreach (self::usable() as $mb) {
            if (! self::pausedUntil($mb)) {
                $sum += self::remaining($mb);
            }
        }

        return $sum;
    }

    // ---------------------------------------------------------------- екран (без тайни)

    /** @return list<array<string, mixed>> */
    public static function overview(): array
    {
        $state = self::state();
        $rows = [];
        foreach (self::all() as $mb) {
            $usable = filled($mb['address']) && filled(config("mail.mailers.{$mb['mailer']}.host"));
            $day = self::warmupDay($mb);
            $until = $usable ? self::pausedUntil($mb) : null;
            $rows[] = [
                'id' => $mb['id'],
                'address' => $mb['address'],
                'signer' => $mb['signer'],
                'legacy' => $mb['legacy'],
                'usable' => $usable,
                'sent' => $usable ? self::sentToday($mb) : 0,
                'allowed' => $usable ? self::allowedToday($mb) : 0,
                'daily_max' => $mb['daily_max'],
                'warmup_day' => $day,
                'start_date' => $mb['start_date'],
                'before_start' => $day !== null && $day < 1,
                'paused_until' => $until,
                'paused_reason' => $until ? ($state[$mb['id']]['paused_reason'] ?? null) : null,
                'last_error' => $state[$mb['id']]['last_error'] ?? null,
                'last_error_at' => ! empty($state[$mb['id']]['last_error_at']) ? Carbon::parse($state[$mb['id']]['last_error_at']) : null,
                'last_sent_at' => $usable ? self::lastSentAt($mb) : null,
            ];
        }

        return $rows;
    }
}
