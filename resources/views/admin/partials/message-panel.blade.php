@include('admin.partials.message-rows', ['messages' => $messages])
<p class="adm-msg-text px-3 py-2">Приложението се отваря с готовия текст, а изпращането е ваше. <a href="{{ route('admin.messages.templates') }}" class="underline">Промени шаблоните</a></p>
