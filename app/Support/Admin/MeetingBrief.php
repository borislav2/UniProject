<?php

namespace App\Support\Admin;

use App\Models\ClientEmail;
use App\Models\LinkedinProspect;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\Project;
use App\Support\Booking;
use App\Support\Outreach\MessageTemplates;

/**
 * Бриф преди среща (ADMIN-PLAN 2.3): всичко, което знаем за едно запитване, на едно място и за печат.
 * Само чете записаното, нищо не променя и не праща. Бизнесът в другите места (писма до бизнеси, обаждания, LinkedIn)
 * се намира по запис, свързан със запитването (project_id), и по домейн/телефон (BusinessMatch, ADMIN-PLAN 1.6).
 * Бранш: от свързания потенциален клиент или обаждане (поле industry), ако за него има сайт в creatium.demos.
 */
class MeetingBrief
{
    /** @return array<string, mixed> */
    public static function for(Project $project): array
    {
        $matches = BusinessMatch::for($project);
        $ids = fn (string $type) => $matches->where('type', $type)->pluck('id')->all();

        $prospects = OutreachProspect::where('project_id', $project->id)->orWhereIn('id', $ids('prospect'))->with('approver:id,name')->get()->unique('id')->values();
        $calls = OutreachCall::where('project_id', $project->id)->orWhereIn('id', $ids('call'))->with('caller:id,name')->get()->unique('id')->values();
        $linkedin = LinkedinProspect::where('project_id', $project->id)->orWhereIn('id', $ids('linkedin'))->get()->unique('id')->values();

        $emails = ClientEmail::query()->where(function ($q) use ($project, $prospects) {
            $q->where('project_id', $project->id);
            if ($prospects->isNotEmpty()) {
                $q->orWhereIn('outreach_prospect_id', $prospects->pluck('id'));
            }
            if ($project->client_email) {
                $q->orWhereRaw('lower(to_email) = ?', [mb_strtolower(trim($project->client_email))]);
            }
        })->orderByDesc('id')->limit(15)->get();

        $timeline = ClientTimeline::for($project)->whereIn('type', ['note', 'stage', 'lead', 'check'])->take(25)->values();

        return [
            'project' => $project,
            'customer' => trim((string) preg_replace('/^(Запитване( за оферта)? от |Проверка на сайт: )/u', '', (string) $project->name)),
            'consultation' => $project->consultation_at ? Booking::label($project->consultation_at) : null,
            'consultation_at' => $project->consultation_at,
            'package' => self::package($project),
            'check' => $project->siteCheckSummary(),
            'prospects' => $prospects->map(fn (OutreachProspect $p) => [
                'name' => $p->displayName(),
                'email' => $p->email,
                'website' => $p->website,
                'industry' => $p->industry,
                'status' => OutreachProspect::STATUSES[$p->status] ?? $p->status,
                'sent_at' => $p->sent_at,
                'clicks' => (int) $p->click_count,
                'last_click' => $p->last_click_link ? (OutreachProspect::CLICK_LINKS[$p->last_click_link] ?? $p->last_click_link) : null,
                'findings' => collect($p->findings ?? [])->filter(fn ($f) => ($f['status'] ?? 'fail') !== 'ok')->map(fn ($f) => ['title' => (string) ($f['title'] ?? ''), 'detail' => (string) ($f['detail'] ?? '')])->take(6)->values()->all(),
            ])->all(),
            'calls' => $calls->map(fn (OutreachCall $c) => [
                'name' => $c->name,
                'status' => $c->status !== 'new' ? (OutreachCall::STATUSES[$c->status] ?? $c->status) : 'още не е обаждано',
                'who' => $c->caller?->name,
                'at' => $c->called_at,
                'note' => $c->note,
            ])->all(),
            'linkedin' => $linkedin->map(fn (LinkedinProspect $l) => ['name' => $l->name . ($l->company ? ' (' . $l->company . ')' : ''), 'status' => $l->statusLabel(), 'note' => $l->note])->all(),
            'emails' => $emails,
            'timeline' => $timeline,
            'matches' => $matches,
            'industry' => self::industry($project, $prospects->all(), $calls->all(), $linkedin->all()),
        ];
    }

    /** Интересът към пакет от услугата на запитването („Оферта за Core Изграждане“) и очакваната сума. @return array{label: ?string, expected: ?int, suggested: ?int} */
    private static function package(Project $project): array
    {
        $service = trim((string) $project->service);

        return [
            'label' => $service !== '' ? $project->serviceLabel() : null,
            'expected' => $project->expected_monthly,
            'suggested' => DealValue::suggestion($project),
        ];
    }

    /**
     * Бранш и кой сайт от creatium.demos му отива, ако се познава. Не гадаем по името: само поле industry на свързан запис
     * (списъкът на MessageTemplates::INDUSTRY_SLUGS). @return array{label: ?string, demo: ?array{name: string, url: string, page: ?string}}
     */
    private static function industry(Project $project, array $prospects, array $calls, array $linkedin): array
    {
        $raw = collect([...$prospects, ...$calls, ...$linkedin])->pluck('industry')->filter()->first();
        $label = $raw ? (OutreachCall::INDUSTRIES[mb_strtolower((string) $raw)] ?? (string) $raw) : null;
        $slug = MessageTemplates::industrySlug($raw);
        $demo = $slug ? collect(config('creatium.demos'))->firstWhere('slug', $slug) : null;
        $page = $slug && config("creatium.industry_pages.$slug") ? route('industry', $slug) : null;

        return [
            'label' => $label,
            'demo' => $demo ? ['name' => $demo['name'], 'url' => route('demo.show', $slug), 'page' => $page] : null,
        ];
    }
}
