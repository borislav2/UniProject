<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Uploads;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\Category;
use App\Models\Technology;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    /** Филтри над списъка: ключ => [текст, условие]. */
    private const FILTERS = [
        'active' => 'В работа',
        'done' => 'Завършени',
        'mine' => 'Моите',
    ];

    public function index(Request $request)
    {
        // Запитванията вече са в „Запитвания“: старите линкове ?filter=leads водят там.
        if ($request->query('filter') === 'leads') {
            return redirect()->route('admin.inquiries.index');
        }
        $filter = array_key_exists($request->query('filter'), self::FILTERS) ? $request->query('filter') : null;
        $projects = $this->filtered(Project::clientProjects(), $filter)
            ->with(['category', 'technologies', 'assignee'])
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.projects.index', ['projects' => $projects, 'filter' => $filter, 'filters' => $this->filterCounts()]);
    }

    /** „Бъдещи клиенти“: отворените запитвания от всички източници, по етап и по най-близката следваща стъпка. */
    public function future(Request $request)
    {
        $stage = in_array($request->query('stage'), Project::OPEN_STAGES, true) ? $request->query('stage') : null;
        $counts = Project::openLeads()->selectRaw('stage, COUNT(*) as total')->groupBy('stage')->pluck('total', 'stage');

        return view('admin.projects.future', [
            'stage' => $stage,
            'counts' => $counts,
            'leads' => Project::openLeads()
                ->when($stage, fn ($q) => $q->where('stage', $stage))
                ->with('assignee')
                ->orderByRaw('CASE WHEN next_action_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('next_action_at')
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    private function filtered($query, ?string $filter)
    {
        return match ($filter) {
            'active' => $query->whereIn('status', ['In Progress', 'On Hold']),
            'done' => $query->where('status', 'Completed'),
            'mine' => $query->where('assigned_to', auth()->id()),
            default => $query,
        };
    }

    private function filterCounts(): array
    {
        $counts = ['' => ['Всички', Project::clientProjects()->count()]];
        foreach (self::FILTERS as $key => $label) {
            $counts[$key] = [$label, $this->filtered(Project::clientProjects(), $key)->count()];
        }

        return $counts;
    }
    
    public function create()
    {
        $categories = Category::all();
        $technologies = Technology::all();
        
        return view('admin.projects.create', compact('categories', 'technologies'));
    }
    
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|string|in:Planning,In Progress,Completed,On Hold,Cancelled',
            'manager' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'is_public' => 'nullable|boolean',
            'website_url' => 'nullable|url:http,https|max:255',
            'client_phone' => 'nullable|string|max:50',
            'client_email' => 'nullable|email|max:255',
            'package' => 'nullable|string|max:80',
            'monthly_fee' => 'nullable|numeric|min:0|max:100000',
            'billing_day' => 'nullable|integer|min:1|max:31',
            'monthly_check' => 'nullable|boolean',
            'technologies' => 'nullable|array',
            'technologies.*' => 'exists:technologies,id',
            'file' => 'nullable|file|mimes:pdf,doc,docx,txt,jpg,jpeg,png,gif|max:10240',
            'screenshot' => 'nullable|' . Uploads::IMAGE_RULE,
            'screenshot_full' => 'nullable|' . Uploads::IMAGE_RULE,
            'screenshot_mobile' => 'nullable|' . Uploads::IMAGE_RULE,
        ]);
        
        $data = $request->except('technologies', 'file', 'screenshot', 'remove_screenshot', 'screenshot_full', 'remove_screenshot_full', 'screenshot_mobile', 'remove_screenshot_mobile');
        $data['is_public'] = $request->boolean('is_public');
        $data['monthly_check'] = $request->boolean('monthly_check');
        
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/projects'), $fileName);
            $data['file_path'] = 'uploads/projects/' . $fileName;
        }
        
        // Снимка на сайта за публичното портфолио (/proekti).
        if ($request->hasFile('screenshot')) {
            $data['screenshot'] = Uploads::storeImage($request->file('screenshot'), 'portfolio');
        }
        foreach (['screenshot_full', 'screenshot_mobile'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = Uploads::storeImage($request->file($field), 'portfolio');
            }
        }

        $project = Project::create($data);
        
        if ($request->has('technologies')) {
            $project->technologies()->attach($request->technologies);
        }
        
        return redirect()->route('admin.projects.index')
            ->with('success', 'Проектът е създаден.');
    }
    
    public function show(Project $project)
    {
        $project->load(['category', 'technologies', 'notes.user']);
        $project->markViewed();

        return view('admin.projects.show', [
            'project' => $project,
            'timeline' => $this->timeline($project),
            'matches' => \App\Support\Admin\BusinessMatch::for($project),
            'messages' => \App\Support\Outreach\MessageTemplates::forProject($project, request()->user()),
        ]);
    }
    
    /** Бриф преди среща: една печатна страница за запитването (App\Support\Admin\MeetingBrief). */
    public function brief(Project $project)
    {
        $project->markViewed();

        return view('admin.projects.brief', ['brief' => \App\Support\Admin\MeetingBrief::for($project)]);
    }

    public function edit(Project $project)
    {
        $categories = Category::all();
        $technologies = Technology::all();
        
        return view('admin.projects.edit', compact('project', 'categories', 'technologies'));
    }
    
    public function update(Request $request, Project $project)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|string|in:Planning,In Progress,Completed,On Hold,Cancelled',
            'manager' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'is_public' => 'nullable|boolean',
            'website_url' => 'nullable|url:http,https|max:255',
            'client_phone' => 'nullable|string|max:50',
            'client_email' => 'nullable|email|max:255',
            'package' => 'nullable|string|max:80',
            'monthly_fee' => 'nullable|numeric|min:0|max:100000',
            'billing_day' => 'nullable|integer|min:1|max:31',
            'monthly_check' => 'nullable|boolean',
            'technologies' => 'nullable|array',
            'technologies.*' => 'exists:technologies,id',
            'file' => 'nullable|file|mimes:pdf,doc,docx,txt,jpg,jpeg,png,gif|max:10240',
            'screenshot' => 'nullable|' . Uploads::IMAGE_RULE,
            'screenshot_full' => 'nullable|' . Uploads::IMAGE_RULE,
            'screenshot_mobile' => 'nullable|' . Uploads::IMAGE_RULE,
        ]);
        
        $data = $request->except('technologies', 'file', 'screenshot', 'remove_screenshot', 'screenshot_full', 'remove_screenshot_full', 'screenshot_mobile', 'remove_screenshot_mobile');
        $data['is_public'] = $request->boolean('is_public');
        $data['monthly_check'] = $request->boolean('monthly_check');
        
        if ($request->hasFile('file')) {
            // Delete old file if exists
            if ($project->file_path && file_exists(public_path($project->file_path))) {
                unlink(public_path($project->file_path));
            }
            
            $file = $request->file('file');
            $fileName = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/projects'), $fileName);
            $data['file_path'] = 'uploads/projects/' . $fileName;
        }
        
        if ($request->hasFile('screenshot') || $request->boolean('remove_screenshot')) {
            Uploads::delete($project->screenshot);
            $data['screenshot'] = $request->hasFile('screenshot') ? Uploads::storeImage($request->file('screenshot'), 'portfolio') : null;
        }

        // Високите снимки на цялата страница (рамка на лаптоп и телефон на /proekti).
        foreach (['screenshot_full', 'screenshot_mobile'] as $field) {
            if ($request->hasFile($field) || $request->boolean('remove_' . $field)) {
                Uploads::delete($project->{$field});
                $data[$field] = $request->hasFile($field) ? Uploads::storeImage($request->file($field), 'portfolio') : null;
            }
        }

        $project->update($data);
        
        $project->technologies()->sync($request->technologies ?? []);
        
        return redirect()->route('admin.projects.show', $project)
            ->with('success', 'Промените са запазени.');
    }
    
    public function destroy(Project $project)
    {
        // Плащанията се трият заедно с проекта (cascade), а са история на приходите.
        if ($project->payments()->exists()) {
            return redirect()->route('admin.projects.show', $project)
                ->with('error', 'Проект със записани плащания не може да се изтрие. Сменете статуса му на „Отказан“.');
        }

        // Delete file if exists
        if ($project->file_path && file_exists(public_path($project->file_path))) {
            unlink(public_path($project->file_path));
        }
        
        $project->technologies()->detach();
        $project->delete();
        
        return redirect()->route('admin.projects.index')
            ->with('success', 'Проектът е изтрит.');
    }
    
    /** Етап на продажбата и следваща стъпка (от „Запитвания“, „Днес“ или страницата на проекта). */
    public function pipeline(Request $request, Project $project)
    {
        $data = $request->validate([
            'stage' => 'required|in:' . implode(',', array_keys(Project::STAGES)),
            'next_action' => 'nullable|string|max:255',
            'next_action_at' => 'nullable|date',
            'lost_reason' => 'nullable|string|max:255',
            'lost_note' => 'nullable|string|max:500',
            'note' => 'nullable|string|max:2000',
            'assigned_to' => 'nullable|exists:users,id',
            'expected_monthly' => 'nullable|integer|min:0|max:100000',
        ]);

        $closed = in_array($data['stage'], ['won', 'lost'], true);
        $values = [
            'stage' => $data['stage'],
            'next_action' => $closed ? null : ($data['next_action'] ?? null),
            'next_action_at' => $closed || empty($data['next_action_at']) ? null : \Illuminate\Support\Carbon::parse($data['next_action_at'], 'Europe/Sofia')->utc(),
            'lost_reason' => $data['stage'] === 'lost' ? ($data['lost_reason'] ?? null) : null,
            'read_at' => $project->read_at ?? now(),
            'first_viewed_at' => $project->first_viewed_at ?? now(),
        ];
        if ($request->has('assigned_to')) {
            $values['assigned_to'] = $data['assigned_to'] ?? null;
        }
        // Сумата се пази само когато формата я носи (празно поле я изчиства); предложението от пакета никога не се записва само.
        if ($request->has('expected_monthly')) {
            $values['expected_monthly'] = $data['expected_monthly'] ?? null;
        }
        if ($project->stage !== $data['stage']) {
            $values['stage_changed_at'] = now();
        }
        if ($values['next_action_at']) {
            $values['next_action_at'] = $values['next_action_at']->copy()->second(0);
        }
        // Спечелен започва работа, загубен се отказва: така и филтрите по статус остават верни.
        if ($data['stage'] === 'won' && $project->status === 'Planning') {
            $values['status'] = 'In Progress';
        }
        if ($data['stage'] === 'lost') {
            $values['status'] = 'Cancelled';
        }
        $stageChanged = $project->stage !== $data['stage'];
        $nextChanged = $project->next_action !== $values['next_action'] || $project->next_action_at?->toDateTimeString() !== $values['next_action_at']?->toDateTimeString();
        $project->forceFill($values)->save();

        // История: бележката от разговора и смяната на етапа/следващата стъпка.
        if (filled($data['note'] ?? null)) {
            $project->notes()->create(['user_id' => $request->user()->id, 'kind' => 'call', 'body' => trim($data['note'])]);
        }
        // Бележката към причината за загуба е в историята; в lost_reason остава само етикетът (Статистика го брои).
        if ($data['stage'] === 'lost' && filled($data['lost_note'] ?? null)) {
            $project->notes()->create(['user_id' => $request->user()->id, 'kind' => 'note', 'body' => 'Причина за загуба' . ($project->lost_reason ? ' (' . $project->lost_reason . ')' : '') . ' ' . trim($data['lost_note'])]);
        }
        if ($stageChanged || $nextChanged) {
            $text = 'Етап: ' . $project->stageLabel() . ($project->lost_reason ? ' (' . $project->lost_reason . ')' : '');
            if ($project->next_action_at) {
                $text .= '. Следваща стъпка: ' . ($project->next_action ?: 'свържете се') . ' на ' . $project->next_action_at->timezone('Europe/Sofia')->format('d.m.Y H:i');
            }
            $project->notes()->create(['user_id' => $request->user()->id, 'kind' => 'stage', 'body' => $text]);
        }

        return back()->with('success', 'Запазено: ' . $project->stageLabel() . ($project->next_action_at ? ', следваща стъпка ' . $project->next_action_at->timezone('Europe/Sofia')->format('d.m H:i') : '') . '.');
    }

    /** Ръчна бележка или запис за разговор в историята на проекта. */
    /** „Спри писмата“: повече писма след проверката до този клиент не тръгват (отписването от самия клиент прави същото). */
    public function stopFollowUps(Request $request, Project $project)
    {
        abort_unless($project->leadKind() === 'site-check', 404);
        if (! $project->followup_stopped_at) {
            $project->forceFill(['followup_stopped_at' => now()])->save();
            $project->notes()->create(['user_id' => $request->user()->id, 'kind' => 'note', 'body' => 'Спрени са писмата след проверката.']);
        }

        return back()->with('success', 'Писмата след проверката са спрени.');
    }

    public function note(Request $request, Project $project)
    {
        $data = $request->validate([
            'kind' => 'required|in:note,call',
            'body' => 'required|string|max:2000',
        ], ['body.required' => 'Напишете бележката.']);
        $project->notes()->create(['user_id' => $request->user()->id] + $data);

        return back()->with('success', 'Бележката е добавена.');
    }

    /** Историята на клиента на едно място: бележки и етапи, изпратени имейли, разговорът с Крео, писмото до бизнеса и кликовете. */
    private function timeline(Project $project): \Illuminate\Support\Collection
    {
        return \App\Support\Admin\ClientTimeline::for($project);
    }

    public function search(Request $request)
    {
        $search = $request->get('search');
        
        if (empty($search)) {
            return redirect()->route('admin.projects.index');
        }
        
        $projects = Project::clientProjects()->search($search)
            ->with(['category', 'technologies'])
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.projects.index', ['projects' => $projects, 'search' => $search, 'filter' => null, 'filters' => $this->filterCounts()]);
    }
}
