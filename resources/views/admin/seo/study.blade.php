@extends('admin.layout')

@section('title', 'Изследване на сайтове')

@section('content')
@php
    $min = \App\Support\Seo\SiteStudy::MIN_SITES;
    $minIndustry = \App\Support\Seo\SiteStudy::MIN_INDUSTRY;
    $live = $study['sites'] >= $min;
    $areas = collect(\App\Support\SiteCheck\IssueCatalog::AREAS)->mapWithKeys(fn ($a) => [$a => \App\Support\SiteCheck\IssueCatalog::areaLabel($a)]);
@endphp
<div class="adm-page-head">
    <div>
        <h2>SEO</h2>
        <p class="adm-eyebrow mt-1">Какво открихме в проверените сайтове: числата за публичната страница</p>
    </div>
    <form action="{{ route('admin.seo.study.refresh') }}" method="POST">@csrf<button class="adm-btn ghost sm">Преизчисли</button></form>
</div>
@include('admin.seo._tabs', ['active' => 'study'])

<div class="op-note">
    @if($live)
        <span><b>Страницата е публична.</b> Проверени сайтове: {{ $study['sites'] }} (минимумът е {{ $min }}). <a href="{{ route('website-study') }}" target="_blank" rel="noopener">Отвори страницата</a>. Тя е и в sitemap и в /llms-full.txt.</span>
    @else
        <span><b>Страницата още не се показва.</b> Проверени сайтове: {{ $study['sites'] }} от {{ $min }}, остават {{ $min - $study['sites'] }}. Под минимума адресът връща 404 и не е в sitemap.</span>
    @endif
    <span>Един сайт се брои веднъж (последният отчет по домейн) от безплатните проверки и личните доклади. Числата се пазят 24 часа, изчислени на {{ \Illuminate\Support\Carbon::parse($study['computed_at'])->format('d.m.Y') }}.</span>
</div>

@if($study['sites'] > 0)
    <div class="td-section"><h3>Данните</h3></div>
    <p>Период: {{ \Illuminate\Support\Carbon::parse($study['from'])->format('d.m.Y') }} до {{ \Illuminate\Support\Carbon::parse($study['to'])->format('d.m.Y') }}. Средна обща оценка: {{ $study['average'] }} от 100.</p>

    <div class="td-section"><h3>10 най-чести проблема</h3></div>
    <div class="sx-wrap"><table class="sx-table">
        <thead><tr><th>Проблем</th><th class="sx-cell">Сайтове</th><th class="sx-cell">Дял</th></tr></thead>
        <tbody>@foreach($study['top'] as $item)<tr><td>{{ \App\Support\Seo\SiteStudy::issueTitle($item['key']) }}</td><td class="sx-cell">{{ $item['sites'] }}</td><td class="sx-cell">{{ $item['share'] }}%</td></tr>@endforeach</tbody>
    </table></div>

    <div class="td-section"><h3>Средна оценка по области</h3></div>
    <div class="sx-wrap"><table class="sx-table">
        <thead><tr><th>Област</th><th class="sx-cell">Оценка</th></tr></thead>
        <tbody>@foreach($study['areas'] as $area => $score)<tr><td>{{ $areas[$area] ?? $area }}</td><td class="sx-cell">{{ $score }}</td></tr>@endforeach</tbody>
    </table></div>

    <div class="td-section"><h3>Браншове</h3></div>
    @if(empty($study['industry_counts']))
        <div class="td-quiet"><b>Още няма сайтове с известен бранш.</b><span>Бранш идва от личните доклади до бизнеси.</span></div>
    @else
        <div class="sx-wrap"><table class="sx-table">
            <thead><tr><th>Бранш</th><th class="sx-cell">Сайтове</th><th class="sx-cell">В страницата</th></tr></thead>
            <tbody>
                @foreach(collect($study['industry_counts'])->sortDesc() as $key => $count)
                    <tr><td>{{ \App\Support\Outreach\BusinessSearch::CATEGORIES[$key]['label'] ?? $key }}</td><td class="sx-cell">{{ $count }}</td><td class="sx-cell">{{ $count >= $minIndustry ? 'да' : 'не, трябват ' . $minIndustry }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
    @endif
@endif
@endsection
