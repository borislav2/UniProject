<?php

namespace App\Models\Finance;

class Refund extends FinanceModel
{
    protected $table = 'refunds';

    protected $casts = ['refunded_on' => 'date'];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}
