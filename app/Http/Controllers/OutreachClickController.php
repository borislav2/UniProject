<?php

namespace App\Http\Controllers;

use App\Mail\OutreachMail;
use App\Models\OutreachProspect;
use Illuminate\Http\Request;

/**
 * Клик по линк в първото писмо: записва го при бизнеса и препраща към страницата. Подписан адрес, без вход.
 * Не броим нас (влезли в админа), ботове и скенери на пощата, нито кликове в първата минута след изпращането (и на напомнянето),
 * когато корпоративните филтри „отварят“ всички линкове сами.
 */
class OutreachClickController extends Controller
{
    public const BOTS = '/bot|crawl|spider|preview|scan|safelinks|proofpoint|mimecast|barracuda|headless|python|curl|wget|java\/|go-http|okhttp/i';

    public function __invoke(Request $request, OutreachProspect $prospect, string $link)
    {
        $targets = OutreachMail::targets($prospect->mailLanguage());
        abort_unless(isset($targets[$link]), 404);

        if (self::counts($request, $prospect)) {
            if (! $prospect->clicked_at || $link === 'booking') {
                \App\Support\Notify\Telegram::click($prospect, $link);
            }
            $prospect->forceFill([
                'clicked_at' => $prospect->clicked_at ?? now(),
                'last_clicked_at' => now(),
                'click_count' => $prospect->click_count + 1,
                'last_click_link' => $link,
            ])->save();
        }

        // Линкът за безплатната проверка отваря формата с попълнен сайт и имейл. Имейлът стои в сесията, никога в адреса.
        if ($link === 'check') {
            $request->session()->put(SiteCheckController::FROM_LETTER, $prospect->id);
        }

        return redirect()->away($targets[$link]);
    }

    /** Брои ли се това посещение: не нас, не ботове, не първата минута след писмото. Ползва се и от страницата с доклада. */
    public static function counts(Request $request, OutreachProspect $prospect): bool
    {
        $agent = (string) $request->userAgent();

        return $request->isMethod('get')
            && ! $request->user()
            && $agent !== '' && ! preg_match(self::BOTS, $agent)
            && ! ($prospect->sent_at && $prospect->sent_at->gt(now()->subMinute()))
            && ! ($prospect->followup_sent_at && $prospect->followup_sent_at->gt(now()->subMinute()));
    }
}
