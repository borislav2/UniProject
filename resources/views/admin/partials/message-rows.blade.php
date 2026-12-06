{{--
    Бутоните за готовите съобщения ($messages от App\Support\Outreach\MessageTemplates::forCall / forProject).
    Приложението само се отваря с попълнения текст, изпращането е на ръка. Кликът записва бележка (data-msg-channel, виж message-script).
--}}
@foreach($messages['templates'] ?? [] as $t)
    <div class="adm-msg-row" data-msg-template="{{ $t['key'] }}" data-msg-type="{{ $messages['type'] }}" data-msg-id="{{ $messages['id'] }}">
        <span class="adm-msg-name">{{ $t['label'] }}</span>
        <p class="adm-msg-text">{{ $t['text'] }}</p>
        <a href="{{ $t['viber'] }}" data-msg-channel="viber" class="text-purple-800" title="Отваря Viber с текста, после избирате контакта">Viber</a>
        @if($t['whatsapp'])<a href="{{ $t['whatsapp'] }}" target="_blank" rel="noopener" data-msg-channel="whatsapp" class="text-emerald-800">WhatsApp</a>@endif
        @if($t['sms'])<a href="{{ $t['sms'] }}" data-msg-channel="sms" class="text-gray-800">SMS</a>@endif
    </div>
@endforeach
