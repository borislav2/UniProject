<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Избраният план в запитването (само добавя) и примерни изречения „за кого е“ за новите планове, ако още са празни. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('plan_slug', 40)->nullable();
            $table->string('billing_cycle', 10)->nullable();
            $table->string('price_catalog', 20)->nullable();
        });

        foreach ([
            'start' => ['За самостоятелен специалист, който иска да покаже услугите си и да получава запитвания.', 'For a sole professional who wants to show their services and receive enquiries.'],
            'business' => ['За фирма с няколко услуги, която има нужда от отделни страници, текстове и примери за работа.', 'For a company with several services that needs separate pages, copy and examples of work.'],
            'pro' => ['За бизнес, който публикува редовно и иска текуща SEO поддръжка.', 'For a business that publishes regularly and wants ongoing SEO care.'],
        ] as $slug => [$bg, $en]) {
            DB::table('plans')->where('slug', $slug)->whereNull('audience')->update(['audience' => json_encode(['bg' => $bg, 'en' => $en], JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['plan_slug', 'billing_cycle', 'price_catalog']);
        });
    }
};
