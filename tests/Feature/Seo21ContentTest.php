<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\Seo\ArticleLinks2026;
use App\Support\Seo\PostRevisions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO phase 2.1 (21.12.2026): local examples, industry structure sections, extra FAQ, demo note and two article links. */
class Seo21ContentTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['advokat', 'kashta-za-gosti', 'nedvizhimi-imoti', 'fitnes'];

    private const QUESTIONS = [
        'advokat' => ['Може ли клиентът да избере правна област при запитване?', 'Как се представят няколко адвокати в една кантора?'],
        'kashta-za-gosti' => ['Може ли календарът да се синхронизира с Booking и Airbnb?', 'Може ли да задавам сезонни цени?'],
        'nedvizhimi-imoti' => ['Може ли всеки брокер да има собствен профил?', 'Как клиентът заявява оглед на конкретен имот?'],
        'fitnes' => ['Може ли сайтът да показва свободните места за тренировка?', 'Може ли всеки треньор да има собствен профил и график?'],
    ];

    private function faqLd(string $html): array
    {
        preg_match_all('~<script type="application/ld\+json">\s*(.*?)\s*</script>~s', $html, $m);
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            foreach ($data['@graph'] ?? [$data] as $node) {
                if (($node['@type'] ?? null) === 'FAQPage') {
                    return $node['mainEntity'];
                }
            }
        }

        return [];
    }

    public function test_the_four_pages_have_their_own_structure_and_two_questions_in_the_page_and_in_faqpage(): void
    {
        $structures = [];
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            foreach (self::PAGES as $slug) {
                $html = $this->get("/izrabotka-na-sait-za-$slug")->assertOk()->getContent();
                $st = config("creatium.industry_pages.$slug.site_structure");
                $this->assertStringContainsString('Примерна структура на сайта', $html, "$design $slug");
                foreach ($st['pages'] as [$name]) {
                    $this->assertStringContainsString(e($name), $html, "$design $slug page $name");
                }
                $this->assertStringContainsString($st['journey_title'], $html);
                $this->assertSame(1, substr_count($html, '<h1'), "$design $slug one h1");
                $structures[$slug] = json_encode($st['pages'], JSON_UNESCAPED_UNICODE);

                $ld = $this->faqLd($html);
                $names = array_column($ld, 'name');
                foreach (self::QUESTIONS[$slug] as $question) {
                    $this->assertContains($question, $names, "$design $slug FAQPage");
                    $this->assertStringContainsString($question, strip_tags($html), "$design $slug visible");
                }
                // FAQPage mirrors the visible questions exactly
                foreach ($ld as $item) {
                    $this->assertStringContainsString(e($item['name']), $html);
                }
                $this->assertSame(count($names), count(array_unique($names)), "$design $slug no duplicated questions");
            }
        }
        $this->assertCount(4, array_unique($structures), 'each industry has its own structure');
        $this->assertStringNotContainsString('Примерна структура на сайта', $this->get('/izrabotka-na-sait-za-restorant')->getContent());
    }

    public function test_new_texts_follow_the_copy_rule_and_promise_no_unverified_integration(): void
    {
        foreach (self::PAGES as $slug) {
            $page = config("creatium.industry_pages.$slug");
            $flat = json_encode([$page['site_structure'], $page['faq_extra']], JSON_UNESCAPED_UNICODE);
            preg_match_all('/"((?:[^"\\\\]|\\\\.)*)"/u', $flat, $strings);
            foreach ($strings[1] as $text) {
                $this->assertDoesNotMatchRegularExpression('/[–—]|\s-\s|(?<!\d):(?!\d)/u', $text, "$slug: $text");
            }
            $this->assertStringNotContainsString('€', $flat, "$slug no prices in the new texts");
        }
        $gosti = config('creatium.industry_pages.kashta-za-gosti.faq_extra.0.1');
        $this->assertStringContainsString('Не обещаваме готова синхронизация', $gosti);
        $this->assertStringContainsString('не е включена по подразбиране', config('creatium.industry_pages.fitnes.faq_extra.0.1'));
    }

    public function test_the_google_profile_service_page_shows_local_examples_with_contextual_links_once(): void
    {
        // Design G does not show the examples since the video review of 26.12.2026.
        config(['creatium.design' => 'g']);
        $this->assertStringNotContainsString('id="local-examples"', $this->get('/uslugi/google-profil-i-otzivi')->assertOk()->getContent());
        foreach (['current'] as $design) {
            config(['creatium.design' => $design]);
            $html = $this->get('/uslugi/google-profil-i-otzivi')->assertOk()->getContent();
            $this->assertStringContainsString('Как изглежда това при различни местни бизнеси', $html);
            foreach (self::PAGES as $slug) {
                $href = 'href="'.url("/izrabotka-na-sait-za-$slug").'"';
                $section = substr($html, (int) strpos($html, 'id="local-examples"'));
                $section = substr($section, 0, (int) strpos($section, '</section>'));
                $this->assertSame(1, substr_count($section, $href), "$design $slug linked once in the section");
            }
            $en = $this->get('/en/services/google-business-profile')->assertOk()->getContent();
            $this->assertStringContainsString('What this looks like for different local businesses', $en);
            $this->assertStringNotContainsString('izrabotka-na-sait-za-', substr($en, (int) strpos($en, 'id="local-examples"'), 3000));
        }
        $this->assertStringNotContainsString('id="local-examples"', $this->get('/uslugi/izrabotka-na-sait')->getContent());
    }

    public function test_the_two_booking_articles_get_one_contextual_link_and_can_be_restored(): void
    {
        foreach (ArticleLinks2026::data('phase21') as $slug => $locales) {
            Post::create([
                'title' => ['bg' => "Статия $slug"], 'slug' => ['bg' => $slug], 'excerpt' => ['bg' => 'Кратко.'],
                'body' => ['bg' => "Увод.\n\n{$locales['bg']['before']}\n\nСтарият текст."], 'status' => 'published', 'published_at' => now()->subDays(20),
            ]);
        }
        $before = Post::all()->pluck('body', 'id')->all();

        $this->artisan('creatium:weave-article-links --set=phase21')->assertSuccessful();
        $this->assertSame($before, Post::all()->pluck('body', 'id')->all(), 'dry run');

        $this->artisan('creatium:weave-article-links --set=phase21 --apply')->assertSuccessful();
        $this->artisan('creatium:weave-article-links --set=phase21 --apply')->assertSuccessful();
        foreach (Post::all() as $post) {
            $this->assertSame(1, substr_count($post->tr('body', 'bg'), '](/izrabotka-na-sait-za-kashta-za-gosti)'));
            $this->assertCount(1, PostRevisions::all($post));
        }

        // the phase 1 restore never touches phase 2.1 copies
        $this->artisan('creatium:weave-article-links --restore')->assertSuccessful();
        $this->assertNotSame($before, Post::all()->pluck('body', 'id')->all());

        $this->artisan('creatium:weave-article-links --set=phase21 --restore')->assertSuccessful();
        $this->assertSame($before, Post::all()->pluck('body', 'id')->all());

        $this->artisan('creatium:weave-article-links --set=nope')->assertFailed();
        $this->get('/izrabotka-na-sait-za-kashta-za-gosti')->assertOk();
    }
}
