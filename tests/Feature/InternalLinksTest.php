<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Support\Seo\InternalLinks;
use App\Support\Seo\Snippet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Internal link weaving: „Свързани статии“, „Прочетете още“ and the blog category topic hubs. */
class InternalLinksTest extends TestCase
{
    use RefreshDatabase;

    private function design(string $design): void
    {
        config(['creatium.design' => $design]);
    }

    private function category(string $bg, string $en, string $nameBg, string $nameEn): PostCategory
    {
        return PostCategory::create(['name' => ['bg' => $nameBg, 'en' => $nameEn], 'slug' => ['bg' => $bg, 'en' => $en]]);
    }

    private function makePost(string $slug, ?PostCategory $category, array $extra = [], bool $english = true): Post
    {
        return Post::create($extra + [
            'post_category_id' => $category?->id,
            'title' => ['bg' => "Статия $slug"] + ($english ? ['en' => "Article $slug"] : []),
            'slug' => ['bg' => $slug] + ($english ? ['en' => "en-$slug"] : []),
            'excerpt' => ['bg' => "Кратко за $slug."] + ($english ? ['en' => "Short about $slug."] : []),
            'body' => ['bg' => 'Текст.'] + ($english ? ['en' => 'Text.'] : []),
            'status' => 'published',
            'published_at' => now()->subDays(5),
        ]);
    }

    public function test_a_post_shows_related_posts_of_its_category_first_and_never_itself(): void
    {
        $sites = $this->category('sajtove', 'websites', 'Сайтове', 'Websites');
        $mail = $this->category('imeyl-kampanii', 'email-campaigns', 'Имейл кампании', 'Email campaigns');
        $main = $this->makePost('glavna', $sites);
        foreach (['a', 'b', 'c'] as $i => $slug) {
            $this->makePost("sayt-$slug", $sites, ['published_at' => now()->subDays(10 + $i)]);
        }
        $this->makePost('novo-imeyl', $mail, ['published_at' => now()->subDay()]);

        foreach (['current', 'g'] as $design) {
            $this->design($design);
            $html = $this->get('/blog/glavna')->assertOk()->getContent();
            $this->assertStringContainsString('Свързани статии', $html);
            $this->assertStringContainsString('/blog/sayt-a', $html);
            $this->assertStringContainsString('/blog/sayt-c', $html);
            // Four fit: the three of the same category, then the newest other one.
            $this->assertStringContainsString('/blog/novo-imeyl', $html);
        }

        $this->assertNotContains($main->id, InternalLinks::related($main)->pluck('id')->all());
    }

    public function test_shared_focus_keyword_words_rank_above_recency_and_links_work_in_both_directions(): void
    {
        $sites = $this->category('sajtove', 'websites', 'Сайтове', 'Websites');
        $old = $this->makePost('star', $sites, ['published_at' => now()->subDays(60), 'focus_keyword' => ['bg' => 'google профил']]);
        foreach (range(1, 4) as $i) {
            $this->makePost("nov-$i", $sites, ['published_at' => now()->subDays($i)]);
        }
        $match = $this->makePost('nov-s-duma', $sites, ['published_at' => now()->subDays(40), 'focus_keyword' => ['bg' => 'google profili']]);

        // The old post is among the first four of the match although four newer posts exist.
        $this->assertContains($old->id, InternalLinks::related($match)->pluck('id')->all());
        $this->assertSame($old->id, InternalLinks::related($match)->first()->id);
        // And the newer post links back to the older one.
        $this->assertContains($match->id, InternalLinks::related($old)->pluck('id')->all());
    }

    public function test_every_article_gets_links_from_its_neighbours_and_not_only_the_newest_four(): void
    {
        $sites = $this->category('sajtove', 'websites', 'Сайтове', 'Websites');
        $posts = collect(range(1, 12))->map(fn ($i) => $this->makePost("n-$i", $sites, ['published_at' => now()->subDays($i)]));

        $links = $posts->flatMap(fn ($p) => InternalLinks::related($p)->pluck('id'))->countBy();
        $this->assertCount(12, $links, 'an article without a link');
        $this->assertLessThanOrEqual(8, $links->max());
    }

    public function test_the_2027_article_links_to_the_real_address_of_the_services_article(): void
    {
        $this->makePost('kak-da-napishete-stranitsa-uslugi', null);
        $post = $this->makePost('seo-prez-2027-kakvo-se-promenya', null, ['body' => ['bg' => 'Текст.', 'en' => 'See [this](/en/blog/how-to-write-a-services-page) now.']]);
        $updated = $post->fresh()->updated_at;
        $this->travel(1)->days();

        (require database_path('migrations/2026_12_30_000001_fix_services_page_link_in_seo_2027.php'))->up();

        $this->assertSame('See [this](/en/blog/en-kak-da-napishete-stranitsa-uslugi) now.', $post->fresh()->tr('body', 'en'));
        $this->assertSame('Текст.', $post->fresh()->tr('body', 'bg'));
        $this->assertEquals($updated, $post->fresh()->updated_at);
    }

    public function test_public_pages_tell_cloudflare_to_leave_the_email_readable(): void
    {
        foreach (['current', 'g'] as $design) {
            $this->design($design);
            $html = $this->get('/kontakti')->assertOk()->getContent();
            $this->assertLessThan(strpos($html, 'mailto:'), strpos($html, '<!--email_off-->'));
            $this->assertGreaterThan(strrpos($html, 'mailto:'), strpos($html, '<!--/email_off-->'));
        }
    }

    public function test_related_posts_respect_the_language_and_the_cache_is_flushed_on_save(): void
    {
        $sites = $this->category('sajtove', 'websites', 'Сайтове', 'Websites');
        $main = $this->makePost('glavna', $sites);
        $this->makePost('samo-bg', $sites, [], false);
        $this->makePost('dvuezichna', $sites);

        $en = $this->get('/en/blog/en-glavna')->assertOk()->getContent();
        $this->assertStringContainsString('Related articles', $en);
        $this->assertStringContainsString('/en/blog/en-dvuezichna', $en);
        $this->assertStringNotContainsString('samo-bg', $en);
        $this->assertStringNotContainsString('/blog/dvuezichna', $en);

        $bg = $this->get('/blog/glavna')->assertOk()->getContent();
        $this->assertStringContainsString('/blog/samo-bg', $bg);

        // A new post shows up at once although the list was cached.
        $this->makePost('nova', $sites, ['published_at' => now()->subDay()]);
        $this->assertStringContainsString('/blog/nova', $this->get('/blog/glavna')->getContent());
        Cache::flush();
    }

    public function test_a_post_with_no_other_posts_shows_no_related_block(): void
    {
        $this->makePost('edna', null);
        foreach (['current', 'g'] as $design) {
            $this->design($design);
            $this->assertStringNotContainsString('Свързани статии', $this->get('/blog/edna')->assertOk()->getContent());
        }
    }

    public function test_service_industry_packages_and_site_check_pages_read_more_from_their_category_and_show_nothing_without_posts(): void
    {
        $pages = ['/uslugi/izrabotka-na-sait', '/izrabotka-na-sait-za-restorant', '/paketi', '/proverka-na-sait'];
        foreach (['current', 'g'] as $design) {
            $this->design($design);
            foreach ($pages as $path) {
                $this->assertStringNotContainsString('Прочетете още', $this->get($path)->assertOk()->getContent(), "$design $path without posts");
            }
        }

        $sites = $this->category('sajtove', 'websites', 'Сайтове', 'Websites');
        $care = $this->category('poddrazhka-i-sigurnost', 'maintenance-and-security', 'Поддръжка и сигурност', 'Maintenance and security');
        foreach (range(1, 4) as $i) {
            $this->makePost("sayt-$i", $sites, ['published_at' => now()->subDays($i)]);
        }
        $this->makePost('proverka-1', $care);

        foreach (['current', 'g'] as $design) {
            $this->design($design);
            // The packages page in design G ends with the questions and the form (video review, 26.12.2026): no „Прочетете още“ there.
            if ($design === 'g') {
                $this->assertStringNotContainsString('Прочетете още', $this->get('/paketi')->assertOk()->getContent());
            }
            foreach (['/uslugi/izrabotka-na-sait', '/izrabotka-na-sait-za-restorant', ...($design === 'g' ? [] : ['/paketi'])] as $path) {
                $html = $this->get($path)->assertOk()->getContent();
                $this->assertStringContainsString('Прочетете още', $html, "$design $path");
                $this->assertStringContainsString('/blog/sayt-1', $html);
                $this->assertStringContainsString('/blog/sayt-3', $html);
                $this->assertStringNotContainsString('/blog/sayt-4', $html, 'only the three latest');
                $this->assertStringContainsString('/blog/kategoriya/sajtove', $html);
                $this->assertDoesNotMatchRegularExpression('~<a[^>]*nofollow~', $html);
            }
            $check = $this->get('/proverka-na-sait')->assertOk()->getContent();
            // The check page in design G is short on purpose (video review, 26.12.2026) and has no articles.
            $design === 'g' ? $this->assertStringNotContainsString('Прочетете още', $check) : $this->assertStringContainsString('/blog/proverka-1', $check);
            $this->assertStringNotContainsString('/blog/sayt-1', $check);

            // A service whose category has no posts shows nothing.
            $this->assertStringNotContainsString('Прочетете още', $this->get('/uslugi/imeyl-marketing')->assertOk()->getContent());
        }

        $this->makePost('en-only-sites', $sites);
        $en = $this->get('/en/services/website-design')->assertOk()->getContent();
        $this->assertStringContainsString('Read more', $en);
        $this->assertStringContainsString('/en/blog/en-sayt-1', $en);
        $this->assertStringContainsString('/en/blog/category/websites', $en);
    }

    public function test_every_service_and_industry_page_names_an_existing_blog_category(): void
    {
        $known = array_keys(config('creatium.blog_hubs'));
        foreach (['creatium', 'creatium_en'] as $file) {
            foreach (config("$file.service_pages") as $key => $page) {
                // Software and AI agents have no blog category of their own, so their pages show no articles.
                if (in_array($key, ['software', 'ai_agents'], true)) {
                    $this->assertArrayNotHasKey('blog_category', $page, "$file service $key");
                    continue;
                }
                $this->assertContains($page['blog_category'] ?? null, $known, "$file service $key");
            }
        }
        foreach (config('creatium.industry_pages') as $slug => $page) {
            $this->assertContains($page['blog_category'] ?? null, $known, "industry $slug");
        }
    }

    public function test_a_category_page_is_a_topic_hub_with_intro_start_here_and_a_service_link_in_both_languages_and_designs(): void
    {
        $sites = $this->category('sajtove', 'websites', 'Сайтове', 'Websites');
        // The first hand picked slug has an English text, the second is missing (topped up with the oldest), the third does not exist.
        $this->makePost('kakvo-tryabva-da-ima-saytat-na-malak-biznes', $sites, ['published_at' => now()->subDays(30)]);
        $this->makePost('nai-star', $sites, ['published_at' => now()->subDays(90)]);
        $this->makePost('po-nov', $sites, ['published_at' => now()->subDays(2)]);

        foreach (['current', 'g'] as $design) {
            $this->design($design);
            $bg = $this->get('/blog/kategoriya/sajtove')->assertOk()->getContent();
            $this->assertStringContainsString('Започнете оттук', $bg);
            $this->assertStringContainsString('Сайтът е мястото, където клиентът решава', $bg);
            $this->assertStringContainsString('href="http://localhost/uslugi/izrabotka-na-sait"', $bg);
            $this->assertStringContainsString('Изработка на сайт', $bg);
            $this->assertStringContainsString('/blog/kakvo-tryabva-da-ima-saytat-na-malak-biznes', $bg);
            $this->assertStringContainsString('/blog/nai-star', $bg, 'topped up with the oldest');
            $this->assertStringContainsString('Всички статии', $bg);
            $this->assertStringContainsString('<title>Сайт за малък бизнес', $bg);
            $this->assertSame(1, preg_match_all('~<h1\b~', $bg));

            $en = $this->get('/en/blog/category/websites')->assertOk()->getContent();
            $this->assertStringContainsString('Start here', $en);
            $this->assertStringContainsString('The website is where a customer decides', $en);
            $this->assertStringContainsString('href="http://localhost/en/services/website-design"', $en);
            $this->assertStringContainsString('/en/blog/en-kakvo-tryabva-da-ima-saytat-na-malak-biznes', $en);

            // Heading order: h1, h2 start, h3 cards, h2 all, h3 cards.
            preg_match_all('~<h([1-6])\b~', $bg, $m);
            $levels = array_map('intval', $m[1]);
            for ($i = 1; $i < count($levels); $i++) {
                $this->assertLessThanOrEqual($levels[$i - 1] + 1, $levels[$i], "$design heading jump " . implode('', $levels));
            }

            $ld = collect($this->jsonLd($bg))->firstWhere('@type', 'CollectionPage');
            $this->assertSame('ItemList', $ld['mainEntity']['@type']);
            $this->assertNotEmpty($ld['mainEntity']['itemListElement']);
        }
    }

    public function test_hub_stays_off_page_two_and_without_posts(): void
    {
        $sites = $this->category('sajtove', 'websites', 'Сайтове', 'Websites');
        foreach (range(1, 10) as $i) {
            $this->makePost("statia-$i", $sites, ['published_at' => now()->subDays($i)]);
        }
        $second = $this->get('/blog/kategoriya/sajtove?page=2')->assertOk()->getContent();
        $this->assertStringNotContainsString('Започнете оттук', $second);
        $this->assertStringContainsString('страница 2', $second);

        $other = $this->category('platena-reklama', 'paid-ads', 'Платена реклама', 'Paid ads');
        $this->get('/blog/kategoriya/platena-reklama')->assertOk()->assertDontSee('Започнете оттук');
        $this->assertNotNull($other);
    }

    public function test_hub_texts_fit_the_pixel_limits_and_follow_the_copy_rule(): void
    {
        foreach (['creatium', 'creatium_en'] as $file) {
            foreach (config("$file.blog_hubs") as $slug => $hub) {
                $title = Snippet::withSuffix($hub['seo_title']);
                $this->assertNotContains(Snippet::titleState($title), ['long', 'missing', 'short'], "$file $slug title $title");
                $this->assertNotContains(Snippet::descriptionState($hub['seo_description']), ['long', 'missing', 'short'], "$file $slug description");
                $this->assertCount(3, $hub['intro']);
                $this->assertCount(3, $hub['start']);

                $text = implode(' ', array_merge([$hub['seo_title'], $hub['seo_description'], $hub['lead'], $hub['service_text'], $hub['start_title']], $hub['intro']));
                $this->assertSame([], PlainCopyTest::offences($text), "$file $slug copy rule");
                $this->assertDoesNotMatchRegularExpression('~€|\bевро\b|\beuro\b|first place|първо място~iu', $text, "$file $slug");
            }
        }
        $this->assertSame(array_keys(config('creatium.blog_hubs')), array_keys(config('creatium_en.blog_hubs')));
    }

    private function jsonLd(string $html): array
    {
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m);
        $nodes = [];
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            foreach (isset($data['@graph']) ? $data['@graph'] : [$data] as $node) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }
}
