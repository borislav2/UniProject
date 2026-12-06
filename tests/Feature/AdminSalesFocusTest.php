<?php

namespace Tests\Feature;

use App\Models\LinkedinProspect;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\Project;
use App\Models\ProjectNote;
use App\Models\Role;
use App\Models\User;
use App\Support\Admin\DealValue;
use App\Support\Admin\FirstClients;
use App\Support\Admin\SalesMetrics;
use App\Support\Admin\SystemHealth;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** ADMIN-PLAN 0.1 (метрики), 0.2 (готовност), 0.3 (цел „Първите клиенти“) и 2.2 (стойност на сделката). */
class AdminSalesFocusTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $profile = 'all', string $name = 'Владимир'): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => $name, 'profile' => $profile]);
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));

        return $user;
    }

    private function lead(array $attrs = []): Project
    {
        $this->seed(CategorySeeder::class);

        return Project::create($attrs + [
            'name' => 'Фирма ' . uniqid(), 'description' => 'x', 'start_date' => now(), 'status' => 'Planning', 'manager' => 'x',
            'category_id' => \App\Models\Category::value('id'), 'source' => 'website', 'stage' => 'new', 'stage_changed_at' => now(),
        ]);
    }

    // ---- 0.1 ----

    public function test_outreach_lead_counts_in_this_month_by_source_and_in_response_time(): void
    {
        $user = $this->person();
        $web = $this->lead(['source' => 'website']);
        $out = $this->lead(['source' => 'outreach', 'stage' => 'contacted']);
        $out->notes()->create(['user_id' => $user->id, 'kind' => 'call', 'body' => 'Говорихме']);
        // Проект без етап не е запитване.
        $this->lead(['source' => 'admin', 'stage' => null]);

        $months = SalesMetrics::months();
        $this->assertSame(2, $months['this']['leads']);
        $this->assertSame(1, $months['this']['contacted']);
        $this->assertSame(1, $months['this']['sources']['website']['total']);
        $this->assertSame(1, $months['this']['sources']['outreach']['total']);

        $response = SalesMetrics::responseTime();
        $this->assertSame(1, $response['answered']);
        $this->assertSame(1, $response['waiting']);

        $this->actingAs($user)->get('/admin')->assertOk()
            ->assertSee('Нови запитвания по източник', false)
            ->assertSee('Писма, обаждания и LinkedIn', false);
    }

    // ---- 0.2 ----

    public function test_readiness_card_lists_what_is_missing_without_secrets(): void
    {
        config([
            'creatium.outreach.from_address' => null, 'mail.mailers.outreach.host' => null,
            'services.serper.key' => 'sk-secret-123', 'creatium.outreach.autopilot.enabled' => false,
            'creatium.site_check.followups.enabled' => false, 'creatium.google_reviews.count' => 0,
        ]);
        $rows = collect(SystemHealth::salesReadiness())->keyBy('name');
        $this->assertCount(7, $rows);
        $this->assertFalse($rows['Поща за първите писма']['ok']);
        $this->assertStringContainsString('OUTREACH_MAIL_', $rows['Поща за първите писма']['fix']);
        $this->assertTrue($rows['Търсене в Google Maps']['ok']);
        $this->assertFalse($rows['Автопилот']['ok']);
        $this->assertFalse($rows['Писма след проверка на сайт']['ok']);
        $this->assertFalse($rows['Отзиви в Google']['ok']);

        config(['creatium.google_reviews.count' => 12, 'creatium.site_check.followups.enabled' => true]);
        $rows = collect(SystemHealth::salesReadiness())->keyBy('name');
        $this->assertTrue($rows['Отзиви в Google']['ok']);
        $this->assertTrue($rows['Писма след проверка на сайт']['ok']);

        $html = $this->actingAs($this->person())->get('/admin/zdrave')->assertOk()->assertSee('Готовност за продажби', false)->getContent();
        $this->assertStringNotContainsString('sk-secret-123', $html);
    }

    // ---- 0.3 ----

    public function test_today_shows_a_link_until_a_goal_is_set(): void
    {
        $user = $this->person();
        $this->actingAs($user)->get('/admin/dnes')->assertOk()->assertSee('data-first-clients-empty', false)->assertSee('Задайте цел', false);
    }

    public function test_goal_form_saves_and_today_counts_this_week(): void
    {
        $user = $this->person('sales');
        $other = User::factory()->create(['name' => 'Борислав']);

        $this->actingAs($user)->get('/admin/dnes/tsel')->assertOk();
        $this->put('/admin/dnes/tsel', [
            'subscriptions' => 3, 'target_date' => now()->addMonths(2)->toDateString(), 'start_date' => now()->subDays(10)->toDateString(),
            'weekly' => [$user->id => ['emails' => 20, 'calls' => 40, 'linkedin' => 15, 'checks' => 5], $other->id => ['emails' => 0]],
        ])->assertRedirect('/admin/dnes');
        $this->assertSame(3, FirstClients::settings()['subscriptions']);
        $this->assertSame(40, FirstClients::settings()['weekly'][$user->id]['calls']);

        // Направено тази седмица (и едно от миналата седмица, което не се брои).
        OutreachProspect::create(['email' => 'a@a.bg', 'status' => 'sent'])->forceFill(['sent_at' => now(), 'approved_by' => $user->id])->save();
        OutreachProspect::create(['email' => 'b@a.bg', 'status' => 'sent'])->forceFill(['sent_at' => now()->subDays(20), 'approved_by' => $user->id])->save();
        OutreachCall::create(['external_id' => 'c1', 'name' => 'X', 'phone' => '0888111222', 'status' => 'interested'])->forceFill(['called_at' => now(), 'called_by' => $user->id])->save();
        OutreachCall::create(['external_id' => 'c2', 'name' => 'Y', 'phone' => '0888111223', 'status' => 'no_answer'])->forceFill(['called_at' => now(), 'called_by' => $user->id])->save();
        LinkedinProspect::create(['profile_url' => 'https://linkedin.com/in/x', 'name' => 'Х'])->forceFill(['invited_at' => now(), 'invited_by' => $other->id])->save();

        $this->travelTo(now()->startOfWeek()->addDays(2)->setTime(12, 0));
        $done = FirstClients::done($user->id);
        $this->assertSame(['emails' => 1, 'calls' => 2, 'linkedin' => 0, 'checks' => 1], $done);
        $this->assertSame(1, FirstClients::done(null)['linkedin']);
        $this->travelBack();

        $this->get('/admin/dnes?user=all')->assertOk()->assertSee('data-first-clients', false)->assertSee('Първите клиенти', false)->assertSee('Целият екип', false)->assertDontSee('data-first-clients-empty', false);
    }

    public function test_goal_progress_counts_subscribers_signed_since_start(): void
    {
        $old = $this->lead(['stage' => 'won', 'monthly_fee' => 500, 'stage_changed_at' => now()->subDays(40)]);
        $won = $this->lead(['stage' => 'won', 'monthly_fee' => 500, 'stage_changed_at' => now()->subDays(2)]);
        $direct = $this->lead(['source' => 'admin', 'stage' => null, 'monthly_fee' => 800]);
        $this->lead(['stage' => 'won', 'monthly_fee' => 0]); // без абонамент
        $this->lead(['stage' => 'offer', 'monthly_fee' => 500]); // още не е спечелен

        $this->assertSame(2, FirstClients::signed(now()->subDays(10)->toDateString()));
        $this->assertSame(3, FirstClients::signed(now()->subDays(60)->toDateString()));
    }

    // ---- 2.2 ----

    public function test_suggestion_comes_from_the_package_and_is_not_stored(): void
    {
        $user = $this->person();
        $lead = $this->lead(['service' => 'Оферта за Pro Ускорение']);
        $this->assertSame(800, DealValue::suggestion($lead));
        $this->assertSame(500, DealValue::suggestion($this->lead(['service' => 'Оферта: Стартов двигател'])));
        $this->assertSame(500, DealValue::suggestion($this->lead(['service' => 'Оферта за Pro Ускорение, Core Изграждане'])));
        $this->assertSame(1200, DealValue::suggestion($this->lead(['service' => 'Оферта за Enterprise Партньорство'])));
        $this->assertNull(DealValue::suggestion($this->lead(['service' => 'Google реклама'])));

        $this->actingAs($user)->get('/admin/inquiries')->assertOk()->assertSee('По пакета: €800', false);
        $this->assertNull($lead->fresh()->expected_monthly);

        // Записва се само това, което екипът въведе; без полето във формата сумата не се пипа.
        $this->patch(route('admin.projects.pipeline', $lead), ['stage' => 'contacted', 'expected_monthly' => '650'])->assertRedirect();
        $this->assertSame(650, $lead->fresh()->expected_monthly);
        $this->patch(route('admin.projects.pipeline', $lead), ['stage' => 'offer'])->assertRedirect();
        $this->assertSame(650, $lead->fresh()->expected_monthly);
        $this->patch(route('admin.projects.pipeline', $lead), ['stage' => 'offer', 'expected_monthly' => ''])->assertRedirect();
        $this->assertNull($lead->fresh()->expected_monthly);
    }

    public function test_dashboard_sums_expected_value_of_open_leads_by_stage(): void
    {
        $this->lead(['stage' => 'new', 'expected_monthly' => 500]);
        $this->lead(['stage' => 'new', 'expected_monthly' => 300, 'source' => 'outreach']);
        $this->lead(['stage' => 'offer', 'expected_monthly' => 800]);
        $this->lead(['stage' => 'won', 'expected_monthly' => 1200]);
        $this->lead(['stage' => 'contacted']);

        $pipeline = SalesMetrics::pipeline();
        $this->assertSame(['new' => 800, 'contacted' => 0, 'offer' => 800], $pipeline['value']);
        $this->assertSame(1600, $pipeline['value_total']);
        $this->assertSame(1, $pipeline['without_value']);

        $this->actingAs($this->person())->get('/admin')->assertOk()->assertSee('data-deal-value', false)->assertSee('€1 600', false);
    }

    public function test_pending_steps_are_sorted_by_value_then_time(): void
    {
        $day = now('Europe/Sofia')->setTime(10, 0)->utc();
        $this->lead(['name' => 'Без Сума Рано', 'stage' => 'contacted', 'read_at' => now(), 'next_action' => 'a', 'next_action_at' => $day->copy()->subDay()]);
        $this->lead(['name' => 'Малка Сума', 'stage' => 'contacted', 'read_at' => now(), 'next_action' => 'a', 'next_action_at' => $day->copy()->subHours(5), 'expected_monthly' => 500]);
        $this->lead(['name' => 'Голяма Сума Късно', 'stage' => 'contacted', 'read_at' => now(), 'next_action' => 'a', 'next_action_at' => now('Europe/Sofia')->endOfDay()->subMinute()->utc(), 'expected_monthly' => 1200]);

        $html = $this->actingAs($this->person('sales'))->get('/admin/dnes')->assertOk()->getContent();
        $block = substr($html, strpos($html, 'Следващи стъпки за днес'));
        $this->assertLessThan(strpos($block, 'Малка Сума'), strpos($block, 'Голяма Сума Късно'));
        $this->assertLessThan(strpos($block, 'Без Сума Рано'), strpos($block, 'Малка Сума'));
    }
}
