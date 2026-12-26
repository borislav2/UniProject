@php($contact = config('creatium.contact'))
@php($legal = config('creatium.legal'))
@php($sender = $data['sender'])
@php($teamSignature = str_contains($sender, 'Creatium'))
Здравейте{!! filled($data['first_name'] ?? null) ? ', ' . $data['first_name'] : '' !!},

@if(($issueCount ?? 0) > 0)
@include('emails._outreach-check', ['english' => false, 'plainText' => true])
@else
{!! \App\Support\Outreach\Signer::intro($sender, 'bg') !!} Изработваме и поддържаме сайтове и се грижим да бъдат намирани в Google, в Google Maps и в AI асистентите.

@foreach(array_merge($parts['intro'], $parts['outro']) as $paragraph)
{!! $paragraph !!}

@endforeach
Ако искате да видите техническия доклад за сайта си, безплатната ни проверка го изпраща на имейла ви за около минута. Пробвайте я на
{!! $links['check'] !!}

Повече за услугите ни, начина ни на работа и цените ще намерите на {!! $plain['site'] !!}

{!! 'Ако желаете, ще ви кажа какво конкретно може да се подобри при ' . $prospect->displayName() . '.' !!} Изберете удобен час за разговор ({{ $links['minutes'] }} минути) или просто отговорете на този имейл. Часовете са на
{!! $plain['booking'] !!}
@endif

@include('emails._outreach-signature', ['english' => false, 'plainText' => true])

--
Пишем ви, защото адресът {!! $prospect->email !!} е публикуван като контакт на {!! $prospect->displayName() !!}.
Ако не искате да получавате писма от нас, можете да се отпишете на {!! $unsubscribeUrl !!}
{!! $legal['company'] !!}@if($legal['eik']), ЕИК {!! $legal['eik'] !!}@endif @if($legal['address'])· {!! $legal['address'] !!}@endif
