{{-- The signature of the outreach letters: a real person with a role, a phone, the website and LinkedIn (App\Support\Outreach\Signer). $english, $plainText, $data, $links. --}}
@php
    $person = \App\Support\Outreach\Signer::person((string) $data['sender'], $english ? 'en' : 'bg');
    $asTeam = \App\Support\Outreach\Signer::isTeam((string) $data['sender']);
    $phone = config('creatium.contact.phones')[0] ?? null;
    $host = parse_url(url('/'), PHP_URL_HOST);
    $a = 'color:#C4300F;text-decoration:none;';
@endphp
@if($plainText)
{!! $english ? 'Kind regards,' : 'С уважение,' !!}
{!! $person['name'] !!}
@unless($asTeam)
{!! ($person['role'] ? $person['role'] . ', ' : '') . 'Creatium Lab' !!}
@endunless
@if($phone){!! $phone !!} · @endif{!! url('/') !!}
@if($person['linkedin'])
LinkedIn {!! $person['linkedin'] !!}
@endif
@else
{{ $english ? 'Kind regards,' : 'С уважение,' }}<br>
<strong style="color:#0C0E12;">{{ $person['name'] }}</strong>@unless($asTeam)<br><span style="color:#5A6068;">{{ ($person['role'] ? $person['role'] . ', ' : '') . 'Creatium Lab' }}</span>@endunless<br>
@if($phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" style="{{ $a }}">{{ $phone }}</a> &nbsp;·&nbsp; @endif<a href="{{ $links['site'] }}" style="{{ $a }}">{{ $host }}</a>@if($person['linkedin']) &nbsp;·&nbsp; <a href="{{ $person['linkedin'] }}" style="{{ $a }}">LinkedIn</a>@endif
@endif
