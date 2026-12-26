@php
    $contact = config('creatium.contact');
    $legal = config('creatium.legal');
    $phone = $contact['phones'][0] ?? null;
    $who = $english ? 'Kreo, the digital assistant of Creatium Lab' : 'Крео, дигиталният асистент на Creatium Lab';
    $human = $english ? 'If you prefer to talk to a person, just write that and someone from the team will take over.' : 'Ако предпочитате да говорите с човек, просто го напишете и колега от екипа ще продължи.';
@endphp
@foreach($paragraphs as $paragraph)
{!! $paragraph !!}

@endforeach
{!! $who !!}
@if($phone){!! $phone !!} · @endif{!! url('/') !!}

{!! $human !!}

--
{!! $english ? 'Unsubscribe at' : 'Можете да се отпишете на' !!} {!! $unsubscribeUrl !!}
{!! $legal['company'] !!}@if($legal['eik']), {!! $english ? 'company ID (EIK)' : 'ЕИК' !!} {!! $legal['eik'] !!}@endif
