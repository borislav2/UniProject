<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\Seo\ArticleLinks2026;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO phase 1 (21.12.2026): safe insertion of internal links into existing articles. */
class ArticleLinksTest extends TestCase
{
    use RefreshDatabase;

    private function seed2(): void
    {
        foreach (ArticleLinks2026::data() as $slug => $locales) {
            $bg = $locales['bg']['before'];
            $en = $locales['en']['before'];
            Post::create([
                'title' => ['bg' => "Статия $slug", 'en' => "Article $slug"], 'slug' => ['bg' => $slug, 'en' => "en-$slug"],
                'excerpt' => ['bg' => 'Кратко.', 'en' => 'Short.'],
                'body' => ['bg' => "Увод.\n\n$bg\n\nСтарият текст.", 'en' => "Intro.\n\n$en\n\nOld text."],
                'status' => 'published', 'published_at' => now()->subDays(20),
            ]);
        }
    }

    public function test_dry_run_changes_nothing_apply_inserts_once_and_restore_brings_the_text_back(): void
    {
        $this->seed2();
        $before = Post::all()->pluck('body', 'id')->all();

        $this->artisan('creatium:weave-article-links')->assertSuccessful();
        $this->assertSame($before, Post::all()->pluck('body', 'id')->all());

        $this->artisan('creatium:weave-article-links --apply')->assertSuccessful();
        foreach (ArticleLinks2026::data() as $slug => $locales) {
            $post = Post::where('slug->bg', $slug)->first();
            foreach ($locales as $locale => $item) {
                $body = $post->tr('body', $locale);
                $this->assertSame(1, substr_count($body, $item['text']), "$slug $locale");
                $this->assertLessThan(strpos($body, $item['before']), strpos($body, $item['text']), "$slug $locale paragraph comes before the heading");
            }
        }

        // a second run adds nothing
        $again = Post::all()->pluck('body', 'id')->all();
        $this->artisan('creatium:weave-article-links --apply')->assertSuccessful();
        $this->assertSame($again, Post::all()->pluck('body', 'id')->all());

        $this->artisan('creatium:weave-article-links --restore')->assertSuccessful();
        $this->assertSame($before, Post::all()->pluck('body', 'id')->all());
    }

    public function test_an_article_whose_heading_was_edited_is_skipped_and_texts_follow_the_rules(): void
    {
        $this->seed2();
        $post = Post::where('slug->bg', 'otzivi-v-google')->first();
        $post->body = ['bg' => 'Съвсем нов текст.', 'en' => $post->tr('body', 'en')];
        $post->save();

        $statuses = collect(ArticleLinks2026::plan())->where('slug', 'otzivi-v-google')->pluck('status', 'locale')->all();
        $this->assertSame('no-heading', $statuses['bg']);
        $this->assertSame('add', $statuses['en']);

        $hosts = [];
        foreach (ArticleLinks2026::data() as $slug => $locales) {
            foreach ($locales as $locale => $item) {
                $this->assertDoesNotMatchRegularExpression('/[–—:]|\s-\s/u', preg_replace('#\(/[^)]*\)#', '', $item['text']), "$slug $locale");
                preg_match_all('/\[([^\]]+)\]\((\/[^)]*)\)/u', $item['text'], $m);
                foreach ($m[2] as $i => $href) {
                    $this->assertSame($locale === 'en', str_starts_with($href, '/en/'), "$slug $locale $href");
                    if (! in_array($m[1][$i], ['LasePro'], true)) { $this->assertGreaterThanOrEqual(2, str_word_count($m[1][$i], 0, 'абвгдежзийклмнопрстуфхцчшщъьюяАБВГДЕЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЬЮЯ'), "anchor too short: {$m[1][$i]}"); }
                    $hosts[$locale][$href] = true;
                }
            }
        }
        // every internal target exists as a route
        foreach ($hosts as $locale => $targets) {
            foreach (array_keys($targets) as $href) {
                $path = strtok($href, '#');
                if (str_starts_with($path, '/blog/') || str_starts_with($path, '/en/blog/')) {
                    continue;
                }
                $this->get($path)->assertOk();
            }
        }
    }
}
