<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Support\VideoReview2026;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Прегледът по видео (26.12.2026): новите текстове стигат и до редакциите от админа, без да пипат написаното от екипа. */
class VideoReviewTextsTest extends TestCase
{
    use RefreshDatabase;

    private function saved(string $key, string $locale = 'bg'): ?array
    {
        return ContentBlock::where(['key' => $key, 'locale' => $locale])->first()?->value;
    }

    public function test_every_old_default_in_both_languages_becomes_the_current_default(): void
    {
        $expected = [];
        foreach (VideoReview2026::OLD as $locale => $blocks) {
            $file = $locale === 'en' ? 'creatium_en' : 'creatium';
            foreach ($blocks as $key => $fields) {
                $value = config("$file.$key");
                foreach ($fields as $field => $old) {
                    $this->assertNotNull(data_get($value, $field), "$file $key.$field is gone from the config");
                    data_set($value, $field, $old);
                }
                ContentBlock::create(['key' => $key, 'locale' => $locale, 'value' => $value]);
                if ($value !== config("$file.$key")) {
                    $expected[] = "$key/$locale";
                }
            }
        }

        $this->assertEqualsCanonicalizing($expected, VideoReview2026::apply());

        foreach (VideoReview2026::OLD as $locale => $blocks) {
            foreach (array_keys($blocks) as $key) {
                $this->assertSame(config(($locale === 'en' ? 'creatium_en' : 'creatium') . ".$key"), $this->saved($key, $locale), "$key/$locale");
            }
        }
        $this->assertSame([], VideoReview2026::apply(), 'a second run changes nothing');
    }

    public function test_edited_texts_stay_and_the_first_backup_is_kept(): void
    {
        $old = VideoReview2026::OLD['bg'];
        $steps = $old['plans']['g_steps'];
        $steps[0]['text'] = 'Нашият текст.';
        ContentBlock::create(['key' => 'plans', 'locale' => 'bg', 'value' => ['g_steps' => $steps, 'faq_title' => $old['plans']['faq_title'], 'guarantee' => ['text' => 'Х', 'note' => $old['plans']['guarantee.note']]]]);
        ContentBlock::create(['key' => 'about', 'locale' => 'bg', 'value' => ['g_intro_title' => 'Кои сме ние', 'g_intro' => ['Наш абзац']]]);
        ContentBlock::create(['key' => 'plans:' . VideoReview2026::BACKUP, 'locale' => 'bg', 'value' => ['faq_title' => 'първото копие']]);

        $this->assertSame(['plans/bg'], VideoReview2026::apply());

        $plans = $this->saved('plans');
        $this->assertSame($steps, $plans['g_steps']);
        $this->assertSame('Често задавани въпроси', $plans['faq_title']);
        $this->assertSame(['text' => 'Х', 'note' => ''], $plans['guarantee']);
        $this->assertArrayNotHasKey('g_items', $plans, 'a missing field is not invented');
        $this->assertSame(['g_intro_title' => 'Кои сме ние', 'g_intro' => ['Наш абзац']], $this->saved('about'));
        $this->assertNull($this->saved('about:' . VideoReview2026::BACKUP));
        $this->assertSame(['faq_title' => 'първото копие'], $this->saved('plans:' . VideoReview2026::BACKUP));
    }
}
