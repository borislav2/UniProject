<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Support\LeadAttribution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MarketingTest extends TestCase
{
    use RefreshDatabase;

    private function submitLead(?array $attribution = null)
    {
        Mail::fake();

        $request = $attribution ? $this->withSession([LeadAttribution::SESSION_KEY => $attribution]) : $this;

        return $request->post('/kontakti', [
            'name' => 'Мария', 'phone' => '0888123456', 'email' => 'maria@example.bg', 'service' => 'modernization', 'message' => 'Здравейте', 'consent' => '1',
        ]);
    }

    public function test_utm_parameters_are_remembered_for_the_visit(): void
    {
        $this->get('/?utm_source=instagram&utm_medium=bio&utm_campaign=launch')
            ->assertSessionHas(LeadAttribution::SESSION_KEY . '.utm_source', 'instagram')
            ->assertSessionHas(LeadAttribution::SESSION_KEY . '.utm_campaign', 'launch');
    }

    public function test_external_referrer_is_remembered_but_own_site_is_not(): void
    {
        $this->get('/', ['Referer' => 'https://www.google.com/search?q=x'])
            ->assertSessionHas(LeadAttribution::SESSION_KEY . '.referrer', 'www.google.com');

        $this->flushSession();
        $this->get('/uslugi', ['Referer' => 'http://localhost/'])
            ->assertSessionMissing(LeadAttribution::SESSION_KEY);
    }

    public function test_admin_pages_do_not_overwrite_attribution(): void
    {
        $this->get('/login?utm_source=test')->assertSessionMissing(LeadAttribution::SESSION_KEY);
    }

    public function test_lead_gets_channel_and_utm_fields(): void
    {
        $this->submitLead(['utm_source' => 'instagram', 'utm_medium' => 'bio', 'utm_campaign' => 'launch', 'referrer' => null, 'click_id' => null])
            ->assertSessionHas('lead_created', true);

        $lead = Project::where('source', 'website')->firstOrFail();
        $this->assertSame('Instagram', $lead->lead_channel);
        $this->assertSame('bio', $lead->utm_medium);
        $this->assertSame('launch', $lead->utm_campaign);
    }

    public function test_facebook_article_is_preserved_when_a_reader_submits_an_inquiry(): void
    {
        $this->get('/?utm_source=facebook&utm_medium=social&utm_campaign=blog&utm_content=post_42')
            ->assertSessionHas(LeadAttribution::SESSION_KEY . '.utm_content', 'post_42');
        $this->submitLead(session(LeadAttribution::SESSION_KEY))->assertSessionHas('lead_created', true);
        $lead = Project::where('source', 'website')->firstOrFail();
        $this->assertSame('Facebook', $lead->lead_channel);
        $this->assertSame('post_42', $lead->utm_content);
    }

    public function test_lead_without_attribution_is_direct(): void
    {
        $this->submitLead();

        $this->assertSame('Директно', Project::where('source', 'website')->value('lead_channel'));
    }

    public function test_channel_detection(): void
    {
        $this->assertSame('Google', LeadAttribution::channel(['referrer' => 'www.google.bg']));
        $this->assertSame('Google', LeadAttribution::channel(['click_id' => 'gclid']));
        $this->assertSame('Facebook', LeadAttribution::channel(['referrer' => 'l.facebook.com']));
        $this->assertSame('Instagram', LeadAttribution::channel(['referrer' => 'l.instagram.com']));
        $this->assertSame('Meta реклама', LeadAttribution::channel(['click_id' => 'fbclid']));
        $this->assertSame('AI асистенти', LeadAttribution::channel(['utm_source' => 'chatgpt.com']));
        $this->assertSame('AI асистенти', LeadAttribution::channel(['referrer' => 'gemini.google.com']));
        $this->assertSame('AI асистенти', LeadAttribution::channel(['referrer' => 'www.perplexity.ai']));
        $this->assertSame('Newsletter', LeadAttribution::channel(['utm_source' => 'newsletter']));
        $this->assertSame('example.com', LeadAttribution::channel(['referrer' => 'example.com']));
        $this->assertSame('Директно', LeadAttribution::channel(null));
    }

    public function test_dashboard_shows_leads_by_channel(): void
    {
        $this->submitLead(['utm_source' => 'google', 'utm_medium' => null, 'utm_campaign' => null, 'referrer' => null, 'click_id' => null]);

        $this->seed(\Database\Seeders\RoleSeeder::class);
        $admin = \App\Models\User::factory()->create();
        $admin->roles()->attach(\App\Models\Role::where('slug', 'admin')->value('id'));

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Запитвания от сайта по канал')->assertSee('Google');
    }

    public function test_no_tracking_or_banner_without_gtm_id(): void
    {
        config(['creatium.gtm_id' => null]);

        $this->get('/')->assertDontSee('googletagmanager.com')->assertDontSee('cookie-banner')->assertDontSee('Настройки за бисквитки');
        $this->get('/poveritelnost')->assertSee('Не използваме аналитични или рекламни бисквитки');
    }

    public function test_gtm_loads_after_consent_mode_defaults(): void
    {
        config(['creatium.gtm_id' => 'GTM-5FWFH2B7']);

        $html = $this->get('/')
            ->assertSee('cookie-banner', false)
            ->assertSee('ns.html?id=GTM-5FWFH2B7', false)
            ->assertSee('Настройки за бисквитки')
            ->getContent();

        $default = strpos($html, "gtag('consent', 'default'");
        $this->assertNotFalse($default);
        $this->assertStringContainsString("analytics_storage: 'denied'", $html);
        $this->assertLessThan(strpos($html, 'googletagmanager.com/gtm.js'), $default);
        $this->assertLessThan(strpos($html, '<title>'), strpos($html, '<!-- Google Tag Manager -->'));
        // GTM itself waits for the page load or the first interaction, so it doesn't slow the first paint.
        $this->assertStringContainsString("setTimeout(load,2500)", $html);

        $this->get('/biskvitki')->assertSee('Google Analytics 4')->assertSee('Meta Pixel');
        $this->get('/poveritelnost')->assertSee('Google Tag Manager');
    }

    public function test_lead_is_pushed_to_the_data_layer(): void
    {
        config(['creatium.gtm_id' => 'GTM-5FWFH2B7']);

        $this->followingRedirects()->post('/kontakti', [
            'name' => 'Мария', 'phone' => '0888123456', 'email' => 'maria@example.bg', 'service' => 'modernization', 'consent' => '1',
        ])->assertSee("event: 'generate_lead'", false)->assertSee(json_encode('Модернизация на съществуващ сайт и маркетингова оптимизация'), false);

        $this->get('/')->assertDontSee("event: 'generate_lead'", false);
    }

    public function test_gtm_id_is_validated_and_off_outside_production(): void
    {
        putenv('GTM_ID=GTM-1</script><script>alert(1)');
        $config = require base_path('config/creatium.php');
        $this->assertNull($config['gtm_id']);

        putenv('GTM_ID');
        $config = require base_path('config/creatium.php');
        $this->assertNull($config['gtm_id']);

        putenv('GTM_ID=GTM-ABC1234');
        $config = require base_path('config/creatium.php');
        putenv('GTM_ID');
        $this->assertSame('GTM-ABC1234', $config['gtm_id']);
    }

    public function test_pages_have_breadcrumbs_and_the_home_page_names_the_site(): void
    {
        $this->get('/')->assertSee('"@type":"WebSite"', false)->assertSee('"name":"Creatium Lab"', false)->assertDontSee('BreadcrumbList');
        $this->get('/paketi')->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('{"@type":"ListItem","position":1,"name":"Начало","item":"' . url('/') . '"}', false)
            ->assertSee('"name":"Пакети и цени","item":"' . url('/paketi') . '"', false);

        $slug = config('creatium.service_pages.website.slug');
        $this->get('/uslugi/' . $slug)->assertSee('"position":2,"name":"Услуги","item":"' . url('/uslugi') . '"', false)
            ->assertSee('"position":3,"name":"' . config('creatium.service_pages.website.menu') . '"', false);
        $this->get('/en/packages')->assertSee('"name":"Home","item":"' . url('/en') . '"', false);
    }

    public function test_www_redirects_to_the_main_domain_in_production(): void
    {
        config(['app.url' => 'https://creatiumlab.com']);

        $this->get('http://www.creatiumlab.com/uslugi?utm_source=x')->assertOk();

        $this->app->detectEnvironment(fn () => 'production');
        $this->get('http://www.creatiumlab.com/en/about?utm_source=x')->assertStatus(301)->assertRedirect('https://creatiumlab.com/en/about?utm_source=x');
        $this->get('http://creatiumlab.com/uslugi')->assertOk();
    }

    public function test_every_structured_data_block_is_valid_json_with_the_schema_org_context(): void
    {
        preg_match_all('#<loc>(.*?)</loc>#', $this->get('/sitemap.xml')->getContent(), $locs);
        $this->assertNotEmpty($locs[1]);

        foreach ($locs[1] as $url) {
            $html = $this->get(parse_url($url, PHP_URL_PATH) ?? '/')->assertOk()->getContent();
            preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocks);
            foreach ($blocks[1] as $json) {
                $data = json_decode($json, true);
                $this->assertIsArray($data, "Invalid JSON-LD on $url");
                // Blade compiles a bare @context as its own directive; the key must survive as text.
                $this->assertSame('https://schema.org', $data['@context'] ?? null, "Missing @context on $url");
            }
        }
    }

    public function test_search_console_verification_meta(): void
    {
        config(['creatium.google_site_verification' => 'abcDEF123_-xyz']);

        $this->get('/')->assertSee('<meta name="google-site-verification" content="abcDEF123_-xyz">', false);
    }

    public function test_bing_verification_tag_is_on_the_home_page_and_other_pages(): void
    {
        foreach (['A903648D9DC376E5148713950DAF4D25', 'B58AE7F5ECB72BF413DDE741CBF38418'] as $code) {
            $tag = '<meta name="msvalidate.01" content="' . $code . '">';
            $this->get('/')->assertSee($tag, false);
            $this->get('/en')->assertSee($tag, false);
            $this->get('/uslugi')->assertSee($tag, false);
        }

        config(['creatium.bing_site_verification' => []]);
        $this->get('/')->assertDontSee('msvalidate.01', false);
    }

    public function test_bing_xml_verification_file_lists_both_accounts(): void
    {
        $xml = file_get_contents(public_path('BingSiteAuth.xml'));
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('<user>B58AE7F5ECB72BF413DDE741CBF38418</user>', $xml);
        $this->assertStringContainsString('<user>A903648D9DC376E5148713950DAF4D25</user>', $xml);
    }
}
