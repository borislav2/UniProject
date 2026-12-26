<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BlogCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $profile = 'brand'): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => 'Мария', 'profile' => $profile]);
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));

        return $user;
    }

    /** Статия в даден ден (по София) и час. */
    private function makePost(string $title, string $status, $day, string $time = '10:00', array $extra = []): Post
    {
        [$h, $m] = explode(':', $time);
        $at = $day->copy()->setTimezone('Europe/Sofia')->setTime((int) $h, (int) $m)->utc();

        $post = Post::create($extra + [
            'title' => ['bg' => $title], 'slug' => ['bg' => str()->slug($title . rand(1000, 9999))],
            'status' => $status, 'published_at' => $at,
        ]);
        // Стара дата на промяна, за да се види дали календарът я мърда.
        DB::table('posts')->where('id', $post->id)->update(['updated_at' => '2026-01-05 08:00:00']);

        return $post->fresh();
    }

    private function sofiaDay(int $plus)
    {
        return now('Europe/Sofia')->addDays($plus)->startOfDay();
    }

    public function test_page_renders_with_navigation_and_gap_warning(): void
    {
        $this->actingAs($this->person())->get('/admin/blog/kalendar')->assertOk()
            ->assertSee('Календар на блога')->assertSee('Днес')->assertSee('Предишен месец')->assertSee('Следващ месец')
            ->assertSee('от следващите 14 дни са без статия', false)->assertSee('Няма статия');

        $this->actingAs($this->person())->get('/admin/blog/kalendar?m=2026-02')->assertOk()->assertSee('февруари 2026');
        // Невалиден месец пада върху текущия.
        $this->actingAs($this->person())->get('/admin/blog/kalendar?m=nope')->assertOk();
    }

    public function test_scheduled_post_is_shown_on_its_day_and_the_day_is_not_a_gap(): void
    {
        $day = $this->sofiaDay(3);
        $this->makePost('Насрочена за четвъртък', 'published', $day, '10:30');

        $html = $this->actingAs($this->person())->get('/admin/blog/kalendar?m=' . $day->format('Y-m'))->assertOk()->getContent();

        preg_match('/data-day="' . $day->toDateString() . '".*?(?=data-day=|cal-agenda)/s', $html, $cell);
        $this->assertNotEmpty($cell);
        $this->assertStringContainsString('Насрочена за четвъртък', $cell[0]);
        $this->assertStringContainsString('10:30', $cell[0]);
        $this->assertStringContainsString('Насрочена', $cell[0]);
        $this->assertStringContainsString('draggable="true"', $cell[0]);
        $this->assertStringNotContainsString(' gap', explode('>', $cell[0], 2)[0]);
        $this->assertStringContainsString('<b data-gap-count>13</b>', $html);
    }

    public function test_published_posts_are_not_draggable_and_drafts_with_a_date_are(): void
    {
        $past = $this->sofiaDay(-1);
        $this->makePost('Вече публикувана', 'published', $past, '09:00');
        $this->makePost('Чернова с дата', 'draft', $this->sofiaDay(2), '11:00');

        $html = $this->actingAs($this->person())->get('/admin/blog/kalendar?m=' . $past->format('Y-m'))->assertOk()->getContent();
        $this->assertStringContainsString('Вече публикувана', $html);
        preg_match('/<a [^>]*data-kind="published"[^>]*>/', $html, $m);
        $this->assertStringNotContainsString('draggable', $m[0]);

        $draftMonth = $this->actingAs($this->person())->get('/admin/blog/kalendar?m=' . $this->sofiaDay(2)->format('Y-m'))->getContent();
        preg_match('/<a [^>]*data-kind="draft"[^>]*>/', $draftMonth, $d);
        $this->assertStringContainsString('draggable="true"', $d[0]);
        $this->assertStringContainsString('Чернова', $draftMonth);
    }

    public function test_category_colour_and_calendar_links(): void
    {
        $cat = PostCategory::create(['name' => ['bg' => 'Сайтове'], 'slug' => ['bg' => 'sajtove']]);
        $this->makePost('С категория', 'published', $this->sofiaDay(1), '10:00', ['post_category_id' => $cat->id]);

        $user = $this->person();
        $this->actingAs($user)->get('/admin/blog/kalendar?m=' . $this->sofiaDay(1)->format('Y-m'))->assertOk()
            ->assertSee('cal-c0', false)->assertSee('Сайтове');
        $this->actingAs($user)->get('/admin/posts')->assertOk()->assertSee('/admin/blog/kalendar', false);
        // The menu has one item „Блог“ (owners, 26.12.2026); the calendar is a tab on it.
        $this->actingAs($user)->get('/admin/dnes')->assertOk()->assertSee(route('admin.posts.index'), false)->assertDontSee('Календар на блога');
    }

    public function test_dragging_a_scheduled_post_changes_only_published_at_and_keeps_time_and_updated_at(): void
    {
        $post = $this->makePost('Местим я', 'published', $this->sofiaDay(3), '10:30');
        $target = $this->sofiaDay(6)->toDateString();

        $this->actingAs($this->person())->patchJson('/admin/blog/kalendar/' . $post->id, ['date' => $target])
            ->assertOk()->assertJson(['ok' => true, 'time' => '10:30']);

        $fresh = Post::find($post->id);
        $at = $fresh->published_at->copy()->timezone('Europe/Sofia');
        $this->assertSame($target, $at->toDateString());
        $this->assertSame('10:30', $at->format('H:i'));
        $this->assertSame($post->updated_at->toDateTimeString(), $fresh->updated_at->toDateTimeString());
        $this->assertSame('published', $fresh->status);
        $this->assertSame($post->title, $fresh->title);
    }

    public function test_a_draft_can_be_moved(): void
    {
        $post = $this->makePost('Чернова', 'draft', $this->sofiaDay(1), '08:15');
        $target = $this->sofiaDay(9)->toDateString();

        $this->actingAs($this->person())->patchJson('/admin/blog/kalendar/' . $post->id, ['date' => $target])->assertOk();

        $fresh = Post::find($post->id);
        $this->assertSame($target, $fresh->published_at->copy()->timezone('Europe/Sofia')->toDateString());
        $this->assertSame('draft', $fresh->status);
        $this->assertSame('2026-01-05 08:00:00', $fresh->updated_at->toDateTimeString());
    }

    public function test_published_past_posts_are_refused(): void
    {
        $post = $this->makePost('Стара', 'published', $this->sofiaDay(-5), '10:00');
        $before = $post->published_at->toDateTimeString();

        $this->actingAs($this->person())->patchJson('/admin/blog/kalendar/' . $post->id, ['date' => $this->sofiaDay(4)->toDateString()])
            ->assertStatus(422)->assertJson(['ok' => false]);

        $this->assertSame($before, Post::find($post->id)->published_at->toDateTimeString());
    }

    public function test_a_scheduled_post_cannot_be_moved_into_the_past(): void
    {
        $post = $this->makePost('Насрочена', 'published', $this->sofiaDay(3), '10:00');
        $before = $post->published_at->toDateTimeString();

        $this->actingAs($this->person())->patchJson('/admin/blog/kalendar/' . $post->id, ['date' => $this->sofiaDay(-2)->toDateString()])
            ->assertStatus(422)->assertJson(['ok' => false]);

        $this->assertSame($before, Post::find($post->id)->published_at->toDateTimeString());
    }

    public function test_move_needs_a_valid_date_and_a_logged_in_admin(): void
    {
        $post = $this->makePost('Насрочена', 'published', $this->sofiaDay(3));

        $this->patchJson('/admin/blog/kalendar/' . $post->id, ['date' => $this->sofiaDay(5)->toDateString()])->assertUnauthorized();
        $this->actingAs($this->person())->patchJson('/admin/blog/kalendar/' . $post->id, ['date' => 'утре'])->assertStatus(422);
    }
}
