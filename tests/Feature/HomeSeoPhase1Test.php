<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Support\HomeHero2026;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO phase 1 (21.12.2026): the home page says what we do, links to proof and keeps the free check secondary. */
class HomeSeoPhase1Test extends TestCase
{
    use RefreshDatabase;

    public function test_home_has_the_new_title_h1_description_and_links_in_both_designs_and_languages(): void
    {
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            $html = $this->get('/')->assertOk()->getContent();
            $this->assertStringContainsString($design === 'g' ? '<title>Уеб разработка и дигитален маркетинг | Creatium Lab</title>' : '<title>Изработка на сайтове и маркетинг | Creatium Lab</title>', $html);
            $this->assertStringContainsString($design === 'g' ? 'content="Уеб разработка, SEO, Google Maps, дигитална реклама и бранд комуникация за компании' : 'content="Създаваме бързи уебсайтове, оптимизираме присъствието ви в Google и проследяваме откъде идват запитванията ви."', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            preg_match('/<h1[^>]*>(.*?)<\/h1>/su', $html, $h1);
            $this->assertStringStartsWith("Дигитални решения, съобразени с бизнеса ви.", trim(preg_replace('/\s+/u', ' ', strip_tags($h1[1]))));
        }
        config(['creatium.design' => 'g']);
        $html = $this->get('/')->getContent();
        foreach (['/proekti', '/paketi', '/proverka-na-sait'] as $path) {
            $this->assertStringContainsString('href="'.url($path).'"', $html);
        }
        $this->assertStringContainsString('g-sc-links', $html);
        $this->assertStringContainsString('class="g-btn g-ghost" href="'.url('/uslugi').'"', $html);

        $en = $this->get('/en')->assertOk()->getContent();
        $this->assertStringContainsString('Digital solutions built around', $en);
        $this->assertStringContainsString('<title>Web Development and Digital Marketing | Creatium Lab</title>', $en);
    }

    public function test_saved_overrides_are_only_replaced_when_they_are_the_old_defaults(): void
    {
        ContentBlock::create(['key' => 'home_hero', 'locale' => 'bg', 'value' => ['title' => 'Дигитални решения, изградени с мисъл за вашия успех.', 'highlight' => 'Ръчно написан текст.', 'accent' => ['успех']]]);
        ContentBlock::create(['key' => 'seo:home', 'locale' => 'bg', 'value' => ['meta_title' => 'Нашето собствено заглавие', 'meta_description' => HomeHero2026::OLD_SEO['bg']['description'][0]]]);

        $this->assertEqualsCanonicalizing(['home_hero/bg', 'seo:home/bg'], HomeHero2026::apply());

        $hero = ContentBlock::where(['key' => 'home_hero', 'locale' => 'bg'])->first()->value;
        $this->assertSame('Дигитални решения, съобразени с бизнеса ви.', $hero['title']);
        $this->assertSame('Ръчно написан текст.', $hero['highlight']);
        $this->assertSame(['бизнеса ви'], $hero['accent']);
        $seo = ContentBlock::where(['key' => 'seo:home', 'locale' => 'bg'])->first()->value;
        $this->assertSame('Нашето собствено заглавие', $seo['meta_title']);
        $this->assertStringStartsWith('Създаваме бързи уебсайтове', $seo['meta_description']);
        $this->assertSame('Дигитални решения, изградени с мисъл за вашия успех.', ContentBlock::where(['key' => 'home_hero:backup-2026-12-21', 'locale' => 'bg'])->first()->value['title']);

        $this->assertSame([], HomeHero2026::apply());
    }

    public function test_an_override_written_by_the_first_migration_gets_the_brand(): void
    {
        ContentBlock::create(['key' => 'seo:home', 'locale' => 'bg', 'value' => ['meta_title' => 'Изработка на сайтове и маркетинг']]);
        $this->assertSame(['seo:home/bg'], HomeHero2026::apply());
        $this->assertSame('Изработка на сайтове и маркетинг | Creatium Lab', ContentBlock::where(['key' => 'seo:home', 'locale' => 'bg'])->first()->value['meta_title']);
        $this->assertSame([], HomeHero2026::apply());
        $this->get('/')->assertSee('<title>Изработка на сайтове и маркетинг | Creatium Lab</title>', false);
    }
}
