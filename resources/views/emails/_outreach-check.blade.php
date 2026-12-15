@php
    $message = $english
        ? 'We found ' . $issueCount . ($issueCount === 1 ? ' issue' : ' issues') . ' on your website.'
        : 'Открихме ' . $issueCount . ($issueCount === 1 ? ' проблем' : ' проблема') . ' на сайта ви.';
    $invite = $english
        ? 'To see the details, run a free website check. We’ll email you the report.'
        : 'Ако искате да видите подробностите, направете безплатна проверка на нашия сайт. Ще получите доклада по имейл.';
    $label = $english ? 'Check your website for free' : 'Проверете сайта си безплатно';
@endphp
@if($plainText)
{!! $message !!}

{!! $invite !!}
{!! $plain['check'] !!}

@else
<p style="margin:0 0 14px;">{{ $message }}</p>
<p style="margin:0 0 18px;">{{ $invite }}</p>
<p style="margin:0 0 24px;"><a href="{{ $links['check'] }}" style="display:inline-block;background:#0C0E12;padding:12px 22px;color:#FFFFFF;font-weight:bold;text-decoration:none;">{{ $label }}</a></p>
</td></tr>
@endif
