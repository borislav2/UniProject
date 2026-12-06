<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientEmail;
use App\Models\LinkedinProspect;
use App\Models\Opportunity;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\Project;
use App\Support\Outreach\Markets;
use Illuminate\Http\Request;

/** Фунията по канали за избран период: писма, обаждания и запитвания до спечелени клиенти. */
class StatsController extends Controller
{
    public const PERIODS = [7 => '7 дни', 30 => '30 дни', 90 => '90 дни', 365 => 'година'];

    public function __invoke(Request $request)
    {
        $days = array_key_exists((int) $request->query('days'), self::PERIODS) ? (int) $request->query('days') : 30;
        $from = now()->subDays($days);
        // Фунията на писмата и обажданията може да се види за една държава (LinkedIn и запитванията не са по държава).
        $country = Markets::exists($request->query('country')) ? $request->query('country') : null;

        // Писма: от бизнесите, на които първото писмо е тръгнало в периода.
        $sent = OutreachProspect::whereNotNull('sent_at')->where('sent_at', '>=', $from)->when($country, fn ($q) => $q->where('country', $country));
        $emails = [
            ['Изпратени първи писма', (clone $sent)->count()],
            ['Кликнали', (clone $sent)->whereNotNull('clicked_at')->count()],
            ['Отговорили или запитване', (clone $sent)->where(fn ($q) => $q->where('status', 'replied')->orWhereNotNull('project_id'))->count()],
            ['Спечелени', (clone $sent)->whereHas('project', fn ($q) => $q->where('stage', 'won'))->count()],
        ];
        $followups = ClientEmail::where('template', 'outreach-followup')->whereNotNull('sent_at')->where('sent_at', '>=', $from)
            ->when($country, fn ($q) => $q->whereIn('outreach_prospect_id', OutreachProspect::where('country', $country)->select('id')))->count();

        // Обаждания: последният резултат на бизнесите, обадени в периода.
        $called = OutreachCall::whereNotNull('called_at')->where('called_at', '>=', $from)->when($country, fn ($q) => $q->where('country', $country));
        $calls = [
            ['Обадени бизнеси', (clone $called)->count()],
            ['Вдигнаха', (clone $called)->where('status', '!=', 'no_answer')->count()],
            ['Интерес', (clone $called)->whereIn('status', ['interested', 'client'])->count()],
            ['Спечелени', (clone $called)->whereHas('project', fn ($q) => $q->where('stage', 'won'))->count()],
        ];

        // LinkedIn: от контактите, добавени в периода, колко са стигнали докъде (времената се пазят и когато статусът се смени по-късно).
        $added = LinkedinProspect::where('created_at', '>=', $from);
        $linkedin = [
            ['Добавени контакти', (clone $added)->count()],
            ['Покана изпратена', (clone $added)->whereNotNull('invited_at')->count()],
            ['Приета покана', (clone $added)->whereNotNull('connected_at')->count()],
            ['Писано', (clone $added)->whereNotNull('messaged_at')->count()],
            ['Отговорили', (clone $added)->whereNotNull('replied_at')->count()],
            ['Запитване', (clone $added)->whereNotNull('project_id')->count()],
            ['Спечелени', (clone $added)->whereHas('project', fn ($q) => $q->where('stage', 'won'))->count()],
        ];

        // Запитвания (сайт, Крео, проверка на сайт и превърнатите потенциални клиенти) по канал.
        $leads = Project::whereNotNull('stage')->where('created_at', '>=', $from)->get(['id', 'stage', 'lead_channel', 'lost_reason']);
        $channels = $leads->groupBy(fn ($lead) => $lead->lead_channel ?: 'Директно')->map(fn ($group, $channel) => [
            'channel' => $channel,
            'total' => $group->count(),
            'offer' => $group->whereIn('stage', ['offer', 'won'])->count(),
            'won' => $group->where('stage', 'won')->count(),
            'lost' => $group->where('stage', 'lost')->count(),
        ])->sortByDesc('total')->values();
        $pipeline = collect(Project::STAGES)->map(fn ($stage, $key) => [$stage[0], $leads->where('stage', $key)->count()])->values();
        // Загубените запитвания по причина, последните 90 дни (по кога са станали „Загубен“, не по кога са дошли): причините са възраженията от „Сценарии“,
        // стар свободен текст се брои като „Друго“ (SalesScripts::bucket).
        $lostReasons = Project::where('stage', 'lost')->where(fn ($q) => $q->where('stage_changed_at', '>=', now()->subDays(90))->orWhere(fn ($q) => $q->whereNull('stage_changed_at')->where('created_at', '>=', now()->subDays(90))))->get(['lost_reason'])
            ->map(fn ($lead) => \App\Support\Admin\SalesScripts::bucket($lead->lost_reason))->countBy()->sortDesc();

        // По държава: колко писма и обаждания са тръгнали в периода (без филтър).
        $byCountry = collect(Markets::codes())->map(fn ($code) => [
            'code' => $code,
            'emails' => OutreachProspect::whereNotNull('sent_at')->where('sent_at', '>=', $from)->where('country', $code)->count(),
            'clicked' => OutreachProspect::whereNotNull('sent_at')->where('sent_at', '>=', $from)->where('country', $code)->whereNotNull('clicked_at')->count(),
            'replied' => OutreachProspect::whereNotNull('sent_at')->where('sent_at', '>=', $from)->where('country', $code)->where(fn ($q) => $q->where('status', 'replied')->orWhereNotNull('project_id'))->count(),
            'calls' => OutreachCall::whereNotNull('called_at')->where('called_at', '>=', $from)->where('country', $code)->count(),
            'interested' => OutreachCall::whereNotNull('called_at')->where('called_at', '>=', $from)->where('country', $code)->whereIn('status', ['interested', 'client'])->count(),
        ]);

        // Възможности (всички във времето): по вид и статус.
        $opportunityCounts = Opportunity::selectRaw('kind, status, count(*) as total')->groupBy('kind', 'status')->get()
            ->groupBy('kind')->map(fn ($rows) => $rows->pluck('total', 'status'));

        return view('admin.stats', compact('opportunityCounts', 'days', 'country', 'byCountry', 'emails', 'followups', 'calls', 'linkedin', 'channels', 'pipeline', 'lostReasons'));
    }
}
