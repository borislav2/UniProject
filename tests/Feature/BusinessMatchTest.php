<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\LinkedinProspect;
use App\Models\OutreachBusiness;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\OutreachSearch;
use App\Models\OutreachSetting;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\Admin\BusinessKeys;
use App\Support\Admin\BusinessMatch;
use App\Support\Outreach\Autopilot;
use App\Support\Outreach\EmailVerifier;
use App\Support\SiteCheck\HostResolver;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** „Един бизнес, едно място“: същият бизнес по домейн и телефон в писмата, обажданията, LinkedIn и запитванията. */
class BusinessMatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00', 'Europe/Sofia'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(string $name = 'Владимир Петров'): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => $name]);
        $user->roles()->attach(Role::where('slug', 'project-manager')->value('id'));

        return $user;
    }

    private function makeCall(array $values = []): OutreachCall
    {
        static $n = 0;
        $n++;

        return OutreachCall::create($values + ['external_id' => "osm:node/{$n}", 'name' => "Салон {$n}", 'phone' => '0888 12 34 56', 'status' => 'new', 'country' => 'bg', 'city' => 'София']);
    }

    private function project(array $values = []): Project
    {
        $category = Category::first() ?? Category::create(['name' => 'Ново запитване', 'description' => 'x']);

        return Project::create($values + ['name' => 'Запитване от Мария Петрова', 'description' => 'd', 'start_date' => now()->toDateString(), 'status' => 'Planning', 'manager' => 'Екип', 'category_id' => $category->id, 'source' => 'website', 'stage' => 'new']);
    }

    private function linkedin(array $values = []): LinkedinProspect
    {
        static $n = 0;
        $n++;

        return LinkedinProspect::create($values + ['profile_url' => "https://www.linkedin.com/in/person-{$n}", 'kind' => 'person', 'name' => "Човек {$n}", 'status' => 'found']);
    }

    private function prospect(array $values = []): OutreachProspect
    {
        static $n = 0;
        $n++;

        return OutreachProspect::create($values + ['email' => "info{$n}@firm{$n}.test", 'company' => "Firm {$n}", 'status' => 'new', 'email_status' => 'published', 'country' => 'bg']);
    }

    public function test_domains_and_phones_are_normalised(): void
    {
        foreach (['https://www.Salon-Iris.bg/contacts?x=1', 'salon-iris.bg', 'http://salon-iris.bg/', 'WWW.SALON-IRIS.BG'] as $variant) {
            $this->assertSame('salon-iris.bg', BusinessKeys::domain($variant), $variant);
        }
        $this->assertSame('salon-iris.bg', BusinessKeys::emailDomain('Info@Salon-Iris.bg'));
        $this->assertNull(BusinessKeys::emailDomain('someone@gmail.com'), 'a free mailbox says nothing about the business');
        $this->assertNull(BusinessKeys::domain('https://www.google.com/maps/place/x'));
        $this->assertSame('facebook.com/irissalon', BusinessKeys::domain('https://www.facebook.com/IrisSalon/'));
        $this->assertNull(BusinessKeys::domain('https://facebook.com/'));

        foreach (['0888 12 34 56', '+359 888 123 456', '00359888123456', '359-888-123-456', '(0888) 123456'] as $variant) {
            $this->assertSame('359888123456', BusinessKeys::phone($variant), $variant);
        }
        $this->assertSame('441614960000', BusinessKeys::phone('0161 496 0000', 'gb'));
        $this->assertSame('441614960000', BusinessKeys::phone('+44 161 496 0000'));
        $this->assertNull(BusinessKeys::phone('12345'));
        $this->assertSame(['359888123456', '35921234567'], BusinessKeys::phones('0888 123 456; 02 123 4567'));
    }

    public function test_the_same_business_is_found_by_phone_digits_across_the_four_places(): void
    {
        $this->admin();
        $call = $this->makeCall(['phone' => '0888 12 34 56']);
        $project = $this->project(['client_phone' => '+359 888 123 456']);
        $linkedin = $this->linkedin(['phone' => '00359888123456']);
        $prospect = $this->prospect(['phone' => '0888-123-456']);
        $this->makeCall(['phone' => '0899 111 222']);

        $matches = BusinessMatch::for($call);
        $this->assertEqualsCanonicalizing(['project', 'linkedin', 'prospect'], $matches->pluck('type')->all());
        $this->assertSame(['call', 'linkedin', 'prospect'], BusinessMatch::for($project)->pluck('type')->sort()->values()->all());
        $this->assertCount(3, BusinessMatch::for($prospect));
        $this->assertCount(3, BusinessMatch::for($linkedin));
    }

    public function test_the_same_business_is_found_by_domain_variants(): void
    {
        $this->admin();
        $prospect = $this->prospect(['website' => 'https://www.stoyan-auto.bg/', 'email' => 'info@stoyan-auto.bg']);
        $project = $this->project(['website_url' => 'http://stoyan-auto.bg/kontakti']);
        $linkedin = $this->linkedin(['website' => 'STOYAN-AUTO.BG']);
        $byEmail = $this->project(['name' => 'Запитване от Иван', 'client_email' => 'ivan@stoyan-auto.bg']);
        $other = $this->project(['website_url' => 'https://other-auto.bg', 'client_email' => 'x@gmail.com']);
        $this->project(['client_email' => 'y@gmail.com']);

        $found = BusinessMatch::for($prospect);
        $this->assertEqualsCanonicalizing([$project->id, $byEmail->id], $found->where('type', 'project')->pluck('id')->all());
        $this->assertSame([$linkedin->id], $found->where('type', 'linkedin')->pluck('id')->all());
        $this->assertNotContains($other->id, $found->pluck('id')->all());
        $this->assertCount(0, BusinessMatch::for($other), 'a free mailbox and a different site do not match');
    }

    public function test_an_unsaved_input_is_matched_and_the_record_itself_and_its_own_lead_are_left_out(): void
    {
        $this->admin();
        $call = $this->makeCall(['phone' => '0877 000 111']);
        $lead = $this->project(['client_phone' => '0877000111']);
        $call->forceFill(['project_id' => $lead->id])->save();

        // Превърнатото запитване е същият бизнес, не „друго място“.
        $this->assertCount(0, BusinessMatch::for($call));
        $this->assertCount(0, BusinessMatch::for($lead));

        $fresh = BusinessMatch::forInput('https://example-salon.bg', '+359 877 000 111', null, 'bg');
        $this->assertEqualsCanonicalizing(['call', 'project'], $fresh->pluck('type')->all());
        $this->assertCount(0, BusinessMatch::forInput(null, null));
    }

    public function test_keys_follow_updates_and_deletes(): void
    {
        $this->admin();
        $call = $this->makeCall(['phone' => '0888 111 111']);
        $linkedin = $this->linkedin(['phone' => '0888 222 222']);
        $this->assertCount(0, BusinessMatch::for($call));

        $linkedin->update(['phone' => '0888 111 111']);
        $this->assertSame(['linkedin'], BusinessMatch::for($call)->pluck('type')->all());

        $linkedin->update(['note' => 'x']);
        $this->assertSame(1, DB::table('business_keys')->where('owner_type', 'linkedin')->count());

        $linkedin->delete();
        $this->assertCount(0, BusinessMatch::for($call));
        $this->assertSame(0, DB::table('business_keys')->where('owner_type', 'linkedin')->count());

        DB::table('business_keys')->delete();
        BusinessKeys::rebuildAll();
        $this->assertSame(1, DB::table('business_keys')->count(), 'the rebuild restores the index from the tables');
    }

    public function test_lists_are_matched_in_one_batch_without_a_query_per_row(): void
    {
        $this->admin();
        $calls = collect(range(1, 25))->map(fn ($i) => $this->makeCall(['phone' => sprintf('0888 %06d', $i)]));
        foreach (range(1, 25) as $i) {
            $this->project(['client_phone' => sprintf('0888 %06d', $i)]);
        }
        $calls = OutreachCall::get();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $matches = BusinessMatch::forMany($calls);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertCount(25, $matches);
        foreach ($matches as $one) {
            $this->assertCount(1, $one);
        }
        $this->assertLessThanOrEqual(5, $queries, 'one key query plus one load per kind, whatever the number of rows');
    }

    public function test_the_notice_names_the_place_the_person_and_the_day(): void
    {
        $user = $this->admin();
        $helper = $this->admin('Борислав Иванов');
        $call = $this->makeCall(['phone' => '0888 12 34 56', 'status' => 'interested', 'called_at' => Carbon::parse('2026-12-02 11:00', 'Europe/Sofia')]);
        $call->forceFill(['called_by' => $helper->id])->save();
        $other = $this->makeCall(['phone' => '0888 12 34 56', 'name' => 'Салон Двойник']);
        $this->linkedin(['name' => 'Мария', 'phone' => '0888 12 34 56']);

        $line = BusinessMatch::line(BusinessMatch::for($other)->firstWhere('type', 'call'));
        $this->assertSame('Обаждания, Борислав, 02.12', $line);

        $html = $this->actingAs($user)->get('/admin/outreach-calls/next?call=' . $other->id)->assertOk()->getContent();
        $this->assertStringContainsString('Вече е в', $html);
        $this->assertStringContainsString('Обаждания, Борислав, 02.12', $html);
        $this->assertStringContainsString('LinkedIn, ', $html);
        $this->assertStringContainsString('adm-dup talked', $html, 'a call with a result means someone already talked to them');
        $this->assertStringContainsString('/admin/outreach-calls/next?call=' . $call->id, $html);

        $list = $this->actingAs($user)->followingRedirects()->get('/admin/outreach-calls')->getContent();
        $this->assertStringContainsString('Обаждания, Борислав, 02.12', $list);
    }

    public function test_the_notice_shows_on_the_project_the_prospect_and_linkedin_pages(): void
    {
        $user = $this->admin();
        $project = $this->project(['client_phone' => '0899 555 666', 'name' => 'Запитване от Георги']);
        $prospect = $this->prospect(['phone' => '0899 555 666', 'company' => 'Автосервиз Мотор', 'sent_at' => Carbon::parse('2026-12-01 09:00', 'Europe/Sofia'), 'status' => 'sent']);
        $this->linkedin(['phone' => '0899 555 666', 'name' => 'Георги Тест']);

        $this->actingAs($user);
        $this->get('/admin/projects/' . $project->id)->assertOk()->assertSee('Вече е в')->assertSee('Писма до бизнеси, 01.12')->assertSee('LinkedIn,');
        $this->get('/admin/inquiries')->assertOk()->assertSee('Вече е в')->assertSee('Писма до бизнеси, 01.12');
        $this->get('/admin/outreach')->assertOk()->assertSee('Вече е в')->assertSee('Запитвания,');
        $this->get('/admin/outreach/' . $prospect->id)->assertOk()->assertSee('Вече е в');
        $this->get('/admin/linkedin')->assertOk()->assertSee('Вече е в')->assertSee('Писма до бизнеси, 01.12');
        // Формата за добавяне в LinkedIn е попълнена от „За одобрение“: предупреждава, преди да добавим.
        $this->get('/admin/linkedin?phone=' . urlencode('+359 899 555 666'))->assertOk()->assertSee('Запитвания,');
    }

    public function test_adding_to_linkedin_says_where_the_business_already_is(): void
    {
        $user = $this->admin();
        $this->project(['website_url' => 'https://iris-salon.bg', 'name' => 'Запитване от Ирис']);

        $this->actingAs($user)->post('/admin/linkedin', ['profile_url' => 'https://www.linkedin.com/company/iris-salon', 'website' => 'https://www.iris-salon.bg'])
            ->assertRedirect('/admin/linkedin')
            ->assertSessionHas('success', fn ($m) => str_starts_with($m, 'Добавено. Вече е в Запитвания, 05.12'));
    }

    public function test_the_talked_to_rule(): void
    {
        $this->admin();
        $new = BusinessMatch::talkedReason(collect());
        $this->assertNull($new);

        $c = $this->makeCall(['phone' => '0888 400 001']);
        $this->assertNull(BusinessMatch::talkedReason(BusinessMatch::forInput(null, '0888 400 001')), 'a call with no result is not a conversation');
        $c->update(['status' => 'no_answer']);
        $this->assertStringContainsString('Обаждания', BusinessMatch::talkedReason(BusinessMatch::forInput(null, '0888 400 001')));

        $l = $this->linkedin(['phone' => '0888 400 002']);
        $this->assertNull(BusinessMatch::talkedReason(BusinessMatch::forInput(null, '0888 400 002')), 'found only');
        $l->update(['status' => 'invited']);
        $this->assertStringContainsString('LinkedIn', BusinessMatch::talkedReason(BusinessMatch::forInput(null, '0888 400 002')));

        $p = $this->prospect(['phone' => '0888 400 003']);
        $this->assertNull(BusinessMatch::talkedReason(BusinessMatch::forInput(null, '0888 400 003')), 'a draft is not a sent email');
        $p->forceFill(['sent_at' => now(), 'status' => 'sent'])->save();
        $this->assertStringContainsString('Писма до бизнеси', BusinessMatch::talkedReason(BusinessMatch::forInput(null, '0888 400 003')));

        $this->project(['client_phone' => '0888 400 004']);
        $this->assertStringContainsString('Запитвания', BusinessMatch::talkedReason(BusinessMatch::forInput(null, '0888 400 004')));
    }

    private function fakeAutopilot(): void
    {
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
        config(['creatium.outreach.autopilot.enabled' => true, 'services.serper.key' => 'k']);
        OutreachSetting::put('autopilot', ['plan' => ['gb' => ['enabled' => true, 'cities' => ['Manchester'], 'categories' => ['dentist']]]]);
        Http::fake([
            'google.serper.dev/places' => Http::response(['places' => [
                ['title' => 'Acme Dental', 'cid' => '901', 'website' => 'https://acmedental.co.uk', 'phoneNumber' => '0161 496 0000'],
                ['title' => 'Smiles Dental', 'cid' => '902', 'website' => 'https://smiles.co.uk', 'phoneNumber' => '0161 496 0002'],
            ]]),
            'https://acmedental.co.uk/' => Http::response('<html><head><title>Acme</title></head><body><p>hello@acmedental.co.uk</p></body></html>'),
            'https://smiles.co.uk/' => Http::response('<html><head><title>Smiles</title></head><body><p>info@smiles.co.uk</p></body></html>'),
            '*' => Http::response('', 404),
        ]);
    }

    public function test_the_autopilot_skips_a_business_someone_has_already_talked_to_and_logs_why(): void
    {
        $this->admin();
        $this->fakeAutopilot();
        // Владимир вече е говорил с Acme по телефона (запитване с номера им), Smiles са непознати.
        $this->project(['client_phone' => '+44 161 496 0000', 'name' => 'Запитване от Acme']);

        app(Autopilot::class)->tick(force: true);

        $this->assertNull(OutreachProspect::where('email', 'hello@acmedental.co.uk')->first(), 'no draft, no prospect');
        $this->assertNotNull(OutreachProspect::where('email', 'info@smiles.co.uk')->first());
        $acme = OutreachBusiness::where('name', 'Acme Dental')->sole();
        $this->assertNotNull($acme->processed_at);
        $this->assertStringContainsString('вече има контакт', $acme->skip_reason);
        $this->assertStringContainsString('Запитвания', $acme->skip_reason);
        $this->assertNull(OutreachBusiness::where('name', 'Smiles Dental')->value('skip_reason'));
        $this->assertSame(1, Autopilot::skippedCountToday());
        $this->assertSame('Acme Dental', Autopilot::skippedToday()[0]['name']);

        $this->actingAs($this->admin('Борислав'))->get('/admin/outreach-autopilot')->assertOk()->assertSee('Acme Dental')->assertSee('вече има контакт');
    }

    public function test_a_search_started_by_a_person_is_not_skipped(): void
    {
        $user = $this->admin();
        $this->fakeAutopilot();
        $this->project(['client_phone' => '+44 161 496 0000']);
        $search = OutreachSearch::create(['country' => 'gb', 'language' => 'en', 'city' => 'Manchester', 'category' => 'dentist', 'status' => 'queued', 'user_id' => $user->id]);

        app(\App\Support\Outreach\ProspectFinder::class)->work($search, 20);

        $this->assertNotNull(OutreachProspect::where('email', 'hello@acmedental.co.uk')->first());
        $this->assertNull(OutreachBusiness::where('name', 'Acme Dental')->value('skip_reason'));
    }

    public function test_drafts_are_not_prepared_for_a_prospect_that_was_contacted_meanwhile(): void
    {
        $this->admin();
        $base = ['site_checked_at' => now(), 'score' => 80, 'outreach_search_id' => OutreachSearch::create(['country' => 'bg', 'city' => 'София', 'category' => 'dentist', 'status' => 'done'])->id,
            'findings' => [['title' => 'Не е настроен за телефон', 'detail' => 'x', 'status' => 'fail']]];
        $talked = $this->prospect($base + ['phone' => '0888 700 001', 'website' => 'https://zubar.bg', 'email' => 'info@zubar.bg']);
        $free = $this->prospect($base + ['phone' => '0888 700 002', 'website' => 'https://zubar2.bg', 'email' => 'info@zubar2.bg']);
        $this->linkedin(['website' => 'https://www.zubar.bg', 'status' => 'messaged']);
        $this->linkedin(['website' => 'https://zubar2.bg', 'status' => 'found']);

        $prepared = app(Autopilot::class)->prepareDrafts();

        $this->assertSame(1, $prepared);
        $talked->refresh();
        $this->assertSame('skipped', $talked->status);
        $this->assertNull($talked->draft_at);
        $this->assertStringContainsString('LinkedIn', $talked->skip_reason);
        $this->assertNotNull($free->fresh()->draft_at);
        $this->assertSame('new', $free->fresh()->status);
    }
}
