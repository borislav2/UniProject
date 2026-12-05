<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Онлайн офертата (ADMIN-PLAN 2.1): една снимка на изпратената оферта + следене на отварянията, приемането и въпроса. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_offers', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_email_id')->nullable()->constrained('client_emails')->nullOnDelete();
            $table->string('locale', 5)->default('bg');
            $table->string('template', 40)->nullable();
            $table->unsignedSmallInteger('package_index')->nullable();
            $table->string('package_name')->nullable();
            $table->string('client_name')->nullable();
            $table->string('business')->nullable();
            // Снимка на цените от писмото: месечна и годишна (евро), „от“ при цена по оферта.
            $table->unsignedInteger('monthly')->nullable();
            $table->unsignedInteger('yearly')->nullable();
            $table->boolean('price_from')->default(false);
            $table->string('price_text')->nullable();
            $table->date('valid_until')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('first_opened_at')->nullable();
            $table->timestamp('last_opened_at')->nullable();
            $table->unsignedInteger('open_count')->default(0);
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('question_at')->nullable();
            $table->timestamps();

            $table->index('project_id');
            $table->index('client_email_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_offers');
    }
};
