<?php

namespace App\Models\Finance;

class Client extends FinanceModel
{
    protected $table = 'clients';

    protected $casts = ['is_existing' => 'boolean', 'is_test' => 'boolean', 'bonus_done_on' => 'date'];

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
