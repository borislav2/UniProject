<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Support\Seo\PostPlaceholders;
use App\Support\Seo\PostRevisions;
use App\Support\Seo\PriceArticle2026;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO phase 1 (21.12.2026): price placeholders in post bodies and the safe update of the price article. */
class PriceArticleTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(): Post
    {
        $user = User::factory()->create(['name' => 'Борислав Костадинов']);
        $cat = PostCategory::create(['name' => ['bg' => 'Сайтове'], 'slug' => ['bg' => 'sajtove']]);

        return Post::create([
            'post_category_id' => $cat->id, 'user_id' => $user->id,
            'title' => ['bg' => 'Колко струва сайт през 2026 г.? Ето за какво всъщност плащате', 'en' => 'How much does a website cost in 2026'],
            'slug' => ['bg' => 'kolko-struva-sait', 'en' => 'how-much-does-a-website-cost'],
            'excerpt' => ['bg' => 'Старо.', 'en' => 'Old.'],
            'body' => ['bg' => 'Старият текст на статията.', 'en' => 'The old text.'],
            'meta_title' => ['bg' => 'Колко струва сайт през 2026 г. и за какво плащате'],
            'status' => 'published', 'published_at' => '2026-12-04 10:00:00',
        ]);
    }

    public function test_placeholders_read_prices_from_the_packages_and_follow_a_change(): void
    {
        config(['creatium.design' => 'g']);
        $html = PostPlaceholders::expand('A [[plan:0:monthly]] B [[plans_table]] C [[plan:9:monthly]] D [[free_months]]', 'bg');
        $this->assertStringContainsString('€200', $html);
        $this->assertStringContainsString('€600', $html);
        $this->assertStringContainsString('| Пакет', $html);
        $this->assertStringNotContainsString('[[', $html);
        $this->assertSame('Без заместители.', PostPlaceholders::expand('Без заместители.', 'bg'));

        $plans = config('creatium.plans');
        $plans['g_items'][0]['monthly'] = '€250';
        config(['creatium.plans' => $plans]);
        app(\App\Support\Content::class)->flush();
        $this->assertStringContainsString('€250', PostPlaceholders::expand('[[plan:0:monthly]]', 'bg'));
    }

    public function test_dry_run_changes_nothing_apply_backs_up_and_restore_returns_everything(): void
    {
        $post = $this->makePost();
        $before = Post::find($post->id);

        $this->artisan('creatium:update-price-article')->assertSuccessful();
        $this->assertSame($before->body, Post::find($post->id)->body);
        $this->assertFileExists(storage_path('app/seo-previews/kolko-struva-sait.bg.md'));

        $this->artisan('creatium:update-price-article --apply')->assertSuccessful();
        $new = Post::find($post->id);
        $this->assertSame('Колко струва изработката на сайт?', $new->tr('title', 'bg'));
        $this->assertStringContainsString('[[plans_table]]', $new->tr('body', 'bg'));
        $this->assertSame('How Much Does Website Development Cost?', $new->tr('title', 'en'));
        $this->assertSame('kolko-struva-sait', $new->tr('slug', 'bg'));
        $this->assertSame($before->user_id, $new->user_id);
        $this->assertSame($before->post_category_id, $new->post_category_id);
        $this->assertTrue($before->published_at->equalTo($new->published_at));
        $this->assertCount(1, PostRevisions::all($new));

        // a second apply is refused
        $this->artisan('creatium:update-price-article --apply')->assertFailed();

        $html = $this->get('/blog/kolko-struva-sait')->assertOk()->getContent();
        $this->assertStringContainsString('<h1', $html);
        $this->assertStringContainsString('Колко струва изработката на сайт?', $html);
        $this->assertStringContainsString('€200', $html);
        $this->assertStringNotContainsString('[[', $html);
        $this->get('/blog/kolko-struva-sait.md')->assertOk()->assertSee('| Пакет', false);
        $this->get('/en/blog/how-much-does-a-website-cost')->assertOk()->assertSee('Core Build', false);

        $this->artisan('creatium:update-price-article --restore')->assertSuccessful();
        $back = Post::find($post->id);
        $this->assertSame($before->body, $back->body);
        $this->assertSame($before->title, $back->title);
        $this->assertSame($before->meta_title, $back->meta_title);
        $this->assertTrue($before->updated_at->equalTo($back->updated_at));
    }

    public function test_the_new_text_follows_the_copy_rule(): void
    {
        foreach (PriceArticle2026::content() as $locale => $data) {
            $text = $data['title']."\n".$data['meta_title']."\n".$data['meta_description']."\n".$data['excerpt']."\n".$data['body'];
            $this->assertDoesNotMatchRegularExpression('/[–—]|[^\n]\s-\s/u', preg_replace('/^- /m', '', $text), $locale);
            $this->assertStringNotContainsString('безплатна консултация', mb_strtolower($text));
            $this->assertDoesNotMatchRegularExpression('/[€]\s?\d/u', $data['body'], "$locale: no hard-coded price");
            $plain = preg_replace('/\[[^\]]*\]\([^)]*\)|https?:\S+|\d{1,2}:\d{2}/u', '', $data['title'].$data['meta_title'].$data['meta_description'].$data['excerpt']);
            $this->assertStringNotContainsString(':', $plain);
        }
    }

    /** The price article answers „колко струва“ (information); /paketi owns „пакети и цени“ and the service page owns „изработка на сайт“ (offer). */
    public function test_the_price_article_does_not_compete_with_the_packages_and_service_pages_for_the_same_phrase(): void
    {
        $data = PriceArticle2026::content();
        $this->assertStringNotContainsString('пакети', mb_strtolower($data['bg']['meta_title']));
        $this->assertStringNotContainsString('packages', mb_strtolower($data['en']['meta_title']));
        $this->assertLessThanOrEqual(540, \App\Support\Seo\Snippet::width($data['bg']['meta_title'], 20));
        $this->assertLessThanOrEqual(540, \App\Support\Seo\Snippet::width($data['en']['meta_title'], 20));

        config(['creatium.design' => 'g']);
        $titles = [];
        foreach (['/', '/paketi', '/uslugi/izrabotka-na-sait', '/izrabotka-na-sait-za-malak-biznes'] as $path) {
            preg_match('/<title>(.*?)<\/title>/su', $this->get($path)->getContent(), $m);
            $titles[$path] = html_entity_decode($m[1]);
        }
        $titles['article'] = $data['bg']['meta_title'];
        $heads = array_map(fn ($t) => implode(' ', array_slice(preg_split('/[\s,|]+/u', mb_strtolower($t), -1, PREG_SPLIT_NO_EMPTY), 0, 4)), $titles);
        $this->assertCount(count($heads), array_unique($heads), 'no two titles of the price cluster start with the same four words: '.json_encode($heads, JSON_UNESCAPED_UNICODE));
        $this->assertStringStartsWith('колко струва', mb_strtolower($titles['article']));
    }

    public function test_force_does_not_overwrite_the_original_copy_and_restore_ignores_other_revisions(): void
    {
        $post = $this->makePost();
        $before = Post::find($post->id);
        $this->artisan('creatium:update-price-article --apply')->assertSuccessful();
        $this->artisan('creatium:update-price-article --apply --force')->assertSuccessful();
        $this->assertCount(1, PostRevisions::all(Post::find($post->id)), 'a forced rewrite keeps the single original copy');
        PostRevisions::save(Post::find($post->id), 'another-tool');

        $this->artisan('creatium:update-price-article --restore')->assertSuccessful();
        $back = Post::find($post->id);
        $this->assertSame($before->body, $back->body);
        $this->assertSame($before->excerpt, $back->excerpt);
        $this->assertSame($before->title, $back->title);
    }
}
