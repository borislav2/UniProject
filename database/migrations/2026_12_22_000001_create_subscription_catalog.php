<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Абонаментен модел: каталог с плановете, фирмени данни и снимка на изпратените оферти. Само добавя, нищо съществуващо не се променя.
 * Плановете се създават с потвърдените от собственика цени; сайтът ги показва само при CREATIUM_CATALOG=2027. Услугите и лимитите остават празни.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 80);
            $table->unsignedInteger('monthly')->nullable();
            $table->unsignedInteger('yearly')->nullable();
            $table->unsignedTinyInteger('yearly_months')->default(10);
            $table->unsignedInteger('buyout_price')->nullable();
            $table->unsignedTinyInteger('min_term_months')->default(12);
            $table->boolean('is_custom')->default(false);
            $table->boolean('price_from')->default(false); // цената е начална („от“)
            $table->boolean('is_recommended')->default(false);
            $table->boolean('is_public')->default(true);
            $table->boolean('email_forwarding')->default(false);
            $table->json('audience')->nullable();
            $table->json('features')->nullable();
            $table->json('limits')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        $now = now();
        foreach ([
            ['start', 'Start', 39, 249, false, false, 1],
            ['business', 'Business', 79, 499, false, true, 2],
            ['pro', 'Pro', 149, 899, false, true, 3],
            ['enterprise', 'Enterprise', null, null, true, false, 4],
        ] as [$slug, $name, $monthly, $buyout, $custom, $email, $sort]) {
            DB::table('plans')->insert([
                'slug' => $slug, 'name' => $name, 'monthly' => $monthly, 'buyout_price' => $buyout, 'is_custom' => $custom, 'price_from' => ! $custom,
                'email_forwarding' => $email, 'sort' => $sort, 'is_recommended' => $slug === 'business', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        Schema::create('company_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('legal_name')->nullable();
            $table->string('eik', 13)->nullable();
            $table->string('vat_number', 20)->nullable();
            $table->string('vat_status', 20)->default('undetermined');
            $table->string('address', 500)->nullable();
            $table->string('representative')->nullable();
            $table->text('iban')->nullable();
            $table->string('bank')->nullable();
            $table->string('invoice_prefix', 10)->nullable();
            $table->unsignedBigInteger('invoice_next_number')->nullable();
            $table->unsignedSmallInteger('payment_term_days')->nullable();
            $table->string('invoice_note', 1000)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('client_offers', function (Blueprint $table) {
            $table->json('snapshot')->nullable()->after('data');
        });
    }

    public function down(): void
    {
        Schema::table('client_offers', function (Blueprint $table) {
            $table->dropColumn('snapshot');
        });
        Schema::dropIfExists('company_profiles');
        Schema::dropIfExists('plans');
    }
};
