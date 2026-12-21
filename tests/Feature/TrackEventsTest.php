<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO phase 1 (21.12.2026): conversion events pushed to the dataLayer, only with GTM, without personal data. */
class TrackEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_events_appear_only_on_their_pages_and_only_with_gtm(): void
    {
        config(['creatium.gtm_id' => 'GTM-TEST123']);
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            $this->assertStringContainsString('"event":"pricing_view"', $this->get('/paketi')->getContent());
            $this->assertStringContainsString('"event":"pricing_view"', $this->get('/en/packages')->getContent());
            $this->assertStringContainsString('"event":"project_view","project":"list"', $this->get('/proekti')->getContent());
            $this->assertStringContainsString('"event":"project_view","project":"lasepro"', $this->get('/proekti/lasepro')->getContent());
            $home = $this->get('/')->getContent();
            $this->assertStringNotContainsString('"event":"pricing_view"', $home);
            $this->assertStringNotContainsString('"event":"project_view"', $home);
            $this->assertStringContainsString("event: 'phone_click'", $home);
            $this->assertStringContainsString("event: 'contact_click'", $home);
            $this->assertStringContainsString("event: 'form_start'", $home);
            $this->assertStringContainsString("event: 'pricing_cta_click'", $home);
            $this->assertStringContainsString("event: 'audit_start'", $home);
        }

        config(['creatium.gtm_id' => null]);
        $this->assertStringNotContainsString('pricing_view', $this->get('/paketi')->getContent());
    }

    public function test_price_article_and_a_finished_site_check_request_push_their_events(): void
    {
        config(['creatium.gtm_id' => 'GTM-TEST123']);
        Post::create(['title' => ['bg' => 'Цена'], 'slug' => ['bg' => 'kolko-struva-sait'], 'excerpt' => ['bg' => 'Кратко.'], 'body' => ['bg' => 'Текст.'], 'status' => 'published', 'published_at' => now()->subDay()]);
        Post::create(['title' => ['bg' => 'Друга'], 'slug' => ['bg' => 'druga'], 'excerpt' => ['bg' => 'Кратко.'], 'body' => ['bg' => 'Текст.'], 'status' => 'published', 'published_at' => now()->subDay()]);
        $this->get('/blog/kolko-struva-sait')->assertSee('"page_type":"price_article"', false);
        $this->assertStringNotContainsString('pricing_view', $this->get('/blog/druga')->getContent());

        $html = $this->withSession(['site_check_sent' => 'klient@example.com', 'site_check_domain' => 'primer.bg'])->get('/proverka-na-sait')->getContent();
        $this->assertStringContainsString("event: 'audit_complete', audit_status: 'report_requested'", $html);
        $script = substr($html, strpos($html, "event: 'audit_complete'") - 40, 120);
        $this->assertStringNotContainsString('klient@example.com', $script);
        $this->assertStringNotContainsString('primer.bg', $script);
        $this->flushSession();
        $this->assertStringNotContainsString("event: 'audit_complete'", $this->get('/proverka-na-sait')->getContent());
    }
}
