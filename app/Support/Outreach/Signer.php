<?php

namespace App\Support\Outreach;

use App\Support\Geo\TeamFacts;
use Illuminate\Support\Str;

/**
 * Кой подписва писмото: името, ролята и LinkedIn профилът идват от екипа в config (същите като на /za-nas), за да е ясно, че пише истински човек.
 * Подател, който не е в екипа, остава само с името си; „Creatium Lab“ пише от името на екипа.
 */
class Signer
{
    public static function isTeam(string $sender): bool
    {
        return $sender === '' || str_contains($sender, 'Creatium');
    }

    /** @return array{name: string, role: ?string, linkedin: ?string} */
    public static function person(string $sender, string $language): array
    {
        $team = (array) config($language === 'en' ? 'creatium_en.team' : 'creatium.team');
        $first = mb_strtolower(Str::before(trim($sender), ' '));
        foreach (self::isTeam($sender) ? [] : ['creatium.team', 'creatium_en.team'] as $source) {
            foreach ((array) config($source) as $i => $member) {
                $name = (string) ($member['name'] ?? '');
                // Само първо име или точно същото пълно име: друг Борислав не е нашият Борислав.
                $same = mb_strtolower(trim($sender)) === mb_strtolower($name) || (! str_contains(trim($sender), ' ') && $first === mb_strtolower(Str::before($name, ' ')));
                if ($same && isset($team[$i]['name'])) {
                    return ['name' => $team[$i]['name'], 'role' => $team[$i]['role'] ?? null, 'linkedin' => $member['linkedin'] ?? null];
                }
            }
        }

        return ['name' => $sender, 'role' => null, 'linkedin' => null];
    }

    /** Кои сме, в две кратки изречения. */
    public static function intro(string $sender, string $language): string
    {
        $count = TeamFacts::word(count((array) config('creatium.team')), $language);
        $team = self::isTeam($sender);
        $name = self::person($sender, $language)['name'];
        if ($language === 'en') {
            return ($team ? 'We are Creatium Lab.' : "My name is $name from Creatium Lab.")
                . " There are $count of us in Sofia, Bulgaria, and we help small and medium businesses get found online by the people who need them.";
        }

        return ($team ? 'Пишем ви от Creatium Lab.' : "Казвам се $name от Creatium Lab.")
            . " Ние сме екип от $count души в София и помагаме на малки и средни фирми да бъдат намирани в интернет от хората, които имат нужда от тях.";
    }
}
