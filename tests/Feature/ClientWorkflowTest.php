<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientEmail;
use App\Models\ClientPayment;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\Admin\ClientTimeline;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Месечни отчети, избор на клиент в имейла и хронология на клиента. */
class ClientWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(CategorySeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));

        return $user;
    }

    private function client(array $values = []): Project
    {
        return Project::create($values + [
            'name' => 'Ресторант Лозата', 'description' => 'Сайт и поддръжка', 'start_date' => '2026-09-01', 'status' => 'Completed',
            'manager' => 'Екип', 'category_id' => Category::first()->id, 'package' => 'Core Изграждане', 'monthly_fee' => 500, 'billing_day' => 5,
            'client_email' => 'lozata@example.bg',
        ]);
    }

    private function mail(Project $project, string $template, ?Carbon $sentAt, array $values = []): ClientEmail
    {
        return ClientEmail::create($values + ['data' => [], 'project_id' => $project->id, 'template' => $template, 'to_email' => $project->client_email, 'subject' => 'Тема ' . $template, 'sent_at' => $sentAt]);
    }

    public function test_report_list_shows_subscriber_without_this_months_report_and_hides_one_with_it(): void
    {
        $admin = $this->admin();
        $this->travelTo(Carbon::parse('2026-11-18 12:00', 'Europe/Sofia'));
        $without = $this->client(['name' => 'Без отчет ООД']);
        $with = $this->client(['name' => 'С отчет ООД', 'client_email' => 'with@example.bg']);
        $old = $this->client(['name' => 'Стар отчет ООД', 'client_email' => 'old@example.bg']);
        $this->mail($with, 'monthly-report', now());
        $this->mail($old, 'monthly-report', Carbon::parse('2026-10-28 12:00', 'Europe/Sofia'));

        $page = $this->actingAs($admin)->get('/admin/abonamenti')->assertOk()->assertSee('Месечни отчети за ноември 2026')->assertSee('2 от 3 още не са изпратени');
        $html = $page->getContent();
        $section = substr($html, strpos($html, 'aria-label="Месечни отчети"'), strpos($html, 'class="space-y-3"') - strpos($html, 'aria-label="Месечни отчети"'));
        $this->assertStringContainsString('Без отчет ООД', $section);
        $this->assertStringContainsString('Стар отчет ООД', $section);
        $this->assertStringNotContainsString('С отчет ООД', $section);
        $this->assertStringContainsString('Подготви отчет', $section);
    }

    public function test_report_sent_to_the_clients_email_without_a_project_link_counts_and_a_failed_send_does_not(): void
    {
        $this->admin();
        $this->travelTo(Carbon::parse('2026-11-18 12:00', 'Europe/Sofia'));
        $byEmail = $this->client(['name' => 'По имейл']);
        $failed = $this->client(['name' => 'Неуспешен', 'client_email' => 'f@example.bg']);
        ClientEmail::create(['data' => [], 'project_id' => null, 'template' => 'monthly-report', 'to_email' => 'LOZATA@example.bg', 'subject' => 'x', 'sent_at' => now()]);
        $this->mail($failed, 'monthly-report', null, ['error' => 'boom']);

        $this->assertSame(['Неуспешен'], \App\Support\Admin\MonthlyReports::pending()->pluck('name')->all());
    }

    public function test_report_prefill_has_email_month_and_only_known_values(): void
    {
        $admin = $this->admin();
        $this->travelTo(Carbon::parse('2026-11-18 12:00', 'Europe/Sofia'));
        $client = $this->client(['website_url' => 'https://lozata.bg']);

        // Без наблюдение и проверка: имейл и месец, а полетата за състояние и резултати са празни.
        $html = $this->actingAs($admin)->get("/admin/emails/monthly-report?project={$client->id}")->assertOk()
            ->assertSee('lozata@example.bg')->assertSee('ноември 2026')->assertSee('Ресторант Лозата')->getContent();
        $this->assertStringNotContainsString('Сайтът работи', $html);
        $this->assertStringNotContainsString('Оценка на сайта', $html);
        $this->assertStringContainsString('Наблюдение на сайта: няма данни.', $html);
        $this->assertStringContainsString('Плащане за ноември 2026', $html);

        // С наблюдение, месечна проверка и скорошен отчет: само записаните числа.
        $client->forceFill([
            'monitor_status' => 'up', 'monitor_checked_at' => now(), 'ssl_expires_at' => now()->addDays(90),
            'monthly_check' => true, 'monthly_check_at' => now()->subDays(3),
            'site_check_report' => ['score' => 74, 'checked_at' => now()->subDays(3)->toIso8601String()],
        ])->save();
        $this->actingAs($admin)->get("/admin/emails/monthly-report?project={$client->id}")->assertOk()
            ->assertSee('Сайтът работи без прекъсвания')->assertSee('Оценка на сайта 74 от 100 при проверката от 15.11.2026.');

        // Остарял отчет не се вписва.
        $client->forceFill(['monthly_check_at' => now()->subDays(80), 'site_check_report' => ['score' => 74, 'checked_at' => now()->subDays(80)->toIso8601String()]])->save();
        $this->actingAs($admin)->get("/admin/emails/monthly-report?project={$client->id}")->assertOk()->assertDontSee('Оценка на сайта 74');

        // Без проверка (monthly_check изключена) също не се вписва.
        $client->forceFill(['monthly_check' => false, 'monthly_check_at' => now(), 'site_check_report' => ['score' => 90, 'checked_at' => now()->toIso8601String()]])->save();
        $this->actingAs($admin)->get("/admin/emails/monthly-report?project={$client->id}")->assertOk()->assertDontSee('Оценка на сайта 90');
    }

    public function test_picker_searches_prefills_lists_last_three_and_warns_about_same_template_within_a_week(): void
    {
        $admin = $this->admin();
        $this->travelTo(Carbon::parse('2026-11-18 12:00', 'Europe/Sofia'));
        $client = $this->client();
        $this->client(['name' => 'Друг клиент', 'client_email' => 'drug@example.bg']);

        $this->actingAs($admin)->get('/admin/emails/inquiry-reply?q=lozata')->assertOk()
            ->assertSee('За кой клиент?')->assertSee('project=' . $client->id, false)->assertDontSee('Друг клиент');
        $this->actingAs($admin)->get('/admin/emails/inquiry-reply?q=несъществуващ')->assertOk()->assertSee('Няма клиент с');

        $this->mail($client, 'offer-start', Carbon::parse('2026-10-01 10:00', 'Europe/Sofia'), ['subject' => 'Първа']);
        $this->mail($client, 'demo-site', Carbon::parse('2026-10-05 10:00', 'Europe/Sofia'), ['subject' => 'Втора']);
        $this->mail($client, 'inquiry-reply', Carbon::parse('2026-11-10 10:00', 'Europe/Sofia'), ['subject' => 'Трета', 'project_id' => null]); // само по имейл
        $this->mail($client, 'monthly-report', Carbon::parse('2026-10-31 10:00', 'Europe/Sofia'), ['subject' => 'Четвърта']);

        $html = $this->actingAs($admin)->get("/admin/emails/inquiry-reply?project={$client->id}")->assertOk()
            ->assertSee('Последно изпратено до този клиент')->assertSee('lozata@example.bg')->getContent();
        $this->assertStringContainsString('Трета', $html);
        $this->assertStringContainsString('Четвърта', $html);
        $this->assertStringContainsString('Втора', $html);
        $this->assertStringNotContainsString('Първа', $html); // само последните три
        $this->assertStringNotContainsString('вече е изпратен до този клиент', $html); // inquiry-reply е преди 8 дни

        $this->travelTo(Carbon::parse('2026-11-14 12:00', 'Europe/Sofia')); // преди 4 дни
        $this->actingAs($admin)->get("/admin/emails/inquiry-reply?project={$client->id}")->assertOk()->assertSee('вече е изпратен до този клиент на 10.11.2026');
        $this->actingAs($admin)->get("/admin/emails/offer-active?project={$client->id}")->assertOk()->assertDontSee('вече е изпратен до този клиент');
    }

    public function test_timeline_merges_notes_emails_payments_checks_and_offer_in_order(): void
    {
        $admin = $this->admin();
        $client = $this->client(['source' => 'website', 'lead_channel' => 'Google']);
        $client->forceFill(['created_at' => '2026-09-01 08:00:00'])->save();
        $client->notes()->create(['user_id' => $admin->id, 'kind' => 'call', 'body' => 'Говорихме по телефона']);
        $client->notes()->latest()->first()->forceFill(['created_at' => '2026-09-02 08:00:00'])->save();
        $mail = $this->mail($client, 'offer-start', Carbon::parse('2026-09-03 08:00:00', 'UTC'), ['subject' => 'Оферта за Лозата']);
        $this->mail($client, 'inquiry-reply', Carbon::parse('2026-09-04 08:00:00', 'UTC'), ['subject' => 'Отговор по имейл', 'project_id' => null]);
        ClientPayment::create(['project_id' => $client->id, 'period' => '2026-09', 'amount' => 500, 'paid_on' => '2026-09-05']);
        $client->notes()->create(['user_id' => $admin->id, 'kind' => 'note', 'body' => 'Платено за септември 2026: 500,00 €']);
        $client->forceFill([
            'site_check_report' => ['score' => 61, 'checked_at' => '2026-09-06T08:00:00+00:00'],
            'site_check_offer' => 'fix', 'site_check_offer_at' => '2026-09-07 08:00:00',
            'monitor_alerted_at' => '2026-09-08 08:00:00', 'monitor_status' => 'down', 'monitor_error' => 'Сайтът не отговаря',
        ])->save();

        $items = ClientTimeline::for($client->fresh());
        $this->assertSame(['monitor', 'lead', 'check', 'payment', 'email', 'email', 'note', 'lead'], $items->pluck('type')->all());
        $this->assertSame('Създаден', $items->last()['kind']);
        $this->assertStringContainsString('Запитване от сайта (Google)', $items->last()['text']);
        $this->assertSame('Оценка 61 от 100', $items->firstWhere('type', 'check')['text']);
        $this->assertStringContainsString('Платено за септември 2026: 500,00 €', $items->firstWhere('type', 'payment')['text']);
        $this->assertSame(1, $items->filter(fn ($i) => str_contains($i['text'], 'Платено за'))->count()); // бележката за плащане не се повтаря
        $this->assertStringContainsString('Оправяме трите най-важни проблема', $items->firstWhere('kind', 'Оферта след проверката')['text']);

        $this->actingAs($admin)->get("/admin/projects/{$client->id}")->assertOk()
            ->assertSeeInOrder(['Сайтът не отговаря', 'Оферта след проверката', 'Оценка 61 от 100', 'Платено за септември 2026', 'Отговор по имейл', 'Оферта за Лозата', 'Говорихме по телефона', 'Запитване от сайта'])
            ->assertSee('data-tl-filter="payment"', false)->assertSee('data-tl-filter="monitor"', false);
        $this->assertNotNull($mail->fresh());
    }
}
