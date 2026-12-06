{{-- Dataset за страницата с числата: само общи данни, без имена на сайтове. Ключът се пише '@' . 'context', защото Blade иначе чете @context като директива. --}}
@php
    $datasetLd = [
        '@' . 'context' => 'https://schema.org', '@type' => 'Dataset',
        'name' => $text['title'] ?? '', 'description' => $text['dataset_description'] ?? '', 'url' => url()->current(),
        'inLanguage' => app()->getLocale(),
        'creator' => ['@id' => \App\Support\Schema::organizationId()],
        'dateModified' => $study['computed_at'],
        'temporalCoverage' => $study['from'] . '/' . $study['to'],
        'measurementTechnique' => app()->getLocale() === 'en' ? 'Automatic website check' : 'Автоматична проверка на сайт',
    ];
@endphp
<script type="application/ld+json">{!! json_encode($datasetLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
