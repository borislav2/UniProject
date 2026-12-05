<?php

namespace App\Http\Controllers;

use App\Mail\SiteCheckOfferOrderedMail;
use App\Models\OutreachProspect;
use App\Support\Admin\LeadConverter;
use App\Support\Notify\Telegram;
use App\Support\Outreach\SiteReports;
use App\Support\SiteCheck\Areas;
use App\Support\SiteCheck\Offers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

use function Illuminate\Support\defer;

/**
 * Личната страница с доклада за сайта на потенциалния клиент (ADMIN-PLAN 1.1): подписан адрес (60 дни), noindex, не е в sitemap.
 * Първото отваряне (не от нас, не от бот, не в първата минута след писмото, правилата на OutreachClickController) се записва и праща
 * Telegram. Бутонът „Искам да ги оправите“ е POST с CSRF и записва интерес като офертата след безплатната проверка (SiteCheckOfferController),
 * не плащане: бизнесът става запитване, а екипът получава известие.
 */
class OutreachReportController extends Controller
{
    private const OFFER = 'fix';

    public function show(Request $request, OutreachProspect $prospect)
    {
        $this->guard($prospect);

        if (OutreachClickController::counts($request, $prospect)) {
            $first = ! $prospect->report_opened_at;
            $prospect->forceFill(['report_opened_at' => $prospect->report_opened_at ?? now(), 'report_open_count' => $prospect->report_open_count + 1])->save();
            if ($first) {
                Telegram::reportOpened($prospect);
            }
        }

        return gview('outreach-report', $this->data($prospect, (bool) $prospect->report_offer));
    }

    public function confirm(Request $request, OutreachProspect $prospect)
    {
        $this->guard($prospect);

        // Втори клик върху същата поръчка не прави нищо ново.
        if ($prospect->report_offer !== self::OFFER) {
            $this->record($prospect);
        }

        return gview('outreach-report', $this->data($prospect, true));
    }

    private function guard(OutreachProspect $prospect): void
    {
        abort_unless(SiteReports::has($prospect), 404);
    }

    private function data(OutreachProspect $prospect, bool $done): array
    {
        $report = $prospect->site_report;
        $other = app()->getLocale() === 'en' ? 'bg' : 'en';
        $score = (int) $report['score'];

        return [
            'prospect' => $prospect,
            'domain' => SiteReports::domain($prospect) ?? (string) ($report['domain'] ?? ''),
            'score' => $score,
            'tone' => Areas::tone($score),
            'top' => SiteReports::top($prospect),
            'fine' => SiteReports::fine($prospect),
            'checkedAt' => $prospect->site_report_at?->timezone('Europe/Sofia'),
            'offer' => self::OFFER,
            'text' => Offers::text(self::OFFER),
            'done' => $done,
            'noindex' => true,
            'pageAlternates' => [app()->getLocale() => request()->fullUrl(), $other => SiteReports::url($prospect, $other)],
            'hreflangAlternates' => [],
        ];
    }

    private function record(OutreachProspect $prospect): void
    {
        $bg = (array) config('creatium.site_check_offers.' . self::OFFER);
        $name = $bg['name'] ?? self::OFFER;

        $lead = LeadConverter::fromProspect($prospect, null);
        $values = ['site_check_offer' => self::OFFER, 'site_check_offer_at' => now(), 'site_check_report' => $prospect->site_report];
        if (blank($lead->next_action)) {
            $values['next_action'] = $bg['next_action'] ?? ('Свържете се за оферта ' . $name);
            $values['next_action_at'] = now('Europe/Sofia')->endOfDay()->utc();
        }
        $lead->forceFill($values)->save();
        $lead->notes()->create([
            'user_id' => null,
            'kind' => 'note',
            'body' => 'Бизнесът поиска оферта „' . $name . '“ от личния доклад за сайта си (' . strtr((string) ($bg['price_line'] ?? ''), [':price' => Offers::money(Offers::price(self::OFFER))]) . '). Още не е платил. Обещахме да му пишем до един работен ден.',
        ]);
        $prospect->forceFill(['report_offer' => self::OFFER, 'report_offer_at' => now()])->save();

        defer(function () use ($prospect, $lead, $name) {
            try {
                Telegram::send('💶 <b>Поръчка от личния доклад</b>' . "\n" . e($name) . "\n" . e($prospect->displayName()) . ' · ' . e(SiteReports::domain($prospect) ?? '') . "\n✉️ " . e((string) $prospect->email)
                    . "\n" . e(route('admin.projects.show', $lead)));
                Mail::to(config('creatium.notify_email'))->send(new SiteCheckOfferOrderedMail($lead, self::OFFER));
            } catch (\Throwable $e) {
                Log::error('Outreach report order notification failed: ' . $e->getMessage(), ['prospect_id' => $prospect->id]);
            }
        });
    }
}
