<?php

namespace Tests\Feature;

use App\Mail\OutreachReplyMail;
use App\Models\ClientEmail;
use App\Models\OutreachProspect;
use App\Models\OutreachSuppression;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use App\Support\Outreach\Drafts;
use App\Support\Outreach\FullAutopilot;
use App\Support\Outreach\Replies\InboxFactory;
use App\Support\Outreach\Replies\ReplyAgent;
use App\Support\Outreach\Replies\ReplyClassifier;
use App\Support\Outreach\ReplyReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

require_once __DIR__ . '/OutreachRepliesTest.php';

/** Крео води разговора сам и вика човек при продажба или съмнение. */
class ReplyAgentTest extends TestCase
{
    use RefreshDatabase;

    private const ANSWER = 'Благодарим за въпроса. Номерът на сайта се прави на връзка за обаждане и това е дребна промяна в кода. Който поддържа сайта ви, ще я направи бързо.';

    private FakeInbox $inbox;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config([
            'creatium.outreach.replies.enabled' => true, 'creatium.outreach.full_autopilot.enabled' => true, 'services.anthropic.key' => 'test-key',
            'creatium.outreach.mailboxes' => [['id' => '1', 'mailer' => 'outreach_1', 'address' => 'hello@send.test', 'name' => 'Creatium Lab', 'signer' => null, 'daily_max' => 30, 'start_date' => null]],
            'mail.mailers.outreach_1' => ['transport' => 'smtp', 'host' => 'smtp.send.test'],
            'mail.outreach_imap' => ['1' => ['host' => 'imap.send.test', 'port' => 993, 'encryption' => 'ssl', 'username' => 'hello@send.test', 'password' => 'secret-pass']],
        ]);
        FullAutopilot::saveSettings(['kreo_replies' => true]);
        $factory = new FakeInboxFactory;
        $this->inbox = $factory->inboxes['imap.send.test'] = new FakeInbox;
        $this->app->instance(InboxFactory::class, $factory);
    }

    private function prospect(array $values = []): OutreachProspect
    {
        return OutreachProspect::create($values + [
            'email' => 'ivan@salon-ivan.bg', 'company' => 'Салон Иван', 'website' => 'https://salon-ivan.bg', 'email_status' => 'verified',
            'status' => 'sent', 'sent_at' => now()->subDays(2), 'mailbox' => '1', 'findings' => [['title' => 'Няма телефон за обаждане', 'detail' => 'x', 'status' => 'fail']],
        ]);
    }

    private function panelUser(): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => 'Владимир Петров', 'profile' => 'sales']);
        $user->roles()->attach(Role::where('slug', 'project-manager')->value('id'));

        return $user;
    }

    private function read(string $kind, ?array $answer): object
    {
        $agent = new class($answer) extends ReplyAgent
        {
            public int $calls = 0;

            public string $prompt = '';

            public function __construct(private ?array $answer) {}

            protected function askClaude(string $system, string $prompt): ?string
            {
                $this->calls++;
                $this->prompt = $prompt;

                return $this->answer === null ? null : json_encode($this->answer, JSON_UNESCAPED_UNICODE);
            }
        };
        $classifier = new class($kind) extends ReplyClassifier
        {
            public function __construct(private string $kind) {}

            protected function askClaude(string $system, string $prompt): ?string
            {
                return json_encode(['kind' => $this->kind]);
            }
        };
        (new ReplyReader($classifier, $agent))->run();

        return $agent;
    }

    public function test_a_question_is_answered_in_the_thread_without_calling_a_person(): void
    {
        $p = $this->prospect();
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re: Бележки за сайта', 'Как се оправя това с телефона?');
        $agent = $this->read('question', ['action' => 'reply', 'sale' => false, 'reply' => self::ANSWER]);

        $this->assertStringContainsString('Как се оправя това', $agent->prompt);
        Mail::assertSent(OutreachReplyMail::class, function (OutreachReplyMail $mail) use ($p) {
            $content = $mail->content();
            foreach ([$mail->render(), view($content->text, $content->with)->render()] as $body) {
                $this->assertStringContainsString('Номерът на сайта', $body);
                $this->assertStringContainsString('Крео, дигиталният асистент', $body);
                $this->assertStringContainsString('да говорите с човек', $body);
                $this->assertStringContainsString('/otpisvane/' . $p->id, $body);
            }
            $this->assertSame(['m1@x.test'], $mail->headers()->references);
            $this->assertSame('<m1@x.test>', $mail->headers()->text['In-Reply-To']);
            $this->assertArrayHasKey('List-Unsubscribe', $mail->headers()->text);

            return $mail->hasTo('ivan@salon-ivan.bg') && $mail->mailSubject === 'Re: Бележки за сайта';
        });
        $this->assertSame(0, Project::count());
        $this->assertDatabaseHas('client_emails', ['template' => ReplyAgent::TEMPLATE, 'outreach_prospect_id' => $p->id, 'auto' => true]);
        $this->assertSame('replied', $p->fresh()->status);

        // Същото писмо, прочетено пак след прекъсване, не получава втори отговор и не вика човек.
        $this->inbox->seen = [];
        \App\Models\OutreachSetting::put('reply_state', []);
        $this->assertSame(0, $this->read('question', ['action' => 'reply', 'sale' => false, 'reply' => self::ANSWER])->calls);
        Mail::assertSentCount(1);
        $this->assertSame(0, Project::count());
    }

    public function test_a_sale_is_answered_and_handed_to_a_person_who_then_leads(): void
    {
        $p = $this->prospect();
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re: Сайта', 'Колко ще ми струва да го направите вие?');
        $this->read('question', ['action' => 'reply', 'sale' => true, 'reply' => 'Благодарим ви за интереса. Колега от екипа ще се свърже с вас, за да уточните какво ви трябва.']);

        $lead = Project::firstOrFail();
        $this->assertSame('interested', $p->fresh()->reply_kind);
        $this->assertStringContainsString('Крео вече отговори', $lead->next_action);
        $this->assertStringContainsString('Колега от екипа ще се свърже', $lead->notes()->pluck('body')->implode("\n"));

        // След предаването Крео мълчи.
        $this->inbox->add(2, 'ivan@salon-ivan.bg', 'Re: Сайта', 'А кога можете?');
        $this->assertSame(0, $this->read('question', ['action' => 'reply', 'sale' => false, 'reply' => self::ANSWER])->calls);
        Mail::assertSentCount(1);
    }

    public function test_doubt_a_refusal_or_a_bad_answer_goes_to_a_person_and_nothing_is_sent(): void
    {
        $bad = [
            ['action' => 'escalate', 'sale' => false, 'reply' => ''],
            null,
            ['action' => 'reply', 'sale' => false, 'reply' => self::ANSWER . ' Имаме 98765 доволни клиенти.'],
            ['action' => 'reply', 'sale' => false, 'reply' => self::ANSWER . ' Гарантираме ви първо място.'],
            ['action' => 'reply', 'sale' => false, 'reply' => self::ANSWER . ' Ще ви дадем отстъпка.'],
            ['action' => 'reply', 'sale' => false, 'reply' => self::ANSWER . ' Вижте https://evil.example/x за повече.'],
            ['action' => 'reply', 'sale' => false, 'reply' => self::ANSWER . ' Аз съм човек от екипа.'],
        ];
        foreach ($bad as $i => $answer) {
            $this->prospect(['email' => "a$i@firma$i.test", 'website' => "https://firma$i.test", 'company' => "Фирма $i"]);
            $this->inbox->add($i + 1, "a$i@firma$i.test", 'Re', 'Как става това?');
            $this->read('question', $answer);
            $this->assertSame($i + 1, Project::count(), "случай $i");
        }
        Mail::assertNothingSent();
    }

    public function test_it_is_silent_when_off_when_stopped_after_unsubscribe_and_over_the_limit(): void
    {
        $answer = ['action' => 'reply', 'sale' => false, 'reply' => self::ANSWER];
        $p = $this->prospect();
        for ($i = 0; $i < 4; $i++) {
            ClientEmail::create(['outreach_prospect_id' => $p->id, 'template' => ReplyAgent::TEMPLATE, 'to_email' => $p->email, 'subject' => 'Re', 'data' => ['reply_to' => "x$i"], 'sent_at' => now()]);
        }
        $this->inbox->add(1, 'ivan@salon-ivan.bg', 'Re', 'Как става?');
        $this->assertSame(0, $this->read('question', $answer)->calls);

        $this->prospect(['email' => 'b@b.test', 'website' => 'https://b.test']);
        OutreachSuppression::add('b@b.test', 'Отписан');
        $this->inbox->add(2, 'b@b.test', 'Re', 'Как става?');
        $this->assertSame(0, $this->read('question', $answer)->calls);

        $this->prospect(['email' => 'c@c.test', 'website' => 'https://c.test']);
        $this->inbox->add(3, 'c@c.test', 'Re', 'Моля, не ми пишете повече?');
        $this->assertSame(0, $this->read('question', $answer)->calls);

        $this->get('/poveritelnost')->assertOk()->assertSee('дигиталния ни асистент');
        $this->get('/en/privacy')->assertOk()->assertSee('our digital assistant');
        FullAutopilot::stop('тест', manual: true);
        $this->get('/poveritelnost')->assertDontSee('дигиталния ни асистент');
        $this->assertFalse(ReplyAgent::enabled());
        FullAutopilot::resume();
        FullAutopilot::saveSettings(['kreo_replies' => true]);
        $this->assertTrue(ReplyAgent::enabled());
        config(['creatium.outreach.full_autopilot.enabled' => false]);
        $this->assertFalse(ReplyAgent::enabled());
        config(['creatium.outreach.full_autopilot.enabled' => true, 'services.anthropic.key' => null]);
        $this->assertFalse(ReplyAgent::enabled());
        Mail::assertNothingSent();
    }

    public function test_the_switch_is_on_the_autopilot_screen_and_needs_a_key(): void
    {
        $user = $this->panelUser();
        FullAutopilot::saveSettings(['kreo_replies' => false]);
        $this->actingAs($user)->get(route('admin.outreach.autopilot'))->assertOk()->assertSee('Крео отговаря сам на имейлите');
        $this->actingAs($user)->put(route('admin.outreach.autosend.settings'), ['min_score' => 50, 'kreo_replies' => 1])->assertRedirect();
        $this->assertTrue(FullAutopilot::settings()['kreo_replies']);
        config(['services.anthropic.key' => null]);
        $this->actingAs($user)->put(route('admin.outreach.autosend.settings'), ['min_score' => 50, 'kreo_replies' => 1]);
        $this->assertFalse(FullAutopilot::settings()['kreo_replies']);
    }

    public function test_a_bulgarian_agency_gets_a_friendly_letter_without_an_offer(): void
    {
        config(['creatium.outreach.report.enabled' => false]);
        $p = $this->prospect(['email' => 'hi@agency.test', 'website' => 'https://agency.test', 'company' => 'Агенция', 'industry' => 'web_agency', 'status' => 'new', 'sent_at' => null]);
        $this->assertTrue($p->isPartner());
        $this->assertTrue(Drafts::prepare($p));
        $p->refresh();
        $mail = new \App\Mail\OutreachMail($p, ['observation' => $p->draft_observation, 'sender' => 'Борислав'], $p->draft_subject);
        $html = $mail->render();
        $this->assertStringContainsString('Пишем ви като колеги', $html);
        $this->assertStringContainsString(config('outreach_letters.peer.pass'), $html);
        $this->assertStringNotContainsString('дори да не работим заедно', $html);
        $this->assertSame([], PlainCopyTest::offences(PlainCopyTest::visibleText($html)));
    }

    public function test_the_mission_is_on_the_about_page_in_both_languages(): void
    {
        config(['creatium.design' => 'g']);
        $this->get('/za-nas')->assertOk()->assertSee('град Левски')->assertSee('студенти');
        $this->get('/en/about')->assertOk()->assertSee('Levski')->assertSee('students');
    }
}
