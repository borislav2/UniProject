<?php

namespace Tests\Feature;

use App\Support\Seo\Snippet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO phase 1 (21.12.2026): /proverka-na-sait is built around the search phrases and says only what the check really does. */
class SiteCheckPageSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_has_phrase_title_h1_sections_and_honest_text_in_both_designs_and_languages(): void
    {
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            foreach (['/proverka-na-sait' => ['Безплатна SEO проверка на сайт онлайн', 'Какво проверяваме в сайта ви', 'Какво не прави проверката', 'Какво означава оценката'], '/en/website-check' => ['Free SEO Website Check Online', 'What we check on your website', 'What the check does not do', 'What the score means']] as $path => $texts) {
                $html = $this->get($path)->assertOk()->getContent();
                $this->assertSame(1, substr_count($html, '<h1'), "$design $path");
                // Design G keeps the score and the limits as questions in its FAQ.
                $texts = $design === 'g' ? [$texts[0], $texts[1], str_starts_with($path, '/en') ? 'What does the check not do?' : 'Какво не прави проверката?', str_starts_with($path, '/en') ? 'What does the score from 0 to 100 mean?' : 'Какво означава оценката от 0 до 100?'] : $texts;
                foreach ($texts as $text) {
                    $this->assertStringContainsString($text, $html, "$design $path $text");
                }
                $this->assertStringContainsString(($path === '/en/website-check' ? 'up to ' : 'до ').config('creatium.site_check.crawl_limit').($path === '/en/website-check' ? ' pages' : ' страници'), $html);
                if ($design === 'g') {
                    $this->assertStringContainsString('"FAQPage"', $html);
                }
            }
        }
    }

    public function test_the_study_link_appears_only_when_the_study_page_exists(): void
    {
        config(['creatium.design' => 'g']);
        $this->assertStringNotContainsString('/izsledvane-na-saitove', $this->get('/proverka-na-sait')->getContent());
        $this->get('/izsledvane-na-saitove')->assertNotFound();
    }

    public function test_titles_and_descriptions_fit_the_pixel_limits_and_the_copy_rules(): void
    {
        foreach (['bg', 'en'] as $locale) {
            $sc = $locale === 'en' ? config('creatium_en.site_check_page') : config('creatium.site_check_page');
            $this->assertLessThanOrEqual(540, Snippet::width($sc['seo_title'], 20), $locale);
            $this->assertLessThanOrEqual(985, Snippet::width($sc['meta_description'], 14), $locale);
            $this->assertLessThanOrEqual(155, mb_strlen($sc['meta_description']), $locale);
            $text = collect(['title', 'text', 'meta_description', 'seo_title', 'checks_title', 'checks_intro', 'report_note', 'score_title', 'limits_title', 'data_title', 'data_text', 'study_text'])->map(fn ($k) => $sc[$k])
                ->merge(array_merge(...array_map(fn ($c) => $c, $sc['checks'])))->merge($sc['score_text'])->merge($sc['limits'])->merge(array_merge(...array_map(fn ($f) => [$f['q'], $f['a']], $sc['faq'])))->implode("\n");
            $this->assertDoesNotMatchRegularExpression('/[–—]|\s-\s/u', $text, $locale);
            $this->assertStringNotContainsString(':', str_replace(':pages', '', $text), $locale);
        }
    }
}
