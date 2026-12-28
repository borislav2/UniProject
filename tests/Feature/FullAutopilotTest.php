<?php

namespace Tests\Feature;

use App\Mail\OutreachFollowUpMail;
use App\Mail\OutreachMail;
use App\Models\ClientEmail;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\OutreachSetting;
use App\Models\OutreachSuppression;
use App\Models\Role;
use App\Models\User;
use App\Support\Outreach\AutoGuardrails;
use App\Support\Outreach\Drafts;
use App\Support\Outreach\FullAutopilot;
use App\Support\Outreach\LetterValidator;
use App\Support\Outreach\LetterWriter;
use App\Support\Outreach\Mailboxes;
use App\Support\Outreach\Sender;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Пълният автопилот: охранители, проверка на текста, писма от Claude с резервен шаблон, квоти, часове, спиране и напомняне. */
class FullAutopilotTest extends TestCase
{
    use RefreshDatabase;

    private const GOOD = "Разгледахме сайта на вашия бизнес и го проверихме по технически показатели, които влияят на това дали клиентите ви намират в Google и дали остават на страницата. Ето най-важното, което установихме при прегледа.\n"
        . "– Сайтът не е пригоден за телефон. Повечето клиенти ви търсят от телефона, а там текстът се показва смален и трудно се чете.\n"
        . "– Липсва описание в резултатите на Google. Google показва случаен откъс от страницата, който не дава на клиента причина да избере вас.\n"
        . "– Снимките нямат описания. Google не разбира какво показват и те не помагат при търсене.\n"
        . 'Резултатът е подробно описан на личната страница по-долу.';

    protected function setUp(): void
    {
        parent::setUp();
        // Сряда, 10:00 в София: работно време.
        Carbon::setTestNow(Carbon::parse('2026-12-09 10:00', 'Europe/Sofia'));
        Mail::fake();
        config([
            'creatium.outreach.from_address' => 'info@creativemoa.site', 'mail.mailers.outreach.host' => 'smtp.example.test',
            'creatium.outreach.daily_limit' => 50, 'creatium.outreach.full_autopilot.enabled' => true,
        ]);
        FullAutopilot::saveSettings(['enabled' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function prospect(array $values = []): OutreachProspect
    {
        static $n = 0;
        $n++;

        return OutreachProspect::create($values + [
            'email' => "info{$n}@biz{$n}.test", 'company' => "Biz {$n}", 'website' => "https://biz{$n}.test", 'email_status' => 'published', 'status' => 'new',
            'country' => 'bg', 'language' => 'bg', 'city' => 'София', 'industry' => 'dentist', 'score' => 70, 'site_checked_at' => now(),
            'draft_at' => now(), 'draft_subject' => 'Проверка на сайта ви', 'draft_observation' => self::GOOD, 'draft_source' => 'template',
        ]);
    }

    private function mailboxes(array $boxes, array $overrides = []): void
    {
        $list = [];
        foreach ($boxes as $n => $values) {
            $list[] = $values + ['id' => (string) $n, 'mailer' => "outreach_{$n}", 'address' => "box{$n}@send.test", 'name' => 'Creatium Lab', 'signer' => null, 'daily_max' => 30, 'start_date' => null];
            config(["mail.mailers.outreach_{$n}.host" => 'smtp.example.test']);
        }
        config(array_merge(['creatium.outreach.mailboxes' => $list, 'creatium.outreach.spacing_seconds' => 0], $overrides));
    }

    // ---- изключен ----

    public function test_it_is_off_by_default_and_sends_nothing(): void
    {
        OutreachSetting::query()->delete();
        $this->prospect();

        $this->assertFalse(FullAutopilot::active());
        $this->assertSame('off', FullAutopilot::tick()['status']);
        $this->assertSame(0, ClientEmail::count());
        Mail::assertNothingSent();
    }

    public function test_the_env_kill_switch_wins_over_the_saved_setting(): void
    {
        config(['creatium.outreach.full_autopilot.enabled' => false]);
        $this->prospect();

        $this->assertTrue(FullAutopilot::settings()['enabled']);
        $this->assertFalse(FullAutopilot::active());
        $this->assertSame('off', FullAutopilot::tick()['status']);
        Mail::assertNothingSent();

        // От екрана не може да се включи без ключа.
        $user = $this->panelUser();
        FullAutopilot::saveSettings(['enabled' => false]);
        $this->actingAs($user)->put(route('admin.outreach.autosend.settings'), ['enabled' => 1, 'min_score' => 50])->assertRedirect();
        $this->assertFalse(FullAutopilot::settings()['enabled']);
    }

    public function test_the_global_pause_of_the_autopilot_stops_it_too(): void
    {
        OutreachSetting::put('autopilot', ['paused' => true]);
        $this->prospect();

        $this->assertFalse(FullAutopilot::active());
        $this->assertSame('off', FullAutopilot::tick()['status']);
    }

    // ---- изпращане ----

    public function test_a_passing_draft_is_approved_and_sent_without_a_person(): void
    {
        $p = $this->prospect();

        $result = FullAutopilot::tick();

        $this->assertSame(1, $result['sent']);
        $p->refresh();
        $this->assertSame('sent', $p->status);
        $this->assertTrue($p->approved_auto);
        $this->assertNull($p->approved_by);
        $this->assertNull($p->draft_at);
        $log = ClientEmail::sole();
        $this->assertTrue($log->auto);
        $this->assertNull($log->user_id);
        $this->assertNotNull($log->sent_at);
        Mail::assertSent(OutreachMail::class, fn (OutreachMail $m) => $m->hasTo($p->email));
    }

    public function test_the_legacy_manual_path_is_untouched(): void
    {
        $user = $this->panelUser();
        $p = $this->prospect();

        $this->assertNull(Sender::deliver($p, 'Проверка на сайта ви', ['first_name' => null, 'observation' => self::GOOD, 'sender' => 'Борислав'], $user->id));

        $p->refresh();
        $this->assertFalse($p->approved_auto);
        $this->assertSame($user->id, $p->approved_by);
        $this->assertFalse(ClientEmail::sole()->auto);
    }

    /** @return array<string, array{0: array, 1: string}> */
    public static function rejections(): array
    {
        return [
            'low score' => [['score' => 30], 'score'],
            'risky email' => [['email_status' => 'risky'], 'email_status'],
            'guess email' => [['email_status' => 'guess'], 'cannot_email'],
            'partner agency' => [['industry' => 'agency'], 'partner'],
            'no draft' => [['draft_observation' => ''], 'no_draft'],
            'dash' => [['draft_observation' => self::GOOD . ' Това е добре – наистина.'], 'dash'],
            'colon' => [['draft_observation' => self::GOOD . ' Важното: прегледайте.'], 'colon'],
            'free consultation' => [['draft_observation' => self::GOOD . ' Предлагаме безплатна консултация.'], 'free_consultation'],
            'promise' => [['draft_observation' => self::GOOD . ' Гарантираме първо място в Google.'], 'promise'],
            'percent' => [['draft_observation' => self::GOOD . ' Ще расте с много.%'], 'promise'],
            'invented number' => [['draft_observation' => self::GOOD . ' Имаме 37 доволни клиенти.'], 'digits'],
            'price' => [['draft_observation' => self::GOOD . ' Цената е евро на месец.'], 'price'],
            'too short' => [['draft_observation' => 'Сайтът не е пригоден за телефон.'], 'words_short'],
            'too long' => [['draft_observation' => 'Дума ' . str_repeat('още дума ', 100)], 'words_long'],
            'subject too long' => [['draft_subject' => str_repeat('Дълга тема ', 8)], 'subject_long'],
            'subject colon' => [['draft_subject' => 'Сайтът ви: проверка'], 'colon'],
            'link in text' => [['draft_observation' => self::GOOD . ' Вижте https://example.com/x тук.'], 'link'],
            'unsubscribe words' => [['draft_observation' => self::GOOD . ' Можете да се отпишете.'], 'unsubscribe_text'],
        ];
    }

    #[DataProvider('rejections')]
    public function test_each_guardrail_rejects_with_its_reason_and_nothing_goes_out(array $values, string $code): void
    {
        $p = $this->prospect($values);

        $this->assertContains($code, AutoGuardrails::check($p));
        $result = FullAutopilot::tick();

        $this->assertSame(0, $result['sent']);
        $this->assertSame(1, $result['rejected']);
        $p->refresh();
        $this->assertSame('new', $p->status);
        $this->assertNotNull($p->auto_checked_at);
        $this->assertStringContainsString($code, (string) $p->auto_rejected);
        $this->assertNotNull($p->draft_at, 'it stays in „За одобрение“ for a person');
        $this->assertSame(0, ClientEmail::count());
        Mail::assertNothingSent();
        // Отхвърлена чернова не се проверява втори път сама.
        $this->assertSame(0, FullAutopilot::tick(force: true)['rejected']);
    }

    public function test_someone_already_talked_to_the_business_blocks_the_letter(): void
    {
        $this->prospect(['website' => 'https://same-biz.bg', 'email' => 'old@same-biz.bg', 'status' => 'sent', 'sent_at' => now()->subDays(3), 'draft_at' => null]);
        $p = $this->prospect(['website' => 'https://www.same-biz.bg/about', 'email' => 'hello@same-biz.bg']);

        $this->assertContains('talked', AutoGuardrails::check($p));
        FullAutopilot::tick();

        $this->assertSame(1, OutreachProspect::where('status', 'sent')->count());
        $this->assertStringContainsString('talked', (string) $p->fresh()->auto_rejected);
    }

    public function test_a_call_with_a_result_blocks_the_letter(): void
    {
        $p = $this->prospect(['website' => 'https://called-biz.test', 'phone' => '0888 111 222']);
        OutreachCall::create(['name' => 'Called', 'external_id' => 'x1', 'phone' => '0888 111 222', 'status' => 'no_answer', 'called_at' => now()->subDay()]);

        $this->assertContains('talked', AutoGuardrails::check($p));
    }

    public function test_risky_addresses_and_partners_can_be_allowed_by_setting(): void
    {
        FullAutopilot::saveSettings(['allow_risky' => true, 'allow_partners' => true]);
        $risky = $this->prospect(['email_status' => 'risky']);

        $this->assertSame([], AutoGuardrails::check($risky));
        $this->assertSame(1, FullAutopilot::tick()['sent']);
    }

    public function test_the_score_threshold_is_configurable(): void
    {
        $p = $this->prospect(['score' => 60]);
        FullAutopilot::saveSettings(['min_score' => 65]);
        $this->assertContains('score', AutoGuardrails::check($p));

        FullAutopilot::saveSettings(['min_score' => 55]);
        $this->assertSame([], AutoGuardrails::check($p));
    }

    // ---- проверка на текста ----

    public function test_the_validator_accepts_numbers_from_the_report_and_findings_only(): void
    {
        $p = $this->prospect(['site_report' => ['score' => 54, 'issues' => [['severity' => 'error', 'title' => 'x', 'detail' => 'y']]], 'findings' => [['title' => 'Сървърът отговаря бавно (2,4 s)', 'detail' => 'x', 'status' => 'warn']]]);
        $ctx = LetterValidator::context($p);

        $this->assertSame([], LetterValidator::check('Проверка на сайта ви', self::GOOD . ' Резултатът е 54 от 100 и сайтът отговаря за 2,4 секунди.', $ctx));
        $this->assertSame(['digits'], LetterValidator::check('Проверка на сайта ви', self::GOOD . ' Резултатът е 55 от 100.', $ctx));
    }

    public function test_the_validator_ignores_the_business_name_and_clock_times(): void
    {
        $this->assertSame([], LetterValidator::check('Проверка на Дентал 24', self::GOOD . ' Дентал 24 – Мария работи до 18:30.', ['names' => ['Дентал 24 – Мария', 'Дентал 24']]));
        $this->assertContains('colon', LetterValidator::check('Тема', self::GOOD . ' Има: двоеточие.', []));
    }

    public function test_the_validator_catches_english_promises_and_prices(): void
    {
        $body = 'We looked at your website and checked it against the technical points that decide whether customers find a business and whether they stay on the page. ' . str_repeat('This is a plain sentence about the website. ', 10);

        $this->assertSame([], LetterValidator::check('Findings for your website', $body));
        $this->assertContains('promise', LetterValidator::check('Findings', $body . ' We guarantee you will rank first.'));
        $this->assertContains('promise', LetterValidator::check('Findings', $body . ' This will double your leads.'));
        $this->assertContains('price', LetterValidator::check('Findings', $body . ' It costs £200 a month.'));
        $this->assertContains('free_consultation', LetterValidator::check('Findings', $body . ' Book a free consultation.'));
    }

    // ---- писма от Claude ----

    private function fakeWriter(?string $answer, bool $throw = false): void
    {
        $this->app->instance(LetterWriter::class, new class($answer, $throw) extends LetterWriter
        {
            public int $calls = 0;

            public function __construct(private ?string $answer, private bool $throw)
            {
            }

            protected function askClaude(string $system, string $prompt): ?string
            {
                $this->calls++;
                if ($this->throw) {
                    throw new \Anthropic\Core\Exceptions\APIConnectionException(new \Illuminate\Http\Request, new \RuntimeException('down'));
                }

                return $this->answer;
            }
        });
    }

    private function claudeOn(): void
    {
        config(['services.anthropic.key' => 'test-key']);
        FullAutopilot::saveSettings(['claude_letters' => true]);
    }

    private function draftable(): OutreachProspect
    {
        return $this->prospect(['draft_at' => null, 'draft_subject' => null, 'draft_observation' => null, 'draft_source' => null,
            'findings' => [['title' => 'Не е настроен за телефон', 'detail' => 'x', 'status' => 'fail'], ['title' => 'Няма описание за Google', 'detail' => 'x', 'status' => 'fail']]]);
    }

    public function test_a_valid_claude_letter_becomes_the_draft(): void
    {
        $this->claudeOn();
        $this->fakeWriter(json_encode(['subject' => 'Проверка на сайта ви', 'observation' => self::GOOD], JSON_UNESCAPED_UNICODE));
        $p = $this->draftable();

        $this->assertTrue(Drafts::prepare($p));

        $p->refresh();
        $this->assertSame('claude', $p->draft_source);
        $this->assertSame('Проверка на сайта ви', $p->draft_subject);
        $this->assertSame(self::GOOD, $p->draft_observation);
        $this->assertSame(1, LetterWriter::usage()['calls']);
    }

    public function test_it_falls_back_to_the_template_on_api_error_garbage_or_a_rule_violation(): void
    {
        $this->claudeOn();
        foreach ([[null, true], ['not json at all', false], [json_encode(['subject' => 'Тема', 'observation' => self::GOOD . ' Гарантираме първо място.'], JSON_UNESCAPED_UNICODE), false], [null, false]] as [$answer, $throw]) {
            $this->fakeWriter($answer, $throw);
            $p = $this->draftable();

            $this->assertTrue(Drafts::prepare($p));
            $p->refresh();
            $this->assertSame('template', $p->draft_source);
            // шаблонът от LetterVariants: тема до 60 знака и текст, който минава проверката
            $this->assertLessThanOrEqual(60, mb_strlen($p->draft_subject));
            $this->assertSame([], LetterValidator::check($p->draft_subject, $p->draft_observation, LetterValidator::context($p)));
        }
    }

    public function test_claude_is_not_called_without_a_key_setting_or_budget(): void
    {
        $this->fakeWriter(json_encode(['subject' => 'Тема', 'observation' => self::GOOD], JSON_UNESCAPED_UNICODE));
        $writer = app(LetterWriter::class);

        // нито ключ, нито настройка
        Drafts::prepare($this->draftable());
        $this->assertSame(0, $writer->calls);

        // ключ без настройка
        config(['services.anthropic.key' => 'test-key']);
        Drafts::prepare($this->draftable());
        $this->assertSame(0, $writer->calls);

        // ключ и настройка, но дневният лимит е изчерпан
        FullAutopilot::saveSettings(['claude_letters' => true]);
        config(['creatium.outreach.letters.max_per_day' => 1]);
        $a = $this->draftable();
        $b = $this->draftable();
        Drafts::prepare($a);
        Drafts::prepare($b);
        $this->assertSame(1, $writer->calls);
        $this->assertSame('claude', $a->fresh()->draft_source);
        $this->assertSame('template', $b->fresh()->draft_source);
    }

    public function test_the_prompt_only_carries_real_findings(): void
    {
        $p = $this->draftable();
        $facts = LetterWriter::facts($p);

        $this->assertCount(2, $facts);
        $this->assertStringContainsString('Не е настроен за телефон', implode(' ', $facts));
        $this->assertSame([], LetterWriter::facts($this->prospect(['findings' => null])));
    }

    public function test_the_template_letter_passes_the_guardrails_in_both_languages(): void
    {
        $bg = $this->prospect(['findings' => [['title' => 'Не е настроен за телефон', 'detail' => 'x', 'status' => 'fail'], ['title' => 'Няма описание за Google', 'detail' => 'x', 'status' => 'fail'], ['title' => 'Снимки без описание', 'detail' => 'x', 'status' => 'warn'], ['title' => 'Няма карта на сайта', 'detail' => 'x', 'status' => 'warn']]]);
        $en = $this->prospect(['country' => 'ie', 'language' => 'en', 'findings' => [['title' => 'Не е настроен за телефон', 'detail' => 'x', 'status' => 'fail'], ['title' => 'Няма описание за Google', 'detail' => 'x', 'status' => 'fail']]]);

        foreach ([$bg, $en] as $p) {
            $letter = LetterWriter::template($p);
            $p->forceFill(['draft_subject' => $letter['subject'], 'draft_observation' => $letter['observation']]);
            $this->assertSame([], LetterValidator::check($letter['subject'], $letter['observation'], LetterValidator::context($p)), $letter['observation']);
        }
        $this->assertSame(3, substr_count(LetterWriter::template($bg)['observation'], '– '), 'at most three findings');
    }

    // ---- квоти, часове, опашка ----

    public function test_it_respects_the_daily_cap_and_mailbox_quota(): void
    {
        config(['creatium.outreach.daily_limit' => 2]);
        $this->prospect();
        $this->prospect();
        $this->prospect();

        $this->assertSame(2, FullAutopilot::tick()['sent']);
        $this->assertSame(2, ClientEmail::whereNotNull('sent_at')->count());
        $this->assertSame(1, OutreachProspect::awaitingApproval()->count());

        // следваща стъпка: таванът е пълен
        $this->assertSame(0, FullAutopilot::tick(force: true)['sent']);
        $this->assertSame(1, OutreachProspect::awaitingApproval()->count());
    }

    public function test_a_small_mailbox_quota_limits_the_letters(): void
    {
        $this->mailboxes([1 => ['daily_max' => 2, 'start_date' => '2026-01-01']]);
        foreach (range(1, 4) as $i) {
            $this->prospect();
        }

        $this->assertSame(2, FullAutopilot::tick()['sent']);
    }

    public function test_it_only_works_in_working_hours_on_weekdays(): void
    {
        $this->prospect();

        Carbon::setTestNow(Carbon::parse('2026-12-09 21:00', 'Europe/Sofia'));
        $this->assertSame('hours', FullAutopilot::tick()['status']);

        Carbon::setTestNow(Carbon::parse('2026-12-09 07:30', 'Europe/Sofia'));
        $this->assertSame('hours', FullAutopilot::tick()['status']);

        Carbon::setTestNow(Carbon::parse('2026-12-12 11:00', 'Europe/Sofia')); // събота
        $this->assertSame('hours', FullAutopilot::tick()['status']);
        $this->assertSame(0, ClientEmail::count());

        FullAutopilot::saveSettings(['weekends' => true]);
        $this->assertSame(1, FullAutopilot::tick()['sent']);
    }

    public function test_the_spacing_between_letters_uses_the_queue_and_it_flushes_later(): void
    {
        $this->mailboxes([1 => ['start_date' => '2026-01-01']], ['creatium.outreach.spacing_seconds' => 90]);
        $a = $this->prospect();
        $b = $this->prospect();

        $result = FullAutopilot::tick();

        $this->assertSame(1, $result['sent']);
        $this->assertSame(1, $result['queued']);
        $queued = $b->fresh();
        $this->assertNotNull($queued->send_queued_at);
        $this->assertTrue($queued->approved_auto);
        $this->assertNull($queued->approved_by);
        $this->assertSame(1, FullAutopilot::today()['queued']);

        Carbon::setTestNow(now()->addSeconds(120));
        $this->assertSame(1, Sender::flushQueued()['sent']);
        $this->assertTrue(ClientEmail::where('outreach_prospect_id', $b->id)->sole()->auto);
        $this->assertSame('sent', $b->fresh()->status);
    }

    public function test_a_queued_auto_letter_waits_over_the_weekend_instead_of_going_out(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 19:00', 'Europe/Sofia')); // петък
        $this->mailboxes([1 => ['start_date' => '2026-01-01']], ['creatium.outreach.spacing_seconds' => 90]);
        $this->prospect();
        $b = $this->prospect();
        FullAutopilot::tick();
        $this->assertNotNull($b->fresh()->send_queued_at);

        // Sender::flushQueued работи в часовете, но автоматичното писмо чака делничен ден.
        Carbon::setTestNow(Carbon::parse('2026-12-12 11:00', 'Europe/Sofia'));
        $this->assertSame(0, Sender::flushQueued(max: 5)['sent']);
        $this->assertNotNull($b->fresh()->send_queued_at);
    }

    // ---- автоматично спиране ----

    public function test_it_stops_when_a_mailbox_was_paused_today(): void
    {
        $this->mailboxes([1 => ['start_date' => '2026-01-01'], 2 => ['start_date' => '2026-01-01']]);
        OutreachSetting::put('mailbox_state', ['2' => ['paused_until' => now()->addHours(48)->toIso8601String(), 'counted_from' => now()->subHour()->toIso8601String(), 'paused_reason' => 'x']]);
        $p = $this->prospect();

        $result = FullAutopilot::tick();

        $this->assertSame('stopped', $result['status']);
        $this->assertStringContainsString('box2@send.test', $result['reason']);
        $this->assertNotNull(FullAutopilot::stopped());
        $this->assertFalse(FullAutopilot::active());
        $this->assertSame(0, ClientEmail::count());
        $this->assertNotNull($p->fresh()->draft_at);

        // и след това нищо не излиза, докато човек не го включи
        $this->assertSame('off', FullAutopilot::tick(force: true)['status']);
        $this->assertSame('error', Sender::sendAuto($p, 'Тема', ['first_name' => null, 'observation' => self::GOOD, 'sender' => 'X'])['status']);
        $this->assertSame(0, ClientEmail::whereNotNull('sent_at')->count());
    }

    public function test_it_stops_when_the_unsubscribe_rate_of_auto_letters_is_over_two_percent(): void
    {
        foreach (range(1, 40) as $i) {
            $this->prospect(['status' => 'sent', 'approved_auto' => true, 'sent_at' => now()->subDays(2), 'draft_at' => null, 'unsubscribed_at' => $i <= 2 ? now()->subDay() : null]);
        }
        $this->prospect();

        $result = FullAutopilot::tick();

        $this->assertSame('stopped', $result['status']);
        $this->assertStringContainsString('2 от 40', $result['reason']);
        $this->assertSame(0, ClientEmail::count());
    }

    public function test_a_small_sample_or_exactly_two_percent_does_not_stop_it(): void
    {
        foreach (range(1, 10) as $i) {
            $this->prospect(['status' => 'sent', 'approved_auto' => true, 'sent_at' => now()->subDays(2), 'draft_at' => null, 'unsubscribed_at' => $i <= 3 ? now() : null]);
        }
        $this->assertNull(FullAutopilot::stopReason(), 'under 30 letters is no sample');

        foreach (range(1, 40) as $i) {
            $this->prospect(['status' => 'sent', 'approved_auto' => true, 'sent_at' => now()->subDays(2), 'draft_at' => null]);
        }
        OutreachProspect::where('approved_auto', true)->whereNotNull('unsubscribed_at')->update(['unsubscribed_at' => null]);
        OutreachProspect::where('approved_auto', true)->orderBy('id')->first()->forceFill(['unsubscribed_at' => now()])->save();
        $this->assertNull(FullAutopilot::stopReason(), '1 of 50 is exactly 2%, not over');

        OutreachProspect::where('approved_auto', true)->orderByDesc('id')->first()->forceFill(['unsubscribed_at' => now()])->save();
        $this->assertStringContainsString('2 от 50', (string) FullAutopilot::stopReason());
    }

    public function test_a_spam_complaint_or_smtp_spam_refusal_stops_it(): void
    {
        OutreachSuppression::create(['email' => 'angry@biz.test', 'reason' => 'spam complaint']);
        $this->assertNotNull(FullAutopilot::stopReason());

        OutreachSuppression::query()->delete();
        $this->assertNull(FullAutopilot::stopReason());
        ClientEmail::create(['outreach_prospect_id' => $this->prospect()->id, 'template' => 'outreach', 'to_email' => 'a@b.test', 'subject' => 'x', 'data' => [], 'auto' => true, 'error' => '554 5.7.1 Message rejected as spam']);
        $this->assertStringContainsString('спам', (string) FullAutopilot::stopReason());
    }

    public function test_stopping_returns_queued_auto_letters_to_the_approval_list_and_resume_clears_the_stop(): void
    {
        $this->mailboxes([1 => ['start_date' => '2026-01-01']], ['creatium.outreach.spacing_seconds' => 90]);
        $this->prospect();
        $b = $this->prospect();
        FullAutopilot::tick();
        $this->assertNotNull($b->fresh()->send_queued_at);

        FullAutopilot::stop('Спряно ръчно.', manual: true);

        $b->refresh();
        $this->assertNull($b->send_queued_at);
        $this->assertFalse($b->approved_auto);
        $this->assertNotNull($b->draft_at);
        $this->assertFalse(FullAutopilot::settings()['enabled'], 'a manual stop also switches the setting off');

        FullAutopilot::resume();
        $this->assertNull(FullAutopilot::stopped());
    }

    public function test_after_resume_only_new_events_count(): void
    {
        OutreachSuppression::create(['email' => 'angry@biz.test', 'reason' => 'spam complaint']);
        $this->assertNotNull(FullAutopilot::stopReason());

        FullAutopilot::stop('x');
        Carbon::setTestNow(now()->addMinute());
        FullAutopilot::resume();
        Carbon::setTestNow(now()->addMinute());

        $this->assertNull(FullAutopilot::stopReason());
    }

    // ---- напомняне ----

    private function sentByAuto(array $values = []): OutreachProspect
    {
        $p = $this->prospect($values + ['status' => 'sent', 'approved_auto' => true, 'sent_at' => now()->subDays(6), 'draft_at' => null, 'mailbox' => '0', 'findings' => [['title' => 'Не е настроен за телефон', 'detail' => 'x', 'status' => 'fail']]]);
        ClientEmail::create(['outreach_prospect_id' => $p->id, 'template' => 'outreach', 'to_email' => $p->email, 'subject' => 'Проверка на сайта ви', 'data' => [], 'sent_at' => $p->sent_at, 'auto' => true, 'mailbox' => '0']);

        return $p;
    }

    public function test_the_follow_up_goes_out_automatically_for_auto_letters_without_a_reply(): void
    {
        $p = $this->sentByAuto();

        $result = FullAutopilot::tick();

        $this->assertSame(1, $result['followups']);
        $this->assertNotNull($p->fresh()->followup_sent_at);
        $row = ClientEmail::where('template', 'outreach-followup')->sole();
        $this->assertTrue($row->auto);
        $this->assertNull($row->user_id);
        Mail::assertSent(OutreachFollowUpMail::class);
    }

    public function test_the_follow_up_is_not_sent_after_a_reply_or_for_human_letters_or_when_off(): void
    {
        $replied = $this->sentByAuto(['replied_at' => now()->subDay(), 'reply_kind' => 'question']);
        $kind = $this->sentByAuto(['reply_kind' => 'out_of_office', 'replied_at' => now()->subDay(), 'followup_not_before' => now()->addDays(6)]); // „Отсъствам“ отлага, не спира
        $human = $this->sentByAuto(['approved_auto' => false]);
        $later = $this->sentByAuto(['followup_not_before' => now()->addDays(3)]);

        $this->assertSame(0, FullAutopilot::tick()['followups']);
        Mail::assertNothingSent();
        $this->assertNull($replied->fresh()->followup_sent_at);
        $this->assertNull($kind->fresh()->followup_sent_at);
        $this->assertNull($human->fresh()->followup_sent_at);
        $this->assertNull($later->fresh()->followup_sent_at);

        $ok = $this->sentByAuto();
        FullAutopilot::saveSettings(['enabled' => false]);
        $this->assertSame('off', FullAutopilot::tick(force: true)['status']);
        $this->assertNull($ok->fresh()->followup_sent_at);
    }

    public function test_the_follow_up_is_not_sent_when_the_status_is_replied_or_someone_talked_to_them(): void
    {
        $a = $this->sentByAuto(['status' => 'replied']);
        $b = $this->sentByAuto(['website' => 'https://phoned.test', 'phone' => '0877 000 111']);
        OutreachCall::create(['name' => 'Phoned', 'external_id' => 'p1', 'phone' => '0877 000 111', 'status' => 'interested', 'called_at' => now()]);

        $this->assertSame(0, FullAutopilot::tick()['followups']);
        $this->assertNull($a->fresh()->followup_sent_at);
        $this->assertNull($b->fresh()->followup_sent_at);
    }

    // ---- екран, преглед ----

    private function panelUser(): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => 'Владимир Петров', 'profile' => 'sales']);
        $user->roles()->attach(Role::where('slug', 'project-manager')->value('id'));

        return $user;
    }

    public function test_the_screen_shows_today_the_last_letters_and_the_stop_button(): void
    {
        $user = $this->panelUser();
        $p = $this->prospect();
        $this->prospect(['score' => 10]);
        FullAutopilot::tick();

        $this->actingAs($user)->get(route('admin.outreach.autopilot'))
            ->assertOk()->assertSee('Пълен автопилот')->assertSee('Последни автоматични писма')->assertSee('Спри всичко')->assertSee('Оценката е под прага')->assertSee($p->company);

        $this->actingAs($user)->post(route('admin.outreach.autosend.stop'))->assertRedirect();
        $this->assertNotNull(FullAutopilot::stopped());
        $this->actingAs($user)->get(route('admin.outreach.autopilot'))->assertOk()->assertSee('Включи отново');
        $this->actingAs($user)->post(route('admin.outreach.autosend.resume'))->assertRedirect();
        $this->assertNull(FullAutopilot::stopped());
    }

    public function test_the_approval_list_still_works_and_shows_why_a_draft_was_not_sent(): void
    {
        $user = $this->panelUser();
        $this->prospect(['score' => 10]);
        FullAutopilot::tick();

        $this->actingAs($user)->get(route('admin.outreach.queue'))->assertOk()->assertSee('Не е пуснато автоматично');
    }

    public function test_the_settings_form_saves(): void
    {
        $user = $this->panelUser();

        $this->actingAs($user)->put(route('admin.outreach.autosend.settings'), ['enabled' => 1, 'claude_letters' => 1, 'min_score' => 61, 'weekends' => 1])->assertRedirect();

        $s = FullAutopilot::settings();
        $this->assertSame([true, true, 61, false, false, true], [$s['enabled'], $s['claude_letters'], $s['min_score'], $s['allow_risky'], $s['allow_partners'], $s['weekends']]);
    }

    public function test_the_daily_digest_has_counts_and_sample_subjects_and_is_sent_once_after_2005(): void
    {
        config(['services.telegram.bot_token' => 't', 'services.telegram.chat_id' => '1']);
        $this->prospect(['draft_subject' => 'Проверка на сайта на Алфа']);
        FullAutopilot::tick();

        $text = FullAutopilot::digestText();
        $this->assertStringContainsString('Изпратени сами: 1', $text);
        $this->assertStringContainsString('Проверка на сайта на Алфа', $text);

        $this->assertFalse(FullAutopilot::digestDue(), '10:00 is before 20:05');
        Carbon::setTestNow(Carbon::parse('2026-12-09 20:06', 'Europe/Sofia'));
        $this->assertTrue(FullAutopilot::digestDue());
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['ok' => true])]);
        $this->assertTrue(FullAutopilot::sendDigest());
        $this->assertFalse(FullAutopilot::digestDue());
        $this->assertFalse(FullAutopilot::sendDigest());
    }

    public function test_the_command_runs_one_step_and_is_quiet_when_off(): void
    {
        $this->prospect();
        $this->artisan('creatium:autosend')->assertSuccessful();
        $this->assertSame(1, ClientEmail::whereNotNull('sent_at')->count());

        FullAutopilot::saveSettings(['enabled' => false]);
        $this->artisan('creatium:autosend')->assertSuccessful()->expectsOutputToContain('изключен');
    }
}
