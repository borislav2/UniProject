<?php

namespace App\Support\Outreach;

use App\Mail\OutreachFollowUpMail;
use App\Mail\OutreachMail;
use App\Models\ClientEmail;
use App\Models\OutreachProspect;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Единственият път, по който излиза писмо до потенциален клиент (ръчно от „Напиши“, „Изпрати на избраните“,
 * напомняне и „Одобри и изпрати“ в „За одобрение“, и по желание пълният автопилот: sendAuto() и followUpAuto(), approved_by остава празно). Минава през отделната поща, дневния лимит и правилата на пазара
 * (OutreachProspect::canBeEmailed), записва се в client_emails и в approved_by. Обикновеният автопилот (търсене и чернови) никога не вика този клас; пълният автопилот (FullAutopilot) само през sendAuto и followUpAuto.
 *
 * Кутия (Outreach\Mailboxes): първо писмо излиза от кутията с най-много оставаща квота днес, напомняне от същата кутия, от която е първото
 * (outreach_prospects.mailbox). Ако кутията писа преди по-малко от spacing_seconds, писмото не излиза в рамките на заявката: остава
 * одобрено на опашка (send_queued_at) и flushQueued() го праща по-късно между 08:00 и 20:00 (София), пак през същите проверки.
 */
class Sender
{
    /**
     * Изпраща едно първо писмо и го записва. Връща текста на грешката или null. При null писмото е изпратено или (ако пауза между писмата
     * не позволява още) поставено на опашка: тогава $prospect->send_queued_at е попълнено и flushQueued() ще го прати.
     */
    public static function deliver(OutreachProspect $prospect, string $subject, array $data, int $userId): ?string
    {
        return self::once($prospect, fn () => self::first($prospect, $subject, $data, $userId, false))['error'];
    }

    /**
     * Пълен автопилот: първо писмо без човек (approved_by празно, approved_auto = true). Същите проверки като deliver() плюс FullAutopilot::sendBlock().
     *
     * @return array{status: string, error: ?string}  sent | queued | blocked | error
     */
    public static function sendAuto(OutreachProspect $prospect, string $subject, array $data): array
    {
        return self::once($prospect, fn () => self::first($prospect, $subject, $data, null, false, true));
    }

    /** Пълен автопилот: напомняне без човек. @return array{status: string, error: ?string} */
    public static function followUpAuto(OutreachProspect $prospect): array
    {
        return self::once($prospect, fn () => self::followUp($prospect, null, false, true));
    }

    /**
     * Един бизнес, едно пращане: втори клик или автопилотът в същия момент не праща второ писмо, а след заключването се гледа актуалният запис.
     *
     * @return array{status: string, error: ?string}
     */
    private static function once(OutreachProspect $prospect, \Closure $send): array
    {
        return Cache::lock('outreach-letter:' . $prospect->id, 120)->get(function () use ($prospect, $send) {
            $prospect->refresh();

            return $send();
        }) ?: self::fail('blocked', 'Писмото до този бизнес се изпраща в момента.');
    }

    /** Дали последното deliver() остави писмото на опашка (а не го изпрати). */
    public static function wasQueued(OutreachProspect $prospect): bool
    {
        return $prospect->send_queued_at !== null;
    }

    /** @return array{status: string, error: ?string}  status: sent | queued | wait (само от опашката) | blocked | error */
    private static function first(OutreachProspect $prospect, string $subject, array $data, ?int $userId, bool $fromQueue, bool $auto = false): array
    {
        if (! Outreach::configured()) {
            return self::fail('error', 'Пощата за потенциални клиенти не е настроена (OUTREACH_MAIL_*). Пуснете на сървъра bash deploy/configure-outreach-mail.sh.');
        }
        if (! $prospect->canBeEmailed()) {
            return self::fail('error', $prospect->emailBlockReason() ?? 'На този адрес не може да се пише.');
        }
        if ($auto && $block = FullAutopilot::sendBlock($prospect)) {
            return $block['status'] === 'wait' && $fromQueue ? ['status' => 'wait', 'error' => null] : self::fail($block['status'] === 'wait' ? 'blocked' : 'error', (string) $block['error']);
        }
        if (! $fromQueue && $prospect->send_queued_at) {
            return ['status' => 'queued', 'error' => null];
        }
        if ($blocked = self::capacityError($fromQueue)) {
            return self::fail('blocked', $blocked);
        }

        $pick = Mailboxes::pick($prospect, false);
        if ($pick['error']) {
            return self::fail($pick['blocked'] ? 'blocked' : 'error', $pick['error']);
        }
        if (! $pick['mailbox']) {
            return $fromQueue ? ['status' => 'wait', 'error' => null] : self::enqueue($prospect, ['kind' => 'first', 'subject' => $subject, 'data' => $data, 'user_id' => $userId, 'auto' => $auto]);
        }
        $mb = $pick['mailbox'];
        if (filled($mb['signer'])) {
            $data['sender'] = $mb['signer'];
        }

        $log = ClientEmail::create([
            'outreach_prospect_id' => $prospect->id,
            'user_id' => $userId,
            'template' => 'outreach',
            'to_email' => $prospect->email,
            'subject' => $subject,
            'data' => $data,
            'mailbox' => $mb['id'],
            'auto' => $auto,
        ]);

        try {
            Mail::mailer($mb['mailer'])->to($prospect->email)->send(new OutreachMail($prospect, $data, $subject, $mb));
        } catch (Throwable $e) {
            $message = Mailboxes::scrub($mb, $e->getMessage());
            Log::error('Outreach email failed', ['prospect_id' => $prospect->id, 'mailbox' => $mb['id'], 'error' => $message]);
            $log->forceFill(['error' => mb_substr($message, 0, 1000)])->save();
            Mailboxes::recordFailure($mb, $message);

            return self::fail('error', 'Писмото не беше изпратено: ' . $message);
        }

        $log->forceFill(['sent_at' => now()])->save();
        Mailboxes::recordSuccess($mb);
        // Който натисне „изпрати“, е одобрил писмото.
        $prospect->forceFill(['status' => 'sent', 'sent_at' => now(), 'approved_by' => $userId, 'approved_auto' => $auto, 'draft_at' => null, 'mailbox' => $mb['id'],
            'send_queued_at' => null, 'send_queue' => null, 'send_queue_error' => null])->save();
        Cadence::start($prospect, $userId);

        return ['status' => 'sent', 'error' => null];
    }

    /** Едно напомняне до бизнес, който не е отговорил. Връща текста на грешката или null (както deliver, може да остане на опашка). */
    public static function deliverFollowUp(OutreachProspect $prospect, User $user): ?string
    {
        return self::once($prospect, fn () => self::followUp($prospect, $user, false))['error'];
    }

    /** @return array{status: string, error: ?string} */
    private static function followUp(OutreachProspect $prospect, ?User $user, bool $fromQueue, bool $auto = false): array
    {
        if (! Outreach::configured()) {
            return self::fail('error', 'Пощата за потенциални клиенти не е настроена (OUTREACH_MAIL_*).');
        }
        if (! Markets::emailAllowed($prospect)) {
            return self::fail('error', Markets::emailReason($prospect));
        }
        if (! $prospect->canFollowUp()) {
            return self::fail('error', 'Не е време за напомняне: още не са минали ' . config('creatium.outreach.followup_after_days') . ' дни, вече е напомнено, отговорили са или са отписани.');
        }
        if ($auto && $block = FullAutopilot::sendBlock($prospect)) {
            return $block['status'] === 'wait' && $fromQueue ? ['status' => 'wait', 'error' => null] : self::fail($block['status'] === 'wait' ? 'blocked' : 'error', (string) $block['error']);
        }
        if ($auto && FullAutopilot::followUpBlocked($prospect)) {
            return self::fail('error', 'Напомнянето не излиза автоматично: ' . FullAutopilot::followUpBlocked($prospect) . '.');
        }
        if (! $fromQueue && $prospect->send_queued_at) {
            return ['status' => 'queued', 'error' => null];
        }
        if ($blocked = self::capacityError($fromQueue, true)) {
            return self::fail('blocked', $blocked);
        }

        $pick = Mailboxes::pick($prospect, true);
        if ($pick['error']) {
            return self::fail($pick['blocked'] ? 'blocked' : 'error', $pick['error']);
        }
        if (! $pick['mailbox']) {
            return $fromQueue ? ['status' => 'wait', 'error' => null] : self::enqueue($prospect, ['kind' => 'followup', 'user_id' => $user?->id, 'auto' => $auto]);
        }
        $mb = $pick['mailbox'];

        $english = $prospect->mailLanguage() === 'en';
        $first = ClientEmail::where('outreach_prospect_id', $prospect->id)->where('template', 'outreach')->whereNotNull('sent_at')->latest('sent_at')->first();
        $subject = 'Re: ' . ($first?->subject ?? $prospect->defaultSubject());
        $finding = $prospect->findings[0] ?? null;
        $data = [
            'first_name' => $prospect->first_name,
            'sender' => filled($mb['signer']) ? $mb['signer'] : ($user?->name ?? (string) config('creatium.outreach.full_autopilot.sender')),
            'first_date' => $english
                ? $prospect->sent_at->timezone('Europe/Sofia')->format('j F Y')
                : $prospect->sent_at->timezone('Europe/Sofia')->format('d.m.Y'),
            'finding' => $english ? ($finding ? (OutreachProspect::findingTextEn($finding)[0] ?? null) : null) : ($finding['title'] ?? null),
        ];
        // Пълният автопилот пише напомнянето от шаблони (4 до 5 кратки варианта, един и същ за бизнеса); без него писмото е както преди.
        if ($auto || FullAutopilot::configured()) {
            $lines = LetterVariants::followUp($prospect, $data['first_date']);
            if ($lines !== []) {
                $data['lines'] = $lines;
            }
        }

        $log = ClientEmail::create([
            'outreach_prospect_id' => $prospect->id, 'user_id' => $user?->id, 'template' => 'outreach-followup',
            'to_email' => $prospect->email, 'subject' => $subject, 'data' => $data, 'mailbox' => $mb['id'], 'auto' => $auto,
        ]);
        try {
            Mail::mailer($mb['mailer'])->to($prospect->email)->send(new OutreachFollowUpMail($prospect, $data, $subject, $mb));
        } catch (Throwable $e) {
            $message = Mailboxes::scrub($mb, $e->getMessage());
            Log::error('Outreach follow-up failed', ['prospect_id' => $prospect->id, 'mailbox' => $mb['id'], 'error' => $message]);
            $log->forceFill(['error' => mb_substr($message, 0, 1000)])->save();
            Mailboxes::recordFailure($mb, $message);

            return self::fail('error', 'Напомнянето не беше изпратено: ' . $message);
        }
        $log->forceFill(['sent_at' => now()])->save();
        Mailboxes::recordSuccess($mb);
        $prospect->forceFill(['followup_sent_at' => now(), 'send_queued_at' => null, 'send_queue' => null, 'send_queue_error' => null])->save();

        return ['status' => 'sent', 'error' => null];
    }

    /** Текст, ако днес не може да излезе повече (общият таван или квотите на кутиите). От опашката опашката не брои себе си. */
    private static function capacityError(bool $fromQueue, bool $followUp = false): ?string
    {
        $left = $fromQueue ? Outreach::capacityToday() : Outreach::remainingToday();
        if ($left >= 1) {
            return null;
        }
        $limit = Outreach::dailyLimit();
        if (Outreach::sentToday() >= $limit) {
            return "Дневният лимит от {$limit} писма е достигнат. Продължете утре" . ($followUp ? '.' : ', за да не попаднем в спам.');
        }
        if ($fromQueue || Outreach::capacityToday() < 1) {
            return Mailboxes::pick(null, false)['error'] ?? 'Квотите на кутиите за днес са изчерпани. Продължете утре.';
        }

        return 'Остават още ' . Outreach::capacityToday() . ' писма за днес, но те вече са заети от чакащите на опашката.';
    }

    private static function fail(string $status, string $error): array
    {
        return ['status' => $status, 'error' => $error];
    }

    /** Оставя одобреното писмо на опашка, за да излезе, когато паузата между писмата от кутията мине. */
    private static function enqueue(OutreachProspect $prospect, array $job): array
    {
        $changes = ['send_queued_at' => now(), 'send_queue' => $job, 'send_queue_error' => null];
        if ($job['kind'] === 'first') {
            $changes += ['approved_by' => $job['user_id'], 'approved_auto' => (bool) ($job['auto'] ?? false)];
        }
        if ($job['kind'] === 'first') {
            // Чернова с последните редакции: ако писмото се върне (грешка), човекът го вижда в „За одобрение“.
            $changes += ['draft_subject' => $job['subject'], 'draft_observation' => $job['data']['observation'] ?? $prospect->draft_observation];
        }
        $prospect->forceFill($changes)->save();

        return ['status' => 'queued', 'error' => null];
    }

    /**
     * Праща чакащите писма от опашката, които вече могат да излязат (пауза между писмата, квота, пауза на кутия, канал). Вика се автоматично
     * най-много на 30 секунди и от php artisan creatium:outreach-queue. Работи само 08:00 до 20:00 (София),
     * освен с $ignoreHours. Писмо, което вече не може да излезе (отписан, правило на пазара, SMTP грешка), се връща в „За одобрение“ с причина;
     * такова, което чака квота или пауза, остава на опашката; по-старо от send_queue.expire_days се връща с причина.
     *
     * @return array{sent: int, waiting: int, returned: int}
     */
    public static function flushQueued(bool $ignoreHours = false, ?int $max = null): array
    {
        $result = ['sent' => 0, 'waiting' => 0, 'returned' => 0];
        if (! OutreachProspect::queuedToSend()->exists() || (! $ignoreHours && ! Autopilot::inHours())) {
            return $result;
        }
        $lock = Cache::lock('outreach-send-queue', 120);
        if (! $lock->get()) {
            return $result;
        }

        try {
            $max ??= (int) config('creatium.outreach.send_queue.per_tick');
            $expire = now()->subDays((int) config('creatium.outreach.send_queue.expire_days'));
            $ids = OutreachProspect::queuedToSend()->orderBy('send_queued_at')->orderBy('id')->limit(200)->pluck('id');
            foreach ($ids as $index => $id) {
                if ($result['sent'] >= $max) {
                    $result['waiting'] += $ids->count() - $index;
                    break;
                }
                // A reply or cancellation may arrive while the previous email is being sent.
                $prospect = OutreachProspect::queuedToSend()->find($id);
                if (! $prospect) {
                    continue;
                }
                $job = $prospect->send_queue ?? [];
                if ($prospect->send_queued_at->lt($expire)) {
                    self::giveBack($prospect, 'Писмото чака на опашката повече от ' . config('creatium.outreach.send_queue.expire_days') . ' дни. Одобрете го пак.');
                    $result['returned']++;
                    continue;
                }
                if (($job['kind'] ?? null) === 'followup' && $prospect->followup_not_before?->isFuture()) {
                    $result['waiting']++;
                    continue;
                }

                $auto = (bool) ($job['auto'] ?? false);
                if (($job['kind'] ?? 'first') === 'followup') {
                    $user = User::find($job['user_id'] ?? 0);
                    $outcome = $user || $auto ? self::once($prospect, fn () => self::followUp($prospect, $user, true, $auto)) : self::fail('error', 'Няма потребител за напомнянето.');
                } else {
                    $uid = $job['user_id'] ?? $prospect->approved_by;
                    $outcome = self::once($prospect, fn () => self::first($prospect, (string) ($job['subject'] ?? $prospect->draft_subject), (array) ($job['data'] ?? []), $uid === null ? null : (int) $uid, true, $auto));
                }

                if ($outcome['status'] === 'sent') {
                    $result['sent']++;
                } elseif (in_array($outcome['status'], ['wait', 'blocked'], true)) {
                    $result['waiting']++;
                } else {
                    self::giveBack($prospect, (string) $outcome['error']);
                    $result['returned']++;
                }
            }
        } finally {
            $lock->release();
        }

        return $result;
    }

    /** Маха писмото от опашката и записва защо (първо писмо се връща в „За одобрение“, напомнянето остава за „Напомни“). */
    private static function giveBack(OutreachProspect $prospect, string $reason): void
    {
        Log::warning('Outreach queued letter returned', ['prospect_id' => $prospect->id, 'reason' => $reason]);
        $followUp = ($prospect->send_queue['kind'] ?? 'first') === 'followup';
        $prospect->forceFill(['send_queued_at' => null, 'send_queue' => null, 'send_queue_error' => mb_substr($reason, 0, 300)] + ($followUp ? [] : ['approved_auto' => false])
            // Автоматично писмо, което не е могло да излезе, не се одобрява втори път само: чака човек в „За одобрение“.
            + (! $followUp && ($prospect->send_queue['auto'] ?? false) ? ['auto_checked_at' => now(), 'auto_rejected' => 'send_error'] : []))->save();
    }
}
