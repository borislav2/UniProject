<?php

use App\Support\Seo\IcpKeywords2026;
use Illuminate\Database\Migrations\Migration;

// The 30 buying intent phrases of tools/blog/ICP-KEYWORDS.md go into the keyword tracker (SEO, Ключови думи).
// Only phrases that are not there yet are added; nothing existing changes. Skipped in tests (the logic is tested directly).
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        IcpKeywords2026::apply();
    }

    public function down(): void
    {
    }
};
