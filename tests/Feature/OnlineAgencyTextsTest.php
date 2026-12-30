<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Support\OnlineAgency2026;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The agency works online: the about page and the questions do not tie it to one city. */
class OnlineAgencyTextsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_pages_do_not_name_a_city_as_ours(): void
    {
        config(['creatium.design' => 'g']);
        foreach (['/za-nas', '/en/about', '/vaprosi', '/en/faq', '/kontakti', '/en/contact'] as $path) {
            $visible = PlainCopyTest::visibleText($this->get($path)->assertOk()->getContent());
            $this->assertDoesNotMatchRegularExpression('/София|Sofia/u', $visible, $path);
        }
    }

    public function test_saved_texts_change_only_when_they_are_the_old_defaults(): void
    {
        ContentBlock::create(['key' => 'about', 'locale' => 'bg', 'value' => ['g_intro_title' => 'Ние сме дигитална агенция от София', 'g_intro' => ['Наш текст за София']]]);

        $this->assertSame(['about/bg'], OnlineAgency2026::apply());
        $this->assertSame(['g_intro_title' => 'Ние сме дигитална агенция', 'g_intro' => ['Наш текст за София']], ContentBlock::where('key', 'about')->first()->value);
        $this->assertSame('Ние сме дигитална агенция от София', ContentBlock::where('key', 'about:' . OnlineAgency2026::BACKUP)->first()->value['g_intro_title']);
        $this->assertSame([], OnlineAgency2026::apply());
    }
}
