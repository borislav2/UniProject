<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * История на обажданията (21.12.2026): един ред за всеки опит, за да не се губи нищо, когато бизнесът бъде набран отново.
 * Старият статус на обаждането (outreach_calls.status) остава и върви по опашката. Тук се пазят резултатът, възражението
 * или етапът, бележката и датата на следващото действие. За вече направените обаждания се записва по един
 * ред със знак legacy (само ако бизнесът има записано време на обаждане), за да има анализът откъде да започне.
 */
return new class extends Migration
{
    private const LEGACY = ['no_answer' => 'no_answer', 'interested' => 'interested', 'not_interested' => 'not_interested', 'client' => 'won'];

    private const KINDS = ['no_answer' => 'result', 'interested' => 'stage', 'not_interested' => 'objection', 'won' => 'stage'];

    public function up(): void
    {
        Schema::create('outreach_call_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('outreach_call_id')->constrained('outreach_calls')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('outcome', 30);
            $t->string('kind', 12); // result | objection | stage
            $t->text('note')->nullable();
            $t->date('next_action_on')->nullable();
            $t->boolean('legacy')->default(false);
            $t->timestamp('created_at')->nullable();

            $t->index(['outreach_call_id', 'created_at']);
            $t->index(['outcome', 'created_at']);
        });

        $now = now();
        DB::table('outreach_calls')->whereNotNull('called_at')->whereIn('status', array_keys(self::LEGACY))->orderBy('id')->chunkById(500, function ($calls) use ($now) {
            $rows = [];
            foreach ($calls as $call) {
                $outcome = self::LEGACY[$call->status];
                $rows[] = [
                    'outreach_call_id' => $call->id,
                    'user_id' => $call->called_by,
                    'outcome' => $outcome,
                    'kind' => self::KINDS[$outcome],
                    'note' => $call->note,
                    'next_action_on' => $call->callback_on,
                    'legacy' => true,
                    'created_at' => $call->called_at ?: $now,
                ];
            }
            DB::table('outreach_call_logs')->insert($rows);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outreach_call_logs');
    }
};
