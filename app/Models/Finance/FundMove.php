<?php

namespace App\Models\Finance;

class FundMove extends FinanceModel
{
    protected $table = 'fund_moves';

    protected $casts = ['moved_on' => 'date'];
}
