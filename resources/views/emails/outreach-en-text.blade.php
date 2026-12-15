@php($contact = config('creatium.contact'))
@php($legal = config('creatium.legal'))
@php($sender = $data['sender'])
@php($teamSignature = str_contains($sender, 'Creatium'))
Hello{!! filled($data['first_name'] ?? null) ? ' ' . $data['first_name'] : '' !!},

@if(($issueCount ?? 0) > 0)
@include('emails._outreach-check', ['english' => true, 'plainText' => true])
@else
{!! $teamSignature ? 'We are Creatium Lab, a small digital agency.' : 'My name is ' . $sender . ' and I am with Creatium Lab, a small digital agency.' !!} We build and look after websites for small businesses, and we help them get found on Google, on Google Maps and in AI assistants.

@foreach(array_merge($parts['intro'], $parts['outro']) as $paragraph)
{!! $paragraph !!}

@endforeach
If you would like a technical report for your own site, our free website check emails one in about a minute. You can try it at
{!! $plain['check'] !!}

You can read about our services and how we work at {!! $plain['site'] !!}

{!! ($teamSignature ? 'If you like, we can tell you what we would do for ' . $prospect->displayName() . '.' : 'If you like, I can tell you what I would do for ' . $prospect->displayName() . '.') !!} Pick a time for a short call ({{ $links['minutes'] }} minutes) or simply reply to this email. The available times are at
{!! $plain['booking'] !!}
@endif

Kind regards,
{!! $sender !!}
@unless($teamSignature)Creatium Lab
@endunless
@if(! empty($contact['phones'][0])){!! $contact['phones'][0] !!} · @endif{!! url('/') !!}

--
We are writing because {!! $prospect->email !!} is published as a contact for {!! $prospect->displayName() !!}. We found the business on Google Maps and on its public website, and we think a short note about its website may be useful to you, which is our legitimate interest as a business writing to another business.
If you would rather not hear from us, you can unsubscribe at {!! $unsubscribeUrl !!} and we will not write again. You can read how we handle data in our privacy policy at {!! route('en.privacy') !!}
{!! $legal['company'] !!}@if($legal['eik']), company ID (EIK) {!! $legal['eik'] !!}@endif @if($legal['address'])· {!! $legal['address'] !!}@endif
