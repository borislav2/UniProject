@extends('admin.layout')

@section('title', $kind === 'site-check' ? 'Използване на тула' : 'Запитвания')

@php
    $pill = fn (bool $active) => 'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 font-semibold border ' . ($active ? 'bg-gray-800 text-white border-gray-800' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50');
    $query = fn (array $change) => route($route, array_filter(array_merge(['tab' => $tab, 'who' => $who, 'filter' => $unreadOnly ? 'unread' : null], $change), fn ($v) => $v !== null && $v !== 'all'));
@endphp

@section('content')
@if($mailNotConfigured)
    <div class="mb-6 rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-900" role="alert">
        <p class="font-semibold">Имейл известията не са настроени.</p>
        <p class="mt-1">Запитванията се запазват и се виждат тук, но не пристигат на {{ $notifyEmail }}. Питайте Борислав да свърже пощата.</p>
        <details class="mt-1"><summary class="cursor-pointer font-semibold">За този, който настройва сървъра</summary><p class="mt-1">Сървърът е с <code class="rounded bg-yellow-100 px-1">MAIL_MAILER={{ config('mail.default') }}</code>: писмата само се записват в лога. Пуснете на сървъра <code class="rounded bg-yellow-100 px-1">bash deploy/configure-mail.sh</code> (стъпките са в DEPLOY.md, раздел „Имейл“).</p></details>
    </div>
@endif

{{-- Етапи: всяко запитване минава Ново → Свързахме се → Оферта → Спечелен / Загубен. --}}
<nav class="mb-3 flex flex-wrap gap-2 text-sm" aria-label="Етап">
    @foreach(\App\Http\Controllers\Admin\InquiryController::TABS as $key => $label)
        <a href="{{ $query(['tab' => $key]) }}" class="{{ $pill($tab === $key) }}">{{ $label }} <span class="rounded-full px-1.5 text-xs {{ $tab === $key ? 'bg-white/20' : 'bg-gray-100 text-gray-600' }}">{{ $tabCounts[$key] ?? 0 }}</span></a>
    @endforeach
</nav>

<div class="mb-6 flex flex-wrap items-center justify-between gap-3 text-sm">
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ $query(['filter' => $unreadOnly ? null : 'unread']) }}" class="{{ $unreadOnly ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-blue-700 border-blue-300 hover:bg-blue-50' }} inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 font-semibold"><span class="h-2 w-2 rounded-full {{ $unreadOnly ? 'bg-white' : 'bg-blue-600' }}"></span> Непрочетени ({{ $unreadCount }})</a>
        <span class="mx-1 text-gray-300">|</span>
        <a href="{{ $query(['who' => 'all']) }}" class="{{ $pill($who === 'all') }}">На всички</a>
        <a href="{{ $query(['who' => 'me']) }}" class="{{ $pill($who === 'me') }}">Моите</a>
        <a href="{{ $query(['who' => 'none']) }}" class="{{ $pill($who === 'none') }}">Без човек</a>
    </div>
    @if($unreadCount > 0)
        <form action="{{ route('admin.inquiries.read-all') }}" method="POST">
            @csrf
            <input type="hidden" name="kind" value="{{ $kind }}">
            <button type="submit" class="rounded-lg border border-gray-300 bg-white px-4 py-2 font-semibold text-gray-700 hover:bg-gray-50">Маркирай всички като прочетени</button>
        </form>
    @endif
</div>

<div class="crm">
    <div class="crm-head crm-inq" aria-hidden="true"><span>Час</span><span>Кой</span><span>Какво иска</span><span>Етап</span><span>Кой го води</span><span></span></div>
    @forelse($inquiries as $inquiry)
        @include('admin.inquiries._card', ['inquiry' => $inquiry])
    @empty
        <div class="p-8 text-center text-gray-500">
            @if($unreadOnly)
                Няма непрочетени {{ $kind === 'site-check' ? 'проверки' : 'запитвания' }}.
            @elseif($kind === 'site-check')
                Още никой не е проверил сайта си{{ $tab !== 'all' ? ' в този етап' : '' }}. Проверките идват от страницата „Проверка на сайт“ на нашия сайт.
            @else
                Още няма запитвания{{ $tab !== 'all' ? ' в този етап' : '' }}. Те идват от формите на сайта.
            @endif
        </div>
    @endforelse
</div>

<div class="mt-6">{{ $inquiries->links() }}</div>
<p class="mt-4 text-sm text-gray-600"><a href="{{ route('admin.scripts') }}" class="font-semibold text-blue-600 hover:underline">Сценарии за разговор и дежурство</a></p>

@push('scripts')
<script>
    // Отвореното запитване става прочетено, без презареждане.
    document.querySelectorAll('details[data-read-url]').forEach(function (row) {
        row.addEventListener('toggle', function () {
            if (!row.open || !row.dataset.readUrl) return;
            var url = row.dataset.readUrl;
            delete row.dataset.readUrl;
            fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw new Error(r.status); row.classList.remove('is-new'); })
                .catch(function () { row.dataset.readUrl = url; });
        });
    });
    // Връзка от „Днес“ или Telegram към точно едно запитване (#lead-12) го отваря.
    var target = location.hash.indexOf('#lead-') === 0 && document.getElementById(location.hash.slice(1));
    if (target) target.open = true;
</script>
@endpush
@endsection
