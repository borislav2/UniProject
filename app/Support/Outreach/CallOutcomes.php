<?php

namespace App\Support\Outreach;

use App\Models\LinkedinProspect;
use App\Models\OutreachCall;
use App\Models\OutreachCallLog;
use App\Models\OutreachProspect;
use App\Models\OutreachSuppression;
use App\Models\User;
use App\Support\Admin\BusinessMatch;
use Illuminate\Support\Carbon;

/**
 * Резултати от обаждания (21.12.2026). Три различни неща, които старият статус смесваше:
 *  - РЕЗУЛТАТ на обаждането (не вдигна, грешен номер, не звънете повече);
 *  - ВЪЗРАЖЕНИЕ (вече има сайт, Facebook му стига, няма бюджет, препълнен е, без интерес);
 *  - ЕТАП на продажбата (интерес, поиска демо, демо изпратено, поиска цена, среща, поиска оферта, спечелен).
 * Всеки опит е ред в outreach_call_logs (нищо не се изтрива). Старият статус на обаждането (outreach_calls.status) се
 * изважда от резултата и продължава да води опашката, затова старите екрани и тестове работят както преди.
 * Нищо тук не изпраща съобщение и не звъни: само записва и, при „не звънете“, спира другите канали.
 */
class CallOutcomes
{
    public const KIND_RESULT = 'result';

    public const KIND_OBJECTION = 'objection';

    public const KIND_STAGE = 'stage';

    /** ключ => [етикет, вид, статус на обаждането в опашката]. Редът е редът на бутоните; първите четири са клавиши 1 до 4. */
    public const OUTCOMES = [
        'no_answer' => ['Не вдигна', self::KIND_RESULT, 'no_answer'],
        'interested' => ['Интерес', self::KIND_STAGE, 'interested'],
        'not_interested' => ['Без интерес', self::KIND_OBJECTION, 'not_interested'],
        'won' => ['Спечелен', self::KIND_STAGE, 'client'],
        'wrong_number' => ['Грешен номер', self::KIND_RESULT, 'wrong_number'],
        'has_website' => ['Вече има сайт', self::KIND_OBJECTION, 'not_interested'],
        'facebook_enough' => ['Facebook му стига', self::KIND_OBJECTION, 'not_interested'],
        'no_budget' => ['Няма бюджет', self::KIND_OBJECTION, 'later'],
        'fully_booked' => ['Препълнен е', self::KIND_OBJECTION, 'later'],
        'demo_requested' => ['Поиска демо', self::KIND_STAGE, 'interested'],
        'demo_sent' => ['Демо изпратено', self::KIND_STAGE, 'interested'],
        'pricing_requested' => ['Поиска цена', self::KIND_STAGE, 'interested'],
        'meeting_scheduled' => ['Среща е уговорена', self::KIND_STAGE, 'interested'],
        'offer_requested' => ['Поиска оферта', self::KIND_STAGE, 'interested'],
        'do_not_contact' => ['Не звънете повече', self::KIND_RESULT, 'do_not_contact'],
    ];

    /** Резултатите, при които никой не е бил на телефона. */
    public const NOT_ANSWERED = ['no_answer', 'wrong_number'];

    /** Етапите, които значат реален интерес (за анализа). */
    public const INTEREST = ['interested', 'demo_requested', 'demo_sent', 'pricing_requested', 'meeting_scheduled', 'offer_requested', 'won'];

    /** Старият статус на обаждането, към подходящ резултат (за стари заявки и тестове, които пращат само status). */
    public const FROM_STATUS = ['no_answer' => 'no_answer', 'interested' => 'interested', 'not_interested' => 'not_interested', 'client' => 'won',
        'later' => 'no_budget', 'wrong_number' => 'wrong_number', 'do_not_contact' => 'do_not_contact'];

    public static function label(?string $outcome): string
    {
        return self::OUTCOMES[$outcome][0] ?? (string) $outcome;
    }

    public static function kind(string $outcome): string
    {
        return self::OUTCOMES[$outcome][1] ?? self::KIND_RESULT;
    }

    public static function exists(?string $outcome): bool
    {
        return is_string($outcome) && isset(self::OUTCOMES[$outcome]);
    }

    /** Групите за екрана: резултат, възражение, етап (с ключовете им в реда на бутоните). @return array<string, array<string, string>> */
    public static function groups(): array
    {
        $groups = [self::KIND_RESULT => [], self::KIND_OBJECTION => [], self::KIND_STAGE => []];
        foreach (self::OUTCOMES as $key => [$label, $kind]) {
            $groups[$kind][$key] = $label;
        }

        return $groups;
    }

    public static function groupLabel(string $kind): string
    {
        return ['result' => 'Резултат от обаждането', 'objection' => 'Възражение', 'stage' => 'Етап на продажбата'][$kind] ?? $kind;
    }

    /**
     * Записва един резултат: ред в историята, статус и последен резултат на обаждането. Поправка през „Назад“ в същия ден
     * сменя последния ред вместо да брои ново обаждане. При „не звънете повече“ спира писмата и LinkedIn за същия бизнес.
     *
     * @param  bool  $correction  поправка на вече записано обаждане от днес (не е нов опит)
     */
    public static function record(OutreachCall $call, string $outcome, ?User $user, ?string $note = null, ?string $nextActionOn = null, bool $correction = false): OutreachCallLog
    {
        $status = self::OUTCOMES[$outcome][2];
        $next = filled($nextActionOn) ? Carbon::parse($nextActionOn)->toDateString() : null;
        // Дата днес или по-рано значи, че обаждането е направено: махаме я, за да не остане в опашката.
        $next = $next && $next > OutreachCall::today() ? $next : null;

        $call->fill(['status' => $status, 'note' => $note, 'callback_on' => $next, 'last_outcome' => $outcome]);
        if (! $correction) {
            $call->called_at = now();
            $call->called_by = $user?->id;
            $call->attempts = min(255, $call->attempts + 1);
        }
        if ($outcome === 'do_not_contact') {
            $call->do_not_contact_at ??= now();
            $call->callback_on = null;
        }
        $call->save();

        $log = $correction ? $call->logs()->first() : null;
        $values = ['user_id' => $user?->id, 'outcome' => $outcome, 'kind' => self::kind($outcome), 'note' => $note, 'next_action_on' => $next, 'legacy' => false];
        if ($log) {
            $log->update($values);
        } else {
            $log = $call->logs()->create($values);
        }

        if ($outcome === 'do_not_contact') {
            self::stopOtherChannels($call, $user);
        }

        return $log;
    }

    /**
     * „Не звънете повече“ важи за целия бизнес: писмата до същия бизнес се спират през съществуващия списък на отписаните,
     * а LinkedIn контактите му се отбелязват като без интерес. Нищо не се изпраща.
     */
    public static function stopOtherChannels(OutreachCall $call, ?User $user): void
    {
        $matches = BusinessMatch::for($call);
        $prospectIds = $matches->where('type', 'prospect')->pluck('id')->all();
        if ($prospectIds) {
            foreach (OutreachProspect::whereIn('id', $prospectIds)->get() as $prospect) {
                OutreachSuppression::add($prospect->email, 'do_not_contact');
                if (! in_array($prospect->status, ['unsubscribed', 'replied'], true)) {
                    $prospect->forceFill(['status' => 'unsubscribed', 'unsubscribed_at' => now()])->saveQuietly();
                }
            }
        }
        $linkedinIds = $matches->where('type', 'linkedin')->pluck('id')->all();
        foreach ($linkedinIds ? LinkedinProspect::whereIn('id', $linkedinIds)->get() : [] as $contact) {
            $contact->moveTo('not_interested', $user?->id);
            $contact->save();
        }
    }

    /** Има ли бизнесът отписване по друг канал (писмо), за предупреждение на екрана за обаждане. */
    public static function optOutElsewhere(OutreachCall $call, $matches = null): ?string
    {
        $matches ??= BusinessMatch::for($call);
        $ids = $matches->where('type', 'prospect')->pluck('id')->all();
        if (! $ids) {
            return null;
        }
        $prospects = OutreachProspect::whereIn('id', $ids)->get(['id', 'email', 'status']);
        $suppressed = OutreachSuppression::whereIn('email', $prospects->pluck('email')->map(fn ($e) => mb_strtolower((string) $e)))->exists();

        return $suppressed || $prospects->contains('status', 'unsubscribed') ? 'Бизнесът се е отписал от писмата ни.' : null;
    }
}
