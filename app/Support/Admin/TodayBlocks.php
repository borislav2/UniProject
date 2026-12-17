<?php

namespace App\Support\Admin;

use App\Models\ClientEmail;
use App\Models\LinkedinProspect;
use App\Models\Opportunity;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\Post;
use App\Models\Project;
use App\Models\ReviewReply;
use App\Models\User;
use App\Support\Facebook\FacebookPublisher;
use App\Support\LinkedIn\LinkedInPublisher;
use App\Support\Outreach\Outreach;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Блоковете на „Днес“. Всеки блок е масив, който общият шаблон (admin/today/_block) рисува еднакво:
 * ключ, заглавие, пояснение, брой, до $limit реда с преки действия, връзка „Виж всички“ и текст, когато няма нищо.
 * Ред: title, url, chips [[текст, клас]], sub, tone (danger|warn|info), phone, actions [[текст, url, метод, primary]], pipeline (Project).
 * Кой блок за кой профил е: Profiles::todayBlocks(). $member е човекът, чийто ден гледаме (null = целият екип).
 */
class TodayBlocks
{
    private const QUIET = 'Няма нищо за днес';

    public function __construct(private ?User $member = null, private int $limit = 7) {}

    /** @param list<string> $keys @return array<string, array> */
    public function make(array $keys): array
    {
        $blocks = [];
        foreach ($keys as $key) {
            $method = 'block' . Str::studly(str_replace('-', '_', $key));
            $blocks[$key] = ['key' => $key] + $this->{$method}();
        }

        return $blocks;
    }

    private function userId(): ?int
    {
        return $this->member?->id;
    }

    /** Запитвания на човека и неразпределените (за целия екип: всички). */
    private function only(Collection $items): Collection
    {
        $id = $this->userId();

        return $id ? $items->filter(fn ($p) => ! $p->assigned_to || $p->assigned_to === $id)->values() : $items;
    }

    private function block(string $title, Collection $rows, array $extra = []): array
    {
        $count = $extra['count'] ?? $rows->count();
        unset($extra['count']);

        return array_merge([
            'title' => $title,
            'count' => $count,
            'rows' => $rows->take($this->limit)->values()->all(),
            'rest' => max(0, $count - $this->limit),
            'empty' => self::QUIET,
        ], $extra);
    }

    private function waiting($at): string
    {
        $hours = (int) $at->diffInHours(now());

        return $hours < 1 ? 'току-що' : ($hours < 24 ? "чака {$hours} ч" : 'чака ' . intdiv($hours, 24) . ' дни');
    }

    private function sofia($at)
    {
        return $at->copy()->timezone('Europe/Sofia');
    }

    /**
     * Белег „Какво да направя сега“ на ред от блок. Степен: 1 просрочено или счупено, 2 за днес по час, 3 чака отговор,
     * 5 лесно се забравя. Вътре в степента: по-старото време първо. Шаблонът не го рисува (виж nowList).
     */
    private function now(int $tier, $at, string $why, string $label, string $url): array
    {
        return ['tier' => $tier, 'at' => $at, 'why' => $why, 'label' => $label, 'url' => $url];
    }

    /** Следваща стъпка на запитване: просрочена (степен 1) или за днес (степен 2). */
    private function nextStepNow(Project $lead, $at, bool $overdue): array
    {
        $what = $lead->next_action ?: 'Свържете се';

        return $this->now($overdue ? 1 : 2, $lead->next_action_at, ($overdue ? 'Просрочена стъпка от ' . $at->format('d.m') : 'Стъпка днес в ' . $at->format('H:i')) . ': ' . Str::limit($what, 50), 'Отвори', route('admin.projects.show', $lead));
    }

    /**
     * Петте най-спешни неща от вече изчислените блокове (редовете с белег now): по степен, после по време, без повторения.
     * Блоковете са тези от профила на човека, така че профилът и табът ?user= се спазват сами.
     *
     * @param array<string, array> $blocks @return list<array{title: string, why: string, label: string, url: string, tier: int}>
     */
    public static function nowList(array $blocks, int $max = 5): array
    {
        $items = [];
        $i = 0;
        foreach ($blocks as $block) {
            foreach ($block['rows'] ?? [] as $row) {
                if (empty($row['now'])) {
                    continue;
                }
                $n = $row['now'];
                $items[] = [
                    'title' => $row['title'], 'why' => $n['why'], 'label' => $n['label'], 'url' => $n['url'], 'tier' => $n['tier'],
                    '_at' => $n['at'] ? $n['at']->getTimestamp() : PHP_INT_MAX, '_i' => $i++,
                ];
            }
        }
        usort($items, fn ($a, $b) => [$a['tier'], $a['_at'], $a['_i']] <=> [$b['tier'], $b['_at'], $b['_i']]);

        $seen = [];
        $out = [];
        foreach ($items as $item) {
            // Един и същ човек или клиент в два блока (напр. непрочетено и със стъпка) се показва веднъж, с по-спешната причина.
            $key = $item['url'] . '|' . $item['title'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            unset($item['_at'], $item['_i']);
            $out[] = $item;
            if (count($out) >= $max) {
                break;
            }
        }

        return $out;
    }

    // ---- Продажби ----

    /** Бизнесите, намерени от автопилота и „Търсене“, с готова чернова: чакат само човек да одобри (или пропусне). */
    private function blockSalesQueue(): array
    {
        $waiting = OutreachProspect::awaitingApproval();
        $count = (clone $waiting)->count();
        $rows = (clone $waiting)->orderByDesc('score')->orderBy('id')->limit($this->limit)->get()->map(function ($p) {
            $emailable = $p->canBeEmailed();

            return [
                'title' => $p->displayName(),
                'url' => route('admin.outreach.queue') . '#p' . $p->id,
                'chips' => [[$p->score . '/100', $p->score >= 70 ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800']],
                'sub' => collect([$p->marketLabel(), $p->city, $emailable ? 'чернова на ' . ($p->mailLanguage() === 'en' ? 'английски' : 'български') : 'без имейл, за обаждане'])->filter()->join(' · '),
                'tone' => $emailable ? null : 'warn',
                'actions' => [['Прегледай', route('admin.outreach.queue') . '#p' . $p->id, 'get', $emailable]],
            ];
        });

        return $this->block('За одобрение', $rows, [
            'count' => $count,
            'hint' => 'намерени и подготвени от автопилота, нищо не се праща без вас',
            'url' => route('admin.outreach.queue'),
            'empty' => 'Няма чернови за одобрение.',
        ]);
    }

    /** Нови възможности с висока оценка (поръчки, партньори): най-добрите отгоре, нищо не се подава и праща само. */
    private function blockSalesOpportunities(): array
    {
        $query = Opportunity::worthLooking()->where(fn ($q) => $this->userId() ? $q->whereNull('assigned_to')->orWhere('assigned_to', $this->userId()) : $q);
        $count = (clone $query)->count();
        $rows = (clone $query)->orderByDesc('score')->orderBy('deadline_at')->limit($this->limit)->get()->map(fn (Opportunity $o) => [
            'title' => $o->title,
            'url' => route('admin.opportunities.show', $o),
            'chips' => [[$o->score . '/100', $o->score >= 75 ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'], [$o->kindLabel(), 'bg-gray-100 text-gray-700']],
            'sub' => collect([$o->countryName(), $o->buyer, $o->deadlineText() ? 'срок ' . $o->deadlineText() . ' (' . $o->daysLeftText() . ')' : null, $o->valueText()])->filter()->join(' · '),
            'actions' => [
                ['Интересна', route('admin.opportunities.interesting', $o), 'post', true],
                ['Пропусни', route('admin.opportunities.skip', $o), 'post', false],
            ],
        ]);

        return $this->block('Нови възможности', $rows, [
            'count' => $count,
            'hint' => 'поръчки и партньори с оценка от ' . config('creatium.opportunities.badge_score') . ' нагоре, нищо не се подава само',
            'url' => route('admin.opportunities.index', ['status' => 'new', 'sort' => 'score']),
            'empty' => 'Няма нови възможности с висока оценка.',
        ]);
    }

    /** Интересни и подготвяни възможности със срок до 7 дни. */
    private function blockSalesDeadlines(): array
    {
        $query = Opportunity::dueSoon(7)->where(fn ($q) => $this->userId() ? $q->whereNull('assigned_to')->orWhere('assigned_to', $this->userId()) : $q);
        $count = (clone $query)->count();
        $rows = (clone $query)->orderBy('deadline_at')->limit($this->limit)->get()->map(fn (Opportunity $o) => [
            'title' => $o->title,
            'url' => route('admin.opportunities.show', $o),
            'chips' => [[$o->statusLabel(), $o->statusClass()]],
            'wait' => ['срок ' . $o->deadlineText() . ' (' . $o->daysLeftText() . ')', $o->daysLeft() < 3],
            'sub' => collect([$o->countryName(), $o->buyer, $o->assignee?->name])->filter()->join(' · '),
            'tone' => $o->daysLeft() < 3 ? 'danger' : 'warn',
        ]);

        return $this->block('Срокове тази седмица', $rows, [
            'count' => $count,
            'hint' => 'интересни и подготвяни, срок до 7 дни',
            'url' => route('admin.opportunities.index', ['status' => 'preparing', 'sort' => 'deadline']),
            'empty' => 'Няма близки срокове.',
        ]);
    }

    /** SEO здраве: грешките от последната проверка на сайта (по групи), най-тежките първи. Само за четене. */
    private function blockSalesSeo(): array
    {
        $report = \App\Support\Seo\SiteHealth::latest();
        $url = route('admin.seo.health');
        if (! $report) {
            return $this->block('SEO здраве', collect(), ['url' => $url, 'empty' => 'Още няма проверка на сайта.']);
        }
        $issues = $report->data['issues'] ?? [];
        $counts = $report->data['counts'] ?? [];
        $rows = collect(\App\Support\Seo\SiteHealth::ISSUES)
            ->filter(fn ($def, $code) => $def[0] === 'error' && ! empty($issues[$code]))
            ->map(fn ($def, $code) => [
                'title' => $def[1],
                'url' => $url . '#' . $code,
                'chips' => [[($counts[$code] ?? count($issues[$code])) . ' адреса', 'bg-red-100 text-red-800']],
                'sub' => collect($issues[$code])->take(2)->map(fn ($i) => $i['url'])->join(', '),
                'tone' => 'danger',
            ])->values();

        return $this->block('SEO здраве', $rows, [
            'count' => (int) $report->errors,
            'hint' => 'оценка ' . $report->score . '/100, проверка от ' . $report->ran_at->timezone('Europe/Sofia')->format('d.m H:i'),
            'url' => $url,
            'empty' => 'Няма грешки. Оценка ' . $report->score . '/100.',
        ]);
    }

    private function blockSalesConsultations(): array
    {
        $rows = $this->only(Today::consultations())->map(function ($p) {
            $at = $this->sofia($p->consultation_at);

            return [
                'title' => ($at->isToday() ? 'Днес' : 'Утре') . ', ' . $at->format('H:i') . ' · ' . $p->name,
                'url' => route('admin.projects.show', $p),
                'tone' => $at->isToday() ? 'info' : null,
                'sub' => Str::limit($p->serviceLabel(), 70),
                'phone' => $p->client_phone,
                'actions' => [['Бриф за срещата', route('admin.projects.brief', $p), 'get', $at->isToday()]],
                'now' => $at->isToday() ? $this->now(2, $p->consultation_at, 'Консултация днес в ' . $at->format('H:i'), 'Бриф', route('admin.projects.brief', $p)) : null,
            ];
        });

        return $this->block('Консултации', $rows, ['url' => route('admin.inquiries.index')]);
    }

    /** Клиенти, потвърдили платена оферта от писмо след безплатната проверка (Offers): обещахме им отговор до един работен ден. */
    private function blockSalesOffers(): array
    {
        $rows = $this->only(Project::siteChecks()->openLeads()->whereNotNull('site_check_offer')->orderBy('site_check_offer_at')->get())->map(fn ($lead) => [
            'title' => $lead->website_url ? preg_replace('#^https?://#', '', $lead->website_url) : $lead->name,
            'url' => route('admin.projects.show', $lead),
            'chips' => [[config('creatium.site_check_offers.' . $lead->site_check_offer . '.name'), 'bg-green-100 text-green-800']],
            'sub' => 'Поискан ' . $this->sofia($lead->site_check_offer_at)->format('d.m H:i') . ', отговор до един работен ден',
            'tone' => $lead->site_check_offer_at->lt(now()->subDay()) ? 'danger' : 'info',
            'phone' => $lead->client_phone,
            'mailto' => $lead->client_email,
            'pipeline' => $lead,
            'now' => $this->now($lead->site_check_offer_at->lt(now()->subDay()) ? 1 : 3, $lead->site_check_offer_at, 'Поръчка след проверка чака отговор', 'Отговори', route('admin.projects.show', $lead)),
        ]);

        return $this->block('Поръчани след проверка', $rows, ['hint' => 'платена оферта от писмо след проверката', 'url' => route('admin.site-checks.index'), 'empty' => 'Никой не е поръчвал след проверка.']);
    }

    /** Онлайн оферти (ADMIN-PLAN 2.1): приетите, които чакат обаждане, и отворените поне два пъти без отговор от клиента. */
    private function blockSalesOnlineOffers(): array
    {
        $offers = \App\Models\ClientOffer::with('project')->whereNotNull('project_id')
            ->where(fn ($q) => $q->whereNotNull('accepted_at')->orWhere(fn ($q) => $q->whereNull('question_at')->where('open_count', '>=', 2)))
            ->where('created_at', '>=', now()->subDays(\App\Support\OnlineOffers::DAYS))
            ->get()
            ->filter(fn ($o) => $o->project && ! in_array($o->project->stage, ['won', 'lost'], true) && $o->project->status !== 'Cancelled')
            ->sortBy(fn ($o) => [$o->accepted_at ? 0 : 1, ($o->accepted_at ?? $o->last_opened_at)?->getTimestamp()]);
        $byProject = $this->only($offers->unique('project_id')->map(fn ($o) => $o->project->setRelation('offerRow', $o))->values());

        $rows = $byProject->map(function ($p) {
            $o = $p->offerRow;
            $accepted = (bool) $o->accepted_at;
            $at = $accepted ? $o->accepted_at : $o->last_opened_at;

            return [
                'title' => $o->label(),
                'url' => route('admin.projects.show', $p),
                'chips' => $o->statusChips() ? [$o->statusChips()[0]] : [],
                'sub' => $accepted ? 'Приета ' . $this->sofia($at)->format('d.m H:i') . ', обадете се (приемането не е плащане)' : 'Отворена ' . $o->open_count . ' пъти, още без отговор',
                'tone' => $accepted ? 'danger' : 'info',
                'phone' => $p->client_phone,
                'mailto' => $p->client_email,
                'now' => $this->now($accepted ? 1 : 3, $at, $accepted ? 'Клиентът прие офертата онлайн' : 'Офертата е отворена ' . $o->open_count . ' пъти без отговор', $accepted ? 'Обади се' : 'Отвори', route('admin.projects.show', $p)),
            ];
        });

        return $this->block('Онлайн оферти', $rows, ['hint' => 'приети или отваряни поне два пъти', 'url' => route('admin.client-emails.index'), 'empty' => 'Няма приети или често отваряни оферти.']);
    }

    private function blockSalesUnread(): array
    {
        $rows = $this->only(Today::unread())->map(function ($lead) {
            $check = $lead->siteCheckSummary();
            $late = $lead->created_at->lt(now()->subHours(4));
            $sub = collect([Str::limit($lead->serviceLabel(), 60), $lead->lead_channel])->filter()->join(' · ');
            $chips = [];
            if ($lead->leadKind()) {
                $chips[] = [$lead->leadKindLabel(), $lead->leadKindClass()];
            }
            $chips[] = $lead->assignee ? [$lead->assignee->name, 'bg-gray-800 text-white'] : ['Без човек', 'border border-dashed border-orange-500 text-orange-700'];
            $detail = $check && $check['score'] !== null
                ? 'Оценка ' . $check['score'] . '/100 · ' . count($check['fail']) . ' ' . (count($check['fail']) === 1 ? 'проблем' : 'проблема') . ($check['fail'] ? ': ' . collect($check['fail'])->pluck('title')->take(2)->join(', ') : '')
                : Str::limit((string) $lead->description, 140);
            $actions = [];
            if (! $lead->assigned_to) {
                $actions[] = ['Поемам го', route('admin.inquiries.take', $lead), 'post', true];
            }
            $actions[] = ['Имейл', route('admin.client-emails.index', ['project' => $lead->id]), 'get', false];

            return [
                'title' => $lead->name,
                'url' => route('admin.projects.show', $lead),
                'chips' => $chips,
                'wait' => [$this->waiting($lead->created_at), $late],
                'sub' => $sub,
                'detail' => $detail,
                'tone' => $late ? 'danger' : 'info',
                'phone' => $lead->client_phone,
                'actions' => $actions,
                'pipeline' => $lead,
                'pipeline_label' => 'Обнови етапа и следващата стъпка',
                'now' => $this->now(3, $lead->created_at, 'Ново запитване, ' . $this->waiting($lead->created_at), 'Отговори', route('admin.projects.show', $lead)),
            ];
        });

        return $this->block('Нови запитвания', $rows, ['hint' => 'отговорете възможно най-бързо', 'url' => route('admin.inquiries.index', ['filter' => 'unread']), 'empty' => 'Няма непрочетени запитвания.']);
    }

    private function blockSalesDue(): array
    {
        // Подредба: по очаквана месечна сума (най-голямата първа, без сума накрая), после по час на стъпката.
        $rows = $this->only(Today::due())->sortBy([['expected_monthly', 'desc'], ['next_action_at', 'asc']])->values()->map(function ($lead) {
            $at = $this->sofia($lead->next_action_at);
            $overdue = ! $at->isToday();

            return [
                'title' => $lead->name,
                'url' => route('admin.projects.show', $lead),
                'chips' => array_values(array_filter([[$lead->stageLabel(), $lead->stageClass()], $lead->expected_monthly !== null ? [DealValue::money($lead->expected_monthly) . ' на месец', 'bg-emerald-100 text-emerald-800'] : null])),
                'sub' => '→ ' . ($lead->next_action ?: 'Свържете се') . ' · ' . ($overdue ? 'от ' . $at->format('d.m') : 'днес ' . $at->format('H:i')),
                'sub_tone' => $overdue ? 'danger' : null,
                'tone' => $overdue ? 'danger' : null,
                'phone' => $lead->client_phone,
                'pipeline' => $lead,
                'pipeline_label' => 'Готово? Запишете следващата стъпка',
                'now' => $this->nextStepNow($lead, $at, $overdue),
            ];
        });

        return $this->block('Следващи стъпки за днес', $rows, ['url' => route('admin.inquiries.index'), 'empty' => 'Няма стъпки за днес.']);
    }

    /** Обаждания днес срещу целта, обажданията отново и бутон за следващото обаждане (специален блок, не се свива). */
    private function blockSalesCalls(): array
    {
        $calls = OutreachCall::todayStats();
        $callbacks = Today::callbacks();

        return [
            'kind' => 'calls',
            'title' => 'Обаждания',
            'count' => $callbacks,
            'calls' => $calls,
            'callbacks' => $callbacks,
            'emails' => ['sent' => Outreach::sentToday(), 'limit' => Outreach::dailyLimit()],
            'rows' => [],
            'rest' => 0,
            'url' => route('admin.outreach.calls.index'),
        ];
    }

    /**
     * „Нови без сайт“ (17.12.2026): обажданията от автопилота в режим без сайт, които още никой не е набрал, по градове (първо най-многото).
     * Всеки ред води към „Следващо обаждане“ за този град. Обажданията не са закачени за човек, затова блокът е един за всички.
     */
    private function blockSalesNoSite(): array
    {
        $base = OutreachCall::where('no_site', true)->where('status', 'new');
        $count = (clone $base)->count();
        $cities = (clone $base)->selectRaw("coalesce(city, '') as city, count(*) as total")->groupBy('city')->orderByDesc('total')->orderBy('city')->limit($this->limit)->get();
        $rows = $cities->map(fn ($row) => [
            'title' => $row->city !== '' ? $row->city : 'Без град',
            'sub' => $row->total . ' нови без сайт',
            'chips' => [[(string) $row->total, 'bg-amber-100 text-amber-800']],
            'actions' => [['Звъни', route('admin.outreach.calls.next', array_filter(['no_site' => 1, 'city' => $row->city ?: null])), 'get', true]],
        ]);

        return $this->block('Нови без сайт', $rows, [
            'count' => $count,
            'hint' => 'бизнеси без сайт от автопилота, по градове',
            'url' => route('admin.outreach.calls.next', ['no_site' => 1]),
            'empty' => 'Няма нови обаждания без сайт.',
        ]);
    }

    private function blockSalesHot(): array
    {
        $rows = Today::hotProspects()->map(function ($p) {
            $actions = [];
            if ($p->project_id) {
                $actions[] = ['Запитване →', route('admin.projects.show', $p->project_id), 'get', false];
            } else {
                $actions[] = ['→ Запитване', route('admin.outreach.lead', $p), 'post', false, 'Прояви интерес: направи запитване с етапи и следваща стъпка'];
            }

            return [
                'title' => $p->displayName(),
                'sub' => 'Кликна: ' . (OutreachProspect::CLICK_LINKS[$p->last_click_link] ?? $p->last_click_link) . ' · ' . $this->sofia($p->last_clicked_at)->format('d.m H:i') . ($p->click_count > 1 ? " ({$p->click_count}×)" : ''),
                'phone' => $p->phone,
                'mailto' => $p->email,
                'tone' => 'info',
                'actions' => $actions,
            ];
        });

        return $this->block('Кликнаха по писмото', $rows, ['hint' => 'топли контакти, обадете се или пишете', 'url' => route('admin.outreach.index', ['clicked' => 1])]);
    }

    /**
     * Личният доклад за сайта (ADMIN-PLAN 1.1): бизнесите, които са отворили доклада си или са поискали оправянето от него.
     * Най-горе са поръчалите (вече запитване), после отворилите през последните 14 дни. Човекът вижда своите и без отговорник.
     */
    private function blockSalesReports(): array
    {
        $id = $this->userId();
        $base = OutreachProspect::whereNotNull('report_opened_at')->where('report_opened_at', '>=', now()->subDays(14))
            ->when($id, fn ($q) => $q->where(fn ($w) => $w->whereRaw('coalesce(cadence_started_by, approved_by) = ?', [$id])->orWhereRaw('coalesce(cadence_started_by, approved_by) is null')))
            ->orderByRaw('report_offer_at is null')->orderByDesc('report_opened_at')->with('project');
        $count = (clone $base)->count();
        $rows = (clone $base)->limit($this->limit)->get()->map(function ($p) {
            $actions = [];
            if ($p->project_id) {
                $actions[] = ['Запитване →', route('admin.projects.show', $p->project_id), 'get', true];
            } else {
                $actions[] = ['→ Запитване', route('admin.outreach.lead', $p), 'post', true, 'Направи запитване с етапи и следваща стъпка'];
            }
            $ordered = (bool) $p->report_offer_at;

            return [
                'title' => $p->displayName(),
                'chips' => $ordered ? [['Поиска оправянето', 'bg-green-100 text-green-800']] : [],
                'sub' => 'Отвори доклада ' . $this->sofia($p->report_opened_at)->format('d.m H:i') . ($p->report_open_count > 1 ? " ({$p->report_open_count}×)" : '') . ' · ' . (\App\Support\Outreach\SiteReports::summary($p) ?? ''),
                'phone' => $p->phone,
                'mailto' => $p->email,
                'tone' => $ordered ? 'danger' : 'info',
                'actions' => $actions,
                'now' => $this->now($ordered ? 1 : 3, $p->report_offer_at ?? $p->report_opened_at, $ordered ? 'Поиска оправянето от доклада' : 'Отвори личния си доклад', $p->project_id ? 'Запитване' : 'Виж', $p->project_id ? route('admin.projects.show', $p->project_id) : route('admin.outreach.index', ['q' => $p->company ?: $p->email])),
            ];
        });

        return $this->block('Отвориха доклада си', $rows, ['count' => $count, 'hint' => 'личен доклад за сайта им от писмото, силен знак за интерес', 'url' => route('admin.outreach.index', ['clicked' => 1]), 'empty' => 'Още никой не е отворил доклад.']);
    }

    /**
     * Отговори по имейл (ADMIN-PLAN 1.4): интерес, въпрос или нещо друго от последните 14 дни. Най-горе е интересът, после въпросите.
     * Бизнес, който вече е запитване, се отваря като запитване. Човекът вижда своите и тези без отговорник.
     */
    private function blockSalesReplies(): array
    {
        $id = $this->userId();
        $base = OutreachProspect::whereIn('reply_kind', ['interested', 'question', 'other'])->where('replied_at', '>=', now()->subDays(14))
            ->where(fn ($q) => $q->whereNull('project_id')->orWhereHas('project', fn ($p) => $p->whereIn('stage', ['new', 'contacted'])))
            ->when($id, fn ($q) => $q->where(fn ($w) => $w->whereRaw('coalesce(cadence_started_by, approved_by) = ?', [$id])->orWhereRaw('coalesce(cadence_started_by, approved_by) is null')))
            ->orderByRaw("case reply_kind when 'interested' then 0 when 'question' then 1 else 2 end")->orderByDesc('replied_at')->with('project');
        $count = (clone $base)->count();
        $rows = (clone $base)->limit($this->limit)->get()->map(function ($p) {
            $label = OutreachProspect::REPLY_KINDS[$p->reply_kind];
            $actions = $p->project_id
                ? [['Запитване →', route('admin.projects.show', $p->project_id), 'get', true]]
                : [['→ Запитване', route('admin.outreach.lead', $p), 'post', true, 'Направи запитване с етапи и следваща стъпка']];
            $hot = $p->reply_kind !== 'other';

            return [
                'title' => $p->displayName(),
                'chips' => [[$label, $hot ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700']],
                'sub' => $this->sofia($p->replied_at)->format('d.m H:i') . ' · ' . ($p->reply_snippet ?: 'без текст'),
                'phone' => $p->phone,
                'mailto' => $p->email,
                'tone' => $hot ? 'danger' : 'info',
                'actions' => $actions,
                'now' => $this->now($hot ? 1 : 3, $p->replied_at, 'Отговори по имейл: ' . mb_strtolower($label), $p->project_id ? 'Запитване' : 'Виж', $p->project_id ? route('admin.projects.show', $p->project_id) : route('admin.outreach.index', ['reply' => 'any'])),
            ];
        });

        return $this->block('Отговориха на писмото', $rows, ['count' => $count, 'hint' => 'засечени автоматично във входящата кутия', 'url' => route('admin.outreach.index', ['reply' => 'any']), 'empty' => 'Няма нови отговори.']);
    }

    /** Стъпките на каденцията за днес и просрочените (ADMIN-PLAN 1.5): LinkedIn, второто писмо, обаждането. Нищо не излиза само. */
    private function blockSalesCadence(): array
    {
        $tasks = \App\Support\Outreach\Cadence::tasks($this->userId());
        $rows = $tasks->map(function ($t) {
            $p = $t['prospect'];
            [$kind, $label, $url] = $t['action'];
            $actions = [[$label, $url, $kind, true]];
            if ($t['step'] !== 'followup') {
                $actions[] = ['Направено', route('admin.outreach.cadence.mark', ['prospect' => $p, 'step' => $t['step'], 'result' => 'done']), 'post', false];
            }
            $actions[] = ['Пропусни', route('admin.outreach.cadence.mark', ['prospect' => $p, 'step' => $t['step'], 'result' => 'skipped']), 'post', false];

            return [
                'title' => $p->displayName(),
                'chips' => [[\App\Support\Outreach\Cadence::STEPS[$t['step']][0], $t['overdue'] ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800']],
                'sub' => 'Ден ' . $t['day'] . ' от ' . (\App\Support\Outreach\Cadence::anchor($p)?->format('d.m') ?? '') . ($t['overdue'] ? ', срокът беше ' . $t['due']->format('d.m') : ', днес'),
                'tone' => $t['overdue'] ? 'danger' : null,
                'phone' => $t['step'] === 'call' ? $p->phone : null,
                'actions' => $actions,
            ];
        });

        return $this->block('Каденция', $rows, ['hint' => 'следващата стъпка след първото писмо', 'url' => route('admin.outreach.autopilot') . '#kadentsiya', 'empty' => 'Няма стъпки от каденцията за днес.']);
    }

    private function blockSalesFollowups(): array
    {
        $due = OutreachProspect::dueForFollowUp();
        $count = (clone $due)->count();
        $rows = (clone $due)->orderBy('sent_at')->limit($this->limit)->get()->map(fn ($p) => [
            'title' => $p->displayName(),
            'sub' => 'Писмо от ' . $this->sofia($p->sent_at)->format('d.m') . ', без отговор',
            'actions' => [['Напомни', route('admin.outreach.follow-up', $p), 'post', false]],
        ]);

        return $this->block('За напомняне', $rows, [
            'count' => $count,
            'hint' => 'без отговор ' . config('creatium.outreach.followup_after_days') . '+ дни',
            'url' => route('admin.outreach.index', ['followup' => 1]),
            'empty' => 'Никой не чака напомняне.',
        ]);
    }

    private function blockSalesNostep(): array
    {
        $rows = $this->only(Today::withoutNextStep())->map(fn ($lead) => [
            'title' => $lead->name,
            'url' => route('admin.projects.show', $lead),
            'chips' => [[$lead->stageLabel(), $lead->stageClass()]],
            'tone' => 'warn',
            'phone' => $lead->client_phone,
            'pipeline' => $lead,
            'pipeline_label' => 'Запишете следваща стъпка',
            'now' => $this->now(5, $lead->created_at, 'Няма следваща стъпка', 'Запиши стъпка', route('admin.projects.show', $lead)),
        ]);

        return $this->block('Без следваща стъпка', $rows, ['hint' => 'лесно се забравят', 'url' => route('admin.inquiries.index')]);
    }

    // ---- Сайтове и техника ----

    private function blockDevProjects(): array
    {
        $id = $this->userId();
        $query = Project::clientProjects()->where('status', 'In Progress')->with('assignee')
            ->when($id, fn ($q) => $q->orderByRaw('case when assigned_to = ? then 0 else 1 end', [$id]))
            ->orderByRaw('end_date is null')->orderBy('end_date');
        $rows = $query->get()->map(function ($p) use ($id) {
            $late = $p->end_date && $p->end_date->isPast();

            return [
                'title' => $p->name,
                'url' => route('admin.projects.show', $p),
                'chips' => array_values(array_filter([
                    $p->assignee ? [$p->assignee->id === $id ? 'Мой' : $p->assignee->name, $p->assignee->id === $id ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700'] : null,
                ])),
                'sub' => $p->end_date ? ($late ? 'Срокът мина на ' : 'Срок ') . $p->end_date->format('d.m.Y') : 'Без краен срок',
                'sub_tone' => $late ? 'danger' : null,
                'tone' => $late ? 'danger' : null,
                'actions' => [['Редакция', route('admin.projects.edit', $p), 'get', false]],
            ];
        });

        return $this->block('Проекти в работа', $rows, ['url' => route('admin.projects.index', ['filter' => 'active']), 'empty' => 'Няма проекти в работа.']);
    }

    /** Абонати със спрял сайт, изтичащ SSL/домейн, закъсняло или наближаващо плащане (до 5 дни). */
    private function blockDevClients(): array
    {
        $rows = Project::subscribers()->with('payments')->orderBy('name')->get()->map(function ($client) {
            $payment = $client->paymentState();
            $problems = SiteMonitor::problems($client);
            $chips = [];
            foreach ($problems as $problem) {
                $chips[] = [$problem, 'bg-red-100 text-red-800'];
            }
            if ($payment['state'] === 'late') {
                $chips[] = ['Плащането закъснява ' . $payment['days'] . ' дни', 'bg-red-100 text-red-800'];
            } elseif ($payment['state'] === 'upcoming' && $payment['days'] <= 5) {
                $chips[] = [$payment['days'] === 0 ? 'Плащане днес' : 'Плащане след ' . $payment['days'] . ' дни', 'bg-amber-100 text-amber-800'];
            }
            if (! $chips) {
                return null;
            }
            $actions = [];
            if ($payment['state'] !== 'paid' && ($payment['state'] === 'late' || $payment['days'] <= 5)) {
                $actions[] = ['Платено', route('admin.clients.paid', $client), 'post', false];
            }
            if ($client->website_url) {
                $actions[] = ['Провери сега', route('admin.clients.check', $client), 'post', false];
            }

            return [
                'title' => $client->name,
                'url' => route('admin.clients.index'),
                'chips' => $chips,
                'sub' => $client->website_url ?: null,
                'tone' => $problems || $payment['state'] === 'late' ? 'danger' : 'warn',
                'phone' => $client->client_phone,
                'actions' => $actions,
                'now' => $problems || $payment['state'] === 'late'
                    ? $this->now(1, $payment['state'] === 'late' ? now()->subDays((int) $payment['days']) : now(), $payment['state'] === 'late' ? 'Плащането закъснява ' . $payment['days'] . ' дни' : 'Проблем със сайта: ' . array_values($problems)[0], 'Отвори', route('admin.clients.index'))
                    : null,
            ];
        })->filter()->sortBy(fn ($r) => $r['tone'] === 'danger' ? 0 : 1)->values();

        return $this->block('Клиенти на абонамент', $rows, ['hint' => 'сайтове и плащания', 'url' => route('admin.clients.index'), 'empty' => 'Сайтовете работят, плащанията са наред.']);
    }

    private function blockDevSiteChecks(): array
    {
        $rows = Project::siteChecks()->whereNull('read_at')->latest()->get()->map(function ($p) {
            $summary = $p->siteCheckSummary();
            $score = $summary['score'] ?? null;

            return [
                'title' => $summary['domain'] ?? $p->website_url ?? $p->name,
                'url' => route('admin.projects.show', $p),
                'chips' => $score !== null ? [['Оценка ' . $score . '/100', $score >= 80 ? 'bg-green-100 text-green-800' : ($score >= 50 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800')]] : [],
                'sub' => collect($summary['fail'] ?? [])->pluck('title')->take(2)->join(', ') ?: null,
                'wait' => [$this->waiting($p->created_at), $p->created_at->lt(now()->subHours(24))],
                'tone' => 'info',
                'phone' => $p->client_phone,
                'actions' => [['Отвори', route('admin.projects.show', $p), 'get', false]],
            ];
        });

        return $this->block('Нови проверки на сайт', $rows, ['url' => route('admin.site-checks.index'), 'empty' => 'Няма непрочетени проверки.']);
    }

    /** Личните прегледи към безплатните проверки на сайт, които са за днес или вече са просрочени (обещахме ги до два работни дни). */
    private function blockDevReviews(): array
    {
        $rows = $this->only(Project::reviewsPending()
            ->where('review_due_at', '<=', now('Europe/Sofia')->endOfDay()->utc())
            ->orderBy('review_due_at')->get())
            ->map(function ($p) {
                $overdue = $p->review_due_at->isPast();
                $summary = $p->siteCheckSummary();
                $goal = \App\Support\SiteCheck\ReviewDue::goalLabel($p->check_goal);

                return [
                    'title' => $summary['domain'] ?? $p->website_url ?? $p->name,
                    'url' => route('admin.projects.show', $p),
                    'chips' => [$overdue ? ['Просрочен', 'bg-red-100 text-red-800'] : ['Днес', 'bg-amber-100 text-amber-800']],
                    'sub' => 'Личен преглед до ' . \App\Support\SiteCheck\ReviewDue::label($p->review_due_at) . ($goal ? ' · цел ' . $goal : ''),
                    'sub_tone' => $overdue ? 'danger' : null,
                    'tone' => $overdue ? 'danger' : 'warn',
                    'phone' => $p->client_phone,
                    'actions' => [['Изпрати личния преглед', route('admin.client-emails.create', ['template' => 'site-review', 'project' => $p->id]), 'get', true]],
                    'now' => $this->now($overdue ? 1 : 2, $p->review_due_at, ($overdue ? 'Просрочен' : 'За днес') . ' личен преглед на сайт', 'Изпрати прегледа', route('admin.client-emails.create', ['template' => 'site-review', 'project' => $p->id])),
                ];
            });

        return $this->block('Лични прегледи за изпращане', $rows, ['hint' => 'до два работни дни', 'url' => route('admin.site-checks.index'), 'empty' => 'Няма прегледи за днес.']);
    }

    private function blockDevLeads(): array
    {
        $id = $this->userId();
        $rows = Project::openLeads()->with('assignee')
            ->when($id, fn ($q) => $q->where('assigned_to', $id), fn ($q) => $q->whereNotNull('assigned_to'))
            ->whereNotNull('next_action_at')->orderBy('next_action_at')->get()->map(function ($lead) {
                $at = $this->sofia($lead->next_action_at);
                $overdue = $lead->next_action_at->lt(now()->startOfDay());

                return [
                    'title' => $lead->name,
                    'url' => route('admin.projects.show', $lead),
                    'chips' => [[$lead->stageLabel(), $lead->stageClass()]],
                    'sub' => '→ ' . ($lead->next_action ?: 'Свържете се') . ' · ' . ($at->isToday() ? 'днес ' . $at->format('H:i') : ($overdue ? 'от ' : 'на ') . $at->format('d.m')),
                    'sub_tone' => $overdue ? 'danger' : null,
                    'tone' => $overdue ? 'danger' : null,
                    'phone' => $lead->client_phone,
                    'pipeline' => $lead,
                    'pipeline_label' => 'Готово? Запишете следващата стъпка',
                    'now' => $lead->next_action_at->lte(now('Europe/Sofia')->endOfDay()->utc()) ? $this->nextStepNow($lead, $at, $overdue) : null,
                ];
            });

        return $this->block($id ? 'Моите запитвания със следваща стъпка' : 'Запитвания със следваща стъпка', $rows, ['url' => route('admin.inquiries.index')]);
    }

    private function blockDevHealth(): array
    {
        $rows = collect(SystemHealth::warnings())->map(fn ($w) => [
            'title' => $w['name'],
            'url' => route('admin.health'),
            'chips' => [[$w['group'], 'bg-gray-100 text-gray-700']],
            'sub' => $w['text'],
            'fix' => $w['fix'] ?? null,
            'tone' => 'warn',
        ]);

        return $this->block('Здраве на системата', $rows, ['url' => route('admin.health'), 'empty' => 'Всичко е наред.']);
    }

    // ---- Бранд и съдържание ----

    private function blockBrandPosts(): array
    {
        $scheduled = Post::where('status', 'published')->where('published_at', '>', now())->orderBy('published_at')->get();
        $drafts = Post::where('status', 'draft')->latest('updated_at')->get();
        $rows = $scheduled->map(fn ($post) => [
            'title' => $post->trOrBg('title') ?: 'Без заглавие',
            'url' => route('admin.posts.edit', $post),
            'chips' => [['Насрочена', 'bg-sky-100 text-sky-800']],
            'sub' => 'Излиза ' . $this->sofia($post->published_at)->format('d.m.Y') . ' в ' . $this->sofia($post->published_at)->format('H:i'),
            'actions' => [['Редактирай', route('admin.posts.edit', $post), 'get', false]],
            'now' => $this->sofia($post->published_at)->isToday() && ! $post->cover_image
                ? $this->now(2, $post->published_at, 'Статия излиза днес в ' . $this->sofia($post->published_at)->format('H:i') . ' без корица', 'Добави корица', route('admin.posts.edit', $post))
                : null,
        ])->concat($drafts->map(fn ($post) => [
            'title' => $post->trOrBg('title') ?: 'Без заглавие',
            'url' => route('admin.posts.edit', $post),
            'chips' => [['Чернова', 'bg-amber-100 text-amber-800']],
            'sub' => 'Последна промяна ' . $this->sofia($post->updated_at)->format('d.m.Y'),
            'tone' => 'warn',
            'actions' => [['Редактирай', route('admin.posts.edit', $post), 'get', false]],
        ]));

        return $this->block('Блог: насрочени и чернови', $rows, [
            'count' => $scheduled->count() + $drafts->count(),
            'extra' => ['scheduled' => $scheduled->count(), 'drafts' => $drafts->count()],
            'url' => route('admin.posts.index'),
            'empty' => 'Няма насрочени статии и чернови.',
        ]);
    }

    /** Facebook и LinkedIn: само проблемите (нужен е ключ, спряно, изтича, неуспешна публикация) с бутон „Опитай пак“. */
    private function blockBrandAutopost(): array
    {
        $rows = collect();
        $summary = [];
        $fbPaused = FacebookPublisher::paused();
        if (! FacebookPublisher::configured()) {
            $summary[] = 'Facebook не е свързан';
        } elseif ($fbPaused) {
            $rows->push(['now' => $this->now(1, now(), 'Facebook не публикува', 'Виж', route('admin.posts.index')), 'title' => 'Facebook е спрян', 'sub' => $fbPaused, 'tone' => 'danger', 'fix' => 'php artisan creatium:facebook-connect', 'url' => route('admin.posts.index')]);
        } else {
            $summary[] = 'Facebook излиза автоматично';
        }
        $liDays = LinkedInPublisher::daysLeft();
        if (! LinkedInPublisher::configured()) {
            $summary[] = 'LinkedIn не е свързан';
        } elseif (LinkedInPublisher::expired()) {
            $rows->push(['now' => $this->now(1, now(), 'Ключът за LinkedIn е изтекъл', 'Виж', route('admin.posts.index')), 'title' => 'Ключът за LinkedIn е изтекъл', 'sub' => 'Статиите не излизат, докато не се поднови.', 'tone' => 'danger', 'fix' => 'php artisan creatium:linkedin-connect', 'url' => route('admin.posts.index')]);
        } elseif (LinkedInPublisher::paused()) {
            $rows->push(['now' => $this->now(1, now(), 'LinkedIn не публикува', 'Виж', route('admin.posts.index')), 'title' => 'LinkedIn е спрян', 'sub' => LinkedInPublisher::paused(), 'tone' => 'danger', 'fix' => 'php artisan creatium:linkedin-connect', 'url' => route('admin.posts.index')]);
        } elseif ($liDays !== null && $liDays < 10) {
            $rows->push(['title' => "Ключът за LinkedIn изтича след {$liDays} " . ($liDays === 1 ? 'ден' : 'дни'), 'sub' => 'Подновете го навреме.', 'tone' => 'warn', 'fix' => 'php artisan creatium:linkedin-connect', 'url' => route('admin.posts.index')]);
        } else {
            $summary[] = 'LinkedIn излиза автоматично';
        }

        $failed = Post::where(fn ($q) => $q->where(fn ($w) => $w->whereNotNull('facebook_error')->whereNull('facebook_post_id'))->orWhere(fn ($w) => $w->whereNotNull('linkedin_error')->whereNull('linkedin_post_id')))->latest('updated_at')->limit(10)->get();
        foreach ($failed as $post) {
            foreach (['facebook' => 'Facebook', 'linkedin' => 'LinkedIn'] as $net => $name) {
                $error = $post->{$net . '_error'};
                if ($error && ! $post->{$net . '_post_id'}) {
                    $rows->push([
                        'title' => ($post->trOrBg('title') ?: 'Статия'),
                        'url' => route('admin.posts.edit', $post),
                        'chips' => [[$name . ': грешка', 'bg-red-100 text-red-800']],
                        'sub' => Str::limit($error, 120),
                        'tone' => 'danger',
                        'now' => $this->now(2, $post->updated_at, 'Неуспешна публикация в ' . $name, 'Опитай пак', route('admin.posts.edit', $post)),
                        'actions' => [['Опитай пак', route('admin.posts.' . $net, $post), 'post', true]],
                    ]);
                }
            }
        }

        return $this->block('Публикуване във Facebook и LinkedIn', $rows, ['url' => route('admin.posts.index'), 'empty' => implode(' · ', $summary) ?: self::QUIET]);
    }

    private function blockBrandLinkedin(): array
    {
        $id = $this->userId();
        $due = Today::linkedinDue($id);
        $today = \App\Support\Admin\TeamActivity::counts($id, \App\Support\Admin\TeamActivity::startOfToday());
        $limit = (int) config('creatium.outreach.linkedin_daily_invites');
        $rows = $due->map(function (LinkedinProspect $c) {
            $past = $c->next_action_at->toDateString() < now('Europe/Sofia')->toDateString();

            return [
                'title' => $c->name,
                'url' => $c->profile_url,
                'external' => true,
                'chips' => [[$c->statusLabel(), $c->statusClass()]],
                'sub' => ($past ? 'от ' . $c->next_action_at->format('d.m') : 'днес') . ($c->note ? ' · ' . Str::limit($c->note, 90) : ''),
                'sub_tone' => $past ? 'danger' : null,
                'tone' => $past ? 'danger' : null,
                'now' => $this->now($past ? 1 : 2, $c->next_action_at, 'LinkedIn: време е да напишете на ' . $c->name, 'Отбележи', route('admin.linkedin.index', ['due' => 1, 'q' => $c->name])),
                'actions' => [['Отбележи →', route('admin.linkedin.index', ['due' => 1, 'q' => $c->name]), 'get', false]],
            ];
        });

        return $this->block('LinkedIn: време е да напишете', $rows, [
            'hint' => "днес {$today['linkedin_invites']} / {$limit} покани, {$today['linkedin_messages']} съобщения",
            'url' => route('admin.linkedin.index', ['due' => 1]),
            'empty' => "Няма контакти за днес. Покани днес: {$today['linkedin_invites']} / {$limit}.",
            'meter' => [$today['linkedin_invites'], $limit],
        ]);
    }

    private function blockBrandReviews(): array
    {
        $rows = ReviewReply::latest()->where('created_at', '>=', now()->subDays(7))->get()->map(fn ($r) => [
            'title' => $r->business_name,
            'url' => route('admin.reviews.show', $r),
            'chips' => [[str_repeat('★', (int) $r->rating), 'bg-amber-100 text-amber-800']],
            'sub' => collect([$r->reviewer_name, $this->sofia($r->created_at)->format('d.m H:i')])->filter()->join(' · '),
            'actions' => [['Отвори', route('admin.reviews.show', $r), 'get', false]],
        ]);

        return $this->block('Отговори на отзиви', $rows, ['hint' => 'последните 7 дни', 'url' => route('admin.reviews.index'), 'empty' => 'Няма нови отговори тази седмица.']);
    }

    /** Абонати, на които още не е изпратен месечен отчет този месец. */
    private function blockBrandReports(): array
    {
        $rows = \App\Support\Admin\MonthlyReports::pending()->map(fn ($client) => [
            'title' => $client->name,
            'url' => route('admin.clients.index'),
            'sub' => collect([$client->package, $client->client_email])->filter()->join(' · '),
            'now' => $this->now(5, now()->startOfMonth(), 'Месечен отчет за изпращане', 'Подготви отчет', route('admin.client-emails.create', ['template' => 'monthly-report', 'project' => $client->id])),
            'actions' => [['Подготви отчет', route('admin.client-emails.create', ['template' => 'monthly-report', 'project' => $client->id]), 'get', true]],
        ]);

        return $this->block('Месечни отчети за изпращане', $rows, ['hint' => $this->sofia(now())->locale('bg')->isoFormat('MMMM'), 'url' => route('admin.clients.index'), 'empty' => 'Всички отчети за месеца са изпратени.']);
    }

    private function blockBrandEmails(): array
    {
        $rows = ClientEmail::with('project')->whereNull('outreach_prospect_id')->where('created_at', '>=', now()->subDays(7))->latest()->limit(40)->get()->map(fn ($m) => [
            'title' => $m->subject,
            'chips' => array_values(array_filter([
                [$m->templateLabel(), 'bg-gray-100 text-gray-700'],
                $m->sent_at ? null : ['Не е изпратен', 'bg-red-100 text-red-800'],
            ])),
            'sub' => $m->to_email . ' · ' . $this->sofia($m->sent_at ?? $m->created_at)->format('d.m H:i'),
            'tone' => $m->sent_at ? null : 'danger',
            'url' => $m->project_id ? route('admin.projects.show', $m->project_id) : null,
        ]);

        return $this->block('Последни имейли до клиенти', $rows, ['hint' => 'последните 7 дни', 'url' => route('admin.client-emails.index'), 'empty' => 'Няма изпратени имейли тази седмица.']);
    }

    // ---- Числата най-горе ----

    /** @param array<string, array> $blocks @return list<array{label: string, value: mixed, of?: mixed, hot?: bool, note?: ?string, url?: ?string, meter?: ?array}> */
    public static function kpis(string $profile, array $blocks): array
    {
        $count = fn (string $key) => $blocks[$key]['count'] ?? 0;
        $calls = $blocks['sales-calls'] ?? null;

        $sales = fn () => [
            ['label' => 'За одобрение', 'value' => $count('sales-queue'), 'hot' => $count('sales-queue') > 0, 'url' => route('admin.outreach.queue')],
            ['label' => 'Нови възможности', 'value' => $count('sales-opportunities'), 'hot' => $count('sales-opportunities') > 0, 'url' => route('admin.opportunities.index', ['status' => 'new', 'sort' => 'score'])],
            ['label' => 'Непрочетени', 'value' => $count('sales-unread'), 'hot' => $count('sales-unread') > 0, 'url' => route('admin.inquiries.index', ['filter' => 'unread'])],
            ['label' => 'Стъпки за днес', 'value' => $count('sales-due'), 'hot' => collect($blocks['sales-due']['rows'] ?? [])->contains(fn ($r) => ($r['tone'] ?? null) === 'danger')],
            ['label' => 'Обаждания', 'value' => $calls['calls']['total'] ?? 0, 'of' => $calls['calls']['goal'] ?? null, 'note' => ($calls['callbacks'] ?? 0) ? $calls['callbacks'] . ' отново днес' : null, 'url' => route('admin.outreach.calls.next'), 'meter' => [$calls['calls']['total'] ?? 0, $calls['calls']['goal'] ?? 1]],
            ['label' => 'Първи писма днес', 'value' => $calls['emails']['sent'] ?? 0, 'of' => $calls['emails']['limit'] ?? null, 'url' => route('admin.outreach.index'), 'meter' => [$calls['emails']['sent'] ?? 0, $calls['emails']['limit'] ?? 1]],
            ['label' => 'Кликнали по писмата', 'value' => $count('sales-hot'), 'hot' => $count('sales-hot') > 0],
        ];

        return match ($profile) {
            'dev' => [
                ['label' => 'Проекти в работа', 'value' => $count('dev-projects'), 'url' => route('admin.projects.index', ['filter' => 'active'])],
                ['label' => 'Клиенти с проблем', 'value' => $count('dev-clients'), 'hot' => $count('dev-clients') > 0, 'url' => route('admin.clients.index')],
                ['label' => 'Нови проверки', 'value' => $count('dev-site-checks'), 'url' => route('admin.site-checks.index')],
                ['label' => 'Лични прегледи', 'value' => $count('dev-reviews'), 'hot' => $count('dev-reviews') > 0, 'url' => route('admin.site-checks.index')],
                ['label' => 'Със следваща стъпка', 'value' => $count('dev-leads')],
                ['label' => 'Предупреждения', 'value' => $count('dev-health'), 'hot' => $count('dev-health') > 0, 'url' => route('admin.health')],
            ],
            'brand' => [
                ['label' => 'Насрочени статии', 'value' => $blocks['brand-posts']['extra']['scheduled'] ?? 0, 'url' => route('admin.posts.index')],
                ['label' => 'Чернови', 'value' => $blocks['brand-posts']['extra']['drafts'] ?? 0, 'hot' => ($blocks['brand-posts']['extra']['drafts'] ?? 0) > 0],
                ['label' => 'LinkedIn за днес', 'value' => $count('brand-linkedin'), 'hot' => $count('brand-linkedin') > 0, 'url' => route('admin.linkedin.index', ['due' => 1]), 'meter' => $blocks['brand-linkedin']['meter'] ?? null],
                ['label' => 'Проблеми с публикуване', 'value' => $count('brand-autopost'), 'hot' => $count('brand-autopost') > 0],
                ['label' => 'Отчети за изпращане', 'value' => $count('brand-reports'), 'url' => route('admin.clients.index')],
            ],
            default => $sales(),
        };
    }
}
