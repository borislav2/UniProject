<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OutreachCall;
use App\Models\OutreachSetting;
use App\Models\Project;
use App\Models\ProjectNote;
use App\Models\Role;
use App\Models\User;
use App\Support\Outreach\MessageTemplates;
use App\Support\Phone;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Кратки съобщения за Viber, WhatsApp и SMS: шаблони, попълване, кодиране, редакция и правилото на собствениците. */
class MessageTemplatesTest extends TestCase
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

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => 'Владимир Петров']);
        $user->roles()->attach(Role::where('slug', 'project-manager')->value('id'));

        return $user;
    }

    private function makeCall(array $values = []): OutreachCall
    {
        static $n = 0;
        $n++;

        return OutreachCall::create($values + ['external_id' => "osm:node/m{$n}", 'name' => 'Салон Ирис', 'phone' => '0888 12 34 56', 'status' => 'new', 'country' => 'bg', 'industry' => 'beauty', 'city' => 'София']);
    }

    private function lead(array $values = []): Project
    {
        $category = Category::first() ?? Category::create(['name' => 'Ново запитване', 'description' => 'x']);

        return Project::create($values + ['name' => 'Запитване от Мария Петрова', 'description' => 'd', 'start_date' => now()->toDateString(), 'status' => 'Planning', 'manager' => 'Екип',
            'category_id' => $category->id, 'source' => 'website', 'stage' => 'new', 'client_phone' => '0888 12 34 56']);
    }

    public function test_the_default_texts_follow_the_owners_copy_rule(): void
    {
        foreach (MessageTemplates::DEFAULTS as $lang => $texts) {
            foreach ($texts as $key => $text) {
                $this->assertSame([], MessageTemplates::violations($text), "$lang $key");
                $plain = preg_replace(['~https?://\S+~', '/\b\d{1,2}:\d{2}\b/'], '', $text);
                $this->assertDoesNotMatchRegularExpression('/[–—―]|\s-\s/u', $plain, "$lang $key has a dash");
                $this->assertStringNotContainsString(':', $plain, "$lang $key has a colon");
                $this->assertDoesNotMatchRegularExpression('/безплатн\w*\s+консултаци|free\s+consultation/iu', $text, "$lang $key calls the consultation free");
            }
        }
        // Безплатна е само проверката на сайта.
        $this->assertStringContainsString('безплатната проверка', MessageTemplates::DEFAULTS['bg']['site_check']);
        $this->assertStringContainsString('free website check', MessageTemplates::DEFAULTS['en']['site_check']);
        $this->assertSame(['first_contact', 'after_call', 'missed_call', 'site_check', 'industry_site'], array_keys(MessageTemplates::all('bg')));
        $this->assertSame(['first_contact', 'after_call', 'missed_call', 'site_check'], array_keys(MessageTemplates::all('en')));

        $this->assertNotEmpty(MessageTemplates::violations('Ето го – сайта'));
        $this->assertNotEmpty(MessageTemplates::violations('Ето го - сайта'));
        $this->assertNotEmpty(MessageTemplates::violations('Вижте: сайта'));
        $this->assertSame([], MessageTemplates::violations('Звъня в 14:30 и пращам https://creatiumlab.com/proverka-na-sait'));
        $this->assertNotEmpty(MessageTemplates::violations('Безплатна консултация утре'));
        $this->assertNotEmpty(MessageTemplates::violations('Здравейте {nam}'));
        $this->assertSame([], MessageTemplates::violations('по-добре {name}'), 'a hyphen inside a word is fine');
    }

    public function test_placeholders_are_filled_and_a_missing_name_leaves_no_gap(): void
    {
        $vars = ['name' => 'Мария', 'business' => 'Салон Ирис', 'link' => 'https://x.test/a', 'sender' => 'Владимир'];
        $this->assertSame('Здравейте Мария, ето Салон Ирис на https://x.test/a. Владимир', MessageTemplates::fill('Здравейте {name}, ето {business} на {link}. {sender}', $vars));
        $this->assertSame('Здравейте, ето Салон Ирис.', MessageTemplates::fill('Здравейте {name}, ето {business}.', ['name' => ''] + $vars));
        $this->assertSame('Hello, thanks.', MessageTemplates::fill('Hello {name}, thanks.', ['name' => ' '] + $vars));
    }

    public function test_the_phone_helpers_build_the_three_links(): void
    {
        $text = 'Здравейте, ето сайта на https://creatiumlab.com/?a=1&b=2';
        $enc = rawurlencode($text);

        $this->assertSame('viber://forward?text=' . $enc, Phone::viberText($text));
        $this->assertSame('https://wa.me/359888123456?text=' . $enc, Phone::whatsapp('0888 12 34 56', null, $text));
        $this->assertSame('sms:+359888123456?&body=' . $enc, Phone::sms('0888 12 34 56', null, $text));
        // Старите връзки без текст са същите.
        $this->assertSame('https://wa.me/359888123456', Phone::whatsapp('0888 12 34 56'));
        $this->assertSame('viber://chat?number=%2B359888123456', Phone::viber('0888 12 34 56'));
        $this->assertNull(Phone::sms('', null, 'x'));
        $this->assertStringNotContainsString(' ', $enc);
        $this->assertStringNotContainsString('&', $enc);
    }

    public function test_a_call_gets_the_filled_and_encoded_messages_for_its_mobile_number(): void
    {
        $user = $this->admin();
        $call = $this->makeCall();

        $messages = MessageTemplates::forCall($call, $user);

        $this->assertSame('call', $messages['type']);
        $this->assertSame('0888 12 34 56', $messages['phone']);
        $this->assertSame(['first_contact', 'after_call', 'missed_call', 'site_check', 'industry_site'], array_column($messages['templates'], 'key'));
        $byKey = array_column($messages['templates'], null, 'key');

        $after = $byKey['after_call'];
        $this->assertStringStartsWith('Здравейте, благодаря за разговора.', $after['text'], 'no contact name: no gap before the comma');
        $this->assertStringContainsString(route('home'), $after['text']);
        $this->assertStringContainsString('Владимир, Creatium Lab', $after['text']);
        $this->assertSame('viber://forward?text=' . rawurlencode($after['text']), $after['viber']);
        $this->assertSame('https://wa.me/359888123456?text=' . rawurlencode($after['text']), $after['whatsapp']);
        $this->assertSame('sms:+359888123456?&body=' . rawurlencode($after['text']), $after['sms']);

        $this->assertStringContainsString('Салон Ирис', $byKey['site_check']['text']);
        $this->assertStringContainsString(route('site-check'), $byKey['site_check']['text']);
        $this->assertStringContainsString(route('demo.show', 'salon'), $byKey['industry_site']['text'], 'the beauty industry has its own site');
        // Без двоеточия освен в адреса.
        foreach ($messages['templates'] as $t) {
            $this->assertStringNotContainsString(':', preg_replace('~https?://\S+~', '', $t['text']));
        }
    }

    public function test_no_buttons_for_a_landline_or_an_industry_without_a_site(): void
    {
        $user = $this->admin();

        $this->assertSame([], MessageTemplates::forCall($this->makeCall(['phone' => '02 123 4567']), $user), 'landlines cannot receive Viber, WhatsApp or SMS');
        $other = MessageTemplates::forCall($this->makeCall(['industry' => 'physiotherapy']), $user);
        $this->assertSame(['first_contact', 'after_call', 'missed_call', 'site_check'], array_column($other['templates'], 'key'));
        $this->assertNull(MessageTemplates::industrySlug('physiotherapy'));
        $this->assertSame('restorant', MessageTemplates::industrySlug('Restaurant'));
        $this->assertSame('avtoservis', MessageTemplates::industrySlug('car_repair'));
    }

    public function test_an_english_market_gets_english_texts_and_the_market_phone_code(): void
    {
        $user = $this->admin();
        $call = $this->makeCall(['name' => 'Acme Dental', 'phone' => '07911 123456', 'country' => 'gb', 'language' => 'en', 'industry' => 'dentist']);

        $messages = MessageTemplates::forCall($call, $user);

        $byKey = array_column($messages['templates'], null, 'key');
        $this->assertSame(['first_contact', 'after_call', 'missed_call', 'site_check'], array_keys($byKey), 'the industry sites are Bulgarian only');
        $this->assertStringStartsWith('Hello, thank you for the call.', $byKey['after_call']['text']);
        $this->assertStringContainsString('free website check for Acme Dental', $byKey['site_check']['text']);
        $this->assertStringContainsString(route('en.site-check'), $byKey['site_check']['text']);
        $this->assertStringStartsWith('https://wa.me/447911123456?text=', $byKey['after_call']['whatsapp']);
        $this->assertStringStartsWith('sms:+447911123456?&body=', $byKey['after_call']['sms']);
    }

    public function test_a_lead_uses_the_name_and_the_site_of_the_client(): void
    {
        $user = $this->admin();
        $lead = $this->lead(['website_url' => 'https://www.iris-salon.bg/kontakti']);

        $templates = array_column(MessageTemplates::forProject($lead, $user)['templates'], null, 'key');

        $this->assertStringStartsWith('Здравейте Мария, благодаря за разговора.', $templates['after_call']['text']);
        $this->assertStringContainsString(route('site-check') . '?site=iris-salon.bg', $templates['site_check']['text']);
        $this->assertArrayNotHasKey('industry_site', $templates);
        $this->assertSame([], MessageTemplates::forProject($this->lead(['client_phone' => null]), $user));
        $this->assertSame([], MessageTemplates::forProject($this->lead(['client_phone' => '02 123 4567']), $user));
        $this->assertNotSame([], MessageTemplates::forProject($this->lead(['client_phone' => '+49 151 2345 6789']), $user), 'a foreign number is assumed to be a mobile one');
    }

    public function test_the_buttons_show_on_the_next_call_page_the_lead_and_the_list_rows(): void
    {
        $user = $this->admin();
        $call = $this->makeCall();
        $lead = $this->lead();
        $text = array_column(MessageTemplates::forCall($call, $user)['templates'], null, 'key')['missed_call']['text'];

        $html = $this->actingAs($user)->get('/admin/outreach-calls/next?call=' . $call->id)->assertOk()->getContent();
        $this->assertStringContainsString('Съобщение във Viber, WhatsApp или SMS', $html);
        $this->assertStringContainsString(e('viber://forward?text=' . rawurlencode($text)), $html);
        $this->assertStringContainsString(e('https://wa.me/359888123456?text=' . rawurlencode($text)), $html);
        $this->assertStringContainsString(e('sms:+359888123456?&body=' . rawurlencode($text)), $html);
        $this->assertStringContainsString(route('admin.messages.templates'), $html);

        $project = $this->actingAs($user)->get('/admin/projects/' . $lead->id)->assertOk()->getContent();
        $this->assertStringContainsString('Съобщение във Viber, WhatsApp или SMS', $project);
        $this->assertStringContainsString('data-msg-channel="viber"', $project);

        // В списъците редът се зарежда при отваряне: HTML-ът не носи по 18 KB кодиран текст на ред.
        $list = $this->actingAs($user)->followingRedirects()->get('/admin/outreach-calls')->getContent();
        $this->assertStringContainsString('data-msg-lazy="' . route('admin.messages.panel', ['call', $call->id]) . '"', $list);
        $this->assertStringNotContainsString('viber://forward', $list);
        $this->actingAs($user)->get('/admin/inquiries')->assertOk()->assertSee('data-msg-lazy="' . route('admin.messages.panel', ['project', $lead->id]) . '"', false);

        $panel = $this->actingAs($user)->get(route('admin.messages.panel', ['call', $call->id]))->assertOk()->getContent();
        $this->assertStringContainsString(e('viber://forward?text=' . rawurlencode($text)), $panel);
        $this->actingAs($user)->get(route('admin.messages.panel', ['project', $lead->id]))->assertOk()->assertSee('data-msg-channel="sms"', false);
    }

    public function test_the_templates_are_edited_in_the_admin_and_the_rule_is_enforced(): void
    {
        $user = $this->admin();
        $this->actingAs($user)->get('/admin/outreach-messages')->assertOk()->assertSee('Съобщения')->assertSee('След разговор')->assertSee('Hello {name}, thank you for the call.', false);

        $defaults = ['bg' => MessageTemplates::all('bg'), 'en' => MessageTemplates::all('en')];
        $edited = $defaults;
        $edited['bg']['after_call'] = 'Здравейте {name}, радвам се, че се чухме. Пишете ми на този номер. {sender}';

        $this->put('/admin/outreach-messages', ['texts' => $edited])->assertRedirect('/admin/outreach-messages')->assertSessionHas('success');
        $this->assertSame(['bg' => ['after_call' => $edited['bg']['after_call']]], OutreachSetting::get('message_templates'), 'only the change is stored');
        $this->assertSame($edited['bg']['after_call'], MessageTemplates::all('bg')['after_call']);
        $this->assertSame(MessageTemplates::DEFAULTS['bg']['missed_call'], MessageTemplates::all('bg')['missed_call']);

        $call = $this->makeCall();
        $this->get('/admin/outreach-calls/next?call=' . $call->id)->assertSee('радвам се, че се чухме');

        // Тире, двоеточие и „безплатна консултация“ не се запазват.
        foreach (['Ето го – сайта {link}', 'Вижте: {link}', 'Безплатна консултация на {link}', ''] as $bad) {
            $attempt = $defaults;
            $attempt['bg']['missed_call'] = $bad;
            $this->from('/admin/outreach-messages')->put('/admin/outreach-messages', ['texts' => $attempt])->assertSessionHasErrors('texts.bg.missed_call');
        }
        $this->assertSame(MessageTemplates::DEFAULTS['bg']['missed_call'], MessageTemplates::all('bg')['missed_call']);

        // Връщане на стандартния текст.
        $this->put('/admin/outreach-messages', ['texts' => $edited, 'reset' => 'bg.after_call'])->assertSessionHas('success', 'Върнат е текстът по подразбиране.');
        $this->assertSame(MessageTemplates::DEFAULTS['bg']['after_call'], MessageTemplates::all('bg')['after_call']);
        $this->assertSame([], OutreachSetting::get('message_templates'));
    }

    public function test_opening_an_app_is_logged_as_a_note(): void
    {
        $user = $this->admin();
        $lead = $this->lead();
        $call = $this->makeCall(['note' => 'Говорихме с Иван']);
        $this->actingAs($user);

        $this->post('/admin/outreach-messages/log', ['type' => 'project', 'id' => $lead->id, 'template' => 'after_call', 'channel' => 'viber'])->assertNoContent();
        $note = ProjectNote::where('project_id', $lead->id)->sole();
        $this->assertSame('note', $note->kind);
        $this->assertSame('Изпратено съобщение по Viber (След разговор).', $note->body);
        $this->assertSame($user->id, $note->user_id);

        $this->post('/admin/outreach-messages/log', ['type' => 'call', 'id' => $call->id, 'template' => 'missed_call', 'channel' => 'whatsapp'])->assertNoContent();
        $this->assertSame("Говорихме с Иван\nИзпратено съобщение по WhatsApp (Пропуснато обаждане), Владимир, 05.12 10:00", $call->fresh()->note);

        $this->post('/admin/outreach-messages/log', ['type' => 'call', 'id' => $call->id, 'template' => 'nope', 'channel' => 'viber'])->assertSessionHasErrors('template');
        $this->post('/admin/outreach-messages/log', ['type' => 'call', 'id' => $call->id, 'template' => 'after_call', 'channel' => 'telegram'])->assertSessionHasErrors('channel');
    }

    public function test_guests_cannot_reach_the_templates(): void
    {
        $this->get('/admin/outreach-messages')->assertRedirect('/login');
        $this->post('/admin/outreach-messages/log', [])->assertRedirect('/login');
    }
}
