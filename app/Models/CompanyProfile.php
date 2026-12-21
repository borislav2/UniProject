<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Данните на фирмата (един ред). Само за админа: не се показват на сайта и не издават фактури и плащания.
 * Празно поле означава, че данните още ги няма; нищо не се попълва служебно.
 */
class CompanyProfile extends Model
{
    public const VAT_STATUSES = [
        'undetermined' => 'Неопределен',
        'not_registered' => 'Без регистрация по ДДС',
        'registered' => 'Регистрирана по ДДС',
    ];

    protected $fillable = [
        'legal_name', 'eik', 'vat_number', 'vat_status', 'address', 'representative', 'iban', 'bank',
        'invoice_prefix', 'invoice_next_number', 'payment_term_days', 'invoice_note', 'updated_by',
    ];

    protected $casts = ['iban' => 'encrypted', 'invoice_next_number' => 'integer', 'payment_term_days' => 'integer'];

    protected $attributes = ['vat_status' => 'undetermined'];

    public static function current(): self
    {
        return self::query()->orderBy('id')->first() ?? new self();
    }
}
