<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ClientTemplateMail;
use App\Models\ClientEmail;
use App\Models\Project;
use App\Support\Admin\MonthlyReports;
use App\Support\ClientEmails;
use App\Support\OnlineOffers;
use App\Support\SiteCheck\SiteReviewDraft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Имейли до клиенти по шаблон: избор на шаблон, попълване, преглед и изпращане. */
class ClientEmailController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.client-emails.index', [
            'templates' => ClientEmails::all(),
            'project' => $this->project($request),
            'emails' => ClientEmail::with(['project', 'user', 'offer', 'outreachProspect'])->latest()->paginate(20),
            'summary' => ClientEmail::summary(),
        ]);
    }

    public function create(Request $request, string $template)
    {
        $tpl = $this->template($template);
        $project = $this->project($request);

        $defaults = collect($tpl['fields'])->map(fn ($field) => $field['default'] ?? '')->all();
        if ($tpl['key'] === 'offer-active') {
            $defaults['valid_until'] = now()->addDays(7)->toDateString();
        }
        // Името на клиента се взема само когато е името на човека (запитванията се казват „Запитване от <име>“).
        // Името на самия проект не е име на човек: тогава полето остава празно и се попълва на ръка.
        if ($project && str_starts_with((string) $project->name, 'Запитване от ')) {
            $defaults['client_name'] = trim(substr($project->name, strlen('Запитване от ')));
        }
        if ($project && $tpl['key'] === 'demo-site') {
            $defaults['business'] = str_replace('Запитване от ', '', $project->name);
        }
        if ($project && $tpl['key'] === MonthlyReports::TEMPLATE) {
            // Само полетата, които шаблонът има, и само това, което наистина знаем.
            $defaults = array_merge($defaults, array_intersect_key(MonthlyReports::prefill($project), $tpl['fields']));
        }

        if ($project && $tpl['key'] === 'site-review') {
            $defaults = array_merge($defaults, SiteReviewDraft::for($project));
        }

        // „Използвай отново“: полетата и темата на вече изпратен имейл със същия шаблон.
        $subject = $tpl['subject'];
        $from = $request->query('from') ? ClientEmail::find($request->query('from')) : null;
        if ($from && $from->template === $tpl['key']) {
            foreach (array_intersect_key((array) $from->data, $tpl['fields']) as $name => $value) {
                $defaults[$name] = is_scalar($value) ? (string) $value : '';
            }
            if (! empty($defaults['valid_until']) && strtotime($defaults['valid_until']) < strtotime(now()->toDateString())) {
                $defaults['valid_until'] = ''; // датата вече е минала
            }
            $subject = $from->subject ?: $subject;
        }

        return view('admin.client-emails.create', [
            'subject' => $subject,
            'tpl' => $tpl,
            'project' => $project,
            'defaults' => $defaults,
            'to' => $project?->client_email,
            'facts' => $project && $tpl['key'] === MonthlyReports::TEMPLATE ? MonthlyReports::facts($project) : [],
            'search' => $search = trim((string) $request->query('q', '')),
            'matches' => $search !== '' ? $this->matches($search) : collect(),
            'recent' => $project ? $this->recent($project, 3) : collect(),
            'sameRecently' => $project ? $this->sameTemplateRecently($project, $tpl['key']) : null,
            'mailNotConfigured' => in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    /** Показва имейла така, както ще го види клиентът. Празните задължителни полета се виждат като [Поле]. */
    public function preview(Request $request, string $template)
    {
        $tpl = $this->template($template);
        $data = [];
        foreach ($tpl['fields'] as $name => $field) {
            $value = trim((string) data_get($request->input('data'), $name, ''));
            if ($value === '' && ($field['required'] ?? true)) {
                $value = ($field['type'] ?? 'text') === 'date' ? now()->addDays(7)->toDateString() : '[' . $field['label'] . ']';
            }
            $data[$name] = $value;
        }
        if (($data['valid_until'] ?? '') !== '' && strtotime($data['valid_until']) === false) {
            $data['valid_until'] = now()->addDays(7)->toDateString();
        }

        return view($tpl['view'], [
            'data' => $data,
            'package' => $tpl['package'] ?? null,
            'subject' => ClientEmails::subject($request->input('subject') ?: $tpl['subject'], $data),
            // В прегледа линкът е само пример: истинският се прави при изпращане.
            'offerUrl' => OnlineOffers::isOfferTemplate($tpl['key']) ? url('/oferta/' . str_repeat('x', 40)) : null,
        ]);
    }

    public function store(Request $request, string $template)
    {
        $tpl = $this->template($template);
        $validated = $request->validate([
            'to' => 'required|email:rfc|max:255',
            'subject' => 'required|string|max:255',
            'project_id' => 'nullable|exists:projects,id',
            'attachment' => 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:10240',
        ] + ClientEmails::rules($tpl), [
            'attachment.mimes' => 'Може да се прикачи само PDF файл.',
            'attachment.mimetypes' => 'Може да се прикачи само PDF файл.',
            'attachment.max' => 'PDF файлът е по-голям от 10 MB.',
            'to.required' => 'Въведете имейла на клиента.',
            'to.email' => 'Имейлът на клиента не е валиден.',
            'data.valid_until.after_or_equal' => 'Датата на валидност не може да е в миналото.',
        ], collect($tpl['fields'])->mapWithKeys(fn ($f, $name) => ["data.$name" => '„' . $f['label'] . '“'])->all());

        // Пълните данни на всички полета се пазят в историята (за „Използвай отново“); празните са ''.
        $data = [];
        foreach (array_keys($tpl['fields']) as $name) {
            $data[$name] = trim((string) ($validated['data'][$name] ?? ''));
        }
        if (($link = $tpl['link_or_pdf'] ?? null) && empty($data[$link]) && ! $request->hasFile('attachment')) {
            return back()->withInput()->withErrors(['data.' . $link => 'Сложете линк към демото или прикачете PDF с него.']);
        }
        $validated['subject'] = ClientEmails::subject($validated['subject'], $data);

        $pdf = null;
        if ($file = $request->file('attachment')) {
            $name = preg_replace('/[^\pL\pN ._-]+/u', '', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $pdf = ['name' => (trim($name) ?: 'prilozhenie') . '.pdf', 'content' => $file->get()];
        }

        $log = ClientEmail::create([
            'project_id' => $validated['project_id'] ?? null,
            'user_id' => $request->user()->id,
            'template' => $tpl['key'],
            'to_email' => $validated['to'],
            'subject' => $validated['subject'],
            'attachment_name' => $pdf['name'] ?? null,
            'data' => $data,
        ]);

        // Писмата с оферта носят линк към онлайн офертата (ADMIN-PLAN 2.1); записът се прави преди писмото, за да има адрес в него.
        $offer = OnlineOffers::isOfferTemplate($tpl['key']) ? OnlineOffers::create($log, $tpl['key'], $data) : null;

        try {
            Mail::to($validated['to'])->send(new ClientTemplateMail($tpl, $data, $validated['subject'], $pdf, $offer ? OnlineOffers::url($offer) : null));
        } catch (Throwable $e) {
            $offer?->delete();
            Log::error('Client email failed', ['client_email_id' => $log->id, 'error' => $e->getMessage()]);
            $log->forceFill(['error' => mb_substr($e->getMessage(), 0, 1000)])->save();

            return back()->withInput()->with('send_error', 'Имейлът не беше изпратен: ' . $e->getMessage());
        }

        $log->forceFill(['sent_at' => now()])->save();

        // Личният преглед към проверката на сайт е изпратен: отбелязваме го (изчезва от „Днес“ и от просрочените).
        if ($log->project && $tpl['key'] === 'site-review') {
            $log->project->forceFill(['reviewed_at' => now(), 'read_at' => $log->project->read_at ?? now()])->save();
            $log->project->notes()->create(['user_id' => $request->user()->id, 'kind' => 'note', 'body' => 'Изпратен е личен преглед на ' . $validated['to'] . '.']);
        }

        // Ако запитването още няма имейл, запазваме този, на който писахме.
        if ($log->project && ! $log->project->client_email) {
            $log->project->forceFill(['client_email' => $validated['to']])->save();
        }

        return redirect()->route('admin.client-emails.index')
            ->with('success', '„' . $tpl['label'] . '“ е изпратен до ' . $validated['to'] . '.');
    }

    /** Проектите и запитванията, които пасват на думата (име, имейл, телефон, сайт), за полето „За кой клиент?“. */
    private function matches(string $search): \Illuminate\Support\Collection
    {
        $like = '%' . addcslashes($search, '%_\\') . '%';

        return Project::where(fn ($q) => $q->where('name', 'like', $like)->orWhere('client_email', 'like', $like)
            ->orWhere('client_phone', 'like', $like)->orWhere('website_url', 'like', $like))
            ->orderByDesc('created_at')->limit(8)->get();
    }

    /** Имейлите до клиента (по проекта или по имейла му), най-новите първо. */
    private function history(Project $project)
    {
        return ClientEmail::query()->where(function ($q) use ($project) {
            $q->where('project_id', $project->id);
            if ($project->client_email) {
                $q->orWhereRaw('lower(to_email) = ?', [mb_strtolower(trim($project->client_email))]);
            }
        })->latest('id');
    }

    private function recent(Project $project, int $limit)
    {
        return $this->history($project)->limit($limit)->get();
    }

    /** Същият шаблон, изпратен до клиента през последните 7 дни (успешно). */
    private function sameTemplateRecently(Project $project, string $template): ?ClientEmail
    {
        return $this->history($project)->where('template', $template)->whereNotNull('sent_at')
            ->where('sent_at', '>=', now()->subDays(7))->first();
    }

    private function template(string $key): array
    {
        $tpl = ClientEmails::find($key);
        abort_unless($tpl, 404);

        return $tpl;
    }

    private function project(Request $request): ?Project
    {
        $id = $request->query('project', $request->input('project_id'));

        return $id ? Project::find($id) : null;
    }
}
