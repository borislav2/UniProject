<?php

namespace App\Support\Finance;

use App\Models\OutreachSetting;

/** Целите на таблото, в евро (клиентите са брой). Пазят се в настройките и се редактират от админа. */
class Goals
{
    public const DEFAULTS = ['clients' => 10, 'receipts' => 2000, 'registration' => 200, 'advertising' => 350];

    public const LABELS = ['clients' => 'Нови платени клиенти', 'receipts' => 'Реални постъпления от тях (€)', 'registration' => 'Фонд за регистрация (€)', 'advertising' => 'Фонд за реклама (€)'];

    public static function get(): array
    {
        return array_map('intval', (array) OutreachSetting::get('finance_goals', [])) + self::DEFAULTS;
    }

    public static function set(array $goals): void
    {
        OutreachSetting::put('finance_goals', array_intersect_key($goals, self::DEFAULTS));
    }
}
