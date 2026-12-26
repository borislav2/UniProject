{{-- Пълен автопилот за първите писма (Support\Outreach\FullAutopilot). Изключен по подразбиране; аварийният ключ е OUTREACH_AUTOSEND=true в .env. --}}
@php
    $s = $full['settings'];
    $t = $full['today'];
    $field = 'mt-1 w-full rounded border border-gray-300 px-3 py-2';
@endphp
<section class="mb-6 rounded-lg bg-white p-5 shadow" id="pulen-avtopilot">
    <div class="flex flex-wrap items-center gap-3">
        <h2 class="text-lg font-bold text-gray-900">Пълен автопилот</h2>
        @if(! $full['switched'])
            <span class="rounded-full bg-gray-100 px-3 py-0.5 text-xs font-semibold text-gray-700">Изключен от сървъра</span>
        @elseif($full['stopped'])
            <span class="rounded-full bg-red-100 px-3 py-0.5 text-xs font-semibold text-red-800">Спрян</span>
        @elseif($full['active'])
            <span class="rounded-full bg-green-100 px-3 py-0.5 text-xs font-semibold text-green-800">Праща сам{{ $full['window'] ? '' : ' (сега е извън работното време)' }}</span>
        @else
            <span class="rounded-full bg-gray-100 px-3 py-0.5 text-xs font-semibold text-gray-700">Изключен</span>
        @endif
    </div>
    <p class="mt-2 text-sm text-gray-700">Когато е включен, автопилотът <strong>сам одобрява и праща</strong> първите писма и напомнянето на ден 4 за чернови, които минат всички охранители долу. Всичко друго остава за човек в <a href="{{ route('admin.outreach.queue') }}" class="text-blue-600 hover:underline">За одобрение</a>. Писмата излизат само през пощенските кутии със загряване, квоти и пауза между писмата, 08:00 до 20:00 (София), в делнични дни. Обажданията и LinkedIn остават за хора.</p>
    @unless($full['switched'])
        <p class="mt-3 rounded-lg bg-gray-50 p-3 text-sm text-gray-800">Как се включва: в <code class="rounded bg-gray-100 px-1">.env</code> на сървъра сложете <code class="rounded bg-gray-100 px-1">OUTREACH_AUTOSEND=true</code>, после <code class="rounded bg-gray-100 px-1">php artisan config:cache</code>. Дотогава от тук не може да се включи.</p>
    @endunless
    @if($full['stopped'])
        <div class="mt-3 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">
            <p><strong>Спрян{{ ! empty($full['stopped']['manual']) ? ' ръчно' : ' автоматично' }}</strong> {{ \Illuminate\Support\Carbon::parse($full['stopped']['stopped_at'])->timezone('Europe/Sofia')->format('d.m H:i') }}. {{ $full['stopped']['reason'] }}</p>
            <form action="{{ route('admin.outreach.autosend.resume') }}" method="POST" class="mt-2">@csrf
                <button class="adm-btn ghost sm">Включи отново</button>
            </form>
        </div>
    @endif

    <div class="mt-4 grid gap-6 lg:grid-cols-2">
        <form action="{{ route('admin.outreach.autosend.settings') }}" method="POST" class="space-y-3 text-sm">
            @csrf @method('PUT')
            <label class="flex items-start gap-2"><input type="checkbox" name="enabled" value="1" @checked($s['enabled']) @disabled(! $full['switched'])> <span><span class="font-semibold text-gray-800">Пълен автопилот</span> <span class="text-gray-500">пуска писмата без човек</span></span></label>
            <fieldset class="space-y-1">
                <legend class="font-semibold text-gray-800">Как се пишат писмата и се разпознават отговорите</legend>
                <label class="flex items-start gap-2"><input type="radio" name="claude_letters" value="0" @checked(! $s['claude_letters'])> <span><span class="font-semibold text-gray-800">Писма от шаблони (без разходи)</span> <span class="text-gray-500">личен текст от библиотеката с варианти по находките, бранша и града, различен за всеки бизнес, проверен от същите правила; отговорите се разпознават по думи</span></span></label>
                <label class="flex items-start gap-2"><input type="radio" name="claude_letters" value="1" @checked($s['claude_letters'] && $full['claude_key']) @disabled(! $full['claude_key'])> <span><span class="font-semibold text-gray-800">Писма от Claude (плаща се API)</span> <span class="text-gray-500">{{ $full['claude_key'] ? 'Claude пише писмото и класифицира отговорите; при грешка, лимит или нарушение на правилата се ползва шаблонът' : 'няма ANTHROPIC_API_KEY' }}</span></span></label>
                @unless($full['uses_claude'])
                    <p class="rounded bg-green-50 px-3 py-2 text-xs font-semibold text-green-800">{{ $full['claude_key'] ? 'Сега: шаблони и класификация по думи. Платеният API не се вика.' : 'Без API ключ: шаблони и класификация по думи.' }}</p>
                @endunless
            </fieldset>
            <label class="block"><span class="font-semibold text-gray-800">Най-малка оценка на бизнеса</span>
                <input type="number" name="min_score" min="0" max="100" value="{{ old('min_score', $s['min_score']) }}" class="{{ $field }}"></label>
            <label class="flex items-start gap-2"><input type="checkbox" name="allow_risky" value="1" @checked($s['allow_risky'])> <span><span class="font-semibold text-gray-800">Позволи „приема всичко“ адреси</span> <span class="text-gray-500">по подразбиране само потвърдени и публикувани</span></span></label>
            <label class="flex items-start gap-2"><input type="checkbox" name="allow_partners" value="1" @checked($s['allow_partners'])> <span><span class="font-semibold text-gray-800">Позволи агенции партньори</span></span></label>
            <label class="flex items-start gap-2"><input type="checkbox" name="weekends" value="1" @checked($s['weekends'])> <span><span class="font-semibold text-gray-800">Праща и в събота и неделя</span></span></label>
            <label class="flex items-start gap-2 border-t border-gray-100 pt-3"><input type="checkbox" name="kreo_replies" value="1" @checked($s['kreo_replies'] && $full['claude_key']) @disabled(! $full['switched'] || ! $full['claude_key'])> <span><span class="font-semibold text-gray-800">Крео отговаря сам на имейлите (плаща се API)</span> <span class="text-gray-500">{{ $full['claude_key'] ? 'води разговора и ви вика в Telegram и в „Днес“, когато стигне до продажба или не е сигурен. Представя се като дигитален асистент.' : 'иска ANTHROPIC_API_KEY в .env на сървъра.' }}</span></span></label>
            <p class="text-xs text-gray-500">Дневният таван е „Писма на ден, общо“ долу (до 500) и квотите на кутиите. Охранителите: може да се пише на адреса, потвърден имейл, оценка, още няма контакт с бизнеса, не е партньор, текстът без тирета и двоеточия, без обещания, цени и измислени числа, 60 до 180 думи, с връзка за отписване.</p>
            <button class="adm-btn sm">Запази</button>
        </form>

        <div class="text-sm text-gray-700">
            <h3 class="font-bold text-gray-900">Днес</h3>
            <dl class="mt-2 space-y-1">
                <div class="flex justify-between"><dt>Изпратени сами</dt><dd><strong>{{ $t['sent'] }}</strong> (първи {{ $t['first'] }}, напомняния {{ $t['followups'] }})</dd></div>
                <div class="flex justify-between"><dt>На опашка (пауза между писмата)</dt><dd><strong>{{ $t['queued'] }}</strong></dd></div>
                <div class="flex justify-between"><dt>Спрени от охранителите</dt><dd><strong>{{ $t['rejected'] }}</strong></dd></div>
                <div class="flex justify-between"><dt>Изпратени от Claude / от шаблон</dt><dd><strong>{{ $t['claude'] }}</strong> / <strong>{{ $t['template'] }}</strong></dd></div>
                <div class="flex justify-between"><dt>Заявки към Claude днес</dt><dd><strong>{{ $full['usage']['calls'] }}</strong> от {{ $full['usage_max'] }}</dd></div>
                <div class="flex justify-between"><dt>Общ дневен таван</dt><dd><strong>{{ $full['limit'] }}</strong></dd></div>
            </dl>
            @if($t['reasons'])
                <ul class="mt-2 space-y-0.5 border-t border-gray-100 pt-2 text-xs text-gray-600" aria-label="Причини за отхвърляне днес">
                    @foreach($t['reasons'] as $code => $count)<li>{{ $count }} × {{ \App\Support\Outreach\AutoGuardrails::LABELS[$code] ?? $code }}</li>@endforeach
                </ul>
            @endif
            <form action="{{ route('admin.outreach.autosend.stop') }}" method="POST" class="mt-4" onsubmit="return confirm('Да спрем ли всичко автоматично? Чакащите писма се връщат в „За одобрение“.')">@csrf
                <button class="adm-btn ghost sm">Спри всичко</button>
            </form>
            <p class="mt-2 text-xs text-gray-500">Спира сам и пише в Telegram при кутия на пауза днес, над 2% отписвания от автоматичните писма за 7 дни (при поне 30 писма), оплакване от спам или спам отказ от пощенския сървър. Дневен преглед в Telegram в 20:05.</p>
        </div>
    </div>

    @if($full['recent']->isNotEmpty())
        <div class="mt-5 border-t border-gray-100 pt-4">
            <h3 class="font-bold text-gray-900">Последни автоматични писма</h3>
            <ul class="mt-2 divide-y divide-gray-100 text-sm">
                @foreach($full['recent'] as $mail)
                    @php $p = $mail->outreachProspect; @endphp
                    <li class="flex flex-wrap items-baseline gap-x-3 gap-y-0.5 py-1.5">
                        <span class="w-24 text-xs text-gray-500">{{ $mail->sent_at->timezone('Europe/Sofia')->format('d.m H:i') }}</span>
                        @if($p)<a href="{{ route('admin.outreach.compose', $p) }}" class="font-semibold text-blue-600 hover:underline">{{ $p->company ?: $p->email }}</a>@endif
                        <span class="text-gray-700">{{ $mail->subject }}</span>
                        <span class="rounded bg-gray-100 px-1.5 text-xs text-gray-600">{{ ($p?->draft_source) === 'claude' ? 'Claude' : 'шаблон' }}</span>
                        @if($p && $p->unsubscribed_at)<span class="rounded bg-amber-100 px-1.5 text-xs text-amber-800">отписан</span>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
