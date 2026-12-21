<?php

use App\Support\Subscription\PlanScope;
use Illuminate\Database\Migrations\Migration;

/** Услугите и лимитите на плановете. Само празните полета, редакциите от админа остават. Връщане няма какво да отмени безопасно. */
return new class extends Migration
{
    public function up(): void
    {
        PlanScope::fill();
    }

    public function down(): void {}
};
