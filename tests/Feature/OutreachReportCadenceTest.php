<?php

namespace Tests\Feature;

use App\Mail\OutreachMail;
use App\Mail\SiteCheckOfferOrderedMail;
use App\Models\ClientEmail;
use App\Models\LinkedinProspect;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\OutreachSearch;
use App\Models\OutreachSetting;
use App\Models\OutreachSuppression;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\Admin\TodayBlocks;
use App\Support\Outreach\Autopilot;
use App\Support\Outreach\Cadence;
use App\Support\Outreach\Drafts;
use App\Support\Outreach\Sender;
use App\Support\Outreach\SiteReports;
use App\Support\SiteCheck\SiteAudit;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** ADMIN-PLAN 1.1 (личен доклад за сайта на потенциалния клиент) и 1.5 (каденция вместо две писма). */
class OutreachReportCadenceTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

    private int $audits = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'creatium.design' => 'current',
            'creatium.outreach.report.enabled' => true,
            'creatium.notify_email' => 'team@creatium.test',
            'creatium.outreach.from_address' => 'info@creativemoa.site',
            'creatium.outreach.daily_limit' => 50,
            'mail.mailers.outreach.host' => 'smtp.example.test',
            'services.telegram.bot_token' => 'TEST', 'services.telegram.chat_id' => '42',
        ]);
        Carbon::setTestNow(Carbon::parse('2026-12-07 11:00', 'Europe/Sofia'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function auditReport(array $extra = []): array
    {
        return $extra + [
            'reachable' => true, 'url' => 'https://lozata.bg', 'domain' => 'lozata.bg', 'score' => 58, 'home_score' => 58, 'crawl' => null, 'pagespeed' => null,
            'issues' => [
                ['key' => 'no_title', 'severity' => 'error', 'count' => 3, 'examples' => []],
                ['key' => 'no_description', 'severity' => 'error', 'count' => 2, 'examples' => []],
                ['key' => 'broken_pages', 'severity' => 'warning', 'count' => 1, 'examples' => []],
                ['key' => 'no_llms_txt', 'severity' => 'notice', 'count' => 1, 'examples' => []],
            ],
            'checks' => [
                ['key' => 'https', 'status' => 'ok', 'title' => 'Сайтът е защитен с HTTPS', 'detail' => ''],
                ['key' => 'mobile', 'status' => 'ok', 'title' => 'Сайтът е пригоден за телефон', 'detail' => ''],
                ['key' => 'title', 'status' => 'fail', 'title' => 'Няма заглавие за Google', 'detail' => 'x'],
            ],
        ];
    }

    private function fakeAudit(?array $report = null): void
    {
        $audit = \Mockery::mock(SiteAudit::class);
        $audit->shouldReceive('run')->andReturnUsing(function () use ($report) {
            $this->audits++;

            return $report ?? $this->auditReport();
        });
        $this->app->instance(SiteAudit::class, $audit);
    }

    private function prospect(array $values = []): OutreachProspect
    {
        static $n = 0;
        $n++;

        return OutreachProspect::create($values + [
            'email' => "info{$n}@lozata{$n}.bg", 'company' => "Лозата {$n}", 'website' => "https://lozata{$n}.bg", 'email_status' => 'published', 'status' => 'new',
            'country' => 'bg', 'language' => 'bg', 'city' => 'София', 'industry' => 'restaurant', 'phone' => '0888 ' . str_pad((string) (100000 + $n), 6, '0', STR_PAD_LEFT),
        ]);
    }

    private function user(string $name = 'Владимир Петров', string $profile = 'sales'): User
    {
        if (! Role::exists()) {
            $this->seed(RoleSeeder::class);
        }
        $user = User::factory()->create(['name' => $name, 'profile' => $profile]);
        $user->roles()->attach(Role::where('slug', 'project-manager')->value('id'));

        return $user;
    }

    private function withReport(array $values = []): OutreachProspect
    {
        $p = $this->prospect($values + ['status' => 'sent', 'sent_at' => now()->subHours(3)]);
        $this->fakeAudit();
        $p->forceFill(['status' => 'new', 'sent_at' => null])->save();
        $this->assertTrue(SiteReports::generate($p));
        $p->forceFill(['status' => 'sent', 'sent_at' => now()->subHours(3)])->save();

        return $p->fresh();
    }

    // ---- 1.1 Докладът ----

    public function test_a_report_is_stored_once_per_thirty_days(): void
    {
        $this->fakeAudit();
        $p = $this->prospect();

        $this->assertTrue(SiteReports::generate($p));
        $this->assertSame(58, $p->fresh()->site_report['score']);
        $this->assertNotNull($p->fresh()->site_report_at);
        $this->assertSame(1, $this->audits);

        // Втори път в рамките на 30 дни не пуска нова проверка.
        $this->assertFalse(SiteReports::generate($p->fresh()));
        $this->assertSame(1, $this->audits);

        Carbon::setTestNow(now()->addDays(31));
        $this->assertTrue(SiteReports::generate($p->fresh()));
        $this->assertSame(2, $this->audits);
    }

    public function test_no_report_without_a_site_or_when_the_business_cannot_be_emailed(): void
    {
        $this->fakeAudit();
        $noSite = $this->prospect(['website' => null]);
        $dutch = $this->prospect(['country' => 'nl', 'language' => 'en']);
        $unsub = $this->prospect();
        OutreachSuppression::add($unsub->email, 'unsubscribed');
        $guess = $this->prospect(['email_status' => 'guess']);
        $sent = $this->prospect(['status' => 'sent', 'sent_at' => now()->subDay()]);

        foreach ([$noSite, $dutch, $unsub, $guess, $sent] as $p) {
            $this->assertFalse(SiteReports::generate($p->fresh()));
        }
        $this->assertSame(0, $this->audits);
        $this->assertNull($noSite->fresh()->site_report_at);
    }

    public function test_a_failed_check_is_logged_as_an_attempt_and_retried_after_a_day(): void
    {
        $audit = \Mockery::mock(SiteAudit::class);
        $audit->shouldReceive('run')->andReturn(['reachable' => false, 'domain' => 'x.bg']);
        $this->app->instance(SiteAudit::class, $audit);
        $p = $this->prospect();

        $this->assertFalse(SiteReports::generate($p));
        $this->assertNull($p->fresh()->site_report);
        $this->assertNotNull($p->fresh()->site_report_at);
        $this->assertFalse(SiteReports::pending($p->fresh()));

        Carbon::setTestNow(now()->addDays(2));
        $this->assertTrue(SiteReports::pending($p->fresh()));
    }

    public function test_the_audit_runs_in_the_language_of_the_letter(): void
    {
        $locale = null;
        $audit = \Mockery::mock(SiteAudit::class);
        $audit->shouldReceive('run')->andReturnUsing(function () use (&$locale) {
            $locale = app()->getLocale();

            return $this->auditReport();
        });
        $this->app->instance(SiteAudit::class, $audit);
        $en = $this->prospect(['country' => 'ie', 'language' => 'en']);

        SiteReports::generate($en);

        $this->assertSame('en', $locale);
        $this->assertSame('bg', app()->getLocale());
    }

    public function test_drafts_prepare_the_report_first_and_the_autopilot_limits_new_reports_per_step(): void
    {
        $this->fakeAudit();
        config(['creatium.outreach.report.per_step' => 2]);
        $this->user();
        $search = OutreachSearch::create(['country' => 'bg', 'city' => 'София', 'category' => 'restaurant', 'status' => 'done']);
        $findings = [['title' => 'Не е настроен за телефон', 'detail' => 'x', 'status' => 'fail']];
        $make = fn () => $this->prospect(['site_checked_at' => now(), 'score' => 80, 'outreach_search_id' => $search->id, 'findings' => $findings]);
        [$a, $b, $c] = [$make(), $make(), $make()];

        $prepared = app(Autopilot::class)->prepareDrafts();

        $this->assertSame(2, $prepared);
        $this->assertSame(2, $this->audits);
        $this->assertSame(2, OutreachProspect::whereNotNull('site_report')->count());
        // Един от трите чака следващата стъпка, без чернова и без доклад.
        $this->assertSame(1, OutreachProspect::whereNull('draft_at')->whereNull('site_report')->count());

        $this->assertSame(1, app(Autopilot::class)->prepareDrafts());
        $this->assertSame(3, $this->audits);
        $this->assertSame(3, OutreachProspect::whereNotNull('draft_at')->whereNotNull('site_report')->count());

        // Ръчната чернова също прави доклад.
        $m = $this->prospect(['findings' => $findings, 'website' => 'https://manual.bg']);
        $this->assertTrue(Drafts::prepare($m));
        $this->assertNotNull($m->fresh()->site_report);
    }

    public function test_the_report_is_off_without_the_setting(): void
    {
        config(['creatium.outreach.report.enabled' => false]);
        $this->fakeAudit();
        $p = $this->prospect(['findings' => [['title' => 'Не е настроен за телефон', 'detail' => 'x', 'status' => 'fail']]]);

        $this->assertTrue(Drafts::prepare($p));
        $this->assertSame(0, $this->audits);
        $this->assertNull($p->fresh()->site_report);
    }

    public function test_the_letter_and_reminder_link_to_the_personal_report_in_both_languages(): void
    {
        $this->fakeAudit();
        $bg = $this->prospect(['findings' => [['title' => 'Не е настроен за телефон', 'detail' => 'x', 'status' => 'fail']]]);
        $en = $this->prospect(['country' => 'ie', 'language' => 'en', 'findings' => [['title' => 'Не е настроен за телефон', 'detail' => 'x', 'status' => 'fail']]]);

        $data = ['first_name' => 'Иван', 'observation' => "Hidden detail.\n– Secret issue.", 'sender' => 'Creatium Lab', 'lines' => ['Hidden detail.']];
        $this->assertStringContainsString('Открихме един проблем на сайта ви.', (new OutreachMail($bg, $data, 'Тема'))->render());

        foreach ([$bg, $en] as $prospect) {
            SiteReports::generate($prospect);
            $prospect->refresh();
            $this->assertGreaterThan(0, count($prospect->site_report['issues']));
            foreach ([OutreachMail::class, \App\Mail\OutreachFollowUpMail::class] as $class) {
                $mail = new $class($prospect, $data, 'Subject');
                $html = $mail->render();
                $content = $mail->content();
                $text = view($content->text, $content->with)->render();
                // Errors and warnings only: notices never inflate the number.
                $count = $mail->issueCount();
                $this->assertGreaterThan(0, $count);
                $first = $class === OutreachMail::class;
                foreach ([$html, $text] as $body) {
                    $this->assertStringContainsString($prospect === $bg ? ($count === 1 ? 'Открихме един проблем' : "Открихме $count проблема") : ($count === 1 ? 'We found one issue' : "We found $count issues"), $body);
                    // The first letter shows the personal opening and ONE observation; the reminder shows neither.
                    $first ? $this->assertStringContainsString('Hidden detail', $body) : $this->assertStringNotContainsString('Hidden detail', $body);
                    $first ? $this->assertStringContainsString('Secret issue', $body) : $this->assertStringNotContainsString('Secret issue', $body);
                    $path = $prospect === $bg ? '/doklad/' : '/en/report/';
                    $this->assertStringContainsString($path . $prospect->id . '?', $body);
                    $this->assertStringContainsString('/otpisvane/', $body);
                }
                $this->assertStringNotContainsString('/check?', $html);
                $this->assertStringNotContainsString(OutreachMail::targets($mail->language())['check'], $text);
            }
        }
        // Отписването и one-click остават.
        $this->assertStringContainsString('/otpisvane/', $html);
        $this->assertArrayHasKey('List-Unsubscribe-Post', $mail->headers()->text);
    }

    public function test_the_report_page_shows_score_top_three_and_what_is_fine(): void
    {
        $p = $this->withReport();
        $url = SiteReports::url($p);
        $this->assertStringContainsString('/doklad/' . $p->id, $url);

        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            $html = $this->withHeader('User-Agent', self::BROWSER)->get($url)->assertOk()->assertSee('58 от 100')->assertSee('Искам да ги оправите')->assertSee('€190, еднократно')
                ->assertSee('Сайтът е защитен с HTTPS')->getContent();
            $this->assertStringContainsString('noindex', $html);
            $text = PlainCopyTest::visibleText($html);
            $this->assertDoesNotMatchRegularExpression('/[–—]|\s-\s/u', $text);
            // Най-много три неща и никакви обещания за позиции.
            $this->assertStringNotContainsString('първо място', $text);
            $this->assertStringContainsString('не обещава позиции в Google', $text);
        }
    }

    public function test_the_report_page_in_english_has_no_bulgarian(): void
    {
        $en = $this->prospect(['country' => 'ie', 'language' => 'en', 'status' => 'sent', 'sent_at' => now()->subHours(3)]);
        $report = $this->auditReport(['checks' => [['key' => 'https', 'status' => 'ok', 'title' => 'The website uses HTTPS', 'detail' => '']]]);
        $this->fakeAudit($report);
        $en->forceFill(['status' => 'new', 'sent_at' => null])->save();
        SiteReports::generate($en);
        $en->forceFill(['status' => 'sent', 'sent_at' => now()->subHours(3)])->save();

        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            $url = SiteReports::url($en->fresh());
            $this->assertStringContainsString('/en/report/' . $en->id, $url);
            $html = $this->withHeader('User-Agent', self::BROWSER)->get($url)->assertOk()->assertSee('58 out of 100')->assertSee('I want you to fix them')->assertSee('€190, one time')->getContent();
            $this->assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', PlainCopyTest::visibleText($html));
        }
    }

    public function test_the_report_page_needs_a_valid_signature_and_a_report(): void
    {
        $p = $this->withReport();
        $this->get('/doklad/' . $p->id)->assertForbidden();
        $this->get(URL::temporarySignedRoute('outreach.report', now()->subMinute(), ['prospect' => $p->id]))->assertForbidden();

        $none = $this->prospect();
        $this->get(URL::temporarySignedRoute('outreach.report', now()->addDay(), ['prospect' => $none->id]))->assertNotFound();
        $this->assertStringNotContainsString('/doklad/', $this->get('/sitemap.xml')->getContent());
    }

    public function test_the_first_real_open_is_recorded_once_and_telegram_is_told(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $p = $this->withReport(['company' => 'Ресторант Лозата']);
        $url = SiteReports::url($p);

        $this->withHeader('User-Agent', self::BROWSER)->get($url)->assertOk();
        $fresh = $p->fresh();
        $this->assertNotNull($fresh->report_opened_at);
        $this->assertSame(1, $fresh->report_open_count);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && str_contains($r['text'], 'Ресторант Лозата отвори доклада си'));

        $this->withHeader('User-Agent', self::BROWSER)->get($url)->assertOk();
        $this->assertSame(2, $p->fresh()->report_open_count);
        Http::assertSentCount(1);
        $this->assertSame($fresh->report_opened_at->toIso8601String(), $p->fresh()->report_opened_at->toIso8601String());
    }

    public function test_bots_admins_and_the_first_minute_do_not_count_as_an_open(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $p = $this->withReport();
        $url = SiteReports::url($p);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Microsoft Office SafeLinks Scanner)')->get($url)->assertOk();
        $this->withHeader('User-Agent', '')->get($url)->assertOk();
        $this->actingAs($this->user())->withHeader('User-Agent', self::BROWSER)->get($url)->assertOk();
        $this->assertNull($p->fresh()->report_opened_at);

        $p->forceFill(['sent_at' => now()->subSeconds(20)])->save();
        $this->withHeader('User-Agent', self::BROWSER)->get($url)->assertOk();
        $this->assertNull($p->fresh()->report_opened_at);
        Http::assertNothingSent();
    }

    public function test_the_button_records_the_interest_like_the_fix_offer(): void
    {
        Mail::fake();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $p = $this->withReport(['company' => 'Лозата', 'phone' => '0888 123 456']);
        $url = SiteReports::url($p);

        $this->post($url)->assertOk()->assertSee('Благодарим ви')->assertSee('Ще се свържем с вас, за да започнем.');

        $p = $p->fresh();
        $this->assertSame('fix', $p->report_offer);
        $this->assertNotNull($p->report_offer_at);
        $lead = Project::findOrFail($p->project_id);
        $this->assertSame($p->email, $lead->client_email);
        $this->assertSame('fix', $lead->site_check_offer);
        $this->assertSame('outreach', $lead->source);
        $this->assertNotNull($lead->next_action);
        $this->assertSame(58, $lead->site_check_report['score']);
        $this->assertTrue($lead->notes()->where('body', 'like', '%€190%')->exists());
        Mail::assertSent(SiteCheckOfferOrderedMail::class, fn ($m) => $m->hasTo('team@creatium.test') && $m->project->is($lead));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && str_contains($r['text'], 'Поръчка от личния доклад'));

        // Втори клик не прави нищо ново.
        $this->post($url)->assertOk();
        $this->assertSame(1, Project::count());
        $this->assertSame(1, $lead->fresh()->notes()->where('kind', 'note')->count());
        Mail::assertSent(SiteCheckOfferOrderedMail::class, 1);
        // GET само показва страницата (скенер не поръчва).
        $other = $this->withReport();
        $this->get(SiteReports::url($other))->assertOk();
        $this->assertNull($other->fresh()->report_offer);
    }

    public function test_the_unsubscribe_and_rules_of_the_send_path_are_unchanged(): void
    {
        Mail::fake();
        $p = $this->withReport();
        $p->forceFill(['status' => 'new', 'sent_at' => null])->save();
        $user = $this->user();

        $this->assertNull(Sender::deliver($p->fresh(), 'Тема', ['first_name' => '', 'observation' => 'Проверихме сайта ви и намерихме неща.', 'sender' => $user->name], $user->id));
        Mail::assertSent(OutreachMail::class, fn ($m) => str_contains($m->render(), "/doklad/{$p->id}?") && $m->headers()->text['List-Unsubscribe-Post'] === 'List-Unsubscribe=One-Click');
        $this->assertSame(1, ClientEmail::where('outreach_prospect_id', $p->id)->whereNotNull('sent_at')->count());

        // Бизнес, на когото не се пише по пазарни правила, не получава писмо дори да има доклад.
        $dutch = $this->prospect(['country' => 'nl', 'language' => 'en', 'site_report' => $this->auditReport(), 'site_report_at' => now()]);
        $this->assertNotNull(Sender::deliver($dutch, 'Subject', ['first_name' => '', 'observation' => 'We checked the website.', 'sender' => 'V'], $user->id));
    }

    public function test_the_manual_button_makes_the_report_and_refuses_a_second_one(): void
    {
        $this->fakeAudit();
        $admin = $this->user();
        $p = $this->prospect();

        $this->actingAs($admin)->get(route('admin.outreach.compose', $p))->assertOk()->assertSee('Направи доклад');
        $this->actingAs($admin)->post(route('admin.outreach.report.make', $p))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1, $this->audits);
        $this->actingAs($admin)->get(route('admin.outreach.compose', $p))->assertOk()->assertSee('оценка 58')->assertSee('Виж доклада')->assertDontSee('Направи доклад');

        $this->actingAs($admin)->post(route('admin.outreach.report.make', $p))->assertRedirect()->assertSessionHas('send_error');
        $this->assertSame(1, $this->audits);

        $nl = $this->prospect(['country' => 'nl', 'language' => 'en']);
        $this->actingAs($admin)->post(route('admin.outreach.report.make', $nl))->assertSessionHas('send_error');
        $this->assertSame(1, $this->audits);
    }

    public function test_today_lists_who_opened_the_report_for_the_responsible_person(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $vladimir = $this->user('Владимир Петров');
        $maria = $this->user('Мария Иванова', 'brand');
        $mine = $this->withReport(['company' => 'Лозата на Владимир', 'approved_by' => $vladimir->id, 'cadence_started_by' => $vladimir->id]);
        $theirs = $this->withReport(['company' => 'Лозата на Мария', 'approved_by' => $maria->id, 'cadence_started_by' => $maria->id]);
        foreach ([$mine, $theirs] as $p) {
            $this->withHeader('User-Agent', self::BROWSER)->get(SiteReports::url($p))->assertOk();
        }

        $block = (new TodayBlocks($vladimir))->make(['sales-reports'])['sales-reports'];
        $this->assertSame(1, $block['count']);
        $this->assertSame('Лозата на Владимир', $block['rows'][0]['title']);
        $this->assertSame(2, (new TodayBlocks(null))->make(['sales-reports'])['sales-reports']['count']);

        $this->actingAs($vladimir)->get(route('admin.today'))->assertOk()->assertSee('Отвориха доклада си')->assertSee('Лозата на Владимир');

        // След поръчка редът е „Поиска оправянето“.
        Mail::fake();
        $this->post(SiteReports::url($mine))->assertOk();
        $rows = (new TodayBlocks($vladimir))->make(['sales-reports'])['sales-reports']['rows'];
        $this->assertSame('Поиска оправянето', $rows[0]['chips'][0][0]);
    }

    // ---- 1.5 Каденция ----

    private function cadenceProspect(array $values = [], int $daysAgo = 2, ?User $owner = null): OutreachProspect
    {
        $owner ??= $this->user();

        return $this->prospect($values + [
            'status' => 'sent', 'sent_at' => now()->subDays($daysAgo), 'cadence_started_at' => now()->subDays($daysAgo), 'cadence_started_by' => $owner->id, 'approved_by' => $owner->id,
        ]);
    }

    private function linkedin(array $values = []): LinkedinProspect
    {
        static $n = 0;
        $n++;

        return LinkedinProspect::create($values + ['profile_url' => "https://www.linkedin.com/company/firm-$n", 'kind' => 'company', 'name' => "Firm $n", 'status' => 'found']);
    }

    private function tasks(?User $user = null): array
    {
        return Cadence::tasks($user?->id)->map(fn ($t) => $t['prospect']->id . ':' . $t['step'])->all();
    }

    public function test_default_steps_come_from_config_and_can_be_changed(): void
    {
        $s = Cadence::settings();
        $this->assertSame([2, 4, 7], [$s['linkedin']['day'], $s['followup']['day'], $s['call']['day']]);
        $this->assertSame(4, Cadence::followupDays());

        config(['creatium.outreach.followup_after_days' => 3]);
        $this->assertSame(3, Cadence::followupDays());

        Cadence::saveSettings(['linkedin' => ['day' => 1, 'enabled' => '1'], 'followup' => ['day' => 6], 'call' => ['day' => 9, 'enabled' => '1']]);
        $s = Cadence::settings();
        $this->assertSame([1, 6, 9], [$s['linkedin']['day'], $s['followup']['day'], $s['call']['day']]);
        $this->assertFalse($s['followup']['enabled']);
        $this->assertSame(6, Cadence::followupDays());
    }

    public function test_the_settings_form_saves_the_days(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->get(route('admin.outreach.autopilot'))->assertOk()->assertSee('Каденция след първото писмо')->assertSee('Първо писмо');

        $this->actingAs($admin)->put(route('admin.outreach.cadence.settings'), ['cadence' => [
            'linkedin' => ['day' => 3, 'enabled' => '1'], 'followup' => ['day' => 5, 'enabled' => '1'], 'call' => ['day' => 10],
        ]])->assertRedirect(route('admin.outreach.autopilot'));

        $s = Cadence::settings();
        $this->assertSame([3, 5, 10], [$s['linkedin']['day'], $s['followup']['day'], $s['call']['day']]);
        $this->assertFalse($s['call']['enabled']);
        $this->actingAs($admin)->put(route('admin.outreach.cadence.settings'), ['cadence' => ['linkedin' => ['day' => 0], 'followup' => ['day' => 5], 'call' => ['day' => 5]]])->assertSessionHasErrors();
    }

    public function test_steps_appear_on_their_day_for_the_person_who_sent_the_first_letter(): void
    {
        $vladimir = $this->user('Владимир Петров');
        $boris = $this->user('Борислав Тодоров', 'dev');

        $day1 = $this->cadenceProspect([], 1, $vladimir);
        $this->linkedin(['website' => $day1->website]);
        $this->assertSame([], $this->tasks());

        $day2 = $this->cadenceProspect([], 2, $vladimir);
        $this->linkedin(['website' => $day2->website]);
        $this->assertSame([$day2->id . ':linkedin'], $this->tasks());

        $day4 = $this->cadenceProspect([], 4, $vladimir);
        $day7 = $this->cadenceProspect([], 7, $vladimir);
        $all = $this->tasks();
        $this->assertContains($day4->id . ':followup', $all);
        $this->assertContains($day7->id . ':call', $all);

        // Задачите са на човека, който е пуснал писмото; другият не ги вижда, целият екип да.
        $this->assertContains($day4->id . ':followup', $this->tasks($vladimir));
        $this->assertNotContains($day4->id . ':followup', $this->tasks($boris));
        $this->assertContains($day4->id . ':followup', $this->tasks(null));
    }

    public function test_overdue_steps_are_marked_and_old_ones_drop_out(): void
    {
        $owner = $this->user();
        $late = $this->cadenceProspect([], 9, $owner);
        $old = $this->cadenceProspect([], 40, $owner);

        $tasks = Cadence::tasks();
        $ids = $tasks->map(fn ($t) => $t['prospect']->id . ':' . $t['step'])->all();
        $this->assertContains($late->id . ':followup', $ids);
        $this->assertContains($late->id . ':call', $ids);
        $this->assertTrue($tasks->first(fn ($t) => $t['prospect']->is($late) && $t['step'] === 'followup')['overdue']);
        $this->assertSame([], array_filter($ids, fn ($i) => str_starts_with($i, $old->id . ':')));
    }

    public function test_a_step_needs_its_channel(): void
    {
        $owner = $this->user();
        $noPhone = $this->cadenceProspect(['phone' => null], 7, $owner);
        $noLinkedin = $this->cadenceProspect([], 2, $owner);

        $ids = $this->tasks();
        $this->assertNotContains($noPhone->id . ':call', $ids);
        $this->assertNotContains($noLinkedin->id . ':linkedin', $ids);
    }

    public function test_nothing_is_sent_by_the_cadence_and_the_followup_is_a_click(): void
    {
        Mail::fake();
        $owner = $this->user();
        $p = $this->cadenceProspect([], 4, $owner);

        $this->assertContains($p->id . ':followup', $this->tasks());
        $this->assertNull($p->fresh()->followup_sent_at);
        Mail::assertNothingSent();

        // Действието е съществуващото „Напомни“ и минава през Sender.
        $this->actingAs($owner)->post(route('admin.outreach.follow-up', $p))->assertRedirect();
        $this->assertNotNull($p->fresh()->followup_sent_at);
        $this->assertSame(1, ClientEmail::where('template', 'outreach-followup')->whereNotNull('sent_at')->count());
        $this->assertNotContains($p->id . ':followup', $this->tasks());
    }

    public function test_the_followup_day_follows_the_cadence_setting_and_the_whole_calendar_day_counts(): void
    {
        $owner = $this->user();
        // Изпратено в 17:00 преди четири дни: денят на второто писмо е днес, дори часът още да не е минал.
        $p = $this->cadenceProspect(['sent_at' => now()->subDays(4)->setTime(17, 0)], 4, $owner);
        $this->assertTrue($p->fresh()->canFollowUp());

        Cadence::saveSettings(['linkedin' => ['day' => 2, 'enabled' => 1], 'followup' => ['day' => 6, 'enabled' => 1], 'call' => ['day' => 7, 'enabled' => 1]]);
        $this->assertFalse($p->fresh()->canFollowUp());
    }

    public function test_done_and_skipped_hide_a_step(): void
    {
        $owner = $this->user();
        $p = $this->cadenceProspect([], 7, $owner);
        $this->assertContains($p->id . ':call', $this->tasks());
        $this->assertContains($p->id . ':followup', $this->tasks());

        $this->actingAs($owner)->post(route('admin.outreach.cadence.mark', ['prospect' => $p, 'step' => 'call', 'result' => 'done']))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($owner)->post(route('admin.outreach.cadence.mark', ['prospect' => $p, 'step' => 'followup', 'result' => 'skipped']))->assertRedirect();

        $this->assertSame('done', $p->fresh()->cadence_state['call']['status']);
        $this->assertSame($owner->id, $p->fresh()->cadence_state['call']['by']);
        $this->assertSame('skipped', $p->fresh()->cadence_state['followup']['status']);
        $this->assertSame([], array_filter($this->tasks(), fn ($i) => str_starts_with($i, $p->id . ':')));

        $this->actingAs($owner)->post(route('admin.outreach.cadence.mark', ['prospect' => $p, 'step' => 'call', 'result' => 'bad']))->assertSessionHasErrors();
        $this->actingAs($owner)->post('/admin/outreach/' . $p->id . '/cadence/nope?result=done')->assertNotFound();
    }

    public function test_the_cadence_stops_for_replies_unsubscribes_leads_and_people_already_talked_to(): void
    {
        $owner = $this->user();
        $replied = $this->cadenceProspect(['status' => 'replied'], 7, $owner);
        $unsub = $this->cadenceProspect(['status' => 'unsubscribed', 'unsubscribed_at' => now()], 7, $owner);
        $suppressed = $this->cadenceProspect([], 7, $owner);
        OutreachSuppression::add($suppressed->email, 'unsubscribed');
        $lead = $this->cadenceProspect([], 7, $owner);
        $project = Project::create(['name' => 'Запитване', 'description' => 'x', 'start_date' => now(), 'status' => 'Planning', 'manager' => 'x', 'category_id' => \App\Models\Category::firstOrCreate(['name' => 'Ново запитване'], ['description' => 'x'])->id]);
        $lead->forceFill(['project_id' => $project->id])->save();
        $talkedBefore = $this->cadenceProspect(['website' => 'https://zaedno.bg', 'email' => 'a@zaedno.bg', 'phone' => '0888 500 001'], 7, $owner);
        OutreachCall::create(['external_id' => 'x1', 'name' => 'Заедно', 'phone' => '0888 500 001', 'source_url' => 'https://zaedno.bg', 'status' => 'no_answer', 'called_at' => now()->subDays(20)]);
        $interested = $this->cadenceProspect(['website' => 'https://interes.bg', 'email' => 'a@interes.bg', 'phone' => '0888 777 001'], 7, $owner);
        $this->linkedin(['website' => 'https://interes.bg', 'status' => 'replied', 'invited_at' => now()->subDay(), 'replied_at' => now()]);
        $lead2 = $this->cadenceProspect(['website' => 'https://lead2.bg', 'email' => 'a@lead2.bg', 'phone' => '0888 777 002'], 7, $owner);
        Project::create(['name' => 'Запитване от lead2', 'description' => 'x', 'start_date' => now(), 'status' => 'Planning', 'manager' => 'x', 'category_id' => \App\Models\Category::first()->id, 'website_url' => 'https://www.lead2.bg', 'stage' => 'new', 'source' => 'website']);
        $active = $this->cadenceProspect(['website' => 'https://aktiven.bg', 'email' => 'a@aktiven.bg', 'phone' => '0888 777 003'], 7, $owner);

        $ids = array_map(fn ($i) => (int) explode(':', $i)[0], $this->tasks());

        foreach ([$replied, $unsub, $suppressed, $lead, $talkedBefore, $interested, $lead2] as $stopped) {
            $this->assertNotContains($stopped->id, $ids, 'stopped ' . $stopped->email);
        }
        $this->assertContains($active->id, $ids);
    }

    public function test_our_own_linkedin_and_call_steps_do_not_stop_the_cadence_but_complete_the_step(): void
    {
        $owner = $this->user();
        $p = $this->cadenceProspect(['website' => 'https://nashiat.bg', 'email' => 'a@nashiat.bg', 'phone' => '0888 500 002'], 7, $owner);
        $row = $this->linkedin(['website' => 'https://nashiat.bg', 'status' => 'found']);
        $this->assertContains($p->id . ':linkedin', $this->tasks());

        // Поканата, изпратена след първото писмо, е нашата стъпка: напомнянето и обаждането остават.
        $row->forceFill(['status' => 'invited', 'invited_at' => now()->subDay()])->save();
        $ids = $this->tasks();
        $this->assertNotContains($p->id . ':linkedin', $ids);
        $this->assertContains($p->id . ':followup', $ids);
        $this->assertContains($p->id . ':call', $ids);

        // Обаждане с резултат след писмото приключва стъпката за обаждане.
        OutreachCall::create(['external_id' => 'x2', 'name' => 'Нашият', 'phone' => '0888 500 002', 'source_url' => 'https://nashiat.bg', 'status' => 'no_answer', 'called_at' => now()->subHour()]);
        $this->assertNotContains($p->id . ':call', $this->tasks());
        $this->assertContains($p->id . ':followup', $this->tasks());
    }

    public function test_a_business_without_email_gets_only_the_call_and_linkedin_steps(): void
    {
        $owner = $this->user();
        $this->actingAs($owner);
        $dutch = $this->prospect(['country' => 'nl', 'language' => 'en', 'phone' => '+31 20 123 4567', 'status' => 'new', 'draft_at' => now()]);

        $this->post(route('admin.outreach.queue.route', $dutch), ['to' => 'call'])->assertRedirect();
        $dutch = $dutch->fresh();
        $this->assertSame('routed', $dutch->status);
        $this->assertNotNull($dutch->cadence_started_at);
        $this->assertSame($owner->id, $dutch->cadence_started_by);
        $this->assertSame(1, OutreachCall::where('external_id', 'prospect:' . $dutch->id)->count());

        Carbon::setTestNow(now()->addDays(7));
        $ids = $this->tasks();
        $this->assertContains($dutch->id . ':call', $ids);
        $this->assertContains($dutch->id . ':linkedin', $ids);
        $this->assertNotContains($dutch->id . ':followup', $ids);

        $task = Cadence::tasks()->first(fn ($t) => $t['step'] === 'linkedin');
        $this->assertSame('get', $task['action'][0]);
        $this->assertStringContainsString('/admin/linkedin?', $task['action'][2]);
    }

    public function test_the_call_task_opens_or_creates_the_call_row_without_a_second_one(): void
    {
        $owner = $this->user();
        $p = $this->cadenceProspect([], 7, $owner);

        $task = Cadence::tasks()->first(fn ($t) => $t['step'] === 'call');
        $this->assertSame('post', $task['action'][0]);

        $response = $this->actingAs($owner)->post(route('admin.outreach.cadence.call', $p));
        $call = OutreachCall::where('external_id', 'prospect:' . $p->id)->firstOrFail();
        $response->assertRedirect(route('admin.outreach.calls.next', ['call' => $call->id]));
        $this->assertSame('sent', $p->fresh()->status);

        // Втори път отваря същия запис и задачата вече води към него.
        $this->actingAs($owner)->post(route('admin.outreach.cadence.call', $p))->assertRedirect(route('admin.outreach.calls.next', ['call' => $call->id]));
        $this->assertSame(1, OutreachCall::where('external_id', 'prospect:' . $p->id)->count());
        $task = Cadence::tasks()->first(fn ($t) => $t['step'] === 'call');
        $this->assertSame('get', $task['action'][0]);
        $this->assertStringContainsString('call=' . $call->id, $task['action'][2]);
    }

    public function test_a_sent_first_letter_starts_the_cadence_for_whoever_approved_it(): void
    {
        Mail::fake();
        $user = $this->user();
        $p = $this->prospect();

        $this->assertNull(Sender::deliver($p, 'Тема', ['first_name' => '', 'observation' => 'Проверихме сайта ви и намерихме неща.', 'sender' => $user->name], $user->id));

        $p = $p->fresh();
        $this->assertNotNull($p->cadence_started_at);
        $this->assertSame($user->id, $p->cadence_started_by);
        $this->assertSame($user->id, Cadence::owner($p));
    }

    public function test_today_shows_the_cadence_block_with_direct_actions(): void
    {
        $vladimir = $this->user('Владимир Петров');
        $p = $this->cadenceProspect(['company' => 'Ресторант Лозата'], 4, $vladimir);

        $block = (new TodayBlocks($vladimir))->make(['sales-cadence'])['sales-cadence'];
        $this->assertGreaterThanOrEqual(1, $block['count']);
        $row = collect($block['rows'])->firstWhere('title', 'Ресторант Лозата');
        $this->assertSame('Второ писмо', $row['chips'][0][0]);
        $this->assertStringContainsString('Ден 4', $row['sub']);
        $labels = array_column($row['actions'], 0);
        $this->assertSame(['Напомни', 'Пропусни'], $labels);
        $this->assertSame(route('admin.outreach.follow-up', $p), $row['actions'][0][1]);

        $page = $this->actingAs($vladimir)->get(route('admin.today'))->assertOk()->assertSee('Каденция')->assertSee('Ресторант Лозата')->assertSee('Второ писмо');
        $page->assertSee('Пропусни');
    }
}
