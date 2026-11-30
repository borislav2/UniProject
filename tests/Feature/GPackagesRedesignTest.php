<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** /paketi in design G (redesign 30.11.2026): switch, three plans with both prices, comparison, guarantee, steps, questions, closing call and the one form. */
class GPackagesRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulgarian_page_has_all_parts_and_both_prices(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/paketi')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<em>вашия бизнес</em>', $html);
        $this->assertStringContainsString('data-g-billing-root', $html);
        $this->assertStringContainsString('data-b="y"', $html);
        $this->assertSame(3, substr_count($html, 'class="g-pk-card'));
        $this->assertSame(1, substr_count($html, 'g-pk-card is-ft'));
        foreach (['data-m="500" data-y="5000"', 'data-m="800" data-y="8000"', 'data-m="1200" data-y="12000"'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        foreach (['€5' . "\u{00A0}" . '000', '€8' . "\u{00A0}" . '000', '€12' . "\u{00A0}" . '000', '€6' . "\u{00A0}" . '000'] as $money) {
            $this->assertStringContainsString($money, $html);
        }
        $this->assertStringContainsString('2 месеца безплатно', $html);
        $this->assertStringContainsString('?paket=0#oferta', $html);
        $this->assertStringContainsString('?paket=2#oferta', $html);
        $this->assertStringContainsString('id="sravnenie"', $html);
        $this->assertStringContainsString('Работен капацитет на месец', $html);
        $this->assertStringContainsString('data-pk-count="60"', $html);
        $this->assertStringContainsString('Гаранция за връщане на парите', $html);
        $this->assertStringContainsString('data-pk-steps', $html);
        $this->assertSame(5, substr_count($html, 'class="g-n g-mono"'));
        $this->assertStringContainsString('class="g-pk-q"', $html);
        $this->assertStringContainsString('FAQPage', $html);
        $this->assertStringContainsString('Предпочитате разговор?', $html);
        $this->assertStringContainsString('id="oferta"', $html);
        $this->assertStringContainsString('id="kontakt"', $html);
    }

    public function test_english_page_and_editable_new_keys(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/en/packages')->assertOk()->getContent();
        $this->assertStringContainsString('<em>your business</em>', $html);
        $this->assertStringContainsString('days', $html);
        $this->assertStringContainsString('data-m="500" data-y="5000"', $html);

        $labels = \App\Support\Content::FIELD_LABELS;
        foreach (['g_title_accent', 'g_cards_note', 'g_guarantee_days', 'g_guarantee_unit'] as $key) {
            $this->assertArrayHasKey($key, $labels);
            $this->assertArrayHasKey($key, config('creatium.plans'));
            $this->assertArrayHasKey($key, config('creatium_en.plans'));
        }
    }
}
