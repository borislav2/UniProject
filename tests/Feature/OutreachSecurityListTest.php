<?php

namespace Tests\Feature;

use App\Models\OutreachProspect;
use App\Models\Role;
use App\Models\User;
use App\Support\Outreach\SecurityScan;
use App\Support\SiteCheck\SecurityProbe;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutreachSecurityListTest extends TestCase
{
    use RefreshDatabase;

    private function fakeProbe(array $byHost): void
    {
        $this->app->instance(SecurityProbe::class, new class($byHost) extends SecurityProbe
        {
            public function __construct(private array $by) {}

            public function sslDaysLeft(string $host): ?int
            {
                return $this->by[preg_replace('/^www\./', '', $host)][0] ?? null;
            }

            public function emailAuth(string $domain): ?array
            {
                return $this->by[$domain][1] ?? null;
            }
        });
    }

    private function prospect(string $email, string $site, int $score = 50): OutreachProspect
    {
        return OutreachProspect::create(['email' => $email, 'website' => $site, 'company' => $site, 'status' => 'new', 'score' => $score, 'email_status' => 'verified']);
    }

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));

        return $user;
    }

    public function test_scan_stores_the_signals_and_lists_by_urgency(): void
    {
        $this->fakeProbe([
            'a.bg' => [-2, ['mail' => true, 'spf' => true, 'dmarc' => true]],
            'b.bg' => [5, ['mail' => true, 'spf' => true, 'dmarc' => true]],
            'c.bg' => [200, ['mail' => true, 'spf' => false, 'dmarc' => false]],
            'd.bg' => [200, ['mail' => true, 'spf' => true, 'dmarc' => true]],
            'e.bg' => [null, null],
        ]);
        foreach (['d', 'c', 'b', 'a', 'e'] as $i => $n) {
            $this->prospect("x{$i}@{$n}.bg", "https://www.{$n}.bg/");
        }

        $this->assertSame(5, app(SecurityScan::class)->batch(10));
        $this->assertSame(0, app(SecurityScan::class)->batch(10), 'recently checked are not checked again');

        $rows = SecurityScan::rows();
        $this->assertSame(['a.bg', 'b.bg', 'c.bg'], array_map(fn ($r) => $r['prospect']->security['domain'], $rows));
        $this->assertSame(['ssl_expired'], array_column($rows[0]['issues'], 0));
        $this->assertSame(['no_spf', 'no_dmarc'], array_column($rows[2]['issues'], 0));
    }

    public function test_unsubscribed_and_no_site_prospects_are_skipped(): void
    {
        $this->fakeProbe(['a.bg' => [-1, null]]);
        $u = $this->prospect('u@a.bg', 'https://a.bg/');
        $u->forceFill(['status' => 'unsubscribed'])->save();
        $this->prospect('n@x.bg', '');

        $this->assertSame(0, app(SecurityScan::class)->batch(10));
    }

    public function test_the_page_and_button_work_for_the_team(): void
    {
        $this->fakeProbe(['a.bg' => [3, ['mail' => false, 'spf' => false, 'dmarc' => false]]]);
        $this->prospect('x@a.bg', 'https://a.bg/')->forceFill(['phone' => '0888123456'])->save();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.outreach.security.scan'))->assertRedirect(route('admin.outreach.security'));
        $this->actingAs($admin)->get(route('admin.outreach.security'))->assertOk()
            ->assertSee('SSL сертификатът изтича след 3 дни')->assertSee('0888123456');
        $this->get(route('admin.outreach.security'))->assertOk();
    }

    public function test_guests_cannot_open_it(): void
    {
        $this->get(route('admin.outreach.security'))->assertRedirect();
    }
}
