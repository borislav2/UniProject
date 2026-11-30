<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Models\Post;
use App\Support\Seo\SiteHealth;
use App\Support\Seo\Snippet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** „SEO здраве“ от 30.11.2026: етикети с пиксели, страница 2 със собствено заглавие и всички статии до 3 клика. */
class SeoHealthFixesTest extends TestCase
{
    use RefreshDatabase;

    private function posts(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            Post::create([
                'title' => ['bg' => "Статия номер $i за сайтове", 'en' => "Article number $i about websites"],
                'slug' => ['bg' => "statia-$i", 'en' => "article-$i"],
                'excerpt' => ['bg' => "Кратко описание на статия номер $i.", 'en' => "A short description of article $i."],
                'body' => ['bg' => 'Текст на статията.', 'en' => 'Text of the article.'],
                'status' => 'published',
                'published_at' => now()->subDays($i),
            ]);
        }
    }

    public function test_the_measure_names_characters_pixels_and_the_reason(): void
    {
        // 57 Cyrillic characters are inside 30 to 60 but over 561 px: the text must say so.
        $wide = str_repeat('Ж', 57);
        $text = Snippet::measure($wide, false);
        $this->assertStringContainsString('57 знака', $text);
        $this->assertStringContainsString('над 561 px', $text);
        $this->assertStringNotContainsString('над 60 знака', $text);
        $this->assertSame('20 знака, ' . round(Snippet::width(str_repeat('i', 20))) . ' px (под 30 знака)', Snippet::measure(str_repeat('i', 20), false));
        $this->assertStringContainsString('над 155 знака', Snippet::measure(str_repeat('i', 160), true));
        $this->assertStringNotContainsString('(', Snippet::measure('Нормално заглавие за страница на сайта', false));

        $labels = SiteHealth::ISSUES;
        $this->assertStringContainsString('твърде широки', $labels['title_length'][1]);
        $this->assertStringContainsString('561 px', $labels['title_length'][1]);
        $this->assertStringContainsString('985 px', $labels['description_length'][1]);
    }

    public function test_a_page_note_never_pushes_an_admin_title_over_the_limits(): void
    {
        $note = ', страница 2';
        $long = 'Блог за Уеб Дизайн и Дигитален Маркетинг | Creatium Lab';
        $result = Snippet::withNote($long, $note);
        $this->assertSame('ok', Snippet::titleState($result));
        $this->assertStringEndsWith($note, $result);
        $this->assertSame('Блог за Уеб Дизайн и Дигитален Маркетинг' . $note, $result);

        $this->assertSame('Кратко' . $note, Snippet::withNote('Кратко', $note));
        $veryLong = 'Много дълго заглавие, което е написано в администрацията и не се събира нито с бележка, нито без нея';
        $this->assertSame('ok', Snippet::titleState(Snippet::withNote($veryLong, $note)));
    }

    public function test_blog_page_two_with_an_admin_meta_title_fits_in_both_languages(): void
    {
        $this->posts(11);
        ContentBlock::create(['key' => 'seo:blog.index', 'locale' => 'bg', 'value' => ['meta_title' => 'Блог за Уеб Дизайн и Дигитален Маркетинг | Creatium Lab']]);
        ContentBlock::create(['key' => 'seo:blog.index', 'locale' => 'en', 'value' => ['meta_title' => 'Web Design & Digital Marketing Blog for SMBs | Creatium Lab']]);
        foreach (['/blog?page=2', '/en/blog?page=2'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $title = html_entity_decode(preg_match('#<title>(.*?)</title>#su', $html, $m) ? $m[1] : '');
            $this->assertSame('ok', Snippet::titleState($title), "$url: $title (" . Snippet::measure($title, false) . ')');
            $this->assertMatchesRegularExpression('/(страница|page) 2$/u', $title);
        }
        // Page one is shown as typed.
        $first = $this->get('/blog')->getContent();
        $this->assertStringContainsString('<title>Блог за Уеб Дизайн и Дигитален Маркетинг | Creatium Lab</title>', $first);
    }

    public function test_the_list_links_every_page_number_in_both_designs(): void
    {
        $this->posts(30);
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            foreach (['/blog' => '/blog?page=', '/en/blog' => '/en/blog?page='] as $path => $prefix) {
                $html = $this->get($path)->assertOk()->getContent();
                foreach ([2, 3, 4] as $n) {
                    $this->assertStringContainsString('href="http://localhost' . $prefix . $n . '"', $html, "$design $path page $n");
                }
            }
        }
        $this->assertSame([1, 2, 3], page_numbers(2, 3));
        $many = page_numbers(12, 40);
        $this->assertContains(1, $many);
        $this->assertContains(40, $many);
        $this->assertContains(10, $many);
        $this->assertContains(14, $many);
        $this->assertLessThan(20, count($many));
    }

    public function test_every_post_is_within_three_clicks_in_both_languages_and_designs(): void
    {
        config(['creatium.seo_health.max_urls' => 400]);
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            if (Post::count() === 0) {
                $this->posts(70);
            }
            $report = (new SiteHealth)->run();
            $rows = collect($report->data['rows'])->keyBy('p');
            $this->assertArrayNotHasKey('deep_pages', array_filter($report->data['issues']), $design . ': ' . json_encode(array_slice($report->data['issues']['deep_pages'] ?? [], 0, 3)));
            $this->assertLessThanOrEqual(3, $report->data['max_depth'], $design);
            $this->assertSame(0, $rows['/en']['d'], 'the English home starts its own count');
            $this->assertNotNull($rows['/en/blog/article-70']['d'] ?? null, $design);
            $this->assertLessThanOrEqual(3, $rows['/en/blog/article-70']['d']);
            $this->assertLessThanOrEqual(3, $rows['/blog/statia-70']['d']);
        }
    }
}
