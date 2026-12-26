<?php

use App\Support\StarterBlogPosts;
use Illuminate\Database\Migrations\Migration;

// Пет статии за 2027 (database/data/articles-2027.php), български и английски, една на ден от 27 до 31.12.2026 в 11:00 софийско време.
// Съществуващи статии (по български адрес) не се пипат, а корица се слага само при празно поле. Пропуска се в тестовете.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        StarterBlogPosts::import(file: 'articles-2027.php');
        StarterBlogPosts::fillCovers('articles-2027.php');
    }

    public function down(): void
    {
    }
};
