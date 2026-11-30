{{-- Optional $placeholders: ['meta_title' => ..., 'meta_description' => ...] (the default text shown when the field is empty). SEO fields for one language. $name(field) gives the input name, $values the current values, $l the language. --}}
@php
    $ek = fn ($f) => str_replace(['[', ']'], ['.', ''], $name($f));
    $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500';
@endphp
<div>
    <label for="meta_title_{{ $l }}{{ $prefix }}" class="block text-sm font-semibold text-gray-700 mb-1">Заглавие в Google (Meta Title)</label>
    <div class="sx-len-wrap"><span id="meta_title_count_{{ $l }}{{ $prefix }}" class="sx-len"></span></div>
    <input id="meta_title_{{ $l }}{{ $prefix }}" name="{{ $name('meta_title') }}" value="{{ $values['meta_title'] ?? '' }}" maxlength="120" data-counter="meta_title_count_{{ $l }}{{ $prefix }}" data-limit="60" data-min="30" class="{{ $input }}" placeholder="{{ ($placeholders ?? [])['meta_title'] ?? 'Празно = заглавието на страницата + „| Creatium Lab“' }}">
    <p class="text-xs text-gray-500 mt-1">Заглавието в Google. Пълното заглавие, 30 до 60 знака и до 561 px. Кирилицата е широка, затова гледайте пикселите в брояча.</p>
    @error($ek('meta_title'))<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
<div>
    <label for="meta_description_{{ $l }}{{ $prefix }}" class="block text-sm font-semibold text-gray-700 mb-1">Описание в Google (Meta Description)</label>
    <div class="sx-len-wrap"><span id="meta_description_count_{{ $l }}{{ $prefix }}" class="sx-len"></span></div>
    <textarea id="meta_description_{{ $l }}{{ $prefix }}" name="{{ $name('meta_description') }}" rows="2" maxlength="300" data-counter="meta_description_count_{{ $l }}{{ $prefix }}" data-limit="155" data-min="70" class="{{ $input }}" placeholder="{{ ($placeholders ?? [])['meta_description'] ?? 'Празно = описанието по подразбиране' }}">{{ $values['meta_description'] ?? '' }}</textarea>
    <p class="text-xs text-gray-500 mt-1">Текстът под заглавието в Google, 70 до 155 знака и до 985 px (целете 120 до 150 знака на кирилица).</p>
    @error($ek('meta_description'))<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
@php $extraOpen = $errors->has($ek('canonical_url')) || $errors->has($ek('og_title')) || $errors->has($ek('og_description')); @endphp
@if($collapseExtra ?? false)
<details class="sx-sub" @if($extraOpen) open @endif>
    <summary>Допълнителни настройки за споделяне</summary>
    <div class="mt-3 space-y-4">
@endif
<div>
    <label for="canonical_url_{{ $l }}{{ $prefix }}" class="block text-sm font-semibold text-gray-700 mb-1">Каноничен адрес (Canonical)</label>
    <input id="canonical_url_{{ $l }}{{ $prefix }}" name="{{ $name('canonical_url') }}" value="{{ $values['canonical_url'] ?? '' }}" type="url" class="{{ $input }}" placeholder="Празно = адресът на самата страница (препоръчително)">
    @error($ek('canonical_url'))<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
<div>
    <label for="og_title_{{ $l }}{{ $prefix }}" class="block text-sm font-semibold text-gray-700 mb-1">Заглавие при споделяне (Open Graph)</label>
    <input id="og_title_{{ $l }}{{ $prefix }}" name="{{ $name('og_title') }}" value="{{ $values['og_title'] ?? '' }}" maxlength="200" class="{{ $input }}" placeholder="Празно = заглавието в Google">
    @error($ek('og_title'))<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
<div>
    <label for="og_description_{{ $l }}{{ $prefix }}" class="block text-sm font-semibold text-gray-700 mb-1">Описание при споделяне (Open Graph)</label>
    <textarea id="og_description_{{ $l }}{{ $prefix }}" name="{{ $name('og_description') }}" rows="2" maxlength="300" class="{{ $input }}" placeholder="Празно = описанието в Google">{{ $values['og_description'] ?? '' }}</textarea>
    @error($ek('og_description'))<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
@if($collapseExtra ?? false)
    </div>
</details>
@endif
