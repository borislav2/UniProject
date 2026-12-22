<?php

namespace Tests\Feature;

use App\Models\ClientOffer;
use App\Models\CompanyProfile;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use App\Support\Content;
use App\Support\OnlineOffers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubscriptionFoundationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return $this->userWithRole('admin');
    }

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user;
    }

    private function form(array $over = []): array
    {
        return $over + ['name' => 'Start', 'monthly' => 39, 'yearly_months' => 10, 'buyout_price' => 249, 'min_term_months' => 12, 'sort' => 1];
    }

    public function test_the_confirmed_prices_are_seeded(): void
    {
        $plans = Plan::query()->orderBy('sort')->get();

        $this->assertSame(['start', 'business', 'pro', 'enterprise'], $plans->pluck('slug')->all());
        $this->assertSame([39, 79, 149, null], $plans->pluck('monthly')->all());
        $this->assertSame([249, 499, 899, null], $plans->pluck('buyout_price')->all());
        $this->assertSame([390, 790, 1490, null], $plans->map->yearlyPrice()->all());
        $this->assertSame([false, true, true, false], $plans->pluck('email_forwarding')->all());
        $this->assertSame(['business'], $plans->where('is_recommended', true)->pluck('slug')->values()->all());
        $this->assertSame('legacy', config('creatium.catalog'));
    }

    public function test_only_an_admin_reaches_the_plans_and_company_screens(): void
    {
        $developer = $this->userWithRole('developer');
        foreach (['admin.plans.index', 'admin.company.edit'] as $route) {
            $this->actingAs($developer)->get(route($route))->assertForbidden();
            $this->actingAs($this->admin())->get(route($route))->assertOk();
        }
        $this->actingAs($this->admin())->get(route('admin.plans.edit', 'start'))->assertOk();
    }

    public function test_an_admin_edits_a_plan_and_only_one_is_recommended(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.plans.update', 'start'), $this->form(['is_recommended' => '1', 'features_bg' => "Сайт\n\nПоддръжка"]))->assertRedirect();
        $this->actingAs($admin)->put(route('admin.plans.update', 'business'), $this->form(['name' => 'Business', 'monthly' => 79, 'is_recommended' => '1']))->assertRedirect();

        $this->assertSame(['business'], Plan::where('is_recommended', true)->pluck('slug')->all());
        $this->assertSame(['Сайт', 'Поддръжка'], Plan::where('slug', 'start')->first()->features['bg']);

        $this->actingAs($admin)->put(route('admin.plans.update', 'pro'), $this->form(['monthly' => null]))->assertSessionHasErrors('monthly');
        $this->actingAs($admin)->put(route('admin.plans.update', 'pro'), $this->form(['is_custom' => '1']))->assertRedirect();
        $pro = Plan::where('slug', 'pro')->first();
        $this->assertNull($pro->monthly);
        $this->assertNull($pro->buyout_price);
    }

    public function test_company_data_starts_empty_and_is_validated(): void
    {
        $this->assertSame(0, CompanyProfile::count());
        $this->assertSame('undetermined', CompanyProfile::current()->vat_status);
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.company.update'), ['vat_status' => 'registered', 'iban' => 'BG00XXXX', 'eik' => '123'])
            ->assertSessionHasErrors(['vat_number', 'iban', 'eik']);

        // Публичен примерен IBAN от стандарта, не е наш.
        $this->actingAs($admin)->put(route('admin.company.update'), ['vat_status' => 'undetermined', 'iban' => 'BG80 BNBG 9661 1020 3456 78'])
            ->assertSessionHasNoErrors();
        $this->assertSame('BG80BNBG96611020345678', CompanyProfile::current()->iban);
        $this->assertStringNotContainsString('BNBG', (string) DB::table('company_profiles')->value('iban'));
    }

    public function test_a_sent_offer_keeps_its_contents_after_the_packages_change(): void
    {
        $offer = ClientOffer::create(['token' => str_repeat('a', 40), 'package_index' => 0, 'snapshot' => OnlineOffers::snapshot(0, 'sent')]);
        $before = OnlineOffers::page($offer->fresh());

        $plans = app(Content::class)->withDefaults('plans', 'bg');
        $plans['g_items'][0]['name'] = 'Нещо друго';
        $plans['guarantee']['text'] = 'Друга гаранция';
        app(Content::class)->save('plans', 'bg', $plans);

        $after = OnlineOffers::page($offer->fresh());
        $this->assertSame($before['package'], $after['package']);
        $this->assertSame($before['guarantee'], $after['guarantee']);
    }

    public function test_old_offers_are_frozen_by_the_command_and_can_be_restored(): void
    {
        ClientOffer::create(['token' => str_repeat('b', 40), 'package_index' => 1]);

        $this->artisan('creatium:snapshot-offers')->assertSuccessful();
        $this->assertNull(ClientOffer::first()->snapshot);

        $this->artisan('creatium:snapshot-offers', ['--apply' => true])->assertSuccessful();
        $this->assertSame('backfill', ClientOffer::first()->snapshot['source']);
        $this->assertNotEmpty(ClientOffer::first()->snapshot['en']['card']);

        $this->artisan('creatium:snapshot-offers', ['--restore' => true])->assertSuccessful();
        $this->assertNull(ClientOffer::first()->snapshot);
    }
}
