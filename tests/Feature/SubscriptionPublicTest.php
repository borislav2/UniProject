<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Project;
use App\Support\Admin\DealValue;
use App\Support\Subscription\PlanCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPublicTest extends TestCase
{
    use RefreshDatabase;

    private function on(): void
    {
        config(['creatium.design' => 'g', 'creatium.catalog' => '2027']);
    }

    private function text(string $html): string
    {
        $html = preg_replace('#<(script|style)\b.*?</\1>#su', ' ', $html);

        return str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));
    }

    private function plan(string $slug): Plan
    {
        return Plan::where('slug', $slug)->firstOrFail();
    }

    public function test_the_three_standard_plans_are_calculated_monthly_yearly_and_with_buyout(): void
    {
        $expected = [
            // slug => [12 m, 24 m, 36 m monthly, 36 m yearly, buyout monthly, buyout yearly]
            'start' => [468, 936, 1404, 1170, 717, 639],
            'business' => [948, 1896, 2844, 2370, 1447, 1289],
            'pro' => [1788, 3576, 5364, 4470, 2687, 2389],
        ];
        foreach ($expected as $slug => [$m12, $m24, $m36, $y36, $buyMonthly, $buyYearly]) {
            $plan = $this->plan($slug);
            $this->assertSame($m12, PlanCatalog::quote($plan, 'monthly', 12, false)['total']);
            $this->assertSame($m24, PlanCatalog::quote($plan, 'monthly', 24, false)['total']);
            $this->assertSame($m36, PlanCatalog::quote($plan, 'monthly', 36, false)['total']);
            $yearly = PlanCatalog::quote($plan, 'yearly', 36, false);
            $this->assertSame($y36, $yearly['total']);
            $this->assertSame($m36 - $y36, $yearly['saving']);
            // The buyout stops the subscription at the minimum term, whatever period was chosen.
            foreach ([12, 24, 36] as $months) {
                $this->assertSame($buyMonthly, PlanCatalog::quote($plan, 'monthly', $months, true)['total']);
                $this->assertSame($buyYearly, PlanCatalog::quote($plan, 'yearly', $months, true)['total']);
            }
        }
    }

    public function test_enterprise_has_no_price_anywhere(): void
    {
        $this->assertNull(PlanCatalog::quote($this->plan('enterprise'), 'monthly', 24, false));
        $this->assertSame([], array_filter(array_keys(PlanCatalog::matrix()), fn ($k) => str_starts_with($k, 'enterprise')));
        $this->on();
        $this->assertNotContains('Enterprise', array_column(PlanCatalog::schema()['itemListElement'], 'name'));
    }

    public function test_the_legacy_catalog_is_the_default_and_unchanged(): void
    {
        config(['creatium.design' => 'g']);
        foreach (['/', '/paketi'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            foreach (['g-sub-', 'plan_slug', 'от €39', 'kalkulator'] as $new) {
                $this->assertStringNotContainsString($new, $html, "$url $new");
            }
        }
        $this->get('/paketi')->assertSee('Изграждане');
    }

    public function test_the_new_pages_in_both_languages_show_only_the_new_prices(): void
    {
        $this->on();
        foreach (['/paketi', '/en/packages', '/', '/en'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/€\s?(200|400|600)(?![\d\s.,]*\d)/u', str_replace("\u{00A0}", ' ', $this->text($html)), $url);
            $this->assertStringContainsString('39', $html);
        }

        $bg = $this->text($this->get('/paketi')->getContent());
        foreach (['€39', '€79', '€149', '€249', '€499', '€899', 'Колко ще ми струва сайтът?', 'Индивидуална оферта', 'Общо за 12 месеца'] as $needle) {
            $this->assertStringContainsString($needle, $bg);
        }
        $this->assertStringContainsString('What will my website cost?', $this->text($this->get('/en/packages')->getContent()));
        $this->assertStringContainsString('Изработка на уебсайт от €39 на месец', preg_replace('/\s+/u', ' ', $this->text($this->get('/')->getContent())));
    }

    public function test_the_new_texts_keep_the_copy_rule(): void
    {
        $this->on();
        foreach (['creatium', 'creatium_en'] as $file) {
            $block = config("$file.subscription");
            array_walk_recursive($block, function ($text) {
                $this->assertDoesNotMatchRegularExpression('/[–—]|\s-\s/u', $text);
                $this->assertStringNotContainsString(':', preg_replace('/:(price|months|plan)\b/', '', $text));
            });
        }
    }

    public function test_a_price_changed_in_the_admin_reaches_the_pages_and_the_calculator(): void
    {
        $this->on();
        $this->plan('start')->update(['monthly' => 45, 'buyout_price' => 300]);

        $this->assertStringContainsString('от €45 на месец', preg_replace('/\s+/u', ' ', $this->text($this->get('/')->getContent())));
        $this->assertStringContainsString('€540', $this->text($this->get('/paketi')->getContent()));
        $this->assertSame(840, PlanCatalog::quote($this->plan('start'), 'monthly', 24, true)['total']);
    }

    public function test_the_form_takes_a_plan_by_slug(): void
    {
        $this->on();
        $this->get('/paketi?plan=pro')->assertSee('name="plan_slugs[]" value="pro" checked', false);

        $this->post('/kontakti', ['form' => 'g', 'name' => 'Тест', 'email' => 'test@example.com', 'plan_slugs' => ['business'], 'consent' => '1'])
            ->assertSessionHasNoErrors();
        $lead = Project::latest('id')->first();
        $this->assertSame('Оферта за Business', $lead->service);
        $this->assertSame(79, DealValue::suggestion($lead));
        $this->assertSame(400, DealValue::suggestion(new Project(['service' => 'Оферта за Pro Ускорение'])));
    }
}
