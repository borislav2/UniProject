<?php

namespace App\Models\Finance;

class Subscription extends FinanceModel
{
    protected $table = 'subscriptions';

    protected $casts = ['started_on' => 'date', 'ended_on' => 'date'];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /** Месечният еквивалент в центове: годишното плащане дели на 12. Не се събира с полученото. */
    public function monthlyCents(): float
    {
        return $this->billing_cycle === 'yearly' ? $this->amount_cents / 12 : $this->amount_cents;
    }
}
