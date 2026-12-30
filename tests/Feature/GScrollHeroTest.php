<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GScrollHeroTest extends TestCase
{
    use RefreshDatabase;

    private function home(string $url, string $design = 'g'): string
    {
        config(['creatium.design' => $design]);

        return $this->get($url)->assertOk()->getContent();
    }

    public function test_bulgarian_home_has_the_headline_as_the_only_h1_and_both_links_without_steps(): void
    {
        $html = $this->home('/');

        // The headline is plain server text (the LCP); the wordmark is decorative and not a heading.
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
        $this->assertMatchesRegularExpression('/<h1 class="g-h">Изработваме дигитални услуги, които помагат на бизнеса ви да печели <em>клиенти<\/em>\.<\/h1>/u', $html);
        $this->assertMatchesRegularExpression('/<div class="g-sc-wm" aria-hidden="true">Creat<span class="g-sc-i">ı<span class="g-dot">/u', $html);
        $this->assertStringNotContainsString('g-sc-stk', $html);
        $this->assertStringNotContainsString('Клиентът ви търси', $html);
        $this->assertStringNotContainsString('счетоводна кантора София', $html);
        $this->assertStringNotContainsString('Скролнете', $html);
        $this->assertStringContainsString('href="#kontakt">Изпратете запитване', $html);
        $this->assertMatchesRegularExpression('~href="[^"]*/proverka-na-sait">Проверете сайта си~u', $html);
        $this->assertStringContainsString("resources/js/g-scroll.js", file_get_contents(resource_path('views/g/home.blade.php')));
        // Nothing starts hidden inline, the old canvas and the old cards are gone, the stage is decorative.
        $this->assertStringNotContainsString('data-g-clear', $html);
        $this->assertStringNotContainsString('g-sc-cg', $html);
        $this->assertStringContainsString('<canvas class="g-sc-topo" aria-hidden="true">', $html);
        $this->assertStringNotContainsString('<div class="g-sc-viz" aria-hidden="true">', $html);
        $this->assertStringNotContainsString('<div class="g-sc-paper" aria-hidden="true">', $html);
        $hero = substr($html, (int) strpos($html, 'class="g-sc"'), (int) strpos($html, 'id="proekti"'));
        $this->assertDoesNotMatchRegularExpression('/<h1[^>]*style=/', $hero);
        // Honest mock-up: the business sits in its place in the results, nothing animates it upwards (no ranking promise).
        $this->assertStringNotContainsString('class="row me"', $html);
        $this->assertDoesNotMatchRegularExpression('/g-sc-(lift|rise|rank|top1)|class="row[^"]*(lift|rise)/', $html);
        $js = file_get_contents(resource_path('js/g-scroll.js'));
        $this->assertDoesNotMatchRegularExpression('/lift\s*=|slotY|rank/i', $js);
    }

    public function test_base_layout_is_pure_css_and_reduced_motion_never_pins(): void
    {
        $css = file_get_contents(resource_path('css/g-scroll.css'));
        $js = file_get_contents(resource_path('js/g-scroll.js'));
        $this->assertStringNotContainsString('position: sticky', $css);
        $this->assertStringNotContainsString('.g-sc.is-on', $css);
        $this->assertStringNotContainsString('requestAnimationFrame', $js);
        $this->assertStringNotContainsString("addEventListener('scroll'", $js);
        $this->assertStringContainsString('ResizeObserver', $js);
        // The dot of the i is CSS and no map pin (owners, 30.12.2026); no three.js on the home page.
        $this->assertStringNotContainsString('three.', strtolower($js));
        $this->assertStringContainsString('.g-dot {', $css);
        $this->assertStringNotContainsString('g-pin', $css);
    }

    public function test_english_home_omits_the_story(): void
    {
        $html = $this->home('/en');

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
        foreach (['Your customer is searching', 'They find you', 'They like what they see', 'They write to you'] as $title) {
            $this->assertStringNotContainsString('<h2>' . $title . '</h2>', $html);
        }
        $this->assertStringNotContainsString('accountant Sofia', $html);
        $this->assertStringNotContainsString('>Scroll<', $html);
        $this->assertMatchesRegularExpression('~href="[^"]*/en/website-check">Check your website~', $html);
        $this->assertStringNotContainsString('Клиентът ви търси', $html);
    }

    public function test_saved_hero_copy_cannot_restore_the_steps(): void
    {
        \App\Models\ContentBlock::create(['key' => 'home_hero', 'locale' => 'bg', 'value' => ['title' => 'Старо заглавие', 'g_story' => [['title' => 'Клиентът ви търси']]]]);
        app(\App\Support\Content::class)->flush();
        $html = $this->home('/');
        $this->assertStringNotContainsString('Клиентът ви търси', $html);
        $this->assertStringContainsString('Старо заглавие', $html);
    }

    public function test_the_current_design_home_is_unchanged(): void
    {
        $html = $this->home('/', 'current');
        foreach (['g-sc', 'data-g-scene', 'g-scroll'] as $marker) {
            $this->assertStringNotContainsString($marker, $html);
        }
        $this->assertStringNotContainsString('Клиентът ви търси', $html);
    }

    public function test_the_script_and_styles_are_small_plain_and_free_of_libraries(): void
    {
        $js = file_get_contents(resource_path('js/g-scroll.js'));
        $this->assertLessThan(30000, strlen($js));
        $this->assertStringNotContainsString('import ', $js);
        $this->assertStringContainsString('{ passive: true }', $js);
        $this->assertStringContainsString("'./g-scroll.css'", file_get_contents(resource_path('css/g-lean.css')));
        $this->assertStringNotContainsString('g-home.js', file_get_contents(base_path('vite.config.js')));
        $this->assertStringContainsString('resources/js/g-scroll.js', file_get_contents(base_path('vite.config.js')));
    }
}
