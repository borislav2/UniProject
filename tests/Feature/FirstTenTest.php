<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\Subscription\FirstTenReport;
use App\Support\Subscription\PlanCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FirstTenTest extends TestCase
{
    use RefreshDatabase;

    private function on(): void
    {
        config(['creatium.design' => 'g', 'creatium.catalog' => '2027']);
    }

    private function send(array $over = [])
    {
        return $this->from('/paketi')->post('/kontakti', $over + [
            'form' => 'g', 'name' => 'Тест', 'email' => 'test@example.com', 'business_about' => 'Ремонт на покриви',
            'plan_slug' => 'business', 'billing_cycle' => 'yearly', 'consent' => '1',
        ]);
    }

    public function test_the_catalog_flag_alone_cannot_publish_in_production(): void
    {
        $this->on();
        $this->assertTrue(PlanCatalog::active());
        $this->app['env'] = 'production';
        $this->assertFalse(PlanCatalog::TERMS_APPROVED);
        $this->assertFalse(PlanCatalog::active());
    }

    public function test_every_plan_and_period_reaches_the_lead(): void
    {
        $this->on();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach (['start', 'business', 'pro', 'enterprise'] as $slug) {
            foreach (['monthly', 'yearly'] as $cycle) {
                $this->send(['plan_slug' => $slug, 'billing_cycle' => $cycle, 'email' => "$slug-$cycle@example.com"])->assertSessionHasNoErrors();
                $lead = Project::latest('id')->first();
                $this->assertSame([$slug, $cycle, '2027'], [$lead->plan_slug, $lead->billing_cycle, $lead->price_catalog]);
                $this->assertStringContainsString('Ремонт на покриви', $lead->description);
            }
        }
        $this->assertSame(8, Project::count());
    }

    public function test_the_choice_is_preselected_and_nothing_is_chosen_without_one(): void
    {
        $this->on();
        $this->get('/paketi?plan=business&billing=yearly')
            ->assertSee('name="plan_slug" value="business" checked', false)->assertSee('name="billing_cycle" value="yearly" checked', false);
        $this->get('/paketi?plan=nothing&price=1')->assertDontSee('name="plan_slug" value="pro" checked', false)->assertDontSee('name="plan_slug" value="business" checked', false);
        $this->get('/paketi?paket=1')->assertSee('name="plan_slug" value="unsure" checked', false)->assertSee('name="legacy_package" value="1"', false);
    }

    public function test_validation_keeps_what_was_typed_and_an_invalid_slug_is_refused(): void
    {
        $this->on();
        $this->send(['plan_slug' => 'gold'])->assertSessionHasErrors('plan_slug')->assertSessionHasInput('business_about');
        $this->send(['email' => '', 'phone' => ''])->assertSessionHasErrors('email');
        $this->send(['business_about' => ''])->assertSessionHasErrors('business_about');
        $this->assertSame(0, Project::count());

        $this->send(['email' => '', 'phone' => '0888123456'])->assertSessionHasNoErrors();
        $this->assertNull(Project::first()->client_email);
    }

    public function test_an_old_link_keeps_the_old_package_name_and_picks_no_price(): void
    {
        $this->on();
        $this->send(['plan_slug' => 'unsure', 'legacy_package' => '1'])->assertSessionHasNoErrors();
        $lead = Project::first();
        $this->assertNull($lead->plan_slug);
        $this->assertStringContainsString('Pro Ускорение', $lead->description);
    }

    public function test_a_double_send_makes_one_lead_and_success_promises_no_time(): void
    {
        $this->on();
        $this->send()->assertSessionHas('success', 'Получихме запитването ви. Ще се свържем с вас, за да уточним какво трябва да прави сайтът.');
        $this->send()->assertSessionHasNoErrors();
        $this->assertSame(1, Project::count());
        // The thank you box replaces the form and repeats nothing the visitor typed.
        $this->assertStringNotContainsString('test@example.com', $this->get('/paketi')->getContent());
    }

    public function test_the_legacy_form_is_unchanged(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/paketi')->getContent();
        foreach (['business_about', 'plan_slug', 'billing_cycle'] as $new) {
            $this->assertStringNotContainsString($new, $html);
        }
    }

    public function test_the_home_and_the_packages_page_show_the_new_texts(): void
    {
        $this->on();
        $home = preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($this->get('/')->getContent()))));
        foreach (['Фирмен сайт от €39 на месец', 'общо от €468', 'Откупуване по избор след срока за €249.', 'Вече имате сайт? Проверете го безплатно'] as $needle) {
            $this->assertStringContainsString($needle, $home);
        }
        $this->assertStringNotContainsString('Без първоначална такса', $home);
        $this->get('/paketi')->assertSee('Кой сайт е подходящ за вашия бизнес?')->assertSee('За самостоятелен специалист')->assertDontSee('Първите 10 бизнеса');
        $this->assertStringContainsString('A business website from', preg_replace('/\s+/u', ' ', strip_tags($this->get('/en')->getContent())));
        config(['creatium.launch_offer' => true]);
        $this->get('/paketi')->assertSee('Първите 10 бизнеса');
    }

    public function test_the_report_counts_clients_by_a_permanent_id_and_money_after_refunds(): void
    {
        $row = fn (array $over) => $over + ['client_id' => 'A', 'plan_slug' => 'start', 'billing_cycle' => 'monthly', 'paid_on' => '2027-01-10', 'amount' => 39];
        $count = fn (array $rows) => FirstTenReport::compute($rows, '2027-01-01', '2027-03-31');

        // One client, two payments.
        $this->assertSame([1, 78.0], array_values(array_intersect_key($count([$row([]), $row(['paid_on' => '2027-02-10'])]), ['clients' => 1, 'money' => 1])));
        // Two clients with the same name are two ids; rows without an id are not guessed.
        $this->assertSame(2, $count([$row([]), $row(['client_id' => 'B'])])['clients']);
        $this->assertSame([0, 1], [$count([$row(['client_id' => null])])['clients'], $count([$row(['client_id' => null])])['without_id']]);
        // A yearly payment is one receipt with a monthly equivalent.
        $yearly = $count([$row(['plan_slug' => 'business', 'billing_cycle' => 'yearly', 'amount' => 790])]);
        $this->assertSame([790.0, 65.83], [$yearly['money'], $yearly['rows'][0]['monthly_equivalent']]);
        // An old client, a legacy plan, a test record and a fully refunded payment do not count.
        foreach ([[$row(['paid_on' => '2026-05-01']), $row([])], [$row(['plan_slug' => 'legacy-pro'])], [$row(['is_test' => true])], [$row(['refunded' => 39])]] as $rows) {
            $this->assertSame(0, $count($rows)['clients']);
        }
    }

    public function test_the_report_screen_is_for_admins_only_and_offers_are_not_clients(): void
    {
        $user = function (string $slug) {
            $u = User::factory()->create();
            $u->roles()->attach(Role::firstOrCreate(['slug' => $slug], ['name' => $slug])->id);

            return $u;
        };
        $this->actingAs($user('developer'))->get(route('admin.first-ten'))->assertForbidden();
        $this->actingAs($user('admin'))->get(route('admin.first-ten'))->assertOk()->assertSee('Още няма клиент с платен годишен план.')->assertDontSee('МАКЕТ');
    }
}
