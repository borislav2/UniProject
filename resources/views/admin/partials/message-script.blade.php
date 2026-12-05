{{-- Един малък скрипт за страницата: зарежда панела на ред от списъка при отваряне и записва бележка при клик на бутон за съобщение. --}}
@once
    @push('scripts')
    <script>
    (function () {
        var token = @json(csrf_token()), logUrl = @json(route('admin.messages.log'));
        document.addEventListener('toggle', function (e) {
            var d = e.target;
            if (!d.matches || !d.matches('[data-msg-lazy]') || !d.open || d.dataset.loaded) { return; }
            d.dataset.loaded = '1';
            fetch(d.dataset.msgLazy, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
                .then(function (html) { d.querySelector('[data-msg-body]').innerHTML = html; })
                .catch(function () { d.dataset.loaded = ''; d.querySelector('[data-msg-body]').textContent = 'Не се зареди. Затворете и отворете пак.'; });
        }, true);
        document.addEventListener('click', function (e) {
            var a = e.target.closest ? e.target.closest('[data-msg-channel]') : null;
            var row = a ? a.closest('[data-msg-template]') : null;
            if (!row) { return; }
            var body = new URLSearchParams({ type: row.dataset.msgType, id: row.dataset.msgId, template: row.dataset.msgTemplate, channel: a.dataset.msgChannel });
            fetch(logUrl, { method: 'POST', keepalive: true, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body: body });
        });
    })();
    </script>
    @endpush
@endonce
