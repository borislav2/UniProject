<?php

namespace Tests\Feature;

use App\Mail\OnlineOfferEventMail;
use App\Models\Category;
use App\Models\ClientEmail;
use App\Models\ClientOffer;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\ClientEmails;
use App\Support\OnlineOffers;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** ADMIN-PLAN 2.1: онлайн офертата /oferta/{token} към писмата offer-*. */
class OnlineOfferTest extends TestCase
{
    use RefreshDatabase;

    private const HUMAN = 'Mozilla/5.0 (Windows NT 10.0) Chrome/120 Safari/537.36';

    private function admin(string $profile = 'all'): User
    {
        if (! Role::exists()) {
            $this->seed(RoleSeeder::class);
        }
        $user = User::factory()->create(['name' => 'Владимир Цончев', 'profile' => $profile]);
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));

        return $user;
    }

    private function lead(array $values = []): Project
    {
        if (! Category::exists()) {
            $this->seed(CategorySeeder::class);
        }

        return Project::create($values + [
            'name' => 'Запитване от Мария Петрова', 'description' => 'Търся сайт.', 'start_date' => now(), 'status' => 'Planning', 'manager' => 'Неразпределен',
            'category_id' => Category::first()->id, 'client_email' => 'maria@lavanda.bg', 'client_phone' => '0888123456', 'source' => 'website', 'stage' => 'offer', 'locale' => 'bg',
        ]);
    }

    private function send(Project $project, string $key = 'offer-active', array $overrides = []): ClientOffer
    {
        $data = array_merge(
            collect(ClientEmails::find($key)['fields'])->map(fn ($f) => $f['default'] ?? '')->all(),
            ['client_name' => 'Мария', 'business' => 'Студио Лавандула', 'valid_until' => now()->addWeek()->toDateString()],
            $overrides
        );
        $this->actingAs($this->admin())->post("/admin/emails/$key", [
            'to' => 'maria@lavanda.bg', 'subject' => 'Оферта', 'project_id' => $project->id, 'data' => $data,
        ])->assertSessionHasNoErrors();
        auth()->logout();

        return ClientOffer::latest('id')->firstOrFail();
    }

    private function open(ClientOffer $offer, string $agent = self::HUMAN)
    {
        return $this->withHeader('User-Agent', $agent)->get('/oferta/' . $offer->token);
    }

    public function test_the_offer_email_carries_the_link_and_creates_the_record(): void
    {
        Mail::fake();
        $project = $this->lead();
        $offer = $this->send($project);

        $this->assertSame(40, strlen($offer->token));
        $this->assertSame($project->id, $offer->project_id);
        $this->assertNotNull($offer->client_email_id);
        Mail::assertSent(\App\Mail\ClientTemplateMail::class, function ($mail) use ($offer) {
            $html = $mail->render();
            $this->assertStringContainsString('Вижте офертата онлайн', $html);

            return $mail->offerUrl === url('/oferta/' . $offer->token) && str_contains($html, '/oferta/' . $offer->token);
        });
    }

    public function test_other_templates_get_no_offer(): void
    {
        Mail::fake();
        $project = $this->lead();
        $this->actingAs($this->admin())->post('/admin/emails/inquiry-reply', [
            'to' => 'maria@lavanda.bg', 'subject' => 'Здравейте', 'project_id' => $project->id, 'data' => ['client_name' => 'Мария', 'business' => 'Лавандула', 'sender' => 'Екипът'],
        ])->assertSessionHasNoErrors();
        $this->assertSame(0, ClientOffer::count());
    }

    public function test_the_page_shows_the_snapshot_prices_from_the_email(): void
    {
        Mail::fake();
        config(['creatium.design' => 'g']);
        $offer = $this->send($this->lead(), 'offer-active');

        $this->assertSame(800, $offer->monthly);
        $this->assertSame(8000, $offer->yearly);

        // Config се променя след изпращането, страницата държи числата от писмото.
        config(['creatium.plans.g_items.1.monthly' => 999, 'creatium.plans.g_items.1.yearly' => 9990]);
        $html = $this->open($offer)->assertOk()->getContent();
        $this->assertStringContainsString('€800', $html);
        $this->assertMatchesRegularExpression('/€8[\s\x{00A0}\x{2009}\x{202F}]000/u', $html);
        $this->assertStringNotContainsString('999', $html);
        $this->assertStringContainsString('Студио Лавандула', $html);
        $this->assertStringContainsString('Pro Ускорение', $html);
        $this->assertStringContainsString('Приемам офертата', $html);
        $this->assertStringContainsString('Имам въпрос', $html);
        $this->assertStringContainsString('Ако 60 дни след пускането на сайта', $html);
        $this->assertStringContainsString('noindex', $html);
        $this->assertStringContainsString('Нашите 5 стъпки', $html);
    }

    public function test_a_price_typed_in_the_email_is_the_price_on_the_page(): void
    {
        Mail::fake();
        $offer = $this->send($this->lead(), 'offer-start', ['monthly_price' => '450']);
        $this->assertSame(450, $offer->monthly);
        $this->assertSame(4500, $offer->yearly);
        $html = $this->open($offer)->assertOk()->getContent();
        $this->assertStringContainsString('€450', $html);

        $individual = $this->send($this->lead(), 'offer-individual');
        $this->assertSame(1200, $individual->monthly);
        $this->assertTrue($individual->price_from);
        $this->assertSame(12000, $individual->yearly);
    }

    public function test_the_page_works_in_the_old_design_and_in_english(): void
    {
        Mail::fake();
        config(['creatium.design' => 'current']);
        $offer = $this->send($this->lead(), 'offer-start');
        $this->open($offer)->assertOk()->assertSee('Приемам офертата')->assertSee('€500');

        $en = $this->send($this->lead(['locale' => 'en']), 'offer-start');
        $this->assertSame('en', $en->locale);
        $this->assertStringContainsString('/en/offer/' . $en->token, OnlineOffers::url($en));
        config(['creatium.design' => 'g']);
        $this->withHeader('User-Agent', self::HUMAN)->get('/en/offer/' . $en->token)->assertOk()->assertSee('I accept the offer')->assertSee('I have a question')->assertSee('Core Build', false);
    }

    public function test_an_unknown_token_is_404(): void
    {
        $this->get('/oferta/' . str_repeat('a', 40))->assertNotFound();
        $this->get('/oferta/kratko')->assertNotFound();
    }

    public function test_open_counting_rules(): void
    {
        Mail::fake();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        config(['services.telegram.bot_token' => 'x', 'services.telegram.chat_id' => '1']);
        $offer = $this->send($this->lead());

        // Бот и вписан в админа не се броят.
        $this->open($offer, 'Googlebot/2.1')->assertOk();
        $this->open($offer, 'Microsoft Office Safelinks')->assertOk();
        $this->actingAs($this->admin())->withHeader('User-Agent', self::HUMAN)->get('/oferta/' . $offer->token)->assertOk();
        auth()->logout();
        $this->assertSame(0, $offer->fresh()->open_count);
        Http::assertNothingSent();

        $this->open($offer)->assertOk();
        $first = $offer->fresh();
        $this->assertSame(1, $first->open_count);
        $this->assertNotNull($first->first_opened_at);
        Http::assertSentCount(1);

        $this->travel(2)->hours();
        $this->open($offer)->assertOk();
        $second = $offer->fresh();
        $this->assertSame(2, $second->open_count);
        $this->assertTrue($second->last_opened_at->gt($second->first_opened_at));
        $this->assertEquals($first->first_opened_at, $second->first_opened_at);
        Http::assertSentCount(1); // Telegram само при първото отваряне
    }

    public function test_accepting_records_a_note_a_next_step_and_notifies_but_does_not_move_the_stage(): void
    {
        Mail::fake();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        config(['services.telegram.bot_token' => 'x', 'services.telegram.chat_id' => '1']);
        $project = $this->lead();
        $offer = $this->send($project);

        $this->post('/oferta/' . $offer->token . '/accept')->assertRedirect('/oferta/' . $offer->token);
        $this->get('/oferta/' . $offer->token)->assertSee('Получихме, че приемате офертата');

        $offer->refresh();
        $project->refresh();
        $this->assertNotNull($offer->accepted_at);
        $this->assertSame('offer', $project->stage);
        $this->assertSame('Обади се днес', $project->next_action);
        $this->assertTrue($project->next_action_at->isToday() || $project->next_action_at->isFuture());
        $this->assertSame(1, $project->notes()->where('body', 'like', '%прие офертата%')->count());
        Mail::assertSent(OnlineOfferEventMail::class, fn ($m) => $m->event === 'accepted' && $m->hasTo(config('creatium.notify_email')));
        Http::assertSent(fn ($r) => str_contains((string) $r['text'], 'Приета оферта'));

        // Втори клик не добавя нищо.
        $this->post('/oferta/' . $offer->token . '/accept');
        $this->assertSame(1, $project->notes()->where('body', 'like', '%прие офертата%')->count());
        Mail::assertSent(OnlineOfferEventMail::class, 1);
    }

    public function test_accepting_keeps_an_existing_next_step(): void
    {
        Mail::fake();
        $project = $this->lead(['next_action' => 'Изпрати договор', 'next_action_at' => now()->addDays(3)]);
        $offer = $this->send($project);
        $this->post('/oferta/' . $offer->token . '/accept');
        $this->assertSame('Изпрати договор', $project->fresh()->next_action);
    }

    public function test_a_question_is_a_note_and_notifies(): void
    {
        Mail::fake();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        config(['services.telegram.bot_token' => 'x', 'services.telegram.chat_id' => '1']);
        $project = $this->lead();
        $offer = $this->send($project);

        $this->post('/oferta/' . $offer->token . '/question', ['message' => ''])->assertSessionHasErrors('message');
        $this->post('/oferta/' . $offer->token . '/question', ['message' => 'Включва ли се копирайтинг на английски?'])->assertRedirect();
        $this->get('/oferta/' . $offer->token)->assertSee('Получихме въпроса ви');

        $this->assertNotNull($offer->fresh()->question_at);
        $this->assertNull($offer->fresh()->accepted_at);
        $this->assertSame(1, $project->notes()->where('body', 'like', '%копирайтинг на английски%')->count());
        Mail::assertSent(OnlineOfferEventMail::class, fn ($m) => $m->event === 'question' && str_contains((string) $m->message, 'копирайтинг'));
        Http::assertSent(fn ($r) => str_contains((string) $r['text'], 'Въпрос по оферта'));
    }

    public function test_the_link_expires_after_sixty_days(): void
    {
        Mail::fake();
        $offer = $this->send($this->lead());
        $this->travel(59)->days();
        $this->open($offer)->assertOk();

        $this->travel(2)->days();
        $this->open($offer)->assertStatus(410)->assertSee('Връзката към офертата е изтекла')->assertSee('Свържете се с нас')->assertSee('/kontakti', false);
        $this->post('/oferta/' . $offer->token . '/accept')->assertStatus(410);
        $this->assertNull($offer->fresh()->accepted_at);
        $this->assertSame(1, $offer->fresh()->open_count);
    }

    public function test_the_posts_are_rate_limited(): void
    {
        Mail::fake();
        $offer = $this->send($this->lead());
        for ($i = 0; $i < 10; $i++) {
            $this->post('/oferta/' . $offer->token . '/question', ['message' => 'Въпрос ' . $i]);
        }
        $this->post('/oferta/' . $offer->token . '/question', ['message' => 'Още един'])->assertStatus(429);
    }

    public function test_the_page_and_the_email_follow_the_copy_rule(): void
    {
        Mail::fake();
        foreach (['bg' => '/oferta/', 'en' => '/en/offer/'] as $locale => $prefix) {
            foreach (['g', 'current'] as $design) {
                config(['creatium.design' => $design]);
                $offer = $this->send($this->lead(['locale' => $locale]), 'offer-start');
                $html = $this->withHeader('User-Agent', self::HUMAN)->get($prefix . $offer->token)->assertOk()->getContent();
                $body = preg_replace('#<(script|style|head)\b.*?</\1>#si', ' ', $html);
                $text = html_entity_decode(strip_tags($body), ENT_QUOTES);
                $text = preg_replace('#https?://\S+#', '', $text);
                $text = preg_replace('/\d{1,2}:\d{2}/', '', $text);
                $this->assertDoesNotMatchRegularExpression('/[–—]| - /u', $text, "dash on $locale/$design");
                $this->assertStringNotContainsString(':', $text, "colon on $locale/$design: " . mb_substr($text, max(0, mb_strpos($text, ':') - 40), 80));
                $this->assertStringNotContainsStringIgnoringCase('безплатна консултация', $text);
            }
        }
    }

    public function test_admin_sees_the_status_on_the_project_page_and_the_email_log(): void
    {
        Mail::fake();
        $project = $this->lead();
        $offer = $this->send($project);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/projects/' . $project->id)->assertOk()->assertSee('Онлайн оферти')->assertSee('Изпратена, още не е отваряна');
        $this->actingAs($admin)->get('/admin/emails')->assertOk()->assertSee('Изпратена, още не е отваряна');

        auth()->logout();
        $this->open($offer);
        $this->open($offer);
        $this->post('/oferta/' . $offer->token . '/question', ['message' => 'Колко време отнема?']);
        $this->post('/oferta/' . $offer->token . '/accept');
        $this->actingAs($admin)->get('/admin/projects/' . $project->id)->assertSee('Приета')->assertSee('Въпрос')->assertSee('Отворена 2 пъти');
        $this->actingAs($admin)->get('/admin/emails')->assertSee('Отворена 2 пъти')->assertSee('Приета');
    }

    public function test_today_shows_accepted_and_often_opened_offers_for_sales_only(): void
    {
        Mail::fake();
        $accepted = $this->lead(['name' => 'Запитване от Иван Иванов', 'client_email' => 'ivan@x.bg']);
        $a = $this->send($accepted, 'offer-start', ['business' => 'Фирма Приета']);
        $b = $this->send($this->lead(['name' => 'Запитване от Петър Петров']), 'offer-start', ['business' => 'Фирма Разглеждана']);
        $c = $this->send($this->lead(['name' => 'Запитване от Георги Георгиев']), 'offer-start', ['business' => 'Фирма Веднъж']);
        $this->post('/oferta/' . $a->token . '/accept');
        $this->open($b);
        $this->open($b);
        $this->open($c);

        $this->actingAs($this->admin('sales'))->get('/admin/dnes')->assertOk()
            ->assertSee('Онлайн оферти')->assertSee('Фирма Приета')->assertSee('Фирма Разглеждана')->assertDontSee('Фирма Веднъж');
        $this->actingAs($this->admin('brand'))->get('/admin/dnes')->assertDontSee('Фирма Приета');
        $this->assertContains('sales-online-offers', \App\Support\Admin\Profiles::todaySections('sales')['']);

        // Клиентът с отговор (приета или въпрос) или вече спечелен/загубен не е в списъка за „отворена без отговор“.
        $b->forceFill(['question_at' => now()])->save();
        $accepted->forceFill(['stage' => 'won'])->save();
        $this->actingAs($this->admin('sales'))->get('/admin/dnes')->assertDontSee('Фирма Разглеждана')->assertDontSee('Фирма Приета');
    }

    public function test_the_offer_is_not_in_the_sitemap(): void
    {
        Mail::fake();
        $offer = $this->send($this->lead());
        $this->get('/sitemap.xml')->assertDontSee($offer->token)->assertDontSee('/oferta');
    }
}
