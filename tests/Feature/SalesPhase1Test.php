<?php

namespace Tests\Feature;

use App\Models\ClientOffer;
use App\Models\LinkedinProspect;
use App\Models\OutreachBusiness;
use App\Models\OutreachCall;
use App\Models\OutreachCallLog;
use App\Models\OutreachProspect;
use App\Models\OutreachSearch;
use App\Models\OutreachSuppression;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\Admin\CallAnalytics;
use App\Support\Admin\ScriptOpeners;
use App\Support\Outreach\BusinessEnrichment;
use App\Support\Outreach\CallBrief;
use App\Support\Outreach\CallOutcomes;
use App\Support\Outreach\CommercialScore;
use App\Support\Outreach\MessageTemplates;
use App\Support\Outreach\ProspectFinder;
use App\Support\SiteCheck\HostResolver;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Фаза 1 на подобрението на продажбите (21.12.2026): данни от картата, търговски приоритет, екран за обаждане, сценарии, резултати, анализ. */
class SalesPhase1Test extends TestCase
{
    use RefreshDatabase;

    private function person(): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => 'Борислав Костадинов', 'profile' => 'sales']);
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));

        return $user;
    }

    private function biz(array $values = []): OutreachCall
    {
        $call = new OutreachCall($values + ['name' => 'Мебели Ради', 'phone' => '0888 111 222', 'industry' => 'furniture', 'city' => 'Пловдив', 'status' => 'new']);
        $call->forceFill(['external_id' => $values['external_id'] ?? 'x:' . uniqid()])->save();

        return $call->fresh();
    }

    // ------------------------------------------------------------------ 1. данни от картата

    public function test_enrichment_keeps_zero_different_from_missing(): void
    {
        $this->assertSame(['rating' => 4.7, 'reviews_count' => 34, 'maps_category' => 'Мебелен магазин'], array_intersect_key(
            BusinessEnrichment::fromPlace(['rating' => 4.7, 'ratingCount' => 34, 'category' => 'Мебелен магазин']),
            array_flip(['rating', 'reviews_count', 'maps_category'])
        ));

        $zero = BusinessEnrichment::fromPlace(['rating' => 0, 'ratingCount' => 0]);
        $this->assertSame(0.0, $zero['rating']);
        $this->assertSame(0, $zero['reviews_count']);

        $none = BusinessEnrichment::fromPlace(['title' => 'Само име']);
        $this->assertSame([], $none, 'нищо намерено значи нищо записано, не нули');

        $this->assertNull(BusinessEnrichment::rating('няма'));
        $this->assertNull(BusinessEnrichment::rating(9));
        $this->assertSame(4.5, BusinessEnrichment::rating('4,5'));
        $this->assertSame(1234, BusinessEnrichment::count('1 234'));
        $this->assertNull(BusinessEnrichment::count(-3));
        $this->assertNull(BusinessEnrichment::count('много'));

        $this->assertSame('https://www.google.com/maps?cid=12345678901234', BusinessEnrichment::fromPlace(['cid' => '12345678901234'])['maps_url']);
        $this->assertSame('https://www.google.com/maps/place/?q=place_id:ChIJabcdefghijkl', BusinessEnrichment::fromPlace(['placeId' => 'ChIJabcdefghijkl'])['maps_url']);
        $this->assertArrayNotHasKey('maps_url', BusinessEnrichment::fromPlace(['cid' => '<script>']));
        $this->assertSame('Пн 09:00 до 18:00; Вт 09:00 до 18:00', BusinessEnrichment::fromPlace(['openingHours' => ['Пн' => '09:00 до 18:00', 'Вт' => '09:00 до 18:00']])['opening_hours']);
        $this->assertSame('Mo-Fr 09:00-18:00', BusinessEnrichment::fromOsmTags(['opening_hours' => 'Mo-Fr 09:00-18:00'])['opening_hours']);
    }

    public function test_a_search_stores_the_data_that_already_came_with_the_response_and_never_the_raw_response(): void
    {
        config(['creatium.outreach.autopilot.no_site_mode' => true, 'services.serper.key' => 'test-key']);
        $this->app->instance(HostResolver::class, new class extends HostResolver
        {
            public function publicIp(string $host): ?string
            {
                return '93.184.216.34';
            }
        });
        Http::fake(['google.serper.dev/*' => Http::response(['places' => [
            ['title' => 'Мебели Ради', 'cid' => '111222333444', 'rating' => 4.7, 'ratingCount' => 34, 'category' => 'Мебелен магазин', 'phoneNumber' => '0888 111 222', 'address' => 'ул. Тайна 1', 'secretField' => 'не се пази'],
            ['title' => 'Нов бизнес', 'cid' => '555666777888', 'rating' => 0, 'ratingCount' => 0, 'phoneNumber' => '0899 222 333'],
            ['title' => 'Без данни', 'cid' => '999000111222', 'phoneNumber' => '0877 333 444'],
        ]])]);

        $search = OutreachSearch::create(['user_id' => null, 'city' => 'Казанлък', 'category' => 'hairdresser', 'country' => 'bg', 'language' => 'bg', 'status' => 'queued']);
        $finder = app(ProspectFinder::class);
        for ($i = 0; $i < 5 && $search->fresh()->status !== 'done'; $i++) {
            $finder->work($search, 5);
        }

        $rich = OutreachCall::where('name', 'Мебели Ради')->first();
        $this->assertSame([4.7, 34, 'Мебелен магазин', 'https://www.google.com/maps?cid=111222333444'], [$rich->rating, $rich->reviews_count, $rich->maps_category, $rich->maps_url]);
        $this->assertNotNull($rich->enriched_at);

        $zero = OutreachCall::where('name', 'Нов бизнес')->first();
        $this->assertSame([0.0, 0], [$zero->rating, $zero->reviews_count], '0 отзива е известен факт');

        $empty = OutreachCall::where('name', 'Без данни')->first();
        $this->assertNull($empty->rating);
        $this->assertNull($empty->reviews_count);
        $this->assertSame('https://www.google.com/maps?cid=999000111222', $empty->maps_url);

        // Само една заявка към доставчика на страница, без допълнителни платени заявки, и без целия отговор в базата.
        Http::assertSentCount(1);
        $this->assertStringNotContainsString('не се пази', json_encode(OutreachBusiness::all()->toArray(), JSON_UNESCAPED_UNICODE) . json_encode(OutreachCall::all()->toArray(), JSON_UNESCAPED_UNICODE));
        $this->assertSame(0.0, OutreachBusiness::where('name', 'Нов бизнес')->value('rating'));
        $this->assertSame(3, OutreachBusiness::count(), 'дедупликацията по external_id остава');
    }

    public function test_an_older_call_gets_the_data_when_the_business_is_found_again_but_nothing_else_changes(): void
    {
        $call = $this->biz(['external_id' => 'g:777', 'status' => 'interested', 'note' => 'пазя я']);
        $business = OutreachBusiness::create(['external_id' => 'g:777', 'name' => 'Мебели Ради', 'phone' => '0888 111 222', 'rating' => 4.5, 'reviews_count' => 12, 'enriched_at' => now(), 'category' => 'hairdresser', 'country' => 'bg']);
        $finder = app(ProspectFinder::class);
        $method = new \ReflectionMethod($finder, 'addCall');
        $method->setAccessible(true);

        $this->assertFalse($method->invoke($finder, $business, true), 'не се прави втори запис');
        $call = $call->fresh();
        $this->assertSame([4.5, 12], [$call->rating, $call->reviews_count]);
        $this->assertSame(['interested', 'пазя я'], [$call->status, $call->note]);
    }

    // ------------------------------------------------------------------ 2. търговски приоритет

    public function test_the_maximum_is_100_and_only_verified_signals_earn_points(): void
    {
        $this->assertSame(100, array_sum(config('creatium.outreach.commercial.weights')));

        // Само автоматичните сигнали: сайт 15, отзиви 10 и още 5, оценка 5, бранш 15 = 50.
        $call = $this->biz(['no_site' => true, 'reviews_count' => 60, 'rating' => 4.6, 'industry' => 'roofer']);
        $score = CommercialScore::for($call);
        $this->assertSame(50, $score['earned']);
        $this->assertSame(100, $score['max']);
        $this->assertSame(['Активна социална мрежа', 'Скорошни отзиви', 'Платена реклама', 'Разширяване на бизнеса'], array_slice($score['missing'], 0, 4));

        // Ръчен сигнал без източник и дата не носи точки.
        $call->commercial_signals = ['paid_ads' => ['verified' => true]];
        $this->assertSame(50, CommercialScore::for($call)['earned']);

        // С източник и дата носи.
        CommercialScore::confirm($call, 'paid_ads', true, 'Библиотеката с реклами на Meta', now()->subDay()->toDateString(), null);
        $this->assertSame(65, CommercialScore::for($call->fresh())['earned']);
        $this->assertSame(65, $call->fresh()->commercial_score);
        $row = collect(CommercialScore::for($call->fresh())['rows'])->firstWhere('key', 'paid_ads');
        $this->assertStringContainsString('Библиотеката с реклами на Meta', $row['evidence']);

        // Бъдеща дата или липсващ източник се отказват.
        $this->expectException(\InvalidArgumentException::class);
        CommercialScore::confirm($call, 'expansion', true, 'слух', now()->addDay()->toDateString(), null);
    }

    public function test_unknown_is_not_the_same_as_not_met_and_a_low_score_discards_nobody(): void
    {
        $unknown = CommercialScore::for($this->biz(['industry' => 'cafe']));
        $row = fn ($score, $key) => collect($score['rows'])->firstWhere('key', $key);
        $this->assertSame('unknown', $row($unknown, 'reviews_20')['state']);
        $this->assertSame('unknown', $row($unknown, 'rating')['state']);
        $this->assertSame('unknown', $row($unknown, 'no_website')['state'], 'стар ред без проверка не е „има сайт“');

        $zero = CommercialScore::for($this->biz(['reviews_count' => 0, 'rating' => 0.0, 'industry' => 'cafe']));
        $this->assertSame('not_met', $row($zero, 'reviews_20')['state'], '0 отзива е известен факт');
        $this->assertSame('not_met', $row($zero, 'rating')['state']);

        $edge = CommercialScore::for($this->biz(['rating' => 4.3, 'reviews_count' => 19]));
        $this->assertSame(0, $row($edge, 'rating')['earned'], 'над 4,3 е строго');
        $this->assertSame(0, $row($edge, 'reviews_20')['earned']);
        $this->assertSame(10, $row(CommercialScore::for($this->biz(['reviews_count' => 20])), 'reviews_20')['earned']);

        // Нисък приоритет не маха бизнеса от опашката.
        $low = $this->biz(['industry' => 'cafe']);
        $this->assertTrue(OutreachCall::queue()->whereKey($low->id)->exists());
    }

    public function test_the_high_value_list_is_configurable_and_does_not_double_count_the_queue_score(): void
    {
        $call = $this->biz(['industry' => 'cafe', 'maps_category' => 'Фитнес зала']);
        $this->assertSame(0, collect(CommercialScore::for($call)['rows'])->firstWhere('key', 'high_value')['earned']);

        config(['creatium.outreach.commercial.high_value_industries' => ['фитнес']]);
        $this->assertSame(15, collect(CommercialScore::for($call)['rows'])->firstWhere('key', 'high_value')['earned']);

        // score на опашката (мобилен номер и пасване на бранша) е отделна колона и не се променя от търговския приоритет.
        $mobile = $this->biz(['no_site' => true, 'phone' => '0888 123 456', 'industry' => 'roofer']);
        $queue = $mobile->score;
        $mobile->update(['reviews_count' => 100, 'rating' => 5.0]);
        $this->assertSame($queue, $mobile->fresh()->score);
        $this->assertGreaterThan(0, $mobile->fresh()->commercial_score);
    }

    public function test_a_signal_can_only_be_confirmed_by_the_team_with_a_source_and_a_date(): void
    {
        $call = $this->biz();
        $url = route('admin.outreach.calls.signal', $call);

        $this->post($url, ['signal' => 'paid_ads', 'verified' => 1])->assertRedirect(route('login'));

        $user = $this->person();
        $this->actingAs($user)->from('/x')->post($url, ['signal' => 'paid_ads', 'verified' => 1])->assertSessionHasErrors(['source', 'date']);
        $this->actingAs($user)->post($url, ['signal' => 'no_website', 'verified' => 1, 'source' => 'x', 'date' => now()->toDateString()])->assertSessionHasErrors('signal');
        $this->actingAs($user)->post($url, ['signal' => 'paid_ads', 'verified' => 1, 'source' => 'x', 'date' => now()->addDay()->toDateString()])->assertSessionHasErrors('date');

        $this->actingAs($user)->post($url, ['signal' => 'paid_ads', 'verified' => 1, 'source' => 'Facebook Ads Library', 'date' => now()->toDateString()])->assertSessionHas('success');
        $this->assertSame('Facebook Ads Library', $call->fresh()->commercial_signals['paid_ads']['source']);
        $this->assertSame($user->id, $call->fresh()->commercial_signals['paid_ads']['by']);

        $this->actingAs($user)->post($url, ['signal' => 'paid_ads', 'verified' => 0])->assertSessionHas('success');
        $this->assertNull($call->fresh()->commercial_signals);
    }

    // ------------------------------------------------------------------ 3. екран „Следващо обаждане“

    public function test_the_next_call_screen_shows_the_brief_with_missing_data_marked(): void
    {
        $call = $this->biz(['no_site' => true, 'rating' => 4.8, 'reviews_count' => 41, 'maps_category' => 'Мебелен магазин', 'maps_url' => 'https://www.google.com/maps?cid=111222333444', 'opening_hours' => 'Пн 09:00 до 18:00']);
        $html = $this->actingAs($this->person())->get(route('admin.outreach.calls.next', ['call' => $call->id]))->assertOk()->getContent();

        foreach (['Мебели Ради', 'Пловдив', '4,8 от 5', '41 отзива', 'Няма собствен сайт', 'Начало на разговора', 'Първи въпрос', 'Предложена услуга', 'Предишни контакти', 'Липсва информация', 'Не е вероятност за покупка'] as $text) {
            $this->assertStringContainsString($text, $html, $text);
        }
        $this->assertStringContainsString('data-call-brief', $html);
        $this->assertStringContainsString('Още няма контакти с този бизнес.', $html);
        $this->assertStringContainsString('Видях, че във вашия профил в Google хората са ви оценили с 4,8 от 41 отзива.', $html);
        $this->assertStringContainsString('grid-cols-2', $html, 'компактна мрежа за телефон');
        $this->assertStringContainsString('name="outcome"', $html);

        $bare = $this->biz(['external_id' => 'x:bare', 'name' => 'Празен', 'industry' => null, 'city' => null]);
        $brief = CallBrief::for($bare);
        $this->assertSame('няма оценка в картата', $brief['rating_text']);
        $this->assertSame('няма данни за отзиви', $brief['reviews_text']);
        $this->assertFalse($brief['website']['known']);
        $this->assertStringNotContainsString('оценили', $brief['opener']['text'], 'без данни няма и твърдение за оценка');
        $this->actingAs($this->person())->get(route('admin.outreach.calls.next', ['call' => $bare->id]))->assertOk()->assertSee('няма данни');
    }

    public function test_the_brief_shows_previous_contacts_and_warns_about_an_opt_out(): void
    {
        $user = $this->person();
        $call = $this->biz();
        CallOutcomes::record($call, 'no_answer', $user, 'Не вдигна сутринта');
        $prospect = OutreachProspect::create(['email' => 'ivan@radi-mebeli.bg', 'company' => 'Мебели Ради', 'phone' => '0888 111 222', 'status' => 'unsubscribed', 'email_status' => 'verified']);
        OutreachSuppression::add('ivan@radi-mebeli.bg', 'unsubscribe');

        $html = $this->actingAs($user)->get(route('admin.outreach.calls.next', ['call' => $call->id]))->assertOk()->getContent();
        $this->assertStringContainsString('Не вдигна', $html);
        $this->assertStringContainsString('Не вдигна сутринта', $html);
        $this->assertStringContainsString('Бизнесът се е отписал от писмата ни.', $html);
        $this->assertStringContainsString('Вече е в Писма до бизнеси', $html);
    }

    // ------------------------------------------------------------------ 4. сценарии

    public function test_there_is_an_opener_for_each_industry_and_every_text_follows_the_rules(): void
    {
        $samples = [
            'furniture' => 'Мебели по поръчка', 'construction' => 'Строителна фирма', 'roofing' => 'Ремонт на покриви', 'windows_doors' => 'Дограма и врати',
            'landscaping' => 'Озеленяване', 'guest_houses' => 'Къща за гости', 'car_detailing' => 'Детейлинг студио', 'interior_design' => 'Интериорен дизайн',
            'wedding' => 'Сватбени услуги', 'photography' => 'Фотограф',
        ];
        $this->assertSame(array_keys($samples), array_keys(config('outreach_openers.industries')));

        foreach ($samples as $key => $category) {
            $call = $this->biz(['external_id' => "x:$key", 'industry' => null, 'maps_category' => $category, 'rating' => 4.9, 'reviews_count' => 12]);
            $opener = ScriptOpeners::for($call);
            $this->assertSame($key, $opener['key'], $category);
            $this->assertNotEmpty($opener['question']);
            $this->assertStringContainsString('Имате ли минута', $opener['text']);
            $this->assertStringStartsWith('Здравейте, казвам се', $opener['text'], 'първо представяне, после разрешение, после въпрос');
            $this->assertLessThan(mb_strpos($opener['text'], 'Имате ли минута'), mb_strpos($opener['text'], 'Здравейте'));
            $this->assertLessThan(mb_strpos($opener['text'], $opener['question']), mb_strpos($opener['text'], 'Имате ли минута'));
        }

        $config = config('outreach_openers');
        $texts = [$config['intro'], $config['permission'], $config['context'], $config['generic']['question'], $config['generic']['service']];
        foreach ($config['industries'] as $key => $spec) {
            array_push($texts, $spec['question'], $spec['service']);
        }
        foreach ($texts as $text) {
            $this->assertSame([], ScriptOpeners::violations($text), $text);
            $this->assertStringNotContainsString('сайтът ви', mb_strtolower($text));
        }
    }

    public function test_the_opener_only_uses_data_it_has_and_falls_back_to_a_generic_start(): void
    {
        $user = $this->person();
        $none = $this->biz(['external_id' => 'x:n', 'industry' => 'cafe', 'maps_category' => null]);
        $opener = ScriptOpeners::for($none, $user);
        $this->assertSame('generic', $opener['key']);
        $this->assertNull($opener['context']);
        $this->assertStringContainsString('Борислав', $opener['intro']);

        // Нула отзива не става „оценили са ви с 0“.
        $zero = $this->biz(['external_id' => 'x:z', 'rating' => 0.0, 'reviews_count' => 0]);
        $this->assertNull(ScriptOpeners::for($zero)['context']);
        // Оценка без брой отзиви също не се споменава.
        $half = $this->biz(['external_id' => 'x:h', 'rating' => 4.4]);
        $this->assertNull(ScriptOpeners::for($half)['context']);

        $this->assertSame('Тук е Ради', ScriptOpeners::render('Тук [[{missing}]] е {name}', ['name' => 'Ради']));
        $this->assertSame('Здравей Иван.', ScriptOpeners::render('Здравей {name}.[[ Оценка {rating}.]]', ['name' => 'Иван', 'rating' => null]));
        $this->assertNotSame([], ScriptOpeners::violations('Губите клиенти заради сайта си'));
        $this->assertNotSame([], ScriptOpeners::violations('Ще получите първа позиция'));
    }

    // ------------------------------------------------------------------ 5. резултати от обаждания

    public function test_every_outcome_is_recorded_with_its_kind_and_a_legacy_status(): void
    {
        $user = $this->person();
        $this->assertCount(15, CallOutcomes::OUTCOMES);
        $expected = [
            'no_answer' => ['result', 'no_answer'], 'wrong_number' => ['result', 'wrong_number'], 'do_not_contact' => ['result', 'do_not_contact'],
            'has_website' => ['objection', 'not_interested'], 'facebook_enough' => ['objection', 'not_interested'], 'no_budget' => ['objection', 'later'],
            'fully_booked' => ['objection', 'later'], 'not_interested' => ['objection', 'not_interested'],
            'demo_requested' => ['stage', 'interested'], 'demo_sent' => ['stage', 'interested'], 'pricing_requested' => ['stage', 'interested'],
            'interested' => ['stage', 'interested'], 'meeting_scheduled' => ['stage', 'interested'], 'offer_requested' => ['stage', 'interested'], 'won' => ['stage', 'client'],
        ];
        $this->assertSame(array_keys($expected), array_values(array_intersect(array_keys($expected), array_keys(CallOutcomes::OUTCOMES))));

        foreach ($expected as $outcome => [$kind, $status]) {
            $call = $this->biz(['external_id' => "x:$outcome", 'phone' => '0888 ' . random_int(100000, 999999)]);
            $this->actingAs($user)->patch(route('admin.outreach.calls.update', $call), ['outcome' => $outcome, 'note' => 'бележка ' . $outcome, 'callback_on' => now('Europe/Sofia')->addDays(3)->toDateString()])->assertSessionHasNoErrors();
            $call = $call->fresh();
            $this->assertSame($status, $call->status, $outcome);
            $this->assertSame($outcome, $call->last_outcome);
            $log = $call->logs()->first();
            $this->assertSame([$outcome, $kind, 'бележка ' . $outcome, $user->id, false], [$log->outcome, $log->kind, $log->note, $log->user_id, $log->legacy]);
            if ($outcome === 'do_not_contact') {
                $this->assertNull($call->callback_on, 'на „не звънете“ няма следващо обаждане');
                $this->assertNotNull($call->do_not_contact_at);
            } else {
                $this->assertSame(now('Europe/Sofia')->addDays(3)->toDateString(), $call->callback_on->toDateString(), $outcome);
                $this->assertSame($call->callback_on->toDateString(), $log->next_action_on->toDateString());
            }
        }
    }

    public function test_the_old_status_form_still_works_and_history_is_kept(): void
    {
        $user = $this->person();
        $call = $this->biz();
        $this->actingAs($user)->patch(route('admin.outreach.calls.update', $call), ['status' => 'no_answer'])->assertSessionHasNoErrors();
        $this->assertSame(['no_answer', 1], [$call->fresh()->status, $call->fresh()->attempts]);
        $this->assertSame(1, OutreachCallLog::count());

        // Поправка в същия ден не е нов опит и сменя същия ред.
        $this->actingAs($user)->patch(route('admin.outreach.calls.update', $call), ['status' => 'interested'])->assertSessionHasNoErrors();
        $this->assertSame(['interested', 1, 1], [$call->fresh()->status, $call->fresh()->attempts, OutreachCallLog::count()]);
        $this->assertSame('interested', OutreachCallLog::first()->outcome);

        // На друг ден е нов опит и старият ред остава.
        OutreachCallLog::query()->update(['created_at' => now()->subDays(3)]);
        $call->forceFill(['called_at' => now()->subDays(3)])->save();
        $this->actingAs($user)->patch(route('admin.outreach.calls.update', $call), ['outcome' => 'demo_requested'])->assertSessionHasNoErrors();
        $this->assertSame(2, OutreachCallLog::count());
        $this->assertSame(2, $call->fresh()->attempts);
        $this->assertSame(['demo_requested', 'interested'], $call->logs()->pluck('outcome')->all());

        $this->actingAs($user)->patch(route('admin.outreach.calls.update', $call), [])->assertSessionHasErrors();
        $this->actingAs($user)->patch(route('admin.outreach.calls.update', $call), ['outcome' => 'измислен'])->assertSessionHasErrors('outcome');
    }

    public function test_queue_rules_for_the_new_results(): void
    {
        $user = $this->person();
        $wrong = $this->biz(['external_id' => 'x:w', 'phone' => '0888 100 001']);
        $dnc = $this->biz(['external_id' => 'x:d', 'phone' => '0888 100 002']);
        $later = $this->biz(['external_id' => 'x:l', 'phone' => '0888 100 003']);
        $won = $this->biz(['external_id' => 'x:o', 'phone' => '0888 100 004']);
        CallOutcomes::record($wrong, 'wrong_number', $user);
        CallOutcomes::record($dnc, 'do_not_contact', $user);
        CallOutcomes::record($later, 'no_budget', $user, null, now('Europe/Sofia')->addDays(10)->toDateString());
        CallOutcomes::record($won, 'won', $user);

        $this->assertSame([], OutreachCall::queue()->whereIn('id', [$wrong->id, $dnc->id, $won->id, $later->id])->pluck('id')->all(), 'никой от тях не е за днес');
        $this->travel(11)->days();
        $this->assertSame([$later->id], OutreachCall::queue()->whereIn('id', [$wrong->id, $dnc->id, $won->id, $later->id])->pluck('id')->all(), 'само „по-късно“ се връща на датата си');
    }

    public function test_do_not_contact_stops_email_linkedin_and_messages_without_sending_anything(): void
    {
        $user = $this->person();
        $call = $this->biz();
        $prospect = OutreachProspect::create(['email' => 'ivan@radi.bg', 'company' => 'Мебели Ради', 'phone' => '0888 111 222', 'status' => 'new', 'email_status' => 'verified']);
        $linkedin = LinkedinProspect::create(['profile_url' => 'https://www.linkedin.com/in/ivan', 'name' => 'Иван', 'phone' => '0888 111 222', 'status' => 'found', 'added_by' => $user->id]);
        $other = OutreachProspect::create(['email' => 'drug@drug.bg', 'company' => 'Друг', 'phone' => '0899 000 111', 'status' => 'new', 'email_status' => 'verified']);
        \Illuminate\Support\Facades\Mail::fake();

        $this->assertNotSame([], MessageTemplates::forCall($call, $user));
        $this->actingAs($user)->patch(route('admin.outreach.calls.update', $call), ['outcome' => 'do_not_contact', 'note' => 'поиска да не го търсим'])->assertSessionHasNoErrors();

        $this->assertTrue(OutreachSuppression::where('email', 'ivan@radi.bg')->where('reason', 'do_not_contact')->exists());
        $this->assertSame('unsubscribed', $prospect->fresh()->status);
        $this->assertFalse($prospect->fresh()->canBeEmailed());
        $this->assertSame('not_interested', $linkedin->fresh()->status);
        $this->assertSame('new', $other->fresh()->status, 'друг бизнес не се пипа');
        $this->assertFalse(OutreachSuppression::where('email', 'drug@drug.bg')->exists());
        $this->assertSame([], MessageTemplates::forCall($call->fresh(), $user), 'бутоните за Viber и SMS изчезват');
        $this->assertFalse(OutreachCall::queue()->whereKey($call->id)->exists());
        \Illuminate\Support\Facades\Mail::assertNothingSent();
        \Illuminate\Support\Facades\Mail::assertNothingQueued();

        $html = $this->actingAs($user)->get(route('admin.outreach.calls.next', ['call' => $call->id]))->getContent();
        $this->assertStringContainsString('не звъним повече', $html);
    }

    // ------------------------------------------------------------------ 6. анализ

    private function log(OutreachCall $call, string $outcome, string $when = 'now'): void
    {
        OutreachCallLog::create(['outreach_call_id' => $call->id, 'outcome' => $outcome, 'kind' => CallOutcomes::kind($outcome), 'created_at' => $when === 'now' ? now() : now()->modify($when)]);
    }

    public function test_the_analytics_separates_unique_businesses_from_attempts_and_never_divides_by_zero(): void
    {
        config(['creatium.outreach.commercial.small_sample' => 20, 'creatium.outreach.commercial.min_rate_sample' => 3]);
        $empty = CallAnalytics::report();
        $this->assertSame(0, $empty['summary']['contacted']);
        $this->assertNull(CallAnalytics::rate(0, 0));
        $this->assertSame([], $empty['objections']);

        $a = $this->biz(['external_id' => 'x:a', 'phone' => '0888 200 001', 'industry' => 'furniture', 'city' => 'Пловдив']);
        $b = $this->biz(['external_id' => 'x:b', 'phone' => '0888 200 002', 'industry' => 'furniture', 'city' => 'Пловдив']);
        $c = $this->biz(['external_id' => 'x:c', 'phone' => '0888 200 003', 'industry' => 'roofer', 'city' => 'Русе']);
        $d = $this->biz(['external_id' => 'x:d', 'phone' => '0888 200 004', 'industry' => 'roofer', 'city' => 'Русе']);
        // А: три опита, после интерес и демо. Б: не вдигна. В: Facebook му стига. Г: среща и спечелен.
        foreach (['no_answer', 'no_answer', 'demo_requested', 'demo_sent'] as $o) {
            $this->log($a, $o);
        }
        $this->log($b, 'no_answer');
        $this->log($c, 'facebook_enough');
        $this->log($d, 'meeting_scheduled');
        $this->log($d, 'won');
        $this->log($d, 'pricing_requested');

        $m = CallAnalytics::report()['summary'];
        $this->assertSame(4, $m['contacted'], 'четири различни бизнеса');
        $this->assertSame(9, $m['attempts'], 'но девет опита');
        $this->assertSame(3, $m['answered']);
        $this->assertSame(3, $m['meaningful']);
        $this->assertSame(2, $m['interested']);
        $this->assertSame(1, $m['demo_requested']);
        $this->assertSame(1, $m['demo_sent']);
        $this->assertSame(1, $m['meetings']);
        $this->assertSame(1, $m['pricing']);
        $this->assertSame(1, $m['won']);

        $rate = CallAnalytics::rate(2, 4);
        $this->assertSame([50, 2, 4, true, false], [$rate['value'], $rate['num'], $rate['den'], $rate['small'], $rate['insufficient']]);
        $this->assertTrue(CallAnalytics::rate(1, 2)['insufficient']);
        $this->assertNull(CallAnalytics::rate(1, 2)['value'], 'под минималния размер процент не се показва');

        $objections = CallAnalytics::report()['objections'];
        $this->assertSame(['facebook_enough', 1], [$objections[0]['key'], $objections[0]['count']]);

        $byIndustry = collect(CallAnalytics::report()['by_industry'])->keyBy('label');
        $this->assertSame([2, 5, 1], [$byIndustry['Мебели по поръчка']['metrics']['contacted'] ?? $byIndustry['furniture']['metrics']['contacted'], $byIndustry['Мебели по поръчка']['metrics']['attempts'] ?? $byIndustry['furniture']['metrics']['attempts'], $byIndustry['Мебели по поръчка']['metrics']['interested'] ?? $byIndustry['furniture']['metrics']['interested']]);
        $byCity = collect(CallAnalytics::report()['by_city'])->keyBy('label');
        $this->assertSame(2, $byCity['Русе']['metrics']['contacted']);
        $this->assertSame(1, $byCity['Русе']['metrics']['won']);
        $this->assertCount(5, CallAnalytics::report()['by_score']);
    }

    public function test_the_analytics_filters_by_date_industry_city_and_score_range(): void
    {
        $old = $this->biz(['external_id' => 'x:old', 'phone' => '0888 300 001', 'city' => 'Варна', 'industry' => 'dentist']);
        $new = $this->biz(['external_id' => 'x:new', 'phone' => '0888 300 002', 'city' => 'Варна', 'industry' => 'dentist', 'no_site' => true, 'reviews_count' => 80, 'rating' => 4.9]);
        $this->log($old, 'interested', '-40 days');
        $this->log($new, 'interested');

        $this->assertSame(2, CallAnalytics::report()['summary']['contacted']);
        $this->assertSame(1, CallAnalytics::report(CallAnalytics::filters(['from' => now('Europe/Sofia')->subDays(7)->toDateString()]))['summary']['contacted']);
        $this->assertSame(1, CallAnalytics::report(CallAnalytics::filters(['to' => now('Europe/Sofia')->subDays(20)->toDateString()]))['summary']['contacted']);
        $this->assertSame(0, CallAnalytics::report(CallAnalytics::filters(['city' => 'София']))['summary']['contacted']);
        $this->assertSame(2, CallAnalytics::report(CallAnalytics::filters(['industry' => 'dentist', 'city' => 'Варна']))['summary']['contacted']);

        // Приоритет: новият има 50 (сайт 15, отзиви 15, оценка 5, бранш 15), старият 15 (само бранш).
        $this->assertSame([50, 15], [$new->fresh()->commercial_score, $old->fresh()->commercial_score]);
        $count = fn (string $range) => CallAnalytics::report(CallAnalytics::filters(['range' => $range]))['summary']['contacted'];
        $this->assertSame([1, 0, 1, 0, 0], [$count('0-24'), $count('25-49'), $count('50-74'), $count('75-100'), $count('none')]);
        $this->assertSame(['from' => null, 'to' => null, 'industry' => null, 'city' => null, 'range' => null], CallAnalytics::filters(['from' => 'не е дата', 'range' => 'измислен']));
    }

    public function test_offers_sent_come_from_real_online_offers_of_the_lead(): void
    {
        $this->seed(\Database\Seeders\CategorySeeder::class);
        $lead = Project::create(['name' => 'Запитване от обаждане', 'description' => 'x', 'start_date' => now(), 'status' => 'Planning', 'manager' => 'x',
            'category_id' => \App\Models\Category::value('id'), 'source' => 'outreach', 'stage' => 'contacted', 'stage_changed_at' => now()]);
        $call = $this->biz(['project_id' => $lead->id]);
        $other = $this->biz(['external_id' => 'x:o2', 'phone' => '0888 400 002']);
        $this->log($call, 'offer_requested');
        $this->log($other, 'offer_requested');
        ClientOffer::forceCreate(['token' => str_repeat('a', 40), 'project_id' => $lead->id, 'monthly' => 200, 'yearly' => 2000]);

        $m = CallAnalytics::report()['summary'];
        $this->assertSame(2, $m['offers_requested']);
        $this->assertSame(1, $m['offers_sent']);
    }

    public function test_the_results_page_is_for_the_team_and_renders_with_and_without_data(): void
    {
        $this->get(route('admin.outreach.results'))->assertRedirect(route('login'));
        $user = $this->person();

        $this->actingAs($user)->get(route('admin.outreach.results'))->assertOk()->assertSee('Няма записани обаждания');

        $call = $this->biz();
        $this->log($call, 'no_answer');
        $this->log($call, 'facebook_enough');
        $html = $this->actingAs($user)->get(route('admin.outreach.results', ['days' => 30]))->assertOk()->getContent();
        foreach (['Набрани бизнеси', 'Опити за обаждане', 'Facebook му стига', 'По вид бизнес', 'По град', 'По търговски приоритет', 'малка извадка'] as $text) {
            $this->assertStringContainsString($text, $html, $text);
        }
        $this->assertStringContainsString('data-metric="contacted"', $html);
        $this->actingAs($user)->get(route('admin.outreach.results', ['from' => 'глупости', 'range' => 'x']))->assertOk();
        $this->actingAs($user)->get(route('admin.outreach.calls.index'))->assertOk()->assertSee('Резултати');
    }

    // ------------------------------------------------------------------ миграции

    public function test_the_migrations_are_reversible_and_keep_old_data(): void
    {
        $call = $this->biz(['status' => 'interested', 'note' => 'стара бележка', 'called_at' => now()]);

        $logs = require database_path('migrations/2026_12_21_000002_create_outreach_call_logs_table.php');
        $columns = require database_path('migrations/2026_12_21_000001_add_enrichment_and_commercial_score_to_outreach.php');

        $logs->down();
        $this->assertFalse(Schema::hasTable('outreach_call_logs'));
        $columns->down();
        foreach (['rating', 'reviews_count', 'maps_category', 'opening_hours', 'maps_url', 'enriched_at'] as $column) {
            $this->assertFalse(Schema::hasColumn('outreach_calls', $column), $column);
            $this->assertFalse(Schema::hasColumn('outreach_businesses', $column), $column);
        }
        $this->assertFalse(Schema::hasColumn('outreach_calls', 'commercial_score'));
        $this->assertSame('стара бележка', \DB::table('outreach_calls')->where('id', $call->id)->value('note'));

        $columns->up();
        $logs->up();
        $this->assertTrue(Schema::hasTable('outreach_call_logs'));
        $this->assertSame(1, OutreachCallLog::where('legacy', true)->where('outcome', 'interested')->where('outreach_call_id', $call->id)->count(), 'готовото обаждане получава един ред в историята');
        $this->assertNull($call->fresh()->rating, 'новите полета са празни, не нули');
        $this->assertSame('interested', $call->fresh()->status);
    }
}
