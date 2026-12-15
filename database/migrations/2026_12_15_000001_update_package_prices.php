<?php

use App\Support\PackagePrices2026;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        PackagePrices2026::apply();
    }

    public function down(): void
    {
        // Keep subsequent edits. Original blocks are saved under :backup-2026-12-15.
    }
};
