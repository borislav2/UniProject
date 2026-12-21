<?php

namespace App\Support\Outreach;

use App\Support\Admin\BusinessMatch;
use App\Support\Opportunities\PartnerOpportunities;
use App\Models\OutreachBusiness;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\OutreachSearch;
use App\Models\OutreachSuppression;
use App\Support\SiteCheck\SiteChecker;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Обработва търсене на части (за да не изтича времето на заявката):
 * 1) пита картата за бизнесите; 2) за всеки със сайт търси имейл и проверява сайта;
 * без имейл, но с телефон, бизнесът отива в списъка за обаждане.
 */
class ProspectFinder
{
    public function __construct(
        private BusinessSearch $search,
        private EmailFinder $emails,
        private EmailVerifier $verifier,
        private SiteChecker $checker,
    ) {
    }

    /** Работи до $seconds секунди по търсенето и връща докъде е стигнало. */
    public function work(OutreachSearch $search, float $seconds = 25): array
    {
        $lock = Cache::lock('outreach-search-' . $search->id, 180);
        if (! $lock->get()) {
            return $this->progress($search->fresh());
        }

        try {
            $started = microtime(true);
            if ($search->status === 'queued') {
                $this->findBusinesses($search);
            }
            while ($search->status === 'processing' && microtime(true) - $started < $seconds) {
                $business = $search->businesses()->whereNull('processed_at')->orderBy('id')->first();
                if (! $business) {
                    $search->update(['status' => 'done']);
                    break;
                }
                $this->process($search, $business);
            }
        } finally {
            $lock->release();
        }

        return $this->progress($search->fresh());
    }

    public function progress(OutreachSearch $search): array
    {
        return [
            'id' => $search->id,
            'status' => $search->status,
            'status_label' => OutreachSearch::STATUSES[$search->status] ?? $search->status,
            'found' => $search->found,
            'processed' => $search->businesses()->whereNotNull('processed_at')->count(),
            'emails' => $search->emails,
            'calls' => $search->calls,
            'error' => $search->error,
        ];
    }

    private function findBusinesses(OutreachSearch $search): void
    {
        try {
            $found = $this->search->find($search->city, $search->category, $search->market(), $this->noSite($search));
            $search->update(['serper_pages' => $this->search->lastPages]);
        } catch (Throwable $e) {
            $search->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 250)]);

            return;
        }

        $noSite = $this->noSite($search);
        foreach ($found as $item) {
            // Режим „без сайт“: само бизнеси без собствен сайт и с телефон; тези със сайт не се записват.
            if ($noSite && (! NoSite::isNoSite($item['website']) || blank($item['phone']))) {
                continue;
            }
            // Данните от картата, които вече са в същия отговор (оценка, отзиви, вид, часове): без допълнителна заявка.
            $enrichment = array_intersect_key($item, array_flip([...BusinessEnrichment::FIELDS, 'enriched_at']));
            // Бизнес от по-старо търсене не се проверява наново.
            $business = OutreachBusiness::firstOrCreate(['external_id' => $item['external_id']], [
                'outreach_search_id' => $search->id,
                'name' => $item['name'],
                'category' => $search->category,
                'country' => $search->market(),
                'language' => Markets::language($search->market()),
                'city' => $item['city'],
                'website' => $item['website'],
                'phone' => $item['phone'],
                'map_email' => $item['email'],
            ] + $enrichment);
            // По-старият запис без тези данни ги получава при повторно намиране, без да се пипа друго.
            if (! $business->wasRecentlyCreated && $enrichment && $business->enriched_at === null) {
                $business->update($enrichment);
            }
        }

        $search->update(['status' => 'processing', 'found' => $search->businesses()->count()]);
    }

    /** Режимът „без сайт“ важи за търсенията на автопилота (без човек). Търсене на човек пази старото поведение: бизнеси със сайт и имейл. */
    private function noSite(OutreachSearch $search): bool
    {
        return $search->user_id === null && Autopilot::noSiteMode();
    }

    private function process(OutreachSearch $search, OutreachBusiness $business): void
    {
        $found = null;
        $skip = null;
        try {
            if ($this->noSite($search)) {
                // Само обаждане: нито писмо, нито проверка на сайта. Който вече е говорил с бизнеса, се пропуска (виж BusinessMatch).
                $skip = BusinessMatch::talkedReason(BusinessMatch::forInput($business->website, $business->phone, null, $business->country));
                if ($skip) {
                    Log::info('Outreach autopilot skipped a business', ['business' => $business->name, 'reason' => $skip]);
                } elseif (NoSite::isNoSite($business->website) && $this->addCall($business, true)) {
                    $search->increment('calls');
                }
                $business->update(['processed_at' => now(), 'email' => null, 'email_page' => null, 'skip_reason' => $skip]);

                return;
            }

            if ($business->website) {
                $found = $this->emails->find($business->website);
            }
            if (! $found && $business->map_email && filter_var($business->map_email, FILTER_VALIDATE_EMAIL)) {
                $found = ['email' => mb_strtolower($business->map_email), 'page' => $business->website ?? '',
                    'company_evidence' => $business->country === 'gb' && $business->website ? $this->emails->companyEvidence($business->website) : null];
            }

            // Автопилотът не пипа бизнес, с който някой вече е говорил (обаждане с резултат, LinkedIn, запитване, изпратено писмо).
            // Търсенията на човек не се пропускат: той вижда „Вече е в …“ и решава сам.
            $skip = $search->user_id === null
                ? BusinessMatch::talkedReason(BusinessMatch::forInput($business->website, $business->phone, $found['email'] ?? $business->map_email, $business->country))
                : null;
            if ($skip) {
                Log::info('Outreach autopilot skipped a business', ['business' => $business->name, 'reason' => $skip]);
            } elseif ($found && $this->addProspect($search, $business, $found)) {
                $search->increment('emails');
            } elseif (config('creatium.outreach.search_call_list') && $this->addCall($business)) {
                $search->increment('calls');
            }
        } catch (Throwable $e) {
            report($e);
        }

        $business->update(['processed_at' => now(), 'email' => $found['email'] ?? null, 'email_page' => $found['page'] ?? null, 'skip_reason' => $skip ?? null]);
    }

    private function addProspect(OutreachSearch $search, OutreachBusiness $business, array $found): bool
    {
        $email = $found['email'];
        if (OutreachSuppression::where('email', $email)->exists()) {
            return false;
        }
        $status = $this->verifier->status($email);
        if ($status === 'invalid') {
            return false;
        }

        $existing = OutreachProspect::where('email', $email)->first();
        if ($existing && $existing->status !== 'new') {
            return false;
        }

        $values = [
            'company' => $business->name,
            'phone' => $business->phone,
            'website' => $business->website,
            'industry' => $business->category,
            'city' => $business->city,
            'email_status' => $status,
            'findings' => ($domain = SiteChecker::normalizeDomain($business->website)) ? ProspectChecker::findings($this->checker, $domain) : [],
            'site_checked_at' => now(),
            'check_note' => null,
            'country' => $business->country ?: $search->market(),
            'language' => $business->language ?: Markets::language($search->market()),
            'company_evidence' => $found['company_evidence'] ?? null,
            'personalization' => $found['page'] ? 'Имейлът е публикуван на ' . $found['page'] : 'Имейлът е публикуван в картата (OpenStreetMap).',
        ];

        if ($existing) {
            $existing->update($values);
            LeadScore::apply($existing);
            PartnerOpportunities::sync($existing);

            return false;
        }
        $prospect = LeadScore::apply(OutreachProspect::create(['email' => $email, 'status' => 'new', 'outreach_search_id' => $search->id] + $values));
        PartnerOpportunities::sync($prospect);

        return true;
    }

    private function addCall(OutreachBusiness $business, bool $noSite = false): bool
    {
        if (! $business->phone || OutreachCall::isForeign($business->phone, $business->city, $business->country)) {
            return false;
        }

        $call = OutreachCall::firstOrNew(['external_id' => $business->external_id]);
        if ($call->exists) {
            // Обаждане от по-старо търсене получава оценката и отзивите, ако още ги няма. Друго не се променя.
            if ($call->enriched_at === null && ($extra = BusinessEnrichment::attributes($business))) {
                $call->update($extra);
            }

            return false;
        }
        $call->fill([
            'name' => $business->name,
            'phone' => $business->phone,
            'industry' => $business->category,
            'city' => $business->city,
            'country' => $business->country ?: 'bg',
            'language' => $business->language ?: 'bg',
            'no_site' => $noSite,
            'site_url' => $noSite ? NoSite::pageUrl($business->website) : null,
            'source_url' => str_starts_with($business->external_id, 'osm:') ? 'https://www.openstreetmap.org/' . substr($business->external_id, 4) : null,
        ] + BusinessEnrichment::attributes($business))->save();

        return true;
    }
}
