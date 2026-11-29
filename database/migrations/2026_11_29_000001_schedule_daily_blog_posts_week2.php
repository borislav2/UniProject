<?php

use App\Support\StarterBlogPosts;
use Illuminate\Database\Migrations\Migration;

// Owners (22.11.2026): three articles a day. The second week (30.11 to 06.12.2026) comes from
// database/data/daily-2026-11-30-{a,b,c}.php with the English texts in database/data/en/{Bulgarian slug}.md.
// import() creates both languages and sets the cover (public/images/blog/{slug}.webp); every post has its own
// publish_at (Sofia time) and shows by itself when the time comes. Posts that already exist (by Bulgarian slug)
// are never touched, and fillCovers() only fills a blank cover. Skipped in tests.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        foreach (['a', 'b', 'c'] as $part) {
            $file = "daily-2026-11-30-$part.php";
            if (is_file(database_path("data/$file"))) {
                StarterBlogPosts::import(file: $file);
                StarterBlogPosts::fillCovers($file);
            }
        }
    }

    public function down(): void
    {
    }
};
