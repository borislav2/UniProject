<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\Seo\ArticleEdits;
use App\Support\Seo\PostRevisions;
use App\Support\StarterBlogPosts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO task 1 (21.12.2026): the small business budget article, dynamic prices and one link from the content checklist article. */
class SeoTask1Test extends TestCase
{
    use RefreshDatabase;

    private const BUDGET = 'kolko-struva-sait-za-malak-biznes-2026';

    private const LIST = 'kakvo-tryabva-da-ima-saytat-na-malak-biznes';

    /** Статиите с текста, който е в production (старите блокове, с цените след 15.12). */
    private function seedPosts(): array
    {
        $data = ArticleEdits::data();
        foreach ($data as $slug => $locales) {
            $body = [];
            $title = [];
            $slugs = [];
            foreach ($locales as $locale => $edits) {
                $body[$locale] = "Увод.\n\n".implode("\n\n", array_map(fn ($e) => trim($e[0]), $edits))."\n\nКрай.";
                $title[$locale] = "T $slug $locale";
                $slugs[$locale] = $locale === 'bg' ? $slug : 'en-'.$slug;
            }
            Post::create(['title' => $title, 'slug' => $slugs, 'excerpt' => ['bg' => 'x', 'en' => 'x'], 'body' => $body, 'status' => 'published', 'published_at' => now()->subDays(30)]);
        }

        return Post::all()->pluck('body', 'id')->all();
    }

    public function test_the_old_budget_block_is_the_default_text_from_the_repository(): void
    {
        foreach (StarterBlogPosts::data('daily-2026-11-a.php')['posts'] as $post) {
            if ($post['slug'] === self::BUDGET) {
                $old = ArticleEdits::data()[self::BUDGET]['bg'][0][0];
                $this->assertStringContainsString(trim($old), trim($post['body']));
                $this->assertStringContainsString(trim(ArticleEdits::data()[self::BUDGET]['en'][0][0]), trim($post['body_en']));

                return;
            }
        }
        $this->fail('budget article not found');
    }

    public function test_dry_run_apply_repeat_and_restore(): void
    {
        $before = $this->seedPosts();

        $this->artisan('creatium:apply-article-edits')->assertSuccessful();
        $this->assertSame($before, Post::all()->pluck('body', 'id')->all());

        $this->artisan('creatium:apply-article-edits --apply')->assertSuccessful();
        $once = Post::all()->pluck('body', 'id')->all();
        $this->artisan('creatium:apply-article-edits --apply')->assertSuccessful();
        $this->assertSame($once, Post::all()->pluck('body', 'id')->all(), 'a second run changes nothing');
        foreach (Post::all() as $post) {
            $this->assertCount(1, PostRevisions::all($post));
        }
        $this->assertSame(['applied'], array_values(array_unique(array_column(ArticleEdits::plan(), 'status'))));

        $budget = Post::where('slug->bg', self::BUDGET)->first();
        $this->assertStringContainsString('## Три примерни ситуации', $budget->tr('body', 'bg'));
        $this->assertStringNotContainsString('## Какво не се вижда', $budget->tr('body', 'bg'));
        $this->assertStringNotContainsString('€', $budget->tr('body', 'bg'), 'no hard-coded prices');
        $this->assertStringNotContainsString('€', $budget->tr('body', 'en'));
        $this->assertSame(1, substr_count($budget->tr('body', 'bg'), '](/izrabotka-na-sait-za-malak-biznes)'));
        $this->assertSame(1, substr_count(Post::where('slug->bg', self::LIST)->first()->tr('body', 'bg'), '](/blog/'.self::BUDGET.')'));

        $this->artisan('creatium:apply-article-edits --restore')->assertSuccessful();
        $this->assertSame($before, Post::all()->pluck('body', 'id')->all());
    }

    public function test_a_hand_edited_article_is_left_alone(): void
    {
        $this->seedPosts();
        $post = Post::where('slug->bg', self::BUDGET)->first();
        $post->body = ['bg' => str_replace('Сайт от пет страници', 'Сайт от шест страници', $post->tr('body', 'bg')), 'en' => $post->tr('body', 'en')];
        $post->save();
        $hand = $post->tr('body', 'bg');

        $statuses = collect(ArticleEdits::plan())->where('slug', self::BUDGET)->pluck('status', 'locale')->all();
        $this->assertSame(['bg' => 'edited', 'en' => 'change'], $statuses);
        $this->artisan('creatium:apply-article-edits --apply')->assertSuccessful();
        $this->assertSame($hand, Post::find($post->id)->tr('body', 'bg'));
    }

    public function test_prices_are_rendered_from_the_plans_with_from_in_both_languages(): void
    {
        $this->seedPosts();
        $this->artisan('creatium:apply-article-edits --apply')->assertSuccessful();

        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            $bg = $this->get('/blog/'.self::BUDGET)->assertOk()->getContent();
            $bg = str_replace("\u{00A0}", ' ', $bg);
            $this->assertStringContainsString('е от €200 на месец', $bg);
            $this->assertStringContainsString('от €2 000, от €4 000 и от €6 000', $bg);
            $this->assertStringContainsString('2 месеца са безплатни', $bg);
            $this->assertStringNotContainsString('[[', $bg);
            $en = str_replace("\u{00A0}", ' ', $this->get('/en/blog/en-'.self::BUDGET)->assertOk()->getContent());
            $this->assertStringContainsString('from €2,000, from €4,000 and from €6,000', $en);
            $this->assertStringNotContainsString('[[', $en);
        }

        // different values on the test database change the article without editing it
        $plans = config('creatium.plans');
        $plans['g_items'][0]['monthly'] = 275;
        $plans['g_items'][0]['yearly'] = 2750;
        config(['creatium.plans' => $plans]);
        app(\App\Support\Content::class)->flush();
        $html = str_replace("\u{00A0}", ' ', $this->get('/blog/'.self::BUDGET)->getContent());
        $this->assertStringContainsString('е от €275 на месец', $html);
        $this->assertStringContainsString('от €2 750, от €4 000', $html);
    }

    public function test_new_texts_follow_the_rules_and_every_internal_link_resolves(): void
    {
        $this->seedPosts();
        foreach (ArticleEdits::data() as $slug => $locales) {
            foreach ($locales as $locale => $edits) {
                foreach ($edits as [$old, $new]) {
                    $plain = preg_replace('/\]\([^)]*\)/', ']', $new);
                    $plain = preg_replace('/\[\[[^\]]*\]\]|^- |^#+ .*$/m', '', $plain);
                    $this->assertDoesNotMatchRegularExpression('/[–—:]|\s-\s/u', $plain, "$slug $locale: $plain");
                    $this->assertDoesNotMatchRegularExpression('/€\s?\d/u', $new, "$slug $locale no typed price");
                    preg_match_all('/\]\((\/[^)]*)\)/', $new, $m);
                    foreach ($m[1] as $href) {
                        if (str_contains($href, '/blog/')) {
                            continue;
                        }
                        $this->get($href)->assertOk();
                    }
                }
            }
        }
    }
}
