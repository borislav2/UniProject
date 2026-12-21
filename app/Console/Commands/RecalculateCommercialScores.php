<?php

namespace App\Console\Commands;

use App\Models\OutreachCall;
use App\Support\Outreach\CommercialScore;
use Illuminate\Console\Command;

/** Смята наново търговския приоритет на всички обаждания (след смяна на тежестите или списъка с браншове в config). Нищо друго не се пипа. */
class RecalculateCommercialScores extends Command
{
    protected $signature = 'creatium:recalculate-commercial-scores';

    protected $description = 'Recalculate the commercial priority of every call from the current config. Changes nothing else.';

    public function handle(): int
    {
        $done = 0;
        OutreachCall::query()->orderBy('id')->chunkById(500, function ($calls) use (&$done) {
            foreach ($calls as $call) {
                $score = CommercialScore::for($call)['earned'];
                if ($call->commercial_score !== $score) {
                    OutreachCall::whereKey($call->id)->toBase()->update(['commercial_score' => $score]);
                    $done++;
                }
            }
        });
        $this->info("Обновени обаждания: {$done}.");

        return self::SUCCESS;
    }
}
