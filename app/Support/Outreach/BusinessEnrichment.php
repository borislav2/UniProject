<?php

namespace App\Support\Outreach;

use App\Models\OutreachBusiness;

/**
 * Допълнителни данни за бизнес от същия отговор на картата (Serper Maps), без нови платени заявки и без обхождане.
 * Не се пази целият отговор: само оценка, брой отзиви, вид, часове и адрес в картата. „Няма данни“ е null, а нула е нула
 * (0 отзива е известен факт, непознат брой не е). Адресът в картата се прави от идентификатора на мястото, не с заявка.
 */
class BusinessEnrichment
{
    public const FIELDS = ['rating', 'reviews_count', 'maps_category', 'opening_hours', 'maps_url'];

    /**
     * Данните на един бизнес от отговора на доставчика, готови за запис. Връща само намерените полета
     * (и enriched_at, ако има поне едно), така че липсващото никога не се записва като нула.
     *
     * @param  array<string, mixed>  $place  един елемент от „places“ на Serper
     * @return array<string, mixed>
     */
    public static function fromPlace(array $place): array
    {
        $out = [
            'rating' => self::rating($place['rating'] ?? null),
            'reviews_count' => self::count($place['ratingCount'] ?? $place['reviews'] ?? null),
            'maps_category' => self::text($place['category'] ?? $place['type'] ?? null, 120),
            'opening_hours' => self::hours($place['openingHours'] ?? $place['hours'] ?? null),
            'maps_url' => self::mapsUrl($place['cid'] ?? null, $place['placeId'] ?? null),
        ];

        return self::withTimestamp($out);
    }

    /** Данни от OpenStreetMap (там има само часовете, ако са въведени). @return array<string, mixed> */
    public static function fromOsmTags(array $tags): array
    {
        return self::withTimestamp([
            'rating' => null, 'reviews_count' => null, 'maps_category' => null, 'maps_url' => null,
            'opening_hours' => self::text($tags['opening_hours'] ?? null, 500),
        ]);
    }

    /** Полетата, които бизнесът има, за копиране към обаждане (само намерените). @return array<string, mixed> */
    public static function attributes(OutreachBusiness $business): array
    {
        $out = [];
        foreach (self::FIELDS as $field) {
            if ($business->{$field} !== null) {
                $out[$field] = $business->{$field};
            }
        }

        return $out + ($out ? ['enriched_at' => $business->enriched_at ?? now()] : []);
    }

    /** @param array<string, mixed> $values */
    private static function withTimestamp(array $values): array
    {
        $found = array_filter($values, fn ($v) => $v !== null);

        return $found ? $found + ['enriched_at' => now()] : [];
    }

    /** Оценка от 0 до 5 с един знак; всичко друго е „непознато“. */
    public static function rating(mixed $value): ?float
    {
        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }
        if (! is_numeric($value)) {
            return null;
        }
        $rating = round((float) $value, 1);

        return $rating >= 0 && $rating <= 5 ? $rating : null;
    }

    /** Цял неотрицателен брой; „1 234“ и „1,234“ се четат като 1234. */
    public static function count(mixed $value): ?int
    {
        if (is_string($value)) {
            $value = preg_replace('/[\s,.\x{00A0}]/u', '', $value);
        }
        if (! is_numeric($value) || (float) $value < 0 || (float) $value > 4294967295) {
            return null;
        }

        return (int) $value;
    }

    /** Часовете като един кратък ред: масив („Понеделник“ => „09:00 до 18:00“) или готов текст. */
    private static function hours(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = collect($value)->map(fn ($v, $k) => is_string($k) ? "$k $v" : (is_scalar($v) ? (string) $v : ''))->filter()->join('; ');
        }

        return self::text($value, 500);
    }

    private static function text(mixed $value, int $max): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }
        $value = trim(strip_tags((string) $value));

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private static function mapsUrl(mixed $cid, mixed $placeId): ?string
    {
        if (is_scalar($cid) && preg_match('/^\d{5,25}$/', (string) $cid)) {
            return 'https://www.google.com/maps?cid=' . $cid;
        }
        if (is_scalar($placeId) && preg_match('/^[A-Za-z0-9_-]{10,200}$/', (string) $placeId)) {
            return 'https://www.google.com/maps/place/?q=place_id:' . $placeId;
        }

        return null;
    }
}
