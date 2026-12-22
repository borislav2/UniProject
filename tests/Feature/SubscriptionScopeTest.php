<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Support\Subscription\PlanCatalog;
use App\Support\Subscription\PlanScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionScopeTest extends TestCase
{
    use RefreshDatabase;

    private function plan(string $slug): Plan
    {
        return Plan::where('slug', $slug)->firstOrFail();
    }

    private function limits(string $slug, string $locale): array
    {
        return collect(PlanCatalog::limits($this->plan($slug), $locale))->pluck('value', 'label')->all();
    }

    public function test_the_real_limits_in_both_languages(): void
    {
        foreach (['start' => [5, 30], 'business' => [10, 60], 'pro' => [20, 120]] as $slug => [$pages, $minutes]) {
            $this->assertSame("до $pages", $this->limits($slug, 'bg')['Брой страници']);
            $this->assertSame("до $minutes минути", $this->limits($slug, 'bg')['Редакции месечно']);
            $this->assertSame("up to $pages", $this->limits($slug, 'en')['Pages']);
            $this->assertSame("up to $minutes minutes", $this->limits($slug, 'en')['Monthly content updates']);
        }
        $this->assertSame(['1', '1', 'до 2'], array_map(fn ($s) => $this->limits($s, 'bg')['Брой езици'], ['start', 'business', 'pro']));
        $this->assertSame([], PlanCatalog::limits($this->plan('enterprise'), 'bg'));
        $this->assertNull($this->plan('enterprise')->monthly);
    }

    public function test_each_higher_plan_contains_the_lower_one(): void
    {
        foreach (['bg', 'en'] as $locale) {
            $start = PlanCatalog::included($this->plan('start'), $locale);
            $business = PlanCatalog::included($this->plan('business'), $locale);
            $pro = PlanCatalog::included($this->plan('pro'), $locale);
            $this->assertSame([], array_values(array_diff($start, $business)));
            $this->assertSame([], array_values(array_diff($business, $pro)));
            foreach ([$start, $business, $pro] as $list) {
                $this->assertSame($list, array_values(array_unique($list)));
            }
        }
        $summary = PlanCatalog::summary($this->plan('pro'), 'bg');
        $this->assertSame('Всичко от Business', $summary[0]);
        $this->assertContains('Една SEO статия месечно', $summary);
        $this->assertNotContains('Хостинг и SSL сертификат', $summary);
        $this->assertNotContains('Блог', PlanCatalog::included($this->plan('start'), 'bg'));
    }

    public function test_a_list_that_no_longer_contains_the_lower_plan_is_shown_in_full(): void
    {
        $this->plan('business')->update(['features' => ['bg' => ['Само това'], 'en' => ['Only this']]]);
        $this->assertSame('Само това', PlanCatalog::summary($this->plan('business'), 'bg')[0]);
    }

    public function test_filling_again_never_overwrites_the_admin(): void
    {
        $this->assertSame(0, PlanScope::fill());
        $this->plan('start')->update(['features' => ['bg' => ['Моя услуга'], 'en' => []], 'limits' => ['bg' => ['Мой лимит | 3'], 'en' => ['My limit | 3']]]);
        $this->assertSame(1, PlanScope::fill());
        $start = $this->plan('start');
        $this->assertSame(['Моя услуга'], $start->features['bg']);
        $this->assertNotEmpty($start->features['en']);
        $this->assertSame(['Мой лимит | 3'], $start->limits['bg']);
    }

    public function test_the_pages_show_the_scope_and_what_is_not_included(): void
    {
        config(['creatium.catalog' => '2027']);
        foreach (['/paketi' => ['Настройка на Google Search Console', 'Всичко от Start', 'Професионален превод', 'Проект за одобрение', 'Неизползваните минути не се прехвърлят'],
            '/en/packages' => ['Google Search Console setup', 'Everything in Start', 'Professional translation', 'Draft for approval', 'Unused minutes do not carry over'],
            '/llms.txt' => ['Самостоятелни имейл кутии', 'Брой страници до 20']] as $url => $needles) {
            $html = $this->get($url)->assertOk()->getContent();
            foreach ($needles as $needle) {
                $this->assertStringContainsString($needle, $html, "$url $needle");
            }
        }
        $terms = \App\Support\ClientEmails::all()['offer-start']['fields']['subscription_terms']['default'];
        $this->assertStringContainsString('Отделно се договарят', $terms);
        $this->assertStringNotContainsString('Неизползваните минути', json_encode(\App\Support\ClientEmails::all(), JSON_UNESCAPED_UNICODE));
    }

    public function test_the_draft_rules_are_never_shown_in_production(): void
    {
        config(['creatium.catalog' => '2027']);
        $this->app['env'] = 'production';
        $this->assertFalse(PlanCatalog::showRules());
    }

    public function test_no_statement_contradicts_the_scope(): void
    {
        config(['creatium.catalog' => '2027']);
        foreach (['/', '/paketi', '/vaprosi', '/en/faq', '/en/packages'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            foreach (['денонощно', 'around the clock', 'проследяване на всяко', 'tracking of every', 'над 90 снимки'] as $needle) {
                $this->assertStringNotContainsString($needle, $html, "$url $needle");
            }
        }
    }
}
