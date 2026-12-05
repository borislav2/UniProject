@extends('admin.layout')

@section('title', 'Съобщения')

@section('content')
@include('admin.outreach._tabs')

<section class="mb-6 rounded-lg bg-white p-5 shadow">
    <h2 class="text-lg font-bold text-gray-900">Кратки съобщения за Viber, WhatsApp и SMS</h2>
    <p class="mt-2 text-sm text-gray-700">В „Следващо обаждане“, на всяко запитване и в реда на обаждане има бутони за тези текстове. Бутонът само отваря приложението с попълнения текст: <strong>изпращането е ваше</strong>, нищо не тръгва само.</p>
    <p class="mt-2 text-sm text-gray-700">Заместители: <code>{name}</code> името на човека (без име изчезва заедно със запетаята), <code>{business}</code> бизнесът, <code>{link}</code> връзката към сайта, безплатната проверка или сайта за бранша, <code>{sender}</code> първото ви име.</p>
    <p class="mt-2 text-sm text-gray-700">Правило на собствениците: без тирета и без двоеточия (освен във връзки и часове). Консултацията не се нарича безплатна, безплатна е само проверката на сайта.</p>
</section>

<form action="{{ route('admin.messages.templates.update') }}" method="POST" class="space-y-6">
    @csrf @method('PUT')
    @foreach($languages as $lang => $title)
        <section class="rounded-lg bg-white p-5 shadow">
            <h3 class="font-bold text-gray-900">{{ $title }}</h3>
            @if($lang === 'en')<p class="mt-1 text-xs text-gray-500">За бизнеси с английско писмо и телефон от Великобритания, Ирландия или Нидерландия. Сайтовете за бранш са само на български, затова там няма такъв шаблон.</p>@endif
            <div class="mt-3 space-y-4">
                @foreach($texts[$lang] as $key => $text)
                    @php
                        $field = "texts.$lang.$key";
                        $value = old("texts.$lang.$key", $text);
                        $isDefault = $text === \App\Support\Outreach\MessageTemplates::default($lang, $key);
                    @endphp
                    <div>
                        <label for="t-{{ $lang }}-{{ $key }}" class="block text-sm font-semibold text-gray-800">{{ \App\Support\Outreach\MessageTemplates::KEYS[$key][0] }} @if(! $isDefault)<span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800">променен</span>@endif</label>
                        <textarea id="t-{{ $lang }}-{{ $key }}" name="texts[{{ $lang }}][{{ $key }}]" rows="3" maxlength="500" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ $value }}</textarea>
                        @error($field)<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                        @unless($isDefault)
                            <button type="submit" name="reset" value="{{ $lang }}.{{ $key }}" formnovalidate class="mt-1 text-xs text-gray-600 underline hover:text-gray-900">Върни стандартния текст</button>
                        @endunless
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
    <button class="adm-btn">Запази шаблоните</button>
</form>
@endsection
