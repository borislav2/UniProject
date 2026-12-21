<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use App\Support\CaseStudies;
use App\Support\Seo\Snippet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO phase 1 (21.12.2026): case study pages of the two real projects. */
class CaseStudyTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_exist_in_both_languages_and_designs_with_the_seo_basics(): void
    {
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            foreach (['pokrivi-burgas' => ['/proekti/pokrivi-burgas', '/en/projects/pokrivi-burgas'], 'lasepro' => ['/proekti/lasepro', '/en/projects/lasepro']] as $slug => [$bg, $en]) {
                foreach ([$bg, $en] as $path) {
                    $html = $this->get($path)->assertOk()->getContent();
                    $this->assertSame(1, substr_count($html, '<h1'), $path);
                    $this->assertStringContainsString('<link rel="canonical" href="'.url($path).'">', $html);
                    $this->assertStringContainsString('hreflang="bg" href="'.url($bg).'"', $html);
                    $this->assertStringContainsString('hreflang="en" href="'.url($en).'"', $html);
                    $this->assertStringContainsString('BreadcrumbList', $html);
                    $this->assertStringContainsString('index, follow', $html);
                    $this->assertStringNotContainsString('class="g-cs-results"', $html, 'no results block without real numbers');
                    $this->assertStringContainsString('href="'.CaseStudies::find($slug)['url'].'"', $html);
                }
            }
        }
        $this->get('/proekti/nqma-takava')->assertNotFound();
        $this->get('/en/projects/lasepro')->assertSee('What the website includes', false)->assertDontSee('Какво включва сайтът', false);
    }

    public function test_results_show_only_when_real_numbers_exist(): void
    {
        config(['creatium.case_studies.lasepro.results' => [['value' => '12', 'text' => 'Реално измерено нещо']]]);
        config(['creatium.design' => 'g']);
        $this->get('/proekti/lasepro')->assertOk()->assertSee('g-cs-results', false)->assertSee('Реално измерено нещо');
    }

    public function test_sitemap_lists_them_with_alternates_and_texts_follow_the_rules(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        foreach (['/proekti/pokrivi-burgas', '/en/projects/pokrivi-burgas', '/proekti/lasepro', '/en/projects/lasepro'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml);
        }
        foreach (['bg', 'en'] as $locale) {
            foreach (CaseStudies::slugs() as $slug) {
                $study = CaseStudies::find($slug, $locale);
                $this->assertLessThanOrEqual(560, Snippet::width($study['seo_title'], 20), "$slug $locale title");
                $this->assertLessThanOrEqual(985, Snippet::width($study['seo_description'], 14), "$slug $locale description");
                $this->assertGreaterThanOrEqual(70, mb_strlen($study['seo_description']));
                $texts = array_diff_key($study, array_flip(['url', 'image', 'match', 'slug', 'industry_page', 'services']));
                $flat = implode("\n", array_map(fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v, $texts));
                $flat = preg_replace('/\bpokrivi-burgas\.eu\b|\blasepro\.bg\b/', '', $flat);
                $this->assertDoesNotMatchRegularExpression('/[–—]|\s-\s/u', $flat);
                // the only colons allowed are the ones JSON adds around keys and pairs
                $this->assertStringNotContainsString(':', implode("\n", array_map(fn ($v) => is_array($v) ? implode(' ', array_map(fn ($x) => is_array($x) ? implode(' ', $x) : $x, $v)) : $v, $texts)));
            }
        }
    }

    public function test_the_public_project_gets_a_link_to_its_case_study_and_private_data_never_shows(): void
    {
        config(['creatium.design' => 'g']);
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Уебсайт']);
        Project::create([
            'name' => 'Lasepro', 'description' => 'Публичен текст.', 'website_url' => 'https://www.lasepro.bg', 'status' => 'Completed', 'is_public' => true,
            'start_date' => '2026-01-01', 'end_date' => '2026-02-01', 'category_id' => $category->id, 'manager' => $user->name,
            'monthly_fee' => 999, 'client_email' => 'tajno@example.com', 'notes' => 'Вътрешна бележка',
        ]);
        $this->get('/proekti')->assertOk()->assertSee('href="'.url('/proekti/lasepro').'"', false);
        $html = $this->get('/proekti/lasepro')->assertOk()->getContent();
        foreach (['999', 'tajno@example.com', 'Вътрешна бележка'] as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }
    }

    public function test_the_construction_page_leads_with_the_real_project_and_keeps_the_demo_as_an_extra(): void
    {
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            $html = $this->get('/izrabotka-na-sait-za-stroitelna-firma')->assertOk()->getContent();
            $this->assertStringContainsString('Реален сайт на покривна фирма', $html);
            $this->assertStringContainsString('href="'.url('/proekti/pokrivi-burgas').'"', $html);
            $this->assertStringContainsString('Заявка за оглед със снимка', $html);
            $this->assertStringContainsString('Още един пример за строителна фирма', $html);
            $this->assertStringContainsString('/demo/pokrivi', $html);
            $this->assertStringContainsString('Покривни екипи', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringNotContainsString('Реален сайт на покривна фирма', $this->get('/izrabotka-na-sait-za-restorant')->getContent());
        }
    }
}
