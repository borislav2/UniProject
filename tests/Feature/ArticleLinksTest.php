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

    public function test_hand_added_links_and_repeated_runs_never_duplicate_and_restore_only_touches_this_commands_copy(): void
    {
        $this->seed2();
        // an editor already added the same links by hand (different wording)
        $post = Post::where('slug->bg', 'otzivi-v-google')->first();
        $item = ArticleLinks2026::data()['otzivi-v-google']['bg'];
        preg_match_all('/\]\(([^)]+)\)/', $item['text'], $m);
        $hand = 'Ръчно добавен абзац '.implode(' ', array_map(fn ($h) => "[връзка]($h)", $m[1])).'.';
        $post->body = ['bg' => "Увод.\n\n$hand\n\n{$item['before']}\n\nТекст.", 'en' => $post->tr('body', 'en')];
        $post->save();
        $statuses = collect(ArticleLinks2026::plan())->where('slug', 'otzivi-v-google')->pluck('status', 'locale')->all();
        $this->assertSame('present', $statuses['bg']);

        $this->artisan('creatium:weave-article-links --apply')->assertSuccessful();
        $this->artisan('creatium:weave-article-links --apply')->assertSuccessful();
        foreach (ArticleLinks2026::data() as $slug => $locales) {
            $p = Post::where('slug->bg', $slug)->first();
            $this->assertCount($slug === 'otzivi-v-google' ? 1 : 1, \App\Support\Seo\PostRevisions::all($p), "$slug has one revision after two runs");
            foreach ($locales as $locale => $it) {
                preg_match_all('/\]\(([^)]+)\)/', $it['text'], $mm);
                foreach ($mm[1] as $href) {
                    $this->assertSame(1, substr_count($p->tr('body', $locale), "]($href)"), "$slug $locale $href appears once");
                }
            }
        }
        // a revision from another tool is never restored by this command
        $p = Post::where('slug->bg', 'kakvo-e-geo')->first();
        $before = $p->body;
        \App\Support\Seo\PostRevisions::save($p, 'another-tool');
        $this->artisan('creatium:weave-article-links --restore')->assertSuccessful();
        $this->assertNotSame($before, Post::find($p->id)->body, 'restored to the original, not to the other tool copy');
        $this->assertStringNotContainsString(ArticleLinks2026::data()['kakvo-e-geo']['bg']['text'], Post::find($p->id)->tr('body', 'bg'));
    }
}
