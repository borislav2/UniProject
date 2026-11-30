@extends('admin.layout')

@section('title', $tpl['label'])

@php
    $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500';
    $groups = \App\Support\ClientEmails::groups($tpl['fields']);
@endphp

@section('content')
<a href="{{ route('admin.client-emails.index', $project ? ['project' => $project->id] : []) }}" class="inline-block mb-4 text-sm font-semibold text-gray-700">← Всички шаблони</a>

@if($mailNotConfigured)
    <div class="mb-6 rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-900" role="alert">
        <p class="font-semibold">Изпращането на имейли не е свързано. Клиентът няма да получи писмото. Питайте Борислав.</p>
        <details class="mt-2">
            <summary class="cursor-pointer font-semibold">За този, който настройва сървъра</summary>
            <p class="mt-1">Сървърът е с <code class="rounded bg-yellow-100 px-1">MAIL_MAILER={{ config('mail.default') }}</code>: имейлът се записва само в лога. Пуснете на сървъра <code class="rounded bg-yellow-100 px-1">bash deploy/configure-mail.sh</code>.</p>
        </details>
    </div>
@endif
@if(session('send_error'))
    <div class="mb-6 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ session('send_error') }}</div>
@endif

<section class="mb-6 rounded-lg bg-white p-4 shadow sm:p-5" aria-label="За кой клиент?">
    <form action="{{ route('admin.client-emails.create', $tpl['key']) }}" method="GET" class="flex flex-col gap-2 sm:flex-row sm:items-end">
        <div class="min-w-0 flex-1">
            <label for="client-q" class="mb-1 block text-sm font-semibold text-gray-700">За кой клиент?</label>
            <input id="client-q" type="search" name="q" value="{{ $search }}" placeholder="Име, имейл, телефон или сайт" autocomplete="off" class="{{ $input }}">
        </div>
        <button class="adm-btn ghost">Търси</button>
    </form>
    @if($project)
        <p class="mt-3 text-sm text-gray-700">Избран клиент <a href="{{ route('admin.projects.show', $project) }}" class="font-semibold text-blue-600 hover:underline">{{ $project->name }}</a>@if($project->client_email) · {{ $project->client_email }}@endif
            · <a href="{{ route('admin.client-emails.create', $tpl['key']) }}" class="text-blue-600 hover:underline">без клиент</a></p>
    @endif
    @if($search !== '')
        <ul class="mt-3 divide-y divide-gray-100 text-sm">
            @forelse($matches as $match)
                <li class="py-2"><a href="{{ route('admin.client-emails.create', ['template' => $tpl['key'], 'project' => $match->id]) }}" class="font-semibold text-blue-600 hover:underline">{{ $match->name }}</a>
                    <span class="text-gray-500">{{ collect([$match->client_email, $match->client_phone])->filter()->join(' · ') ?: 'без имейл' }}</span></li>
            @empty
                <li class="py-2 text-gray-500">Няма клиент с „{{ $search }}“.</li>
            @endforelse
        </ul>
    @endif

    @if($sameRecently)
        <div class="mt-3 rounded-lg border border-yellow-300 bg-yellow-50 px-3 py-2 text-sm text-yellow-900" role="alert">
            Внимание, „{{ $tpl['label'] }}“ вече е изпратен до този клиент на {{ $sameRecently->sent_at->timezone('Europe/Sofia')->format('d.m.Y') }}. Сигурни ли сте, че искате да го изпратите пак?
        </div>
    @endif
    @if($project && $recent->isNotEmpty())
        <div class="mt-3 text-sm">
            <p class="font-semibold text-gray-700">Последно изпратено до този клиент</p>
            <ul class="mt-1 space-y-1">
                @foreach($recent as $mail)
                    <li class="flex flex-wrap items-baseline gap-x-2">
                        <span class="text-gray-500">{{ $mail->created_at->timezone('Europe/Sofia')->format('d.m.Y') }}</span>
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">{{ $mail->templateLabel() }}</span>
                        @if(\App\Support\ClientEmails::find($mail->template))
                            <a href="{{ route('admin.client-emails.create', ['template' => $mail->template, 'project' => $project->id, 'from' => $mail->id]) }}" class="text-blue-600 hover:underline" title="Използвай отново">{{ $mail->subject }}</a>
                        @else
                            <span>{{ $mail->subject }}</span>
                        @endif
                        @unless($mail->sent_at)<span class="text-xs font-semibold text-red-700">не е изпратен</span>@endunless
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    @if($facts)
        <div class="mt-3 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700">
            <p class="font-semibold">Какво знаем за месеца (само за вас, не влиза в имейла)</p>
            <ul class="mt-1 list-disc pl-5">@foreach($facts as $fact)<li>{{ $fact }}</li>@endforeach</ul>
            <p class="mt-1 text-xs text-gray-500">Попълнени са само полетата, за които имаме данни. Останалото допишете сами.</p>
        </div>
    @endif
</section>

<div class="grid gap-6 xl:grid-cols-[minmax(0,420px)_minmax(0,1fr)]">
    <form id="client-email-form" action="{{ route('admin.client-emails.store', $tpl['key']) }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-lg shadow p-6 space-y-4 self-start"
          data-preview="{{ route('admin.client-emails.preview', $tpl['key']) }}">
        @csrf
        @if($project)<input type="hidden" name="project_id" value="{{ $project->id }}">@endif

        <div>
            <label for="to" class="block text-sm font-semibold text-gray-700 mb-1">До (имейл на клиента) <span class="text-red-500">*</span></label>
            <input id="to" type="email" name="to" value="{{ old('to', $to) }}" required placeholder="klient@primer.bg" class="{{ $input }}">
            @if($project && ! $project->client_email)<p class="mt-1 text-xs text-gray-500">Запитването няма имейл. След изпращане ще го запазим към него.</p>@endif
        </div>
        <div>
            <label for="subject" class="block text-sm font-semibold text-gray-700 mb-1">Тема <span class="text-red-500">*</span></label>
            <input id="subject" name="subject" value="{{ old('subject', $subject) }}" required maxlength="255" class="{{ $input }}">
            <p class="mt-1 text-xs text-gray-500">{client_name} и {business} се попълват автоматично от полетата по-долу.</p>
        </div>

        @if(count($groups) === 1 && array_key_first($groups) === '')
            @php
                $plain = collect($groups[''])->except('sender')->put('sender', $tpl['fields']['sender']);
            @endphp
            <div class="border-t border-gray-200 pt-4 space-y-4">
                @foreach($plain as $name => $field)
                    @include('admin.client-emails._field')
                @endforeach
            </div>
        @else
            <div class="border-t border-gray-200 pt-4 space-y-3">
                @foreach($groups as $group => $groupFields)
                    @php
                        $hasError = collect($groupFields)->keys()->contains(fn ($n) => $errors->has('data.' . $n));
                    @endphp
                    <details class="rounded-lg border border-gray-200" @if($loop->first || $hasError) open @endif>
                        @php $filled = collect($groupFields)->keys()->filter(fn ($n) => trim((string) old('data.' . $n, $defaults[$n] ?? '')) !== '')->count(); @endphp
                        <summary class="cursor-pointer select-none px-4 py-3 text-sm font-bold text-gray-900 bg-gray-50 rounded-lg">{{ $group }} <span class="font-normal text-gray-500">({{ $filled }} от {{ count($groupFields) }} попълнени)</span></summary>
                        <div class="space-y-4 border-t border-gray-200 p-4">
                            @foreach($groupFields as $name => $field)
                                @include('admin.client-emails._field')
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </div>
        @endif

        <div class="border-t border-gray-200 pt-4">
            <label for="attachment" class="block text-sm font-semibold text-gray-700 mb-1">Прикачен PDF <span class="font-normal text-gray-400">(по желание)</span></label>
            <input id="attachment" type="file" name="attachment" accept="application/pdf,.pdf" class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:font-semibold file:text-gray-700 hover:file:bg-gray-200" data-attachment>
            <p class="mt-1 text-xs text-gray-500">Оферта, договор, презентация: само PDF, до 10 MB. Не се вижда в прегледа, но тръгва с имейла.@if($errors->any()) <strong class="text-red-600">Ако сте избрали файл, изберете го отново.</strong>@endif</p>
            @error('attachment')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <div class="adm-sticky-actions flex flex-wrap gap-3 pt-2">
            <button type="submit" name="send" value="1" class="adm-btn"><x-icon name="paper-plane" /> Изпрати</button>
            <button type="submit" formaction="{{ route('admin.client-emails.preview', $tpl['key']) }}" formtarget="email-preview" formnovalidate class="adm-btn ghost"><x-icon name="eye" /> Обнови прегледа</button>
        </div>
        <p class="text-xs text-gray-500">Имейлът се праща от {{ config('mail.from.address') }}. Отговорите на клиента идват на {{ config('creatium.contact.email') }}.</p>
    </form>

    <div class="bg-white rounded-lg shadow overflow-hidden flex flex-col h-[70vh] xl:h-[calc(100vh-112px)] xl:sticky xl:top-[88px] self-start">
        <div class="px-4 py-2 border-b text-sm text-gray-500">Преглед: така ще го види клиентът</div>
        <iframe name="email-preview" title="Преглед на имейла" class="w-full flex-1 min-h-0 bg-[#eef1f5]"></iframe>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('client-email-form');
    var timer;
    function refresh() {
        var action = form.action, target = form.target;
        var file = form.querySelector('[data-attachment]');
        file.disabled = true; // прегледът не се нуждае от файла: не го качваме при всяко натискане на клавиш
        form.action = form.dataset.preview;
        form.target = 'email-preview';
        HTMLFormElement.prototype.submit.call(form);
        form.action = action;
        form.target = target;
        file.disabled = false;
    }
    // Невалидно поле в затворена група: отваряме групата, за да се види съобщението.
    form.addEventListener('invalid', function (e) { var d = e.target.closest('details'); if (d) d.open = true; }, true);
    form.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(refresh, 600); });
    form.addEventListener('submit', function (e) {
        if (e.submitter && e.submitter.name === 'send' && !confirm('Да изпратим ли имейла до ' + document.getElementById('to').value + '?')) {
            e.preventDefault();
        }
    });
    refresh();
})();
</script>
@endsection
