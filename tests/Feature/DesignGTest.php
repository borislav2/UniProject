<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Http\Controllers\PageController;
use App\Support\PlanBilling;
use Illuminate\Foundation\Vite;
use Illuminate\Support\HtmlString;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Design G (concept G) is a second design: only logged-in admins can preview it with ?dizain=g (session, noindex, exit pill),
 * or everyone when CREATIUM_DESIGN=g. The current design stays the default.
 */
class DesignGTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));

        return $user;
    }

    public function test_a_guest_cannot_switch_to_design_g(): void
    {
        $this->get('/?dizain=g')->assertOk()->assertDontSee('design-g', false)->assertDontSee('g-preview', false);
        $this->get('/paketi')->assertOk()->assertDontSee('design-g', false);
    }

    public function test_a_user_without_admin_access_cannot_switch_either(): void
    {
        $this->actingAs(User::factory()->create())->get('/?dizain=g')->assertOk()->assertDontSee('design-g', false);
    }

    public function test_an_admin_previews_design_g_and_keeps_it_until_leaving(): void
    {
        $this->actingAs($this->admin());

        $this->get('/')->assertOk()->assertDontSee('design-g', false);

        $this->get('/?dizain=g')->assertOk()
            ->assertSee('<html lang="bg" class="design-g">', false)
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertSee('class="g-preview"', false)
            ->assertSee('Преглед на новия дизайн')
            ->assertSee('href="?dizain=star"', false);

        // The next page keeps it: the g header and footer around the old body.
        $this->get('/paketi')->assertOk()
            ->assertSee('class="design-g"', false)
            ->assertSee('class="g-hd"', false)
            ->assertSee('class="g-ft"', false)
            ->assertSee('<meta name="robots" content="noindex">', false);

        $this->get('/?dizain=star')->assertOk()
            ->assertDontSee('design-g', false)
            ->assertDontSee('g-preview', false)
            ->assertDontSee('<meta name="robots" content="noindex">', false);
        $this->get('/')->assertDontSee('design-g', false);
    }

    public function test_the_config_value_shows_design_g_to_everyone_without_preview_marks(): void
    {
        config(['creatium.design' => 'g']);

        $this->get('/')->assertOk()
            ->assertSee('class="design-g"', false)
            ->assertSee('class="g-hd"', false)
            ->assertDontSee('content="noindex', false)
            ->assertDontSee('g-preview', false);
    }

    public function test_the_chat_teaser_is_switched_off_in_design_g_only(): void
    {
        $old = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('lastTeaser > 3 * 864e5) {', $old);

        config(['creatium.design' => 'g']);
        $g = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('lastTeaser > 3 * 864e5 && false) {', $g);
    }

    public function test_design_g_home_in_bulgarian(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/')->assertOk()->getContent();

        // No „Една система“ section and no news list: the projects come right after the hero.
        $this->assertStringNotContainsString('Една система', $html);
        $this->assertStringNotContainsString('id="sistema"', $html);
        $this->assertStringNotContainsString('g-news', $html);
        $this->assertStringContainsString('Проекти, създадени с мисъл за растеж', $html);
        $this->assertStringContainsString('Разгледайте част от нашите персонализирани решения за различни индустрии.', $html);
        $this->assertLessThan(strpos($html, 'id="paketi"'), strpos($html, 'id="proekti"'));

        // All ten industry sites, each with its micro description and a link to its page; none carries a label.
        $this->assertStringNotContainsString('data-concept-chip', $html);
        $this->assertStringNotContainsString('Концепция', $html);
        $this->assertSame(9, substr_count($html, 'class="g-micro"'));
        foreach (collect(config('creatium.demos'))->take(9) as $demo) {
            $this->assertStringContainsString('href="' . url('/demo/' . $demo['slug']) . '"', $html);
            $this->assertStringContainsString($demo['g_micro'], $html);
        }

        // Packages: the owners' names, prices (monthly and yearly in the page), groups that open on demand.
        $this->assertStringContainsString('План за всеки етап от вашия бизнес', $html);
        $this->assertSame(3, substr_count($html, '<article id="paket-'));
        foreach (['Изграждане', 'Ускорение', 'Партньорство'] as $name) {
            $this->assertStringContainsString("</b>{$name}</h3>", $html);
        }
        $nb = "\u{00A0}";
        foreach (['data-m="200" data-y="2000"', 'data-m="400" data-y="4000"', 'data-m="600" data-y="6000"'] as $price) {
            $this->assertStringContainsString($price, $html);
        }
        $this->assertStringContainsString("€2{$nb}000 /година", $html);
        $this->assertStringContainsString('2 месеца безплатно', $html);
        $this->assertStringContainsString('<details class="g-pk-more">', $html);
        $this->assertStringNotContainsString('<details class="g-pk-more" open', $html);
        $this->assertStringContainsString('<b>Разбор на бизнеса</b>', $html);

        // Section 03 is „Нашата цел“ now (the old „Агенцията“ title stays in config, unused by g).
        $this->assertStringContainsString('Да <em>подадем ръка</em> на всеки бизнес', $html);
        $this->assertStringNotContainsString('Стратегия, дизайн, технологии и маркетинг <em>под един покрив</em>.', $html);
        $this->assertStringContainsString('Обсъдете проекта си с нас', $html);
        $this->assertStringContainsString('data-contact-form', $html);
        $this->assertStringContainsString('<em>клиенти</em>.', $html);
        // SEO of the home page is the same: the JSON-LD blocks are still there.
        $this->assertSame(2, substr_count($html, 'application/ld+json'));
    }

    public function test_design_g_home_in_english(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/en')->assertOk()->getContent();

        foreach (['Brand identity and positioning', 'Digital platforms and websites', 'Online reputation and location', 'Digital support and protection'] as $part) {
            $this->assertStringContainsString("<b>{$part}</b>", $html);
        }
        $this->assertStringNotContainsString('data-concept-chip', $html);
        $this->assertSame(9, substr_count($html, 'class="g-micro"'));
        $this->assertStringContainsString('Projects built with growth in mind', $html);
        $this->assertStringContainsString('A plan for every stage of your business', $html);
        $this->assertStringContainsString('data-m="200" data-y="2000"', $html);
        $this->assertStringContainsString('Monthly', $html);
        $this->assertStringContainsString('Yearly', $html);
        $this->assertStringContainsString('/month', $html);
        $this->assertStringContainsString('€2,000', $html);
        $this->assertStringContainsString('To <em>lend a hand</em> to every business', $html);
        $this->assertStringContainsString('Discuss your project with us', $html);
        // No Bulgarian text on the English page (the footer's industry row is Bulgarian only and is not shown in English).
        $this->assertDoesNotMatchRegularExpression('/[А-Яа-я]/u', PlainCopyTest::visibleText($html));
    }

    public function test_design_g_home_has_no_dashes_or_colons_in_visible_text(): void
    {
        config(['creatium.design' => 'g']);
        foreach (['/', '/en'] as $path) {
            $text = PlainCopyTest::visibleText($this->get($path)->assertOk()->getContent());
            $this->assertSame([], PlainCopyTest::offences($text), $path);
        }
    }

    public function test_design_g_does_not_change_the_current_home_page(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('g-hero', $html);
        $this->assertStringContainsString('surface-night', $html);
    }

    /** Replaces the no-op Vite of the test case with one that names the entry files it was asked for. */
    private function fakeViteEntries(): void
    {
        $this->app->instance(Vite::class, new class extends Vite {
            public function __invoke($entrypoints, $buildDirectory = null)
            {
                return new HtmlString('<!--vite:' . implode(',', (array) $entrypoints) . '-->');
            }
        });
        \Illuminate\Support\Facades\Vite::clearResolvedInstance(Vite::class);
    }

    public function test_the_phone_bar_exists_in_design_g_only(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-g-bar', $html);

        config(['creatium.design' => 'g']);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-g-bar', $html);
        $this->assertStringContainsString('Обадете се', $html);
        $this->assertMatchesRegularExpression('/class="g-bar-call" href="tel:\+?[0-9]+" title="Обадете се"><svg.*<span class="g-sr">Обадете се<\/span><\/a>/s', $html);
        $this->assertStringContainsString('class="g-bar-offer" href="#kontakt">Изпратете запитване', $html);
        // The free website check sits in the phone bar and in the header.
        $this->assertStringContainsString('class="g-bar-check" href="' . url('/proverka-na-sait') . '">Проверете сайта си', $html);
        $this->assertStringContainsString('g-check" href="' . url('/proverka-na-sait') . '"', $html);
        $this->assertStringNotContainsString('Получете оферта', $html);

        // Inner pages carry it too, in English as well.
        $this->get('/paketi')->assertOk()->assertSee('data-g-bar', false);
        $this->get('/en')->assertOk()->assertSee('Call us')->assertSee('Send inquiry');
    }

    public function test_the_hero_has_no_eyebrow_and_both_buttons(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/')->assertOk()->getContent();

        $hero = substr($html, strpos($html, 'class="g-sc"'), strpos($html, 'id="proekti"') - strpos($html, 'class="g-sc"'));
        $this->assertStringNotContainsString('g-eyebrow', $hero);
        $this->assertStringNotContainsString('Дигитална агенция', $hero);
        $this->assertStringContainsString('Изпратете запитване', $hero);
        $this->assertStringContainsString('/proverka-na-sait"', $hero);

        // The header uses the logo image (a white one for the dark theme), and every CTA reads „Изпратете запитване“.
        $this->assertStringContainsString('class="g-logo-d" src="' . asset('images/logo-g.webp') . '"', $html);
        $this->assertStringContainsString('class="g-logo-w" src="' . asset('images/logo-g-dark.webp') . '"', $html);
        $this->assertStringNotContainsString('Получете оферта', $html);
        $this->assertStringContainsString('class="g-btn g-sm g-offer" href="#kontakt">Изпратете запитване', $html);
    }

    public function test_the_six_services_have_the_owners_titles_and_link_to_their_service_pages(): void
    {
        config(['creatium.design' => 'g']);
        // The icon in front of every service is decorative; it is taken out so the link and its title can be compared.
        $html = preg_replace('~(<span class="g-part-i" aria-hidden="true">).*?(</span>)~s', '$1$2', $this->get('/')->assertOk()->getContent());

        $this->assertStringContainsString('<a href="' . url('/uslugi') . '"><span class="g-part-i" aria-hidden="true"></span><span class="g-part-t"><b>Бранд идентичност и позициониране</b>', $html);
        $this->assertStringContainsString('<a href="' . PageController::serviceUrl('website') . '"><span class="g-part-i" aria-hidden="true"></span><span class="g-part-t"><b>Дигитални платформи &amp; Сайтове</b><small>', $html);
        $this->assertStringContainsString('<a href="' . PageController::serviceUrl('google') . '"><span class="g-part-i" aria-hidden="true"></span><span class="g-part-t"><b>Онлайн репутация &amp; Локация</b>', $html);
        $this->assertStringContainsString('<a href="' . PageController::serviceUrl('seo') . '"><span class="g-part-i" aria-hidden="true"></span><span class="g-part-t"><b>Кампании за запитвания &amp; Продажби</b>', $html);
        $this->assertStringContainsString('<a href="' . PageController::serviceUrl('email') . '"><span class="g-part-i" aria-hidden="true"></span><span class="g-part-t"><b>Задържане &amp; Връзка с клиентите</b>', $html);
        $this->assertStringContainsString('<a href="' . PageController::serviceUrl('support') . '"><span class="g-part-i" aria-hidden="true"></span><span class="g-part-t"><b>Дигитална поддръжка &amp; Защита</b>', $html);
        $this->assertStringContainsString('стимулират повторни поръчки', $html);

        $en = preg_replace('~(<span class="g-part-i" aria-hidden="true">).*?(</span>)~s', '$1$2', $this->get('/en')->assertOk()->getContent());
        $this->assertStringContainsString('<a href="' . PageController::serviceUrl('website', 'en') . '"><span class="g-part-i" aria-hidden="true"></span><span class="g-part-t"><b>Digital platforms and websites</b>', $en);
    }

    public function test_the_proof_block_is_hidden_without_data_and_shown_with_a_review_count(): void
    {
        config(['creatium.design' => 'g', 'creatium.google_reviews' => ['rating' => 0, 'count' => 0, 'url' => null]]);
        $this->get('/')->assertOk()->assertDontSee('id="dokazatelstva"', false)->assertDontSee('g-proof', false);

        // A rating without a count is not shown either.
        config(['creatium.google_reviews' => ['rating' => 4.9, 'count' => 0, 'url' => null]]);
        $this->get('/')->assertDontSee('id="dokazatelstva"', false);

        config(['creatium.google_reviews' => ['rating' => 4.9, 'count' => 37, 'url' => 'https://g.page/r/example']]);
        $this->get('/')->assertOk()
            ->assertSee('id="dokazatelstva"', false)
            ->assertSee('4,9 / 5')
            ->assertSee('Оценка в Google от 37 отзива')
            ->assertSee('href="https://g.page/r/example"', false);
        $this->get('/en')->assertSee('4.9 / 5')->assertSee('Google rating from 37 reviews');
    }

    public function test_the_proof_block_shows_testimonials_and_results_only_when_filled(): void
    {
        config(['creatium.design' => 'g', 'creatium.google_reviews' => ['rating' => 0, 'count' => 0, 'url' => null]]);

        // The default is one empty item: it must not render.
        $this->assertSame('', config('creatium.home_trust.testimonials.0.quote'));
        $this->get('/')->assertDontSee('id="dokazatelstva"', false);

        config([
            'creatium.home_trust.testimonials' => [['quote' => 'Получихме запитвания още първата седмица', 'name' => 'Мария', 'business' => 'Студио Лавандула']],
            'creatium.home_trust.results' => [['value' => '12', 'text' => 'запитвания за първия месец']],
        ]);
        $this->get('/')->assertOk()
            ->assertSee('id="dokazatelstva"', false)
            ->assertSee('Получихме запитвания още първата седмица')
            ->assertSee('Студио Лавандула')
            ->assertSee('запитвания за първия месец');
    }

    public function test_the_g_home_loads_its_own_lean_stylesheet_and_not_app_css(): void
    {
        $this->fakeViteEntries();
        config(['creatium.design' => 'g']);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('resources/css/g-lean.css', $html);
        $this->assertStringContainsString('resources/js/g-bar.js', $html);
        $this->assertStringContainsString('resources/js/g-scroll.js', $html);
        $this->assertStringNotContainsString('resources/css/app.css', $html);
        $this->assertStringNotContainsString('resources/js/app.js', $html);

        // The inner pages have their own g bodies and load g-inner.css (the lean setup plus the page components), never app.css.
        $inner = $this->get('/paketi')->assertOk()->getContent();
        $this->assertStringContainsString('resources/css/g-inner.css', $inner);
        $this->assertStringNotContainsString('resources/css/app.css', $inner);
        $this->assertStringNotContainsString('resources/js/app.js', $inner);
        $this->assertStringContainsString('resources/js/g-bar.js', $inner);
    }

    public function test_the_current_design_still_loads_app_css_only(): void
    {
        $this->fakeViteEntries();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<!--vite:resources/css/app.css,resources/js/app.js-->', $html);
        $this->assertStringNotContainsString('g-lean', $html);
        $this->assertStringNotContainsString('g-bar', $html);
    }

    public function test_the_menu_does_not_mark_about_us_on_the_contact_page(): void
    {
        config(['creatium.design' => 'g']);

        $contact = $this->get('/kontakti')->assertOk()->getContent();
        $this->assertStringNotContainsString('aria-current="page"', $contact);
        $this->assertMatchesRegularExpression('/aria-current="page"\s*>За нас/u', $this->get('/za-nas')->assertOk()->getContent());
        $this->assertMatchesRegularExpression('/aria-current="page"\s*>Пакети/u', $this->get('/paketi')->assertOk()->getContent());
    }

    /** @return array<string, array{string}> */
    public static function innerPages(): array
    {
        $pages = ['/paketi', '/proekti', '/kontakti', '/uslugi', '/uslugi/izrabotka-na-sait', '/uslugi/seo-i-ai-vidimost', '/izrabotka-na-sait-za-restorant',
            '/za-nas', '/vaprosi', '/blog', '/proverka-na-sait', '/poveritelnost', '/usloviya', '/biskvitki',
            '/en/packages', '/en/projects', '/en/contact', '/en/services', '/en/services/website-design', '/en/about', '/en/faq', '/en/blog',
            '/en/website-check', '/en/privacy', '/en/terms', '/en/cookies'];

        return array_combine($pages, array_map(fn ($p) => [$p], $pages));
    }

    /** @dataProvider innerPages */
    public function test_every_inner_page_has_a_g_body_and_loads_the_lean_inner_css_without_app_css(string $path): void
    {
        $this->fakeViteEntries();
        config(['creatium.design' => 'g']);

        $html = $this->get($path)->assertOk()->getContent();
        $this->assertStringContainsString('class="design-g"', $html);
        $this->assertStringContainsString('class="g-hd"', $html);
        $this->assertStringContainsString('class="g-ph', $html, $path . ' has no g page head');
        $this->assertStringContainsString('resources/css/g-inner.css', $html);
        $this->assertStringNotContainsString('resources/css/app.css', $html);
        $this->assertStringNotContainsString('resources/js/app.js', $html);
        // No blue gradients, rounded cards or old kickers from the current design in the page body (between the g header and footer).
        $body = substr($html, strpos($html, 'class="g-hd"'), strpos($html, 'class="g-ft"') - strpos($html, 'class="g-hd"'));
        foreach (['bg-brand-gradient', 'rounded-3xl', 'rounded-2xl', 'surface-night', 'kicker', 'shadow-xl'] as $old) {
            $this->assertStringNotContainsString($old, $body, $path . ' still has ' . $old);
        }
    }

    public function test_g_blog_post_and_category_pages_and_the_404_page_use_g(): void
    {
        $this->fakeViteEntries();
        config(['creatium.design' => 'g']);
        $category = \App\Models\PostCategory::create(['name' => ['bg' => 'Сайтове'], 'slug' => ['bg' => 'sajtove']]);
        $post = \App\Models\Post::create([
            'title' => ['bg' => 'Профил в Google: как да го попълните'],
            'slug' => ['bg' => 'profil-v-google'],
            'body' => ['bg' => "## Първо\n\nТекст **удебелен**."],
            'post_category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subDays(3),
        ]);

        $show = $this->get('/blog/profil-v-google')->assertOk()
            ->assertSee('class="g-ph g-post-head"', false)
            ->assertSee('class="g-prose g-article"', false)
            ->assertSee('Профил в Google: как да го попълните')
            ->assertSee('<time datetime="' . $post->published_at->toDateString() . '">', false);
        $this->assertStringNotContainsString('resources/css/app.css', $show->getContent());

        $this->get('/blog/kategoriya/sajtove')->assertOk()->assertSee('class="g-posts"', false)->assertSee('class="g-post"', false);
        $this->get('/blog')->assertOk()->assertSee('aria-current="page"', false);

        $missing = $this->get('/nope')->assertNotFound()->assertSee('Страницата не е намерена')->assertSee('class="g-ph g-404"', false);
        $this->assertStringContainsString('resources/css/g-inner.css', $missing->getContent());
        $this->assertStringNotContainsString('resources/css/app.css', $missing->getContent());
    }

    public function test_the_current_design_keeps_app_css_and_its_old_bodies_on_every_inner_page(): void
    {
        $this->fakeViteEntries();

        foreach (['/paketi' => 'data-packages-hero', '/proekti' => 'data-portfolio-grid', '/kontakti' => 'id="contact-form"', '/uslugi' => 'kicker kicker-light',
            '/za-nas' => 'kicker kicker-light', '/vaprosi' => 'kicker', '/blog' => 'text-lg leading-relaxed text-gray-600', '/proverka-na-sait' => 'id="site-check-form"', '/poveritelnost' => 'space-y-8'] as $path => $oldMarker) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('<!--vite:resources/css/app.css,resources/js/app.js-->', $html, $path);
            $this->assertStringContainsString($oldMarker, $html, $path);
            $this->assertStringNotContainsString('g-inner', $html, $path);
            $this->assertStringNotContainsString('class="g-ph', $html, $path);
        }
        $this->get('/nope')->assertNotFound()->assertSee('text-6xl', false);
    }

    public function test_g_packages_has_the_new_plans_five_steps_and_only_the_quote_form_at_the_end(): void
    {
        config(['creatium.design' => 'g']);

        $html = $this->get('/paketi')->assertOk()
            ->assertSee('data-g-billing-root', false)
            ->assertSee('Месечно')->assertSee('Годишно')
            ->assertSee('План за всеки етап от вашия бизнес')
            ->assertSee('Изграждане')->assertSee('Партньорство')
            ->assertSee('id="oferta"', false)
            ->assertSee('Нашите 5 стъпки')
            ->assertSee('Попълвате формата или ни се обаждате.')->assertSee('Проверяваме всичко и пускаме след вашето одобрение.')
            ->assertDontSee('Всичко включено')
            ->assertDontSee('data-sticky-cta', false)
            ->getContent();
        // Redesign 30.11.2026: own cards, comparison table, guarantee, questions, then the one form.
        $this->assertSame(3, substr_count($html, 'class="g-pk-card'));
        $this->assertStringContainsString('class="g-steps"', $html);
        $this->assertSame(5, substr_count($html, '<span class="g-n g-mono">0'));
        $this->assertStringContainsString('data-bv="y"', $html);
        $this->assertStringContainsString('data-bv="m"', $html);
        $this->assertStringContainsString('<table', $html);
        $this->assertStringNotContainsString('Предпочитате разговор?', $html, 'the closing band is gone, the form follows the questions');
        $nb = "\u{00A0}";
        $this->assertStringContainsString('от</span>', $html);
        $this->assertStringContainsString('data-m="200" data-y="2000"', $html);
        $this->assertStringContainsString('data-m="600" data-y="6000"', $html);
        // Yearly default is the monthly figure times ten (2 months free) until the owners confirm their own.
        $this->assertStringContainsString("€2{$nb}000 /година", $html);
        $this->assertStringContainsString("€6{$nb}000 /година", $html);
        $this->assertStringContainsString('2 месеца безплатно', $html);
        // The one contact form's package choices use the new names (tag and name).
        $this->assertStringContainsString('name="g_plans[]"', $html);
        $this->assertStringContainsString('data-label="Pro Ускорение"', $html);
    }

    public function test_the_yearly_figure_is_the_saved_one_or_the_monthly_one_times_the_free_months_rule(): void
    {
        $plans = ['g_items' => [['name' => 'A', 'monthly' => 500, 'yearly' => 4800], ['name' => 'B', 'monthly' => 800, 'yearly' => '']], 'billing' => ['yearly_months' => 10]];
        $cards = \App\Support\GPlans::cards($plans);
        $this->assertSame("€4\u{00A0}800", $cards[0]['yearly']);
        $this->assertSame("€8\u{00A0}000", $cards[1]['yearly']);
        $this->assertSame(0, \App\Support\GPlans::indexFor(['g_items' => [1, 2, 3], 'items' => [['name' => 'Core Изграждане'], ['name' => 'Pro Ускорение']]], 'Core Изграждане'));
        $this->assertSame(2, \App\Support\GPlans::indexFor(['g_items' => [1, 2, 3], 'items' => []], null));
    }

    public function test_the_concept_page_in_g_ends_with_four_blocks_and_no_faq_while_the_current_design_is_unchanged(): void
    {
        $current = $this->get('/demo/restorant')->assertOk()->getContent();
        $this->assertStringContainsString('Въпроси и отговори', $current);
        $this->assertStringContainsString('Проблемите на бранша', $current);
        $this->assertStringNotContainsString('Анализ на бранша', $current);

        config(['creatium.design' => 'g']);
        $html = $this->get('/demo/restorant')->assertOk()->getContent();
        foreach (['Анализ на бранша', 'Нашето решение', 'Какво се случва след пускането на сайта?', 'Core Изграждане'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString('Заявките пристигат при вас', $html);
        $this->assertStringContainsString('href="' . url('/paketi') . '?paket=0#oferta"', $html);
        $this->assertStringNotContainsString('Въпроси и отговори', $html);
        $this->assertStringNotContainsString('<details', $html);

        // A concept without a standard package points to the last plan.
        $shop = $this->get('/demo/onlain-magazin')->assertOk()->getContent();
        $this->assertStringContainsString('Enterprise Партньорство', $shop);
        $this->assertStringContainsString('?paket=2#oferta', $shop);
    }

    public function test_g_projects_is_one_grid_with_real_projects_first_and_labelled_concepts(): void
    {
        config(['creatium.design' => 'g']);
        $category = \App\Models\Category::create(['name' => 'Уебсайт']);
        \App\Models\Project::create(['name' => 'Реален клиент ООД', 'description' => 'Нов сайт', 'status' => 'Completed', 'is_public' => true, 'category_id' => $category->id, 'start_date' => now()->subMonth(), 'end_date' => now(), 'manager' => 'Борислав']);

        $html = $this->get('/proekti')->assertOk()->assertDontSee('data-concept-chip', false)->assertDontSee('Концепция')->getContent();
        $this->assertSame(1, substr_count($html, 'data-portfolio-grid'));
        $this->assertLessThan(strpos($html, config('creatium.demos.0.name')), strpos($html, 'Реален клиент ООД'));
        // One band for the real project, one card per industry site in the strip.
        $this->assertSame(1, substr_count($html, 'data-g-band'));
        $this->assertSame(count(config('creatium.demos')), substr_count($html, 'class="g-idea"'));
    }

    public function test_demo_image_helper_adds_the_file_version(): void
    {
        $file = public_path('images/demos/restorant.webp');
        $this->assertSame(asset('images/demos/restorant.webp') . '?v=' . filemtime($file), demo_img('restorant'));
        $this->assertSame(asset('images/demos/restorant-480.webp') . '?v=' . filemtime(public_path('images/demos/restorant-480.webp')), demo_img('restorant', '-480'));
        $this->assertStringContainsString('restorant-480.webp?v=', demo_srcset('restorant'));
        $this->assertStringContainsString('restorant.webp?v=', demo_srcset('restorant'));
        $this->assertSame(asset('images/demos/missing.webp'), demo_img('missing'));
    }

    public function test_g_home_with_real_projects_shows_at_most_two_bands_and_no_concept_cards(): void
    {
        config(['creatium.design' => 'g']);
        $category = \App\Models\Category::create(['name' => 'Уебсайт']);
        foreach (['Първи', 'Втори', 'Трети'] as $i => $name) {
            \App\Models\Project::create(['name' => $name . ' клиент', 'description' => 'Нов сайт', 'status' => 'Completed', 'is_public' => true, 'category_id' => $category->id, 'start_date' => now()->subMonth(), 'end_date' => now()->subDays($i), 'manager' => 'Борислав']);
        }

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'data-g-band'));
        $this->assertSame(0, substr_count($html, '<article class="g-card'));
        $this->assertStringContainsString('Първи клиент', $html);
        $this->assertStringContainsString('Втори клиент', $html);
        $this->assertStringNotContainsString('Трети клиент', $html);
        $this->assertStringContainsString('/proekti', $html);

        $css = file_get_contents(resource_path('css/g.css'));
        $this->assertMatchesRegularExpression('/@media \(max-width: 759px\)\s*\{[^}]*\.g-card\.g-m-hide\s*\{\s*display:\s*none/', $css);
    }

    public function test_g_contact_form_has_the_owners_structure_labels_hints_and_phone_links(): void
    {
        config(['creatium.design' => 'g']);

        $html = $this->get('/kontakti')->assertOk()
            ->assertSee('id="g-contact-form"', false)->assertSee('id="contact-form"', false)->assertSee('id="konsultatsiya"', false)
            ->assertSee('Обсъдете проекта си с нас')
            ->assertSee('Разкажете ни накратко за бизнеса си. Ще прегледаме текущото ви присъствие и ще ви предложим конкретни стъпки за растеж.')
            ->assertDontSee('работен ден')
            ->assertSee('Ако имате сайт, ще го прегледаме предварително, за да сме максимално полезни в разговора.')
            ->assertSee('Оставете номер, ако предпочитате да ви се обадим или да се свържем с вас по Viber или WhatsApp.')
            ->assertSee('Основни данни')->assertSee('Избор на посока или пакет')->assertSee('Кой вариант е най-близо до нуждите ви?')
            ->assertSee('Можете да изберете пакет или отделни направления.')->assertSee('Готови пакети')->assertSee('Или конкретни направления')
            ->assertSee('Ориентировъчен месечен бюджет')->assertSee('Viber')->assertSee('WhatsApp')
            ->assertDontSee('Отметнете каквото искате, може няколко.')->assertDontSee('По желание. Помага ни да предложим подходящ план.')
            ->getContent();
        foreach (['name', 'business_site', 'email', 'phone', 'consent', 'website', 'consultation', 'form', 'budget', 'g_plans[]', 'g_directions[]'] as $field) {
            $this->assertStringContainsString('name="' . $field . '"', $html, $field);
        }
        // No message box and no old interests in the owners' structure; only the business and the email carry a star.
        $this->assertStringNotContainsString('name="message"', $html);
        $this->assertStringNotContainsString('name="interests[]"', $html);
        $this->assertMatchesRegularExpression('/<label for="business_site">Име на бизнеса или уебсайт <b aria-hidden="true">\*<\/b>/u', $html);
        $this->assertMatchesRegularExpression('/<label for="name">Вашето име<\/label>/u', $html);
        $this->assertMatchesRegularExpression('/<label for="email">Имейл <b aria-hidden="true">\*<\/b>/u', $html);
        $this->assertMatchesRegularExpression('/<label for="phone">Телефон<\/label>/u', $html);
        $this->assertMatchesRegularExpression('/href="tel:\+?[0-9]+"/', $html);
        $this->assertMatchesRegularExpression('/<details class="g-more-fields" data-booking-details>/', $html);
        // The budget list: first the not sure choice, then the five ranges.
        $this->assertMatchesRegularExpression('/<option value="not-sure" selected>Не съм сигурен, търся препоръка<\/option>.*€200 до €500.*€500 до €800.*€800 до €1 500.*€1 500 до €3 000.*Над €3 000/su', $html);
    }

    public function test_g_contact_form_still_creates_the_lead_and_shows_a_thank_you_state(): void
    {
        config(['creatium.design' => 'g']);
        \Illuminate\Support\Facades\Mail::fake();

        $this->post('/kontakti', [
            'name' => 'Иван Петров', 'phone' => '0888123456', 'email' => 'ivan@example.com', 'interests' => ['website'], 'consent' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('projects', ['client_email' => 'ivan@example.com']);

        $this->withSession(['success' => 'Благодарим ви! Ще се свържем с вас.'])->get('/kontakti')->assertOk()
            ->assertSee('class="g-thanks"', false)->assertSee('Благодарим!')->assertSee('Благодарим ви! Ще се свържем с вас.')
            ->assertSee('Свързваме се с вас')->assertDontSee('name="phone"', false);
    }

    public function test_g_quote_form_and_site_check_show_a_thank_you_state(): void
    {
        config(['creatium.design' => 'g']);

        $this->withSession(['success' => 'Получихме запитването ви. Ще се свържем с вас.'])->get('/paketi')->assertOk()->assertSee('Получихме запитването ви.')->assertSee('class="g-thanks"', false);
        $this->withSession(['site_check_sent' => 'a@b.bg'])->get('/proverka-na-sait')->assertOk()->assertSee('Проверката започна')->assertSee('class="g-thanks"', false);
    }

    public function test_g_about_shows_a_street_with_a_link_to_every_service_and_no_origin_story(): void
    {
        config(['creatium.design' => 'g']);

        foreach (['bg' => '/za-nas', 'en' => '/en/about'] as $locale => $path) {
            $html = $this->get($path)->assertOk()->assertDontSee('Левски')->assertDontSee('Levski')->getContent();
            preg_match('~<ul class="g-st">.*?</ul>~s', $html, $street);
            $this->assertSame(count(site('service_pages')), substr_count($street[0], '<li '), $path);
            app()->setLocale($locale);
            foreach (site('service_pages') as $key => $service) {
                $this->assertStringContainsString('href="' . \App\Http\Controllers\PageController::serviceUrl($key) . '"', $street[0]);
                $this->assertStringContainsString('<span>' . $service['menu'] . '</span>', $street[0]);
            }
        }
    }

    public function test_g_about_speaks_as_an_agency_and_shows_the_team_without_method_and_standards(): void
    {
        config(['creatium.design' => 'g']);

        $html = $this->get('/za-nas')->assertOk()
            ->assertSee('Сайт, реклама и автоматизации от един екип')
            ->assertDontSee('Как работим')->assertDontSee('Разговор и преглед')
            ->assertDontSee('Защо го правим по този начин')->assertDontSee('Не губим време в излишни приказки')
            ->assertSee('Искате да поговорим?')->assertSee('Пишете ни')
            ->assertSee('Екипът')->assertSee('Борислав Костадинов')->assertSee('Владимир Цончев')
            ->getContent();
        $this->assertStringNotContainsString('двама', $html);
        $this->assertStringNotContainsString('Сайтът е готов, рекламата върви', $html, 'the personal story stays out of the g page');

        $en = $this->get('/en/about')->assertOk()->assertSee('Website, ads and automations from one team')->assertDontSee('How we work')->assertSee('The team')->assertSee('Would you like to talk?');
        $this->assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', PlainCopyTest::visibleText($en->getContent()));
    }

    public function test_the_new_about_keys_exist_in_both_languages_and_in_the_admin_block(): void
    {
        foreach (['creatium', 'creatium_en'] as $file) {
            $about = config("$file.about");
            $this->assertCount(2, $about['g_intro'], $file);
            $this->assertCount(4, $about['g_method'], $file);
            $this->assertGreaterThanOrEqual(3, count($about['g_standards']), $file);
            foreach (array_merge($about['g_method'], $about['g_standards']) as $item) {
                $this->assertNotSame('', trim($item['title']));
                $this->assertNotSame('', trim($item['text']));
            }
        }
        $this->assertArrayHasKey('g_intro', app(\App\Support\Content::class)->withDefaults('about'));
    }

    public function test_g_services_has_no_funnel_and_no_calculator_but_the_interactive_panel(): void
    {
        config(['creatium.design' => 'g']);

        $this->get('/uslugi')->assertOk()
            ->assertDontSee('data-funnel', false)->assertDontSee('data-calc', false)->assertDontSee('id="kalkulator"', false)
            ->assertSee('data-g-panel', false)->assertSee('class="g-svc"', false)->assertSee('Какво правим')
            ->assertDontSee('bg-white/[0.03]', false);
    }

    public function test_every_service_has_its_visual_on_g_services_and_on_its_own_page(): void
    {
        config(['creatium.design' => 'g']);

        $services = (array) config('creatium.service_pages');
        $this->assertCount(8, $services);

        $list = $this->get('/uslugi')->assertOk()->getContent();
        $this->assertSame(8, substr_count($list, 'class="g-svc-vis"'));
        // Owners, 30.12.2026: Kreo and his own short explanation instead of the drawings.
        $this->assertSame(8, substr_count($list, 'class="g-svc-kreo"'));

        foreach ($services as $key => $service) {
            $this->assertMatchesRegularExpression('/data-g-service="' . $key . '">\s*<div class="g-svc-vis">\s*<img class="g-kreo-light" src="[^"]*images\/kreo\//', $list, "no visual for {$key} on /uslugi");

            // The page: the first screen of the brief has its own visual (the website page has the form, its visual sits beside the problems).
            $page = $this->get(\App\Http\Controllers\PageController::serviceUrl($key))->assertOk()->getContent();
            $this->assertStringContainsString('g-ph-vis', $page);
            $this->assertMatchesRegularExpression('/<figure class="g-bv g-bv-/', $page, "no visual on the {$key} page");
            $this->assertStringContainsString('aria-hidden="true"', $page);
        }
    }

    public function test_g_service_and_industry_pages_keep_json_ld_and_faq(): void
    {
        config(['creatium.design' => 'g']);

        $service = $this->get('/uslugi/izrabotka-na-sait')->assertOk()->assertSee('"@type":"FAQPage"', false)->assertSee('class="g-acc"', false)->assertDontSee('Включено в пакет')->getContent();
        $this->assertGreaterThan(0, preg_match_all('/<details class="g-acc"/', $service));
        $this->get('/izrabotka-na-sait-za-restorant')->assertOk()->assertSee('"@type":"Service"', false)->assertDontSee('data-concept-chip', false)->assertSee('Подходящ пакет');
    }

    public function test_g_legal_pages_keep_their_text_in_g_typography(): void
    {
        config(['creatium.design' => 'g']);

        $this->get('/poveritelnost')->assertOk()->assertSee('class="g-prose g-legal"', false)->assertSee('Политика за поверителност')->assertSee('Кой обработва данните ви')->assertSee('<title>', false);
        $this->get('/en/terms')->assertOk()->assertSee('class="g-prose g-legal"', false);
        $this->get('/biskvitki')->assertOk()->assertSee('<table', false)->assertSee('Строго необходими');
    }

    public function test_g_inner_pages_have_no_dashes_or_colons_in_visible_text(): void
    {
        config(['creatium.design' => 'g']);
        foreach (['/paketi', '/proekti', '/kontakti', '/uslugi', '/uslugi/izrabotka-na-sait', '/izrabotka-na-sait-za-restorant', '/za-nas', '/vaprosi', '/proverka-na-sait',
            '/en/packages', '/en/projects', '/en/contact', '/en/services', '/en/about', '/en/faq', '/en/website-check'] as $path) {
            $text = PlainCopyTest::visibleText($this->get($path)->assertOk()->getContent());
            $this->assertSame([], PlainCopyTest::offences($text), $path);
        }
    }

    public function test_english_g_pages_have_no_bulgarian_text(): void
    {
        config(['creatium.design' => 'g']);
        foreach (['/en/packages', '/en/contact', '/en/services', '/en/about', '/en/faq', '/en/website-check', '/en/privacy', '/en/terms', '/en/cookies', '/en/nope'] as $path) {
            $response = $this->get($path);
            $text = preg_replace('/[„“]/u', '', PlainCopyTest::visibleText($response->getContent()));
            // Bulgarian legal names and the Bulgarian concept sites are allowed; the interface text is not.
            $this->assertDoesNotMatchRegularExpression('/\b[А-Яа-я]{4,}\b/u', preg_replace('/Борислав|Костадинов|Владимир|Цончев|Креo/u', '', $text), $path);
        }
    }

    // ----- Fifth round (13.11.2026, the owners' second audit) -----

    public function test_g_hero_has_no_line_under_the_title_unless_g_highlight_is_filled_and_the_old_design_keeps_highlight(): void
    {
        \App\Models\ContentBlock::create(['key' => 'home_hero', 'locale' => 'bg', 'value' => ['title' => 'Мое заглавие', 'highlight' => 'Стар админ текст.', 'accent' => []]]);
        app(\App\Support\Content::class)->flush();

        config(['creatium.design' => 'g']);
        $this->get('/')->assertOk()->assertDontSee('g-sc-lead', false)->assertDontSee('Стар админ текст.');
        \App\Models\ContentBlock::where('key', 'home_hero')->update(['value' => json_encode(['title' => 'Мое заглавие', 'highlight' => 'Стар админ текст.', 'g_highlight' => 'Мой ред.', 'accent' => []])]);
        app(\App\Support\Content::class)->flush();
        $this->get('/')->assertOk()->assertSee('Мой ред.');

        config(['creatium.design' => 'current']);
        $this->get('/')->assertOk()->assertSee('Стар админ текст.')->assertDontSee('Брандиран маркетинг. Персонализирани сайтове.');
    }

    public function test_g_shows_only_the_one_phone_while_the_current_design_keeps_both(): void
    {
        config(['creatium.design' => 'g']);
        foreach (['/', '/kontakti', '/uslugi'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('+359 877 200 546', $html, $path);
            $this->assertStringContainsString('href="tel:+359877200546"', $html, $path);
            // Visible text and links (the invisible structured data of the home page keeps listing the company's numbers).
            $this->assertStringNotContainsString('895 457 247', PlainCopyTest::visibleText($html), $path);
            $this->assertStringNotContainsString('tel:+359895457247', $html, $path);
            $this->assertStringNotContainsString('viber://chat?number=%2B359895457247', $html, $path);
        }
        $this->assertSame(['+359 877 200 546'], g_phones());

        config(['creatium.design' => 'current']);
        $html = $this->get('/kontakti')->assertOk()->getContent();
        $this->assertStringContainsString('895 457 247', $html);
        $this->assertStringContainsString('877 200 546', $html);
    }

    public function test_g_home_contact_block_is_the_one_form_with_the_owners_heading(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('g-ct-info', $html);
        $this->assertStringContainsString('id="kontakt"', $html);
        $this->assertStringContainsString('Обсъдете проекта си с нас', $html);
        $this->assertStringContainsString('id="g-contact-form"', $html);
        $this->assertStringContainsString('name="budget"', $html);
        // The text block comes before the form in the markup (so phones read it first), CSS puts the form on the left on desktop.
        $this->assertLessThan(strpos($html, 'class="g-ct-form"'), strpos($html, 'class="g-ct-info"'));
        $this->assertStringContainsString('.design-g .g-ct > :first-child { order: 2; }', file_get_contents(resource_path('css/g.css')));
    }

    public function test_the_budget_select_exists_only_in_design_g_and_is_saved_to_the_lead(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<select class="g-in" id="budget" name="budget">', $html);
        $this->assertStringContainsString('Ориентировъчен месечен бюджет', $html);
        foreach (['not-sure' => 'Не съм сигурен, търся препоръка', '200-500' => '€200 до €500', '500-800' => '€500 до €800', '800-1500' => '€800 до €1 500', '1500-3000' => '€1 500 до €3 000', 'over-3000' => 'Над €3 000'] as $key => $label) {
            $this->assertStringContainsString('<option value="' . $key . '"', $html);
            $this->assertStringContainsString('>' . $label . '</option>', $html);
        }
        $this->get('/kontakti')->assertOk()->assertSee('name="budget"', false);
        $this->get('/en')->assertOk()->assertSee('Approximate monthly budget')->assertSee('Over €3,000', false)->assertSee('Not sure');

        config(['creatium.design' => 'current']);
        $this->get('/')->assertOk()->assertDontSee('name="budget"', false)->assertDontSee('Ориентировъчен месечен бюджет');
        $this->get('/kontakti')->assertOk()->assertDontSee('name="budget"', false);

        // The old form keeps its own list and budget line; the G form saves its budget without a colon.
        $payload = ['name' => 'Иван Петров', 'phone' => '0888123456', 'email' => 'ivan@example.com', 'consent' => '1', 'interests' => ['website']];
        $this->post('/kontakti', $payload + ['budget' => '2000-5000'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('Месечен маркетингов бюджет: €2 000 до €5 000', \App\Models\Project::latest('id')->first()->description);

        $g = ['form' => 'g', 'business_site' => 'Фирма', 'name' => 'Иван Петров', 'email' => 'ivan@example.com', 'consent' => '1'];
        $this->post('/kontakti', $g + ['budget' => '800-1500'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('Ориентировъчен месечен бюджет €800 до €1 500', \App\Models\Project::latest('id')->first()->description);
        $this->post('/kontakti', $g + ['budget' => '2000-5000'])->assertSessionHasErrors('budget');
        $this->post('/kontakti', $g + ['budget' => 'a-million'])->assertSessionHasErrors('budget');
    }

    public function test_section_three_is_our_goal_in_both_languages(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('id="tsel"', $html);
        $this->assertStringContainsString('Нашата цел', $html);
        $this->assertStringNotContainsString('id="agentsiyata"', $html);
        $this->assertStringContainsString('Да <em>подадем ръка</em> на всеки бизнес, който има нужда от дигитално присъствие.', $html);
        $this->assertStringContainsString('всеки малък, среден и голям бизнес в България и в чужбина', $html);
        $this->assertStringNotContainsString('<b>Фиксирана цена</b>', $html, 'the three promises are not shown any more (26.12.2026)');

        $en = $this->get('/en')->assertOk()->assertSee('Our goal')->assertSee('every small, medium and large business in Bulgaria and abroad');
        $this->assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', PlainCopyTest::visibleText($en->getContent()));
    }

    public function test_every_industry_site_has_a_short_micro_text_and_the_facts_row_is_gone_from_the_cards(): void
    {
        foreach (['config/creatium.php' => config('creatium.demos'), 'config/creatium_en.php' => config('creatium_en.demos')] as $file => $demos) {
            $this->assertCount(10, $demos, $file);
            foreach ($demos as $demo) {
                $this->assertLessThanOrEqual(130, mb_strlen($demo['g_micro']), $demo['slug']);
                $this->assertGreaterThanOrEqual(40, mb_strlen($demo['g_micro']), $demo['slug']);
                $this->assertLessThanOrEqual(2, preg_match_all('/[.!?](\s|$)/u', $demo['g_micro']), $demo['slug'] . ': one or two sentences');
                // The facts stay in the config as data, but no card shows them.
                $this->assertCount(3, $demo['g_facts'], $demo['slug']);
            }
        }

        config(['creatium.design' => 'g']);
        foreach (['/', '/proekti', '/en', '/en/projects'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('g-facts', $html, $path);
            $this->assertStringNotContainsString('ястия с цени в менюто', $html, $path);
        }
        $this->get('/')->assertSee('Менюто е по категории с цена на всяко ястие');
        $this->get('/en')->assertSee('The menu is split by category with a price for every dish');
        $this->assertStringNotContainsString('.g-facts', file_get_contents(resource_path('css/g.css')));
    }

    public function test_the_home_gap_after_the_projects_is_tightened_in_the_css(): void
    {
        $css = file_get_contents(resource_path('css/g.css'));
        // One spacing scale for every section (48 / 72 / 96), no special gap after the projects.
        $this->assertStringContainsString('--g-pad: 96px', $css);
        $this->assertStringContainsString('section.g-s { padding-block: var(--g-pad);', $css);
        // Third round: the stretch between the last project and the packages is halved on both sides.
        $this->assertStringContainsString('section.g-s#proekti { padding-bottom: calc(var(--g-pad) * .5); }', $css);
        $this->assertStringContainsString('section.g-s#paketi { padding-top: calc(var(--g-pad) * .6); }', $css);
    }

    public function test_g_services_page_has_eight_plain_services_with_what_we_do_and_no_price(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/uslugi')->assertOk()->getContent();

        $this->assertSame(8, substr_count($html, 'data-g-service="'));
        foreach (['website', 'seo', 'google', 'email', 'support', 'shopping', 'software', 'ai_agents'] as $key) {
            $this->assertStringContainsString('data-g-service="' . $key . '"', $html);
            $this->assertStringContainsString('href="' . PageController::serviceUrl($key) . '"', $html);
        }
        $this->assertSame(8, substr_count($html, 'Какво правим'));
        // Video review, 26.12.2026: the order of the owners, at most four inclusions a service, no package and no price line.
        preg_match_all('/data-g-service="([a-z_]+)"/', $html, $order);
        $this->assertSame(['ai_agents', 'shopping', 'software', 'website', 'seo', 'google', 'email', 'support'], $order[1]);
        foreach (config('creatium.service_pages') as $service) {
            $this->assertStringContainsString(e($service['g_what']), $html);
        }
        foreach (array_slice(explode('class="g-svc-inc"', $html), 1) as $part) {
            $this->assertLessThanOrEqual(4, substr_count(strstr($part, '</ul>', true), '<li>'));
        }
        foreach (['Какво получавате', 'Включено в пакет', 'Цена по оферта'] as $gone) {
            $this->assertStringNotContainsString($gone, $html);
            $this->assertStringNotContainsString($gone, $this->get(PageController::serviceUrl('website'))->assertOk()->getContent());
        }

        $en = $this->get('/en/services')->assertOk();
        $this->assertSame(8, substr_count($en->getContent(), 'data-g-service="'));
        $this->assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', PlainCopyTest::visibleText($en->getContent()));
    }

    public function test_g_about_shows_team_cards_with_photo_or_initials_for_any_number_of_members(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/za-nas')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'class="g-member"'));
        $this->assertStringContainsString('Full-Stack Developer', $html);
        $this->assertStringContainsString('Превръщам бизнес целите и идеите ви в бърза, сигурна и надеждна уеб среда.', $html);
        $this->assertStringContainsString('<li>Системна архитектура и уеб разработка</li>', $html);
        $this->assertStringContainsString('href="https://www.linkedin.com/in/borislav-kostadinov-7ba990285/"', $html);
        $this->assertStringContainsString('<span class="g-sr">Профил в LinkedIn, Борислав Костадинов</span></a>', $html, 'the icon beside the name');
        $this->assertStringContainsString('images/team/borislav-kostadinov.webp', $html);

        // A fourth member without a photo gets initials in a circle (square) instead of a broken image.
        $team = config('creatium.team');
        $team[] = ['name' => 'Мария Иванова', 'role' => 'Дизайн', 'description' => 'Грижа за визията.', 'skills' => ['Брандинг'], 'image' => '', 'linkedin' => ''];
        config(['creatium.team' => $team]);
        $html = $this->get('/za-nas')->assertOk()->getContent();
        $this->assertSame(4, substr_count($html, 'class="g-member"'));
        $this->assertStringContainsString('<span class="g-initials" aria-hidden="true">МИ</span>', $html);
        $this->assertSame(3, substr_count($html, '<img src="' . asset('images/team/')), 'only the members with a photo get an image');

        // A single member, and one whose image file does not exist.
        config(['creatium.team' => [['name' => 'Само Един', 'role' => 'Роля', 'description' => 'Описание.', 'image' => 'images/team/nope.webp']]]);
        $html = $this->get('/za-nas')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'class="g-member"'));
        $this->assertStringContainsString('>СЕ</span>', $html);
        $this->assertStringNotContainsString('nope.webp', $html);

        // The current design keeps its own cards.
        config(['creatium.design' => 'current']);
        $this->assertStringNotContainsString('g-member', $this->get('/za-nas')->getContent());
    }

    public function test_the_g_audit_migration_replaces_only_exact_old_defaults_and_backs_up(): void
    {
        $oldAudience = 'Подходящо за нови или малки бизнеси, които нямат уебсайт или настоящият им сайт стои просто като визитка, която не носи запитвания и поръчки. Фокусът тук е бързото пускане на пазара, изграждането на доверие и привличането на първите локални клиенти.';
        \App\Models\ContentBlock::create(['key' => 'plans', 'locale' => 'bg', 'value' => [
            'g_subtitle' => 'Ясна структура за изграждане, поддръжка и устойчив растеж.',
            'g_items' => [['name' => 'Дигитален старт', 'audience' => $oldAudience], ['name' => 'Активен маркетинг', 'audience' => 'Мой собствен текст.']],
            'intro' => 'Ясна структура за изграждане, поддръжка и устойчив растеж.',
        ]]);
        \App\Models\ContentBlock::create(['key' => 'home_trust', 'locale' => 'bg', 'value' => [
            'g_parts' => [['title' => 'Бранд позициониране', 'text' => 'х'], ['title' => 'Бранд позициониране', 'text' => 'у']],
        ]]);
        \App\Models\ContentBlock::create(['key' => 'about', 'locale' => 'bg', 'value' => ['g_founders_title' => 'Основатели']]);
        \App\Models\ContentBlock::create(['key' => 'about', 'locale' => 'en', 'value' => ['g_founders_title' => 'Our own title']]);

        $this->assertEqualsCanonicalizing(['plans/bg', 'home_trust/bg', 'about/bg'], \App\Support\GAudit2026::apply());

        $plans = \App\Models\ContentBlock::where('key', 'plans')->first()->value;
        $this->assertSame(config('creatium.plans.g_subtitle'), $plans['g_subtitle']);
        $this->assertSame(config('creatium.plans.g_items')[0]['audience'], $plans['g_items'][0]['audience']);
        $this->assertSame('Мой собствен текст.', $plans['g_items'][1]['audience']);
        $this->assertSame('Ясна структура за изграждане, поддръжка и устойчив растеж.', $plans['intro'], 'only the g_ paths change');
        $this->assertSame($oldAudience, \App\Models\ContentBlock::where('key', 'plans:backup-2026-11-13')->first()->value['g_items'][0]['audience']);

        $parts = \App\Models\ContentBlock::where('key', 'home_trust')->first()->value['g_parts'];
        $this->assertSame('Бранд идентичност и позициониране', $parts[0]['title']);
        $this->assertSame('Бранд позициониране', $parts[1]['title'], 'only the first part is renamed');
        $this->assertSame('Екипът', \App\Models\ContentBlock::where('key', 'about')->where('locale', 'bg')->first()->value['g_founders_title']);
        $this->assertSame('Our own title', \App\Models\ContentBlock::where('key', 'about')->where('locale', 'en')->first()->value['g_founders_title']);

        // A second run changes nothing and never overwrites a backup.
        $this->assertSame([], \App\Support\GAudit2026::apply());
        $this->assertSame('Основатели', \App\Models\ContentBlock::where('key', 'about:backup-2026-11-13')->first()->value['g_founders_title']);

        // Every new text is the current default in config.
        foreach (\App\Support\GAudit2026::CHANGES as $key => $paths) {
            foreach ($paths as $path => $map) {
                foreach ($map as $old => $new) {
                    $this->assertTrue(
                        data_get(config('creatium.' . $key), $path) === $new || data_get(config('creatium_en.' . $key), $path) === $new,
                        "$key.$path: the new text is not a config default"
                    );
                }
            }
        }
    }

    public function test_the_g_styles_have_none_of_the_template_look_tells(): void
    {
        $css = '';
        foreach (['g.css', 'g-pages.css', 'g-shared.css'] as $file) {
            $css .= file_get_contents(resource_path('css/' . $file));
        }
        $js = file_get_contents(resource_path('js/g-scroll.js')) . file_get_contents(resource_path('js/g-bar.js'));

        $this->assertDoesNotMatchRegularExpression('/backdrop-filter|font-style:\s*italic|font:\s*italic|\bnoise\b|\bgrain\b/i', $css);
        $this->assertDoesNotMatchRegularExpression('/(?<!-)(linear|radial|conic)-gradient\((?!100deg|45deg|135deg|180deg)/', $css);
        $this->assertDoesNotMatchRegularExpression('/\.reveal|data-aos/', $css . $js);
        $this->assertStringNotContainsString('mousemove', $js);
        $this->assertStringNotContainsString('pointermove', $js);
    }
}
