{{--
    „Как работим“ with Kreo: the four steps of a service (service_pages.<$key>.g_process, BG and EN), on the home page and on every service page ($key, default website; $id = the anchor, default kak-rabotim).
    A normal ordered list with a pre-rendered still above each step is the base (reduced motion, no WebGL, no JavaScript). g-kreo.js switches the section to a sticky
    story: one step at a time as text, one WebGL canvas (aria-hidden) beside it. The 3D code is loaded only when the section is near the screen.
    Nothing is invented here: no new copy, no figures.
--}}
@php
    $kreoId = $id ?? 'kak-rabotim';
    $kreoKey = $key ?? 'website';
    $kreoPage = (array) (site('service_pages')[$kreoKey] ?? []);
    $kreoSteps = collect((array) ($kreoPage['g_process'] ?? []))->filter(fn ($step) => filled($step['title'] ?? null))->take(4)->values();
    $kreoLang = app()->getLocale() === 'en' ? 'en' : 'bg';
    $kreoWeb = $kreoKey === 'website';
    // The website scenes are the ones of the home page (the first has the plan on the board, so one per language); every other service has its own four, without words.
    $kreoStill = fn (int $n) => $kreoWeb ? ['base' => 'kreo-' . $n . ($n === 1 ? '-' . $kreoLang : '')] : ['base' => 'svc-' . str_replace('_', '-', $kreoKey) . '-' . $n, 'wide' => 720, 'narrow' => 480, 'height' => 540];
@endphp
@if($kreoSteps->count() === 4)
<section class="g-s g-kreo" id="{{ $kreoId }}" aria-labelledby="{{ $kreoId }}-h" data-g-kreo @if($kreoWeb) data-site="{{ demo_img('restorant') }}" @else data-service="{{ $kreoKey }}" @endif>
    <div class="g-wrap">
        <div class="g-kreo-story" data-g-kreo-story>
            <div class="g-kreo-stick" data-g-kreo-stick>
                <div class="g-kreo-text">
                    <h2 class="g-h" id="{{ $kreoId }}-h">{{ $kreoPage['g_process_title'] ?? $kreoSteps[0]['title'] }}</h2>
                    <ol class="g-kreo-steps">
                        @foreach($kreoSteps as $step)
                            <li class="g-kreo-step{{ $loop->first ? ' is-active' : '' }}" data-g-step data-short="{{ $step['short'] ?? '' }}">
                                <figure class="g-kreo-still">
                                    @include('partials.g.kreo-still', $kreoStill($loop->iteration) + ['alt' => $step['title']])
                                </figure>
                                <span class="g-n g-mono">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ $step['text'] ?? '' }}</p>
                            </li>
                        @endforeach
                    </ol>
                    <div class="g-kreo-bar" aria-hidden="true"><i></i></div>
                </div>
                <div class="g-kreo-stage" data-g-kreo-stage aria-hidden="true">
                    @include('partials.g.kreo-still', $kreoStill(1) + ['class' => 'g-kreo-poster', 'eager' => false, 'alt' => $kreoSteps[0]['title']])
                </div>
            </div>
        </div>
    </div>
</section>
@endif
