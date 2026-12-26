{{-- Отговорите на писмата (ADMIN-PLAN 1.4): IMAP състоянието на всяка кутия и последните засечени отговори. Без пароли. --}}
@php
    $replyBoxes = \App\Support\Outreach\ReplyReader::overview();
    $replyOn = (bool) config('creatium.outreach.replies.enabled');
    $recentReplies = \App\Models\OutreachProspect::whereNotNull('reply_kind')->orderByDesc('replied_at')->limit(8)->get();
    $kreoReplies = \App\Models\ClientEmail::where('template', \App\Support\Outreach\Replies\ReplyAgent::TEMPLATE)->whereNotNull('sent_at')->whereIn('outreach_prospect_id', $recentReplies->pluck('id'))->orderBy('id')->get()->groupBy('outreach_prospect_id');
@endphp
<section class="mb-6 rounded-lg bg-white p-5 shadow" aria-labelledby="replies-title">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h3 id="replies-title" class="font-bold text-gray-900">Отговори</h3>
        <a href="{{ route('admin.outreach.index', ['reply' => 'any']) }}" class="text-sm text-brand-700 hover:underline">Всички отговори →</a>
    </div>
    @if($replyBoxes === [])
        <p class="mt-2 text-sm text-gray-600">Не е настроено четене на отговорите. Добавете в .env OUTREACH_MAIL_N_IMAP_HOST (или OUTREACH_IMAP_HOST за единичната поща), ползва се същата парола като за пращането. Докато няма IMAP, отговорите се отбелязват на ръка.</p>
    @else
        <p class="mt-2 text-xs text-gray-500">{{ $replyOn ? 'Входящите се четат при посещение на сайта, най-много на ' . config('creatium.outreach.replies.interval_minutes') . ' минути.' : 'Автоматичното четене е изключено (OUTREACH_REPLIES), само php artisan creatium:outreach-replies.' }} Пипат се само писмата от бизнеси, на които сме писали.</p>
        <ul class="mt-3 space-y-1 text-sm">
            @foreach($replyBoxes as $rb)
                <li data-reply-box="{{ $rb['id'] }}">
                    <strong class="text-gray-900">{{ $rb['address'] ?: 'кутия ' . $rb['id'] }}</strong>
                    <span class="text-gray-600">{{ $rb['host'] }}</span>
                    @if($rb['error'])<span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Грешка: {{ $rb['error'] }}</span>
                    @elseif($rb['connected'])<span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">Свързана, проверена {{ $rb['checked_at']?->timezone('Europe/Sofia')->format('d.m H:i') }}</span>
                    @else<span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">Още не е проверявана</span>@endif
                    @if($rb['bounces'])<span class="text-xs text-amber-800">върнати писма за {{ config('creatium.outreach.replies.bounce_window_days') }} дни: {{ $rb['bounces'] }}</span>@endif
                </li>
            @endforeach
        </ul>
    @endif
    @if($recentReplies->isNotEmpty())
        <ul class="mt-4 divide-y divide-gray-100 text-sm">
            @foreach($recentReplies as $r)
                <li class="py-2">
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ in_array($r->reply_kind, ['interested', 'question'], true) ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">{{ \App\Models\OutreachProspect::REPLY_KINDS[$r->reply_kind] ?? $r->reply_kind }}</span>
                    <strong class="text-gray-900">{{ $r->displayName() }}</strong>
                    <span class="text-xs text-gray-500">{{ $r->replied_at?->timezone('Europe/Sofia')->format('d.m H:i') }}</span>
                    @if($r->reply_snippet)<span class="block text-gray-600">{{ $r->reply_snippet }}</span>@endif
                    @if($thread = $kreoReplies->get($r->id))
                        <details class="mt-1"><summary class="cursor-pointer text-xs font-semibold text-gray-700">Крео отговори {{ $thread->count() === 1 ? 'веднъж' : $thread->count() . ' пъти' }}, вижте разговора</summary>
                            @foreach($thread as $mail)
                                <p class="mt-2 text-gray-600">{{ $mail->data['question'] ?? '' }}</p>
                                <p class="mt-1 whitespace-pre-line border-l-2 border-gray-300 pl-3 text-gray-800">{{ $mail->data['text'] ?? '' }}</p>
                            @endforeach
                        </details>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
