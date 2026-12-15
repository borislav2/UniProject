@php($contact = config('creatium.contact'))
@php($legal = config('creatium.legal'))
@php($sender = $data['sender'])
@php($teamSignature = str_contains($sender, 'Creatium'))
Здравейте{!! filled($data['first_name'] ?? null) ? ', ' . $data['first_name'] : '' !!},

@if(($issueCount ?? 0) > 0)
@include('emails._outreach-check', ['english' => false, 'plainText' => true])
@else
{!! $teamSignature ? 'Пишем ви от Creatium Lab.' : 'Казвам се ' . $sender . ' и съм от Creatium Lab.' !!} Изработваме и поддържаме сайтове за малки и средни бизнеси в България и се грижим да бъдат намирани в Google, в Google Maps и в AI асистентите.

@foreach(array_merge($parts['intro'], $parts['outro']) as $paragraph)
{!! $paragraph !!}

@endforeach
Ако искате да видите техническия доклад за сайта си, безплатната ни проверка го изпраща на имейла ви за около минута. Пробвайте я на
{!! $plain['check'] !!}

Повече за услугите ни, начина ни на работа и цените ще намерите на {!! $plain['site'] !!}

{!! 'Ако желаете, ще ви кажа какво конкретно бих направил за ' . $prospect->displayName() . '.' !!} Изберете удобен час за разговор ({{ $links['minutes'] }} минути) или просто отговорете на този имейл. Часовете са на
{!! $plain['booking'] !!}
@endif

С уважение,
{!! $sender !!}
@unless($teamSignature)Creatium Lab
@endunless
@if(! empty($contact['phones'][0])){!! $contact['phones'][0] !!} · @endif{!! url('/') !!}

--
Пишем ви, защото адресът {!! $prospect->email !!} е публикуван като контакт на {!! $prospect->displayName() !!}.
Ако не искате да получавате писма от нас, можете да се отпишете на {!! $unsubscribeUrl !!}
{!! $legal['company'] !!}@if($legal['eik']), ЕИК {!! $legal['eik'] !!}@endif @if($legal['address'])· {!! $legal['address'] !!}@endif
