<?php

use App\Support\StarterBlogPosts;
use Illuminate\Database\Migrations\Migration;

// The news articles of the week 07.12 to 13.12.2026 were checked against their sources (06.12.2026) and several claims were
// corrected or removed. Posts already imported by 2026_12_06_000001 get the corrected text per language and field, only where the
// stored text is still exactly the earlier one (kept in database/data/blog-previous), so an owner's edit is never overwritten.
// updated_at is not touched (the posts are not published yet, and the timestamps rule applies). Skipped in tests.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        StarterBlogPosts::correctNews();
    }

    public function down(): void
    {
    }
};
