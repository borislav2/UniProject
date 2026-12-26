<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\Content;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Опростяване на админа (само показване): български проверки, форма на статията, меню на бранд, имейли, текстове. */
class AdminSimplifyTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $profile = 'all', string $name = 'Тест Човек'): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['name' => $name, 'profile' => $profile]);
        $user->roles()->attach(Role::where('slug', 'admin')->value('id'));

        return $user;
    }

    public function test_validation_errors_in_the_admin_are_in_bulgarian(): void
    {
        $this->actingAs($this->person());

        $this->post('/admin/projects', [])
            ->assertSessionHasErrors([
                'category_id' => 'Полето категория е задължително.',
                'name' => 'Полето име е задължително.',
                'start_date' => 'Полето начална дата е задължително.',
            ]);
    }

    public function test_english_validation_messages_stay_english_on_the_english_site(): void
    {
        app()->setLocale('en');
        $this->assertSame('The email field is required.', validator([], ['email' => 'required'])->errors()->first() ?: validator([], ['email' => 'required'])->messages()->first());
    }

    public function test_the_help_block_is_collapsed_by_default(): void
    {
        $html = $this->actingAs($this->person())->get('/admin/dnes')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<details class="adm-help" data-adm-help="[^"]+">/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-adm-help="[^"]+"\s+open/', $html);
    }

    public function test_brand_menu_has_finance_and_seo_and_the_new_button_is_not_hidden_on_phone(): void
    {
        $html = $this->actingAs($this->person('brand', 'Мария'))->get('/admin/dnes')->assertOk()->getContent();
        $nav = substr($html, strpos($html, 'class="adm-nav"'));
        $main = substr($nav, 0, strpos($nav, 'adm-side-foot'));

        $this->assertStringContainsString('Финанси', $main);
        $this->assertStringContainsString('href="' . route('admin.seo.index') . '"', $main);
        $this->assertStringContainsString('href="' . route('admin.finance.index') . '"', $main);
        $this->assertStringNotContainsString('adm-menu adm-hide-sm" data-adm-menu>' . "\n" . '                    <summary class="adm-btn sm adm-new"', $html);
        $this->assertStringContainsString('adm-new', $html);
    }

    public function test_the_post_form_has_the_publishing_choice_and_a_collapsed_seo_panel(): void
    {
        $user = $this->person();
        $this->actingAs($user);

        $new = $this->get('/admin/posts/create')->assertOk();
        $new->assertSee('Публикувай сега')->assertSee('Насрочи за…')->assertSee('Утре 09:00')->assertSee('Следващия понеделник 09:00')
            ->assertSee('Заглавие в Google (Meta Title)')->assertSee('Описание в Google (Meta Description)')
            ->assertSee('Заглавие при споделяне (Open Graph)')->assertSee('Каноничен адрес (Canonical)')
            ->assertSee('Допълнителни настройки за споделяне')->assertSee('data-savebar', false);
        $this->assertMatchesRegularExpression('/<input type="radio" data-pub-radio value="draft" checked>/', $new->getContent());
        $this->assertDoesNotMatchRegularExpression('/<details class="sx-panel"[^>]*\bopen\b/', $new->getContent());

        $draft = Post::create(['status' => 'draft', 'title' => ['bg' => 'Чернова'], 'slug' => ['bg' => 'chernova']]);
        $now = Post::create(['status' => 'published', 'published_at' => now()->subDay(), 'title' => ['bg' => 'Излязла'], 'slug' => ['bg' => 'izlyazla']]);
        $later = Post::create(['status' => 'published', 'published_at' => now()->addDays(3), 'title' => ['bg' => 'Насрочена'], 'slug' => ['bg' => 'nasrochena']]);

        foreach ([[$draft, 'draft'], [$now, 'now'], [$later, 'schedule']] as [$post, $mode]) {
            $html = $this->get("/admin/posts/{$post->id}/edit")->assertOk()->getContent();
            $this->assertStringContainsString('data-initial-mode="' . $mode . '"', $html);
            $this->assertMatchesRegularExpression('/<input type="radio" data-pub-radio value="' . $mode . '" checked>/', $html);
        }
    }

    public function test_the_seo_panel_opens_when_it_has_an_error(): void
    {
        $this->actingAs($this->person());

        $html = $this->from('/admin/posts/create')->followingRedirects()->post('/admin/posts', [
            'status' => 'draft', 'title' => ['bg' => 'Тест'], 'meta_title' => ['bg' => str_repeat('а', 130)],
        ])->getContent();

        $this->assertMatchesRegularExpression('/<details class="sx-panel" data-panel="bg"\s+open/', $html);
    }

    public function test_the_post_form_still_saves_draft_now_and_scheduled_with_the_same_fields(): void
    {
        $this->actingAs($this->person());

        // Чернова: status = draft, без дата.
        $this->post('/admin/posts', ['status' => 'draft', 'published_at' => '', 'title' => ['bg' => 'Първа чернова']])->assertSessionHasNoErrors();
        $draft = Post::where('title->bg', 'Първа чернова')->firstOrFail();
        $this->assertSame('draft', $draft->status);
        $this->assertNull($draft->published_at);

        // Публикувай сега: published и празна дата (сървърът слага „сега“).
        $this->post('/admin/posts', ['status' => 'published', 'published_at' => '', 'title' => ['bg' => 'Публикувана веднага']])->assertSessionHasNoErrors();
        $now = Post::where('title->bg', 'Публикувана веднага')->firstOrFail();
        $this->assertSame('published', $now->status);
        $this->assertNotNull($now->published_at);
        $this->assertFalse($now->published_at->isFuture());

        // Насрочи: published и избраната дата (datetime-local).
        $when = now()->addDays(2)->setTime(9, 0);
        $this->post('/admin/posts', ['status' => 'published', 'published_at' => $when->format('Y-m-d\TH:i'), 'title' => ['bg' => 'Насрочена статия']])->assertSessionHasNoErrors();
        $later = Post::where('title->bg', 'Насрочена статия')->firstOrFail();
        $this->assertSame('published', $later->status);
        $this->assertSame($when->format('Y-m-d H:i'), $later->published_at->format('Y-m-d H:i'));
        $this->assertTrue($later->published_at->isFuture());
    }

    public function test_the_new_project_form_has_sensible_defaults_and_groups(): void
    {
        $user = $this->person('all', 'Борислав Костадинов');
        Category::create(['name' => 'Уебсайт', 'description' => 'x']);
        $lead = Category::create(['name' => 'Ново запитване', 'description' => 'x']);

        $html = $this->actingAs($user)->get('/admin/projects/create')->assertOk()->getContent();

        $this->assertStringContainsString('value="Борислав Костадинов"', $html);
        $this->assertStringContainsString('value="' . now()->format('Y-m-d') . '"', $html);
        $this->assertMatchesRegularExpression('/<option value="' . $lead->id . '" selected>/', $html);
        $this->assertMatchesRegularExpression('/<option value="Planning" selected>/', $html);
        $this->assertStringContainsString('Основно', $html);
        $this->assertDoesNotMatchRegularExpression('/<details class="sx-panel mt-8"\s+open/', $html);

        // Грешка в „Подробности“ ги отваря.
        $html = $this->post('/admin/projects', ['name' => 'X', 'description' => 'd', 'start_date' => '2026-11-30', 'status' => 'Planning', 'manager' => 'M', 'category_id' => $lead->id, 'website_url' => 'не-е-адрес'])->assertSessionHasErrors('website_url');
        $html = $this->followingRedirects()->from('/admin/projects/create')->post('/admin/projects', ['name' => 'X', 'description' => 'd', 'start_date' => '2026-11-30', 'status' => 'Planning', 'manager' => 'M', 'category_id' => $lead->id, 'website_url' => 'не-е-адрес'])->getContent();
        $this->assertMatchesRegularExpression('/<details class="sx-panel mt-8"\s+open/', $html);
    }

    public function test_email_prefill_uses_the_person_not_the_project_name(): void
    {
        $this->actingAs($this->person());
        $category = Category::create(['name' => 'Ново запитване', 'description' => 'x']);
        $base = ['description' => 'd', 'start_date' => now(), 'status' => 'Planning', 'manager' => 'M', 'category_id' => $category->id, 'client_email' => 'k@example.com'];

        $client = Project::create($base + ['name' => 'Сайт за ресторант Лозата']);
        $html = $this->get("/admin/emails/inquiry-reply?project={$client->id}")->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/name="data\[client_name\]"\s+type="text"\s+value=""/', $html);
        $this->assertStringNotContainsString('value="Сайт за ресторант Лозата"', $html);

        $lead = Project::create($base + ['name' => 'Запитване от Мария Петрова']);
        $html = $this->get("/admin/emails/inquiry-reply?project={$lead->id}")->assertOk()->getContent();
        $this->assertStringContainsString('value="Мария Петрова"', $html);
    }

    public function test_email_templates_have_the_right_type_labels_and_only_the_first_group_is_open(): void
    {
        $this->actingAs($this->person());

        $html = $this->get('/admin/emails')->assertOk()->getContent();
        foreach (['Отчет', 'Демо', 'Оферта', 'Отговор'] as $label) {
            $this->assertMatchesRegularExpression('/>\s*' . $label . '\s*<\/span>/u', $html, $label);
        }
        $this->assertDoesNotMatchRegularExpression('/>\s*Първи отговор\s*<\/span>/u', $html);

        $html = $this->get('/admin/emails/offer-active')->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('/<details class="rounded-lg border border-gray-200"\s+open/', $html));
        $this->assertStringContainsString('попълнени)', $html);
    }

    public function test_every_content_field_has_a_label_and_nothing_says_new_design(): void
    {
        $missing = [];
        $walk = function ($value, string $path) use (&$walk, &$missing) {
            if (! is_array($value)) {
                return;
            }
            if (array_is_list($value)) {
                if ($value && is_array($value[0])) {
                    $walk($value[0], $path . '.0');
                }

                return;
            }
            foreach ($value as $key => $child) {
                if (! isset(Content::FIELD_LABELS[$key]) && $key !== 'icon') {
                    $missing[] = "$path.$key";
                }
                $walk($child, "$path.$key");
            }
        };
        foreach (array_keys(Content::BLOCKS) as $block) {
            $walk(config("creatium.$block"), $block);
        }
        $this->assertSame([], $missing, 'Fields without a label in Content::FIELD_LABELS');

        foreach (Content::FIELD_LABELS as $key => $label) {
            $this->assertStringNotContainsString('Нов дизайн', $label, $key);
        }
    }

    public function test_content_list_shows_changed_dates_and_site_links_and_old_fields_are_grouped(): void
    {
        $this->actingAs($this->person());

        $html = $this->get('/admin/content')->assertOk()->getContent();
        $this->assertStringContainsString('Променено', $html);
        $this->assertStringContainsString('по подразбиране', $html);
        $this->assertStringContainsString('Виж на сайта', $html);

        $html = $this->get('/admin/content/home_hero')->assertOk()->assertSee('Текст под заглавието (по желание, празно = не се показва)')->getContent();
        $this->assertStringNotContainsString('>g_highlight<', $html);

        $this->get('/admin/content/home_trust')->assertOk()->assertSee('Стар дизайн (резервен)');
    }

    public function test_technical_hints_are_one_plain_sentence_with_the_command_collapsed(): void
    {
        $this->actingAs($this->person());

        $html = $this->get('/admin/posts')->assertOk()->getContent();
        $this->assertStringContainsString('Питайте Борислав', $html);
        $this->assertStringContainsString('За този, който настройва сървъра', $html);
        $this->assertStringContainsString('creatium:facebook-connect', $html);

        $this->get('/admin/zdrave')->assertOk()->assertSee('За този, който настройва сървъра');
    }

    public function test_today_shows_scheduled_and_drafts_as_two_counts(): void
    {
        $this->actingAs($this->person('brand', 'Мария'));
        Post::create(['status' => 'draft', 'title' => ['bg' => 'Ч1'], 'slug' => ['bg' => 'ch1']]);
        Post::create(['status' => 'published', 'published_at' => now()->addDay(), 'title' => ['bg' => 'Н1'], 'slug' => ['bg' => 'n1']]);

        $this->get('/admin/dnes')->assertOk()->assertSee('1 насрочени')->assertSee('1 чернови');
    }
}
