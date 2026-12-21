<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Всяко създаване и промяна на финансов запис остава в `finance_history` (кой, кога, какво). */
abstract class FinanceModel extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        $log = function (FinanceModel $model, string $action) {
            $changes = $action === 'created' ? $model->getAttributes() : $model->getChanges();
            unset($changes['updated_at'], $changes['created_at']);
            if ($changes) {
                DB::table('finance_history')->insert([
                    'subject_type' => class_basename($model), 'subject_id' => $model->getKey(), 'action' => $action,
                    'changes' => json_encode($changes, JSON_UNESCAPED_UNICODE), 'user_id' => auth()->id(), 'created_at' => now(),
                ]);
            }
        };
        static::created(fn (FinanceModel $m) => $log($m, 'created'));
        static::updated(fn (FinanceModel $m) => $log($m, 'updated'));
    }
}
