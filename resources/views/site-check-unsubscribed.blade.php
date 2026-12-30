{{-- Потвърждение след отписване от писмата след безплатната проверка (общо за двата дизайна, винаги в стила на Г). --}}
@php
    $english = $project->locale === 'en';
    echo view('errors._g-standalone', [
        'code' => '', 'en' => $english, 'links' => $done, 'confirm' => $done ? null : ($english ? 'Unsubscribe' : 'Отпишете ме'),
        'heading' => match (true) {
            $done => $english ? 'You are unsubscribed' : 'Отписахте се',
            default => $english ? 'Stop our emails?' : 'Да спрем ли писмата?',
        },
        'text' => match (true) {
            $done => $english
                ? 'The address ' . $project->client_email . ' will not receive any more emails about the website check. Sorry to have bothered you.'
                : 'Адресът ' . $project->client_email . ' няма да получава повече писма за проверката на сайта. Извинете за безпокойството.',
            default => $english
                ? 'Press the button and ' . $project->client_email . ' will not receive any more emails from us.'
                : 'Натиснете бутона и ' . $project->client_email . ' няма да получава повече писма от нас.',
        },
    ])->render();
@endphp
