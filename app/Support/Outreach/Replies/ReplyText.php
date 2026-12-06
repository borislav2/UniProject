<?php

namespace App\Support\Outreach\Replies;

/** Чисти текста на отговор до това, което човекът е написал: без цитирания наш текст, подпис на клиента и излишни интервали. */
class ReplyText
{
    private const CUTS = [
        '/^\s*-{2,}\s*(original message|forwarded message|оригинално съобщение|първоначално съобщение)\s*-{2,}.*/imsu',
        '/^\s*(on|на)\s.{4,250}?\s(wrote|написа|написал|писа)\s*:.*/imsu',
        '/^\s*_{5,}\s*$.*/imsu',
        '/^\s*(from|от|de)\s*:\s*.+\n\s*(sent|date|изпратено|дата)\s*:.*/imsu',
        '/^\s*-- \n.*/msu',
    ];

    public static function clean(string $raw, int $max = 2000): string
    {
        $text = mb_scrub(str_replace(["\r\n", "\r"], "\n", $raw));
        foreach (self::CUTS as $cut) {
            $text = preg_replace($cut, '', $text) ?? $text;
        }
        $lines = array_filter(explode("\n", $text), fn ($line) => ! str_starts_with(ltrim($line), '>'));
        $text = trim((string) preg_replace('/\s+/u', ' ', implode(' ', $lines)));

        return mb_substr($text, 0, $max);
    }

    public static function snippet(string $clean, int $max = 300): string
    {
        return mb_strlen($clean) > $max ? rtrim(mb_substr($clean, 0, $max - 1)) . '…' : $clean;
    }
}
