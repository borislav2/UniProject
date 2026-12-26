@extends('admin.layout')

@section('title', 'Имейли до клиенти')

@section('content')
@if($project)
    <div class="mb-6 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        Пишете на <strong>{{ str_replace('Запитване от ', '', $project->name) }}</strong>@if($project->client_email) ({{ $project->client_email }})@endif. Изберете шаблон.
        <a href="{{ route('admin.client-emails.index') }}" class="ml-2 text-blue-700 underline">Без конкретен клиент</a>
    </div>
@endif

<h3 class="text-base font-bold text-gray-900 mb-3">Изберете шаблон</h3>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-10">
    @foreach($templates as $key => $tpl)
        <a href="{{ route('admin.client-emails.create', ['template' => $key] + ($project ? ['project' => $project->id] : [])) }}"
           class="group flex flex-col rounded-lg bg-white p-5 shadow hover:shadow-md hover:ring-2 hover:ring-brand-500 transition">
            <span class="inline-flex w-fit rounded-full px-2.5 py-0.5 text-xs font-semibold {{ isset($tpl['package']) ? 'bg-brand-950 text-white' : 'bg-gray-100 text-gray-700' }}">
                {{ isset($tpl['package']) ? 'Оферта' : ['inquiry-reply' => 'Отговор', 'monthly-report' => 'Отчет', 'demo-site' => 'Демо', 'site-review' => 'Преглед'][$key] ?? 'Имейл' }}
            </span>
            <span class="mt-3 font-bold text-gray-900">{{ $tpl['label'] }}</span>
            <span class="mt-1 text-sm text-gray-600 flex-1">{{ $tpl['description'] }}</span>
            <span class="mt-4 text-sm font-semibold text-brand-700 group-hover:underline">Попълни и изпрати →</span>
        </a>
    @endforeach
</div>

<h3 class="text-base font-bold text-gray-900 mb-3">Изпратени <span class="font-normal text-gray-500">последните 30 дни</span></h3>
<dl class="crm-stats">
    @foreach($summary as $label => $value)<div><dd>{{ $value }}</dd><dt>{{ $label }}</dt></div>@endforeach
</dl>
<div class="crm">
    <div class="crm-head crm-mail" aria-hidden="true"><span>Изпратен</span><span>До</span><span>Писмо</span><span>Какво стана</span><span></span></div>
    @forelse($emails as $email)
        @php $sentAt = ($email->sent_at ?? $email->created_at)->timezone('Europe/Sofia'); @endphp
        <div class="crm-line crm-mail">
            <span class="crm-when"><b>{{ $sentAt->format('H:i') }}</b><small>{{ $sentAt->isToday() ? 'днес' : $sentAt->format('d.m.Y') }}</small></span>
            <span class="crm-who"><b>@if($email->project)<a href="{{ route('admin.projects.show', $email->project) }}">{{ $email->project->customerName() }}</a>@else{{ ($email->data['client_name'] ?? '') ?: ($email->outreachProspect?->displayName() ?? $email->to_email) }}@endif</b><small>{{ $email->to_email }}</small></span>
            <span class="crm-what">{{ $email->templateLabel() }}<small>{{ collect([$email->user?->name, $email->attachment_name ? '+ ' . $email->attachment_name : null])->filter()->join(' · ') }}</small></span>
            <span class="flex flex-wrap gap-1" @if($email->error) title="{{ $email->error }}" @endif>@foreach($email->signals() as [$chipText, $chipClass])<span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $chipClass }}">{{ $chipText }}</span>@endforeach</span>
            <span>@if($email->sent_at && isset($templates[$email->template]))<a href="{{ route('admin.client-emails.create', ['template' => $email->template, 'from' => $email->id] + ($email->project_id ? ['project' => $email->project_id] : [])) }}" class="text-xs text-blue-600 hover:underline">Използвай отново</a>@endif</span>
        </div>
    @empty
        <p class="p-8 text-center text-gray-500">Още няма изпратени имейли.</p>
    @endforelse
</div>
<p class="mt-3 text-sm text-gray-600">Виждаме кой е отворил офертата или доклада, кой е кликнал и кой е отговорил. Самото отваряне на писмото не се следи.</p>
<div class="mt-6">{{ $emails->links() }}</div>
@endsection
