<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\Seo\PostSeo;
use App\Support\Seo\Snippet;
use App\Support\StarterBlogPosts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Петте статии за 2027 (database/data/articles-2027.php): дати, SEO полета, връзки, корици и правилата за текст. */
class Articles2027Test extends TestCase
{
    use RefreshDatabase;

    private const FILE = 'articles-2027.php';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_one_article_a_day_and_each_shows_at_its_own_time(): void
    {
        $this->assertSame(5, StarterBlogPosts::import(file: self::FILE));
        $this->assertSame(0, StarterBlogPosts::import(file: self::FILE), 'A second run adds nothing');

        $days = array_map(fn ($p) => substr($p['publish_at'], 0, 10), StarterBlogPosts::data(self::FILE)['posts']);
        $this->assertSame(['2026-12-27', '2026-12-28', '2026-12-29', '2026-12-30', '2026-12-31'], $days);

        foreach ($days as $i => $day) {
            Carbon::setTestNow(Carbon::parse($day . ' 12:00', 'Europe/Sofia'));
            $this->assertSame($i + 1, Post::visible('bg')->count());
            $this->assertSame($i + 1, Post::visible('en')->count());
        }
    }

    public function test_titles_and_descriptions_fit_google_and_the_keyword_is_used(): void
    {
        StarterBlogPosts::import(file: self::FILE);

        foreach (Post::all() as $post) {
            foreach (['bg', 'en'] as $locale) {
                $id = $post->tr('slug', 'bg') . " $locale";
                $title = PostSeo::effectiveTitle($post, $locale);
                $description = PostSeo::effectiveDescription($post, $locale);
                $this->assertSame('ok', Snippet::titleState($title), "$id title " . Snippet::measure($title, false));
                $this->assertSame('ok', Snippet::descriptionState($description), "$id description " . Snippet::measure($description, true));
                $this->assertDoesNotMatchRegularExpression('/[–—:]|\s-\s/u', $title . $description, $id);
                $bad = array_filter(PostSeo::checks($post, $locale), fn ($c) => $c['state'] === 'bad' || ($c['state'] !== 'ok' && in_array($c['id'], ['kw_title', 'kw_intro', 'kw_description', 'links'], true)));
                $this->assertSame([], array_column($bad, 'label'), $id);
            }
        }
    }

    public function test_bulgarian_texts_follow_the_copy_rules_and_link_only_to_earlier_pages(): void
    {
        $earlier = [];
        foreach (glob(database_path('data/*.php')) as $path) {
            foreach (basename($path) === self::FILE ? [] : (StarterBlogPosts::data(basename($path))['posts'] ?? []) as $post) {
                $earlier[] = $post['slug'];
            }
        }
        $pages = ['/proverka-na-sait', '/uslugi/izrabotka-na-sait', '/uslugi/seo-i-ai-vidimost', '/uslugi/imeyl-marketing', '/uslugi/ai-agenti', '/paketi', '/kontakti'];

        foreach (StarterBlogPosts::data(self::FILE)['posts'] as $post) {
            $id = $post['slug'];
            preg_match_all('/\]\(([^)]+)\)/', $post['body'], $links);
            $external = 0;
            foreach ($links[1] as $link) {
                if (str_starts_with($link, 'https://')) {
                    $external++;
                } elseif (str_starts_with($link, '/blog/')) {
                    $this->assertContains(substr($link, 6), $earlier, "$id links to $link, which is not an earlier article");
                } else {
                    $this->assertContains($link, $pages, "$id links to $link");
                }
            }
            $this->assertGreaterThanOrEqual(1, $external, "$id has no sources");
            $earlier[] = $id;

            $text = $post['title'] . "\n" . $post['excerpt'] . "\n" . preg_replace('/\]\([^)]+\)/', ']', $post['body']);
            $this->assertDoesNotMatchRegularExpression('/[–—]|\s-\s|^\s*-\s/mu', $text, "$id has a dash");
            $this->assertDoesNotMatchRegularExpression('/(?<!\d):(?!\d)/u', $text, "$id has a colon");
            $this->assertStringNotContainsString('безплатна консултация', mb_strtolower($text), $id);
            $this->assertGreaterThanOrEqual(120, mb_strlen($post['excerpt']), $id);
            $this->assertLessThanOrEqual(155, mb_strlen($post['excerpt']), $id);
            $words = preg_match_all('/\p{L}+/u', $post['body']);
            $this->assertGreaterThanOrEqual(700, $words, $id);
            $this->assertLessThanOrEqual(6, preg_match_all('/^## /m', $post['body']), "$id has too many sections");
        }
    }

    public function test_covers_exist_and_the_pages_open_in_both_languages(): void
    {
        config(['creatium.design' => 'g']);
        StarterBlogPosts::import(file: self::FILE);
        Carbon::setTestNow(Carbon::parse('2027-01-02 12:00', 'Europe/Sofia'));

        foreach (Post::all() as $post) {
            $slug = $post->tr('slug', 'bg');
            $this->assertSame("images/blog/$slug.webp", $post->cover_image);
            $this->assertFileExists(public_path("images/blog/g/$slug.webp"));
            $this->assertFileExists(public_path("images/blog/g/$slug-640.webp"));
            $this->get('/blog/' . $slug)->assertOk()->assertSee($post->tr('title', 'bg'));
            $this->get('/en/blog/' . $post->tr('slug', 'en'))->assertOk()->assertSee($post->tr('title', 'en'));
        }
    }
}
