<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OutreachProspect;
use App\Models\Project;
use App\Models\Role;
use App\Models\SeoKeyword;
use App\Models\User;
use App\Support\Seo\IcpKeywords2026;
use App\Support\Seo\SiteStudy;
use App\Support\Seo\Snippet;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** „Какво открихме в проверените сайтове“: числа само от реални отчети, без имена, минимум 30 сайта, бранш от 20. Плюс ключовите думи на клиента. */
class SiteStudyTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
        SiteStudy::flush();
    }

    private function report(string $domain, array $issueKeys = [], int $score = 70, ?string $at = null): array
    {
        return [
            'domain' => $domain, 'score' => $score, 'home_score' => $score, 'sent' => true, 'checks' => [],
            'crawl' => ['pages' => 10, 'analyzed' => 10, 'limit' => 40, 'limited' => false],
            'issues' => array_map(fn ($key) => ['key' => $key, 'severity' => \App\Support\SiteCheck\IssueCatalog::severity($key), 'count' => 3, 'examples' => []], $issueKeys),
            'checked_at' => $at ?? now()->subDays(3)->toIso8601String(),
        ];
    }

    private function lead(string $domain, array $issueKeys = [], int $score = 70, ?string $at = null): Project
    {
        $project = Project::create([
            'name' => 'Проверка ' . ++$this->n, 'description' => 'x', 'start_date' => now(), 'status' => 'Planning', 'manager' => 'x',
            'category_id' => Category::value('id'), 'source' => 'website', 'service' => 'Проверка на сайт',
        ]);
        $project->forceFill(['site_check_report' => $this->report($domain, $issueKeys, $score, $at)])->save();

        return $project;
    }

    private function prospect(string $domain, string $industry, array $issueKeys = []): OutreachProspect
    {
        $p = OutreachProspect::create([
            'email' => 'info@' . $domain, 'company' => 'Фирма ' . ++$this->n, 'website' => 'https://' . $domain, 'email_status' => 'published',
            'status' => 'new', 'country' => 'bg', 'language' => 'bg', 'industry' => $industry,
        ]);
        $p->forceFill(['site_report' => $this->report($domain, $issueKeys), 'site_report_at' => now()->subDay()])->save();

        return $p;
    }

    private function fill(int $count, string $prefix = 'klient'): void
    {
        for ($i = 1; $i <= $count; $i++) {
            // Every third site has no title, every second has no H1, one in ten has a notice only.
            $keys = array_values(array_filter([$i % 3 === 0 ? 'no_title' : null, $i % 2 === 0 ? 'no_h1' : null, 'llms_missing']));
            $this->lead("{$prefix}{$i}.bg", $keys);
        }
    }

    private function gDesign(): void
    {
        config(['creatium.design' => 'g']);
    }

    public function test_page_is_404_and_out_of_the_sitemap_under_the_minimum(): void
    {
        $this->fill(SiteStudy::MIN_SITES - 1);

        $this->assertSame(SiteStudy::MIN_SITES - 1, SiteStudy::sites());
        $this->get('/izsledvane-na-saitove')->assertNotFound();
        $this->get('/en/website-study')->assertNotFound();
        $this->assertStringNotContainsString('izsledvane', $this->get('/sitemap.xml')->getContent());
        $this->assertStringNotContainsString('website-study', $this->get('/sitemap.xml')->getContent());
        $this->assertStringNotContainsString('izsledvane', $this->get('/llms-full.txt')->getContent());
    }

    public function test_one_report_per_domain_the_latest_and_failed_reports_do_not_count(): void
    {
        $this->fill(5);
        $this->lead('www.klient1.bg', ['title_length'], 40, now()->addDay()->toIso8601String());
        $this->lead('https://KLIENT2.bg/', [], 90, now()->subYear()->toIso8601String());
        $this->prospect('klient3.bg', 'restaurant', ['no_title']);
        $extra = $this->lead('boom.bg');
        $extra->forceFill(['site_check_report' => ['domain' => 'boom.bg', 'failed' => true, 'checked_at' => now()->toIso8601String()]])->save();

        $study = SiteStudy::compute();
        $this->assertSame(5, $study['sites'], 'www, case, trailing slash and the prospect of klient3 are the same sites');
        $this->assertSame(1, array_sum(array_map(fn ($r) => $r['key'] === 'title_length' ? $r['sites'] : 0, $study['top'])), 'the later report of klient1 wins');
    }

    public function test_page_shows_rounded_shares_areas_and_method_but_no_domain_in_both_designs_and_languages(): void
    {
        $this->fill(30);
        $this->lead('mnogo-tajno-ime.bg', ['no_title']);

        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            foreach (['/izsledvane-na-saitove', '/en/website-study'] as $path) {
                $html = $this->get($path)->assertOk()->getContent();
                $en = str_starts_with($path, '/en');
                $this->assertSame(1, preg_match_all('#<h1\b#', $html));
                $this->assertStringContainsString($en ? 'What we found in the websites we checked' : 'Какво открихме в проверените сайтове', $html);
                $this->assertStringContainsString('31', $html, 'the number of sites');
                // Titles without a count in brackets; shares as whole percents (11 of 31 sites miss a title = 35%).
                $this->assertStringContainsString($en ? 'Pages without a Google title' : 'Страници без заглавие за Google', $html);
                $this->assertMatchesRegularExpression('/\b35%/', $html);
                $this->assertDoesNotMatchRegularExpression('/\d\.\d+%/', $html);
                // The notice (llms.txt) is not ranked; the five areas are listed.
                $this->assertStringNotContainsString('llms.txt', strip_tags($html));
                $this->assertStringContainsString($en ? 'How it was done' : 'Как е направено', $html);
                // Privacy: no domain of any checked site, nothing like a site address in the body text.
                $this->assertStringNotContainsString('klient1.bg', $html);
                $this->assertStringNotContainsString('mnogo-tajno-ime', $html);
                $this->assertStringNotContainsString('.bg/', strip_tags($html));
                $this->assertStringContainsString('"@type":"Dataset"', $html);
                $this->assertStringNotContainsString('klient', explode('"@type":"Dataset"', $html)[1] ?? '');
                $this->assertStringContainsString('<link rel="canonical"', $html);
                $this->assertSame('ok', Snippet::titleState(\Illuminate\Support\Str::of(site('site_study.seo_title'))->toString()), $path);
                $this->assertSame('ok', Snippet::descriptionState(site('site_study.seo_description')), $path);
            }
        }
        // No industry block: nobody has an industry.
        $this->assertStringNotContainsString('По браншове', $this->get('/izsledvane-na-saitove')->getContent());
    }

    public function test_industry_block_appears_only_with_20_sites_in_that_industry(): void
    {
        $this->fill(30);
        for ($i = 1; $i <= 19; $i++) {
            $this->prospect("salon{$i}.bg", 'beauty', ['no_og']);
        }
        for ($i = 1; $i <= 20; $i++) {
            $this->prospect("hotel{$i}.bg", 'hotel', ['no_schema']);
        }
        $this->gDesign();

        $study = SiteStudy::compute();
        $this->assertCount(1, $study['industries']);
        $this->assertSame('hotel', $study['industries'][0]['key']);
        $this->assertSame(20, $study['industries'][0]['sites']);
        $this->assertSame(19, $study['industry_counts']['beauty']);

        $html = $this->get('/izsledvane-na-saitove')->assertOk()->getContent();
        $this->assertStringContainsString('По браншове', $html);
        $this->assertStringContainsString('Хотели и къщи за гости', $html);
        $this->assertStringNotContainsString('Козметични салони', $html);
        $this->assertStringNotContainsString('hotel1.bg', $html);
        $en = $this->get('/en/website-study')->assertOk()->getContent();
        $this->assertStringContainsString('Hotels and guest houses', $en);
    }

    public function test_partner_agencies_never_make_an_industry_block(): void
    {
        $this->fill(30);
        for ($i = 1; $i <= 25; $i++) {
            $this->prospect("agency{$i}.bg", 'web_agency', ['no_og']);
        }

        $this->assertSame([], SiteStudy::compute()['industries']);
    }

    public function test_sitemap_llms_full_and_copy_rule_with_enough_sites(): void
    {
        $this->fill(30);
        $this->gDesign();

        $sitemap = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString('<loc>http://localhost/izsledvane-na-saitove</loc>', $sitemap);
        $this->assertStringContainsString('<loc>http://localhost/en/website-study</loc>', $sitemap);
        $this->assertStringContainsString('hreflang="en"', $sitemap);

        $full = $this->get('/llms-full.txt')->getContent();
        $this->assertStringContainsString('http://localhost/izsledvane-na-saitove', $full);
        $this->assertStringNotContainsString('klient', $full);
        $this->assertStringContainsString('http://localhost/en/website-study', $this->get('/en/llms-full.txt')->getContent());

        $offences = [];
        foreach (['/izsledvane-na-saitove', '/en/website-study', '/llms-full.txt'] as $path) {
            $body = $this->get($path)->getContent();
            $text = str_ends_with($path, '.txt') ? $body : PlainCopyTest::visibleText($body);
            if (str_ends_with($path, '.txt')) {
                // Only the study section is ours here; the rest of the file is checked by its own tests.
                $text = substr($text, (int) strpos($text, '## Какво открихме'));
                $text = (string) preg_replace('/\n## (?!Какво открихме).*/su', '', $text);
                $text = (string) preg_replace('#\(https?://[^)]*\)#', '', $text);
            }
            foreach (PlainCopyTest::offences($text) as $o) {
                $offences[] = "$path: $o";
            }
        }
        $this->assertSame([], $offences);
    }

    public function test_a_page_with_no_dates_in_the_future_and_the_cache_lasts_a_day(): void
    {
        $this->fill(30);
        $this->assertSame(30, SiteStudy::sites());
        $this->lead('nov-sait.bg');
        $this->assertSame(30, SiteStudy::sites(), 'cached');
        SiteStudy::flush();
        $this->assertSame(31, SiteStudy::sites());
    }

    public function test_admin_sees_the_sample_size_and_how_many_are_missing(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['profile' => 'all']);
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));
        $this->fill(12);

        $html = $this->actingAs($user)->get('/admin/seo/izsledvane')->assertOk()->getContent();
        $this->assertStringContainsString('Проверени сайтове: 12 от 30, остават 18', $html);
        $this->assertStringContainsString('Изследване на сайтове', $html);

        $this->fill(30, 'drug');
        $this->actingAs($user)->post('/admin/seo/izsledvane/obnovi')->assertRedirect();
        $this->actingAs($user)->get('/admin/seo/izsledvane')->assertOk()->assertSee('Страницата е публична');
    }

    // ---- ключови думи на клиента ----

    public function test_icp_keywords_are_inserted_once_and_never_touch_existing_ones(): void
    {
        $this->assertCount(30, IcpKeywords2026::PHRASES);
        $this->assertCount(30, array_unique(array_map(fn ($p) => SeoKeyword::normalize($p[0]), IcpKeywords2026::PHRASES)));

        // One phrase already there with other case and spacing, with the owners' own settings; one in English for the same text.
        SeoKeyword::create(['keyword' => '  Изработка  на сайт за МАЛЪК бизнес', 'locale' => 'bg', 'country' => 'bg', 'priority' => 'low', 'note' => 'моя']);
        SeoKeyword::create(['keyword' => 'изработка на уеб сайт цена', 'locale' => 'en', 'country' => 'gb', 'priority' => 'low']);

        $this->assertSame(29, IcpKeywords2026::apply());
        $this->assertSame(0, IcpKeywords2026::apply());
        $this->assertSame(31, SeoKeyword::count());
        $mine = SeoKeyword::where('note', 'моя')->first();
        $this->assertSame('low', $mine->priority);
        $this->assertSame(30, SeoKeyword::where('locale', 'bg')->where('country', 'bg')->count());
        $this->assertSame(0, SeoKeyword::where('locale', 'bg')->where('country', 'bg')->where('priority', '!=', 'high')->where('note', '!=', 'моя')->count());
    }

    public function test_the_keyword_file_marks_exactly_the_tracked_phrases(): void
    {
        $md = file_get_contents(base_path('tools/blog/ICP-KEYWORDS.md'));
        preg_match_all('/^- (.+) \(следим\)$/mu', $md, $m);
        $this->assertEqualsCanonicalizing(array_column(IcpKeywords2026::PHRASES, 0), $m[1]);
        $this->assertStringContainsString('без данни за търсения', IcpKeywords2026::NOTE);
        $this->assertStringContainsString('ICP-KEYWORDS.md', file_get_contents(base_path('tools/blog/BRIEF.md')));
        $this->assertStringContainsString('/izsledvane-na-saitove', file_get_contents(base_path('tools/blog/BRIEF.md')));
        foreach (IcpKeywords2026::PHRASES as [, $target]) {
            $this->assertArrayHasKey(substr($target, 8), config('creatium.service_pages'));
        }
    }
}
