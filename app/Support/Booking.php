<?php

namespace App\Support;

use App\Models\Project;
use Illuminate\Support\Carbon;

/**
 * Свободните часове за консултация във формата за контакт (creatium.booking):
 * работни дни от утре нататък (без официалните празници), фиксирани часове в българско време, без часовете, вече заявени от друго запитване.
 */
class Booking
{
    /** @return list<array{date: Carbon, slots: list<array{value: string, time: string, taken: bool}>}> */
    public static function days(): array
    {
        $config = config('creatium.booking');
        $tz = $config['timezone'];
        $taken = Project::whereNotNull('consultation_at')->where('consultation_at', '>', now())
            ->pluck('consultation_at')
            ->map(fn ($at) => Carbon::parse($at)->timezone($tz)->format('Y-m-d H:i'))
            ->flip();

        $days = [];
        $day = now($tz)->startOfDay();
        while (count($days) < $config['days']) {
            $day = $day->copy()->addDay();
            if ($day->isWeekend() || self::isHoliday($day)) {
                continue;
            }
            $days[] = [
                'date' => $day->copy(),
                'slots' => array_map(function ($time) use ($day, $taken) {
                    $value = $day->format('Y-m-d') . ' ' . $time;

                    return ['value' => $value, 'time' => $time, 'taken' => isset($taken[$value])];
                }, $config['times']),
            ];
        }

        return $days;
    }

    /**
     * Официален почивен ден по чл. 154 от Кодекса на труда. Празник в събота или неделя се пренася на следващия
     * работен ден, без Великденските. 1 ноември е почивен само за учебните заведения.
     * shortcut: дни, обявени с решение на Министерския съвет, не се знаят, добавете ги тук, ако има такива.
     */
    public static function isHoliday(Carbon $date): bool
    {
        $year = $date->year;

        // Православен Великден (алгоритъм на Меюс, +13 дни между двата календара, вярно до 2099).
        $d = (19 * ($year % 19) + 15) % 30;
        $e = (2 * ($year % 4) + 4 * ($year % 7) - $d + 34) % 7;
        $easter = Carbon::create($year, 3, 22)->addDays($d + $e + 13);

        $fixed = ['01-01', '03-03', '05-01', '05-06', '05-24', '09-06', '09-22', '12-24', '12-25', '12-26'];
        $off = [...$fixed, ...array_map(fn ($days) => $easter->copy()->addDays($days)->format('m-d'), [-2, -1, 0, 1])];

        foreach ($fixed as $holiday) {
            $day = Carbon::parse("$year-$holiday");
            if ($day->isWeekend()) {
                while ($day->isWeekend() || in_array($day->format('m-d'), $off, true)) {
                    $day->addDay();
                }
                $off[] = $day->format('m-d');
            }
        }

        return in_array($date->format('m-d'), $off, true);
    }

    /** A free slot in Sofia time ("2026-10-16 11:00") as a UTC moment, or null if it is not offered or already taken. */
    public static function resolve(?string $value): ?Carbon
    {
        foreach (self::days() as $day) {
            foreach ($day['slots'] as $slot) {
                if ($slot['value'] === $value && ! $slot['taken']) {
                    return Carbon::createFromFormat('Y-m-d H:i', $value, config('creatium.booking.timezone'))->utc();
                }
            }
        }

        return null;
    }

    /** "четвъртък, 16 октомври, 11:00" in the current language and Sofia time. */
    public static function label(Carbon $at): string
    {
        return $at->copy()->timezone(config('creatium.booking.timezone'))->locale(app()->getLocale())->isoFormat('dddd, D MMMM, HH:mm');
    }

    /** Link that opens a prefilled Google Calendar event. */
    public static function googleCalendarUrl(Carbon $at, string $title, string $details = ''): string
    {
        $start = $at->copy()->utc();
        $end = $start->copy()->addMinutes(config('creatium.booking.minutes'));

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => $title,
            'dates' => $start->format('Ymd\THis\Z') . '/' . $end->format('Ymd\THis\Z'),
            'details' => $details,
        ]);
    }
}
