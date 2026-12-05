<?php

namespace App\Http\Controllers;

use App\Models\ClientOffer;
use App\Support\OnlineOffers;
use Illuminate\Http\Request;

/**
 * Онлайн офертата /oferta/{token} (ADMIN-PLAN 2.1). Адресът е случаен и недоловим, страницата е noindex и без sitemap.
 * GET записва отваряне (не броим влезли в админа и ботове), „Приемам“ и „Имам въпрос“ са POST с CSRF и ограничение.
 * Приемането не е плащане. След 60 дни линкът показва учтива страница с бутон за връзка.
 */
class OnlineOfferController extends Controller
{
    public function show(Request $request, string $token)
    {
        $offer = $this->find($token);
        if ($offer->isExpired()) {
            return $this->expired($token);
        }

        OnlineOffers::recordOpen($offer, $request->userAgent(), (bool) $request->user());

        return gview('online-offer', OnlineOffers::page($offer->fresh()) + ['done' => session('offer_done')]);
    }

    public function accept(Request $request, string $token)
    {
        $offer = $this->find($token);
        if ($offer->isExpired()) {
            return $this->expired($token);
        }
        OnlineOffers::accept($offer);

        return redirect(OnlineOffers::url($offer))->with('offer_done', 'accepted');
    }

    public function question(Request $request, string $token)
    {
        $offer = $this->find($token);
        if ($offer->isExpired()) {
            return $this->expired($token);
        }
        $data = $request->validate(['message' => 'required|string|max:2000'], ['message.required' => __('Напишете въпроса си, моля.')]);
        OnlineOffers::ask($offer, trim($data['message']));

        return redirect(OnlineOffers::url($offer))->with('offer_done', 'asked');
    }

    private function find(string $token): ClientOffer
    {
        return ClientOffer::where('token', $token)->firstOrFail();
    }

    private function expired(string $token)
    {
        return response(gview('online-offer-expired', ['text' => (array) site('online_offer'), 'noindex' => true, 'hreflangAlternates' => [], 'pageAlternates' => OnlineOffers::alternates($token)]), 410);
    }
}
