<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Support\Content;
use App\Support\NoReplyTime2026;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Owners, 27.12.2026: the site promises no reply time on an enquiry, in the config and in the saved admin texts. */
class NoReplyTimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_public_page_promises_a_reply_within_a_working_day(): void
    {
        $promise = '/(отгов|свърж|обадим|пишем|оферта)[^.]{0,60}(до|рамките на) (един|1) работен ден|within (one|1) (working|business) day/ui';
        foreach (['g', 'current'] as $design) {
            config(['creatium.design' => $design]);
            foreach (['/', '/en', '/paketi', '/en/packages', '/kontakti', '/en/contact', '/vaprosi', '/en/faq', '/za-nas', '/en/about', '/uslugi', '/en/services', '/llms.txt', '/llms-full.txt'] as $path) {
                $response = $this->get($path);
                if ($response->isNotFound()) {
                    continue;
                }
                $this->assertDoesNotMatchRegularExpression($promise, $response->assertOk()->getContent(), "$design $path");
            }
        }
    }

    public function test_saved_texts_lose_the_promise_and_edited_ones_stay(): void
    {
        $questions = [
            ['q' => 'Колко струва?', 'a' => 'Зависи.', 'group' => 'Цени'],
            ['q' => 'Колко бързо отговаряте?', 'a' => 'На всяко запитване отговаряме най-късно до един работен ден.', 'group' => 'След пускането'],
            ['q' => 'Още нещо?', 'a' => 'Да.', 'group' => 'Други'],
        ];
        ContentBlock::create(['key' => 'questions', 'locale' => 'bg', 'value' => $questions]);
        ContentBlock::create(['key' => 'home_contact', 'locale' => 'bg', 'value' => ['title' => 'Наше заглавие', 'text' => 'Разкажете ни за вашите бизнес цели. Ще се свържем с вас в рамките на един работен ден.']]);
        ContentBlock::create(['key' => 'home_trust', 'locale' => 'en', 'value' => ['facts' => [['title' => 'A reply within one working day', 'text' => 'To every enquiry', 'icon' => 'x']]]]);
        $edited = ['text' => 'Отговаряме до един работен ден, честна дума.'];
        ContentBlock::create(['key' => 'about', 'locale' => 'bg', 'value' => $edited]);
        $this->assertCount(3, app(Content::class)->get('questions', 'bg'));

        $this->assertSame(3, NoReplyTime2026::apply());

        $value = fn (string $key, string $locale = 'bg') => ContentBlock::where(['key' => $key, 'locale' => $locale])->value('value');
        $this->assertSame(['Колко струва?', 'Още нещо?'], array_column($value('questions'), 'q'));
        $this->assertSame(['title' => 'Наше заглавие', 'text' => 'Разкажете ни за бизнеса си и какво искате да постигнете.'], $value('home_contact'));
        $this->assertSame(['title' => 'Direct contact', 'text' => 'You talk to the people who do the work', 'icon' => 'x'], $value('home_trust', 'en')['facts'][0]);
        $this->assertSame($edited, $value('about'));
        $this->assertSame($questions, $value('questions:' . NoReplyTime2026::BACKUP));
        $this->assertCount(2, app(Content::class)->get('questions', 'bg'), 'the content cache is flushed');

        $this->assertSame(0, NoReplyTime2026::apply(), 'a second run changes nothing');
    }
}
