@extends('admin.layout')

@section('title', 'Бъдещи клиенти')

@section('content')
<nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="Етап">
    @foreach(['' => 'Всички'] + collect(\App\Models\Project::OPEN_STAGES)->mapWithKeys(fn ($s) => [$s => \App\Models\Project::STAGES[$s][0] ?? $s])->all() as $key => $label)
        <a href="{{ route('admin.projects.future', array_filter(['stage' => $key])) }}" class="rounded-full border px-4 py-1.5 font-semibold {{ ($stage ?? '') === $key ? 'bg-gray-800 text-white border-gray-800' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">{{ $label }} ({{ $key === '' ? $counts->sum() : ($counts[$key] ?? 0) }})</a>
    @endforeach
</nav>

<div class="crm">
    <div class="crm-head crm-future" aria-hidden="true"><span>Клиент</span><span>Етап</span><span>Следваща стъпка</span><span>На месец</span><span>Кой го води</span></div>
    @forelse($leads as $lead)
        <a href="{{ route('admin.projects.show', $lead) }}" class="crm-line crm-future">
            <span class="crm-who"><b>{{ $lead->customerName() }}</b><small>{{ $lead->client_phone ?: $lead->client_email }}</small></span>
            <span><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $lead->stageClass() }}">{{ $lead->stageLabel() }}</span></span>
            <span class="crm-what {{ $lead->isOverdue() ? 'is-late' : '' }}">{{ $lead->next_action ?: 'Няма записана стъпка' }}@if($lead->next_action_at)<small>{{ $lead->next_action_at->timezone('Europe/Sofia')->format('d.m H:i') }}</small>@endif</span>
            <span>{{ $lead->expected_monthly ? '€' . number_format($lead->expected_monthly, 0, ',', ' ') : '' }}</span>
            <span class="crm-owner">{{ $lead->assignee?->name ?? 'Без човек' }}</span>
        </a>
    @empty
        <p class="p-8 text-center text-gray-500">Няма отворени запитвания{{ $stage ? ' в този етап' : '' }}.</p>
    @endforelse
</div>
<div class="mt-6">{{ $leads->links() }}</div>
@endsection
