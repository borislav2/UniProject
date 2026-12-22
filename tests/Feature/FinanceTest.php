<?php

namespace Tests\Feature;

use App\Models\Finance\Client;
use App\Models\Finance\Payment;
use App\Models\Finance\Subscription;
use App\Models\Role;
use App\Models\User;
use App\Support\Finance\Goals;
use App\Support\Finance\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $slug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['slug' => $slug], ['name' => $slug])->id);

        return $user;
    }

    private function client(array $over = []): Client
    {
        return Client::create($over + ['name' => 'Фирма', 'reference' => uniqid()]);
    }

    private function subscribe(Client $client, string $cycle = 'monthly', float $amount = 79, string $plan = 'business'): Subscription
    {
        return Ledger::subscribe(['client_id' => $client->id, 'plan_slug' => $plan, 'billing_cycle' => $cycle, 'amount_cents' => (int) ($amount * 100), 'started_on' => Ledger::today(), 'reference' => uniqid()]);
    }

    private function pay(Subscription $s): Payment
    {
        $payment = Payment::where('subscription_id', $s->id)->where('status', 'expected')->firstOrFail();
        Ledger::markPaid($payment, Ledger::today());

        return $payment->fresh();
    }

    public function test_a_monthly_and_a_yearly_payment_give_receipts_and_a_monthly_equivalent_apart(): void
    {
        $yearly = $this->subscribe($this->client(), 'yearly', 790);
        $this->assertSame([0, 0, 0], [Ledger::money()['received'], Ledger::recurring()['mrr'], Ledger::recurring()['subscribers']]);
        $this->pay($yearly);
        $this->assertSame(79000, Ledger::money()['received']);
        $this->assertSame(6583, Ledger::recurring()['mrr']);
        $this->assertSame(79000, Ledger::recurring()['arr']);
        // The next year is expected, not received.
        $this->assertSame(1, Payment::where('status', 'expected')->count());

        $this->pay($this->subscribe($this->client(), 'monthly', 39, 'start'));
        $this->assertSame([82900, 10483, 2], [Ledger::money()['received'], Ledger::recurring()['mrr'], Ledger::recurring()['subscribers']]);
    }

    public function test_refunds_partial_and_full(): void
    {
        $client = $this->client();
        $payment = $this->pay($this->subscribe($client));
        Ledger::refund($payment, 2000, Ledger::today(), 'r1');
        $this->assertSame(5900, Ledger::money()['net']);
        $this->assertSame(1, Ledger::newClients()['clients']);
        Ledger::refund($payment, 5900, Ledger::today(), 'r2');
        Ledger::refund($payment, 5900, Ledger::today(), 'r2'); // the same form again
        $this->assertSame([0, 0], [Ledger::money()['net'], Ledger::newClients()['clients']]);
        $this->expectException(ValidationException::class);
        Ledger::refund($payment, 1, Ledger::today(), 'r3');
    }

    public function test_the_same_submission_makes_one_record(): void
    {
        $client = $this->client();
        $data = ['client_id' => $client->id, 'plan_slug' => 'start', 'billing_cycle' => 'monthly', 'amount_cents' => 3900, 'started_on' => Ledger::today(), 'reference' => 'same'];
        Ledger::subscribe($data);
        Ledger::subscribe($data);
        $this->assertSame([1, 1], [Subscription::count(), Payment::count()]);
        $payment = Payment::first();
        Ledger::markPaid($payment, Ledger::today());
        Ledger::markPaid($payment, Ledger::today());
        $this->assertSame(3900, Ledger::money()['received']);
        $this->assertSame(2, Payment::count());

        $admin = $this->user('admin');
        foreach ([1, 2] as $try) {
            $this->actingAs($admin)->post(route('admin.finance.clients.store'), ['name' => 'Двойна', 'reference' => 'form-1'])->assertSessionHasNoErrors();
        }
        $this->assertSame(1, Client::where('name', 'Двойна')->count());
    }

    public function test_new_clients_skip_old_test_and_same_named_are_two(): void
    {
        $this->pay($this->subscribe($this->client(['name' => 'Иван'])));
        $this->pay($this->subscribe($this->client(['name' => 'Иван'])));
        $this->pay($this->subscribe($this->client(['is_existing' => true])));
        $this->pay($this->subscribe($this->client(['is_test' => true])));
        $this->assertSame(2, Ledger::newClients()['clients']);
        $this->assertSame(23700, Ledger::money()['received']); // the old client's money is real, the test one is not
    }

    public function test_funds_take_only_free_money_and_expenses_are_not_counted_twice(): void
    {
        $this->pay($this->subscribe($this->client(), 'yearly', 790));
        Ledger::move('registration', 20000, Ledger::today(), 'f1');
        Ledger::move('advertising', 35000, Ledger::today(), 'f2');
        Ledger::move('advertising', 35000, Ledger::today(), 'f2');
        $this->assertSame([24000, 20000, 35000], [Ledger::available(), Ledger::fundBalance('registration'), Ledger::fundBalance('advertising')]);

        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('admin.finance.expenses'), ['category' => 'Реклама', 'amount' => '100', 'spent_on' => Ledger::today(), 'fund' => 'advertising', 'reference' => 'e1'])->assertSessionHasNoErrors();
        $this->assertSame([24000, 25000], [Ledger::available(), Ledger::fundBalance('advertising')]);

        $this->expectException(ValidationException::class);
        Ledger::move('reserve', 24001, Ledger::today(), 'f3');
    }

    public function test_buyout_ends_the_subscription_and_ending_cancels_future_payments(): void
    {
        $client = $this->client();
        $s = $this->subscribe($client);
        $this->pay($s);
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('admin.finance.payments.store', $client), ['type' => 'buyout', 'amount' => '499', 'due_on' => Ledger::today(), 'subscription_id' => $s->id, 'received' => '1', 'reference' => 'b1'])->assertSessionHasNoErrors();
        $this->assertSame('bought_out', $s->fresh()->status);
        $this->assertSame(0, Payment::where('status', 'expected')->count());
        $this->assertSame(57800, Ledger::money()['received']);
        $this->assertSame(0, Ledger::recurring()['mrr']);
    }

    public function test_the_campaign_lists_yearly_clients_and_the_review_is_capped_at_30_minutes(): void
    {
        $yearly = $this->client(['name' => 'Годишна']);
        $this->pay($this->subscribe($yearly, 'yearly', 790));
        $this->pay($this->subscribe($this->client()));
        $this->assertSame([$yearly->id], array_column(array_column(Ledger::campaign(), 'client'), 'id'));
        $this->assertSame(2, Ledger::newClients()['clients']);

        $admin = $this->user('admin');
        $data = ['bonus_note' => '1. 2. 3.', 'bonus_done_on' => Ledger::today()];
        $this->actingAs($admin)->post(route('admin.finance.bonus', $yearly), $data + ['bonus_minutes' => 31])->assertSessionHasErrors('bonus_minutes');
        $this->actingAs($admin)->post(route('admin.finance.bonus', $yearly), $data + ['bonus_minutes' => 25])->assertSessionHasNoErrors();
        $this->assertSame('done', $yearly->fresh()->bonus_status);
        $this->assertFalse((bool) config('creatium.launch_offer'));
    }

    public function test_only_admins_reach_the_finance_screens_and_changes_are_logged(): void
    {
        $client = $this->client();
        $this->pay($this->subscribe($client));
        foreach (['admin.finance.index', 'admin.finance.clients', 'admin.first-ten'] as $route) {
            $this->actingAs($this->user('developer'))->get(route($route))->assertForbidden();
            $this->actingAs($this->user('admin'))->get(route($route))->assertOk();
        }
        $this->actingAs($this->user('developer'))->post(route('admin.finance.funds'), ['fund' => 'reserve', 'amount' => 1, 'reference' => 'x'])->assertForbidden();
        $this->actingAs($this->user('admin'))->post(route('admin.finance.goals'), ['clients' => 12, 'receipts' => 3000, 'registration' => 200, 'advertising' => 350])->assertSessionHasNoErrors();
        $this->assertSame(12, Goals::get()['clients']);
        $this->assertGreaterThan(0, DB::table('finance_history')->where('subject_type', 'Payment')->where('action', 'updated')->count());
    }
}
