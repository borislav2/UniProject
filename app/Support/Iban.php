<?php

namespace App\Support;

/** Проверка на IBAN по стандарта (mod 97). Ползва се и за махане на интервалите в ЕИК и ДДС номера. */
class Iban
{
    public static function normalize(?string $value): ?string
    {
        $value = mb_strtoupper((string) preg_replace('/\s+/u', '', (string) $value));

        return $value === '' ? null : $value;
    }

    public static function valid(?string $iban): bool
    {
        $iban = (string) self::normalize($iban);
        if (! preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban) || (str_starts_with($iban, 'BG') && strlen($iban) !== 22)) {
            return false;
        }

        $rest = 0;
        foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $char) {
            $rest = (int) ($rest . (ctype_alpha($char) ? ord($char) - 55 : $char)) % 97;
        }

        return $rest === 1;
    }
}
