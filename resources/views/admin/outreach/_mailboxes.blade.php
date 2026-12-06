{{-- Пощенските кутии за първи писма: днес изпратени от позволени, ден на загряване, пауза, последна грешка. Без пароли и SMTP данни. --}}
<section class="mb-6 rounded-lg bg-white p-5 shadow" aria-labelledby="mailboxes-title">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h3 id="mailboxes-title" class="font-bold text-gray-900">Пощенски кутии за първите писма</h3>
        <p class="text-xs text-gray-500">Общ таван {{ $limit }} на ден@if($queued), на опашка за изпращане {{ $queued }}@endif</p>
    </div>
    <div class="mt-3 overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="text-xs uppercase tracking-wide text-gray-500">
                <tr><th class="py-1 pr-3">Кутия</th><th class="py-1 pr-3">Днес</th><th class="py-1 pr-3">Загряване</th><th class="py-1 pr-3">Състояние</th><th class="py-1">Последна грешка</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($mailboxes as $mb)
                    <tr data-mailbox="{{ $mb['id'] }}">
                        <td class="py-2 pr-3">
                            <strong class="text-gray-900">{{ $mb['address'] ?: 'без адрес' }}</strong>
                            @if($mb['signer'])<span class="block text-xs text-gray-500">подпис: {{ $mb['signer'] }}</span>@endif
                            @if($mb['legacy'])<span class="block text-xs text-gray-500">единична поща (OUTREACH_MAIL_*)</span>@endif
                        </td>
                        <td class="py-2 pr-3">@if($mb['usable'])<strong>{{ $mb['sent'] }}</strong> от {{ $mb['allowed'] }}@else<span class="text-gray-500">няма</span>@endif</td>
                        <td class="py-2 pr-3 text-gray-700">
                            @if($mb['legacy'])без загряване
                            @elseif($mb['before_start'])започва на {{ \Illuminate\Support\Carbon::parse($mb['start_date'])->format('d.m.Y') }}
                            @else ден {{ $mb['warmup_day'] }}, до {{ $mb['daily_max'] }} на ден@endif
                        </td>
                        <td class="py-2 pr-3">
                            @if(! $mb['usable'])<span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">Не е настроена</span>
                            @elseif($mb['paused_until'])<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">На пауза до {{ $mb['paused_until']->timezone('Europe/Sofia')->format('d.m H:i') }}</span>@if($mb['paused_reason'])<span class="block text-xs text-gray-600">{{ $mb['paused_reason'] }}</span>@endif
                            @elseif($mb['before_start'])<span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">Чака началната дата</span>
                            @else<span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">Работи</span>@endif
                        </td>
                        <td class="py-2 text-xs text-red-700">{{ $mb['last_error'] }}@if($mb['last_error_at'])<span class="block text-gray-500">{{ $mb['last_error_at']->timezone('Europe/Sofia')->format('d.m H:i') }}</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-gray-500">Първо писмо излиза от кутията с най-много оставаща квота днес, напомняне от същата кутия. Между две писма от една кутия има пауза най-малко {{ config('creatium.outreach.spacing_seconds') }} секунди; одобрените писма изчакват на опашка и излизат между 08:00 и 20:00. Кутия, чиито провали за {{ config('creatium.outreach.mailbox_health.window_days') }} дни минат {{ config('creatium.outreach.mailbox_health.max_failure_rate') * 100 }}%, спира за {{ config('creatium.outreach.mailbox_health.pause_hours') }} часа.</p>
</section>
