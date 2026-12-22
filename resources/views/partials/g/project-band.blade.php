{{-- One real project as a full-width band (design G): the project's own description and site link, its site in a laptop and a phone mock-up (the tall
     full-page screenshots scroll inside the frames, resources/js/g-portfolio.js, styles g-portfolio.css). Shared by /proekti and the home so they cannot drift.
     Parameters: $project, $n (1-based position, decides number and side), $level ('h2' on /proekti, 'h3' on the home under its own h2),
     $priority (true for the one picture that is the LCP element, else lazy). --}}
@php $gSizes = '(min-width: 1100px) 520px, (min-width: 760px) 44vw, 84vw'; @endphp
@php
    $host = preg_replace('/^www\./', '', (string) parse_url((string) $project->website_url, PHP_URL_HOST));
    $shots = \App\Support\ProjectShots::for($project);
    $desktop = $shots['desktop'];
    $mobile = $shots['mobile'];
    $industryLink = g_industry_link();
    $label = $host !== '' ? $host : $project->name;
@endphp
<article class="g-pb {{ $n % 2 === 1 ? 'g-pb-dk' : 'g-pb-lt' }}{{ $n % 2 === 0 ? ' g-pb-flip' : '' }}" id="projekt-{{ $project->id }}" data-g-band data-n="{{ sprintf('%02d', $n) }}">
    <div class="g-wrap g-pb-g">
        <div class="g-pb-t">
            <span class="g-mono g-pb-k">{{ sprintf('%02d', $n) }} / {{ __('Реален проект') }}</span>
            <{{ $level }} class="g-pb-name">{{ $project->name }}</{{ $level }}>
            <p class="g-pb-text">{{ ($text ?? null) ?: $project->description }}</p>
            <div class="g-pb-links">
                @if($project->website_url)<a class="g-link" href="{{ $project->website_url }}" target="_blank" rel="noopener">{{ __('Посетете сайта') }} {{ $host }}<x-icon name="arrow-right" class="g-ar" /></a>@endif
                @if($caseUrl = \App\Support\CaseStudies::urlForProject($project))<a class="g-link" href="{{ $caseUrl }}">{{ ($caseLabel ?? null) ?: __('Как го направихме') }}<x-icon name="arrow-right" class="g-ar" /></a>@endif
                <a class="g-link g-sub" href="{{ $industryLink['href'] }}">{{ $industryLink['label'] }}</a>
            </div>
        </div>
        <div>
            <div class="g-pb-scene{{ $mobile ? ' has-phone' : '' }}">
                <div class="g-dev g-dev-desk" data-g-dev data-g-kind="desk"@if($desktop && $desktop['scroll']) data-g-scroll data-g-speed="170"@endif>
                    @if($project->website_url)<a class="g-dev-link" href="{{ $project->website_url }}" target="_blank" rel="noopener" aria-label="{{ __('Посетете сайта') }} {{ $host }}">@endif
                        <div class="g-dev-bar" aria-hidden="true"><i></i><i></i><i></i><span>{{ $label }}</span></div>
                        <div class="g-dev-vp">
                            @if($desktop)
                                <img class="g-dev-img" src="{{ $desktop['src'] }}"@if($desktop['srcset']) srcset="{{ $desktop['srcset'] }}" sizes="{{ $gSizes }}"@endif alt="{{ __('Началната страница на :host', ['host' => $label]) }}" width="{{ $desktop['width'] }}" height="{{ $desktop['height'] }}" @if($priority ?? false)fetchpriority="high" @else loading="lazy" @endif decoding="async">
                                @php $gFirstImage = false; @endphp
                                @if($desktop['scroll'])<span class="g-dev-hint g-mono" aria-hidden="true">{{ __('Посочете, за да разгледате страницата') }}</span>@endif
                            @else
                                <div class="g-noimg g-mono">{{ $project->name }}</div>
                            @endif
                        </div>
                    @if($project->website_url)</a>@endif
                </div>
                @if($mobile)
                    <div class="g-dev g-dev-phone" data-g-dev data-g-kind="phone"@if($mobile['scroll']) data-g-scroll data-g-speed="95"@endif>
                        <div class="g-dev-vp">
                            <img class="g-dev-img" src="{{ $mobile['src'] }}" alt="{{ __('Мобилната версия на :host', ['host' => $label]) }}" width="{{ $mobile['width'] }}" height="{{ $mobile['height'] }}" loading="lazy" decoding="async">
                        </div>
                    </div>
                @endif
                <button type="button" class="g-pb-tog" data-g-toggle hidden aria-pressed="false" data-pause="{{ __('Пауза') }}" data-resume="{{ __('Продължи') }}">{{ __('Пауза') }}</button>
            </div>
            <p class="g-pb-cap">{{ __('Снимки на живия сайт. Текстовете и снимките в него са на клиента.') }}</p>
        </div>
    </div>
</article>
