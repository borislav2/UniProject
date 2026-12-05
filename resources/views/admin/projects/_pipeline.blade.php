{{--
    Етап на продажбата и следваща стъпка за едно запитване ($project). Ползва се в „Запитвания“, „Днес“ и на страницата на проекта.
    Бутоните „Утре / След 3 дни / След седмица“ попълват датата; „Спечелен“ и „Загубен“ затварят запитването.
--}}
@php
    $nextAt = old('next_action_at', $project->next_action_at?->timezone('Europe/Sofia')->format('Y-m-d\TH:i'));
    $suggested = \App\Support\Admin\DealValue::suggestion($project);
@endphp
<form action="{{ route('admin.projects.pipeline', $project) }}" method="POST" class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm" data-pipeline>
    @csrf
    @method('PATCH')
    <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Етап">
        @foreach(\App\Models\Project::STAGES as $key => [$label])
            <label class="cursor-pointer">
                <input type="radio" name="stage" value="{{ $key }}" class="peer sr-only" @checked(($project->stage ?? 'new') === $key)>
                <span class="inline-block rounded-full border border-gray-300 bg-white px-3 py-1 font-semibold text-gray-700 peer-checked:border-brand-950 peer-checked:bg-brand-950 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">{{ $label }}</span>
            </label>
        @endforeach
    </div>

    @php
        $team = \App\Models\User::orderBy('name')->get(['id', 'name']);
    @endphp
    @if($team->count() > 1)
        <label class="mt-3 flex items-center gap-2 text-xs text-gray-600">Води го:
            <select name="assigned_to" class="rounded-lg border border-gray-300 bg-white px-2 py-1 text-sm">
                <option value="">никой</option>
                @foreach($team as $member)<option value="{{ $member->id }}" @selected((int) old('assigned_to', $project->assigned_to) === $member->id)>{{ $member->name }}</option>@endforeach
            </select>
        </label>
    @endif
    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-gray-600" data-deal>
        <label for="expected-monthly-{{ $project->id }}">Очаквана сума на месец, €</label>
        <input type="number" id="expected-monthly-{{ $project->id }}" name="expected_monthly" min="0" max="100000" step="1" inputmode="numeric" value="{{ old('expected_monthly', $project->expected_monthly) }}" placeholder="{{ $suggested ?? '' }}" class="w-28 rounded-lg border border-gray-300 bg-white px-2 py-1 text-sm">
        @if($suggested !== null && $project->expected_monthly === null)
            <button type="button" class="rounded-full border border-gray-300 bg-white px-2.5 py-0.5 hover:bg-gray-100" data-suggest="{{ $suggested }}">По пакета: {{ \App\Support\Admin\DealValue::money($suggested) }}, въведи</button>
        @endif
    </div>
    <div class="mt-3 grid gap-2 sm:grid-cols-[1fr_auto]" data-next>
        <input type="text" name="next_action" value="{{ old('next_action', $project->next_action) }}" maxlength="255" placeholder="Следваща стъпка: напр. „обади се за офертата“" class="w-full rounded-lg border border-gray-300 px-3 py-2">
        <input type="datetime-local" name="next_action_at" value="{{ $nextAt }}" class="rounded-lg border border-gray-300 px-3 py-2" aria-label="Кога">
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-2" data-next>
        <span class="text-xs text-gray-500">Кога:</span>
        @foreach(['Утре' => 1, 'След 3 дни' => 3, 'След седмица' => 7] as $label => $days)
            <button type="button" class="rounded-full border border-gray-300 bg-white px-2.5 py-0.5 text-xs hover:bg-gray-100" data-days="{{ $days }}">{{ $label }}</button>
        @endforeach
    </div>
    <textarea name="note" rows="2" maxlength="2000" placeholder="Бележка от разговора (по желание): какво каза, какво иска, бюджет…" class="mt-2 w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('note') }}</textarea>
    @php
        // Причината е от списъка на възраженията (admin.scripts) плюс „Друго“; стар свободен текст остава като своя опция, за да не се загуби.
        $lostOptions = \App\Support\Admin\SalesScripts::lostReasons();
        $lostNow = old('lost_reason', $project->lost_reason);
        if (filled($lostNow) && ! in_array($lostNow, $lostOptions, true)) {
            array_splice($lostOptions, -1, 0, [$lostNow]);
        }
    @endphp
    <div class="mt-2 grid gap-2 sm:grid-cols-2 {{ $project->stage === 'lost' ? '' : 'hidden' }}" data-lost>
        <select name="lost_reason" aria-label="Защо загубихме?" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2">
            <option value="">Защо загубихме? Изберете причина</option>
            @foreach($lostOptions as $reason)<option value="{{ $reason }}" @selected($lostNow === $reason)>{{ $reason }}</option>@endforeach
        </select>
        <input type="text" name="lost_note" value="{{ old('lost_note') }}" maxlength="500" placeholder="Бележка към причината (по желание)" aria-label="Бележка към причината" class="w-full rounded-lg border border-gray-300 px-3 py-2">
    </div>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
        @if($project->stage_changed_at)
            <span class="text-xs text-gray-500">Етапът е сменен {{ $project->stage_changed_at->timezone('Europe/Sofia')->format('d.m.Y H:i') }}</span>
        @else
            <span></span>
        @endif
        <button type="submit" class="adm-btn sm">Запази</button>
    </div>
</form>

@once
    @push('scripts')
        <script>
            document.querySelectorAll('[data-pipeline]').forEach(function (form) {
                var date = form.querySelector('[name=next_action_at]');
                var lost = form.querySelector('[data-lost]');
                function pad(n) { return String(n).padStart(2, '0'); }
                form.querySelectorAll('[data-days]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        var d = new Date();
                        d.setDate(d.getDate() + Number(button.dataset.days));
                        if (d.getDay() === 6) d.setDate(d.getDate() + 2);
                        if (d.getDay() === 0) d.setDate(d.getDate() + 1);
                        date.value = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T10:00';
                    });
                });
                form.querySelectorAll('[data-suggest]').forEach(function (button) {
                    button.addEventListener('click', function () { form.querySelector('[name=expected_monthly]').value = button.dataset.suggest; });
                });
                function sync() {
                    var stage = (form.querySelector('[name=stage]:checked') || {}).value;
                    var closed = stage === 'won' || stage === 'lost';
                    form.querySelectorAll('[data-next]').forEach(function (el) { el.classList.toggle('hidden', closed); });
                    lost.classList.toggle('hidden', stage !== 'lost');
                }
                form.addEventListener('change', sync);
                sync();
            });
        </script>
    @endpush
@endonce
