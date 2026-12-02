@php $project = $project ?? null; @endphp
<div class="mt-6 grid gap-6 md:grid-cols-2">
    @foreach(['screenshot_full' => ['Цяла страница, компютър', 'Висока снимка на цялата начална страница на компютър, ширина около 1440 px.'], 'screenshot_mobile' => ['Цяла страница, телефон', 'Висока снимка на цялата начална страница на телефон, ширина около 390 px (2x е добре).']] as $field => [$label, $hint])
        <div>
            <label for="{{ $field }}" class="block text-sm font-medium text-gray-700 mb-2">{{ $label }}</label>
            @if($project && $project->{$field})
                <div class="mb-2 flex items-center gap-4">
                    <img src="{{ asset($project->{$field}) }}" alt="" class="h-20 w-16 rounded border object-cover object-top">
                    <label class="flex items-center text-sm text-gray-600"><input type="checkbox" name="remove_{{ $field }}" value="1" class="mr-2">Махни снимката</label>
                </div>
            @endif
            <input type="file" name="{{ $field }}" id="{{ $field }}" accept="image/jpeg,image/png,image/webp" class="w-full text-sm">
            <p class="text-xs text-gray-500 mt-1">Цялата страница, висока снимка. Показва се в рамката и се превърта. {{ $hint }} Не е задължителна (jpg, png или webp, до 5 MB).</p>
            @error($field)
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>
    @endforeach
</div>
