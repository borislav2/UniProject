@if($event === 'accepted')
Клиентът прие офертата онлайн. Приемането не е плащане, обадете му се днес.
@else
Клиентът има въпрос по офертата.
@endif

Оферта {{ $offer->label() }}
Клиент {{ $offer->client_name }}
@if($offer->project?->client_phone)
Телефон {{ $offer->project->client_phone }}
@endif
@if($offer->project?->client_email)
Имейл {{ $offer->project->client_email }}
@endif
@if($message)

Въпросът
{{ $message }}
@endif

Запитването е тук
{{ $adminUrl }}
