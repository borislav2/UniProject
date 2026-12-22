<?php

namespace App\Models\Finance;

class Payment extends FinanceModel
{
    protected $table = 'payments';

    protected $casts = ['due_on' => 'date', 'received_on' => 'date', 'is_test' => 'boolean'];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function refundableCents(): int
    {
        return $this->status === 'paid' ? $this->amount_cents - (int) $this->refunds()->sum('amount_cents') : 0;
    }
}
