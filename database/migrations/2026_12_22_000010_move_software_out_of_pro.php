<?php

use App\Support\ProSoftware2027;
use Illuminate\Database\Migrations\Migration;

/** Софтуерът не е част от Pro Ускорение. Само точни стари текстове в админ записа, с копие; в тестовете се пропуска. */
return new class extends Migration
{
    public function up(): void
    {
        if (! app()->runningUnitTests()) {
            ProSoftware2027::apply();
        }
    }

    public function down(): void {}
};
