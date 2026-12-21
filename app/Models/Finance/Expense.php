<?php

namespace App\Models\Finance;

class Expense extends FinanceModel
{
    protected $table = 'expenses';

    protected $casts = ['spent_on' => 'date', 'is_test' => 'boolean'];
}
