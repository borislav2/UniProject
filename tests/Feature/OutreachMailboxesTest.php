<?php

namespace Tests\Feature;

use App\Mail\OutreachFollowUpMail;
use App\Mail\OutreachMail;
use App\Models\ClientEmail;
use App\Models\OutreachProspect;
use App\Models\OutreachSetting;
use App\Models\OutreachSuppression;
use App\Models\Role;
use App\Models\User;
use App\Support\Outreach\Mailboxes;
use App\Support\Outreach\Outreach;
use App\Support\Outreach\Sender;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Няколко пощенски кутии за първи писма: въртене, загряване, пауза при провали, пауза между писмата и опашка, старата единична поща. */
class OutreachMailboxesTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'S3cr3tPassw0rdXYZ';

    protected function setUp(): void
    {
        parent::setUp();
        // Сряда, 10:00 в София: работно време.
        Carbon::setTestNow(Carbon::parse('2026-12-09 10:00', 'Europe/Sofia'));
        Mail::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @param array<int, array<string, mixed>> $boxes номер => стойности */
    private function mailboxes(array $boxes, array $overrides = []): void
    {
        $list = [];
        foreach ($boxes as $n => $values) {
            $list[] = $values + [
                'id' => (string) $n, 'mailer' => "outreach_{$n}", 'address' => "box{$n}@send.test", 'name' => 'Creatium Lab', 'signer' => null,
                'daily_max' => 30, 'start_date' => null,
            ];
            config([
                "mail.mailers.outreach_{$n}.host" => 'smtp.example.test',
                "mail.mailers.outreach_{$n}.password" => self::PASSWORD,
                "mail.mailers.outreach_{$n}.username" => "login{$n}@send.test",
            ]);
        }
        config(array_merge(['creatium.outreach.mailboxes' => $list, 'creatium.outreach.daily_limit' => 500, 'creatium.outreach.spacing_seconds' => 0], $overrides));
    }

    private function legacy(): void
    {
        config(['creatium.outreach.from_address' => 'info@creativemoa.site', 'creatium.outreach.daily_limit' => 20, 'mail.mailers.outreach.host' => 'smtp.example.test']);
    }

    private ?User $actor = null;

    private function actor(): User
    {
        return $this->actor ??= $this->user();
    }

    private function user(): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => 'Борислав Костадинов']);
        $user->roles()->attach(Role::where('slug', 'developer')->value('id'));

        return $user;
    }

    private function prospect(array $values = []): OutreachProspect
    {
        static $n = 0;
        $n++;

        return OutreachProspect::create($values + [
            'email' => "info{$n}@biz{$n}.test", 'company' => "Biz {$n}", 'website' => "https://biz{$n}.test", 'email_status' => 'published', 'status' => 'new',
            'country' => 'bg', 'language' => 'bg', 'city' => 'София', 'score' => 70,
            'draft_at' => now(), 'draft_subject' => 'Въпрос за сайта', 'draft_observation' => 'Разгледахме сайта ви и видяхме, че менюто е само PDF и няма заявка за маса.',
        ]);
    }

    private function send(OutreachProspect $prospect, ?int $userId = null): ?string
    {
        $userId ??= $this->actor()->id;

        return Sender::deliver($prospect, 'Въпрос за сайта', ['first_name' => null, 'observation' => 'Разгледахме сайта ви и видяхме, че менюто е само PDF.', 'sender' => 'Борислав'], $userId);
    }

    // ---- загряване ----

    public function test_warm_up_ramp_math(): void
    {
        $this->assertSame(10, Mailboxes::ramp(0, 100));
        $this->assertSame(10, Mailboxes::ramp(2, 100));
        $this->assertSame(20, Mailboxes::ramp(3, 100));
        $this->assertSame(30, Mailboxes::ramp(6, 100));
        $this->assertSame(100, Mailboxes::ramp(27, 100));
        $this->assertSame(100, Mailboxes::ramp(400, 100));
        $this->assertSame(40, Mailboxes::ramp(60, 40), 'daily max caps the ramp');
        $this->assertSame(0, Mailboxes::ramp(-1, 100), 'before the start date nothing goes out');

        config(['creatium.outreach.warmup' => ['start' => 5, 'step' => 5, 'every_days' => 2]]);
        $this->assertSame(15, Mailboxes::ramp(4, 100));
    }

    public function test_allowed_today_follows_the_start_date_in_sofia_time(): void
    {
        $this->mailboxes([
            1 => ['start_date' => '2026-12-09'],   // day 1
            2 => ['start_date' => '2026-11-29'],   // 10 days ago: floor(10 / 3) = 3 steps
            3 => ['start_date' => '2026-12-12'],   // not started
            4 => ['start_date' => '2026-01-01', 'daily_max' => 100],
        ]);
        $by = collect(Mailboxes::all())->keyBy('id');

        $this->assertSame(10, Mailboxes::allowedToday($by['1']));
        $this->assertSame(1, Mailboxes::warmupDay($by['1']));
        $this->assertSame(30, Mailboxes::allowedToday($by['2']), '10 + 10 * 3 = 40, capped at daily max 30');
        $this->assertSame(0, Mailboxes::allowedToday($by['3']));
        $this->assertTrue(Mailboxes::overview()[2]['before_start']);
        $this->assertSame(100, Mailboxes::allowedToday($by['4']));
    }

    public function test_without_a_start_date_the_warm_up_counts_from_the_first_letter(): void
    {
        $this->mailboxes([1 => ['daily_max' => 100]]);
        $box = Mailboxes::all()[0];
        $this->assertSame(10, Mailboxes::allowedToday($box));

        ClientEmail::create(['data' => [], 'outreach_prospect_id' => $this->prospect()->id, 'template' => 'outreach', 'to_email' => 'a@b.test', 'subject' => 'x', 'sent_at' => now()->subDays(7), 'mailbox' => '1']);
        $this->assertSame(30, Mailboxes::allowedToday($box), 'day 8: floor(7 / 3) = 2 steps');
    }

    // ---- въртене ----

    public function test_first_letter_goes_from_the_mailbox_with_most_remaining_quota_then_round_robin(): void
    {
        config(['creatium.outreach.warmup' => ['start' => 50, 'step' => 0, 'every_days' => 3]]);
        $this->mailboxes([1 => ['daily_max' => 20], 2 => ['daily_max' => 50]]);

        $this->assertNull($this->send($this->prospect()));
        $this->assertSame('2', ClientEmail::latest('id')->value('mailbox'));
        Mail::assertSent(OutreachMail::class, fn ($m) => $m->mailer === 'outreach_2' && $m->hasFrom('box2@send.test'));

        // Равни квоти: редуват се, най-отдавна писалата първа.
        ClientEmail::query()->delete();
        $this->mailboxes([1 => ['daily_max' => 30], 2 => ['daily_max' => 30]]);
        config(['creatium.outreach.warmup' => ['start' => 30, 'step' => 0, 'every_days' => 3]]);
        $order = [];
        foreach (range(1, 4) as $i) {
            $this->assertNull($this->send($this->prospect()));
            $order[] = ClientEmail::latest('id')->value('mailbox');
            Carbon::setTestNow(now()->addMinutes(2));
        }
        $this->assertSame(['1', '2', '1', '2'], $order);
    }

    public function test_the_follow_up_uses_the_mailbox_that_wrote_first_and_its_signer(): void
    {
        config(['creatium.outreach.warmup' => ['start' => 50, 'step' => 0, 'every_days' => 3]]);
        $this->mailboxes([1 => ['daily_max' => 50, 'signer' => 'Владимир'], 2 => ['daily_max' => 20, 'signer' => 'Мария']]);
        $user = $this->user();
        $prospect = $this->prospect(['status' => 'sent', 'sent_at' => now()->subDays(6), 'mailbox' => '2']);
        ClientEmail::create(['data' => [], 'outreach_prospect_id' => $prospect->id, 'template' => 'outreach', 'to_email' => $prospect->email, 'subject' => 'Първо писмо', 'sent_at' => now()->subDays(6), 'mailbox' => '2']);

        $this->assertNull(Sender::deliverFollowUp($prospect, $user));

        $log = ClientEmail::where('template', 'outreach-followup')->firstOrFail();
        $this->assertSame('2', $log->mailbox, 'box 1 has more quota, but the follow-up stays with the first sender');
        $this->assertSame('Мария', $log->data['sender']);
        Mail::assertSent(OutreachFollowUpMail::class, fn ($m) => $m->mailer === 'outreach_2' && $m->hasFrom('box2@send.test'));
        $this->assertNotNull($prospect->fresh()->followup_sent_at);
    }

    public function test_a_follow_up_waits_when_its_own_mailbox_is_paused_instead_of_switching(): void
    {
        $this->mailboxes([1 => [], 2 => []]);
        $prospect = $this->prospect(['status' => 'sent', 'sent_at' => now()->subDays(6), 'mailbox' => '2']);
        OutreachSetting::put('mailbox_state', ['2' => ['paused_until' => now()->addHours(5)->toIso8601String()]]);

        $error = Sender::deliverFollowUp($prospect, $this->user());

        $this->assertStringContainsString('от която е първото писмо', (string) $error);
        Mail::assertNothingSent();
    }

    public function test_the_signer_replaces_the_signature_and_the_headers_stay_the_same(): void
    {
        $this->mailboxes([1 => ['signer' => 'Мария Петрова', 'address' => 'maria@send.test']]);
        $prospect = $this->prospect();

        $this->assertNull($this->send($prospect));

        $this->assertSame('Мария Петрова', ClientEmail::firstOrFail()->data['sender']);
        Mail::assertSent(OutreachMail::class, function (OutreachMail $mail) use ($prospect) {
            $html = $mail->render();
            $this->assertStringContainsString('Мария Петрова', $html);
            $this->assertStringContainsString('/otpisvane/' . $prospect->id, $html);
            $this->assertStringContainsString('mailto:maria@send.test?subject=unsubscribe', $mail->headers()->text['List-Unsubscribe']);
            $this->assertSame('List-Unsubscribe=One-Click', $mail->headers()->text['List-Unsubscribe-Post']);

            return $mail->hasTo($prospect->email) && $mail->hasFrom('maria@send.test');
        });
        $this->assertSame('sent', $prospect->fresh()->status);
        $this->assertSame('1', $prospect->fresh()->mailbox);
    }

    // ---- общ лимит ----

    public function test_the_overall_cap_is_extra_and_defaults_to_twenty(): void
    {
        $this->mailboxes([1 => ['daily_max' => 100, 'start_date' => '2026-01-01'], 2 => ['daily_max' => 100, 'start_date' => '2026-01-01']]);
        config(['creatium.outreach.daily_limit' => 20]);

        $this->assertSame(20, Outreach::remainingToday(), 'two warmed up boxes could send 200, the cap holds it at 20');

        $user = $this->user();
        $this->actingAs($user)->put('/admin/outreach-autopilot', ['daily_new' => 30, 'daily_searches' => 6, 'daily_limit' => 120])->assertSessionHasNoErrors();
        $this->assertSame(120, Outreach::dailyLimit());
        $this->assertSame(120, Outreach::remainingToday());

        $this->actingAs($user)->put('/admin/outreach-autopilot', ['daily_new' => 30, 'daily_searches' => 6, 'daily_limit' => 501])->assertSessionHasErrors('daily_limit');
        $this->actingAs($user)->put('/admin/outreach-autopilot', ['daily_new' => 30, 'daily_searches' => 6, 'daily_limit' => ''])->assertSessionHasNoErrors();
        $this->assertSame(20, Outreach::dailyLimit(), 'empty goes back to the env default');
    }

    public function test_the_mailbox_quota_limits_what_can_be_sent(): void
    {
        $this->mailboxes([1 => ['daily_max' => 1]]);

        $this->assertNull($this->send($this->prospect()));
        $second = $this->prospect();
        $error = $this->send($second);

        $this->assertStringContainsString('квотата си', (string) $error);
        $this->assertSame('new', $second->fresh()->status);
        $this->assertSame(0, Outreach::remainingToday());
    }

    // ---- здраве ----

    public function test_failure_rate_over_three_percent_pauses_and_a_clean_mailbox_does_not(): void
    {
        $this->mailboxes([1 => ['daily_max' => 100, 'start_date' => '2026-01-01'], 2 => ['daily_max' => 100, 'start_date' => '2026-01-01']]);
        $prospect = $this->prospect();
        $row = fn (string $box, bool $ok) => ClientEmail::create(['data' => [], 'outreach_prospect_id' => $prospect->id, 'template' => 'outreach', 'to_email' => 'a@b.test', 'subject' => 'x',
            'sent_at' => $ok ? now()->subHours(5) : null, 'error' => $ok ? null : 'mailbox unavailable', 'mailbox' => $box]);

        foreach (range(1, 98) as $i) {
            $row('1', true);
        }
        $row('1', false);
        $row('1', false);
        $row('1', false);
        foreach (range(1, 99) as $i) {
            $row('2', true);
        }
        $row('2', false);

        // Кутия 2: 1 от 100 = 1%, здрава. Кутия 1: 3 от 101 = 2.97% е още под 3%, четвърти провал я минава.
        $this->assertFalse(Mailboxes::guard(Mailboxes::find('2')));
        $this->assertFalse(Mailboxes::guard(Mailboxes::find('1')));
        $row('1', false);
        $this->assertTrue(Mailboxes::guard(Mailboxes::find('1')));

        $until = Mailboxes::pausedUntil(Mailboxes::find('1'));
        $this->assertNotNull($until);
        $this->assertEqualsWithDelta(48 * 3600, $until->getTimestamp() - now()->getTimestamp(), 5);
        $this->assertNull(Mailboxes::pausedUntil(Mailboxes::find('2')));

        // Паузираната кутия не се избира.
        $this->assertSame('2', Mailboxes::pick($this->prospect())['mailbox']['id']);
        $this->assertSame(Mailboxes::remaining(Mailboxes::find('2')), Mailboxes::capacity(), 'a paused box adds nothing to the capacity');

        // След паузата старите провали не я спират втори път.
        Carbon::setTestNow(now()->addHours(49));
        $this->assertNull(Mailboxes::pausedUntil(Mailboxes::find('1')));
        $this->assertFalse(Mailboxes::guard(Mailboxes::find('1')));
    }

    public function test_five_failed_sends_in_a_row_pause_the_mailbox_and_the_error_has_no_password(): void
    {
        $this->mailboxes([1 => []]);
        config(['mail.mailers.outreach_1' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'username' => 'login1@send.test', 'password' => self::PASSWORD, 'timeout' => 1]]);
        Mail::swap(new \Illuminate\Mail\MailManager(app()));   // истински SMTP към затворен порт: провал без мрежа
        $user = $this->user();

        foreach (range(1, 5) as $i) {
            $error = $this->send($this->prospect(), $user->id);
            $this->assertStringContainsString('Писмото не беше изпратено', (string) $error);
        }

        $this->assertSame(5, ClientEmail::where('mailbox', '1')->whereNull('sent_at')->whereNotNull('error')->count());
        $this->assertNotNull(Mailboxes::pausedUntil(Mailboxes::find('1')));
        $this->assertStringContainsString('5 неуспешни', Mailboxes::state()['1']['paused_reason']);

        $page = $this->actingAs($user)->get('/admin/zdrave')->assertOk()->assertSee('box1@send.test')->assertSee('На пауза до');
        $this->assertStringNotContainsString(self::PASSWORD, $page->getContent());
    }

    // ---- пауза между писмата и опашка ----

    public function test_spacing_keeps_the_second_letter_as_approved_pending_and_the_tick_sends_it_later(): void
    {
        $this->mailboxes([1 => []], ['creatium.outreach.spacing_seconds' => 90]);
        $first = $this->prospect();
        $second = $this->prospect();

        $this->assertNull($this->send($first));
        $this->assertNull($this->send($second, $this->actor()->id));

        $second->refresh();
        $this->assertTrue(Sender::wasQueued($second));
        $this->assertSame('new', $second->status);
        $this->assertSame($this->actor()->id, $second->approved_by);
        $this->assertSame(1, ClientEmail::whereNotNull('sent_at')->count());
        $this->assertSame(0, OutreachProspect::awaitingApproval()->whereKey($second->id)->count(), 'a queued letter is not in "За одобрение"');
        $this->assertSame(1, Outreach::queuedCount());

        // Още е рано.
        $this->assertSame(['sent' => 0, 'waiting' => 1, 'returned' => 0], Sender::flushQueued());

        // Извън работното време нищо не излиза.
        Carbon::setTestNow(Carbon::parse('2026-12-09 22:00', 'Europe/Sofia'));
        $this->assertSame(['sent' => 0, 'waiting' => 0, 'returned' => 0], Sender::flushQueued());

        Carbon::setTestNow(Carbon::parse('2026-12-09 10:02', 'Europe/Sofia'));
        $this->assertSame(['sent' => 1, 'waiting' => 0, 'returned' => 0], Sender::flushQueued());
        $second->refresh();
        $this->assertSame('sent', $second->status);
        $this->assertSame('1', $second->mailbox);
        $this->assertNull($second->send_queued_at);
        $this->assertSame(0, Outreach::queuedCount());
    }

    public function test_a_queued_letter_still_obeys_the_channel_rules_when_it_is_finally_sent(): void
    {
        $this->mailboxes([1 => []], ['creatium.outreach.spacing_seconds' => 90]);
        $this->send($this->prospect());
        $second = $this->prospect();
        $this->send($second);
        $this->assertTrue(Sender::wasQueued($second->fresh()));

        OutreachSuppression::add($second->email, 'unsubscribed');
        Carbon::setTestNow(now()->addMinutes(3));

        $this->assertSame(['sent' => 0, 'waiting' => 0, 'returned' => 1], Sender::flushQueued());
        $second->refresh();
        $this->assertNull($second->send_queued_at);
        $this->assertSame('new', $second->status);
        $this->assertNotNull($second->send_queue_error);
        $this->assertSame(1, ClientEmail::whereNotNull('sent_at')->count());
    }

    public function test_bulk_approve_does_not_burst(): void
    {
        $this->mailboxes([1 => [], 2 => []], ['creatium.outreach.spacing_seconds' => 90]);
        $user = $this->user();
        $prospects = collect(range(1, 5))->map(fn () => $this->prospect());

        $response = $this->actingAs($user)->post('/admin/outreach-queue/approve-selected', ['ids' => $prospects->pluck('id')->all()]);

        $response->assertRedirect();
        // По едно писмо от всяка от двете кутии веднага, останалите на опашка.
        $this->assertSame(2, ClientEmail::whereNotNull('sent_at')->count());
        $this->assertSame(3, Outreach::queuedCount());
        $this->assertStringContainsString('На опашка: 3', (string) session('success'));

        Carbon::setTestNow(now()->addSeconds(100));
        $this->assertSame(2, Sender::flushQueued()['sent']);
        Carbon::setTestNow(now()->addSeconds(100));
        $this->assertSame(1, Sender::flushQueued()['sent']);
        $this->assertSame(5, ClientEmail::whereNotNull('sent_at')->count());
        $this->assertSame(0, Outreach::queuedCount());
        $this->assertSame(['1', '2'], ClientEmail::distinct()->orderBy('mailbox')->pluck('mailbox')->all());
    }

    // ---- старата единична поща ----

    public function test_the_single_legacy_mailer_works_exactly_as_before(): void
    {
        $this->legacy();
        $user = $this->user();

        $this->assertTrue(Mailboxes::legacy());
        $this->assertSame('0', Mailboxes::all()[0]['id']);
        $this->assertTrue(Outreach::configured());
        $this->assertSame(20, Outreach::remainingToday());

        $a = $this->prospect();
        $b = $this->prospect();
        $this->assertNull($this->send($a, $user->id));
        $this->assertNull($this->send($b, $user->id), 'no spacing for the legacy mailer: two in a row both go out');

        $this->assertFalse(Sender::wasQueued($b));
        $this->assertSame(2, ClientEmail::whereNotNull('sent_at')->count());
        Mail::assertSent(OutreachMail::class, fn ($m) => $m->mailer === 'outreach' && $m->hasFrom('info@creativemoa.site'));
        $this->assertSame('Борислав', ClientEmail::first()->data['sender'], 'the typed signature is kept');
        $this->assertSame(18, Outreach::remainingToday());

        config(['creatium.outreach.daily_limit' => 2]);
        $error = $this->send($this->prospect(), $user->id);
        $this->assertSame('Дневният лимит от 2 писма е достигнат. Продължете утре, за да не попаднем в спам.', $error);
    }

    public function test_without_any_setup_nothing_is_configured(): void
    {
        config(['creatium.outreach.from_address' => null, 'mail.mailers.outreach.host' => null]);

        $this->assertFalse(Outreach::configured());
        $this->assertStringContainsString('не е настроена', (string) $this->send($this->prospect()));
        Mail::assertNothingSent();
    }

    // ---- конфигурация от env ----

    public function test_the_mailers_and_the_mailbox_list_are_built_from_env(): void
    {
        $vars = [
            'OUTREACH_MAILBOXES' => '1, 2,x,2,3',
            'OUTREACH_MAIL_1_HOST' => 'smtp.gmail.com', 'OUTREACH_MAIL_1_PORT' => '587', 'OUTREACH_MAIL_1_USERNAME' => 'ime@send.test', 'OUTREACH_MAIL_1_PASSWORD' => 'pw1',
            'OUTREACH_MAIL_1_SIGNER' => 'Борислав', 'OUTREACH_MAIL_1_START_DATE' => '2026-12-01',
            'OUTREACH_MAIL_2_HOST' => 'smtp.zoho.eu', 'OUTREACH_MAIL_2_PORT' => '465', 'OUTREACH_MAIL_2_USERNAME' => 'two@send.test', 'OUTREACH_MAIL_2_PASSWORD' => 'pw2',
            'OUTREACH_MAIL_2_FROM_ADDRESS' => 'maria@send.test', 'OUTREACH_MAIL_2_FROM_NAME' => 'Мария', 'OUTREACH_MAIL_2_DAILY_MAX' => '60',
        ];
        foreach ($vars as $k => $v) {
            putenv("{$k}={$v}");
        }

        try {
            $mail = require config_path('mail.php');
            $creatium = require config_path('creatium.php');
        } finally {
            foreach (array_keys($vars) as $k) {
                putenv($k);
            }
        }

        $boxes = $creatium['outreach']['mailboxes'];
        $this->assertSame(['1', '2'], array_column($boxes, 'id'), 'box 3 has no address, "x" is not a number, 2 is not repeated');
        $this->assertSame(['outreach_1', 'outreach_2'], array_column($boxes, 'mailer'));
        $this->assertSame('ime@send.test', $boxes[0]['address'], 'the address falls back to the login');
        $this->assertSame(100, $boxes[0]['daily_max']);
        $this->assertSame('2026-12-01', $boxes[0]['start_date']);
        $this->assertSame('Борислав', $boxes[0]['signer']);
        $this->assertSame(['maria@send.test', 'Мария', 60], [$boxes[1]['address'], $boxes[1]['name'], $boxes[1]['daily_max']]);
        $this->assertStringNotContainsString('pw1', json_encode($creatium['outreach']), 'no password in the creatium config');

        $this->assertSame('smtp', $mail['mailers']['outreach_1']['scheme']);
        $this->assertSame('smtps', $mail['mailers']['outreach_2']['scheme']);
        $this->assertSame(465, $mail['mailers']['outreach_2']['port']);
        $this->assertSame('pw2', $mail['mailers']['outreach_2']['password']);
        $this->assertArrayHasKey('outreach', $mail['mailers'], 'the single legacy mailer stays defined');
        $this->assertArrayHasKey('smtp', $mail['mailers']);
    }

    // ---- екран и команда ----

    public function test_the_admin_shows_each_mailbox_without_any_secret(): void
    {
        $this->mailboxes([1 => ['start_date' => '2026-12-04', 'signer' => 'Владимир'], 2 => ['start_date' => '2026-12-20']]);
        OutreachSetting::put('mailbox_state', ['1' => ['last_error' => Mailboxes::scrub(Mailboxes::find('1'), 'auth failed ' . self::PASSWORD . ' for login1@send.test'), 'last_error_at' => now()->toIso8601String()]]);
        $user = $this->user();
        ClientEmail::create(['data' => [], 'outreach_prospect_id' => $this->prospect()->id, 'template' => 'outreach', 'to_email' => 'a@b.test', 'subject' => 'x', 'sent_at' => now(), 'mailbox' => '1']);

        foreach (['/admin/outreach-autopilot', '/admin/zdrave', '/admin/outreach-queue', '/admin/outreach', '/admin/dnes'] as $url) {
            $content = $this->actingAs($user)->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString(self::PASSWORD, $content, $url);
            $this->assertStringNotContainsString('smtp.example.test', $content, $url);
        }

        $this->actingAs($user)->get('/admin/outreach-autopilot')->assertOk()
            ->assertSee('box1@send.test')->assertSee('box2@send.test')->assertSee('подпис: Владимир')
            ->assertSee('<strong>1</strong> от 20', false)->assertSee('ден 6')->assertSee('започва на 20.12.2026')
            ->assertSee('auth failed ***');
        $this->actingAs($user)->get('/admin/zdrave')->assertOk()->assertSee('Кутия box1@send.test')->assertSee('Днес 1 от 20');
    }

    public function test_test_mail_can_use_a_mailbox_mailer(): void
    {
        $this->mailboxes([1 => ['address' => 'ime@send.test']]);

        $this->assertSame(0, Artisan::call('creatium:test-mail', ['to' => 'owner@example.test', '--mailer' => 'outreach_1']));
        Mail::assertSent(\App\Mail\MailTestMail::class, fn ($m) => $m->mailer === 'outreach_1' && collect($m->from)->contains('address', 'ime@send.test'));

        $this->assertSame(1, Artisan::call('creatium:test-mail', ['to' => 'owner@example.test', '--mailer' => 'outreach_9']));
    }

    public function test_the_queue_command_sends_pending_letters(): void
    {
        $this->mailboxes([1 => []], ['creatium.outreach.spacing_seconds' => 90]);
        $this->send($this->prospect());
        $this->send($this->prospect());
        Carbon::setTestNow(now()->addMinutes(3));

        $this->assertSame(0, Artisan::call('creatium:outreach-queue'));
        $this->assertSame(2, ClientEmail::whereNotNull('sent_at')->count());
    }
}
