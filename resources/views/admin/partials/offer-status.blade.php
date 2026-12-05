{{-- Онлайн офертите към проект (ADMIN-PLAN 2.1): кога са изпратени, колко пъти са отваряни, приета ли е, има ли въпрос. $project --}}
@php
    $offers = \App\Models\ClientOffer::where('project_id', $project->id)->latest('id')->get();
@endphp
@if($offers->isNotEmpty())
<section class="mb-6 rounded-lg border border-gray-200 bg-white p-4" aria-label="Онлайн оферти">
    <h2 class="text-sm font-semibold text-gray-800">Онлайн оферти</h2>
    <ul class="mt-2 space-y-3">
        @foreach($offers as $offer)
            <li class="text-sm">
                <div class="font-medium text-gray-900">{{ $offer->package_name ?: 'Оферта' }} <span class="font-normal text-gray-500">изпратена {{ $offer->created_at->timezone('Europe/Sofia')->format('d.m.Y H:i') }}</span></div>
                <div class="mt-1 flex flex-wrap gap-1">@foreach($offer->statusChips() as [$chipText, $chipClass])<span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $chipClass }}">{{ $chipText }}</span>@endforeach</div>
                @unless($offer->isExpired())<a href="{{ \App\Support\OnlineOffers::url($offer) }}" target="_blank" rel="noopener" class="mt-1 inline-block text-xs text-blue-600 hover:underline">Отвори страницата на клиента</a>@endunless
            </li>
        @endforeach
    </ul>
</section>
@endif
