<?php

use App\Support\FinalCopy2027;
use Illuminate\Database\Migrations\Migration;

// Финалните текстове на публичния сайт (02.01.2027). Вижте App\Support\FinalCopy2027.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        FinalCopy2027::apply();
    }

    public function down(): void
    {
        // Старите стойности са в `<ключ>:backup-2027-01-02`.
    }
};
