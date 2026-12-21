<?php

namespace App\Support\Outreach;

use App\Models\OutreachCall;
use App\Models\User;
use App\Support\Admin\BusinessMatch;
use App\Support\Admin\ScriptOpeners;
use Illuminate\Support\Collection;

/**
 * Кратка справка за бизнеса пред обаждане („Следващо обаждане“), по шаблони, без външен AI и без нови заявки към доставчици:
 * име, град, вид, оценка, отзиви, състояние на сайта, търговски приоритет с причините и липсващите данни,
 * предложено начало на разговора, предложена услуга и предишните контакти. Показва само известното: липсата е „няма данни“.
 */
class CallBrief
{
    /**
     * @param  Collection<int, array<string, mixed>>|null  $matches  съвпаденията от BusinessMatch::for (ако са заредени)
     * @return array<string, mixed>
     */
    public static function for(OutreachCall $call, ?Collection $matches = null, ?User $user = null): array
    {
        $matches ??= BusinessMatch::for($call);
        $score = CommercialScore::for($call);
        $opener = ScriptOpeners::for($call, $user);

        return [
            'name' => $call->name,
            'city' => $call->city,
            'category' => self::category($call, $opener),
            'rating' => $call->rating === null ? null : CommercialScore::number($call->rating),
            'reviews' => $call->reviews_count,
            'rating_text' => $call->rating === null ? 'няма оценка в картата' : CommercialScore::number($call->rating) . ' от 5',
            'reviews_text' => $call->reviews_count === null ? 'няма данни за отзиви' : $call->reviews_count . ' ' . ($call->reviews_count === 1 ? 'отзив' : 'отзива'),
            'website' => self::website($call),
            'hours' => $call->opening_hours,
            'maps_url' => $call->maps_url ?: $call->source_url,
            'enriched_at' => $call->enriched_at,
            'score' => $score,
            'opener' => $opener,
            'service' => self::service($call, $opener['service']),
            'history' => self::history($call, $matches),
            'warnings' => array_values(array_filter([
                in_array($call->status, ['do_not_contact', 'wrong_number'], true) ? CallOutcomes::label($call->last_outcome ?: $call->status) . ', не звъним повече.' : null,
                CallOutcomes::optOutElsewhere($call, $matches),
            ])),
        ];
    }

    /** Видът на български: от списъка на системата, иначе категорията от картата, иначе бранша от началото на разговора, иначе както е записан. */
    private static function category(OutreachCall $call, array $opener): ?string
    {
        $mapped = OutreachCall::INDUSTRIES[mb_strtolower((string) $call->industry)] ?? null;

        return $mapped ?: ($call->maps_category ?: ($opener['key'] !== 'generic' ? $opener['label'] : ($call->industry ?: null)));
    }

    /** @return array{label: string, known: bool} */
    private static function website(OutreachCall $call): array
    {
        if ($call->no_site) {
            return ['label' => $call->site_url ? 'Няма сайт, само страница в социална мрежа' : 'Няма собствен сайт', 'known' => true];
        }

        return ['label' => 'Не е проверено дали има сайт', 'known' => false];
    }

    /** Предложена услуга: по бранша, а при потвърдена платена реклама и сайт, към реклама и проследяване. */
    private static function service(OutreachCall $call, string $default): string
    {
        $paid = ! empty($call->commercial_signals['paid_ads']['verified']);

        return $paid && ! $call->no_site ? 'Проследяване и реклама, пакет Pro Ускорение' : $default;
    }

    /**
     * Предишните опити (до 5, най-новите първо) и другите места, където бизнесът вече е.
     *
     * @return array{attempts: list<array<string, mixed>>, total: int, elsewhere: list<string>}
     */
    private static function history(OutreachCall $call, Collection $matches): array
    {
        $logs = $call->relationLoaded('logs') ? $call->logs : $call->logs()->with('user:id,name')->limit(6)->get();
        $total = $call->logs()->count();

        return [
            'attempts' => $logs->take(5)->map(fn ($log) => [
                'when' => $log->created_at?->timezone('Europe/Sofia')->format('d.m H:i'),
                'who' => $log->user ? explode(' ', trim($log->user->name))[0] : null,
                'outcome' => CallOutcomes::label($log->outcome),
                'kind' => $log->kind,
                'note' => $log->note,
                'next' => $log->next_action_on?->format('d.m.Y'),
            ])->all(),
            'total' => $total,
            'elsewhere' => $matches->map(fn ($m) => BusinessMatch::line($m) . ($m['detail'] ? ' (' . $m['detail'] . ')' : ''))->values()->all(),
        ];
    }
}
