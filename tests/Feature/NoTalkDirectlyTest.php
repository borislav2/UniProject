<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Support\ClientEmails;
use App\Support\NoTalkDirectly2026;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Owners (30.12.2026): „Говорите направо с нас“ and its siblings are said nowhere. */
class NoTalkDirectlyTest extends TestCase
{
    use RefreshDatabase;

    private const PHRASES = '/говорите (направо|директно)|работите (направо|директно) с|без посредни|директна комуникация|директен контакт|(talk|speak)( to us)? directly|work directly with|middlem/iu';

    public function test_no_page_email_or_chat_answer_says_it(): void
    {
        foreach (['g', 'current'] as $design) {
            config(['creatium.design' => $design]);
            foreach (['/', '/en', '/za-nas', '/en/about', '/paketi', '/en/packages', '/uslugi', '/en/services', '/vaprosi', '/kontakti', '/llms.txt', '/llms-full.txt', '/en/llms-full.txt', '/prezentatsiya', '/en/presentation'] as $path) {
                $this->assertDoesNotMatchRegularExpression(self::PHRASES, $this->get($path)->assertOk()->getContent(), "$design $path");
            }
        }
        foreach (['app/Support/Chat', 'resources/views/emails', 'resources/views/partials'] as $dir) {
            foreach (\Illuminate\Support\Facades\File::allFiles(base_path($dir)) as $file) {
                $this->assertDoesNotMatchRegularExpression(self::PHRASES, $file->getContents(), $file->getPathname());
            }
        }
        $this->assertDoesNotMatchRegularExpression(self::PHRASES, file_get_contents((new \ReflectionClass(ClientEmails::class))->getFileName()));
    }

    public function test_saved_texts_change_only_when_they_are_the_old_defaults(): void
    {
        ContentBlock::create(['key' => 'plans', 'locale' => 'bg', 'value' => ['trust' => [['icon' => 'eye', 'text' => 'Наш ред'], ['icon' => 'reply', 'text' => 'Говорите директно с нас']]]]);
        ContentBlock::create(['key' => 'about', 'locale' => 'bg', 'value' => ['g_intro' => ['Наш абзац', array_key_first(NoTalkDirectly2026::TEXTS)]]]);

        $this->assertEqualsCanonicalizing(['plans/bg', 'about/bg'], NoTalkDirectly2026::apply());
        $this->assertSame(['trust' => [['icon' => 'eye', 'text' => 'Наш ред']]], ContentBlock::where('key', 'plans')->first()->value);
        $texts = NoTalkDirectly2026::TEXTS;
        $this->assertSame(['Наш абзац', reset($texts)], ContentBlock::where('key', 'about')->first()->value['g_intro']);
        $this->assertCount(2, ContentBlock::where('key', 'plans:' . NoTalkDirectly2026::BACKUP)->first()->value['trust']);
        $this->assertSame([], NoTalkDirectly2026::apply());
    }
}
