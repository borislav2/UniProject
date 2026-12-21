<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Финансов модул (само добавя; `client_payments` и Абонаменти остават както са). Сумите са в евроцентове.
 * `reference` е уникален навсякъде: повторно изпратена форма не прави втори запис. Плащане не се трие: отменя се очакваното,
 * а получените пари се връщат с възстановяване.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id(); // постоянният клиентски идентификатор
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_existing')->default(false); // клиент отпреди новите планове
            $table->boolean('is_test')->default(false);
            $table->string('bonus_status', 10)->default('pending');
            $table->date('bonus_done_on')->nullable();
            $table->unsignedSmallInteger('bonus_minutes')->nullable();
            $table->text('bonus_note')->nullable();
            $table->string('reference', 64)->unique();
            $table->timestamps();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_slug', 40);
            $table->string('billing_cycle', 10);
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('EUR');
            $table->date('started_on');
            $table->unsignedTinyInteger('min_term_months')->default(12);
            $table->string('status', 12)->default('active'); // active, ended, bought_out
            $table->date('ended_on')->nullable();
            $table->string('reference', 64)->unique();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->string('type', 12); // subscription, one_off, buyout
            $table->string('billing_cycle', 10); // monthly, yearly, once
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('EUR');
            $table->string('status', 10)->default('expected'); // expected, paid, cancelled
            $table->date('due_on')->nullable();
            $table->date('received_on')->nullable();
            $table->boolean('is_test')->default(false);
            $table->string('note')->nullable();
            $table->string('reference', 64)->unique();
            $table->timestamps();
            $table->index(['status', 'due_on']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->date('refunded_on');
            $table->string('note')->nullable();
            $table->string('reference', 64)->unique();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('category', 40);
            $table->unsignedInteger('amount_cents');
            $table->date('spent_on');
            $table->string('fund', 20)->nullable(); // когато разходът е платен от фонд
            $table->string('note')->nullable();
            $table->boolean('is_test')->default(false);
            $table->string('reference', 64)->unique();
            $table->timestamps();
        });

        Schema::create('fund_moves', function (Blueprint $table) {
            $table->id();
            $table->string('fund', 20);
            $table->integer('amount_cents'); // плюс захранва фонда, минус връща в свободните
            $table->date('moved_on');
            $table->string('note')->nullable();
            $table->string('reference', 64)->unique();
            $table->timestamps();
        });

        Schema::create('finance_history', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->string('action', 10);
            $table->json('changes');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['finance_history', 'fund_moves', 'expenses', 'refunds', 'payments', 'subscriptions'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
        });
        Schema::dropIfExists('clients');
    }
};
