<?php

namespace App\Support;

use App\Mail\OnlineOfferEventMail;
use App\Models\ClientEmail;
use App\Models\ClientOffer;
use App\Support\Notify\Telegram;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

/**
 * Онлайн офертата (ADMIN-PLAN 2.1). Писмата offer-* получават линк към /oferta/{token} (EN /en/offer/{token}).
 * При изпращане правим снимка на цените от самото писмо (месечна и годишна), така че страницата винаги показва същите числа като писмото,
 * дори config по-късно да се промени. Пакетът, какво включва, гаранцията и петте стъпки идват от config в езика на страницата.
 * „Приемам“ не е плащане: бележка, следваща стъпка днес, известие. Етапът не се мести.
 */
class OnlineOffers
{
    /** Колко дни работи линкът. */
    public const DAYS = 60;

    /** Шаблонът на писмото и индексът на пакета му в plans.g_items. */
    public const TEMPLATES = ['offer-start' => 0, 'offer-active' => 1, 'offer-individual' => 2];

    /** При абонаментния модел: Start, Business, Pro, Enterprise. */
    public const SUBSCRIPTION_TEMPLATES = ['offer-start' => 0, 'offer-active' => 1, 'offer-pro' => 2, 'offer-individual' => 3];

    public static function templates(): array
    {
        return \App\Support\Subscription\PlanCatalog::active() ? self::SUBSCRIPTION_TEMPLATES : self::TEMPLATES;
    }

    private const BOTS = '/bot|crawl|spider|preview|scan|safelinks|proofpoint|mimecast|barracuda|headless|python|curl|wget|java\/|go-http|okhttp/i';

    public static function isOfferTemplate(string $key): bool
    {
        return isset(self::templates()[$key]);
    }

    /** Прави записа за изпратена оферта. Вика се преди писмото, за да има линк в него. */
    public static function create(ClientEmail $log, string $template, array $data): ClientOffer
    {
        $index = self::templates()[$template];
        $subscription = \App\Support\Subscription\PlanCatalog::active();
        $card = collect(GPlans::cards($subscription ? app(Content::class)->withDefaults('plans', 'bg') : config('creatium.plans')))->firstWhere('index', $index);
        $text = trim((string) ($data['monthly_price'] ?? ''));
        $n = preg_replace('/\D/', '', $text);
        $monthly = $n !== '' ? (int) $n : null;
        $from = $monthly !== null && preg_match('/^(от|from)\b/iu', $text) === 1;
        if ($monthly === null && $text === '' && $card) {
            $monthly = $card['monthly_n'];
            $from = filled($card['from']);
        }

        // Годишната сума е от config, когато месечната е същата като в пакета; при друга месечна цена: 12 месеца, платени като 10.
        $yearly = null;
        if ($monthly !== null) {
            $months = (int) config('creatium.plans.billing.yearly_months', 10);
            $yearly = $card && $card['monthly_n'] === $monthly && $card['yearly_n'] ? $card['yearly_n'] : $monthly * $months;
        }

        $valid = trim((string) ($data['valid_until'] ?? ''));
        $project = $log->project;

        return ClientOffer::create([
            'token' => Str::random(40),
            'project_id' => $log->project_id,
            'client_email_id' => $log->id,
            'locale' => $project && $project->locale === 'en' ? 'en' : 'bg',
            'template' => $template,
            'package_index' => $index,
            'package_name' => $card ? GPlans::label($card) : null,
            'client_name' => ClientEmails::fill((string) ($data['client_name'] ?? ''), $data) ?: null,
            'business' => ClientEmails::fill((string) ($data['business'] ?? ''), $data) ?: null,
            'monthly' => $monthly,
            'yearly' => $yearly,
            'price_from' => $from,
            'price_text' => $monthly === null && $text !== '' ? $text : null,
            'valid_until' => $valid !== '' && strtotime($valid) !== false ? \Illuminate\Support\Carbon::parse($valid)->toDateString() : null,
            'snapshot' => self::snapshot($index, 'sent'),
            'data' => array_filter([
                'deadline' => ClientEmails::fill((string) ($data['deadline'] ?? ''), $data),
                'guarantee' => ClientEmails::fill((string) ($data['guarantee'] ?? ''), $data),
            ]),
        ]);
    }

    public static function url(ClientOffer $offer): string
    {
        return route(($offer->locale === 'en' ? 'en.' : '') . 'online-offer', $offer->token);
    }

    /** Адресите на същата страница в двата езика (за превключвателя, не за hreflang). */
    public static function alternates(string $token): array
    {
        return ['bg' => route('online-offer', $token), 'en' => route('en.online-offer', $token)];
    }

    /**
     * Какво получава клиентът по тази оферта, замразено в двата езика: пакетът, гаранцията и стъпките. Така смяна на пакетите
     * не променя вече изпратена оферта.
     */
    public static function snapshot(?int $packageIndex, string $source): array
    {
        $snapshot = ['source' => $source, 'taken_at' => now()->toIso8601String()];
        foreach (['bg', 'en'] as $locale) {
            // Стара оферта, замразена назад, помни старите пакети; новоизпратената помни действащите.
            $snapshot[$locale] = self::content($source === 'backfill' ? app(Content::class)->legacy('plans', $locale) : app(Content::class)->withDefaults('plans', $locale), $packageIndex);
        }

        return $snapshot;
    }

    private static function content(array $plans, ?int $packageIndex): array
    {
        $card = collect(GPlans::cards($plans))->firstWhere('index', $packageIndex);

        return [
            'card' => $card,
            'guarantee' => (array) ($plans['guarantee'] ?? []),
            'stepsTitle' => (string) ($plans['g_steps_title'] ?? ''),
            'steps' => collect((array) ($plans['g_steps'] ?? []))->filter(fn ($s) => filled($s['title'] ?? null))->values()->all(),
            'yearlyNote' => (string) ($plans['g_yearly_note'] ?? ''),
        ];
    }

    /** Данните за страницата: снимката на офертата; стара оферта без снимка още чете сегашните пакети. */
    public static function page(ClientOffer $offer): array
    {
        $content = $offer->snapshot[app()->getLocale()] ?? self::content(app(Content::class)->legacy('plans'), $offer->package_index);
        $card = $content['card'];

        return [
            'offer' => $offer,
            'text' => (array) site('online_offer'),
            'card' => $card,
            'package' => $card ? GPlans::label($card) : (string) $offer->package_name,
            'monthly' => $offer->monthly !== null ? PlanBilling::money($offer->monthly) : null,
            'yearly' => $offer->yearly !== null ? PlanBilling::money($offer->yearly) : null,
            'guarantee' => $content['guarantee'],
            'stepsTitle' => $content['stepsTitle'],
            'steps' => $content['steps'],
            'yearlyNote' => $content['yearlyNote'],
            'noindex' => true,
            'hreflangAlternates' => [],
            'pageAlternates' => self::alternates($offer->token),
        ];
    }

    /** Записва отваряне, освен ако е на влязъл в админа или на бот. Telegram само при първото. */
    public static function recordOpen(ClientOffer $offer, ?string $userAgent, bool $loggedIn): void
    {
        $agent = (string) $userAgent;
        if ($loggedIn || $agent === '' || preg_match(self::BOTS, $agent)) {
            return;
        }
        $first = $offer->first_opened_at === null;

        ClientOffer::whereKey($offer->id)->update([
            'open_count' => DB::raw('open_count + 1'),
            'last_opened_at' => now(),
            'first_opened_at' => $offer->first_opened_at ?? now(),
        ]);
        $offer->refresh();

        if ($first) {
            self::telegram('👀 <b>Отвориха офертата</b>', $offer);
        }
    }

    /** @return bool false, ако вече е приета (нищо ново не се записва) */
    public static function accept(ClientOffer $offer): bool
    {
        if ($offer->accepted_at) {
            return false;
        }
        $offer->forceFill(['accepted_at' => now()])->save();
        self::followUp($offer, 'Обади се днес', 'Клиентът прие офертата „' . $offer->label() . '“ от линка в писмото. Приемането не е плащане. Следва обаждане.');
        self::notify($offer, 'accepted', '✅ <b>Приета оферта</b>');

        return true;
    }

    public static function ask(ClientOffer $offer, string $message): void
    {
        $offer->forceFill(['question_at' => now()])->save();
        self::followUp($offer, 'Отговори на въпрос по офертата', 'Въпрос по офертата „' . $offer->label() . '“ от клиента' . "\n" . $message);
        self::notify($offer, 'question', '❓ <b>Въпрос по оферта</b>', $message);
    }

    /** Бележка в историята и следваща стъпка за днес, ако няма друга. Етапът остава. */
    private static function followUp(ClientOffer $offer, string $nextAction, string $note): void
    {
        $project = $offer->project;
        if (! $project) {
            return;
        }
        if (blank($project->next_action)) {
            $project->forceFill(['next_action' => $nextAction, 'next_action_at' => now('Europe/Sofia')->endOfDay()->utc()])->save();
        }
        $project->notes()->create(['user_id' => null, 'kind' => 'note', 'body' => $note]);
    }

    private static function notify(ClientOffer $offer, string $event, string $title, ?string $message = null): void
    {
        defer(function () use ($offer, $event, $title, $message) {
            self::telegram($title, $offer, $message);
            try {
                Mail::to(config('creatium.notify_email'))->send(new OnlineOfferEventMail($offer, $event, $message));
            } catch (\Throwable $e) {
                Log::error('Online offer notification failed: ' . $e->getMessage(), ['offer_id' => $offer->id]);
            }
        });
    }

    private static function telegram(string $title, ClientOffer $offer, ?string $message = null): void
    {
        $link = $offer->project_id ? route('admin.projects.show', $offer->project_id) : route('admin.client-emails.index');
        $html = $title . "\n" . e($offer->label()) . ($message ? "\n" . e(Str::limit($message, 300)) : '') . "\n" . e($link);
        if ($title !== '' && str_starts_with($title, '👀')) {
            Telegram::later($html);
        } else {
            Telegram::send($html);
        }
    }
}
