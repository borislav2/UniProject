<?php

namespace Tests\Feature;

use App\Models\OutreachBusiness;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\OutreachSearch;
use App\Models\Role;
use App\Models\User;
use App\Support\Admin\Profiles;
use App\Support\Admin\SalesScripts;
use App\Support\Admin\TodayBlocks;
use App\Support\Outreach\Autopilot;
use App\Support\Outreach\BusinessSearch;
use App\Support\Outreach\EmailVerifier;
use App\Support\Outreach\Markets;
use App\Support\Outreach\NoSite;
use App\Support\Outreach\ProspectFinder;
use App\Support\SiteCheck\HostResolver;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Режим „без сайт“ (17.12.2026): обаждания до бизнеси без сайт в цяла България вместо писма до бизнеси със сайт. */
class NoSiteOutreachTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(HostResolver::class, new class extends HostResolver
        {
            public function publicIp(string $host): ?string
            {
                return '93.184.216.34';
            }
        });
        $this->app->instance(EmailVerifier::class, new class extends EmailVerifier
        {
            protected function acceptsMail(string $domain): bool
            {
                return true;
            }
        });
        SalesScripts::forget();
    }

    private function fakeMap(): void
    {
        Http::fake([
            'overpass-api.de/*' => Http::response(['elements' => [
                ['type' => 'node', 'id' => 1, 'tags' => ['name' => 'Фризьор Роза', 'shop' => 'hairdresser', 'website' => 'https://www.facebook.com/frizyor.roza', 'phone' => '0888 111 222']],
                ['type' => 'node', 'id' => 2, 'tags' => ['name' => 'Салон Без Сайт', 'shop' => 'hairdresser', 'phone' => '+359 88 333 4444']],
                ['type' => 'node', 'id' => 3, 'tags' => ['name' => 'Студио Лозата', 'shop' => 'hairdresser', 'website' => 'https://lozata.bg', 'phone' => '0888 555 666']],
                ['type' => 'node', 'id' => 4, 'tags' => ['name' => 'Без телефон', 'shop' => 'hairdresser']],
            ]]),
            'https://lozata.bg/*' => Http::response('<html><body>Пишете ни: info@lozata.bg</body></html>'),
            '*' => Http::response('', 404),
        ]);
    }

    private function runSearch(?int $userId = null): array
    {
        $search = OutreachSearch::create(['user_id' => $userId, 'city' => 'Казанлък', 'category' => 'hairdresser', 'country' => 'bg', 'language' => 'bg', 'status' => 'queued']);
        $finder = app(ProspectFinder::class);
        for ($i = 0; $i < 5; $i++) {
            $progress = $finder->work($search, 5);
            if ($progress['status'] === 'done') {
                break;
            }
        }

        return $progress;
    }

    public function test_a_page_on_a_social_network_is_not_a_site(): void
    {
        foreach (['', null, 'https://www.facebook.com/salon', 'instagram.com/salon', 'https://m.facebook.com/x', 'https://salon.business.site', 'https://g.page/salon', 'https://www.tiktok.com/@x', 'https://linktr.ee/salon'] as $none) {
            $this->assertTrue(NoSite::isNoSite($none), (string) $none);
        }
        foreach (['https://lozata.bg', 'www.salon-roza.com', 'https://roza.bg/uslugi'] as $site) {
            $this->assertFalse(NoSite::isNoSite($site), $site);
        }
    }

    public function test_the_mode_goes_to_calls_and_a_real_site_is_not_emailed(): void
    {
        config(['creatium.outreach.autopilot.no_site_mode' => true]);
        $this->fakeMap();

        $progress = $this->runSearch();

        // Фейсбук страницата и бизнесът без сайт отиват в обажданията; бизнесът със сайт и този без телефон не се записват.
        $this->assertSame(['done', 2, 2, 0], [$progress['status'], $progress['found'], $progress['calls'], $progress['emails']]);
        $this->assertSame(0, OutreachProspect::count());
        $this->assertSame(['Салон Без Сайт', 'Фризьор Роза'], OutreachCall::orderBy('name')->pluck('name')->all());
        $this->assertSame(2, OutreachCall::where('no_site', true)->where('city', 'Казанлък')->where('industry', 'hairdresser')->count());
        $this->assertSame('https://www.facebook.com/frizyor.roza', OutreachCall::where('name', 'Фризьор Роза')->value('site_url'));
        $this->assertNull(OutreachCall::where('name', 'Салон Без Сайт')->value('site_url'));
        $this->assertSame(2, OutreachBusiness::count());
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'lozata.bg'));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'overpass-api.de') && ! str_contains((string) $request['data'], 'contact:website'));
        $this->assertSame(2, Autopilot::newToday());
    }

    public function test_a_search_by_a_person_keeps_the_old_behaviour_while_the_mode_is_on(): void
    {
        config(['creatium.outreach.autopilot.no_site_mode' => true]);
        $this->fakeMap();
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'developer')->value('id'));

        $progress = $this->runSearch($user->id);

        // Търсенето на човек взима само бизнеси със сайт (Лозата, имейл от сайта); нищо без сайт не отива в обажданията.
        $this->assertSame(0, OutreachCall::count());
        $this->assertSame(1, $progress['emails']);
        $this->assertSame('info@lozata.bg', OutreachProspect::sole()->email);
    }

    public function test_the_mode_is_a_setting_with_an_env_default(): void
    {
        config(['creatium.outreach.autopilot.no_site_mode' => false]);
        $this->assertFalse(Autopilot::noSiteMode());

        Autopilot::saveSettings(['no_site_mode' => true]);
        $this->assertTrue(Autopilot::noSiteMode());

        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['profile' => 'sales']);
        $user->roles()->attach(Role::where('slug', 'project-manager')->value('id'));
        $this->actingAs($user)->get('/admin/outreach-autopilot')->assertOk()->assertSee('Режим без сайт');
        $this->actingAs($user)->put('/admin/outreach-autopilot', ['daily_new' => 30, 'daily_searches' => 6])->assertRedirect();
        $this->assertFalse(Autopilot::noSiteMode());
    }

    public function test_the_autopilot_rotates_through_all_bulgarian_cities_in_the_mode(): void
    {
        config(['creatium.outreach.autopilot.no_site_mode' => true]);
        $autopilot = app(Autopilot::class);
        $cities = [];
        for ($i = 0; $i < 12; $i++) {
            $next = $autopilot->nextSearch(Autopilot::settings());
            $this->assertSame('bg', $next['country']);
            $cities[] = $next['city'];
            OutreachSearch::create($next + ['language' => 'bg', 'status' => 'done']);
            $this->travel(1)->minutes();
        }

        // Първо всеки град по веднъж (в реда на списъка), не всички видове на София подред.
        $this->assertSame(12, count(array_unique($cities)));
        $this->assertSame(array_slice(array_keys(BusinessSearch::CITIES), 0, 12), $cities);
        $this->assertContains('Казанлък', array_keys(Markets::cities('bg')));
    }

    public function test_the_city_list_covers_the_whole_country(): void
    {
        $cities = BusinessSearch::CITIES;
        $this->assertGreaterThanOrEqual(55, count($cities));
        $this->assertSame($cities, Markets::cities('bg'));
        foreach (['Видин', 'Ямбол', 'Смолян', 'Кюстендил', 'Казанлък', 'Банско', 'Балчик', 'Козлодуй', 'Гоце Делчев', 'Харманли'] as $name) {
            $this->assertArrayHasKey($name, $cities);
        }
        foreach ($cities as $name => [$lat, $lng, $km]) {
            $this->assertMatchesRegularExpression('/^[\p{Cyrillic} ]+$/u', $name);
            $this->assertTrue($lat >= 41.2 && $lat <= 44.3, "$name lat");
            $this->assertTrue($lng >= 22.3 && $lng <= 28.7, "$name lng");
            $this->assertTrue($km >= 4 && $km <= 12, "$name radius");
        }
    }

    public function test_the_queue_puts_the_best_no_site_call_first(): void
    {
        OutreachCall::create(['external_id' => 'a', 'name' => 'Стационарен', 'phone' => '02 123 4567', 'industry' => 'agency', 'city' => 'Видин', 'country' => 'bg', 'no_site' => true]);
        OutreachCall::create(['external_id' => 'b', 'name' => 'Мобилен ресторант', 'phone' => '0888 123 456', 'industry' => 'restaurant', 'city' => 'Видин', 'country' => 'bg', 'no_site' => true]);
        OutreachCall::create(['external_id' => 'c', 'name' => 'Мобилен друг', 'phone' => '0877 123 456', 'industry' => 'plumber', 'city' => 'Видин', 'country' => 'bg', 'no_site' => true]);

        $this->assertSame(['Мобилен ресторант', 'Мобилен друг', 'Стационарен'], OutreachCall::queue()->pluck('name')->all());
        $this->assertSame(75, OutreachCall::where('name', 'Мобилен ресторант')->value('score'));
    }

    public function test_the_no_site_script_is_clean_uses_the_package_price_and_the_industry_demo(): void
    {
        $scripts = SalesScripts::noSite();
        $texts = array_merge($scripts['say'], array_column($scripts['objections'], 'label'), array_column($scripts['objections'], 'answer'));
        foreach ($texts as $text) {
            $this->assertSame([], SalesScripts::violations($text), $text);
        }
        $this->assertSame(
            ['Нямам нужда, клиентите ме знаят', 'Имам Facebook', 'Скъпо е', 'Нямам време', 'Ще помисля'],
            array_column($scripts['objections'], 'label'),
        );
        $this->assertStringContainsString('{demo_link}', $scripts['say']['closing']);
        $this->assertStringNotContainsString('€200', $scripts['say']['closing'], 'the price comes from the plans, not from the text');

        $this->assertSame(200, (int) config('creatium.plans.g_items.0.monthly'));
        $restaurant = new OutreachCall(['industry' => 'restaurant', 'no_site' => true]);
        $filled = SalesScripts::filledNoSite(User::factory()->make(['name' => 'Владимир Петров']), $restaurant);
        $this->assertStringContainsString('€200', $filled['closing']);
        $this->assertStringContainsString(route('demo.show', 'restorant'), $filled['closing']);
        $this->assertStringContainsString('Viber', $filled['closing']);
        $this->assertStringContainsString('Владимир', $filled['opening']);
        $this->assertStringContainsString('трима души', $filled['opening']);
        $this->assertStringContainsString('€200', collect($filled['objections'])->firstWhere('label', 'Скъпо е')['answer']);
        $this->assertDoesNotMatchRegularExpression('/\{(sender|link|demo_link|price)\}/', json_encode($filled, JSON_UNESCAPED_UNICODE));

        $other = SalesScripts::filledNoSite(null, new OutreachCall(['industry' => 'plumber']));
        $this->assertStringContainsString(route('portfolio'), $other['closing']);
    }

    public function test_the_no_site_script_is_edited_with_the_others_and_shown_on_a_no_site_call(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => 'Владимир Петров', 'profile' => 'sales']);
        $user->roles()->attach(Role::where('slug', 'project-manager')->value('id'));

        $this->actingAs($user)->get('/admin/scenarii')->assertOk()->assertSee('Бизнес без сайт')->assertSee('Нямам нужда, клиентите ме знаят');

        $say = SalesScripts::DEFAULT_SAY;
        $this->actingAs($user)->put('/admin/scenarii', ['say' => $say, 'no_site' => ['say' => ['opening' => 'Добър ден, {sender} от Creatium Lab.', 'discovery' => '', 'closing' => ''], 'objections' => []]])->assertSessionDoesntHaveErrors();
        SalesScripts::forget();
        $this->assertSame('Добър ден, {sender} от Creatium Lab.', SalesScripts::noSite()['say']['opening']);
        $this->assertSame(SalesScripts::DEFAULT_NO_SITE_SAY['closing'], SalesScripts::noSite()['say']['closing']);

        // Тире или двоеточие не минават.
        $this->actingAs($user)->put('/admin/scenarii', ['say' => $say, 'no_site' => ['say' => ['opening' => 'Здравейте: ние – Creatium']]])->assertSessionHasErrors('no_site.say.opening');

        // Записът на основния сценарий не губи този за „без сайт“.
        $this->actingAs($user)->put('/admin/scenarii', ['say' => $say])->assertSessionDoesntHaveErrors();
        SalesScripts::forget();
        $this->assertSame('Добър ден, {sender} от Creatium Lab.', SalesScripts::noSite()['say']['opening']);

        $call = OutreachCall::create(['external_id' => 'x', 'name' => 'Салон Роза', 'phone' => '0888 123 456', 'industry' => 'hairdresser', 'city' => 'Казанлък', 'country' => 'bg', 'no_site' => true]);
        $this->actingAs($user)->get('/admin/outreach-calls/next?call=' . $call->id)->assertOk()->assertSee('Сценарий за бизнес без сайт')->assertSee('Добър ден, Владимир');
        $plain = OutreachCall::create(['external_id' => 'y', 'name' => 'Друг', 'phone' => '0888 123 457', 'country' => 'bg']);
        $this->actingAs($user)->get('/admin/outreach-calls/next?call=' . $plain->id)->assertOk()->assertDontSee('Сценарий за бизнес без сайт');
    }

    public function test_today_counts_new_no_site_calls_per_city_and_the_list_filters(): void
    {
        foreach ([['Видин', 3], ['Казанлък', 2], ['Банско', 1]] as [$city, $n]) {
            for ($i = 0; $i < $n; $i++) {
                OutreachCall::create(['external_id' => "$city-$i", 'name' => "$city $i", 'phone' => '0888 100 20' . $i, 'city' => $city, 'country' => 'bg', 'no_site' => true]);
            }
        }
        OutreachCall::create(['external_id' => 'done', 'name' => 'Звъннат', 'phone' => '0888 999 999', 'city' => 'Видин', 'country' => 'bg', 'no_site' => true, 'status' => 'no_answer']);
        OutreachCall::create(['external_id' => 'harvey', 'name' => 'От Harvey', 'phone' => '0888 888 888', 'city' => 'Варна', 'country' => 'bg']);

        $block = (new TodayBlocks)->make(['sales-no-site'])['sales-no-site'];
        $this->assertSame('Нови без сайт', $block['title']);
        $this->assertSame(6, $block['count']);
        $this->assertSame(['Видин', 'Казанлък', 'Банско'], array_column($block['rows'], 'title'));
        $this->assertSame(['3 нови без сайт', '2 нови без сайт', '1 нови без сайт'], array_column($block['rows'], 'sub'));
        $this->assertStringContainsString('no_site=1', $block['rows'][0]['actions'][0][1]);
        $this->assertStringContainsString('city=', $block['rows'][0]['actions'][0][1]);

        foreach (['sales', 'all'] as $profile) {
            $sections = collect(Profiles::todaySections($profile))->flatten()->all();
            $this->assertContains('sales-no-site', $sections);
        }
        $this->assertNotContains('sales-no-site', Profiles::todaySections('dev')['']);

        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['profile' => 'sales']);
        $user->roles()->attach(Role::where('slug', 'project-manager')->value('id'));
        $this->actingAs($user)->get('/admin/dnes')->assertOk()->assertSee('Нови без сайт');
        $this->actingAs($user)->get('/admin/outreach-calls?no_site=1&city=Видин')->assertOk()->assertSee('Видин 0')->assertDontSee('От Harvey')->assertDontSee('Казанлък 0');
    }
}
