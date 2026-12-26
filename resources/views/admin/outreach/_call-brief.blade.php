{{--
    Кратка справка за бизнеса пред обаждане (21.12.2026): данни от картата, търговски приоритет, начало на разговора, предложена
    услуга и предишни контакти. Всичко е по шаблони, без външен AI. $brief идва от CallBrief::for(), $call е обаждането.
--}}
@php
    $score = $brief['score'];
    $tone = $score['earned'] >= 60 ? 'bg-green-100 text-green-800' : ($score['earned'] >= 30 ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700');
    $stateLabel = ['earned' => 'Точки', 'not_met' => 'Не е изпълнено', 'unknown' => 'Липсва информация'];
@endphp
<section class="mt-4 rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm" data-call-brief>
    @foreach($brief['warnings'] as $warning)
        <p class="mb-2 rounded bg-red-50 px-2 py-1.5 font-semibold text-red-800" role="alert">{{ $warning }}</p>
    @endforeach

    <dl class="grid grid-cols-2 gap-x-3 gap-y-1.5 sm:grid-cols-3">
        <div><dt class="text-xs uppercase tracking-wider text-gray-500">Град</dt><dd class="font-semibold text-gray-900">{{ $brief['city'] ?: 'няма данни' }}</dd></div>
        <div><dt class="text-xs uppercase tracking-wider text-gray-500">Вид</dt><dd class="font-semibold text-gray-900">{{ $brief['category'] ?: 'няма данни' }}</dd></div>
        <div><dt class="text-xs uppercase tracking-wider text-gray-500">Сайт</dt><dd class="font-semibold {{ $brief['website']['known'] ? 'text-gray-900' : 'text-gray-500' }}">{{ $brief['website']['label'] }}</dd></div>
        <div><dt class="text-xs uppercase tracking-wider text-gray-500">Оценка</dt><dd class="font-semibold {{ $brief['rating'] === null ? 'text-gray-500' : 'text-gray-900' }}">{{ $brief['rating_text'] }}</dd></div>
        <div><dt class="text-xs uppercase tracking-wider text-gray-500">Отзиви</dt><dd class="font-semibold {{ $brief['reviews'] === null ? 'text-gray-500' : 'text-gray-900' }}">{{ $brief['reviews_text'] }}</dd></div>
        <div><dt class="text-xs uppercase tracking-wider text-gray-500">Приоритет</dt><dd><span class="inline-block rounded-full px-2 py-0.5 text-xs font-bold {{ $tone }}" title="Не е вероятност за покупка">{{ $score['earned'] }} от {{ $score['max'] }}</span></dd></div>
    </dl>
    @if($brief['hours'])<p class="mt-2 text-xs text-gray-600">Работно време {{ $brief['hours'] }}</p>@endif
    @if($brief['maps_url'])<a href="{{ $brief['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block text-xs text-blue-600 hover:underline">В Google Maps</a>@if($brief['enriched_at']) <span class="text-xs text-gray-400">данни от {{ $brief['enriched_at']->timezone('Europe/Sofia')->format('d.m.Y') }}</span>@endif @endif

    <div class="mt-3 rounded border border-gray-200 bg-white p-2.5" data-opener>
        <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Начало на разговора, {{ mb_strtolower($brief['opener']['label']) }}</p>
        <p class="mt-1 text-gray-900">{{ $brief['opener']['intro'] }} @if($brief['opener']['context']){{ $brief['opener']['context'] }} @endif{{ $brief['opener']['permission'] }}</p>
        <p class="mt-1.5 text-xs font-bold uppercase tracking-wider text-gray-500">Първи въпрос</p>
        <p class="mt-1 text-gray-900">{{ $brief['opener']['question'] }}</p>
        <p class="mt-1.5 text-xs text-gray-600"><strong>Предложена услуга</strong> {{ $brief['service'] }}</p>
    </div>

    <details class="mt-2">
        <summary class="cursor-pointer font-semibold text-gray-800">Защо е такъв приоритетът</summary>
        <div class="mt-2 space-y-1">
            @foreach($score['rows'] as $row)
                <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-1 text-xs">
                    <span class="{{ $row['state'] === 'earned' ? 'text-gray-900' : 'text-gray-500' }}">{{ $row['label'] }}@if($row['evidence']) <span class="text-gray-400">({{ $row['evidence'] }})</span>@endif</span>
                    <span class="whitespace-nowrap {{ $row['state'] === 'earned' ? 'font-bold text-green-700' : 'text-gray-400' }}" title="{{ $stateLabel[$row['state']] }}">{{ $row['earned'] }} от {{ $row['max'] }}@if($row['state'] === 'unknown') ?@endif</span>
                </div>
            @endforeach
            <p class="text-xs text-gray-500">Точки има само за потвърдени сигнали. Знакът ? е липсваща информация, не отрицателен отговор. Числото не е вероятност за покупка.</p>
            @if($score['missing'])<p class="text-xs text-gray-600"><strong>Липсва</strong> {{ implode(', ', $score['missing']) }}</p>@endif
        </div>

        <div class="mt-3 space-y-2">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Потвърдете сигнал (с източник и дата)</p>
            @foreach(\App\Support\Outreach\CommercialScore::MANUAL as $signalKey)
                @php($confirmed = ! empty($call->commercial_signals[$signalKey]['verified']))
                <form action="{{ route('admin.outreach.calls.signal', $call) }}" method="POST" class="flex flex-wrap items-center gap-2 text-xs">
                    @csrf
                    <input type="hidden" name="signal" value="{{ $signalKey }}">
                    <span class="w-40 font-semibold text-gray-800">{{ \App\Support\Outreach\CommercialScore::LABELS[$signalKey] }}</span>
                    @if($confirmed)
                        <input type="hidden" name="verified" value="0">
                        <span class="text-green-700">потвърдено</span>
                        <button class="rounded border border-gray-300 px-2 py-1 text-gray-700 hover:bg-white">Махни</button>
                    @else
                        <input type="hidden" name="verified" value="1">
                        <input type="text" name="source" maxlength="255" required placeholder="Откъде (адрес или разговор)" class="min-w-0 flex-1 rounded border border-gray-300 px-2 py-1" aria-label="Източник">
                        <input type="date" name="date" max="{{ now('Europe/Sofia')->toDateString() }}" required class="rounded border border-gray-300 px-2 py-1" aria-label="Дата">
                        <button class="rounded bg-brand-950 px-2 py-1 font-semibold text-white hover:bg-brand-800">Потвърди</button>
                    @endif
                </form>
            @endforeach
        </div>
    </details>

    <div class="mt-2" data-call-history>
        <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Предишни контакти @if($brief['history']['total'] > 0)({{ $brief['history']['total'] }})@endif</p>
        @if($brief['history']['attempts'] === [] && $brief['history']['elsewhere'] === [])
            <p class="mt-1 text-xs text-gray-500">Още няма контакти с този бизнес.</p>
        @endif
        @foreach($brief['history']['attempts'] as $attempt)
            <p class="mt-1 text-xs text-gray-700"><span class="text-gray-500">{{ $attempt['when'] }}@if($attempt['who']), {{ $attempt['who'] }}@endif</span> <strong>{{ $attempt['outcome'] }}</strong>@if($attempt['note']) {{ \Illuminate\Support\Str::limit($attempt['note'], 90) }}@endif @if($attempt['next'])<span class="text-gray-500">следващо действие {{ $attempt['next'] }}</span>@endif</p>
        @endforeach
        @foreach($brief['history']['elsewhere'] as $line)
            <p class="mt-1 text-xs text-gray-600">Вече е в {{ $line }}</p>
        @endforeach
    </div>
</section>
