<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Support\Chat\FaqResponder;
use App\Support\Chat\SiteKnowledge;
use App\Support\Content;
use App\Support\Seo\PackagesTexts2026;
use App\Support\Seo\Snippet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackagesTextsTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['/paketi', '/vaprosi', '/en/packages', '/en/faq', '/llms-full.txt', '/en/llms-full.txt'];

    private function text(string $url): string
    {
        $body = $this->get($url)->assertOk()->getContent();

        return str_replace("\u{00A0}", ' ', html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** @return list<string> отговорите от FAQPage на страницата */
    private function faqLd(string $html): array
    {
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m);
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            if (($data['@type'] ?? '') === 'FAQPage') {
                return array_column(array_column($data['mainEntity'], 'acceptedAnswer'), 'text');
            }
        }

        return [];
    }

    public function test_faq_answers_are_the_same_as_before_and_never_show_placeholders(): void
    {
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            foreach (self::PAGES as $url) {
                $locale = str_starts_with($url, '/en') ? 'en' : 'bg';
                $html = $this->text($url);
                $this->assertStringNotContainsString('[[', $html, "$design $url");
                $this->assertStringContainsString($locale === 'en'
                    ? 'that is from €2,000, from €4,000 and from €6,000 a year'
                    : 'тоест от €2 000, от €4 000 и от €6 000 на година', $html, "$design $url");
                if (! str_contains($url, 'llms')) {
                    $answers = array_map(fn ($a) => str_replace("\u{00A0}", ' ', $a), $this->faqLd($this->get($url)->getContent()));
                    if ($answers) {
                        // FAQPage съвпада с видимия текст
                        foreach ($answers as $answer) {
                            $this->assertStringNotContainsString('[[', $answer);
                            $this->assertStringContainsString($answer, $html, "$design $url");
                        }
                    }
                }
            }
            $this->assertNotEmpty($this->faqLd($this->get('/paketi')->getContent()), $design);
        }
    }

    public function test_changing_a_plan_in_the_database_changes_the_faq_(): void
    {
        $plans = config('creatium.plans');
        $plans['g_items'][0]['monthly'] = 250;
        $plans['g_items'][0]['yearly'] = 2500;
        app(Content::class)->save('plans', 'bg', $plans);

        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            foreach (['/paketi', '/vaprosi', '/llms-full.txt'] as $url) {
                cache()->forget('llms-full:bg');
                $html = $this->text($url);
                $this->assertStringContainsString('Core Изграждане е от €250 на месец', $html, "$design $url");
                $this->assertStringContainsString('тоест от €2 500', $html, "$design $url");
            }
        }
        $knowledge = str_replace("\u{00A0}", ' ', SiteKnowledge::text());
        $this->assertStringContainsString('тоест от €2 500', $knowledge);
        $this->assertStringNotContainsString('[[', $knowledge);
        $this->assertStringNotContainsString('[[', implode(' ', array_merge(...FaqResponder::pairs())));
        // записаният текст остава със заместители (формата в администрацията чете него)
        $this->assertStringContainsString('[[plan:0:from]]', app(Content::class)->get('questions', 'bg')[0]['a']);
    }

    public function test_the_website_service_description_has_the_plan_price_and_fits(): void
    {
        foreach (['bg' => ['/uslugi/', 'Фиксирана цена от €200 на месец'], 'en' => ['/en/services/', 'Fixed price from €200 a month']] as $locale => [$prefix, $expected]) {
            $slug = config(($locale === 'en' ? 'creatium_en' : 'creatium') . '.service_pages.website.slug');
            $html = $this->text($prefix . $slug);
            preg_match('/<meta name="description" content="([^"]*)"/', $html, $m);
            $this->assertStringContainsString($expected, $m[1]);
            $this->assertSame('ok', Snippet::descriptionState($m[1]));
            $this->assertStringNotContainsString('[[', $html);
        }
    }

    public function test_changing_a_plan_changes_the_service_description(): void
    {
        $plans = config('creatium.plans');
        $plans['g_items'][0]['monthly'] = 250;
        app(Content::class)->save('plans', 'bg', $plans);

        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            $this->assertStringContainsString('Фиксирана цена от €250 на месец', $this->text('/uslugi/izrabotka-na-sait'));
        }
    }

    public function test_the_default_title_of_packages_has_the_brand_once(): void
    {
        foreach (['current', 'g'] as $design) {
            config(['creatium.design' => $design]);
            $html = $this->text('/paketi');
            $this->assertStringContainsString('<title>' . PackagesTexts2026::NEW_TITLE . '</title>', $html);
            $this->assertStringContainsString('<meta property="og:title" content="' . PackagesTexts2026::NEW_TITLE . '">', $html);
        }
        $this->assertSame('ok', Snippet::titleState(PackagesTexts2026::NEW_TITLE));
    }

    private function productionLikeRows(): void
    {
        ContentBlock::create(['key' => 'seo:packages', 'locale' => 'bg', 'value' => ['meta_title' => PackagesTexts2026::OLD_TITLE, 'meta_description' => 'Мое описание', 'og_title' => 'Мое og']]);
        $questions = config('creatium.questions');
        $old = PackagesTexts2026::OLD_ANSWERS['bg'];
        $questions[0]['a'] = $old[$questions[0]['q']];
        $questions[2]['a'] = 'Мой отговор за €300.';
        ContentBlock::create(['key' => 'questions', 'locale' => 'bg', 'value' => $questions]);
        app(Content::class)->flush();
    }

    public function test_the_command_previews_applies_once_and_restores_only_its_own_changes(): void
    {
        $this->productionLikeRows();
        $value = fn (string $key) => ContentBlock::where(['key' => $key, 'locale' => 'bg'])->first()?->value;
        $title = $value('seo:packages');
        $questions = $value('questions');

        $this->artisan('creatium:apply-packages-texts')->assertSuccessful();
        $this->assertSame($title, $value('seo:packages'));
        $this->assertSame($questions, $value('questions'));
        $this->assertSame(2, ContentBlock::count());
        $this->assertEqualsCanonicalizing(['change', 'change', 'edited', 'default'], array_column(PackagesTexts2026::plan(), 'status'));

        $this->artisan('creatium:apply-packages-texts --apply')->assertSuccessful();
        $this->assertSame(['meta_title' => PackagesTexts2026::NEW_TITLE] + $title, $value('seo:packages'));
        $this->assertSame(config('creatium.questions.0.a'), $value('questions')[0]['a']);
        $this->assertSame('Мой отговор за €300.', $value('questions')[2]['a']);
        $this->assertSame($title, $value('seo:packages' . PackagesTexts2026::BACKUP));
        $this->assertSame($questions, $value('questions' . PackagesTexts2026::BACKUP));
        $this->assertSame([], PackagesTexts2026::apply());
        $this->assertSame(4, ContentBlock::count());

        // редакция след прилагането остава при връщане
        $edited = $value('questions');
        $edited[3]['a'] = 'Нов мой отговор.';
        ContentBlock::where(['key' => 'questions', 'locale' => 'bg'])->first()->update(['value' => $edited]);
        $this->artisan('creatium:apply-packages-texts --restore')->assertSuccessful();
        $this->assertEquals($title, $value('seo:packages'));
        $this->assertSame($questions[0]['a'], $value('questions')[0]['a']);
        $this->assertSame('Нов мой отговор.', $value('questions')[3]['a']);
        $this->assertSame([], PackagesTexts2026::restore());
    }

    public function test_an_edited_title_is_left_alone(): void
    {
        ContentBlock::create(['key' => 'seo:packages', 'locale' => 'bg', 'value' => ['meta_title' => 'Моето заглавие']]);
        $this->assertSame([], PackagesTexts2026::apply());
        $this->assertSame('edited', PackagesTexts2026::plan()[0]['status']);
        $this->assertSame([], PackagesTexts2026::restore());
    }
}
