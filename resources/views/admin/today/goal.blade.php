@extends('admin.layout')

@section('title', 'Цел „Първите клиенти“')

@section('content')
<p class="mb-5 text-sm text-gray-600">Целта и седмичните числа са общи за тримата. „Днес“ показва само броеве от това, което вече записваме (писма, обаждания, покани), без проценти. Брой абонаменти 0 скрива целта.</p>
<form action="{{ route('admin.today.goal.update') }}" method="POST" class="space-y-6" data-goal-form>
    @csrf @method('PUT')
    <section class="rounded-lg bg-white p-5 shadow">
        <h2 class="font-bold text-gray-900">Цел</h2>
        <div class="mt-3 grid gap-4 sm:grid-cols-3">
            <label class="text-sm text-gray-700">Подписани абонамента
                <input type="number" name="subscriptions" min="0" max="1000" value="{{ old('subscriptions', $settings['subscriptions']) }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2" required>
            </label>
            <label class="text-sm text-gray-700">До дата
                <input type="date" name="target_date" value="{{ old('target_date', $settings['target_date']) }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
            </label>
            <label class="text-sm text-gray-700">Броим от дата
                <input type="date" name="start_date" value="{{ old('start_date', $settings['start_date'] ?? now('Europe/Sofia')->toDateString()) }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
            </label>
        </div>
        <p class="mt-2 text-xs text-gray-500">Брои се абонамент (месечна такса, не отказан), спечелен на или след тази дата, или добавен директно в „Проекти“ след нея.</p>
        @error('subscriptions')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        @error('target_date')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
    </section>

    <section class="rounded-lg bg-white p-5 shadow">
        <h2 class="font-bold text-gray-900">Седмични действия на човек</h2>
        <p class="mt-1 text-sm text-gray-600">Седмицата е от понеделник. 0 или празно значи без цел за това действие.</p>
        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="py-2 pr-4">Човек</th>@foreach($actions as [$label])<th class="px-2 py-2">{{ $label }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($team as $person)
                        <tr>
                            <td class="py-2 pr-4 font-semibold">{{ $person->name }}</td>
                            @foreach($actions as $key => $meta)
                                <td class="px-2 py-2"><input type="number" name="weekly[{{ $person->id }}][{{ $key }}]" min="0" max="1000" value="{{ old("weekly.{$person->id}.{$key}", $settings['weekly'][$person->id][$key] ?? '') }}" class="w-24 rounded-lg border border-gray-300 px-2 py-1" aria-label="{{ $meta[0] }}, {{ $person->name }}"></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-gray-500">Откъде идват числата: одобрени писма (първите писма, одобрени от човека), обаждания от списъка, покани в LinkedIn и обаждания с резултат „Интерес“ или „Клиент“ (за предложена безплатна проверка).</p>
    </section>

    <div class="flex gap-3">
        <button class="adm-btn">Запази</button>
        <a href="{{ route('admin.today') }}" class="adm-btn ghost">Назад</a>
    </div>
</form>
@endsection
