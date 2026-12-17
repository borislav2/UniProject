@php
    $message = $english
        ? 'We found ' . $issueCount . ($issueCount === 1 ? ' issue' : ' issues') . ' on your website.'
        : 'Открихме ' . $issueCount . ($issueCount === 1 ? ' проблем' : ' проблема') . ' на сайта ви.';
    $invite = $english
        ? 'To see the details, run a free website check. We’ll email you the report.'
        : 'Ако искате да видите подробностите, направете безплатна проверка на нашия сайт. Ще получите доклада по имейл.';
    $label = $english ? 'Check your website for free' : 'Проверете сайта си безплатно';
    $reportUrl = $reportUrl ?? null;
    if ($reportUrl) {
        $invite = $english
            ? 'See the details in your personal website report.'
            : 'Вижте подробностите в персонализирания доклад за сайта ви.';
        $label = $english ? 'View your website report' : 'Вижте доклада за сайта си';
    }
@endphp
@if($plainText)
{!! $message !!}

{!! $invite !!}
{!! $reportUrl ?? $plain['check'] !!}

@else
<p style="margin:0 0 14px;">{{ $message }}</p>
<p style="margin:0 0 18px;">{{ $invite }}</p>
<p style="margin:0 0 24px;"><a href="{{ $reportUrl ?? $links['check'] }}" style="display:inline-block;background:#0C0E12;padding:12px 22px;color:#FFFFFF;font-weight:bold;text-decoration:none;">{{ $label }}</a></p>
</td></tr>
@endif
