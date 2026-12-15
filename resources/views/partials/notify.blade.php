<link rel="stylesheet" href="{{ assetv('assets/global/css/iziToast.min.css') }}">
<script src="{{ assetv('assets/global/js/iziToast.min.js') }}"></script>
@if(session()->has('notify'))
    @foreach(session('notify') as $msg)
        <script>
            "use strict";
            iziToast.{{ $msg[0] }}({message:"{{ __($msg[1]) }}", position: "topRight"});
        </script>
    @endforeach
@endif

@if (isset($errors) && $errors->any())
    @php
        // keyed by field, before $errors is turned into a plain list below
        $fieldErrors = collect($errors->getMessages())->map(fn ($m) => $m[0])->all();
        $collection = collect($errors->all());
        $errors = $collection->unique();
    @endphp

    {{-- The public website marks the fields and shows one line over the form instead. --}}
    @unless ($noErrorToasts ?? false)
    <script>
        "use strict";
        @foreach ($errors as $error)
        iziToast.error({
            message: '{{ __($error) }}',
            position: "topRight"
        });
        @endforeach
    </script>
    @endunless

    {{-- Older forms only showed the toast above. Mark each failed field on the form too, with its
         message under it, unless the form already does that itself (x-form-field). --}}
    <script>
        "use strict";
        document.addEventListener('DOMContentLoaded', function () {
            const bag = @json($fieldErrors);
            let first = null;
            Object.keys(bag).forEach(function (key) {
                const parts = key.split('.');
                const name = parts[0] + parts.slice(1).map(p => '[' + p + ']').join('');
                const q = n => document.querySelector('form [name="' + CSS.escape(n) + '"]');
                let el = q(name) || q(name + '[]');
                if (!el && parts.length > 2 && /^\d+$/.test(parts[1])) {
                    el = document.querySelectorAll('form [name="' + CSS.escape(parts[0] + '[][' + parts.slice(2).join('][') + ']') + '"]')[+parts[1]] || null;
                }
                if (!el || el.type === 'hidden' || el.classList.contains('is-invalid')) return;
                el.classList.add('is-invalid');
                let after = el.closest('.input-group') || el;
                if (el.classList.contains('select2-hidden-accessible') && el.nextElementSibling) after = el.nextElementSibling;
                const box = document.createElement('div');
                box.className = 'invalid-feedback d-block';
                box.textContent = bag[key];
                after.insertAdjacentElement('afterend', box);
                const clear = function () { el.classList.remove('is-invalid'); box.remove(); };
                el.addEventListener('input', clear, {once: true});
                el.addEventListener('change', clear, {once: true});
                first = first || el;
            });
            if (first && first.scrollIntoView) first.scrollIntoView({block: 'center'});
        });
    </script>

@endif
<script>
    "use strict";
    function notify(status,message) {
        if (typeof message == 'string') {
            iziToast[status]({
                message: message,
                position: "topRight"
            });
        } else {
            $.each(message, function(i, val) {
                iziToast[status]({
                    message: val,
                    position: "topRight"
                });
            });
        }
    }
</script>

