<?php

namespace App\Support\Outreach;

use App\Models\ClientEmail;
use App\Models\OutreachProspect;
use App\Models\OutreachSetting;
use App\Models\OutreachSuppression;
use App\Support\Admin\BusinessMatch;
use App\Support\Notify\Telegram;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Пълният автопилот (по желание, изключен по подразбиране): сам одобрява и праща първите писма и напомнянето (ден 4) на чернови, които
 * минават ВСИЧКИ охранители (AutoGuardrails). Това заменя правилото „автопилотът никога не праща“, но само докато е включен.
 *
 * Включен е, когато: аварийният ключ OUTREACH_AUTOSEND=true в .env, настройката „Пълен автопилот“ на екрана „Автопилот“, няма автоматично или ръчно
 * спиране и обикновената пауза на автопилота не е натисната. Пращането минава САМО през Sender (approved_by остава празно, approved_auto = true,
 * client_emails.auto = true): отделна поща, квоти и загряване на кутиите, пауза между писмата (опашка), дневен таван, правилата на пазара.
 * Работи само в работно време (08:00 до 20:00 София, без уикенд по подразбиране). Обажданията и LinkedIn остават за хора.
 *
 * Спира сам (Telegram), докато човек не натисне „Включи отново“, при: кутия, сложена на пауза от охранителя на здравето днес, отписвания над
 * 2% от автоматичните писма за 7 дни (при поне 30 писма), отписване със „spam“ или „complaint“ или отказ на SMTP със спам маркер.
 */
class FullAutopilot
{
    public const DEFAULTS = ['enabled' => false, 'claude_letters' => false, 'min_score' => null, 'allow_risky' => false, 'allow_partners' => false, 'weekends' => false, 'kreo_replies' => false];

    // ---------------------------------------------------------------- настройки и състояние

    /** Аварийният ключ OUTREACH_AUTOSEND. Без него пълният автопилот не може да се включи от екрана. */
    public static function switchedOn(): bool
    {
        return (bool) config('creatium.outreach.full_autopilot.enabled');
    }

    /** @return array{enabled: bool, claude_letters: bool, min_score: int, allow_risky: bool, allow_partners: bool, weekends: bool, kreo_replies: bool} */
    public static function settings(): array
    {
        $saved = (array) OutreachSetting::get('full_autopilot', []);
        $min = $saved['min_score'] ?? null;

        return [
            'enabled' => (bool) ($saved['enabled'] ?? false),
            'claude_letters' => (bool) ($saved['claude_letters'] ?? false),
            'min_score' => is_numeric($min) ? max(0, min(100, (int) $min)) : (int) config('creatium.outreach.full_autopilot.min_score'),
            'allow_risky' => (bool) ($saved['allow_risky'] ?? false),
            'allow_partners' => (bool) ($saved['allow_partners'] ?? false),
            'weekends' => (bool) ($saved['weekends'] ?? false),
            'kreo_replies' => (bool) ($saved['kreo_replies'] ?? false),
        ];
    }

    public static function saveSettings(array $values): void
    {
        $saved = (array) OutreachSetting::get('full_autopilot', []);
        OutreachSetting::put('full_autopilot', array_intersect_key($values + $saved, self::DEFAULTS));
    }

    /** @return array{stopped_at?: string, reason?: string, manual?: bool, resumed_at?: string} */
    public static function state(): array
    {
        return (array) OutreachSetting::get('full_autopilot_state', []);
    }

    /** Спрян (автоматично или ръчно) и още не пуснат отново. */
    public static function stopped(): ?array
    {
        $state = self::state();

        return ! empty($state['stopped_at']) ? $state : null;
    }

    /** Сега може да праща: ключ, настройка, не е спрян, не е на пауза. */
    public static function active(): bool
    {
        return self::switchedOn() && self::settings()['enabled'] && ! self::stopped() && ! Autopilot::settings()['paused'];
    }

    /** Крео отговаря сам на отговорите (Replies\ReplyAgent): не зависи от „Пълен автопилот“ за първите писма, но спира със същия ключ, спиране и пауза. */
    public static function repliesActive(): bool
    {
        return self::switchedOn() && self::settings()['kreo_replies'] && ! self::stopped() && ! Autopilot::settings()['paused'];
    }

    /**
     * Може ли изходящата поща да вика платения API на Claude (писма и класифициране на отговорите): само с ключ ANTHROPIC_API_KEY И с изрично
     * включена настройка „Писма от Claude“ (по подразбиране изключена). Иначе писмата са от шаблони (LetterVariants), а отговорите се
     * разпознават по думи: нито една заявка не излиза и няма разход.
     */
    public static function usesClaude(): bool
    {
        return \App\Support\Reviews\ReviewReplyWriter::usesClaude() && self::settings()['claude_letters'];
    }

    /** Включена настройка и ключ (чернови за пълния автопилот се пишат кратки), дори да е спрян за момент. */
    public static function configured(): bool
    {
        return self::switchedOn() && self::settings()['enabled'];
    }

    /** Работно време за автоматично пращане: 08:00 до 20:00 София, в делнични дни (освен ако е позволен и уикендът). */
    public static function windowOpen(): bool
    {
        return Autopilot::inHours() && (self::settings()['weekends'] || now('Europe/Sofia')->isWeekday());
    }

    public static function stop(string $reason, bool $manual = false): void
    {
        $was = self::stopped();
        OutreachSetting::put('full_autopilot_state', ['stopped_at' => now()->toIso8601String(), 'reason' => mb_substr($reason, 0, 300), 'manual' => $manual, 'resumed_at' => null] + self::state());
        if ($manual) {
            self::saveSettings(['enabled' => false, 'kreo_replies' => false]);
        }

        // Чакащите автоматично одобрени писма не излизат: връщат се в „За одобрение“.
        OutreachProspect::queuedToSend()->where('approved_auto', true)->get()->each(function (OutreachProspect $p) use ($reason) {
            $note = mb_substr('Пълният автопилот е спрян: ' . $reason, 0, 300);
            // Първото писмо се връща в „За одобрение“ за човек; напомнянето остава за „Напомни“.
            $p->forceFill(['send_queued_at' => null, 'send_queue' => null, 'send_queue_error' => $note] + (($p->send_queue['kind'] ?? 'first') === 'followup' ? [] : ['approved_auto' => false]))->save();
        });

        if (! $was) {
            Log::warning('Outreach full autopilot stopped', ['reason' => $reason, 'manual' => $manual]);
            Telegram::later('<b>Пълният автопилот е спрян</b>' . "\n" . e($reason) . "\n" . 'Нищо не се праща сам, докато някой не натисне „Включи отново“ в Автопилот.');
        }
    }

    public static function resume(): void
    {
        OutreachSetting::put('full_autopilot_state', ['stopped_at' => null, 'reason' => null, 'manual' => false, 'resumed_at' => now()->toIso8601String()] + self::state());
    }

    private static function startOfDay(): Carbon
    {
        return now('Europe/Sofia')->startOfDay()->utc();
    }

    // ---------------------------------------------------------------- автоматично спиране

    /** Защо трябва да спре сега (български текст), или null. След „Включи отново“ се броят само събития след него. */
    public static function stopReason(): ?string
    {
        $cfg = (array) config('creatium.outreach.full_autopilot.stop');
        $resumed = ($r = self::state()['resumed_at'] ?? null) ? Carbon::parse($r) : null;
        $after = fn (?Carbon $at) => $at !== null && ($resumed === null || $at->gt($resumed));

        // 1. Кутия, сложена на пауза от охранителя на здравето днес.
        $mailboxState = Mailboxes::state();
        foreach (Mailboxes::usable() as $mb) {
            $pausedAt = ! empty($mailboxState[$mb['id']]['counted_from']) ? Carbon::parse($mailboxState[$mb['id']]['counted_from']) : null;
            if ($pausedAt && $pausedAt->copy()->timezone('Europe/Sofia')->isSameDay(now('Europe/Sofia')) && $after($pausedAt)) {
                return 'Кутията ' . $mb['address'] . ' беше сложена на пауза днес от охранителя на здравето.';
            }
        }

        // 2. Отписвания над прага от автоматичните първи писма за последните дни.
        $from = now()->subDays((int) $cfg['window_days']);
        if ($resumed && $resumed->gt($from)) {
            $from = $resumed;
        }
        $sent = OutreachProspect::where('approved_auto', true)->where('sent_at', '>=', $from)->count();
        if ($sent >= (int) $cfg['min_sample']) {
            $unsub = OutreachProspect::where('approved_auto', true)->where('sent_at', '>=', $from)->whereNotNull('unsubscribed_at')->count();
            if ($unsub / $sent > (float) $cfg['unsubscribe_rate']) {
                return sprintf('Отписвания %d от %d автоматични писма за %d дни (%s%%, прагът е %s%%).', $unsub, $sent, $cfg['window_days'], round($unsub / $sent * 100, 1), round($cfg['unsubscribe_rate'] * 100, 1));
            }
        }

        // 3. Знаци за оплакване от спам: отписване с такава причина или отказ на SMTP със спам маркер.
        $complaint = OutreachSuppression::where('created_at', '>=', $from)
            ->where(fn ($q) => $q->where('reason', 'like', '%spam%')->orWhere('reason', 'like', '%complaint%')->orWhere('reason', 'like', '%abuse%')->orWhere('reason', 'like', '%спам%')->orWhere('reason', 'like', '%жалба%'))->exists();
        if ($complaint) {
            return 'Има отписване с оплакване от спам.';
        }
        $pattern = (string) $cfg['error_pattern'];
        $errors = ClientEmail::where('auto', true)->where('created_at', '>=', $from)->whereNotNull('error')->pluck('error');
        foreach ($errors as $error) {
            if (@preg_match($pattern, (string) $error)) {
                return 'Пощенският сървър отказа писмо със знак за спам: ' . mb_substr(Mailboxes::scrub(['mailer' => 'outreach'], (string) $error), 0, 120);
            }
        }

        return null;
    }

    /** Проверка пред пращането на писмо от опашката или направо (Sender): още ли е включен, в работно време ли е и не е ли говорено с бизнеса. */
    public static function sendBlock(OutreachProspect $prospect): ?array
    {
        if (! self::active()) {
            return ['status' => 'error', 'error' => 'Пълният автопилот е изключен или спрян.'];
        }
        if (! self::windowOpen()) {
            return ['status' => 'wait', 'error' => 'Извън работното време на пълния автопилот.'];
        }
        if ($reason = BusinessMatch::talkedReason(BusinessMatch::for($prospect))) {
            return ['status' => 'error', 'error' => $reason];
        }

        return null;
    }

    // ---------------------------------------------------------------- стъпка

    /**
     * Една стъпка: проверява дали да спре, праща напомнянията и първите писма, които минават охранителите, колкото позволяват квотите.
     * $force пропуска само паузата между стъпките (не работното време, не охранителите).
     *
     * @return array{status: string, sent?: int, queued?: int, rejected?: int, followups?: int, reason?: string}
     */
    public static function tick(bool $force = false): array
    {
        if (! self::active()) {
            return ['status' => 'off'];
        }
        if (! self::windowOpen()) {
            return ['status' => 'hours'];
        }
        $lock = Cache::lock('outreach-full-autopilot', 300);
        if (! $lock->get()) {
            return ['status' => 'busy'];
        }

        try {
            if (! $force && ! Cache::add('outreach-full-autopilot:step', true, max(1, (int) config('creatium.outreach.full_autopilot.tick_minutes')) * 60)) {
                return ['status' => 'wait'];
            }
            if ($reason = self::stopReason()) {
                self::stop($reason);

                return ['status' => 'stopped', 'reason' => $reason];
            }

            $result = ['status' => 'done', 'sent' => 0, 'queued' => 0, 'rejected' => 0, 'followups' => 0];
            self::sendFollowUps($result);
            self::sendFirstLetters($result);

            if ($reason = self::stopReason()) {
                self::stop($reason);
                $result = ['status' => 'stopped', 'reason' => $reason] + $result;
            }

            return $result;
        } catch (Throwable $e) {
            report($e);

            return ['status' => 'error', 'error' => $e->getMessage()];
        } finally {
            $lock->release();
        }
    }

    private static function senderName(): string
    {
        return (string) config('creatium.outreach.full_autopilot.sender');
    }

    private static function sendFirstLetters(array &$result): void
    {
        $cfg = config('creatium.outreach.full_autopilot');
        $settings = self::settings();
        $room = min((int) $cfg['per_tick'], Outreach::remainingToday());
        if ($room < 1) {
            return;
        }
        $candidates = OutreachProspect::awaitingApproval()->whereNull('auto_checked_at')->whereNotNull('draft_subject')->whereNotNull('draft_observation')
            ->where('draft_at', '>=', now()->subDays((int) $cfg['max_draft_age_days']))
            ->orderByDesc('score')->orderBy('id')->limit($room * 3)->get();
        $matches = BusinessMatch::forMany($candidates);

        $done = 0;
        foreach ($candidates as $prospect) {
            if ($done >= $room) {
                break;
            }
            $reasons = AutoGuardrails::check($prospect, $settings, $matches[$prospect->id] ?? collect());
            if ($reasons !== []) {
                $prospect->forceFill(['auto_checked_at' => now(), 'auto_rejected' => implode(',', $reasons)])->save();
                $result['rejected']++;
                continue;
            }

            $outcome = Sender::sendAuto($prospect, (string) $prospect->draft_subject, ['first_name' => $prospect->first_name, 'observation' => (string) $prospect->draft_observation, 'sender' => self::senderName()]);
            if ($outcome['status'] === 'sent') {
                $result['sent']++;
                $done++;
            } elseif ($outcome['status'] === 'queued') {
                $result['queued']++;
                $done++;
            } elseif ($outcome['status'] === 'blocked') {
                break; // квота, пауза или таван: опитваме пак на следващата стъпка
            } else {
                $prospect->forceFill(['auto_checked_at' => now(), 'auto_rejected' => 'send_error', 'send_queue_error' => mb_substr((string) $outcome['error'], 0, 300)])->save();
                $result['rejected']++;
            }
        }
    }

    /** Напомнянето (ден от каденцията) само за писма, пуснати от автопилота, и само ако няма отговор. */
    private static function sendFollowUps(array &$result): void
    {
        if (! (Cadence::settings()['followup']['enabled'] ?? true)) {
            return;
        }
        $limit = min((int) config('creatium.outreach.full_autopilot.followups_per_tick'), Outreach::remainingToday());
        if ($limit < 1) {
            return;
        }
        $candidates = OutreachProspect::dueForFollowUp()->where('approved_auto', true)->whereNull('send_queued_at')->orderBy('sent_at')->limit($limit * 3)->get();
        $matches = BusinessMatch::forMany($candidates);

        $done = 0;
        foreach ($candidates as $prospect) {
            if ($done >= $limit) {
                break;
            }
            if (self::followUpBlocked($prospect, $matches[$prospect->id] ?? collect())) {
                continue;
            }
            $outcome = Sender::followUpAuto($prospect);
            if (in_array($outcome['status'], ['sent', 'queued'], true)) {
                $done++;
                $result[$outcome['status'] === 'sent' ? 'sent' : 'queued']++;
                $result['followups']++;
            } elseif ($outcome['status'] === 'blocked') {
                break;
            }
        }
    }

    /** Защо напомнянето не излиза (отговор, контакт, правило на пазара, повтарящи се грешки), или null. */
    public static function followUpBlocked(OutreachProspect $prospect, $matches = null): ?string
    {
        // „Отсъствам“ само отлага напомнянето (followup_not_before), не е отговор.
        if ($prospect->status !== 'sent' || (($prospect->replied_at || $prospect->reply_kind) && $prospect->reply_kind !== 'out_of_office')) {
            return 'има отговор';
        }
        if (! Markets::emailAllowed($prospect)) {
            return 'правило на пазара';
        }
        if (BusinessMatch::talkedReason($matches ?? BusinessMatch::for($prospect))) {
            return 'вече има контакт';
        }
        // Два неуспешни опита за напомняне стигат: оставяме го за човек.
        $failed = ClientEmail::where('outreach_prospect_id', $prospect->id)->where('template', 'outreach-followup')->whereNull('sent_at')->whereNotNull('error')->count();

        return $failed >= 2 ? 'неуспешни опити' : null;
    }

    // ---------------------------------------------------------------- екран и преглед

    /** Какво е направено днес. */
    public static function today(): array
    {
        $start = self::startOfDay();
        $sent = fn () => ClientEmail::where('auto', true)->whereNotNull('sent_at')->where('sent_at', '>=', $start);
        $reasons = [];
        $rejected = 0;
        foreach (OutreachProspect::whereNotNull('auto_rejected')->where('auto_checked_at', '>=', $start)->pluck('auto_rejected') as $codes) {
            $rejected++;
            foreach (array_filter(explode(',', (string) $codes)) as $code) {
                $reasons[$code] = ($reasons[$code] ?? 0) + 1;
            }
        }
        arsort($reasons);

        $bySource = OutreachProspect::where('approved_auto', true)->where('sent_at', '>=', $start)->get(['draft_source'])->countBy(fn ($p) => $p->draft_source === 'claude' ? 'claude' : 'template');

        return [
            'sent' => $sent()->count(),
            'first' => $sent()->where('template', 'outreach')->count(),
            'followups' => $sent()->where('template', 'outreach-followup')->count(),
            'queued' => OutreachProspect::queuedToSend()->where('approved_auto', true)->count(),
            'rejected' => $rejected,
            'reasons' => $reasons,
            'claude' => (int) ($bySource['claude'] ?? 0),
            'template' => (int) ($bySource['template'] ?? 0),
            'samples' => $sent()->where('template', 'outreach')->latest('sent_at')->limit(3)->pluck('subject')->all(),
        ];
    }

    /** Последните автоматични първи писма. */
    public static function recent(int $limit = 20)
    {
        return ClientEmail::where('auto', true)->where('template', 'outreach')->whereNotNull('sent_at')->with('outreachProspect:id,company,email,draft_source,status,unsubscribed_at')->latest('sent_at')->limit($limit)->get();
    }

    /** Всичко за екрана „Автопилот“ (без тайни). */
    public static function overview(): array
    {
        return [
            'switched' => self::switchedOn(),
            'settings' => self::settings(),
            'stopped' => self::stopped(),
            'active' => self::active(),
            'window' => self::windowOpen(),
            'today' => self::today(),
            'recent' => self::recent(),
            'claude_key' => \App\Support\Reviews\ReviewReplyWriter::usesClaude(),
            'uses_claude' => self::usesClaude(),
            'usage' => LetterWriter::usage(),
            'usage_max' => (int) config('creatium.outreach.letters.max_per_day'),
            'limit' => Outreach::dailyLimit(),
        ];
    }

    // ---------------------------------------------------------------- дневен преглед в Telegram

    /** След 20:05 (София) един път на ден, ако пълният автопилот е работил днес или е включен. */
    public static function digestDue(): bool
    {
        if (! self::switchedOn() || ! Telegram::configured()) {
            return false;
        }
        $now = now('Europe/Sofia');
        [$h, $m] = array_map('intval', explode(':', (string) config('creatium.outreach.full_autopilot.digest_at')) + [0, 0]);
        if ($now->lt($now->copy()->setTime($h, $m)) || (self::state()['digest_for'] ?? null) === $now->toDateString()) {
            return false;
        }

        return self::settings()['enabled'] || self::today()['sent'] > 0;
    }

    public static function sendDigest(): bool
    {
        $today = now('Europe/Sofia')->toDateString();
        $lock = Cache::lock('outreach-autosend-digest', 60);
        if (! $lock->get()) {
            return false;
        }
        try {
            if ((self::state()['digest_for'] ?? null) === $today) {
                return false;
            }
            OutreachSetting::put('full_autopilot_state', ['digest_for' => $today] + self::state());

            return Telegram::send(self::digestText());
        } finally {
            $lock->release();
        }
    }

    public static function digestText(): string
    {
        $t = self::today();
        $lines = ['<b>Пълен автопилот, днес</b>'];
        if ($stop = self::stopped()) {
            $lines[] = 'СПРЯН: ' . e((string) ($stop['reason'] ?? ''));
        }
        $lines[] = "Изпратени сами: {$t['sent']} (първи писма {$t['first']}, напомняния {$t['followups']})";
        $lines[] = "На опашка: {$t['queued']}";
        $lines[] = 'Спрени от охранителите: ' . $t['rejected'] . ($t['reasons'] ? ' (' . implode(', ', array_map(fn ($c, $n) => (AutoGuardrails::LABELS[$c] ?? $c) . ' ' . $n, array_keys($t['reasons']), $t['reasons'])) . ')' : '');
        $lines[] = "Писма от Claude: {$t['claude']}, от шаблон: {$t['template']}";
        foreach ($t['samples'] as $i => $subject) {
            $lines[] = ($i + 1) . '. ' . e((string) $subject);
        }

        return implode("\n", $lines);
    }
}
