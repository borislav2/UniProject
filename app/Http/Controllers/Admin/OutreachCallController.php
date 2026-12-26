<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutreachCall;
use App\Support\Admin\BusinessMatch;
use App\Support\Outreach\CallBrief;
use App\Support\Outreach\CallOutcomes;
use App\Support\Outreach\CommercialScore;
use App\Support\Outreach\MessageTemplates;
use App\Support\Outreach\Markets;
use App\Support\Outreach\Outreach;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** „Потенциални клиенти“ → „Без сайт“: бизнеси без сайт от Harvey, за обаждане по телефона. */
class OutreachCallController extends Controller
{
    public function index(Request $request)
    {
        // Списъкът помни последните филтри и страница: връщане от менюто отваря същото място („?reset=1“ ги чисти).
        $remembered = $request->session()->get('outreach_calls_list_query');
        if ($request->boolean('reset')) {
            $request->session()->forget('outreach_calls_list_query');

            return redirect()->route('admin.outreach.calls.index');
        }
        if ($request->query() === [] && $remembered) {
            return redirect()->route('admin.outreach.calls.index', $remembered);
        }
        $request->session()->put('outreach_calls_list_query', array_filter($request->only(['status', 'country', 'city', 'industry', 'phone', 'mobile', 'due', 'no_site', 'page'])) ?: null);

        $filters = $this->filters($request);
        $path = config('creatium.outreach.harvey_no_website_csv');
        $today = OutreachCall::today();

        $calls = $this->filtered($filters)
                ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
                ->when($filters['due'], fn ($q) => $q->whereDate('callback_on', '<=', $today)->whereNotIn('status', OutreachCall::FINAL_STATUSES))
                ->orderByRaw('case when callback_on is not null and date(callback_on) <= ? then 0 else 1 end', [$today])
                ->orderByRaw("case when status = 'new' then 0 else 1 end")
                ->orderByRaw('case when phone is null then 1 else 0 end')
                ->orderByDesc('is_mobile')->orderBy('city')->orderBy('name')
                ->paginate(50)->withQueryString();

        return view('admin.outreach.calls', [
            'calls' => $calls,
            'matches' => BusinessMatch::forMany($calls),
            'counts' => OutreachCall::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'dueCount' => OutreachCall::whereDate('callback_on', '<=', $today)->whereNotIn('status', OutreachCall::FINAL_STATUSES)->count(),
            'queueCount' => $this->filtered($filters)->queue()->count(),
            'today' => OutreachCall::todayStats(),
            'noSiteCount' => OutreachCall::where('no_site', true)->count(),
            'cities' => OutreachCall::whereNotNull('city')->when($filters['country'], fn ($q, $v) => $q->where('country', $v))->when($filters['no_site'], fn ($q) => $q->where('no_site', true))->distinct()->orderBy('city')->pluck('city'),
            'countries' => OutreachCall::selectRaw('country, count(*) as total')->groupBy('country')->pluck('total', 'country'),
            'industries' => OutreachCall::whereNotNull('industry')->distinct()->orderBy('industry')->pluck('industry'),
            'filters' => $filters,
            'serverCsv' => is_readable($path) ? Carbon::createFromTimestamp(filemtime($path)) : null,
        ]);
    }

    /**
     * „Следващо обаждане“: един бизнес от опашката (OutreachCall::queue) със скрипта за разговора.
     * Текущият бизнес е в адреса (?call=), така че обновяването на страницата го пази; без него се отваря
     * последният незавършен от сесията или първият в опашката. Филтрите (град, вид, мобилен) също са в адреса.
     * „Пропусни“ го скрива до края на сесията; „Назад“ връща предишния (OutreachCallController::back).
     */
    public function next(Request $request)
    {
        $filters = $this->filters($request);
        $session = $request->session();
        $skipped = $session->get('outreach_calls_skipped', []);
        $queue = $this->filtered($filters)->queue()->whereNotIn('id', $skipped);

        if (! $request->filled('call')) {
            // Връщане към страницата: продължаваме от бизнеса, на който сте били, ако още чака обаждане.
            $resume = $session->get('outreach_calls_current');
            $call = ($resume ? (clone $queue)->whereKey($resume)->first() : null) ?? (clone $queue)->first();
            if ($call) {
                return redirect()->route('admin.outreach.calls.next', $this->filterQuery($filters) + ['call' => $call->id]);
            }
        }

        $call = $request->filled('call') ? OutreachCall::find($request->integer('call')) : null;
        if ($request->filled('call') && ! $call) {
            return redirect()->route('admin.outreach.calls.next', $this->filterQuery($filters));
        }
        if ($call) {
            $session->put('outreach_calls_current', $call->id);
        }

        return view('admin.outreach.call-next', [
            'call' => $call,
            'left' => $queue->count(),
            'today' => OutreachCall::todayStats(),
            'filters' => $filters,
            'query' => $this->filterQuery($filters),
            'matches' => $matches = $call ? BusinessMatch::for($call) : collect(),
            'brief' => $call ? CallBrief::for($call, $matches, $request->user()) : null,
            'outcomeGroups' => CallOutcomes::groups(),
            'messages' => $call ? MessageTemplates::forCall($call, $request->user()) : [],
            'canGoBack' => $session->get('outreach_calls_history', []) !== [],
            // Отворен с „Назад“: показваме записания резултат, за да се поправи.
            'revisit' => $request->boolean('back'),
        ]);
    }

    public function skip(Request $request, OutreachCall $call)
    {
        $request->session()->push('outreach_calls_skipped', $call->id);
        $this->remember($request, $call);

        return redirect()->route('admin.outreach.calls.next', $this->filterQuery($this->filters($request)));
    }

    /** „Назад“: предишният бизнес от „Следващо обаждане“ (запазен или пропуснат), за да се поправи резултатът. */
    public function back(Request $request)
    {
        $filters = $this->filters($request);
        $history = $request->session()->get('outreach_calls_history', []);
        $previous = array_pop($history);
        $request->session()->put('outreach_calls_history', $history);
        if ($previous) {
            // Пропуснатият вече не е скрит, щом се върнем към него.
            $request->session()->put('outreach_calls_skipped', array_values(array_diff($request->session()->get('outreach_calls_skipped', []), [$previous])));
        }

        return redirect()->route('admin.outreach.calls.next', $this->filterQuery($filters) + ($previous ? ['call' => $previous, 'back' => 1] : []));
    }

    /** Историята за „Назад“ (последните 50) и край на „текущия“ бизнес, щом е обработен. */
    private function remember(Request $request, OutreachCall $call): void
    {
        $session = $request->session();
        $history = array_values(array_diff($session->get('outreach_calls_history', []), [$call->id]));
        $history[] = $call->id;
        $session->put('outreach_calls_history', array_slice($history, -50));
        if ($session->get('outreach_calls_current') === $call->id) {
            $session->forget('outreach_calls_current');
        }
    }

    /** Внася последния списък без сайт, изнесен от Harvey на сървъра. */
    public function import()
    {
        $path = config('creatium.outreach.harvey_no_website_csv');
        if (! is_readable($path)) {
            return redirect()->route('admin.outreach.calls.index')->with('send_error', 'Няма списък без сайт от Harvey на сървъра (' . $path . '). Изнася се всеки ден заедно с имейлите.');
        }

        $result = Outreach::importCalls($path);

        return redirect()->route('admin.outreach.calls.index')->with('success', "От сървъра: {$result['added']} нови, {$result['updated']} обновени, {$result['skipped']} пропуснати, {$result['foreign']} извън България.");
    }

    public function update(Request $request, OutreachCall $call)
    {
        $validated = $request->validate([
            'outcome' => ['nullable', 'required_without:status', Rule::in(array_keys(CallOutcomes::OUTCOMES))],
            // Старият начин (само статус) работи както преди: статусите се превеждат към резултат.
            'status' => ['nullable', 'required_without:outcome', Rule::in(array_keys(OutreachCall::STATUSES))],
            'note' => 'nullable|string|max:1000',
            'callback_on' => 'nullable|date',
        ]);

        // Един бизнес се брои за едно обаждане на ден: поправка на резултата (напр. през „Назад“) не е ново обаждане.
        $calledToday = $call->called_at && $call->called_at->timezone('Europe/Sofia')->toDateString() === OutreachCall::today();
        $outcome = $validated['outcome'] ?? (($validated['status'] ?? null) !== 'new' ? CallOutcomes::FROM_STATUS[$validated['status']] ?? null : null);

        if ($outcome) {
            CallOutcomes::record($call, $outcome, $request->user(), $validated['note'] ?? null, $validated['callback_on'] ?? null, $calledToday);
        } else {
            // Връщане на „За обаждане“ от списъка: както преди, без нов опит в историята.
            $callback = filled($validated['callback_on'] ?? null) ? Carbon::parse($validated['callback_on'])->toDateString() : null;
            $call->fill(['status' => 'new', 'note' => $validated['note'] ?? null, 'callback_on' => $callback && $callback > OutreachCall::today() ? $callback : null])->save();
        }

        $message = $call->name . ': ' . ($outcome ? CallOutcomes::label($outcome) : OutreachCall::STATUSES[$call->status]) . ($call->callback_on ? ', ново обаждане на ' . $call->callback_on->format('d.m.Y') : '') . '.';
        if ($request->boolean('next')) {
            $this->remember($request, $call);

            return redirect()->route('admin.outreach.calls.next', $this->filterQuery($this->filters($request)))->with('success', $message);
        }

        return back()->with('success', $message);
    }

    /** Ръчно потвърждаване на сигнал за търговски приоритет (социална мрежа, отзиви, реклама, разширяване): само с източник и дата. */
    public function signal(Request $request, OutreachCall $call)
    {
        $data = $request->validate([
            'signal' => ['required', Rule::in(CommercialScore::MANUAL)],
            'verified' => 'required|boolean',
            'source' => 'nullable|string|max:255|required_if:verified,1',
            'date' => 'nullable|date_format:Y-m-d|before_or_equal:today|required_if:verified,1',
        ], [
            'source.required_if' => 'Посочете откъде е потвърдено.',
            'date.required_if' => 'Посочете датата на потвърждението.',
            'date.before_or_equal' => 'Датата не може да е в бъдещето.',
        ]);

        CommercialScore::confirm($call, $data['signal'], (bool) $data['verified'], $data['source'] ?? null, $data['date'] ?? null, $request->user()->id);

        return back()->with('success', 'Търговският приоритет е обновен: ' . $call->commercial_score . ' от 100.');
    }

    /** @return array{status: ?string, country: ?string, city: ?string, industry: ?string, phone: bool, mobile: ?string, due: bool, no_site: bool} */
    private function filters(Request $request): array
    {
        return [
            'status' => array_key_exists((string) $request->input('status'), OutreachCall::STATUSES) ? $request->input('status') : null,
            'country' => Markets::exists($request->input('country')) ? $request->input('country') : null,
            'city' => $request->input('city') ?: null,
            'industry' => $request->input('industry') ?: null,
            'phone' => $request->boolean('phone'),
            'mobile' => in_array($request->input('mobile'), ['mobile', 'landline'], true) ? $request->input('mobile') : null,
            'due' => $request->boolean('due'),
            'no_site' => $request->boolean('no_site'),
        ];
    }

    /** Град, вид и вид телефон: общите филтри за списъка и за „Следващо обаждане“. */
    private function filtered(array $filters)
    {
        return OutreachCall::query()
            ->when($filters['country'], fn ($q, $v) => $q->where('country', $v))
            ->when($filters['city'], fn ($q, $v) => $q->where('city', $v))
            ->when($filters['industry'], fn ($q, $v) => $q->where('industry', $v))
            ->when($filters['no_site'], fn ($q) => $q->where('no_site', true))
            ->when($filters['phone'], fn ($q) => $q->whereNotNull('phone'))
            ->when($filters['mobile'] === 'mobile', fn ($q) => $q->where('is_mobile', true))
            ->when($filters['mobile'] === 'landline', fn ($q) => $q->whereNotNull('phone')->where('is_mobile', false));
    }

    private function filterQuery(array $filters): array
    {
        return array_filter(['country' => $filters['country'], 'city' => $filters['city'], 'industry' => $filters['industry'], 'mobile' => $filters['mobile'], 'no_site' => $filters['no_site'] ? 1 : null]);
    }

    /** Проявен интерес: прави запитване с данните на бизнеса и отваря го (повторно натискане отваря същото). */
    public function toLead(Request $request, OutreachCall $call)
    {
        $lead = \App\Support\Admin\LeadConverter::fromCall($call, $request->user());

        return redirect()->route('admin.projects.show', $lead)->with('success', 'Запитването е създадено. Запишете следващата стъпка.');
    }
}
