@extends('admin.layout')

@section('title', 'Потенциални клиенти')

@section('content')
@include('admin.outreach._tabs')
@if(session('send_error'))
    <div class="mb-6 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ session('send_error') }}</div>
@endif
@unless($configured)
    <div class="mb-6 rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-900" role="alert">
        <p class="font-semibold">Пощата за първи писма не е настроена, затова изпращането е спряно.</p>
        <p class="mt-1">Писмата до нови бизнеси се пращат от отделен адрес, никога от основния на фирмата. Питайте Борислав да го настрои.</p>
        <details class="mt-1"><summary class="cursor-pointer font-semibold">За този, който настройва сървъра</summary><p class="mt-1">Отделният домейн е напр. info@creativemoa.site. На сървъра пуснете <code class="rounded bg-yellow-100 px-1">bash deploy/configure-outreach-mail.sh</code>.</p></details>
    </div>
@endunless

<details class="mb-6 rounded-lg bg-white shadow">
<summary class="cursor-pointer px-5 py-3 text-sm font-semibold text-gray-800">Днес остават {{ $remaining }} от {{ \App\Support\Outreach\Outreach::dailyLimit() }} писма. Внасяне от файл и правила</summary>
<div class="grid gap-6 lg:grid-cols-3 border-t border-gray-100 p-3">
    <div class="lg:col-span-2 rounded-lg bg-white p-5 shadow">
        <h3 class="font-bold text-gray-900">Внасяне от файл</h3>
        <p class="mt-1 text-sm text-gray-600">По желание: CSV със списък (например от <code class="rounded bg-gray-100 px-1">harvey export</code>). Новите бизнеси идват от „Търсене“.</p>
        <form action="{{ route('admin.outreach.import') }}" method="POST" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3">
            @csrf
            <input type="file" name="file" accept=".csv,text/csv" required class="text-sm">
            <button class="inline-flex items-center gap-2 rounded-lg bg-brand-950 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"><x-icon name="plus" /> Внеси</button>
        </form>
        @error('file')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        @if($serverCsv)
            <form action="{{ route('admin.outreach.import-server') }}" method="POST" class="mt-4 flex flex-wrap items-center gap-3 border-t border-gray-100 pt-4">
                @csrf
                <button class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-50"><x-icon name="rotate-left" /> Внеси от сървъра</button>
                <span class="text-sm text-gray-600">Harvey на сървъра изнесе списък на {{ $serverCsv->timezone('Europe/Sofia')->format('d.m.Y H:i') }}.</span>
            </form>
        @endif
    </div>
    <div class="rounded-lg bg-white p-5 shadow text-sm text-gray-700 space-y-1">
        <h3 class="font-bold text-gray-900">Правила</h3>
        <p>Днес може да се изпратят още <strong>{{ $remaining }}</strong> от {{ \App\Support\Outreach\Outreach::dailyLimit() }} писма.</p>
        <p>Пишем само до адреси, които бизнесът сам е публикувал или които са потвърдени, по едно писмо на бизнес.</p>
        <p>Всяко писмо е с проверката на техния сайт и има линк за отписване. Преди „Изпрати на избраните“ отворете няколко сайта и вижте дали находките са верни.</p>
        @if($configured)<p>Изпраща се от <strong>{{ \App\Support\Outreach\Outreach::senderText() }}</strong>.</p>@endif
    </div>
</div>
</details>

<nav class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('admin.outreach.index', array_filter(['country' => $country, 'sort' => $sort === 'date' ? 'date' : null])) }}" class="rounded-full px-3 py-1 {{ $status || $clicked || $followup || $reply ? 'bg-white text-gray-700 shadow' : 'bg-brand-950 text-white' }}">Всички ({{ $counts->sum() }})</a>
    @foreach(\App\Models\OutreachProspect::STATUSES as $key => $label)
        <a href="{{ route('admin.outreach.index', array_filter(['status' => $key, 'country' => $country, 'sort' => $sort === 'date' ? 'date' : null])) }}" class="rounded-full px-3 py-1 {{ $status === $key ? 'bg-brand-950 text-white' : 'bg-white text-gray-700 shadow' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
        @if($key === 'sent')
            <a href="{{ route('admin.outreach.index', ['followup' => 1]) }}" class="rounded-full px-3 py-1 {{ $followup ? 'bg-brand-950 text-white' : 'bg-white text-gray-700 shadow' }}" title="Изпратено преди {{ config('creatium.outreach.followup_after_days') }}+ дни, без отговор и без напомняне">За напомняне ({{ count($followupIds) }})</a>
            <a href="{{ route('admin.outreach.index', ['clicked' => 1]) }}" class="rounded-full px-3 py-1 {{ $clicked ? 'bg-brand-950 text-white' : 'bg-white text-gray-700 shadow' }}" title="Кликнали по линк в писмото: обадете им се първо">Кликнали ({{ $clickedCount }})</a>
        @endif
    @endforeach
    @if($replyCounts->sum() > 0)
        <a href="{{ route('admin.outreach.index', ['reply' => 'any']) }}" class="rounded-full px-3 py-1 {{ $reply === 'any' ? 'bg-brand-950 text-white' : 'bg-white text-gray-700 shadow' }}" title="Писма от бизнеси, засечени автоматично от входящата кутия">Писмо от тях ({{ $replyCounts->sum() }})</a>
    @endif
</nav>
@if($reply)
    <nav class="mb-4 flex flex-wrap gap-2 text-xs" aria-label="Вид отговор">
        @foreach(\App\Models\OutreachProspect::REPLY_KINDS as $key => $label)
            <a href="{{ route('admin.outreach.index', ['reply' => $key]) }}" class="rounded-full px-3 py-1 {{ $reply === $key ? 'bg-brand-950 text-white' : 'bg-white text-gray-700 shadow' }}">{{ $label }} ({{ $replyCounts[$key] ?? 0 }})</a>
        @endforeach
    </nav>
@endif

<form method="GET" action="{{ route('admin.outreach.index') }}" class="mb-4 flex flex-wrap items-center gap-3 text-sm">
    @foreach(['status' => $status, 'clicked' => $clicked ? 1 : null, 'followup' => $followup ? 1 : null, 'reply' => $reply] as $name => $value)@if($value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif @endforeach
    <label class="inline-flex items-center gap-2 text-gray-700">Държава
        <select name="country" class="rounded border border-gray-300 px-2 py-1.5" onchange="this.form.submit()">
            <option value="">Всички</option>
            @foreach(\App\Support\Outreach\Markets::codes() as $code)<option value="{{ $code }}" @selected($country === $code)>{{ \App\Support\Outreach\Markets::label($code) }}</option>@endforeach
        </select>
    </label>
    <input type="search" name="q" value="{{ $q }}" placeholder="Фирма, имейл или сайт" class="w-56 rounded border border-gray-300 px-3 py-1.5" aria-label="Търсене">
    <button class="rounded-lg border border-gray-300 px-3 py-1.5 font-semibold text-gray-800 hover:bg-gray-50">Търси</button>
    @if($q !== '')<a href="{{ route('admin.outreach.index') }}" class="text-gray-500 hover:text-gray-800 hover:underline">Изчисти търсенето</a>@endif
    <label class="inline-flex items-center gap-2 text-gray-700">Подредба
        <select name="sort" class="rounded border border-gray-300 px-2 py-1.5" onchange="this.form.submit()">
            <option value="score" @selected($sort === 'score')>По оценка</option>
            <option value="date" @selected($sort === 'date')>По дата</option>
        </select>
    </label>
    <noscript><button class="rounded-lg border border-gray-300 px-3 py-1.5 font-semibold">Филтрирай</button></noscript>
</form>

@if($unchecked > 0)
    <div class="mb-3 flex flex-wrap items-center gap-3 rounded-lg border border-blue-200 bg-white p-3 text-sm shadow" data-check-work="{{ route('admin.outreach.check') }}">
        <button type="button" data-check-start class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 font-semibold text-gray-800 hover:bg-gray-50 disabled:opacity-50"><x-icon name="rotate-left" /> Провери сайта и имейла на непроверените ({{ $unchecked }})</button>
        <span class="text-gray-600" data-check-progress>Имейлът става „публикуван от бизнеса“ само ако е на домейна на сайта им (или gmail/abv) и наистина е на сайта. Останалите остават „непроверен“ с причина. Оставете страницата отворена.</span>
    </div>
@endif

@if($followupIds)
    <form action="{{ route('admin.outreach.follow-up-all') }}" method="POST" class="mb-3 flex flex-wrap items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm" onsubmit="return confirm('Да изпратим ли напомняне до {{ count($followupIds) }} бизнеса? Влиза в дневния лимит.')">
        @csrf
        <button @disabled(! $configured || $remaining < 1) class="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-4 py-2 font-semibold text-white hover:bg-amber-600 disabled:opacity-50"><x-icon name="paper-plane" /> Напомни на всички ({{ count($followupIds) }})</button>
        <span class="text-amber-900">Кратко второ писмо до тези, които не са отговорили {{ config('creatium.outreach.followup_after_days') }}+ дни. Само веднъж на бизнес. Кликналите са първи.</span>
    </form>
@endif

<form id="bulk-send" action="{{ route('admin.outreach.send-selected') }}" method="POST" class="mb-3 flex flex-wrap items-center gap-3 rounded-lg bg-white p-3 text-sm shadow" onsubmit="return confirm('Да изпратим ли писмата до избраните бизнеси? Всяко е с проверката на техния сайт.')">
    @csrf
    <button @disabled(! $configured || $remaining < 1) class="inline-flex items-center gap-2 rounded-lg bg-brand-950 px-4 py-2 font-semibold text-white hover:bg-brand-800 disabled:opacity-50"><x-icon name="paper-plane" /> Изпрати на избраните</button>
    <span class="text-gray-600">Готовото писмо от проверката на сайта им. Днес остават {{ $remaining }}. Отворете „Напиши“, ако искате да го промените първо.</span>
    @error('ids')<span class="text-red-600">{{ $message }}</span>@enderror
</form>

<div class="crm">
    <div class="crm-head crm-pros"><span><input type="checkbox" aria-label="Избери всички" onclick="document.querySelectorAll('[data-bulk]').forEach(c => c.checked = this.checked)"></span><span>Бизнес</span><span>Имейл</span><span>Статус</span><span><a href="{{ route('admin.outreach.index', array_filter(['status' => $status, 'country' => $country, 'sort' => 'score'])) }}" class="hover:underline" title="Подреди по оценка">Оценка ↓</a></span><span></span></div>
    @forelse($prospects as $prospect)
        <details class="crm-row">
            <summary class="crm-line crm-pros">
                <span>@if($prospect->canBeEmailed())<input type="checkbox" name="ids[]" value="{{ $prospect->id }}" form="bulk-send" data-bulk aria-label="Избери {{ $prospect->displayName() }}">@endif</span>
                <span class="crm-who"><b>{{ $prospect->displayName() }}</b><small>{{ collect([\App\Models\OutreachCall::INDUSTRIES[mb_strtolower((string) $prospect->industry)] ?? $prospect->industry, $prospect->city, ($prospect->country ?: 'bg') !== 'bg' ? $prospect->marketLabel() : null])->filter()->join(' · ') }}</small></span>
                <span class="crm-what">{{ $prospect->email }}</span>
                <span>@if($prospect->reply_kind)<span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ in_array($prospect->reply_kind, ['interested', 'question'], true) ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">{{ \App\Models\OutreachProspect::REPLY_KINDS[$prospect->reply_kind] ?? $prospect->reply_kind }}</span>@elseif($prospect->clicked_at)<span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-800">Кликна</span>@else{{ \App\Models\OutreachProspect::STATUSES[$prospect->status] ?? $prospect->status }}@endif</span>
                <span>{{ $prospect->score }}</span>
                <x-icon name="chevron-down" />
            </summary>
            <div class="crm-body grid gap-6 text-sm lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <p class="mb-1 font-semibold text-gray-900">Какво забелязахме на сайта</p>
                    <div class="text-gray-700">
                        @if($prospect->findings)
                            <ul class="space-y-0.5">@foreach($prospect->findings as $finding)<li>– {{ $finding['title'] }}</li>@endforeach</ul>
                        @elseif($prospect->site_checked_at && $prospect->findings === [])
                            Сайтът е в добро състояние по 14-те показателя.
                        @else
                            {{ \Illuminate\Support\Str::limit($prospect->personalization, 160) }}
                        @endif
                    </div>
                    @include('admin.partials.business-notice', ['matches' => $matches[$prospect->id] ?? collect()])
                    <p class="mt-3 text-gray-700">{{ \App\Models\OutreachProspect::STATUSES[$prospect->status] ?? $prospect->status }}@if($prospect->sent_at) {{ $prospect->sent_at->format('d.m.Y') }}@endif @if($prospect->followup_sent_at) · Напомнено {{ $prospect->followup_sent_at->format('d.m.Y') }}@endif</p>
                        @if($prospect->clicked_at)<span class="mt-1 inline-block rounded bg-green-50 px-1.5 py-0.5 text-xs font-semibold text-green-800" title="Първи клик: {{ $prospect->clicked_at->timezone('Europe/Sofia')->format('d.m.Y H:i') }}">Кликна: {{ \App\Models\OutreachProspect::CLICK_LINKS[$prospect->last_click_link] ?? $prospect->last_click_link }} · {{ $prospect->last_clicked_at->timezone('Europe/Sofia')->format('d.m H:i') }}@if($prospect->click_count > 1) ({{ $prospect->click_count }}×)@endif</span>@endif @if($prospect->reply_kind)<span class="mt-1 inline-block rounded px-1.5 py-0.5 text-xs {{ in_array($prospect->reply_kind, ['interested', 'question'], true) ? 'bg-green-50 font-semibold text-green-800' : 'bg-gray-100 text-gray-700' }}" title="Последно писмо от тях: {{ $prospect->replied_at?->timezone('Europe/Sofia')->format('d.m.Y H:i') }}">{{ \App\Models\OutreachProspect::REPLY_KINDS[$prospect->reply_kind] ?? $prospect->reply_kind }}@if($prospect->reply_snippet): {{ $prospect->reply_snippet }}@endif</span>@endif
                </div>
                <div>
                    <div class="mb-2">{{ $prospect->email }}<span class="block text-xs {{ in_array($prospect->email_status, \App\Models\OutreachProspect::SENDABLE_EMAIL_STATUSES, true) ? 'text-green-700' : 'text-red-600' }}">{{ \App\Models\OutreachProspect::EMAIL_STATUSES[$prospect->email_status] ?? ($prospect->email_status ?: 'непроверен') }}</span>@if($prospect->check_note)<span class="block text-xs text-gray-500">{{ $prospect->check_note }}</span>@endif</div>
                    @if($prospect->website)<a href="{{ $prospect->website }}" target="_blank" rel="noopener" class="block text-blue-600 hover:underline">{{ parse_url($prospect->website, PHP_URL_HOST) ?: $prospect->website }}</a>@endif
                    @if($prospect->phone)<x-phone :number="$prospect->phone" :market="$prospect->country" class="mt-1 text-xs" />@endif
                    @if($prospect->status === 'new' && ! \App\Support\Outreach\Markets::emailAllowed($prospect))<span class="mt-1 inline-block rounded bg-amber-50 px-1.5 py-0.5 text-xs font-semibold text-amber-800" title="{{ \App\Support\Outreach\Markets::emailReason($prospect) }}">Без имейл: обаждане или LinkedIn</span>@endif
                    <div class="mt-2">@include('admin.outreach._score', ['prospect' => $prospect])</div>
                    <div class="mt-3">
                        @if(in_array($prospect->id, $followupIds, true))
                            <form action="{{ route('admin.outreach.follow-up', $prospect) }}" method="POST" class="mb-1" onsubmit="return confirm('Да изпратим ли кратко напомняне до {{ $prospect->displayName() }}?')">@csrf<button class="rounded-lg bg-amber-500 px-2.5 py-1 text-xs font-semibold text-white hover:bg-amber-600">Напомни</button></form>
                        @endif
                        <div class="mb-1">@if($prospect->project_id)<a href="{{ route('admin.projects.show', $prospect->project_id) }}" class="inline-flex items-center rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800 hover:bg-blue-100">Запитване →</a>@else<form action="{{ route('admin.outreach.lead', $prospect) }}" method="POST" class="inline">@csrf<button class="rounded-lg border border-blue-300 px-2.5 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50" title="Прояви интерес: направи запитване с етапи и следваща стъпка">→ Запитване</button></form>@endif</div>
                        @if($prospect->canBeEmailed())
                            <a href="{{ route('admin.outreach.compose', $prospect) }}" class="inline-flex items-center gap-1 rounded-lg bg-brand-950 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-800"><x-icon name="paper-plane" /> Напиши</a>
                        @endif
                        <form action="{{ route('admin.outreach.update', $prospect) }}" method="POST" class="mt-1 inline-flex gap-1">
                            @csrf @method('PATCH')
                            <select name="status" class="rounded border border-gray-300 px-1 py-1 text-xs" onchange="this.form.submit()" aria-label="Смени статуса">
                                <option value="" selected disabled>Статус…</option>
                                <option value="replied">Отговори</option>
                                <option value="skipped">Пропусни</option>
                                <option value="unsubscribed">Не пиши повече</option>
                                <option value="new">Върни като нов</option>
                            </select>
                        </form>
                    </div>
                </div>
            </div>
        </details>
    @empty
        <p class="p-8 text-center text-gray-500">Още няма бизнеси с имейл. Пуснете търсене в „Търсене“.</p>
    @endforelse
</div>
<div class="mt-4">{{ $prospects->links() }}</div>

@if($unchecked > 0)
<script>
(function () {
    var box = document.querySelector('[data-check-work]');
    if (!box) { return; }
    var button = box.querySelector('[data-check-start]');
    var out = box.querySelector('[data-check-progress]');
    var token = document.querySelector('input[name=_token]').value;
    var total = 0;
    function step(failures) {
        fetch(box.dataset.checkWork, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (p) {
                total += p.checked;
                out.textContent = 'Проверени ' + total + ' · остават ' + p.remaining + (p.busy ? ' · друга проверка върви, изчакваме…' : '');
                if (p.remaining > 0) { setTimeout(function () { step(0); }, p.busy ? 5000 : 0); return; }
                out.textContent = 'Готово: проверени ' + total + '. Презареждаме…';
                location.reload();
            })
            .catch(function () {
                out.textContent += ' · връзката прекъсна, опитваме пак…';
                if (failures < 5) { setTimeout(function () { step(failures + 1); }, 5000); }
            });
    }
    button.addEventListener('click', function () {
        button.disabled = true;
        out.textContent = 'Проверяваме…';
        step(0);
    });
})();
</script>
@endif
@endsection
