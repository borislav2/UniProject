<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientEmail;
use App\Models\ClientPayment;
use App\Models\OutreachProspect;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\Outreach\Sender;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Поправките от одита на 28.12.2026. */
class AuditFixes2812Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role = 'admin'): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', $role)->first());

        return $user;
    }

    private function project(): Project
    {
        return Project::create(['name' => 'Клиент', 'description' => 'd', 'start_date' => '2026-01-01', 'status' => 'In Progress', 'manager' => 'm',
            'category_id' => Category::create(['name' => 'x'])->id, 'monthly_fee' => 200]);
    }

    public function test_an_admin_cannot_delete_their_own_account_but_can_delete_another(): void
    {
        $admin = $this->user();
        $other = User::factory()->create();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');
        $this->assertModelExists($admin);
        $this->delete(route('admin.users.destroy', $other))->assertSessionHas('success');
        $this->assertModelMissing($other);
    }

    public function test_a_project_with_payments_cannot_be_deleted(): void
    {
        $this->actingAs($this->user('developer'));
        $project = $this->project();
        $payment = ClientPayment::create(['project_id' => $project->id, 'period' => '2026-11', 'amount' => 200, 'paid_on' => '2026-11-05']);

        $this->delete(route('admin.projects.destroy', $project))->assertSessionHas('error');
        $this->assertModelExists($payment);

        $payment->delete();
        $this->delete(route('admin.projects.destroy', $project))->assertSessionHas('success');
        $this->assertModelMissing($project);
    }

    public function test_the_month_of_a_payment_is_right_on_the_31st(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-31 10:00', 'Europe/Sofia'));
        $project = $this->project();

        $this->actingAs($this->user())->post(route('admin.clients.paid', $project), ['period' => '2026-11'])
            ->assertSessionHas('success', fn ($text) => str_contains($text, 'ноември 2026'));
    }

    public function test_the_same_first_letter_never_goes_out_twice(): void
    {
        Mail::fake();
        config(['creatium.outreach.from_address' => 'info@send.test', 'mail.mailers.outreach.host' => 'smtp.example.test']);
        $user = $this->user();
        $prospect = OutreachProspect::create(['email' => 'a@biz.test', 'company' => 'Biz', 'website' => 'https://biz.test', 'email_status' => 'published', 'status' => 'new', 'country' => 'bg', 'language' => 'bg']);
        $second = OutreachProspect::find($prospect->id); // Вторият клик е прочел записа, преди първият да прати.
        $data = ['first_name' => null, 'observation' => 'Сайтът ви няма описание за Google.', 'sender' => 'Борислав'];

        $lock = Cache::lock('outreach-letter:' . $prospect->id, 120);
        $lock->get();
        $this->assertNotNull(Sender::deliver($prospect, 'Тема', $data, $user->id));
        $this->assertSame(0, ClientEmail::count());
        $lock->release();

        $this->assertNull(Sender::deliver($prospect, 'Тема', $data, $user->id));
        $this->assertNotNull(Sender::deliver($second, 'Тема', $data, $user->id));
        $this->assertSame(1, ClientEmail::count());
    }
}
