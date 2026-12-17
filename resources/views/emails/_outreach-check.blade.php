{{-- The short letter when the check found real problems (errors and warnings, never notices): who we are and the personal opening ($checkLead),
     the count, ONE concrete observation from the draft ($checkHighlight, first letter only) and the button to the personal report or the free check.
     The rest of the findings stay in the report. --}}
@php
    $lead = array_values(array_filter((array) ($checkLead ?? [])));
    $highlight = $checkHighlight ?? null;
    $one = $issueCount === 1;
    // The person who signs speaks in the first person singular; the team signature speaks as „we“.
    $we = ! isset($data['sender']) || str_contains((string) $data['sender'], 'Creatium');
    if ($english) {
        $found = $we ? 'We found' : 'I found';
        $message = $one ? $found . ' one issue on your website.' : $found . ' ' . $issueCount . ' issues on your website.';
        if ($highlight && ! $one) {
            $message .= ' Here is one of them.';
        }
    } else {
        $found = $we ? 'Открихме' : 'Открих';
        $message = $one ? $found . ' един проблем на сайта ви.' : $found . ' ' . $issueCount . ' проблема на сайта ви.';
        if ($highlight && ! $one) {
            $message .= ' Ето един от тях.';
        }
    }
    $invite = $english
        ? 'To see the details, run a free website check. We’ll email you the report.'
        : 'Ако искате да видите подробностите, направете безплатна проверка на нашия сайт. Ще получите доклада по имейл.';
    $label = $english ? 'Check your website for free' : 'Проверете сайта си безплатно';
    $reportUrl = $reportUrl ?? null;
    if ($reportUrl) {
        $invite = $english
            ? 'See the rest in your personal website report.'
            : 'Останалото ще видите в персонализирания доклад за сайта ви.';
        $label = $english ? 'View your website report' : 'Вижте доклада за сайта си';
    }
@endphp
@if($plainText)
@foreach($lead as $line)
{!! $line !!}

@endforeach
{!! $message !!}

@if($highlight)
{!! $highlight['title'] !!}.@if($highlight['detail'] !== '') {!! $highlight['detail'] !!}@endif


@endif
{!! $invite !!}
{!! $reportUrl ?? $plain['check'] !!}

@else
@foreach($lead as $line)
<p style="margin:0 0 14px;">{{ $line }}</p>
@endforeach
<p style="margin:0 0 14px;">{{ $message }}</p>
@if($highlight)
<p style="margin:0 0 14px;padding:12px 16px;background:#FFFFFF;border:1px solid #D9DBDE;"><strong>{{ $highlight['title'] }}.</strong>@if($highlight['detail'] !== '') {{ $highlight['detail'] }}@endif</p>
@endif
<p style="margin:0 0 18px;">{{ $invite }}</p>
<p style="margin:0 0 24px;"><a href="{{ $reportUrl ?? $links['check'] }}" style="display:inline-block;background:#0C0E12;padding:12px 22px;color:#FFFFFF;font-weight:bold;text-decoration:none;">{{ $label }}</a></p>
</td></tr>
@endif
