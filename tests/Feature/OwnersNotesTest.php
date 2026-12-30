<?php

namespace Tests\Feature;

use App\Http\Controllers\PageController;
use App\Models\ContentBlock;
use App\Support\AboutShort2026;
use App\Support\OwnersNotes2026;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The owners' notes of 30.12.2026: the way back, the Kreo scenes and the shorter project texts. */
class OwnersNotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_inner_page_has_a_way_back_and_the_home_has_none(): void
    {
        config(['creatium.design' => 'g']);
        foreach ([
            '/uslugi' => ['home', 'bg'], '/en/services' => ['home', 'en'], '/paketi' => ['home', 'bg'], '/za-nas' => ['home', 'bg'], '/kontakti' => ['home', 'bg'],
            PageController::serviceUrl('google') => ['services', 'bg'], PageController::serviceUrl('google', 'en') => ['services', 'en'],
            '/proekti/lasepro' => ['portfolio', 'bg'], '/izrabotka-na-sait-za-restorant' => ['portfolio', 'bg'],
        ] as $url => [$route, $locale]) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('<nav class="g-back"', $html, $url);
            $this->assertMatchesRegularExpression('~<nav class="g-back"[^>]*><div class="g-wrap"><a href="' . preg_quote(lroute($route, [], $locale), '~') . '">~', $html, $url);
        }
        $this->assertStringNotContainsString('g-back', $this->get('/')->assertOk()->getContent());
    }

    public function test_the_stills_of_the_services_exist_and_the_old_words_are_gone(): void
    {
        config(['creatium.design' => 'g']);
        foreach (['/', '/uslugi'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('~images/kreo/[\w-]+\.webp~', $html, $files);
            $this->assertNotEmpty($files[0]);
            foreach (array_unique($files[0]) as $file) {
                $this->assertFileExists(public_path($file));
            }
        }
        $this->get('/proekti/lasepro')->assertOk()->assertSee('Целта на проекта');
        $this->get('/en/projects/lasepro')->assertOk()->assertSee('The goal of the project');
    }

    public function test_only_the_exact_old_default_is_replaced_and_a_copy_is_kept(): void
    {
        ContentBlock::create(['key' => 'home_trust', 'locale' => 'bg', 'value' => ['g_projects_title' => 'Наш текст', 'g_projects_real_text' => 'Сайтове на наши клиенти, показани на компютър и на телефон.']]);
        ContentBlock::create(['key' => 'home_trust', 'locale' => 'en', 'value' => ['g_projects_real_text' => 'Our own words.']]);

        OwnersNotes2026::apply();

        $bg = ContentBlock::where(['key' => 'home_trust', 'locale' => 'bg'])->first()->value;
        $this->assertSame('Сайтове на наши клиенти.', $bg['g_projects_real_text']);
        $this->assertSame('Наш текст', $bg['g_projects_title']);
        $this->assertSame('Our own words.', ContentBlock::where(['key' => 'home_trust', 'locale' => 'en'])->first()->value['g_projects_real_text']);
        $this->assertSame(1, ContentBlock::where('key', 'home_trust:' . OwnersNotes2026::BACKUP)->count());
    }

    public function test_the_choice_in_the_form_survives_the_press_on_an_option(): void
    {
        // <main tabindex="-1"> takes the focus on a press, so a list that closes on focusout is gone before the click.
        config(['creatium.design' => 'g']);
        $html = $this->get('/kontakti')->assertOk()->getContent();
        $this->assertStringContainsString('<main id="main" tabindex="-1"', $html);
        $this->assertStringNotContainsString("pick.addEventListener('focusout'", $html);
    }

    public function test_every_service_has_its_own_building_on_the_about_page(): void
    {
        config(['creatium.design' => 'g']);
        preg_match_all('~<svg viewBox="0 0 200 244"[^>]*>(.*?)</svg>~s', $this->get('/za-nas')->assertOk()->getContent(), $m);
        $this->assertCount(count(site('service_pages')), $m[1]);
        $this->assertCount(count($m[1]), array_unique($m[1]));
    }

    public function test_the_saved_about_intro_is_shortened_only_where_it_is_the_old_default(): void
    {
        [$title, $first] = array_keys(AboutShort2026::TEXTS);
        ContentBlock::create(['key' => 'about', 'locale' => 'bg', 'value' => ['g_intro_title' => $title, 'g_intro' => [$first, 'Наш текст'], 'subtitle' => $title]]);

        AboutShort2026::apply();

        $about = ContentBlock::where('key', 'about')->first()->value;
        $this->assertSame([config('creatium.about.g_intro_title'), [config('creatium.about.g_intro.0'), 'Наш текст'], $title], [$about['g_intro_title'], $about['g_intro'], $about['subtitle']]);
        $this->assertSame($title, ContentBlock::where('key', 'about:' . AboutShort2026::BACKUP)->first()->value['g_intro_title']);
    }
}
