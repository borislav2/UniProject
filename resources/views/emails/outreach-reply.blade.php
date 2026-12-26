{{-- Отговор на Крео в разговор след наше писмо (Mail\OutreachReplyMail). Прост вид като лично писмо, без бутони и картинки. --}}
@php
    $contact = config('creatium.contact');
    $legal = config('creatium.legal');
    $phone = $contact['phones'][0] ?? null;
    $who = $english ? 'Kreo, the digital assistant of Creatium Lab' : 'Крео, дигиталният асистент на Creatium Lab';
    $human = $english ? 'If you prefer to talk to a person, just write that and someone from the team will take over.' : 'Ако предпочитате да говорите с човек, просто го напишете и колега от екипа ще продължи.';
@endphp
<!doctype html>
<html lang="{{ $english ? 'en' : 'bg' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:20px;background:#FFFFFF;font-family:Segoe UI,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.65;color:#0C0E12;">
<div style="max-width:600px;">
@foreach($paragraphs as $paragraph)
<p style="margin:0 0 14px;">{!! preg_replace('#https?://[^\s<>&]+[^\s<>&.,!?)]#u', '<a href="$0" style="color:#C4300F;">$0</a>', e($paragraph)) !!}</p>
@endforeach
<p style="margin:22px 0 0;"><strong>{{ $who }}</strong><br>
@if($phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" style="color:#C4300F;text-decoration:none;">{{ $phone }}</a> · @endif<a href="{{ url('/') }}" style="color:#C4300F;text-decoration:none;">{{ parse_url(url('/'), PHP_URL_HOST) }}</a></p>
<p style="margin:14px 0 0;font-size:13px;color:#5A6068;">{{ $human }}</p>
<p style="margin:14px 0 0;font-size:12px;color:#5A6068;"><a href="{{ $unsubscribeUrl }}" style="color:#5A6068;">{{ $english ? 'Unsubscribe' : 'Отпишете се' }}</a> · {{ $legal['company'] }}@if($legal['eik']), {{ $english ? 'company ID (EIK)' : 'ЕИК' }} {{ $legal['eik'] }}@endif</p>
</div>
</body>
</html>
