<?php

namespace App\Support\Outreach;

use App\Models\OutreachProspect;
use App\Models\OutreachSetting;
use App\Models\OutreachSuppression;
use App\Models\ProjectNote;
use App\Models\User;
use App\Support\Admin\BusinessKeys;
use App\Support\Admin\LeadConverter;
use App\Support\Admin\LeadDuty;
use App\Support\Notify\Telegram;
use App\Support\Outreach\Replies\Inbox;
use App\Support\Outreach\Replies\InboxFactory;
use App\Support\Outreach\Replies\ReplyAgent;
use App\Support\Outreach\Replies\ReplyClassifier;
use App\Support\Outreach\Replies\ReplyText;
use App\Support\Outreach\Replies\WebklexInboxFactory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Засичане на отговорите (ADMIN-PLAN 1.4). Чете през IMAP непрочетените писма във входящата кутия на всяка пощенска кутия за писма до
 * потенциални клиенти (данните са в config/mail.php, outreach_imap; без host кутията не се чете), познава подателя като бизнес, на който
 * сме писали, и действа според вида на отговора:
 *  - всеки отговор спира каденцията и второто писмо (статус „Отговори“);
 *  - отписване и „не се интересувам“ слагат адреса в outreach_suppressions (отписването сменя статуса на „Отписан“);
 *  - върнато писмо (bounce) прави адреса невалиден и го праща към обаждане или LinkedIn, и се брои в здравето на кутията;
 *  - автоматичен отговор („отсъствам“) само отлага второто писмо с 7 дни;
 *  - ако Крео е включен (Replies\ReplyAgent), той отговаря сам и човек се вика само при интерес или когато не може да отговори;
 *  - интерес и въпрос правят запитване (етап „Свързахме се“, следваща стъпка „Отговори днес“, бележка с откъса) и пращат Telegram.
 *
 * Чете се само заглавката и най-много 2000 знака текст на писма, които съвпадат с наш бизнес; цели писма не се пазят, а на бизнеса се записва
 * откъс до 300 знака. Само съвпадналото писмо се маркира прочетено, чуждата поща не се пипа. Един и същ отговор не се обработва два пъти
 * (outreach_prospects.reply_message_id и последният UID на кутия в outreach_settings, ключ reply_state).
 */
class ReplyReader
{
    public const LOCK_KEY = 'outreach-replies:tick';

    /** След толкова неуспешни опита едно писмо се прескача, за да не спира следващите. */
    private const MAX_TRIES = 3;

    public function __construct(private ?ReplyClassifier $classifier = null, private ?ReplyAgent $agent = null) {}

    public static function enabled(): bool
    {
        return (bool) config('creatium.outreach.replies.enabled') && self::boxes() !== [];
    }

    /**
     * Кутиите с IMAP настройки. Съдържа входното име и паролата: никога не се подава към изглед, за екрана има overview().
     *
     * @return list<array{id: string, address: ?string, imap: array}>
     */
    public static function boxes(): array
    {
        $imap = (array) config('mail.outreach_imap', []);
        $boxes = [];
        foreach (Mailboxes::all() as $mb) {
            $c = $imap[$mb['id']] ?? null;
            if ($c && filled($c['host']) && filled($c['username']) && filled($c['password'])) {
                $boxes[] = ['id' => $mb['id'], 'address' => $mb['address'], 'imap' => $c];
            }
        }

        return $boxes;
    }

    public static function state(): array
    {
        return (array) OutreachSetting::get('reply_state', []);
    }

    private static function remember(string $id, array $changes): void
    {
        $state = self::state();
        $state[$id] = $changes + ($state[$id] ?? []);
        OutreachSetting::put('reply_state', $state);
    }

    /** Кутиите за екрана и „Здраве на системата“, без тайни. @return list<array<string, mixed>> */
    public static function overview(): array
    {
        $state = self::state();
        $window = Carbon::now()->subDays((int) config('creatium.outreach.replies.bounce_window_days'));
        $rows = [];
        foreach (self::boxes() as $box) {
            $s = $state[$box['id']] ?? [];
            $rows[] = [
                'id' => $box['id'],
                'address' => $box['address'],
                'host' => $box['imap']['host'],
                'connected' => (bool) ($s['connected'] ?? false),
                'checked_at' => ! empty($s['last_check_at']) ? Carbon::parse($s['last_check_at']) : null,
                'error' => $s['last_error'] ?? null,
                'error_at' => ! empty($s['last_error_at']) ? Carbon::parse($s['last_error_at']) : null,
                'matched' => (int) ($s['matched_total'] ?? 0),
                'bounces' => count(array_filter((array) ($s['bounces'] ?? []), fn ($at) => Carbon::parse($at)->gte($window))),
            ];
        }

        return $rows;
    }

    private function classifier(): ReplyClassifier
    {
        return $this->classifier ??= new ReplyClassifier;
    }

    private function factory(): InboxFactory
    {
        return app()->bound(InboxFactory::class) ? app(InboxFactory::class) : new WebklexInboxFactory;
    }

    /**
     * Чете всички кутии. $dryRun не променя нищо (нито база, нито флагове в пощата).
     *
     * @return list<array{box: string, uid: ?int, from: string, result: string, kind: ?string, prospect: ?string, error: ?string}>
     */
    public function run(bool $dryRun = false): array
    {
        $rows = [];
        foreach (self::boxes() as $box) {
            array_push($rows, ...$this->readBox($box, $dryRun));
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    public function readBox(array $box, bool $dryRun = false): array
    {
        $rows = [];
        $state = self::state()[$box['id']] ?? [];
        $last = (int) ($state['last_uid'] ?? 0);
        $inbox = null;
        $matched = 0;
        $failing = $state['failing'] ?? null;

        try {
            $inbox = $this->factory()->make($box['imap']);
            $headers = $inbox->unseen($last, (int) config('creatium.outreach.replies.per_run'));
            foreach ($headers as $header) {
                $uid = $header['uid'];
                try {
                    $row = $this->handle($box, $header, $inbox, $dryRun);
                } catch (Throwable $e) {
                    $tries = ($failing['uid'] ?? null) === $uid ? $failing['tries'] + 1 : 1;
                    $failing = ['uid' => $uid, 'tries' => $tries];
                    if ($dryRun || $tries < self::MAX_TRIES) {
                        throw $e;
                    }
                    $error = $this->scrub($box, $e->getMessage());
                    Log::error('Outreach replies: skipped message', ['box' => $box['id'], 'uid' => $uid, 'error' => $error]);
                    Telegram::send('⚠️ <b>Непрочетен отговор</b>' . "\n" . 'Писмо от ' . e((string) $header['from']) . ' в ' . e((string) $box['address']) . ' не можа да се прочете. Отворете го в пощата, може да е отписване.');
                    $row = ['result' => 'error', 'kind' => null, 'prospect' => null, 'error' => $error];
                }
                $rows[] = ['box' => $box['id'], 'uid' => $header['uid'], 'from' => $header['from']] + $row;
                $matched += in_array($row['result'], ['done', 'duplicate'], true) ? 1 : 0;
                $last = max($last, $header['uid']);
            }
            if (! $dryRun) {
                self::remember($box['id'], [
                    'last_uid' => $last, 'last_check_at' => now()->toIso8601String(), 'connected' => true,
                    'last_error' => null, 'failing' => null, 'matched_total' => (int) ($state['matched_total'] ?? 0) + $matched,
                ]);
            }
        } catch (Throwable $e) {
            $error = $this->scrub($box, $e->getMessage());
            Log::warning('Outreach replies: ' . $box['id'] . ' ' . $error);
            $rows[] = ['box' => $box['id'], 'uid' => null, 'from' => '', 'result' => 'error', 'kind' => null, 'prospect' => null, 'error' => $error];
            if (! $dryRun) {
                // Обработените до грешката писма са отбелязани: следващото пускане продължава оттам.
                self::remember($box['id'], [
                    'last_uid' => $last, 'failing' => $failing, 'last_check_at' => now()->toIso8601String(), 'connected' => false,
                    'matched_total' => (int) ($state['matched_total'] ?? 0) + $matched,
                    'last_error' => mb_substr($error, 0, 250), 'last_error_at' => now()->toIso8601String(),
                ]);
            }
        } finally {
            try {
                $inbox?->close();
            } catch (Throwable) {
            }
        }

        return $rows;
    }

    /** Маха входното име и паролата от текст за грешка. */
    private function scrub(array $box, string $text): string
    {
        foreach (['password', 'username'] as $key) {
            $secret = (string) ($box['imap'][$key] ?? '');
            if (strlen($secret) >= 4) {
                $text = str_replace($secret, '***', $text);
            }
        }

        return $text;
    }

    // ---------------------------------------------------------------- едно писмо

    /** @return array{result: string, kind: ?string, prospect: ?string, error: ?string} result: done | duplicate | dry | ignored | unmatched */
    private function handle(array $box, array $header, Inbox $inbox, bool $dryRun): array
    {
        $out = fn (string $result, ?string $kind = null, ?OutreachProspect $p = null) => ['result' => $result, 'kind' => $kind, 'prospect' => $p?->displayName(), 'error' => null];
        $from = strtolower(trim((string) $header['from']));
        if ($from === '' || $this->isOurAddress($from)) {
            return $out('ignored');
        }

        $bytes = (int) config('creatium.outreach.replies.body_chars');
        $raw = null;
        if (ReplyClassifier::isBounce($header)) {
            // Върнатото писмо идва от пощенската система: бизнесът е адресът, до който сме писали (заглавка или текст на известието).
            $raw = $inbox->body($header['uid'], $bytes);
            $prospect = $this->matchBounce($header, $raw);
        } else {
            $prospect = $this->matchSender($from);
        }
        if (! $prospect) {
            return $out('unmatched');
        }

        $raw ??= $inbox->body($header['uid'], $bytes);
        $text = ReplyText::clean($raw, $bytes);
        $kind = $this->classifier()->classify($header, $text)['kind'];
        $key = $header['message_id'] ?: "{$box['id']}:{$header['uid']}";

        if ($dryRun) {
            return $out('dry', $kind, $prospect);
        }
        if ($prospect->reply_message_id !== null && $prospect->reply_message_id === mb_substr($key, 0, 255)) {
            // Ако предишното пускане се е счупило след записа, но преди запитването, го довършваме.
            if (in_array($prospect->reply_kind, ['interested', 'question'], true) && ! $prospect->project_id && ! ReplyAgent::answered($prospect, mb_substr($key, 0, 255))) {
                $this->makeLead($prospect, $prospect->reply_kind, (string) $prospect->reply_snippet);
            }
            $inbox->markSeen($header['uid']);

            return $out('duplicate', $prospect->reply_kind, $prospect);
        }

        $this->apply($prospect, $box, $from, $kind, ReplyText::snippet($text, (int) config('creatium.outreach.replies.snippet_chars')), $key);
        $this->talk($prospect->refresh(), $header, $from, $text, $kind, mb_substr($key, 0, 255));
        $inbox->markSeen($header['uid']);

        return $out('done', $kind, $prospect);
    }

    private function isOurAddress(string $address): bool
    {
        $ours = array_map('strtolower', array_filter(array_merge(array_column(Mailboxes::all(), 'address'), [config('creatium.outreach.from_address')])));

        return in_array($address, $ours, true);
    }

    /** Бизнесът, на който сме писали, по адрес на подателя, иначе по домейн на самия бизнес (само ако е един и същи бизнес). */
    private function matchSender(string $from): ?OutreachProspect
    {
        $exact = OutreachProspect::where('email', $from)->whereNotNull('sent_at')->orderByDesc('sent_at')->first();
        if ($exact) {
            return $exact;
        }
        $domain = BusinessKeys::emailDomain($from);
        if (! $domain) {
            return null;
        }
        $ids = DB::table('business_keys')->where('kind', 'domain')->where('key', $domain)->where('owner_type', 'prospect')->pluck('owner_id');
        $found = OutreachProspect::whereIn('id', $ids)->whereNotNull('sent_at')->get();

        return $found->count() === 1 ? $found->first() : null;
    }

    private function matchBounce(array $header, string $body): ?OutreachProspect
    {
        $text = (string) ($header['failed_recipients'] ?? '') . ' ' . $body;
        preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $m);
        $emails = array_values(array_filter(array_unique(array_map('strtolower', $m[0])), fn ($e) => ! $this->isOurAddress($e)));

        return $emails === [] ? null : OutreachProspect::whereIn('email', $emails)->whereNotNull('sent_at')->orderByDesc('sent_at')->first();
    }

    // ---------------------------------------------------------------- действия

    private function apply(OutreachProspect $p, array $box, string $from, string $kind, string $snippet, string $key): void
    {
        $p->forceFill([
            'reply_snippet' => $snippet, 'replied_at' => now(), 'reply_kind' => $kind,
            'reply_message_id' => mb_substr($key, 0, 255), 'reply_mailbox' => $box['id'],
        ]);

        if ($kind !== 'out_of_office' && ($p->send_queue['kind'] ?? null) === 'followup') {
            $p->forceFill(['send_queue' => null, 'send_queued_at' => null, 'send_queue_error' => null]);
        }

        switch ($kind) {
            case 'bounce':
                $p->email_status = 'invalid';
                $p->check_note = 'Писмото се върна: адресът не съществува или не приема поща.';
                if ($p->status === 'sent') {
                    // Няма как да се пише: остават обаждане и LinkedIn (каденцията).
                    $p->status = 'routed';
                }
                self::remember($box['id'], ['bounces' => array_slice(array_merge((array) (self::state()[$box['id']]['bounces'] ?? []), [now()->toIso8601String()]), -200)]);
                break;

            case 'out_of_office':
                $p->followup_not_before = now()->addDays((int) config('creatium.outreach.replies.out_of_office_postpone_days'));
                break;

            case 'unsubscribe':
                $this->suppress($p, $from, 'Отписване по имейл');
                $p->status = 'unsubscribed';
                $p->unsubscribed_at ??= now();
                break;

            case 'not_interested':
                $this->suppress($p, $from, 'Не се интересува (отговор по имейл)');
                $this->markReplied($p);
                break;

            default:
                $this->markReplied($p);
        }
        $p->save();
    }

    /**
     * Крео отговаря сам, ако е включен (ReplyAgent). Човек се вика (запитване и Telegram) при интерес, при знак за продажба и когато Крео не е отговорил
     * на въпрос; обикновен въпрос, на който е отговорил, остава само в „Отговори“.
     */
    private function talk(OutreachProspect $p, array $header, string $from, string $text, string $kind, string $key): void
    {
        if (! in_array($kind, ['interested', 'question', 'other'], true)) {
            return;
        }
        $answer = ReplyAgent::enabled() ? ($this->agent ?? app(ReplyAgent::class))->answer($p, $header, $from, $text, $key) : ['sent' => false, 'sale' => false, 'text' => null];

        if ($answer['sale'] && $kind !== 'interested') {
            $kind = 'interested';
            $p->forceFill(['reply_kind' => $kind])->save();
        }
        if ($kind === 'interested' || ($kind === 'question' && ! $answer['sent'])) {
            $this->makeLead($p, $kind, (string) $p->reply_snippet, $answer['sent'] ? $answer['text'] : null);
        }
    }

    private function markReplied(OutreachProspect $p): void
    {
        if (in_array($p->status, ['new', 'sent', 'routed', 'skipped'], true)) {
            $p->status = 'replied';
        }
    }

    private function suppress(OutreachProspect $p, string $from, string $reason): void
    {
        OutreachSuppression::add($p->email, $reason);
        if (strtolower($from) !== strtolower($p->email)) {
            OutreachSuppression::add($from, $reason);
        }
    }

    private function makeLead(OutreachProspect $p, string $kind, string $snippet, ?string $answered = null): void
    {
        $owner = ($id = Cadence::owner($p)) ? User::find($id) : null;
        $owner ??= LeadDuty::onDuty();
        $lead = LeadConverter::fromProspect($p, $owner);

        $values = [];
        if (! $lead->assigned_to && $owner) {
            $values['assigned_to'] = $owner->id;
        }
        if (blank($lead->next_action)) {
            $values['next_action'] = $answered ? 'Свържи се днес, Крео вече отговори' : 'Отговори днес';
            $values['next_action_at'] = now('Europe/Sofia')->endOfDay()->utc();
        }
        if ($values) {
            $lead->forceFill($values)->save();
        }

        $label = OutreachProspect::REPLY_KINDS[$kind];
        ProjectNote::create(['project_id' => $lead->id, 'user_id' => null, 'kind' => 'note', 'body' => "Отговор по имейл ({$label}): „{$snippet}“" . ($answered ? "\nКрео отговори: „{$answered}“" : '')]);

        Telegram::send('💬 <b>' . e($p->displayName()) . ' отговори: ' . e(mb_strtolower($label)) . '</b>' . "\n" . e($snippet) . "\n" . ($answered ? 'Крео вече отговори и каза, че ще се свърже колега.' . "\n" : '') . route('admin.projects.show', $lead));
    }
}
