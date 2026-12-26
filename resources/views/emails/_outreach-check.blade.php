{{-- The short letter when the check found real problems (errors and warnings, never notices): who we are and the personal opening ($checkLead),
     the count, ONE concrete observation from the draft with how to fix it ($checkHighlight, $checkFix, first letter only), the button to the personal
     report or the free check, and an honest way out: pass it on to whoever looks after the site, or just reply. The rest of the findings stay in the report. --}}
@php
    $lead = array_values(array_filter((array) ($checkLead ?? [])));
    $highlight = $checkHighlight ?? null;
    $fix = $highlight ? ($checkFix ?? null) : null;
    $last = $checkLast ?? false;
    $one = $issueCount === 1;
    // The person who signs speaks in the first person singular; the team signature speaks as „we“.
    $we = ! isset($data['sender']) || str_contains((string) $data['sender'], 'Creatium');
    $reportUrl = $reportUrl ?? null;
    if ($english) {
        $found = $we ? 'We found' : 'I found';
        $message = $one ? $found . ' one issue on your website.' : $found . ' ' . $issueCount . ' issues on your website.';
        if ($highlight && ! $one) {
            $message .= ' Here is one of them.';
        }
        $fixLabel = 'How to fix it';
        $invite = $reportUrl
            ? ($one ? 'You can see the whole check in your personal website report. It opens right away and needs no sign up.' : 'The rest is in your personal website report, sorted by importance. It opens right away and needs no sign up.')
            : 'To see everything, run the free check. Your website and email are already filled in and the report comes to your inbox.';
        $label = $reportUrl ? 'View your website report' : 'Check your website for free';
        $pass = 'If someone already looks after your website, forward this email to them and it will help them too.';
        $reply = $last
            ? ($we ? 'If this is not a priority now, no problem. This is our last email about it.' : 'If this is not a priority now, no problem. This is my last email about it.')
            : ($we ? 'If you have a question, just reply. We will tell you where to start, even if we never work together.' : 'If you have a question, just reply. I will tell you where to start, even if we never work together.');
    } else {
        $found = $we ? 'Открихме' : 'Открих';
        $message = $one ? $found . ' един проблем на сайта ви.' : $found . ' ' . $issueCount . ' проблема на сайта ви.';
        if ($highlight && ! $one) {
            $message .= ' Ето един от тях.';
        }
        $fixLabel = 'Как се оправя';
        $invite = $reportUrl
            ? ($one ? 'Цялата проверка е в личния доклад за сайта ви. Отваря се веднага, без регистрация.' : 'Останалото е подредено по важност в личния доклад за сайта ви. Отваря се веднага, без регистрация.')
            : 'За да видите всичко, пуснете безплатната проверка. Сайтът и имейлът ви вече са попълнени, а докладът идва във входящата ви поща.';
        $label = $reportUrl ? 'Вижте доклада за сайта си' : 'Проверете сайта си безплатно';
        $pass = 'Ако някой вече се грижи за сайта ви, препратете му това писмо. Ще свърши работа и на него.';
        $reply = $last
            ? ($we ? 'Ако темата не е важна за вас сега, няма проблем. Това е последното ни писмо по нея.' : 'Ако темата не е важна за вас сега, няма проблем. Това е последното ми писмо по нея.')
            : ($we ? 'Ако имате въпрос, просто отговорете. Ще ви кажем откъде да започнете, дори да не работим заедно.' : 'Ако имате въпрос, просто отговорете. Ще ви кажа откъде да започнете, дори да не работим заедно.');
        // Българска агенция: колегиално писмо, нищо не предлагаме (LetterVariants::peerLetter).
        if (! $last && isset($prospect) && $prospect->isPartner()) {
            $pass = config('outreach_letters.peer.pass');
            $reply = config('outreach_letters.peer.reply');
        }
    }
@endphp
@if($plainText)
@foreach($lead as $line)
{!! $line !!}

@endforeach
{!! $message !!}

@if($highlight)
{!! $highlight['title'] !!}.@if($highlight['detail'] !== '') {!! $highlight['detail'] !!}@endif


@if($fix)
{!! $fixLabel !!}
{!! $fix !!}

@endif
@endif
{!! $invite !!}
{!! $reportUrl ?? $links['check'] !!}

@unless($last)
{!! $pass !!}

@endunless
{!! $reply !!}

@else
@foreach($lead as $line)
<p style="margin:0 0 14px;">{{ $line }}</p>
@endforeach
<p style="margin:0 0 14px;">{{ $message }}</p>
@if($highlight)
<div style="margin:0 0 18px;padding:14px 18px;background:#FFFFFF;border:1px solid #D9DBDE;border-left:3px solid #C4300F;">
<p style="margin:0;"><strong>{{ $highlight['title'] }}.</strong>@if($highlight['detail'] !== '') {{ $highlight['detail'] }}@endif</p>
@if($fix)<p style="margin:10px 0 0;"><strong>{{ $fixLabel }}.</strong> {{ $fix }}</p>@endif

</div>
@endif
<p style="margin:0 0 18px;">{{ $invite }}</p>
<p style="margin:0 0 22px;"><a href="{{ $reportUrl ?? $links['check'] }}" style="display:inline-block;background:#0C0E12;padding:12px 22px;color:#FFFFFF;font-weight:bold;text-decoration:none;">{{ $label }}</a></p>
@unless($last)<p style="margin:0 0 14px;">{{ $pass }}</p>@endunless

<p style="margin:0 0 24px;">{{ $reply }}</p>
</td></tr>
@endif
