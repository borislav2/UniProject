<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TodayNowCardTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $profile, string $name = 'Владимир'): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => $name, 'profile' => $profile]);
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));

        return $user;
    }

    private function lead(string $name, $nextAt, string $step): Project
    {
        $this->seed(CategorySeeder::class);

        return Project::create([
            'name' => $name, 'description' => 'x', 'start_date' => now(), 'status' => 'Planning', 'manager' => 'x',
            'category_id' => \App\Models\Category::value('id'), 'source' => 'website', 'stage' => 'contacted',
            'read_at' => now(), 'next_action' => $step, 'next_action_at' => $nextAt,
        ]);
    }

    private function card(string $html): string
    {
        $this->assertSame(1, substr_count($html, 'data-now'));
        preg_match('/<section class="td-now" data-now.*?<\/section>/s', $html, $m);

        return $m[0] ?? '';
    }

    public function test_overdue_next_step_comes_before_a_later_one(): void
    {
        // Днешната е създадена първа, за да се види, че редът не е по id.
        $this->lead('Днешна Фирма', now('Europe/Sofia')->endOfDay()->subMinute()->utc(), 'Обадете се');
        $this->lead('Закъсняла Фирма', now()->subDays(3), 'Пратете оферта');

        $card = $this->card($this->actingAs($this->person('sales'))->get('/admin/dnes')->assertOk()->getContent());

        $this->assertStringContainsString('Какво да направя сега', $card);
        $overdue = strpos($card, 'Закъсняла Фирма');
        $today = strpos($card, 'Днешна Фирма');
        $this->assertNotFalse($overdue);
        $this->assertNotFalse($today);
        $this->assertLessThan($today, $overdue);
        $this->assertStringContainsString('Просрочена стъпка', $card);
        $this->assertStringContainsString('Стъпка днес', $card);
        $this->assertStringContainsString('href=', $card);
    }

    public function test_card_lists_at_most_five_items(): void
    {
        foreach (range(1, 8) as $i) {
            $this->lead("Фирма номер $i", now()->subDays($i), 'Свържете се');
        }

        $card = $this->card($this->actingAs($this->person('sales'))->get('/admin/dnes')->assertOk()->getContent());

        $this->assertSame(5, substr_count($card, '<li class="t'));
        // Най-старата просрочена е първа.
        $this->assertLessThan(strpos($card, 'Фирма номер 7'), strpos($card, 'Фирма номер 8'));
    }

    public function test_empty_state_is_one_calm_line(): void
    {
        $card = $this->card($this->actingAs($this->person('sales'))->get('/admin/dnes')->assertOk()->getContent());

        $this->assertStringContainsString('Нищо спешно в момента', $card);
        $this->assertStringNotContainsString('<li', $card);
    }

    public function test_card_follows_the_profile_of_the_viewed_person(): void
    {
        $this->lead('Закъсняла Фирма', now()->subDays(3), 'Пратете оферта');

        // Брандът не вижда блокове за запитвания, затова картата му е спокойна.
        $brand = $this->person('brand', 'Мария');
        $card = $this->card($this->actingAs($brand)->get('/admin/dnes')->assertOk()->getContent());
        $this->assertStringNotContainsString('Закъсняла Фирма', $card);
        $this->assertStringContainsString('Нищо спешно', $card);

        // Таб на търговеца показва неговата карта.
        $sales = $this->person('sales', 'Владимир');
        $card = $this->card($this->actingAs($brand)->get('/admin/dnes?user=' . $sales->id)->assertOk()->getContent());
        $this->assertStringContainsString('Закъсняла Фирма', $card);
    }

    public function test_brand_card_flags_a_post_going_out_today_without_a_cover(): void
    {
        \App\Models\Post::create([
            'title' => ['bg' => 'Излиза днес без корица'], 'slug' => ['bg' => 'izliza-dnes'], 'status' => 'published',
            'published_at' => now()->addMinutes(2),
        ]);
        // Само ако още е днес по София след две минути.
        if (! now('Europe/Sofia')->addMinutes(2)->isSameDay(now('Europe/Sofia'))) {
            $this->markTestSkipped('Midnight edge.');
        }

        $card = $this->card($this->actingAs($this->person('brand', 'Мария'))->get('/admin/dnes')->assertOk()->getContent());
        $this->assertStringContainsString('Излиза днес без корица', $card);
        $this->assertStringContainsString('без корица', $card);
        $this->assertStringContainsString('Добави корица', $card);
    }
}
