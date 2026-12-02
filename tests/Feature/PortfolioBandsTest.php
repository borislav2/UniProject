<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** /proekti in design G (02.12.2026): a band per real project with a laptop and a phone mock-up that scroll, and the industry strip. */
class PortfolioBandsTest extends TestCase
{
    use RefreshDatabase;

    /** @var string[] */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function image(string $name, int $w, int $h): string
    {
        @mkdir(public_path('uploads/portfolio'), 0775, true);
        $path = public_path("uploads/portfolio/$name");
        $im = imagecreatetruecolor($w, $h);
        imagepng($im, $path);
        $this->files[] = $path;

        return "uploads/portfolio/$name";
    }

    private function project(array $values = []): Project
    {
        $category = Category::firstOrCreate(['name' => 'Уебсайт']);
        $project = new Project();
        $project->forceFill($values + [
            'name' => 'Клиент ЕООД', 'description' => 'Сайт на фирма за услуги.', 'status' => 'Completed', 'is_public' => true, 'website_url' => 'https://www.klient.example/',
            'category_id' => $category->id, 'manager' => 'Борислав', 'start_date' => now()->subMonths(3), 'end_date' => now()->subMonth(),
        ])->save();

        return $project;
    }

    private function visibleText(string $html): string
    {
        $html = preg_replace('#<(script|style)\b.*?</\1>#si', '', $html);

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html)))));
    }

    public function test_a_project_with_full_page_screenshots_gets_a_laptop_and_a_phone_that_scroll(): void
    {
        config(['creatium.design' => 'g']);
        $this->project(['screenshot_full' => $this->image('pb-full.png', 1440, 5000), 'screenshot_mobile' => $this->image('pb-mobile.png', 390, 4000)]);

        $html = $this->get('/proekti')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-g-band'));
        $this->assertSame(1, substr_count($html, 'g-dev-desk'));
        $this->assertSame(1, substr_count($html, 'g-dev-phone'));
        $this->assertSame(2, substr_count($html, 'data-g-scroll'));
        $this->assertMatchesRegularExpression('~class="g-dev g-dev-desk" data-g-dev data-g-kind="desk" data-g-scroll data-g-speed="\d+"~', $html);
        $this->assertMatchesRegularExpression('~class="g-dev g-dev-phone" data-g-dev data-g-kind="phone" data-g-scroll data-g-speed="\d+"~', $html);
        // The boxes keep their ratio before the image loads: the real size of the file is in the markup.
        $this->assertStringContainsString('src="' . asset('uploads/portfolio/pb-full.png') . '"', $html);
        $this->assertStringContainsString('width="1440" height="5000"', $html);
        $this->assertStringContainsString('width="390" height="4000"', $html);
        $this->assertStringContainsString('data-g-toggle', $html);
        // The text is the description and the link, nothing else.
        $this->assertStringContainsString('Сайт на фирма за услуги.', $html);
        $this->assertStringContainsString('href="https://www.klient.example/"', $html);
        $this->assertStringContainsString('klient.example', $html);
        $this->assertStringContainsString('resources/js/g-portfolio.js', file_get_contents(base_path('vite.config.js')));
    }

    public function test_without_the_tall_screenshots_the_old_screenshot_is_shown_static_and_there_is_no_phone(): void
    {
        config(['creatium.design' => 'g']);
        $this->project(['screenshot' => 'images/projects/lasepro-2026-11.webp']);

        $html = $this->get('/proekti')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-g-band'));
        $this->assertSame(1, substr_count($html, 'g-dev-desk'));
        $this->assertSame(0, substr_count($html, 'g-dev-phone'));
        $this->assertSame(0, substr_count($html, 'data-g-scroll'));
        $this->assertStringContainsString('lasepro-2026-11.webp', $html);
        $this->assertStringNotContainsString('g-dev-hint', $html);

        // Only the phone screenshot: the laptop shows the name instead of a broken picture.
        Project::query()->delete();
        $this->project(['screenshot_mobile' => $this->image('pb-only-mobile.png', 390, 3000)]);
        $html = $this->get('/proekti')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'g-dev-phone'));
        $this->assertSame(1, substr_count($html, 'data-g-scroll'));
        $this->assertStringContainsString('g-noimg', $html);
    }

    public function test_the_industry_strip_has_the_ten_sites_and_no_forbidden_words_in_both_languages(): void
    {
        config(['creatium.design' => 'g']);
        $this->project(['screenshot_full' => $this->image('pb-full2.png', 1440, 3000)]);
        $demos = config('creatium.demos');
        $this->assertCount(10, $demos);

        foreach (['/proekti' => 'Идеи за вашия бранш', '/en/projects' => 'Ideas for your industry'] as $url => $heading) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(10, substr_count($html, 'class="g-idea"'), $url);
            $this->assertStringContainsString($heading, $html);
            $this->assertStringContainsString('data-g-strip-track', $html);
            foreach ($demos as $demo) {
                $this->assertStringContainsString(route('demo.show', $demo['slug']), $html);
                $this->assertStringContainsString('images/demos/' . $demo['slug'] . '.webp', $html);
            }
            $this->assertSame(1, substr_count($html, '<h1'));
            // The band comes before the strip and the strip is never called anything but ideas.
            $this->assertLessThan(strpos($html, 'class="g-ideas"'), strpos($html, 'data-g-band'));

            $text = $this->visibleText($html);
            foreach (['демо', 'концепц', 'измислен', 'примерен', 'fictional', 'demo ', 'concept', 'sample'] as $word) {
                $this->assertStringNotContainsString($word, $text, "$url: $word");
            }
            // No dashes in the visible copy of this page (PlainCopyTest covers the rest).
            $this->assertDoesNotMatchRegularExpression('~[–—]| - ~u', $text);
        }
    }

    public function test_without_real_projects_there_is_no_band_and_the_strip_still_shows(): void
    {
        config(['creatium.design' => 'g']);
        $html = $this->get('/proekti')->assertOk()->getContent();
        $this->assertSame(0, substr_count($html, 'data-g-band'));
        $this->assertSame(10, substr_count($html, 'class="g-idea"'));
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_the_admin_form_uploads_and_removes_the_two_screenshots(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'admin')->value('id'));
        $project = $this->project();
        $base = ['name' => 'Клиент ЕООД', 'description' => 'Описание', 'start_date' => '2026-10-01', 'status' => 'Completed', 'manager' => 'Екип', 'category_id' => $project->category_id];

        $this->actingAs($admin)->get("/admin/projects/{$project->id}/edit")->assertOk()
            ->assertSee('Цялата страница, висока снимка. Показва се в рамката и се превърта.');
        $this->actingAs($admin)->get('/admin/projects/create')->assertOk()->assertSee('name="screenshot_mobile"', false);

        $this->actingAs($admin)->put("/admin/projects/{$project->id}", $base + [
            'screenshot_full' => UploadedFile::fake()->image('full.jpg', 800, 3000),
            'screenshot_mobile' => UploadedFile::fake()->image('mobile.jpg', 390, 3000),
        ])->assertRedirect();
        $project->refresh();
        $this->assertMatchesRegularExpression('~^uploads/portfolio/[\w.-]+\.jpe?g$~', $project->screenshot_full);
        $this->assertMatchesRegularExpression('~^uploads/portfolio/[\w.-]+\.jpe?g$~', $project->screenshot_mobile);
        $this->assertNull($project->screenshot);
        $full = public_path($project->screenshot_full);
        $mobile = public_path($project->screenshot_mobile);
        $this->files[] = $full;
        $this->files[] = $mobile;
        $this->assertFileExists($full);

        // An update without files keeps them; a remove checkbox clears one and deletes the file.
        $this->actingAs($admin)->put("/admin/projects/{$project->id}", $base)->assertRedirect();
        $this->assertNotNull($project->fresh()->screenshot_full);
        $this->actingAs($admin)->put("/admin/projects/{$project->id}", $base + ['remove_screenshot_full' => '1'])->assertRedirect();
        $this->assertNull($project->fresh()->screenshot_full);
        $this->assertNotNull($project->fresh()->screenshot_mobile);
        $this->assertFileDoesNotExist($full);
    }
}
