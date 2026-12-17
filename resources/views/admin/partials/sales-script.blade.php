{{--
    Сгъваем панел „Сценарий“ (ADMIN-PLAN 2.4): какво казваме и отговорите на възраженията. Ползва се до „Следващо обаждане“
    и в картата на запитването. Текстовете се редактират в admin.scripts.
--}}
@php
    // Обаждане без сайт (от автопилота) има свой сценарий; навсякъде другаде е обичайният.
    $noSiteCall = isset($call) && $call instanceof \App\Models\OutreachCall && $call->no_site;
    $script = $noSiteCall ? \App\Support\Admin\SalesScripts::filledNoSite(auth()->user(), $call) : \App\Support\Admin\SalesScripts::filled(auth()->user());
@endphp
<details class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm" data-sales-script>
    <summary class="cursor-pointer font-semibold text-gray-800">{{ $noSiteCall ? 'Сценарий за бизнес без сайт и възражения' : 'Сценарий и възражения' }}</summary>
    <div class="mt-3 space-y-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Начало</p>
            <p class="mt-1 text-gray-800">{{ $script['opening'] }}</p>
        </div>
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Въпроси</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5 text-gray-800">@foreach($script['discovery'] as $question)<li>{{ $question }}</li>@endforeach</ul>
        </div>
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Край</p>
            <p class="mt-1 text-gray-800">{{ $script['closing'] }}</p>
        </div>
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Ако кажат…</p>
            <div class="mt-1 space-y-1">
                @foreach($script['objections'] as $objection)
                    <details class="rounded border border-gray-200 bg-white px-3 py-2">
                        <summary class="cursor-pointer font-semibold text-gray-800">{{ $objection['label'] }}</summary>
                        <p class="mt-1 text-gray-700">{{ $objection['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
        <p class="text-xs"><a href="{{ route('admin.scripts') }}" class="text-blue-600 hover:underline">Редактирай сценариите</a></p>
    </div>
</details>
