{{-- CollectionPage with an ItemList of the posts on the page, for a blog category that is a topic hub. '@' . 'context': Blade иначе чете @context като директива. --}}
@php
    $hubItems = [];
    foreach ($posts as $i => $listed) {
        $hubItems[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $listed->url(), 'name' => $listed->tr('title')];
    }
@endphp
<script type="application/ld+json">{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $category->trOrBg('name'),
    'description' => $hub['intro'][0] ?? '',
    'url' => url()->current(),
    'inLanguage' => app()->getLocale(),
    'publisher' => ['@id' => \App\Support\Schema::organizationId()],
    'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $hubItems],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
