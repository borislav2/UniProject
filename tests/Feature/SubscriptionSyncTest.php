<?php

namespace Tests\Feature;

use App\Models\ClientOffer;
use App\Support\ClientEmails;
use App\Support\Content;
use App\Support\Subscription\ContentOverlay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionSyncTest extends TestCase
{
    use RefreshDatabase;

    private function on(): void
    {
        config(['creatium.catalog' => '2027']);
    }

    private function visible(string $html): string
    {
        $html = preg_replace('#<(script|style)\b.*?</\1>#su', ' ', $html);

        return str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));
    }

    public function test_no_public_page_shows_an_old_price_package_or_promise(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->on();
        preg_match_all('#<loc>(.*?)</loc>#', $this->get('/sitemap.xml')->getContent(), $m);
        $paths = array_map(fn ($u) => parse_url($u, PHP_URL_PATH) ?: '/', $m[1]);
        array_push($paths, '/llms.txt', '/llms-full.txt', '/en/llms-full.txt', '/prezentatsiya', '/en/presentation');

        $bad = [];
        foreach (array_unique($paths) as $path) {
            // Статиите с написан на ръка текст се оправят с отделната команда (creatium:apply-article-edits).
            if (str_contains($path, '/blog')) {
                continue;
            }
            $html = $this->get($path)->getContent();
            if (preg_match(ContentOverlay::STALE, $this->visible($html), $hit)) {
                $bad[] = "$path: {$hit[0]}";
            }
        }
        $this->assertSame([], $bad);
    }

    public function test_the_old_design_is_not_shown_with_the_new_catalog_and_comes_back(): void
    {
        config(['creatium.design' => 'current']);
        $this->on();
        $this->get('/paketi')->assertSee('design-g', false)->assertSee('Изработка на уебсайт на месечен абонамент', false);
        config(['creatium.catalog' => 'legacy']);
        $this->get('/paketi')->assertDontSee('design-g', false)->assertSee('Изграждане');
    }

    public function test_new_offers_use_the_new_plans_and_sent_offers_stay(): void
    {
        $this->assertStringContainsString('Core Изграждане', ClientEmails::all()['offer-start']['label']);
        $old = ClientOffer::create(['token' => str_repeat('c', 40), 'package_index' => 0, 'package_name' => 'Core Изграждане', 'monthly' => 200, 'yearly' => 2000]);

        $this->on();
        $all = ClientEmails::all();
        $this->assertSame(['offer-start', 'offer-active', 'offer-pro', 'offer-individual'], array_values(array_filter(array_keys($all), fn ($k) => str_starts_with($k, 'offer-'))));
        $this->assertSame('от 39', $all['offer-start']['fields']['monthly_price']['default']);
        $this->assertSame('', $all['offer-start']['fields']['guarantee']['default']);
        $this->assertStringContainsString('200', \App\Support\OnlineOffers::page($old)['monthly']);
        $this->assertSame('Core Изграждане', \App\Support\OnlineOffers::page($old)['package']);
    }

    public function test_admin_records_are_reported_and_never_changed(): void
    {
        app(Content::class)->save('seo:packages', 'bg', ['title' => 'Пакети и Цени за Изработка на Сайт']);
        app(Content::class)->save('seo:home', 'bg', ['description' => 'Сайт от €200 на месец']);
        $this->on();

        $this->assertSame([], app(Content::class)->seo('packages', 'bg'));
        $this->assertSame([], app(Content::class)->seo('home', 'bg'));
        $this->artisan('creatium:subscription-audit')->expectsOutputToContain('seo:home')->assertSuccessful();

        config(['creatium.catalog' => 'legacy']);
        $this->assertSame('Сайт от €200 на месец', app(Content::class)->seo('home', 'bg')['description']);
    }

    public function test_the_price_article_is_updated_by_command_only_and_can_be_restored(): void
    {
        $slug = 'kolko-struva-sait-za-malak-biznes-2026';
        $edits = \App\Support\Seo\ArticleEdits::data('subscription')[$slug];
        $body = array_map(fn ($list) => "Увод.\n\n" . implode("\n\n", array_column($list, 0)) . "\n\nКрай.", $edits);
        \App\Models\Post::create(['title' => ['bg' => 'T', 'en' => 'T'], 'slug' => ['bg' => $slug, 'en' => 'en-' . $slug], 'excerpt' => ['bg' => 'x', 'en' => 'x'], 'body' => $body, 'status' => 'published', 'published_at' => now()->subDay()]);
        $post = fn () => \App\Models\Post::where('slug->bg', $slug)->firstOrFail();

        $this->on();
        $this->artisan('creatium:apply-article-edits', ['--set' => 'subscription'])->assertSuccessful();
        $this->assertSame($body, $post()->body);
        $this->artisan('creatium:apply-article-edits', ['--set' => 'subscription', '--apply' => true])->assertSuccessful();
        $shown = \App\Support\Seo\PostPlaceholders::expand($post()->body['bg'], 'bg');
        $this->assertStringContainsString('Start', $shown);
        $this->assertStringContainsString("€1\u{00A0}788", $shown);
        $this->assertDoesNotMatchRegularExpression(ContentOverlay::STALE, $shown);

        $this->artisan('creatium:apply-article-edits', ['--set' => 'subscription', '--restore' => true])->assertSuccessful();
        $this->assertSame($body, $post()->body);
    }
}
