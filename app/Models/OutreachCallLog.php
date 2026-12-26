<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Един опит за обаждане: какво е станало (резултат, възражение или етап). Старите редове са със знак legacy. */
class OutreachCallLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['outreach_call_id', 'user_id', 'outcome', 'kind', 'note', 'next_action_on', 'legacy', 'created_at'];

    protected $casts = ['created_at' => 'datetime', 'next_action_on' => 'date', 'legacy' => 'boolean'];

    public function call()
    {
        return $this->belongsTo(OutreachCall::class, 'outreach_call_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted(): void
    {
        static::creating(function (OutreachCallLog $log) {
            $log->created_at ??= now();
        });
    }
}
