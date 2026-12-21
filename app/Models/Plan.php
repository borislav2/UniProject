<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * План от абонаментния каталог. `slug` е постоянният идентификатор (plan_slug) и не се променя.
 * Публичният сайт още не чете оттук: плановете са скрити, докато не се уточнят съдържанието и условията.
 */
class Plan extends Model
{
    protected $fillable = [
        'name', 'monthly', 'yearly', 'yearly_months', 'buyout_price', 'min_term_months', 'is_custom', 'price_from', 'is_recommended',
        'is_public', 'email_forwarding', 'audience', 'features', 'limits', 'sort',
    ];

    protected $casts = [
        'monthly' => 'integer', 'yearly' => 'integer', 'yearly_months' => 'integer', 'buyout_price' => 'integer', 'min_term_months' => 'integer',
        'is_custom' => 'boolean', 'price_from' => 'boolean', 'is_recommended' => 'boolean', 'is_public' => 'boolean', 'email_forwarding' => 'boolean',
        'audience' => 'array', 'features' => 'array', 'limits' => 'array',
    ];

    protected static function booted(): void
    {
        $flush = fn () => app(\App\Support\Content::class)->flush();
        static::saved($flush);
        static::deleted($flush);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Годишната сума: въведената, иначе месечната по броя платени месеци. Null при индивидуална оферта. */
    public function yearlyPrice(): ?int
    {
        if ($this->is_custom || $this->monthly === null) {
            return null;
        }

        return $this->yearly ?? $this->monthly * $this->yearly_months;
    }
}
