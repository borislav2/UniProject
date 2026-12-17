@extends('admin.layout')

@section('title', 'Сценарии')

@section('content')
@include('admin.outreach._tabs')

<section class="mb-6 rounded-lg bg-white p-5 shadow">
    <h2 class="text-lg font-bold text-gray-900">Какво казваме и ако кажат</h2>
    <p class="mt-2 text-sm text-gray-700">Тези текстове се виждат в сгъваемия панел „Сценарий“ до „Следващо обаждане“ и в картата на всяко запитване. Възраженията са и причините за загуба: когато маркирате запитване като „Загубен“, избирате от този списък или „Друго“, а Статистика показва кои възражения губим най-често.</p>
    <p class="mt-2 text-sm text-gray-700">Заместители: <code>{link}</code> връзката към безплатната проверка на сайта, <code>{sender}</code> първото ви име. В сценария „Бизнес без сайт“ има и <code>{demo_link}</code> (сайтът за бранша на бизнеса, иначе проектите) и <code>{price}</code> (месечната цена на първия пакет от „Текстове“). Без тирета и двоеточия (освен във връзки и часове). Консултацията не е безплатна, безплатна е само проверката. Не обещаваме позиции в Google и резултати, които не сме измерили.</p>
</section>

<form action="{{ route('admin.scripts.update') }}" method="POST" class="space-y-6">
    @csrf @method('PUT')
    <section class="rounded-lg bg-white p-5 shadow">
        <h3 class="font-bold text-gray-900">Какво казваме</h3>
        <div class="mt-3 space-y-4">
            @foreach($say as $key => $label)
                <div>
                    <label for="say-{{ $key }}" class="block text-sm font-semibold text-gray-800">{{ $label }}</label>
                    <textarea id="say-{{ $key }}" name="say[{{ $key }}]" rows="{{ $key === 'discovery' ? 6 : 3 }}" maxlength="1500" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old("say.$key", $scripts['say'][$key]) }}</textarea>
                    @error("say.$key")<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </section>

    <section class="rounded-lg bg-white p-5 shadow">
        <h3 class="font-bold text-gray-900">Ако кажат…</h3>
        <p class="mt-1 text-xs text-gray-500">Изчистете реда, за да махнете възражение. „{{ \App\Support\Admin\SalesScripts::OTHER }}“ винаги се добавя в края на причините за загуба. Промяна на името не променя вече записаните причини (в Статистика те се броят като „{{ \App\Support\Admin\SalesScripts::OTHER }}“).</p>
        @php
            $rows = old('objections', $scripts['objections']);
            $rows = array_values($rows);
            for ($i = 0; $i < 3; $i++) { $rows[] = ['label' => '', 'answer' => '']; }
        @endphp
        <div class="mt-3 space-y-4">
            @foreach($rows as $i => $row)
                <div class="rounded-lg border border-gray-200 p-3">
                    <label for="obj-label-{{ $i }}" class="block text-sm font-semibold text-gray-800">Възражение {{ $i + 1 }}</label>
                    <input type="text" id="obj-label-{{ $i }}" name="objections[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" maxlength="80" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @error("objections.$i.label")<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                    <label for="obj-answer-{{ $i }}" class="mt-2 block text-sm font-semibold text-gray-800">Какво отговаряме</label>
                    <textarea id="obj-answer-{{ $i }}" name="objections[{{ $i }}][answer]" rows="4" maxlength="1500" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ $row['answer'] ?? '' }}</textarea>
                    @error("objections.$i.answer")<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </section>
    <section class="rounded-lg bg-white p-5 shadow">
        <h3 class="font-bold text-gray-900">Бизнес без сайт</h3>
        <p class="mt-1 text-xs text-gray-500">Този сценарий се показва вместо горния при обаждане без сайт (от автопилота в режим „без сайт“). Празно поле връща текста по подразбиране. Заместители: <code>{sender}</code>, <code>{demo_link}</code>, <code>{price}</code>.</p>
        <div class="mt-3 space-y-4">
            @foreach($say as $key => $label)
                <div>
                    <label for="ns-say-{{ $key }}" class="block text-sm font-semibold text-gray-800">{{ $label }}</label>
                    <textarea id="ns-say-{{ $key }}" name="no_site[say][{{ $key }}]" rows="{{ $key === 'discovery' ? 6 : 4 }}" maxlength="1500" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old("no_site.say.$key", $noSiteScripts['say'][$key]) }}</textarea>
                    @error("no_site.say.$key")<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        @php
            $nsRows = array_values(old('no_site.objections', $noSiteScripts['objections']));
            for ($i = 0; $i < 3; $i++) { $nsRows[] = ['label' => '', 'answer' => '']; }
        @endphp
        <div class="mt-4 space-y-4">
            @foreach($nsRows as $i => $row)
                <div class="rounded-lg border border-gray-200 p-3">
                    <label for="ns-obj-label-{{ $i }}" class="block text-sm font-semibold text-gray-800">Ако кажат, ред {{ $i + 1 }}</label>
                    <input type="text" id="ns-obj-label-{{ $i }}" name="no_site[objections][{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" maxlength="80" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    @error("no_site.objections.$i.label")<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                    <label for="ns-obj-answer-{{ $i }}" class="mt-2 block text-sm font-semibold text-gray-800">Какво отговаряме</label>
                    <textarea id="ns-obj-answer-{{ $i }}" name="no_site[objections][{{ $i }}][answer]" rows="4" maxlength="1500" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ $row['answer'] ?? '' }}</textarea>
                    @error("no_site.objections.$i.answer")<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </section>
    <button class="adm-btn">Запази сценариите</button>
</form>

<section class="mt-8 rounded-lg bg-white p-5 shadow">
    <h2 class="text-lg font-bold text-gray-900">Дежурство за новите запитвания</h2>
    <p class="mt-2 text-sm text-gray-700">Ново запитване, което никой не е отворил 30 минути в работно време ({{ config('creatium.lead_reminders.from_hour') }}:00 до {{ config('creatium.lead_reminders.to_hour') }}:00, делнични дни, по София), получава второ напомняне в Telegram към дежурния. Ако запитването е <strong>без човек</strong>, дежурният става негов водещ. Ако вече има водещ, напомня му се на него. Напомнянето не тръгва, ако Telegram не е настроен, но водещият пак се записва.</p>
    <form action="{{ route('admin.scripts.duty') }}" method="POST" class="mt-4 space-y-4">
        @csrf @method('PUT')
        <fieldset>
            <legend class="text-sm font-semibold text-gray-800">Как се редуваме</legend>
            @foreach(\App\Support\Admin\LeadDuty::MODES as $key => $label)
                <label class="mt-1 flex items-center gap-2 text-sm"><input type="radio" name="mode" value="{{ $key }}" @checked($duty['mode'] === $key)> {{ $label }}</label>
            @endforeach
        </fieldset>
        <fieldset>
            <legend class="text-sm font-semibold text-gray-800">Кой дежури <span class="font-normal text-gray-500">(без отметка: тримата с профил Разработка, Продажби и Марка)</span></legend>
            @foreach($team as $member)
                <label class="mt-1 flex items-center gap-2 text-sm"><input type="checkbox" name="user_ids[]" value="{{ $member->id }}" @checked(in_array($member->id, $duty['user_ids'], true))> {{ $member->name }} <span class="text-xs text-gray-500">{{ \App\Support\Admin\Profiles::label($member->profile()) }}</span></label>
            @endforeach
        </fieldset>
        <p class="text-xs text-gray-500">Сега дежурят по ред: {{ $members->pluck('name')->join(', ') ?: 'никой (няма хора с такъв профил)' }}.</p>
        <button class="adm-btn ghost">Запази дежурството</button>
    </form>
</section>
@endsection
