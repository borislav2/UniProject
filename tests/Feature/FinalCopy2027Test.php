<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Support\FinalCopy2027;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Финалните текстове на собствениците (02.01.2027). */
class FinalCopy2027Test extends TestCase
{
    use RefreshDatabase;

    public function test_only_exact_old_defaults_are_replaced_and_backed_up(): void
    {
        $old = FinalCopy2027::OLD['bg'];
        ContentBlock::create(['key' => 'home_hero', 'locale' => 'bg', 'value' => $old['home_hero'] + ['button' => 'Наш бутон']]);
        ContentBlock::create(['key' => 'home_hero', 'locale' => 'en', 'value' => ['title' => 'Our own title', 'g_highlight' => '', 'accent' => ['customers']]]);
        ContentBlock::create(['key' => 'home_trust', 'locale' => 'bg', 'value' => ['g_parts' => $old['home_trust']['g_parts'], 'g_portfolio_lead' => 'Наш текст']]);
        ContentBlock::create(['key' => 'seo:about', 'locale' => 'bg', 'value' => ['meta_title' => FinalCopy2027::OLD_SEO['bg']['about'][0], 'meta_description' => 'Наше описание на страницата.']]);

        FinalCopy2027::apply();
        FinalCopy2027::apply();

        $value = fn (string $key, string $locale = 'bg') => ContentBlock::where('key', $key)->where('locale', $locale)->first()->value;
        $this->assertSame(config('creatium.home_hero.title'), $value('home_hero')['title']);
        $this->assertSame(config('creatium.home_hero.g_highlight'), $value('home_hero')['g_highlight']);
        $this->assertSame('Наш бутон', $value('home_hero')['button']);
        $this->assertEquals(['title' => 'Our own title', 'g_highlight' => '', 'accent' => ['customers']], $value('home_hero', 'en'));
        $this->assertEquals(config('creatium.home_trust.g_parts'), $value('home_trust')['g_parts']);
        $this->assertSame('Наш текст', $value('home_trust')['g_portfolio_lead']);
        $this->assertSame(['meta_description' => 'Наше описание на страницата.'], $value('seo:about'));
        $this->assertSame($old['home_hero']['title'], $value('home_hero:' . FinalCopy2027::BACKUP)['title']);
    }

    public function test_the_home_shows_the_approach_the_team_and_why_in_both_languages(): void
    {
        config(['creatium.design' => 'g']);
        foreach (['/' => 'creatium', '/en' => 'creatium_en'] as $path => $file) {
            $trust = config("$file.home_trust");
            $this->get($path)->assertOk()
                ->assertSeeInOrder([$trust['g_approach_title'], $trust['g_parts'][3]['title'], 'id="ekip"', $trust['g_why_title'], $trust['g_why'][2]['title'], 'id="kontakt"'], false);
        }
        $this->get('/uslugi')->assertOk()->assertSee(config('creatium.services_page.g_brand.title'))->assertSee('href="' . g_offer_url() . '"', false);
    }
}
