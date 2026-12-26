<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\StarterBlogPosts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SEO phase 2 (21.12.2026), the 55 example URLs of the Search Console export: what the app guarantees for the eight HTML pages
 * (four industry pages, four articles of 19.12), the Markdown twins and the www redirect. It proves status, canonical, sitemap
 * and robots, never that Google has indexed anything (that needs URL Inspection).
 */
class Seo55UrlsTest extends TestCase
{
    use RefreshDatabase;

    private const INDUSTRY = ['advokat', 'kashta-za-gosti', 'nedvizhimi-imoti', 'fitnes'];

    private const ARTICLES = [
        // Bulgarian slug => English slug, published 19.12.2026 (database/data/daily-2026-12-14-*.php)
        'kakvo-e-llms-txt-i-tryabva-li-vi' => 'what-is-llms-txt-small-site',
        'falshiv-otziv-v-google-kakvo-da-napravite' => 'fake-google-review-what-to-do-and-how-to-report',
        'nikoy-ne-otvarya-imeylite-ot-kampanii-kakvo-da-proverite' => 'nobody-opens-my-email-campaigns-what-to-check',
    ];

    private function meta(string $html, string $pattern): ?string
    {
        return preg_match($pattern, $html, $m) ? html_entity_decode($m[1]) : null;
    }

    private function body(string $html): string
    {
        return preg_replace(['~<footer.*?</footer>~s', '~<header.*?</header>~s'], '', $html);
    }

    public function test_www_is_one_301_to_the_same_path_and_query_without_www_only_in_production(): void
    {
        config(['app.url' => 'https://creatiumlab.com']);
        $this->app->detectEnvironment(fn () => 'production');

        foreach (['/proekti', '/en/about', '/blog/kakvo-e-geo', '/blog?page=2'] as $path) {
            $response = $this->get('https://www.creatiumlab.com'.$path);
            $response->assertStatus(301);
            $this->assertSame('https://creatiumlab.com'.$path, $response->headers->get('Location'), $path);
            $this->assertStringNotContainsString('www.', $response->headers->get('Location'));
        }

        $plain = $this->get('https://creatiumlab.com/proekti');
        $this->assertSame(200, $plain->getStatusCode(), 'the target answers directly, no second redirect');

        $this->app->detectEnvironment(fn () => 'testing');
        $this->assertSame(200, $this->get('https://www.creatiumlab.com/proekti')->getStatusCode(), 'outside production nothing redirects');
    }

    public function test_every_industry_page_is_200_self_canonical_in_the_sitemap_indexable_and_linked_in_context(): void
    {
        $sitemap = $this->get('/sitemap.xml')->getContent();
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            $services = $this->body($this->get('/uslugi/izrabotka-na-sait')->getContent());
            $projects = $this->body($this->get('/proekti')->getContent());

            foreach (array_keys(config('creatium.industry_pages')) as $slug) {
                $url = url('/izrabotka-na-sait-za-'.$slug);
                $response = $this->get($url)->assertOk();
                $html = $response->getContent();

                $this->assertSame($url, $this->meta($html, '~<link rel="canonical" href="([^"]+)"~'), "$design $slug canonical");
                $this->assertStringContainsString("<loc>$url</loc>", $sitemap, "$slug in sitemap");
                $this->assertDoesNotMatchRegularExpression('~<meta name="robots" content="[^"]*noindex~', $html, "$design $slug meta robots");
                $this->assertNull($response->headers->get('X-Robots-Tag'), "$slug X-Robots-Tag");
                $this->assertStringNotContainsString('<link rel="alternate" hreflang=', $html, "$slug is Bulgarian only, no hreflang link");
                $this->assertSame(1, substr_count($html, '<h1'), "$slug one h1");
                // The owners removed the industry links from the service page and the footer of design G (26.12.2026): /proekti links all of them there.
                if ($design === 'current') {
                    $this->assertStringContainsString('href="'.$url.'"', $services, "$design $slug linked from the website service page");
                }
                if ($design === 'g' || isset(config('creatium.industry_pages')[$slug]['demo'])) {
                    $this->assertStringContainsString('href="'.$url.'"', $projects, "$design $slug linked in context from /proekti");
                }
            }
        }
    }

    public function test_the_articles_of_19_12_are_self_canonical_in_both_languages_reciprocal_and_in_the_sitemap_with_their_twins_kept_out(): void
    {
        foreach (['daily-2026-12-14-a.php', 'daily-2026-12-14-b.php', 'daily-2026-12-14-c.php'] as $file) {
            StarterBlogPosts::import(null, $file, 'published');
        }
        Post::query()->update(['published_at' => now()->subDays(3)]);
        $sitemap = $this->get('/sitemap.xml')->getContent();

        foreach (self::ARTICLES as $bg => $en) {
            $this->assertNotNull(Post::where('slug->bg', $bg)->first(), "$bg exists in the data");
            $bgUrl = url("/blog/$bg");
            $enUrl = url("/en/blog/$en");

            foreach ([$bgUrl, $enUrl] as $url) {
                $html = $this->get($url)->assertOk()->getContent();
                $this->assertSame($url, $this->meta($html, '~<link rel="canonical" href="([^"]+)"~'), "$url canonical");
                $this->assertDoesNotMatchRegularExpression('~<meta name="robots" content="[^"]*noindex~', $html, $url);
                $this->assertStringContainsString('<link rel="alternate" hreflang="bg" href="'.$bgUrl.'"', $html, "$url hreflang bg");
                $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.$enUrl.'"', $html, "$url hreflang en");
                $this->assertStringContainsString("<loc>$url</loc>", $sitemap, "$url in sitemap");
                $this->assertStringContainsString('<link rel="alternate" type="text/markdown" href="'.$url.'.md"', $html);

                $twin = $this->get("$url.md")->assertOk();
                $this->assertSame("<$url>; rel=\"canonical\"", $twin->headers->get('Link'), "$url.md Link header");
                $this->assertStringNotContainsString("$url.md", $sitemap, "$url.md stays out of the sitemap");
            }
        }
    }

    public function test_a_post_without_an_english_text_is_not_given_an_invented_translation(): void
    {
        StarterBlogPosts::import(null, 'daily-2026-12-14-a.php', 'published');
        Post::query()->update(['published_at' => now()->subDays(3)]);
        $post = Post::first();
        $post->title = ['bg' => $post->tr('title', 'bg')];
        $post->slug = ['bg' => $post->tr('slug', 'bg')];
        $post->save();

        $this->get('/en/blog/'.$post->tr('slug', 'bg'))->assertNotFound();
        $this->assertStringNotContainsString('<link rel="alternate" hreflang="en"', $this->get('/blog/'.$post->tr('slug', 'bg'))->getContent());
    }
}
