<?php

namespace Tests\Feature;

use App\Models\OutreachProspect;
use App\Models\OutreachSetting;
use App\Models\OutreachSuppression;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\Admin\SystemHealth;
use App\Support\Admin\TodayBlocks;
use App\Support\Outreach\Cadence;
use App\Support\Outreach\ReplyReader;
use App\Support\Outreach\Replies\Inbox;
use App\Support\Outreach\Replies\InboxFactory;
use App\Support\Outreach\Replies\ReplyClassifier;
use App\Support\Outreach\Replies\ReplyText;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Фалшива входяща кутия: пази писмата в паметта и отбелязва какво е четено и маркирано. */
class FakeInbox implements Inbox
{
    /** @var array<int, array<string, mixed>> */
    public array $messages = [];

    public array $bodyReads = [];

    public ?int $failBodyUid = null;

    public array $seen = [];

    public bool $closed = false;

    public ?\Throwable $failWith = null;

    public function add(int $uid, string $from, string $subject, string $body, array $extra = []): self
    {
        $this->messages[$uid] = $extra + ['uid' => $uid, 'from' => $from, 'subject' => $subject, 'message_id' => "<m{$uid}@x.test>", 'in_reply_to' => null, 'auto_submitted' => null, 'failed_recipients' => null, 'body' => $body];

        return $this;
    }

    public function unseen(int $afterUid, int $limit): array
    {
        if ($this->failWith) {
            throw $this->failWith;
        }
        $rows = array_filter($this->messages, fn ($m) => $m['uid'] > $afterUid && ! in_array($m['uid'], $this->seen, true));
        ksort($rows);

        return array_map(fn ($m) => array_diff_key($m, ['body' => 1]), array_slice(array_values($rows), 0, $limit));
    }

    public function body(int $uid, int $maxChars): string
    {
        $this->bodyReads[] = $uid;
        if ($uid === $this->failBodyUid) {
            throw new \RuntimeException('IMAP interrupted');
        }

        return mb_substr($this->messages[$uid]['body'], 0, $maxChars);
    }

    public function markSeen(int $uid): void
    {
        $this->seen[] = $uid;
    }

    public function close(): void
    {
        $this->closed = true;
    }
}

class FakeInboxFactory implements InboxFactory
{
    /** @var array<string, FakeInbox> по име на хост */
    public array $inboxes = [];

    public array $made = [];

    public function make(array $imap): Inbox
    {
        $this->made[] = $imap['host'];

        return $this->inboxes[$imap['host']] ??= new FakeInbox;
    }
}

class OutreachRepliesTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'S3cr3tPassw0rdXYZ';

    private FakeInbox $inbox;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-09 10:00', 'Europe/Sofia'));
        config([
            'creatium.outreach.replies.enabled' => true,
            'creatium.outreach.mailboxes' => [[
                'id' => '1', 'mailer' => 'outreach_1', 'address' => 'hello@send.test', 'name' => 'Creatium Lab', 'signer' => null, 'daily_max' => 30, 'start_date' => null,
            ]],
            'mail.outreach_imap' => ['1' => ['host' => 'imap.send.test', 'port' => 993, 'encryption' => 'ssl', 'username' => 'hello@send.test', 'password' => self::PASSWORD]],
        ]);
        $factory = new FakeInboxFactory;
        $this->inbox = $factory->inboxes['imap.send.test'] = new FakeInbox;
        $this->app->instance(InboxFactory::class, $factory);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function prospect(array $values = []): OutreachProspect
    {
        return OutreachProspect::create($values + [
            'email' => 'ivan@salon-ivan.bg', 'company' => 'Салон Иван', 'website' => 'https://salon-ivan.bg', 'phone' => '0888123456',
            'email_status' => 'verified', 'status' => 'sent', 'sent_at' => now()->subDays(2), 'mailbox' => '1',
        ]);
    }

    private function run_(bool $dry = false): array
    {
        return app(ReplyReader::class)->run($dry);
    }

    // ---------------------------------------------------------------- съвпадение и поверителност

    public function test_matches_by_address_reads_only_matched_bodies_and_marks_only_those_seen(): void
    {
        $p = $this->prospect();
        $this->inbox->add(10, 'newsletter@shop.test', 'Промоция', 'Купете сега')
            ->add(11, 'ivan@salon-ivan.bg', 'Re: Сайтът ви', "Здравейте, интересувам се, обадете ми се.\n\n> цитат от нас\nНа 7 дек. 2026 г. Борислав написа:\n> стар текст")
            ->add(12, 'stranger@other.test', 'Hi', 'Hello');

        $rows = $this->run_();

        $this->assertSame([11], $this->inbox->bodyReads, 'Тялото се чете само за съвпадналото писмо.');
        $this->assertSame([11], $this->inbox->seen, 'Само съвпадналото писмо се маркира прочетено.');
        $this->assertTrue($this->inbox->closed);
        $this->assertEquals(['unmatched' => 2, 'done' => 1], collect($rows)->groupBy('result')->map->count()->all());

        $p->refresh();
        $this->assertSame('interested', $p->reply_kind);
        $this->assertSame('replied', $p->status);
        $this->assertSame('Здравейте, интересувам се, обадете ми се.', $p->reply_snippet);
        $this->assertSame('1', $p->reply_mailbox);
        $this->assertNotNull($p->replied_at);
    }

    public function test_snippet_is_at_most_300_characters_and_whole_email_is_not_stored(): void
    {
        $p = $this->prospect();
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', str_repeat('Дълъг текст на отговора. ', 400));
        $this->run_();

        $p->refresh();
        $this->assertLessThanOrEqual(300, mb_strlen($p->reply_snippet));
        $this->assertStringEndsWith('…', $p->reply_snippet);
        $this->assertSame(2000, mb_strlen($this->inbox->body(1, 2000)), 'Четат се най-много 2000 знака.');
    }

    public function test_matches_same_business_domain_when_exactly_one_prospect_has_it_and_never_a_free_mailbox(): void
    {
        $p = $this->prospect();
        $this->inbox->add(1, 'manager@salon-ivan.bg', 'Re', 'Каква е цената?');
        $this->run_();
        $this->assertSame('question', $p->refresh()->reply_kind);

        // Двама бизнеса с един домейн: не гадаем.
        $this->prospect(['email' => 'office@salon-ivan.bg']);
        $this->inbox->add(2, 'other@salon-ivan.bg', 'Re', 'Здравейте');
        $this->assertSame('unmatched', collect($this->run_())->firstWhere('uid', 2)['result']);

        // Безплатна поща без същия адрес не се връзва по домейн.
        $this->prospect(['email' => 'pesho@abv.bg', 'website' => 'https://abv.bg']);
        $this->inbox->add(3, 'other@abv.bg', 'Re', 'Здравейте');
        $this->assertSame('unmatched', collect($this->run_())->firstWhere('uid', 3)['result']);
    }

    public function test_prospect_we_never_wrote_to_is_not_matched_and_our_own_address_is_ignored(): void
    {
        $this->prospect(['status' => 'new', 'sent_at' => null]);
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Hi', 'Hello')->add(2, 'hello@send.test', 'Self', 'copy');
        $rows = collect($this->run_());

        $this->assertSame('unmatched', $rows->firstWhere('uid', 1)['result']);
        $this->assertSame('ignored', $rows->firstWhere('uid', 2)['result']);
        $this->assertSame([], $this->inbox->bodyReads);
        $this->assertSame([], $this->inbox->seen);
    }

    // ---------------------------------------------------------------- класификация

    #[\PHPUnit\Framework\Attributes\DataProvider('texts')]
    public function test_keyword_fallback_classifies_bulgarian_and_english(string $expected, string $text, array $header = []): void
    {
        $header += ['from' => 'x@y.test', 'subject' => 'Re: Сайтът ви', 'auto_submitted' => null, 'failed_recipients' => null];
        config(['services.anthropic.key' => null]);

        $this->assertSame($expected, (new ReplyClassifier)->classify($header, $text)['kind']);
    }

    public static function texts(): array
    {
        return [
            'не ми пишете' => ['unsubscribe', 'Моля, не ми пишете повече.'],
            'отпишете' => ['unsubscribe', 'Отпишете ме от списъка.'],
            'unsubscribe' => ['unsubscribe', 'Please unsubscribe me.'],
            'не се интересувам' => ['not_interested', 'Не се интересувам, благодаря.'],
            'not interested' => ['not_interested', 'We are not interested at the moment.'],
            'no thanks' => ['not_interested', 'No thanks.'],
            'интерес' => ['interested', 'Здравейте, интересува ме, обадете ми се утре.'],
            'interested en' => ['interested', 'Sounds good, send me a quote.'],
            'въпрос' => ['question', 'Колко струва това и как работи?'],
            'question en' => ['question', 'What is included in the price?'],
            'друго' => ['other', 'Препратих го на колегата.'],
            'отсъствам' => ['out_of_office', 'Отсъствам до 15 декември.'],
            'auto reply subject' => ['out_of_office', 'Thanks for your email', ['subject' => 'Automatic reply: Сайтът ви']],
            'auto header' => ['out_of_office', 'Hello', ['auto_submitted' => 'auto-replied']],
            'bounce daemon' => ['bounce', '550 5.1.1 user unknown', ['from' => 'mailer-daemon@mx.test', 'subject' => 'Undelivered Mail Returned to Sender']],
            'bounce MDS' => ['bounce', 'Delivery has failed', ['from' => 'Mail Delivery Subsystem <x@gmail.test>', 'subject' => 'Delivery Status Notification (Failure)']],
            'bounce header' => ['bounce', 'whatever', ['failed_recipients' => 'a@b.test']],
        ];
    }

    public function test_quoted_text_is_ignored_by_cleaning(): void
    {
        $clean = ReplyText::clean("Благодаря, не.\n\n-----Original Message-----\nОт: Creatium\nМоля, отпишете се по линка");
        $this->assertSame('Благодаря, не.', $clean);
        $this->assertSame('Да.', ReplyText::clean("Да.\n> цитат\n> още"));
    }

    public function test_claude_answer_is_validated_and_hard_rules_win(): void
    {
        config(['services.anthropic.key' => 'test-key']);
        \App\Support\Outreach\FullAutopilot::saveSettings(['claude_letters' => true]);
        $header = ['from' => 'x@y.test', 'subject' => 'Re', 'auto_submitted' => null, 'failed_recipients' => null];
        $make = fn (?string $answer) => new class($answer) extends ReplyClassifier
        {
            public function __construct(private ?string $answer) {}

            protected function askClaude(string $system, string $prompt): ?string
            {
                return $this->answer;
            }
        };

        $this->assertSame(['kind' => 'interested', 'source' => 'ai'], $make('{"kind":"interested"}')->classify($header, 'Добре, нека се чуем.'));
        $this->assertSame(['kind' => 'question', 'source' => 'ai'], $make("```json\n{\"kind\": \"question\"}\n```")->classify($header, 'Бихте ли обяснили?'));
        // Невалиден вид или не-JSON: връщаме се към ключовите думи.
        $this->assertSame(['kind' => 'not_interested', 'source' => 'rules'], $make('{"kind":"delete_everything"}')->classify($header, 'Не се интересувам.'));
        $this->assertSame('other', $make('Нямам идея')->classify($header, 'Препратих го.')['kind']);
        // Отписване се познава по правила, дори моделът да каже друго.
        $this->assertSame(['kind' => 'unsubscribe', 'source' => 'rules'], $make('{"kind":"interested"}')->classify($header, 'Не ми пишете повече, интересно е.'));
    }

    // ---------------------------------------------------------------- действия

    public function test_interested_creates_lead_with_next_step_note_owner_and_telegram(): void
    {
        config(['services.telegram.bot_token' => 'tok', 'services.telegram.chat_id' => '1']);
        Http::fake(['*' => Http::response(['ok' => true])]);
        $owner = $this->member('Владимир Дончев');
        $p = $this->prospect(['approved_by' => $owner->id]);
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Здравейте, заинтересован съм. Обадете ми се.');

        $this->run_();

        $p->refresh();
        $lead = Project::findOrFail($p->project_id);
        $this->assertSame('contacted', $lead->stage);
        $this->assertSame('Отговори днес', $lead->next_action);
        $this->assertTrue($lead->next_action_at->copy()->timezone('Europe/Sofia')->isSameDay(now('Europe/Sofia')));
        $this->assertSame($owner->id, (int) $lead->assigned_to);
        $this->assertStringContainsString('заинтересован съм', $lead->notes()->where('kind', 'note')->latest('id')->value('body'));
        Http::assertSent(fn ($r) => str_contains($r['text'], 'Салон Иван отговори: интерес') && str_contains($r['text'], 'заинтересован съм'));
        $this->assertSame('replied', $p->status);
    }

    public function test_question_goes_to_the_on_duty_person_when_prospect_has_no_owner(): void
    {
        $duty = $this->member('Мария Дежурна');
        $p = $this->prospect();
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Колко струва?');
        $this->run_();

        $lead = Project::findOrFail($p->refresh()->project_id);
        $this->assertSame('question', $p->reply_kind);
        $this->assertSame($duty->id, (int) $lead->assigned_to);
    }

    public function test_unsubscribe_adds_suppression_and_stops_everything(): void
    {
        $p = $this->prospect(['sent_at' => now()->subDays(6)]);
        $this->assertTrue($p->canFollowUp());
        $p->update(['send_queued_at' => now(), 'send_queue' => ['kind' => 'followup']]);
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Не ми пишете повече!');
        $this->run_();

        $p->refresh();
        $this->assertSame('unsubscribe', $p->reply_kind);
        $this->assertNull($p->send_queued_at);
        $this->assertNull($p->send_queue);
        $this->assertSame('unsubscribed', $p->status);
        $this->assertNotNull($p->unsubscribed_at);
        $this->assertTrue(OutreachSuppression::where('email', 'ivan@salon-ivan.bg')->exists());
        $this->assertFalse($p->canFollowUp());
        $this->assertFalse($p->canBeEmailed());
        $this->assertNull($p->project_id);
    }

    public function test_unsubscribe_from_another_address_of_the_business_suppresses_both(): void
    {
        $this->prospect();
        $this->inbox->add(1, 'owner@salon-ivan.bg', 'Re', 'Отпишете ни.');
        $this->run_();
        $this->assertSame(['ivan@salon-ivan.bg', 'owner@salon-ivan.bg'], OutreachSuppression::orderBy('email')->pluck('email')->all());
    }

    public function test_not_interested_is_suppressed_but_status_is_replied(): void
    {
        $p = $this->prospect();
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Не се интересувам.');
        $this->run_();

        $p->refresh();
        $this->assertSame('not_interested', $p->reply_kind);
        $this->assertSame('replied', $p->status);
        $this->assertTrue(OutreachSuppression::where('email', 'ivan@salon-ivan.bg')->exists());
        $this->assertNull($p->project_id);
    }

    public function test_any_reply_stops_cadence_and_follow_up(): void
    {
        $p = $this->prospect(['sent_at' => now()->subDays(8), 'cadence_started_at' => now()->subDays(8), 'cadence_started_by' => null]);
        $this->assertTrue($p->canFollowUp());
        $this->assertGreaterThan(0, Cadence::tasks()->where('prospect.id', $p->id)->count());

        $p->update(['send_queued_at' => now(), 'send_queue' => ['kind' => 'followup']]);
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Препратих го на колегата.');
        $this->run_();

        $p->refresh();
        $this->assertSame('other', $p->reply_kind);
        $this->assertNull($p->send_queued_at);
        $this->assertNull($p->send_queue);
        $this->assertSame('replied', $p->status);
        $this->assertFalse($p->canFollowUp());
        $this->assertSame(0, Cadence::tasks()->where('prospect.id', $p->id)->count());
    }

    public function test_bounce_marks_email_invalid_and_counts_for_the_mailbox(): void
    {
        $p = $this->prospect();
        $this->inbox->add(1, 'mailer-daemon@mx.test', 'Undelivered Mail Returned to Sender', "The following address failed:\n ivan@salon-ivan.bg\n550 5.1.1 user unknown\nOriginal sender hello@send.test");

        $rows = $this->run_();

        $p->refresh();
        $this->assertSame('done', $rows[0]['result']);
        $this->assertSame('bounce', $p->reply_kind);
        $this->assertSame('invalid', $p->email_status);
        $this->assertSame('routed', $p->status);
        $this->assertFalse($p->canBeEmailed());
        $this->assertFalse($p->canFollowUp());
        $this->assertNull($p->project_id);
        $this->assertSame(1, ReplyReader::overview()[0]['bounces']);
        $this->assertSame([1], $this->inbox->seen);
    }

    public function test_bounce_for_unknown_address_is_left_alone(): void
    {
        $this->prospect();
        $this->inbox->add(1, 'mailer-daemon@mx.test', 'Delivery Status Notification (Failure)', 'failed: nobody@unknown.test');
        $this->assertSame('unmatched', $this->run_()[0]['result']);
        $this->assertSame([], $this->inbox->seen);
    }

    public function test_out_of_office_only_postpones_the_follow_up_by_seven_days(): void
    {
        $p = $this->prospect(['sent_at' => now()->subDays(6)]);
        $this->assertTrue($p->canFollowUp());
        $p->update(['send_queued_at' => now(), 'send_queue' => ['kind' => 'followup']]);
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Автоматичен отговор: Сайтът ви', 'Отсъствам до 15 декември.', ['auto_submitted' => 'auto-replied']);
        $this->run_();

        $p->refresh();
        $this->assertSame('out_of_office', $p->reply_kind);
        $this->assertSame(['sent' => 0, 'waiting' => 1, 'returned' => 0], \App\Support\Outreach\Sender::flushQueued(true));
        $this->assertNotNull($p->fresh()->send_queued_at);
        $this->assertSame('sent', $p->status, 'Каденцията остава.');
        $this->assertNull($p->project_id);
        $this->assertFalse(OutreachSuppression::where('email', $p->email)->exists());
        $this->assertFalse($p->canFollowUp());
        $this->assertTrue($p->followup_not_before->isSameDay(now()->addDays(7)));

        Carbon::setTestNow(now()->addDays(8));
        $this->assertTrue($p->refresh()->canFollowUp());
        $this->assertNull(\App\Support\Outreach\FullAutopilot::followUpBlocked($p), 'Автопилотът също напомня след отсъствието.');
    }

    // ---------------------------------------------------------------- повторение, суха проба, грешки

    public function test_same_message_is_processed_once(): void
    {
        config(['services.telegram.bot_token' => 'tok', 'services.telegram.chat_id' => '1']);
        Http::fake(['*' => Http::response(['ok' => true])]);
        $p = $this->prospect();
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Интересувам се.');
        $this->run_();
        $lead = $p->refresh()->project_id;

        // Писмото отново е непрочетено (флагът се загубил) и последният UID е нулиран.
        $this->inbox->seen = [];
        OutreachSetting::put('reply_state', []);
        $rows = $this->run_();

        $this->assertSame('duplicate', $rows[0]['result']);
        $this->assertSame($lead, $p->refresh()->project_id);
        $this->assertSame(1, Project::count());
        $this->assertSame(1, \App\Models\ProjectNote::where('body', 'like', 'Отговор по имейл%')->count());
        Http::assertSentCount(1);
        $this->assertSame([1], $this->inbox->seen);
    }

    public function test_last_uid_is_remembered_so_old_unmatched_mail_is_not_looked_at_again(): void
    {
        $this->inbox->add(5, 'stranger@other.test', 'Hi', 'Hello');
        $this->run_();
        $this->assertSame(5, ReplyReader::state()['1']['last_uid']);
        $this->assertNotNull(ReplyReader::state()['1']['last_check_at']);

        $this->assertSame([], $this->run_());
    }

    public function test_dry_run_changes_nothing(): void
    {
        $p = $this->prospect();
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Не ми пишете.');
        $rows = $this->run_(true);

        $this->assertSame('dry', $rows[0]['result']);
        $this->assertSame('unsubscribe', $rows[0]['kind']);
        $this->assertSame([], $this->inbox->seen);
        $this->assertNull($p->refresh()->reply_kind);
        $this->assertSame('sent', $p->status);
        $this->assertSame(0, OutreachSuppression::count());
        $this->assertSame([], ReplyReader::state());
    }

    public function test_interrupted_batch_counts_only_completed_replies_and_resumes(): void
    {
        $this->prospect();
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Благодаря.')
            ->add(2, 'ivan@salon-ivan.bg', 'Re', 'Препратих го.');
        $this->inbox->failBodyUid = 2;
        $this->run_();
        $state = ReplyReader::state()['1'];
        $this->assertFalse($state['connected']);
        $this->assertSame(1, $state['last_uid']);
        $this->assertSame(1, $state['matched_total']);

        $this->inbox->failBodyUid = null;
        $this->run_();
        $this->assertSame([1, 2, 2], $this->inbox->bodyReads);
        $this->assertSame(2, ReplyReader::state()['1']['matched_total']);
    }

    public function test_a_message_that_always_fails_is_skipped_after_three_tries(): void
    {
        config(['services.telegram.bot_token' => 'tok', 'services.telegram.chat_id' => '1']);
        Http::fake(['*' => Http::response(['ok' => true])]);
        $this->prospect();
        $other = $this->prospect(['email' => 'b@b-shop.bg', 'website' => 'https://b-shop.bg', 'company' => 'B']);
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Счупено')->add(2, 'b@b-shop.bg', 'Re', 'Не ми пишете повече.');
        $this->inbox->failBodyUid = 1;

        $this->run_();
        $this->run_();
        $this->assertSame('sent', $other->fresh()->status);
        Http::assertNothingSent();

        $this->run_();
        $this->assertSame('unsubscribed', $other->fresh()->status);
        $this->assertSame(2, ReplyReader::state()['1']['last_uid']);
        $this->assertSame([2], $this->inbox->seen, 'Прескоченото остава непрочетено в пощата.');
        Http::assertSentCount(1);
    }

    public function test_connection_error_is_recorded_without_secrets_and_does_not_throw(): void
    {
        $this->inbox->failWith = new \RuntimeException('Login failed for hello@send.test with ' . self::PASSWORD);
        $rows = $this->run_();

        $this->assertSame('error', $rows[0]['result']);
        $overview = ReplyReader::overview()[0];
        $this->assertFalse($overview['connected']);
        $this->assertStringNotContainsString(self::PASSWORD, (string) $overview['error']);
        $this->assertStringNotContainsString(self::PASSWORD, json_encode(ReplyReader::state()));
        $this->assertTrue($this->inbox->closed);
    }

    // ---------------------------------------------------------------- настройки

    public function test_nothing_runs_without_imap_settings_or_when_switched_off(): void
    {
        config(['mail.outreach_imap' => []]);
        $this->assertSame([], ReplyReader::boxes());
        $this->assertFalse(ReplyReader::enabled());
        $this->assertSame([], $this->run_());
        $this->artisan('creatium:outreach-replies')->expectsOutputToContain('нищо не се чете')->assertSuccessful();

        config(['mail.outreach_imap' => ['1' => ['host' => 'imap.send.test', 'port' => 993, 'encryption' => 'ssl', 'username' => 'u@send.test', 'password' => null]]]);
        $this->assertSame([], ReplyReader::boxes(), 'Без парола няма четене.');

        config(['mail.outreach_imap' => ['1' => ['host' => 'imap.send.test', 'port' => 993, 'encryption' => 'ssl', 'username' => 'u@send.test', 'password' => 'pw-long'], '2' => ['host' => 'imap.other.test', 'port' => 993, 'encryption' => 'ssl', 'username' => 'u', 'password' => 'pw-long']]]);
        $this->assertCount(1, ReplyReader::boxes(), 'Кутия, която не е в списъка с кутии, не се чете.');
        config(['creatium.outreach.replies.enabled' => false]);
        $this->assertFalse(ReplyReader::enabled());
    }

    public function test_middleware_runs_the_reader_only_when_enabled_and_once_per_interval(): void
    {
        $this->prospect();
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Интересувам се.');

        config(['creatium.outreach.replies.enabled' => false]);
        $this->get('/')->assertOk();
        $this->assertSame([], $this->inbox->seen);

        config(['creatium.outreach.replies.enabled' => true]);
        Cache::forget(ReplyReader::LOCK_KEY);
        $this->get('/')->assertOk();
        $this->assertSame([1], $this->inbox->seen);

        $this->inbox->add(2, 'ivan@salon-ivan.bg', 'Re', 'Още нещо.');
        $this->get('/')->assertOk();
        $this->assertNotContains(2, $this->inbox->seen, 'Ключалката пази паузата от 10 минути.');
    }

    public function test_imap_config_for_numbered_and_legacy_mailboxes_is_read_from_env_only_in_config(): void
    {
        $env = ['OUTREACH_MAILBOXES' => '1,2', 'OUTREACH_MAIL_1_IMAP_HOST' => 'imap.zoho.test', 'OUTREACH_MAIL_1_USERNAME' => 'a@x.test', 'OUTREACH_MAIL_1_PASSWORD' => 'pw1-long',
            'OUTREACH_MAIL_2_USERNAME' => 'b@x.test', 'OUTREACH_MAIL_2_PASSWORD' => 'pw2-long', 'OUTREACH_IMAP_HOST' => 'imap.legacy.test', 'OUTREACH_MAIL_USERNAME' => 'old@x.test', 'OUTREACH_MAIL_PASSWORD' => 'pwold-long'];
        foreach ($env as $k => $v) {
            putenv("{$k}={$v}");
            $_ENV[$k] = $_SERVER[$k] = $v;
        }
        try {
            $config = require base_path('config/mail.php');
        } finally {
            foreach (array_keys($env) as $k) {
                putenv($k);
                unset($_ENV[$k], $_SERVER[$k]);
            }
        }

        $imap = $config['outreach_imap'];
        $this->assertEquals(['0', '1'], array_keys($imap), 'Кутия 2 няма IMAP хост.');
        $this->assertSame(['host' => 'imap.zoho.test', 'port' => 993, 'encryption' => 'ssl', 'username' => 'a@x.test', 'password' => 'pw1-long'], $imap['1']);
        $this->assertSame('old@x.test', $imap['0']['username']);
    }

    public function test_legacy_single_mailbox_is_read_as_mailbox_zero(): void
    {
        config([
            'creatium.outreach.mailboxes' => [], 'creatium.outreach.from_address' => 'info@send.test',
            'mail.outreach_imap' => ['0' => ['host' => 'imap.legacy.test', 'port' => 993, 'encryption' => 'ssl', 'username' => 'info@send.test', 'password' => 'pw-long']],
        ]);
        $box = new FakeInbox;
        $factory = new FakeInboxFactory;
        $factory->inboxes['imap.legacy.test'] = $box;
        $this->app->instance(InboxFactory::class, $factory);
        $p = $this->prospect(['mailbox' => null]);
        $box->add(1, 'ivan@salon-ivan.bg', 'Re', 'Колко струва?')->add(2, 'info@send.test', 'copy', 'x');

        $this->assertSame(['imap.legacy.test'], array_column(ReplyReader::boxes(), 'imap') ? [ReplyReader::boxes()[0]['imap']['host']] : []);
        $this->run_();
        $this->assertSame('question', $p->refresh()->reply_kind);
        $this->assertSame('0', $p->reply_mailbox);
        $this->assertSame([1], $box->seen);
    }

    // ---------------------------------------------------------------- екрани

    public function test_health_today_block_and_list_filter_show_replies_without_secrets(): void
    {
        $user = $this->member('Борислав', true);
        $p = $this->prospect();
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Интересувам се от оферта.');
        $this->run_();

        $health = collect(SystemHealth::checks())->flatten(1)->firstWhere('name', 'Отговори hello@send.test');
        $this->assertSame('ok', $health['state']);
        $this->assertStringNotContainsString(self::PASSWORD, json_encode($health));

        $block = (new TodayBlocks(null))->make(['sales-replies'])['sales-replies'];
        $this->assertSame(1, $block['count']);
        $this->assertSame('Салон Иван', $block['rows'][0]['title']);

        $this->actingAs($user)->get(route('admin.outreach.index', ['reply' => 'interested']))->assertOk()->assertSee('Интересувам се от оферта');
        $this->actingAs($user)->get(route('admin.outreach.index', ['reply' => 'bounce']))->assertOk()->assertDontSee('Интересувам се от оферта');
        $page = $this->actingAs($user)->get(route('admin.outreach.autopilot'))->assertOk()->assertSee('Отговори')->assertSee('imap.send.test');
        $this->assertStringNotContainsString(self::PASSWORD, $page->getContent());
    }

    private function member(string $name, bool $admin = false): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => $name, 'profile' => $admin ? 'all' : 'sales']);
        $user->roles()->attach(Role::where('slug', $admin ? 'admin' : 'developer')->value('id'));

        return $user;
    }
}
