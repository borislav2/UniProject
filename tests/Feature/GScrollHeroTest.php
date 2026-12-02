<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Design G home, the scroll opening (resources/js/g-scroll.js, resources/css/g-scroll.css): server-rendered headline, four steps from
 * home_hero.g_story, both buttons, the same markup in English, and no change for the current design.
 */
class GScrollHeroTest extends TestCase
{
    use RefreshDatabase;

    private function home(string $url, string $design = 'g'): string
    {
        config(['creatium.design' => $design]);

        return $this->get($url)->assertOk()->getContent();
    }

    public function test_bulgarian_home_has_the_headline_as_the_only_h1_the_four_steps_and_both_links(): void
    {
        $html = $this->home('/');

        // The headline is plain server text (the LCP); the wordmark is decorative and not a heading.
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
        $this->assertMatchesRegularExpression('/<h1 class="g-h">Дигитални решения, изградени с мисъл за вашия <em>успех<\/em>\.<\/h1>/u', $html);
        $this->assertMatchesRegularExpression('/<div class="g-sc-wm" aria-hidden="true">Creat<span class="g-sc-i">ı<span class="g-pin g-pin-rest">/u', $html);
        // The four steps are in the markup without JavaScript, in order, with their texts.
        foreach (['Клиентът ви търси', 'Намира точно вас', 'Харесва това, което вижда', 'Пише ви'] as $i => $title) {
            $this->assertStringContainsString('<span class="g-mono" data-of="04">0' . ($i + 1) . '</span><h2>' . $title . '</h2>', $html);
        }
        $this->assertStringContainsString('Хората търсят услугата ви в Google, в Google Maps и вече в ChatGPT.', $html);
        $this->assertStringContainsString('счетоводна кантора София', $html);
        $this->assertStringContainsString('Скролнете', $html);
        $this->assertStringContainsString('href="#kontakt">Изпратете запитване', $html);
        $this->assertMatchesRegularExpression('~href="[^"]*/proverka-na-sait">Проверете сайта си~u', $html);
        $this->assertStringContainsString("resources/js/g-scroll.js", file_get_contents(resource_path('views/g/home.blade.php')));
        // Nothing starts hidden inline, the old canvas and the old cards are gone, the stage is decorative.
        $this->assertStringNotContainsString('data-g-clear', $html);
        $this->assertStringNotContainsString('g-sc-cg', $html);
        $this->assertStringContainsString('<canvas class="g-sc-topo" aria-hidden="true">', $html);
        $this->assertStringContainsString('<div class="g-sc-viz" aria-hidden="true">', $html);
        $this->assertStringContainsString('<div class="g-sc-paper" aria-hidden="true">', $html);
        $hero = substr($html, (int) strpos($html, 'class="g-sc"'), (int) strpos($html, 'id="proekti"'));
        $this->assertDoesNotMatchRegularExpression('/<h1[^>]*style=/', $hero);
        // Honest mock-up: the business sits in its place in the results, nothing animates it upwards (no ranking promise).
        $this->assertStringContainsString('class="row me"', $html);
        $this->assertDoesNotMatchRegularExpression('/g-sc-(lift|rise|rank|top1)|class="row[^"]*(lift|rise)/', $html);
        $js = file_get_contents(resource_path('js/g-scroll.js'));
        $this->assertDoesNotMatchRegularExpression('/lift\s*=|slotY|rank/i', $js);
    }

    public function test_base_layout_is_pure_css_and_reduced_motion_never_pins(): void
    {
        $css = file_get_contents(resource_path('css/g-scroll.css'));
        // Pinning only exists under .is-on, which the script adds only when motion is allowed (and removes again on a change).
        $this->assertStringContainsString('.design-g .g-sc.is-on { height: 640svh; }', $css);
        $this->assertStringContainsString('.design-g .g-sc.is-on { height: 480svh; }', $css);
        $this->assertDoesNotMatchRegularExpression('/\.g-sc \{[^}]*(height: \d+svh|position: sticky)/', $css);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $css);
        $js = file_get_contents(resource_path('js/g-scroll.js'));
        $this->assertStringContainsString("mq('(prefers-reduced-motion: reduce)')", $js);
        $this->assertStringContainsString('if (!reduce.matches) enable();', $js);
        // The contour lines are time based but stop off screen, in a hidden tab and with reduced motion.
        $this->assertStringContainsString('IntersectionObserver', $js);
        $this->assertStringContainsString('document.hidden', $js);
        $this->assertStringContainsString('now - last < 33', $js);
        // The pin is CSS, no three.js on the home page.
        $this->assertStringNotContainsString('three.', strtolower($js));
        $this->assertStringContainsString('border-radius: 50% 50% 50% 0', $css);
    }

    public function test_english_home_uses_the_english_story(): void
    {
        $html = $this->home('/en');

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
        foreach (['Your customer is searching', 'They find you', 'They like what they see', 'They write to you'] as $title) {
            $this->assertStringContainsString('<h2>' . $title . '</h2>', $html);
        }
        $this->assertStringContainsString('accountant Sofia', $html);
        $this->assertStringContainsString('>Scroll<', $html);
        $this->assertMatchesRegularExpression('~href="[^"]*/en/website-check">Check your website~', $html);
        $this->assertStringNotContainsString('Клиентът ви търси', $html);
    }

    public function test_an_admin_edit_of_the_story_is_shown_and_an_old_save_still_gets_the_default_steps(): void
    {
        \App\Models\ContentBlock::create(['key' => 'home_hero', 'locale' => 'bg', 'value' => ['title' => 'Стар заглавие', 'highlight' => 'Стар текст']]);
        app(\App\Support\Content::class)->flush();
        $html = $this->home('/');
        $this->assertStringContainsString('<h2>Клиентът ви търси</h2>', $html);
        $this->assertStringContainsString('Стар заглавие', $html);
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
