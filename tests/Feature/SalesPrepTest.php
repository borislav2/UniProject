<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientEmail;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\OutreachSetting;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\Admin\LeadDuty;
use App\Support\Admin\LeadReminders;
use App\Support\Admin\SalesScripts;
use App\Support\Outreach\MessageTemplates;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** ADMIN-PLAN 2.3 бриф преди среща, 2.4 сценарии и възражения, 2.5 бързина на отговор. */
class SalesPrepTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Събота е извън работното време: тестовете за напомняне задават час сами.
        Carbon::setTestNow(Carbon::parse('2026-12-07 11:00', 'Europe/Sofia')); // понеделник
        SalesScripts::forget();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        SalesScripts::forget();
        parent::tearDown();
    }

    private function admin(string $name = 'Владимир Петров', string $profile = 'sales'): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => $name, 'profile' => $profile]);
        $user->roles()->attach(Role::where('slug', 'project-manager')->value('id'));

        return $user;
    }

    private function lead(array $values = []): Project
    {
        $category = Category::first() ?? Category::create(['name' => 'Ново запитване', 'description' => 'x']);

        $project = (new Project)->forceFill($values + ['name' => 'Запитване от Мария Петрова', 'description' => 'Искам сайт', 'start_date' => now()->toDateString(), 'status' => 'Planning', 'manager' => 'Екип',
            'category_id' => $category->id, 'source' => 'website', 'stage' => 'new', 'client_phone' => '0888 12 34 56', 'client_email' => 'maria@salon-iris.bg', 'website_url' => 'https://salon-iris.bg']);
        $project->save();

        return $project;
    }

    // ---------- 2.3 Бриф ----------

    public function test_brief_collects_everything_and_is_linked_everywhere(): void
    {
        $user = $this->admin();
        $lead = $this->lead(['consultation_at' => now()->addDay()->setTime(10, 0)->utc(), 'service' => 'Оферта за Pro Ускорение']);
        $lead->notes()->create(['user_id' => $user->id, 'kind' => 'call', 'body' => 'Каза, че има Facebook страница']);
        ClientEmail::create(['project_id' => $lead->id, 'template' => 'inquiry-reply', 'data' => [], 'to_email' => 'maria@salon-iris.bg', 'subject' => 'Благодарим ви за запитването', 'sent_at' => now()]);
        // Същият бизнес по домейн на сайта: писмо до бизнеси с находки, и обаждане.
        OutreachProspect::create(['email' => 'info@salon-iris.bg', 'company' => 'Салон Ирис', 'website' => 'https://www.salon-iris.bg', 'industry' => 'beauty', 'status' => 'sent', 'sent_at' => now()->subDays(3),
            'findings' => [['title' => 'Сайтът няма HTTPS', 'detail' => 'Браузърите го маркират като несигурен.', 'status' => 'fail'], ['title' => 'Заглавие', 'detail' => 'ok', 'status' => 'ok']]]);
        OutreachCall::create(['external_id' => 'osm:x1', 'name' => 'Салон Ирис', 'phone' => '0888 12 34 56', 'status' => 'interested', 'country' => 'bg', 'industry' => 'beauty', 'note' => 'Иска цена', 'called_at' => now()->subDay()]);

        $html = $this->actingAs($user)->get(route('admin.projects.brief', $lead))->assertOk()->getContent();
        foreach (['Бриф за среща', 'Консултация', 'maria@salon-iris.bg', 'Pro Ускорение', 'Каза, че има Facebook страница', 'Благодарим ви за запитването', 'Сайтът няма HTTPS', 'Иска цена', 'Въпроси за срещата', 'Козметичен салон', 'Студио „Лавандула“'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
        $this->assertSame(substr_count($html, 'class="brief-q"'), 6);

        // Линкове: проект, карта на запитването, Днес.
        $this->actingAs($user)->get(route('admin.projects.show', $lead))->assertSee(route('admin.projects.brief', $lead), false);
        $this->actingAs($user)->get(route('admin.inquiries.index'))->assertSee(route('admin.projects.brief', $lead), false);
        $this->actingAs($user)->get(route('admin.today'))->assertSee(route('admin.projects.brief', $lead), false);
    }

    public function test_brief_without_extras_still_renders_and_needs_login(): void
    {
        $lead = $this->lead(['client_email' => null, 'website_url' => null]);
        $this->get(route('admin.projects.brief', $lead))->assertRedirect();
        $this->actingAs($this->admin())->get(route('admin.projects.brief', $lead))->assertOk()->assertSee('Няма запазен час за консултация')->assertSee('не се познава')->assertSee('Още няма писма');
    }

    public function test_consultation_telegram_message_has_the_brief_link(): void
    {
        config(['services.telegram.bot_token' => 't', 'services.telegram.chat_id' => '1']);
        Http::fake();
        $lead = $this->lead(['consultation_at' => now()->addDay()->utc()]);
        \App\Support\Notify\Telegram::newLead($lead, 'Ново запитване', false);
        Http::assertSent(fn ($r) => str_contains($r['text'], route('admin.projects.brief', $lead)));

        $plain = $this->lead(['name' => 'Запитване от Иван']);
        Http::fake();
        \App\Support\Notify\Telegram::newLead($plain, 'Ново запитване', false);
        Http::assertSent(fn ($r) => ! str_contains($r['text'], '/brif'));
    }

    // ---------- 2.4 Сценарии и възражения ----------

    public function test_default_scripts_follow_the_copy_rule(): void
    {
        foreach (SalesScripts::DEFAULT_SAY as $text) {
            $this->assertSame([], SalesScripts::violations($text), $text);
        }
        foreach (SalesScripts::DEFAULT_OBJECTIONS as $o) {
            $this->assertSame([], SalesScripts::violations($o['label']), $o['label']);
            $this->assertSame([], SalesScripts::violations($o['answer']), $o['answer']);
        }
        $labels = array_column(SalesScripts::DEFAULT_OBJECTIONS, 'label');
        foreach (['Цена', 'Нямам време', 'Facebook ми стига', 'Вече имам сайт', 'Ще помисля'] as $l) {
            $this->assertContains($l, $labels);
        }
        $this->assertNotEmpty(array_filter($labels, fn ($l) => str_contains($l, 'познат')));
        $this->assertContains('Друго', SalesScripts::lostReasons());
        $this->assertSame([], SalesScripts::violations('Безплатната проверка на https://x.bg в 14:30'));
        $this->assertNotSame([], SalesScripts::violations('Безплатна консултация: обадете се - {name}'));
    }

    public function test_scripts_page_saves_and_shows_in_panels(): void
    {
        $user = $this->admin('Борислав Иванов');
        $this->actingAs($user)->get(route('admin.scripts'))->assertOk()->assertSee('Facebook ми стига')->assertSee('Дежурство за новите запитвания');

        $objections = [['label' => 'Скъпо ми е', 'answer' => 'Разбирам, да видим какво ви трябва.'], ['label' => '', 'answer' => '']];
        $this->actingAs($user)->put(route('admin.scripts.update'), ['say' => ['opening' => 'Здравейте от {sender}.', 'discovery' => "Първи въпрос?\nВтори въпрос?", 'closing' => 'Пращам проверката на {link}.'], 'objections' => $objections])
            ->assertRedirect(route('admin.scripts'));
        SalesScripts::forget();
        $this->assertSame(['Скъпо ми е', 'Друго'], SalesScripts::lostReasons());

        // Панелът в Следващо обаждане и в картата на запитването.
        $call = OutreachCall::create(['external_id' => 'osm:y', 'name' => 'Фризьор Рая', 'phone' => '0888 99 88 77', 'status' => 'new', 'country' => 'bg']);
        $this->actingAs($user)->get(route('admin.outreach.calls.next', ['call' => $call->id]))->assertOk()->assertSee('data-sales-script', false)->assertSee('Здравейте от Борислав.')->assertSee('Скъпо ми е')->assertSee(route('site-check'));
        $this->lead();
        $this->actingAs($user)->get(route('admin.inquiries.index'))->assertOk()->assertSee('data-sales-script', false)->assertSee('Скъпо ми е');

        // Правилото на собствениците се пази и тук.
        $this->actingAs($user)->put(route('admin.scripts.update'), ['say' => ['opening' => 'Безплатна консултация: звънни', 'discovery' => 'Въпрос?', 'closing' => 'Край.'], 'objections' => []])
            ->assertSessionHasErrors(['say.opening']);
    }

    public function test_lost_reason_is_a_choice_with_a_note_and_stats_group_it(): void
    {
        $user = $this->admin();
        $lead = $this->lead();
        $this->actingAs($user)->get(route('admin.projects.show', $lead))->assertSee('name="lost_reason"', false)->assertSee('name="lost_note"', false);

        $this->actingAs($user)->patch(route('admin.projects.pipeline', $lead), ['stage' => 'lost', 'lost_reason' => 'Цена', 'lost_note' => 'Търсеше под 300 евро'])->assertRedirect();
        $lead->refresh();
        $this->assertSame('Цена', $lead->lost_reason);
        $this->assertTrue($lead->notes()->where('body', 'like', 'Причина за загуба (Цена)%Търсеше под 300 евро%')->exists());

        // Стар свободен текст се запазва (опция в списъка) и в Статистика е „Друго“.
        $old = $this->lead(['stage' => 'lost', 'lost_reason' => 'избра друга агенция', 'stage_changed_at' => now()->subDays(10)]);
        $this->actingAs($user)->get(route('admin.projects.show', $old))->assertSee('<option value="избра друга агенция" selected', false);
        $this->lead(['stage' => 'lost', 'lost_reason' => 'Цена', 'stage_changed_at' => now()->subDays(20)]);
        $this->lead(['stage' => 'lost', 'lost_reason' => 'Цена', 'stage_changed_at' => now()->subDays(120)]); // извън 90 дни
        $this->lead(['stage' => 'lost', 'lost_reason' => null, 'stage_changed_at' => now()->subDays(5)]);

        $stats = $this->actingAs($user)->get(route('admin.stats'))->assertOk();
        $counts = $stats->viewData('lostReasons')->all();
        $this->assertSame(2, $counts['Цена']);
        $this->assertSame(1, $counts['Друго']);
        $this->assertSame(1, $counts['Без причина']);
        $stats->assertSee('последните 90 дни');
    }

    // ---------- 2.5 Бързина на отговор ----------

    private function team(): array
    {
        $this->seed(RoleSeeder::class);
        $role = Role::where('slug', 'project-manager')->value('id');
        $users = [];
        foreach ([['Борислав', 'dev'], ['Владимир', 'sales'], ['Мария', 'brand']] as [$name, $profile]) {
            $users[$name] = User::factory()->create(['name' => $name, 'profile' => $profile]);
            $users[$name]->roles()->attach($role);
        }
        User::factory()->create(['name' => 'Админ', 'profile' => 'all']);

        return $users;
    }

    public function test_first_view_is_recorded_once_by_the_team_only(): void
    {
        $user = $this->admin();
        $lead = $this->lead();
        $this->assertNull($lead->fresh()->first_viewed_at);

        $this->actingAs($user)->get(route('admin.inquiries.index'))->assertOk();
        $this->assertNull($lead->fresh()->first_viewed_at, 'списъкът не брои');

        $this->actingAs($user)->get(route('admin.projects.show', $lead))->assertOk();
        $first = $lead->fresh()->first_viewed_at;
        $this->assertNotNull($first);
        Carbon::setTestNow(now()->addHour());
        $this->actingAs($user)->get(route('admin.projects.show', $lead))->assertOk();
        $this->assertTrue($lead->fresh()->first_viewed_at->equalTo($first));

        $other = $this->lead(['name' => 'Запитване от Петър']);
        $this->actingAs($user)->post(route('admin.inquiries.read', $other));
        $this->assertNotNull($other->fresh()->first_viewed_at);
        $third = $this->lead(['name' => 'Запитване от Ина']);
        $this->actingAs($user)->post(route('admin.inquiries.take', $third));
        $this->assertNotNull($third->fresh()->first_viewed_at);
    }

    public function test_reminder_goes_to_the_on_duty_person_and_assigns_unowned_leads(): void
    {
        config(['services.telegram.bot_token' => 't', 'services.telegram.chat_id' => '1']);
        Http::fake();
        $team = $this->team();
        $this->assertSame(['Борислав', 'Владимир', 'Мария'], LeadDuty::members()->pluck('name')->all());

        $stale = $this->lead(['created_at' => now()->subMinutes(45)]);
        $fresh = $this->lead(['name' => 'Запитване от Нов', 'created_at' => now()->subMinutes(10)]);
        $opened = $this->lead(['name' => 'Запитване от Отворен', 'created_at' => now()->subMinutes(50), 'first_viewed_at' => now()->subMinutes(20)]);
        $read = $this->lead(['name' => 'Запитване от Прочетен', 'created_at' => now()->subMinutes(50), 'read_at' => now()->subMinutes(20)]);
        $old = $this->lead(['name' => 'Запитване от Стар', 'created_at' => now()->subDays(5)]);
        $owned = $this->lead(['name' => 'Запитване от С водещ', 'created_at' => now()->subMinutes(60), 'assigned_to' => $team['Мария']->id]);
        $contacted = $this->lead(['name' => 'Запитване от Контакт', 'created_at' => now()->subMinutes(60), 'stage' => 'contacted']);

        $done = app(LeadReminders::class)->run();
        $this->assertEqualsCanonicalizing([$stale->id, $owned->id], $done->pluck('project.id')->all());

        $this->assertNotNull($stale->fresh()->lead_reminded_at);
        $this->assertSame($team['Борислав']->id, $stale->fresh()->assigned_to, 'първият дежурен по ред');
        $this->assertSame($team['Мария']->id, $owned->fresh()->assigned_to, 'водещият си остава');
        foreach ([$fresh, $opened, $read, $old, $contacted] as $untouched) {
            $this->assertNull($untouched->fresh()->lead_reminded_at, $untouched->name);
        }
        $this->assertTrue($stale->notes()->where('body', 'like', '%Дежурен: Борислав%')->exists());

        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => str_contains($r['text'], 'Дежурен: <b>Борислав</b>') && str_contains($r['text'], route('admin.projects.show', $stale)));
        Http::assertSent(fn ($r) => str_contains($r['text'], 'Дежурен: <b>Мария</b>'));

        // Втори път за същите: нищо.
        Http::fake();
        $this->assertCount(0, app(LeadReminders::class)->run());
        Http::assertNothingSent();
    }

    public function test_round_robin_by_lead_and_by_day(): void
    {
        $team = $this->team();
        $this->assertSame('Борислав', LeadDuty::onDuty()->name);
        $this->assertSame('Владимир', LeadDuty::onDuty()->name);
        $this->assertSame('Мария', LeadDuty::onDuty()->name);
        $this->assertSame('Борислав', LeadDuty::onDuty()->name, 'кръгът започва отначало');
        $this->assertSame('Владимир', LeadDuty::onDuty(false)->name, 'сухата проба не мести реда');
        $this->assertSame('Владимир', LeadDuty::onDuty(false)->name);

        LeadDuty::save('day', [$team['Мария']->id, $team['Владимир']->id]);
        $a = LeadDuty::onDuty();
        $this->assertSame($a->id, LeadDuty::onDuty()->id, 'през деня е един и същ');
        Carbon::setTestNow(now()->addDay());
        $this->assertNotSame($a->id, LeadDuty::onDuty()->id);
        $this->assertEqualsCanonicalizing([$team['Владимир']->id, $team['Мария']->id], LeadDuty::members()->pluck('id')->all());
    }

    public function test_reminders_run_only_in_working_hours_and_dry_run_changes_nothing(): void
    {
        $this->team();
        $lead = $this->lead(['created_at' => now()->subMinutes(45)]);

        Carbon::setTestNow(Carbon::parse('2026-12-07 20:30', 'Europe/Sofia'));
        $lead->forceFill(['created_at' => now()->subMinutes(45)])->save();
        $this->assertFalse(LeadReminders::inWindow());
        $this->assertCount(0, app(LeadReminders::class)->run());
        Carbon::setTestNow(Carbon::parse('2026-12-12 11:00', 'Europe/Sofia')); // събота
        $this->assertFalse(LeadReminders::inWindow());
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:59', 'Europe/Sofia'));
        $this->assertFalse(LeadReminders::inWindow());
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:00', 'Europe/Sofia'));
        $this->assertTrue(LeadReminders::inWindow());

        $lead->forceFill(['created_at' => now()->subMinutes(45)])->save();
        $this->artisan('creatium:lead-reminders', ['--dry-run' => true])->assertSuccessful();
        $lead->refresh();
        $this->assertNull($lead->lead_reminded_at);
        $this->assertNull($lead->assigned_to);
        $this->assertNull(OutreachSetting::get('lead_duty_state'), 'сухата проба не мести дежурството');

        $this->artisan('creatium:lead-reminders')->assertSuccessful();
        $this->assertNotNull($lead->fresh()->lead_reminded_at);
        $this->assertNotNull($lead->fresh()->assigned_to);
    }

    public function test_no_telegram_still_assigns_and_sends_nothing(): void
    {
        config(['services.telegram.bot_token' => null, 'services.telegram.chat_id' => null]);
        Http::fake();
        $this->team();
        $lead = $this->lead(['created_at' => now()->subMinutes(45)]);
        app(LeadReminders::class)->run();
        Http::assertNothingSent();
        $this->assertNotNull($lead->fresh()->assigned_to);
    }

    public function test_middleware_is_off_by_default_and_runs_once_per_lock_when_enabled(): void
    {
        $this->team();
        $lead = $this->lead(['created_at' => now()->subMinutes(45)]);
        $this->assertFalse(LeadReminders::enabled(), 'phpunit.xml изключва напомнянията');
        $this->get('/')->assertOk();
        $this->assertNull($lead->fresh()->lead_reminded_at);

        config(['creatium.lead_reminders.enabled' => true]);
        Cache::forget('lead-reminders:tick');
        $this->get('/')->assertOk();
        $this->assertNotNull($lead->fresh()->lead_reminded_at);

        $second = $this->lead(['name' => 'Запитване от Втори', 'created_at' => now()->subMinutes(45)]);
        $this->get('/')->assertOk(); // ключалката още държи
        $this->assertNull($second->fresh()->lead_reminded_at);
    }

    public function test_duty_settings_page_saves(): void
    {
        $team = $this->team();
        $admin = $team['Владимир'];
        $this->actingAs($admin)->put(route('admin.scripts.duty'), ['mode' => 'day', 'user_ids' => [$team['Мария']->id]])->assertRedirect(route('admin.scripts'));
        $this->assertSame(['mode' => 'day', 'user_ids' => [$team['Мария']->id]], LeadDuty::settings());
        $this->actingAs($admin)->get(route('admin.scripts'))->assertSee('Сега дежурят по ред: Мария');
    }
}
