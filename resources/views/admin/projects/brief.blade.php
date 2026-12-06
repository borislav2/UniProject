@extends('admin.layout')

@section('title', 'Бриф: ' . $brief['customer'])

@push('head')
    <style>
        .brief-q { border-bottom: 1px solid #9ca3af; height: 2rem; }
        @media print { .brief-noprint { display: none !important; } .brief-card { box-shadow: none !important; border: 1px solid #d1d5db; break-inside: avoid; } }
    </style>
@endpush

@section('content')
@php
    /** @var \App\Models\Project $project */
    $project = $brief['project'];
    $fmt = fn ($at) => $at ? $at->timezone('Europe/Sofia')->format('d.m.Y H:i') : '';
    $summary = $brief['check'];
@endphp
<div class="brief-noprint mb-4 flex flex-wrap items-center justify-between gap-3 text-sm">
    <a href="{{ route('admin.projects.show', $project) }}" class="text-blue-600 hover:underline">Към запитването</a>
    <button type="button" class="adm-btn sm" onclick="window.print()">Печат</button>
</div>

<header class="mb-5">
    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Бриф за среща</p>
    <h1 class="text-2xl font-bold text-gray-900">{{ $brief['customer'] }}</h1>
    @if($brief['consultation'])
        <p class="mt-1 text-lg font-semibold text-gray-800">Консултация: {{ $brief['consultation'] }}</p>
    @else
        <p class="mt-1 text-sm text-gray-500">Няма запазен час за консултация.</p>
    @endif
</header>

@include('admin.partials.business-notice', ['matches' => $brief['matches']])

<div class="grid gap-4 lg:grid-cols-2">
    <section class="brief-card rounded-lg bg-white p-5 shadow">
        <h2 class="mb-3 font-semibold text-gray-800">Контакт</h2>
        <dl class="space-y-1 text-sm">
            @if($project->client_phone)<div><dt class="inline text-gray-500">Телефон </dt><dd class="inline font-semibold"><x-phone :number="$project->client_phone" /></dd></div>@endif
            @if($project->client_email)<div><dt class="inline text-gray-500">Имейл </dt><dd class="inline font-semibold">{{ $project->client_email }}</dd></div>@endif
            @if($project->website_url)<div><dt class="inline text-gray-500">Сайт </dt><dd class="inline font-semibold">{{ $project->website_url }}</dd></div>@endif
            <div><dt class="inline text-gray-500">Запитване от </dt><dd class="inline">{{ $fmt($project->created_at) }}@if($project->lead_channel), {{ $project->lead_channel }}@endif</dd></div>
            <div><dt class="inline text-gray-500">Език </dt><dd class="inline">{{ $project->locale === 'en' ? 'английски' : 'български' }}</dd></div>
            <div><dt class="inline text-gray-500">Етап </dt><dd class="inline">{{ $project->stageLabel() ?? $project->statusLabel() }}@if($project->assignee), води го {{ $project->assignee->name }}@endif</dd></div>
        </dl>
        @if($project->description && $project->source === 'website' && $project->leadKind() !== 'site-check')
            <p class="mt-3 whitespace-pre-line rounded bg-gray-50 p-3 text-sm text-gray-800">{{ $project->description }}</p>
        @endif
    </section>

    <section class="brief-card rounded-lg bg-white p-5 shadow">
        <h2 class="mb-3 font-semibold text-gray-800">Интерес и бранш</h2>
        <dl class="space-y-1 text-sm">
            <div><dt class="inline text-gray-500">Услуга или пакет </dt><dd class="inline font-semibold">{{ $brief['package']['label'] ?? 'не е посочен' }}</dd></div>
            @if($brief['package']['expected'] !== null)
                <div><dt class="inline text-gray-500">Очаквана сума </dt><dd class="inline">{{ \App\Support\Admin\DealValue::money($brief['package']['expected']) }} на месец</dd></div>
            @elseif($brief['package']['suggested'] !== null)
                <div><dt class="inline text-gray-500">По избрания пакет </dt><dd class="inline">{{ \App\Support\Admin\DealValue::money($brief['package']['suggested']) }} на месец</dd></div>
            @endif
            <div><dt class="inline text-gray-500">Бранш </dt><dd class="inline font-semibold">{{ $brief['industry']['label'] ?? 'не се познава' }}</dd></div>
        </dl>
        @if($brief['industry']['demo'])
            <p class="mt-2 text-sm text-gray-700">Подходящ сайт за показване: <a href="{{ $brief['industry']['demo']['url'] }}" target="_blank" rel="noopener" class="font-semibold text-blue-600 hover:underline">{{ $brief['industry']['demo']['name'] }}</a>@if($brief['industry']['demo']['page']), страница за бранша: <a href="{{ $brief['industry']['demo']['page'] }}" target="_blank" rel="noopener" class="font-semibold text-blue-600 hover:underline">отвори</a>@endif.</p>
        @endif
    </section>
</div>

@if($summary)
    <section class="brief-card mt-4 rounded-lg bg-white p-5 shadow">
        <h2 class="mb-2 font-semibold text-gray-800">Проверка на сайта</h2>
        @if($summary['failed'])
            <p class="text-sm text-gray-700">Проверката не успя (сайтът не отговори).</p>
        @else
            <p class="text-sm text-gray-700">Оценка <strong>{{ $summary['score'] }} от 100</strong>@if($summary['domain']) за {{ preg_replace('#^https?://#', '', (string) $summary['domain']) }}@endif.</p>
            @if(! empty($summary['top']))
                <p class="mt-2 text-sm font-semibold text-gray-900">Най-важното за разговора</p>
                <ol class="list-decimal pl-5 text-sm text-gray-800">@foreach($summary['top'] as $t)<li>{{ $t['title'] }}</li>@endforeach</ol>
            @endif
        @endif
    </section>
@endif

@if($brief['prospects'] || $brief['calls'] || $brief['linkedin'])
    <section class="brief-card mt-4 rounded-lg bg-white p-5 shadow">
        <h2 class="mb-2 font-semibold text-gray-800">Какво знаем от писмата, обажданията и LinkedIn</h2>
        @foreach($brief['prospects'] as $p)
            <div class="mb-3 text-sm">
                <p class="font-semibold text-gray-900">Писмо до бизнес: {{ $p['name'] }} <span class="font-normal text-gray-500">{{ $p['email'] }}</span></p>
                <p class="text-gray-700">{{ $p['status'] }}@if($p['sent_at']), първо писмо {{ $fmt($p['sent_at']) }}@endif @if($p['clicks']), кликнато {{ $p['clicks'] }} пъти ({{ $p['last_click'] }})@endif</p>
                @if($p['findings'])
                    <p class="mt-1 text-xs font-bold uppercase tracking-wider text-gray-500">Находки от проверката на сайта му</p>
                    <ul class="list-disc pl-5 text-gray-800">@foreach($p['findings'] as $f)<li>{{ $f['title'] }}@if($f['detail']) <span class="text-gray-600">{{ \Illuminate\Support\Str::limit($f['detail'], 140) }}</span>@endif</li>@endforeach</ul>
                @endif
            </div>
        @endforeach
        @foreach($brief['calls'] as $c)
            <p class="mb-2 text-sm"><span class="font-semibold text-gray-900">Обаждане: {{ $c['name'] }}</span> <span class="text-gray-700">{{ $c['status'] }}@if($c['who']), {{ $c['who'] }}@endif @if($c['at']), {{ $fmt($c['at']) }}@endif</span>@if($c['note'])<span class="block whitespace-pre-line text-gray-600">{{ $c['note'] }}</span>@endif</p>
        @endforeach
        @foreach($brief['linkedin'] as $l)
            <p class="mb-2 text-sm"><span class="font-semibold text-gray-900">LinkedIn: {{ $l['name'] }}</span> <span class="text-gray-700">{{ $l['status'] }}</span>@if($l['note'])<span class="block text-gray-600">{{ $l['note'] }}</span>@endif</p>
        @endforeach
    </section>
@endif

<section class="brief-card mt-4 rounded-lg bg-white p-5 shadow">
    <h2 class="mb-2 font-semibold text-gray-800">Изпратени писма</h2>
    @forelse($brief['emails'] as $email)
        <p class="text-sm text-gray-800">{{ $fmt($email->sent_at ?? $email->created_at) }} · {{ $email->subject }} <span class="text-gray-500">до {{ $email->to_email }}</span>@if($email->error) <span class="font-semibold text-red-700">(неизпратено)</span>@endif</p>
    @empty
        <p class="text-sm text-gray-500">Още няма писма до този клиент.</p>
    @endforelse
</section>

<section class="brief-card mt-4 rounded-lg bg-white p-5 shadow">
    <h2 class="mb-2 font-semibold text-gray-800">Бележки и разговори</h2>
    @forelse($brief['timeline'] as $item)
        <p class="text-sm text-gray-800"><span class="text-gray-500">{{ $fmt($item['at']) }}</span> · <span class="font-semibold">{{ $item['kind'] }}</span>@if($item['user']), {{ $item['user'] }}@endif · {{ $item['text'] }}</p>
    @empty
        <p class="text-sm text-gray-500">Още няма бележки.</p>
    @endforelse
</section>

<section class="brief-card mt-4 rounded-lg bg-white p-5 shadow">
    <h2 class="mb-2 font-semibold text-gray-800">Въпроси за срещата</h2>
    @for($i = 0; $i < 6; $i++)<div class="brief-q"></div>@endfor
</section>
@endsection
