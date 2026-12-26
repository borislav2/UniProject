<?php

namespace Tests\Feature;

use App\Models\ClientEmail;
use App\Models\OutreachProspect;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** CRM списъците от 26.12.2026: запитвания като редове, бъдещи клиенти и какво стана с изпратените писма. */
class AdminCrmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));
        $this->actingAs($user);
    }

    private function lead(string $name, array $extra = []): Project
    {
        $project = Project::create(['name' => 'Запитване от ' . $name, 'description' => 'Искам нов сайт за сервиз', 'start_date' => now(), 'status' => 'Planning', 'manager' => 'x',
            'category_id' => \App\Models\Category::value('id'), 'source' => 'website', 'client_email' => 'ivan@example.com', 'service' => 'Оферта за Pro Ускорение']);
        $project->forceFill($extra)->save();

        return $project;
    }

    public function test_an_inquiry_is_a_row_with_time_person_and_request_and_opening_it_marks_it_read(): void
    {
        $lead = $this->lead('Иван Петров', ['created_at' => now()->setTimezone('UTC')->startOfDay()->addHours(8)]);
        $time = $lead->fresh()->created_at->timezone('Europe/Sofia')->format('H:i');

        $this->get('/admin/inquiries')->assertOk()
            ->assertSeeInOrder([$time, 'Иван Петров', 'Искам нов сайт за сервиз', 'Без човек'])
            ->assertSee('data-read-url="' . route('admin.inquiries.read', $lead) . '"', false);

        $this->postJson(route('admin.inquiries.read', $lead))->assertNoContent();
        $this->assertNotNull($lead->fresh()->read_at);
        $this->get('/admin/inquiries')->assertDontSee('data-read-url="', false);
    }

    public function test_future_clients_are_the_open_leads_with_the_nearest_step_first(): void
    {
        $this->lead('Без стъпка');
        $this->lead('Утре', ['stage' => 'offer', 'next_action' => 'Обади се', 'next_action_at' => now()->addDay()]);
        $this->lead('Спечелен', ['stage' => 'won']);

        $this->get('/admin/projects/badeshti')->assertOk()->assertSeeInOrder(['Утре', 'Обади се', 'Без стъпка'])->assertDontSee('<b>Спечелен</b>', false);
        $this->get('/admin/projects/badeshti?stage=offer')->assertSee('Утре')->assertDontSee('Без стъпка');
    }

    public function test_sent_emails_show_what_the_person_did_and_a_summary(): void
    {
        $prospect = OutreachProspect::create(['company' => 'Кликнала фирма', 'email' => 'a@firma.bg', 'email_status' => 'published', 'status' => 'sent']);
        $prospect->forceFill(['last_clicked_at' => now(), 'clicked_at' => now()])->save();
        ClientEmail::create(['outreach_prospect_id' => $prospect->id, 'template' => 'outreach', 'to_email' => 'a@firma.bg', 'subject' => 'x', 'data' => [], 'sent_at' => now()->subHour()]);
        ClientEmail::create(['template' => 'inquiry-reply', 'to_email' => 'b@firma.bg', 'subject' => 'x', 'data' => [], 'sent_at' => now()]);
        ClientEmail::create(['template' => 'inquiry-reply', 'to_email' => 'c@firma.bg', 'subject' => 'x', 'data' => [], 'error' => 'SMTP']);

        $this->assertSame(['Изпратени' => 2, 'Отворили оферта или доклад' => 0, 'Кликнали' => 1, 'Отговорили' => 0, 'Неизпратени' => 1], ClientEmail::summary());
        $this->get('/admin/emails')->assertOk()->assertSee('Кликна ')->assertSee('Не е изпратен')->assertSee('Самото отваряне на писмото не се следи.');
    }
}
