{{-- Footer of the redesign (concept G): who we are in one line, how to reach us (with icons), the social profiles, the industry pages and the legal links. The pages are in the header. --}}
<footer class="g-ft">
    <div class="g-wrap">
        <div class="g-ft-top">
            <div class="g-ft-brand">
                <a class="g-logo" href="{{ lroute('home') }}" aria-label="{{ __('Creatium Lab, начало') }}"><img class="g-logo-d" src="{{ asset('images/logo-g.webp') }}" srcset="{{ asset('images/logo-g-224.webp') }} 224w, {{ asset('images/logo-g-352.webp') }} 352w, {{ asset('images/logo-g.webp') }} 445w" sizes="224px" alt="Creatium Lab" width="445" height="64" loading="lazy" decoding="async"><img class="g-logo-w" src="{{ asset('images/logo-g-dark.webp') }}" srcset="{{ asset('images/logo-g-dark-224.webp') }} 224w, {{ asset('images/logo-g-dark-352.webp') }} 352w, {{ asset('images/logo-g-dark.webp') }} 445w" sizes="224px" alt="Creatium Lab" aria-hidden="true" width="445" height="64" loading="lazy" decoding="async"></a>
                <p>{{ __('Дигитална агенция за бизнеси') }}</p>
            </div>
            <div class="g-ft-col">
                <p class="g-mono">{{ __('Контакти') }}</p>
                <ul>
                    <li><a href="mailto:{{ config('creatium.contact.email') }}"><x-icon name="envelope" />{{ config('creatium.contact.email') }}</a></li>
                    @foreach(g_phones() as $phone)
                        <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><x-icon name="phone" />{{ $phone }}</a></li>
                    @endforeach
                </ul>
            </div>
            @php
                // Only the profiles that exist: a network without an address in config is left out.
                $social = array_filter(['Facebook' => config('creatium.contact.facebook'), 'LinkedIn' => config('creatium.contact.linkedin'), 'Instagram' => config('creatium.contact.instagram')]);
            @endphp
            @if($social)
                <div class="g-ft-social">
                    @foreach($social as $network => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener">@if($network === 'Instagram')<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.200 6.800h.1"/></svg>@else<x-icon :name="strtolower($network)" />@endif<span class="g-sr">{{ __('Creatium Lab в :network', ['network' => $network]) }}</span></a>
                    @endforeach
                </div>
            @endif
        </div>

        @if($locale === 'bg')
            <nav class="g-ft-sites" aria-label="Сайт за бранш">
                <span class="g-mono">Изработка на сайт за</span>
                @foreach(config('creatium.industry_pages') as $industrySlug => $industry)
                    <a href="{{ route('industry', $industrySlug) }}">{{ $industry['menu'] }}</a>
                @endforeach
            </nav>
        @endif

        <div class="g-ft-legal">
            <p>&copy; {{ date('Y') }} Creatium Lab. {{ __('Всички права запазени.') }}</p>
            <div>
                <a href="{{ lroute('privacy') }}">{{ __('Политика за поверителност') }}</a>
                <a href="{{ lroute('terms') }}">{{ __('Общи условия') }}</a>
                <a href="{{ lroute('cookies') }}">{{ __('Политика за бисквитките') }}</a>
                @if(config('creatium.gtm_id'))
                    <a href="#" data-cookie-settings>{{ __('Настройки за бисквитки') }}</a>
                @endif
            </div>
        </div>
    </div>
</footer>
