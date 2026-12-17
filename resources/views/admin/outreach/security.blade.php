@extends('admin.layout')

@section('title', 'Сигурност на сайтове')

@section('content')
@include('admin.outreach._tabs')

<section class="mb-6 rounded-lg bg-white p-5 shadow">
    <h2 class="text-lg font-bold text-gray-900">Сайтове с проблем в сигурността</h2>
    <p class="mt-2 text-sm text-gray-700">Бизнесите от „С имейл“, чиито сайтове имат изтичащ или изтекъл SSL сертификат или нямат SPF и DMARC за имейла. Това са неща, които собственикът разбира: червено предупреждение за посетителите и фалшиви писма от негово име. Подредени са по спешност.</p>
    <p class="mt-2 text-sm text-gray-700">Четат се само публични данни, както ги чете всеки браузър. Нищо не се пробва и нищо не се изпраща. Обаждането е ваше.</p>
    <form action="{{ route('admin.outreach.security.scan') }}" method="POST" class="mt-4 flex flex-wrap items-center gap-3">
        @csrf
        <button type="submit" class="adm-btn" @disabled($pending === 0)>Провери още {{ min($batch, max(1, $pending)) }} сайта</button>
        <span class="text-sm text-gray-600">Проверени {{ $checked }}, чакат {{ $pending }}. По-бързо в сървъра с <code>php artisan creatium:security-scan --limit=100</code>.</span>
    </form>
</section>

<section class="rounded-lg bg-white p-5 shadow">
    @if(count($rows) === 0)
        <p class="text-sm text-gray-600">Засега няма сайтове с намерен проблем. @if($checked === 0)Натиснете „Провери“, за да започне прегледът.@endif</p>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase text-gray-500">
                        <th class="py-2 pr-4">Бизнес</th><th class="py-2 pr-4">Проблем</th><th class="py-2 pr-4">Телефон</th><th class="py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                @foreach($rows as $row)
                    @php($p = $row['prospect'])
                    <tr>
                        <td class="py-3 pr-4 align-top">
                            <div class="font-semibold text-gray-900">{{ $p->displayName() }}</div>
                            <div class="text-xs text-gray-500">{{ $p->security['domain'] ?? $p->website }}@if($p->city) · {{ $p->city }}@endif</div>
                        </td>
                        <td class="py-3 pr-4 align-top">
                            @foreach($row['issues'] as [$code, $text])
                                <span class="mb-1 mr-1 inline-block rounded px-2 py-0.5 text-xs font-semibold {{ in_array($code, ['ssl_expired', 'ssl_expiring'], true) ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">{{ $text }}</span>
                            @endforeach
                        </td>
                        <td class="py-3 pr-4 align-top">@if($p->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $p->phone) }}" class="underline">{{ $p->phone }}</a>@else<span class="text-gray-400">няма</span>@endif</td>
                        <td class="py-3 text-right align-top"><a href="{{ route('admin.outreach.compose', $p) }}" class="adm-btn ghost sm">Отвори</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-4 text-sm text-gray-700"><strong>Как да започнете разговора.</strong> „Здравейте, обаждам се за сайта ви. Забелязах, че сертификатът му изтича след няколко дни и тогава посетителите ще виждат червено предупреждение. Мога да ви кажа как се подновява.“ При липсващ SPF и DMARC „всеки може да праща писма, които изглеждат като от вашия адрес“.</p>
    @endif
</section>
@endsection
