<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OutreachMail;
use App\Models\ClientEmail;
use App\Models\OutreachProspect;
use App\Models\OutreachSuppression;
use App\Support\Admin\BusinessMatch;
use App\Support\Outreach\Markets;
use App\Support\Outreach\Outreach;
use App\Support\Outreach\Sender;
use App\Support\Outreach\SiteReports;
use App\Support\Outreach\ProspectChecker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

/** „Потенциални клиенти“: внос на бизнеси от Harvey и първо писмо до всеки, изпратено ръчно след преглед. */
class OutreachController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $clicked = $request->boolean('clicked');
        $followup = $request->boolean('followup');
        // Отговори по имейл (ReplyReader): any = всички с отговор, иначе един вид от OutreachProspect::REPLY_KINDS.
        $reply = $request->query('reply');
        $reply = $reply === 'any' || array_key_exists((string) $reply, OutreachProspect::REPLY_KINDS) ? $reply : null;
        $country = Markets::exists($request->query('country')) ? $request->query('country') : null;
        $sort = $request->query('sort') === 'date' ? 'date' : 'score';
        $q = trim((string) $request->query('q'));
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';

        $prospects = OutreachProspect::query()
                ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('company', 'like', $like)->orWhere('email', 'like', $like)->orWhere('website', 'like', $like)))
                ->when($status && array_key_exists($status, OutreachProspect::STATUSES), fn ($q) => $q->where('status', $status))
                ->when($clicked, fn ($q) => $q->whereNotNull('clicked_at')->orderByDesc('last_clicked_at'))
                ->when($followup, fn ($q) => $q->dueForFollowUp()->orderBy('sent_at'))
                ->when($reply, fn ($q) => $q->whereNotNull('reply_kind')->when($reply !== 'any', fn ($w) => $w->where('reply_kind', $reply))->orderByDesc('replied_at'))
                ->when($country, fn ($q) => $q->where('country', $country))
                ->orderByRaw("status = 'new' desc")->when($sort === 'score', fn ($q) => $q->orderByDesc('score'))->latest()
                ->paginate(30)->withQueryString();

        return view('admin.outreach.index', [
            'prospects' => $prospects,
            'matches' => BusinessMatch::forMany($prospects),
            'q' => $q,
            'country' => $country,
            'sort' => $sort,
            'clicked' => $clicked,
            'followup' => $followup,
            'reply' => $reply,
            'replyCounts' => OutreachProspect::whereNotNull('reply_kind')->selectRaw('reply_kind, count(*) as total')->groupBy('reply_kind')->pluck('total', 'reply_kind'),
            'followupIds' => OutreachProspect::dueForFollowUp()->pluck('id')->all(),
            'clickedCount' => OutreachProspect::whereNotNull('clicked_at')->count(),
            'counts' => OutreachProspect::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'status' => $status,
            'configured' => Outreach::configured(),
            'remaining' => Outreach::remainingToday(),
            'unchecked' => ProspectChecker::pending()->count(),
            'serverCsv' => ($time = collect(self::serverFiles())->map(fn ($p) => filemtime($p))->max()) ? \Illuminate\Support\Carbon::createFromTimestamp($time) : null,
        ]);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120'], ['file.required' => 'Изберете CSV файл от Harvey.']);

        $result = Outreach::import($request->file('file')->getRealPath());

        return redirect()->route('admin.outreach.index')->with('success', "Внесени: {$result['added']} нови, {$result['updated']} обновени, {$result['skipped']} пропуснати (невалидни, повтарящи се или отписани).");
    }

    /** Внася последните списъци, изнесени от Harvey на сървъра (без качване на файл). */
    public function importServer()
    {
        $files = self::serverFiles();
        if ($files === []) {
            return redirect()->route('admin.outreach.index')->with('send_error', 'Няма списък от Harvey на сървъра (' . config('creatium.outreach.harvey_csv') . '). Изнася се всеки ден в 06:30.');
        }

        $result = ['added' => 0, 'updated' => 0, 'skipped' => 0];
        foreach ($files as $path) {
            foreach (Outreach::import($path) as $key => $count) {
                $result[$key] += $count;
            }
        }

        return redirect()->route('admin.outreach.index')->with('success', "От сървъра: {$result['added']} нови, {$result['updated']} обновени, {$result['skipped']} пропуснати.");
    }

    /** Списъците с имейли на сървъра: хората, намерени от Harvey, и имейлите от сайтовете. */
    private static function serverFiles(): array
    {
        return array_values(array_filter(
            [config('creatium.outreach.harvey_csv'), config('creatium.outreach.harvey_site_emails_csv')],
            fn ($path) => $path && is_readable($path),
        ));
    }

    /** Една порция проверки (до ~20 секунди); страницата я вика отново, докато не остане непроверен бизнес. */
    public function check(ProspectChecker $checker)
    {
        ignore_user_abort(true);
        set_time_limit(120);

        return response()->json($checker->work());
    }

    public function compose(Request $request, OutreachProspect $prospect)
    {
        return view('admin.outreach.compose', [
            'prospect' => $prospect,
            'defaults' => [
                'subject' => self::defaultSubject($prospect),
                'first_name' => $prospect->first_name,
                'observation' => $prospect->suggestedObservation(),
                'sender' => $request->user()->name,
            ],
            'configured' => Outreach::configured(),
            'remaining' => Outreach::remainingToday(),
            'matches' => BusinessMatch::for($prospect),
            'reportLine' => SiteReports::summary($prospect),
            'reportUrl' => SiteReports::has($prospect) ? SiteReports::url($prospect) : null,
            'reportPending' => SiteReports::pending($prospect),
        ]);
    }

    /** „Направи доклад“: личната проверка на сайта им (ADMIN-PLAN 1.1), една на бизнес за 30 дни. Писмото после има линк към нея. */
    public function report(OutreachProspect $prospect)
    {
        if (! SiteReports::eligible($prospect)) {
            return back()->with('send_error', 'Доклад се прави само за бизнес със сайт, на който може да се пише по имейл.');
        }
        if (! SiteReports::pending($prospect)) {
            return back()->with('send_error', 'Докладът за този бизнес е от ' . $prospect->site_report_at?->timezone('Europe/Sofia')->format('d.m.Y') . '. Нов се прави най-рано след ' . (int) config('creatium.outreach.report.days') . ' дни.');
        }

        return SiteReports::generate($prospect)
            ? back()->with('success', 'Докладът за ' . $prospect->displayName() . ' е готов. Писмото вече води към него.')
            : back()->with('send_error', 'Проверката на сайта не успя (сайтът не отговаря или е спрял). Опитайте пак след малко.');
    }

    public function preview(Request $request, OutreachProspect $prospect)
    {
        $data = [
            'first_name' => trim((string) $request->input('first_name')),
            'observation' => trim((string) $request->input('observation')) ?: '[Какво забелязахте за бизнеса им]',
            'sender' => trim((string) $request->input('sender')) ?: '[Подпис]',
        ];

        return (new OutreachMail($prospect, $data, (string) $request->input('subject')))->render();
    }

    public function send(Request $request, OutreachProspect $prospect)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:150',
            'first_name' => 'nullable|string|max:60',
            'observation' => 'required|string|min:20|max:900',
            'sender' => 'required|string|max:100',
        ], [
            'observation.required' => 'Напишете какво забелязахте за бизнеса им. Това е причината да им пишем.',
            'observation.min' => 'Наблюдението е твърде кратко. Едно-две конкретни изречения.',
        ]);

        $data = ['first_name' => $validated['first_name'] ?? null, 'observation' => trim($validated['observation']), 'sender' => $validated['sender']];
        if ($error = $this->deliver($prospect, $validated['subject'], $data, $request->user()->id)) {
            return back()->withInput()->with('send_error', $error);
        }

        return redirect()->route('admin.outreach.index')->with('success', Sender::wasQueued($prospect)
            ? 'Писмото до ' . $prospect->displayName() . ' е на опашка: излиза от пощенската кутия след кратката пауза между писмата.'
            : 'Писмото до ' . $prospect->displayName() . ' е изпратено.');
    }

    /** Изпраща на избраните с готовото писмо от проверката на сайта им, до дневния лимит. */
    public function sendSelected(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|max:50',
            'ids.*' => 'integer',
        ], ['ids.required' => 'Изберете поне един бизнес.']);

        $sent = 0;
        $queued = 0;
        $errors = [];
        foreach (OutreachProspect::whereIn('id', $validated['ids'])->orderByDesc('score')->get() as $prospect) {
            $observation = $prospect->suggestedObservation();
            if ($observation === '') {
                $errors[] = $prospect->displayName() . ': няма проверка на сайта, напишете писмото ръчно';
                continue;
            }
            $data = ['first_name' => $prospect->first_name, 'observation' => $observation, 'sender' => $request->user()->name];
            if ($error = $this->deliver($prospect, self::defaultSubject($prospect), $data, $request->user()->id)) {
                $errors[] = $prospect->displayName() . ': ' . $error;
                if (! Outreach::configured() || Outreach::remainingToday() < 1) {
                    break;
                }
                continue;
            }
            Sender::wasQueued($prospect) ? $queued++ : $sent++;
        }

        $redirect = redirect()->route('admin.outreach.index');
        if ($errors) {
            $redirect->with('send_error', implode(' · ', array_slice($errors, 0, 5)) . (count($errors) > 5 ? ' …' : ''));
        }

        return $redirect->with('success', "Изпратени: {$sent}." . ($queued ? " На опашка: {$queued} (излизат една по една, с пауза между писмата от кутия)." : ''));
    }

    public static function defaultSubject(OutreachProspect $prospect): string
    {
        return $prospect->defaultSubject();
    }

    /** Едно напомняне до бизнес, който не е отговорил (бутон „Напомни“). */
    public function followUp(Request $request, OutreachProspect $prospect)
    {
        if ($error = $this->deliverFollowUp($prospect, $request->user())) {
            return back()->with('send_error', $error);
        }

        return back()->with('success', Sender::wasQueued($prospect)
            ? 'Напомнянето до ' . $prospect->displayName() . ' е на опашка и излиза след кратката пауза между писмата.'
            : 'Напомнянето до ' . $prospect->displayName() . ' е изпратено.');
    }

    /** Напомняне до всички, на които е време, в рамките на дневния лимит. */
    public function followUpAll(Request $request)
    {
        $sent = 0;
        $queued = 0;
        $errors = [];
        foreach (OutreachProspect::dueForFollowUp()->whereNull('send_queued_at')->orderByDesc('last_clicked_at')->orderBy('sent_at')->limit(50)->get() as $prospect) {
            if ($error = $this->deliverFollowUp($prospect, $request->user())) {
                $errors[] = $prospect->displayName() . ': ' . $error;
                if (! Outreach::configured() || Outreach::remainingToday() < 1) {
                    break;
                }
                continue;
            }
            Sender::wasQueued($prospect) ? $queued++ : $sent++;
        }

        $redirect = redirect()->route('admin.outreach.index');
        if ($errors) {
            $redirect->with('send_error', implode(' · ', array_slice($errors, 0, 3)) . (count($errors) > 3 ? ' …' : ''));
        }

        return $redirect->with('success', "Изпратени напомняния: {$sent}." . ($queued ? " На опашка: {$queued}." : ''));
    }

    private function deliverFollowUp(OutreachProspect $prospect, $user): ?string
    {
        return Sender::deliverFollowUp($prospect, $user);
    }

    /** Единственият път за изпращане е Support\Outreach\Sender: канал, лимит, отделна поща, запис и approved_by. */
    private function deliver(OutreachProspect $prospect, string $subject, array $data, int $userId): ?string
    {
        return Sender::deliver($prospect, $subject, $data, $userId);
    }

    public function update(Request $request, OutreachProspect $prospect)
    {
        $validated = $request->validate(['status' => ['required', Rule::in(['new', 'replied', 'skipped', 'unsubscribed'])]]);

        if ($validated['status'] === 'unsubscribed') {
            OutreachSuppression::add($prospect->email, 'manual');
            $prospect->forceFill(['unsubscribed_at' => now()]);
        }
        if ($validated['status'] === 'new' && ($prospect->sent_at || OutreachSuppression::where('email', $prospect->email)->exists())) {
            return back()->with('send_error', 'Писмото вече е изпратено или адресът е отписан: не може да се върне като нов.');
        }
        $prospect->forceFill(['status' => $validated['status']])->save();

        return back()->with('success', $prospect->displayName() . ': ' . OutreachProspect::STATUSES[$validated['status']] . '.');
    }

    /** Проявен интерес: прави запитване с данните на бизнеса и отваря го (повторно натискане отваря същото). */
    public function toLead(Request $request, OutreachProspect $prospect)
    {
        $lead = \App\Support\Admin\LeadConverter::fromProspect($prospect, $request->user());

        return redirect()->route('admin.projects.show', $lead)->with('success', 'Запитването е създадено. Запишете следващата стъпка.');
    }
}
