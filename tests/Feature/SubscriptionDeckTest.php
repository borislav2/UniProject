<?php

namespace Tests\Feature;

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionDeckTest extends TestCase
{
    use RefreshDatabase;

    private function slides(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match_all('#<section class="gp-slide.*?</section>#su', $html, $m);

        return array_map(fn ($s) => preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags(preg_replace('#<svg.*?</svg>#su', ' ', $s)), ENT_QUOTES | ENT_HTML5))), $m[0]);
    }

    public function test_twelve_draft_slides_in_both_languages_with_prices_from_the_catalog(): void
    {
        config(['creatium.catalog' => '2027']);
        foreach (['/prezentatsiya' => 'Проект за преглед', '/en/presentation' => 'Draft for review'] as $url => $draft) {
            $slides = $this->slides($url);
            $this->assertCount(12, $slides);
            foreach ($slides as $slide) {
                $this->assertStringContainsString($draft, $slide);
                $this->assertDoesNotMatchRegularExpression('/[–—]|\s-\s|\p{L}:\s/u', $slide);
            }
            foreach (['€39', '€79', '€149', '€468', '€948', '€1', '€390', '€790', '€249', '€499', '€899'] as $needle) {
                $this->assertStringContainsString($needle, $slides[8], "$url $needle");
            }
            $this->assertStringContainsString('€468', $slides[0]);
        }
        $this->assertStringNotContainsString('Обхватът предстои да бъде потвърден', $this->slides('/prezentatsiya')[3]);
        $this->assertStringNotContainsStringIgnoringCase('inquir', implode(' ', $this->slides('/en/presentation')));
    }

    public function test_the_links_are_absolute_and_every_phone_is_clickable(): void
    {
        config(['creatium.catalog' => '2027']);
        foreach (['/prezentatsiya' => ['https://creatiumlab.com/kontakti', 'https://creatiumlab.com/proekti/pokrivi-burgas', 'https://creatiumlab.com/proekti/lasepro'],
            '/en/presentation' => ['https://creatiumlab.com/en/contact', 'https://creatiumlab.com/en/projects/pokrivi-burgas', 'https://creatiumlab.com/en/projects/lasepro']] as $url => $links) {
            $response = $this->get($url);
            foreach ($links as $link) {
                $response->assertSee('href="' . $link . '"', false);
            }
            $response->assertSee('href="mailto:' . config('creatium.contact.email') . '"', false);
            foreach (config('creatium.contact.phones') as $phone) {
                $response->assertSee('href="' . \App\Support\Phone::tel($phone) . '"', false);
            }
        }
    }

    public function test_a_changed_or_starting_price_moves_the_first_and_seventh_slide(): void
    {
        config(['creatium.catalog' => '2027']);
        Plan::where('slug', 'start')->firstOrFail()->update(['monthly' => 45, 'price_from' => true]);
        $slides = $this->slides('/prezentatsiya');
        $this->assertStringContainsString('Фирмен сайт от €45 на месец', $slides[0]);
        $this->assertStringContainsString('общо от €540', $slides[0]);
        $this->assertStringContainsString('от €45', $slides[8]);
        $this->assertStringContainsString('от €540', $slides[8]);
        $this->assertStringContainsString('€249', $slides[8]);
        $this->assertStringNotContainsString('от €249', $slides[8]);
    }

    public function test_the_current_presentation_is_unchanged_with_the_legacy_catalog(): void
    {
        $this->get('/prezentatsiya')->assertSee('Три пакета с ясни цени.')->assertDontSee('Проект за преглед')->assertDontSee('data-catalog', false);
    }

    public function test_features_and_limits_entered_once_reach_every_surface(): void
    {
        config(['creatium.catalog' => '2027']);
        Plan::where('slug', 'start')->firstOrFail()->update(['features' => ['bg' => ['Пробна услуга'], 'en' => ['Trial service']], 'limits' => ['bg' => ['Пробен лимит | 7'], 'en' => ['Trial limit | 7']]]);

        foreach (['/paketi' => 'Пробна услуга', '/' => 'Пробна услуга', '/prezentatsiya' => 'Пробна услуга', '/en/presentation' => 'Trial service', '/en/packages' => 'Trial service', '/llms.txt' => 'Пробен лимит 7', '/llms-full.txt' => 'Пробен лимит 7'] as $url => $needle) {
            $this->assertStringContainsString($needle, $this->get($url)->assertOk()->getContent(), $url);
        }
        $this->assertStringContainsString('Пробен лимит 7', app(\App\Support\Chat\SiteKnowledge::class)->text());
        $this->assertStringContainsString("Пробен лимит 7", \App\Support\ClientEmails::all()['offer-start']['fields']['outcomes']['default']);
        $offer = \App\Support\OnlineOffers::snapshot(0, 'sent');
        $this->assertStringContainsString('Пробен лимит 7', json_encode($offer['bg'], JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('<td data-plan="Business">по оферта</td>', $this->get('/paketi')->getContent());
    }

    public function test_six_demo_links_and_a_qr_to_the_contact_page(): void
    {
        config(['creatium.catalog' => '2027']);
        foreach (['/prezentatsiya', '/en/presentation'] as $url) {
            $html = $this->get($url)->getContent();
            $this->assertSame(6, preg_match_all('#class="gp-demo" href="https://creatiumlab\.com/demo/[a-z-]+"#', $html));
            $this->assertStringContainsString('data:image/svg+xml;base64,', $html);
        }
    }
}
