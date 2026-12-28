<?php

namespace App\Http\Controllers;

use App\Models\OutreachProspect;
use App\Models\OutreachSuppression;
use Illuminate\Http\Request;

/**
 * Отписване от първите писма (линкът в писмото и бутонът „Отписване“ в Gmail/Outlook). Подписан адрес, без вход.
 * GET само показва бутон: защитни програми в пощата отварят линковете сами и не бива да отписват никого.
 */
class OutreachUnsubscribeController extends Controller
{
    public function __invoke(Request $request, OutreachProspect $prospect)
    {
        if (! $request->isMethod('post')) {
            return response()->view('outreach-unsubscribed', ['prospect' => $prospect, 'done' => $prospect->unsubscribed_at !== null]);
        }

        OutreachSuppression::add($prospect->email, 'unsubscribed');
        $prospect->forceFill(['status' => 'unsubscribed', 'unsubscribed_at' => $prospect->unsubscribed_at ?? now()])->save();

        // Пощата (RFC 8058) чака само код, а човекът с бутона вижда потвърждение.
        return $request->boolean('confirm')
            ? response()->view('outreach-unsubscribed', ['prospect' => $prospect, 'done' => true])
            : response()->noContent();
    }
}
