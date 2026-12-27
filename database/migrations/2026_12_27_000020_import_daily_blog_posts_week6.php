<?php

use App\Support\StarterBlogPosts;
use Illuminate\Database\Migrations\Migration;

/**
 * Седмица 6 (28.12.2026 до 03.01.2027), по три статии на ден в 09:00, 13:00 и 18:00 софийско време, на български и английски.
 * Съществуващи статии (по български адрес) не се пипат, корица се слага само в празно поле. Пропуска се в тестовете.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        foreach (['a', 'b', 'c'] as $slot) {
            StarterBlogPosts::import(file: "daily-2026-12-28-$slot.php");
            StarterBlogPosts::fillCovers("daily-2026-12-28-$slot.php");
        }
    }

    public function down(): void {}
};
