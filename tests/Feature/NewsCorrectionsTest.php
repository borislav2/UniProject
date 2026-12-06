<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\StarterBlogPosts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fact check of the news of the week 07.12 to 13.12.2026 (06.12.2026): the corrected texts reach posts that were already
 * imported with the earlier text, per language and field, never over an owner's edit and without moving updated_at.
 */
class NewsCorrectionsTest extends TestCase
{
    use RefreshDatabase;

    private function importedWithEarlierText(): void
    {
        foreach (['daily-2026-12-07-a.php', 'daily-2026-12-07-b.php'] as $file) {
            StarterBlogPosts::import(file: $file);
        }
        foreach (StarterBlogPosts::CORRECTED_NEWS as $slug) {
            $post = Post::where('slug->bg', $slug)->firstOrFail();
            $meta = is_file($f = database_path("data/blog-previous/$slug.meta.json")) ? json_decode(file_get_contents($f), true) : [];
            $post->body = ['bg' => StarterBlogPosts::refreshedPrevious($slug, 'bg'), 'en' => StarterBlogPosts::refreshedPrevious($slug, 'en')];
            foreach (['title', 'excerpt'] as $field) {
                if (isset($meta[$field])) {
                    $post->{$field} = $meta[$field];
                }
            }
            $post->timestamps = false;
            $post->updated_at = '2026-12-06 10:00:00';
            $post->save();
        }
    }

    public function test_earlier_text_is_replaced_without_touching_updated_at(): void
    {
        $this->importedWithEarlierText();

        $done = StarterBlogPosts::correctNews();

        $this->assertSame(['bg' => 10, 'en' => 10], $done, 'eight bodies plus the title and the excerpt of the Meta article');
        foreach (StarterBlogPosts::CORRECTED_NEWS as $slug) {
            $new = collect(['a', 'b'])->flatMap(fn ($p) => StarterBlogPosts::data("daily-2026-12-07-$p.php")['posts'])->firstWhere('slug', $slug);
            $post = Post::where('slug->bg', $slug)->firstOrFail();
            $this->assertSame(trim($new['body']), $post->body['bg'], $slug);
            $this->assertSame(trim($new['body_en']), $post->body['en'], $slug);
            $this->assertSame('2026-12-06 10:00:00', $post->updated_at->format('Y-m-d H:i:s'), "$slug keeps updated_at");
        }
        $meta = Post::where('slug->bg', 'meta-reklami-avtomatichni-promokodove-na-sayta')->firstOrFail();
        $this->assertSame('Реклами във Facebook с автоматични оферти от сайта', $meta->title['bg']);
        $this->assertSame('Facebook Ads Can Show Offers Found on Your Website', $meta->title['en']);

        $this->assertSame(['bg' => 0, 'en' => 0], StarterBlogPosts::correctNews(), 'a second run changes nothing');
    }

    public function test_an_owners_edit_stays(): void
    {
        $this->importedWithEarlierText();
        $slug = 'klikove-ot-ai-otgovorite-v-google-search-console';
        $post = Post::where('slug->bg', $slug)->firstOrFail();
        $post->body = ['bg' => 'Нашият собствен текст.', 'en' => $post->body['en']];
        $post->save();

        StarterBlogPosts::correctNews();

        $post->refresh();
        $this->assertSame('Нашият собствен текст.', $post->body['bg']);
        $this->assertNotSame(StarterBlogPosts::refreshedPrevious($slug, 'en'), $post->body['en']);
    }

    public function test_the_unverifiable_sources_are_gone(): void
    {
        foreach (['daily-2026-12-07-a.php', 'daily-2026-12-07-b.php'] as $file) {
            foreach (StarterBlogPosts::data($file)['posts'] as $post) {
                if (! in_array($post['slug'], StarterBlogPosts::CORRECTED_NEWS, true)) {
                    continue;
                }
                foreach (['wersm.com', 'retailtouchpoints.com', 'jonloomer.com', 'bolsteredmedia.com'] as $host) {
                    $this->assertStringNotContainsString($host, $post['body'] . $post['body_en'], $post['slug']);
                }
            }
        }
    }
}
