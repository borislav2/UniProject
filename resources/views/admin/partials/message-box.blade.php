{{--
    Рамка „Съобщения“ с бутони за Viber, WhatsApp и SMS ($messages, по желание $lazy = адрес за зареждане на реда в списък).
    Без мобилен номер няма какво да се покаже.
--}}
@if(! empty($messages['templates']) || ! empty($lazy))
    <details class="adm-msg" @if(! empty($messages['templates']) && ! empty($open)) open @endif @if(! empty($lazy)) data-msg-lazy="{{ $lazy }}" @endif>
        <summary>Съобщение във Viber, WhatsApp или SMS</summary>
        <div data-msg-body>
            @if(! empty($lazy))
                <p class="adm-msg-text px-3 py-2">Зареждане…</p>
            @else
                @include('admin.partials.message-rows', ['messages' => $messages])
                <p class="adm-msg-text px-3 py-2">Приложението се отваря с готовия текст, а изпращането е ваше. <a href="{{ route('admin.messages.templates') }}" class="underline">Промени шаблоните</a></p>
            @endif
        </div>
    </details>
    @include('admin.partials.message-script')
@endif
