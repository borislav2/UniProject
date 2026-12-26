<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Support\Seo\ArticleEdits;
use App\Support\Seo\PostRevisions;
use App\Support\Seo\Snippet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO фаза 3, задача 1: намеренията на ценовите страници, блоковете по каталог и безопасната команда. */
class PriceIntentTest extends TestCase
{
    use RefreshDatabase;

    private const PRICE = 'kolko-struva-sait';

    private const BUDGET = 'kolko-struva-sait-za-malak-biznes-2026';

    private const NEW_PRICES = '/€(39|79|149|249|390|499|790|899)(?!\d)|€1.490/u';

    private const OLD_PRICES = '/€(200|400|600)(?!\d)|€(2|4|6).000|Core Изграждане|Core Build/u';

    private function seedArticles(): void
    {
        $user = User::factory()->create(['name' => 'Борислав Костадинов']);
        $cat = PostCategory::create(['name' => ['bg' => 'Сайтове', 'en' => 'Websites'], 'slug' => ['bg' => 'sajtove', 'en' => 'websites']]);
        $base = ['post_category_id' => $cat->id, 'user_id' => $user->id, 'status' => 'published'];
        $price = Post::create($base + [
            'title' => ['bg' => 'Чернова', 'en' => 'Draft'], 'slug' => ['bg' => self::PRICE, 'en' => 'how-much-does-a-website-cost'],
            'excerpt' => ['bg' => 'x', 'en' => 'x'], 'body' => ['bg' => 'x', 'en' => 'x'], 'published_at' => '2026-12-04 10:00:00',
        ]);
        // Както е в production: първо командата от фаза 1.
        $this->artisan('creatium:update-price-article --apply')->assertSuccessful();
        \App\Models\OutreachSetting::put(PostRevisions::key($price), []);

        $edits = ArticleEdits::data('task1')[self::BUDGET];
        Post::create($base + [
            'title' => ['bg' => 'Колко струва сайт за малък бизнес през 2026 година', 'en' => 'How Much a Small Business Website Costs in 2026'],
            'slug' => ['bg' => self::BUDGET, 'en' => 'small-business-website-cost-2026'],
            'excerpt' => ['bg' => 'y', 'en' => 'y'], 'published_at' => '2026-11-23 09:00:00',
            'meta_title' => ['bg' => 'Цена на сайт за малък бизнес през 2026', 'en' => 'Small business website cost in 2026'],
            'body' => ['bg' => implode("\n\n", array_column($edits['bg'], 0)), 'en' => implode("\n\n", array_column($edits['en'], 0))],
        ]);
        $this->artisan('creatium:apply-article-edits --apply')->assertSuccessful();
    }

    private function article(string $url): string
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match('/<article.*<\/article>/su', $html, $m);

        return str_replace("\u{00A0}", ' ', html_entity_decode($m[0] ?? $html));
    }

    public function test_preview_apply_restore_and_a_manual_edit_is_left_alone(): void
    {
        $this->seedArticles();
        $before = Post::where('slug->bg', self::PRICE)->first();

        $this->assertSame(['change'], collect(ArticleEdits::plan('intent'))->pluck('status')->unique()->values()->all());
        $this->artisan('creatium:apply-article-edits --set=intent')->assertSuccessful();
        $this->assertSame($before->body, $before->fresh()->body, 'a preview writes nothing');

        $this->artisan('creatium:apply-article-edits --set=intent --apply')->assertSuccessful();
        $after = $before->fresh();
        $this->assertSame('Колко струва изработката на уеб сайт?', $after->tr('title', 'bg'));
        $this->assertSame('Колко струва изработката на сайт? Цени и примери', $after->tr('meta_title', 'bg'));
        $this->assertSame(self::PRICE, $after->tr('slug', 'bg'));
        $this->assertSame(['applied'], collect(ArticleEdits::plan('intent'))->pluck('status')->unique()->values()->all());

        $this->artisan('creatium:apply-article-edits --set=intent --restore')->assertSuccessful();
        $this->assertSame($before->body, $after->fresh()->body);
        $this->assertSame($before->title, $after->fresh()->title);
        $this->assertSame($before->meta_title, $after->fresh()->meta_title);

        $post = $before->fresh();
        $post->meta_title = ['bg' => 'Мое заглавие'] + (array) $post->meta_title;
        $post->save();
        $rows = collect(ArticleEdits::plan('intent'))->where('slug', self::PRICE)->keyBy('locale');
        $this->assertSame('edited', $rows['bg']['status']);
        $this->artisan('creatium:apply-article-edits --set=intent --apply')->assertSuccessful();
        $this->assertSame('Мое заглавие', $post->fresh()->tr('meta_title', 'bg'));
    }

    public function test_each_catalog_shows_only_its_own_prices_in_both_designs_and_languages(): void
    {
        $this->seedArticles();
        $this->artisan('creatium:apply-article-edits --set=intent --apply')->assertSuccessful();

        foreach (['legacy', '2027'] as $catalog) {
            foreach (['g', 'current'] as $design) {
                config(['creatium.catalog' => $catalog, 'creatium.design' => $design]);
                app(\App\Support\Content::class)->flush();
                foreach (['/blog/' . self::PRICE, '/en/blog/how-much-does-a-website-cost'] as $url) {
                    $text = $this->article($url);
                    $label = "$catalog $design $url";
                    $this->assertStringNotContainsString('[[', $text, $label);
                    if ($catalog === 'legacy') {
                        $this->assertMatchesRegularExpression('/€200/u', $text, $label);
                        $this->assertDoesNotMatchRegularExpression(self::NEW_PRICES, $text, $label);
                    } else {
                        foreach (['€39', '€390', '€468', '€249'] as $needle) {
                            $this->assertStringContainsString($needle, $text, "$label $needle");
                        }
                        $this->assertDoesNotMatchRegularExpression(self::OLD_PRICES, $text, $label);
                        $this->assertDoesNotMatchRegularExpression('/реклама, имейл комуникация|advertising, email communication/u', $text, $label);
                    }
                    $this->assertStringContainsString($url[1] === 'e' ? 'Total cost for 12 months' : 'Общ разход за 12 месеца', $text, $label);
                }
            }
        }
    }

    public function test_a_price_change_reaches_the_tables(): void
    {
        $this->seedArticles();
        $this->artisan('creatium:apply-article-edits --set=intent --apply')->assertSuccessful();
        config(['creatium.design' => 'g', 'creatium.catalog' => '2027']);
        \App\Models\Plan::where('slug', 'start')->firstOrFail()->update(['monthly' => 45]);
        $text = $this->article('/blog/' . self::PRICE);
        foreach (['€45', '€540', '€450', '€90'] as $needle) {
            $this->assertStringContainsString($needle, $text);
        }
    }

    public function test_new_prices_stay_hidden_in_production_until_the_terms_are_approved(): void
    {
        config(['creatium.catalog' => '2027', 'creatium.design' => 'g']);
        $this->app['env'] = 'production';
        $this->assertStringNotContainsString('€39', \App\Support\Seo\PostPlaceholders::expand('[[price:answer]] [[price:faq]] [[price:payments]]', 'bg'));
    }

    public function test_unique_titles_and_descriptions_and_the_links_between_the_pages(): void
    {
        $this->seedArticles();
        $this->artisan('creatium:apply-article-edits --set=intent --apply')->assertSuccessful();
        config(['creatium.design' => 'g']);
        $pages = ['/', '/paketi', '/uslugi/izrabotka-na-sait', '/izrabotka-na-sait-za-malak-biznes', '/proekti', '/blog/' . self::PRICE, '/blog/' . self::BUDGET];

        $titles = $descriptions = $html = [];
        foreach ($pages as $path) {
            $html[$path] = $this->get($path)->assertOk()->getContent();
            preg_match('/<title>(.*?)<\/title>/su', $html[$path], $t);
            preg_match('/name="description" content="([^"]*)"/su', $html[$path], $d);
            $titles[] = mb_strtolower(html_entity_decode($t[1]));
            $descriptions[] = html_entity_decode($d[1]);
            $this->assertSame(1, preg_match_all('/<h1\b/', $html[$path]), $path);
            $this->assertStringContainsString('<link rel="canonical" href="' . url($path) . '"', $html[$path], $path);
            $this->assertLessThanOrEqual(561, Snippet::width(html_entity_decode($t[1]), 20), $path);
        }
        $this->assertSame($titles, array_values(array_unique($titles)));
        $this->assertSame($descriptions, array_values(array_unique($descriptions)));

        $links = [
            '/' => ['/paketi', '/uslugi/izrabotka-na-sait'],
            '/paketi' => ['/blog/' . self::PRICE],
            '/uslugi/izrabotka-na-sait' => ['/paketi', '/blog/' . self::PRICE],
            // The owners removed the industry links from the footer (26.12.2026); the small business page is linked from the projects page.
            '/proekti' => ['/izrabotka-na-sait-za-malak-biznes'],
            '/izrabotka-na-sait-za-malak-biznes' => ['/paketi', '/uslugi/izrabotka-na-sait', '/blog/' . self::BUDGET],
            '/blog/' . self::PRICE => ['/paketi', '/uslugi/izrabotka-na-sait', '/proekti/pokrivi-burgas', '/proekti/lasepro', '/proverka-na-sait', '/blog/' . self::BUDGET],
            '/blog/' . self::BUDGET => ['/paketi', '/uslugi/izrabotka-na-sait', '/izrabotka-na-sait-za-malak-biznes', '/blog/' . self::PRICE],
        ];
        foreach ($links as $from => $targets) {
            foreach ($targets as $to) {
                $this->assertMatchesRegularExpression('#href="(' . preg_quote(url('/'), '#') . ')?' . preg_quote($to, '#') . '["\#?]#', $html[$from], "$from -> $to");
            }
        }
        foreach (['current'] as $design) {
            config(['creatium.design' => $design]);
            foreach (['/paketi', '/uslugi/izrabotka-na-sait', '/en/packages', '/en/services/website-design'] as $path) {
                $this->get($path)->assertOk()->assertSee('data-price-article', false);
            }
        }
    }

    public function test_the_new_texts_keep_the_copy_rule(): void
    {
        $this->seedArticles();
        $this->artisan('creatium:apply-article-edits --set=intent --apply')->assertSuccessful();
        foreach (['legacy', '2027'] as $catalog) {
            config(['creatium.catalog' => $catalog, 'creatium.design' => 'g']);
            app(\App\Support\Content::class)->flush();
            foreach (Post::all() as $post) {
                foreach (['bg', 'en'] as $locale) {
                    $body = \App\Support\Seo\PostPlaceholders::expand($post->tr('body', $locale), $locale);
                    $text = preg_replace(['/\]\([^)]*\)/', '/^- /m', '/\| --- .*$/m'], '', implode("\n", [$post->tr('title', $locale), $post->tr('meta_title', $locale), $post->tr('meta_description', $locale), $body]));
                    if ($post->tr('slug', 'bg') === self::PRICE) {
                        $this->assertDoesNotMatchRegularExpression('/[–—]|[^\n]\s-\s/u', $text, "$catalog $locale");
                        $this->assertDoesNotMatchRegularExpression('/\p{L}:\s/u', $text, "$catalog $locale");
                    }
                }
            }
        }
    }

    public function test_every_standard_plan_is_shown_as_a_starting_price(): void
    {
        config(['creatium.catalog' => '2027', 'creatium.design' => 'g']);
        foreach (['/paketi' => ['от €39', 'от €79', 'от €149'], '/en/packages' => ['from €39', 'from €79', 'from €149'], '/' => ['от €468'], '/llms.txt' => ['от €39']] as $url => $needles) {
            $text = str_replace("\u{00A0}", ' ', html_entity_decode($this->get($url)->assertOk()->getContent()));
            foreach ($needles as $needle) {
                $this->assertStringContainsString($needle, $text, "$url $needle");
            }
        }
        $this->assertSame('от 39', \App\Support\ClientEmails::all()['offer-start']['fields']['monthly_price']['default']);
    }

    public function test_software_leaves_the_pro_package_and_only_default_texts_change(): void
    {
        foreach (['bg' => 'creatium', 'en' => 'creatium_en'] as $locale => $file) {
            $this->assertDoesNotMatchRegularExpression('/собствен софтуер|custom software/iu', json_encode(config("$file.plans"), JSON_UNESCAPED_UNICODE), $locale);
        }
        [$title, $text] = \App\Support\ProSoftware2027::POINTS[0];
        $old = ['g_items' => [['groups' => [['title' => 'Управление на каналите, софтуер и кампании', 'points' => [['title' => 'Уебсайт', 'text' => 'а'], ['title' => $title, 'text' => $text], ['title' => $title, 'text' => 'Мой текст']]]]]]];
        $group = \App\Support\ProSoftware2027::transform($old)['g_items'][0]['groups'][0];
        $this->assertSame('Управление на каналите и кампании', $group['title']);
        $this->assertSame([['title' => 'Уебсайт', 'text' => 'а'], ['title' => $title, 'text' => 'Мой текст']], $group['points']);
    }
}
