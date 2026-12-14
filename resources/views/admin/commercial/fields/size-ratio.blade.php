{{--
    "Size Ratio" on a carton: sizes and pieces per carton, written "S:2, M:4, L:4, XL:2".
    Stored as JSON; the request checks it reads and adds up to the pieces per carton.
--}}
@php
    $ratioValue = old('size_ratio', $item ? \App\Support\Export::ratioLabel($item->size_ratio) : request()->query('size_ratio'));
@endphp
<x-form-field label="Size Ratio" name="size_ratio" width="col-12 col-md-4"
              hint="Size:pieces, for example S:2, M:4, L:4, XL:2. Leave empty for a solid-size carton.">
    <input type="text" id="size_ratio" name="size_ratio" value="{{ $ratioValue }}" maxlength="191" class="form-control {{ $invalid('size_ratio') }}" placeholder="S:2, M:4, L:4, XL:2">
</x-form-field>
@push('script')
    <script>
        (function () {
            const ratio = document.getElementById('size_ratio');
            const pcs = document.getElementById('pcs_per_carton');
            ratio?.addEventListener('change', function () {
                let sum = 0, ok = true;
                ratio.value.split(',').filter(p => p.trim() !== '').forEach(function (part) {
                    const m = part.match(/^\s*[^:]+:\s*(\d+)\s*$/);
                    if (m) sum += Number(m[1]); else ok = false;
                });
                if (ok && sum > 0 && pcs) pcs.value = sum;
            });
        })();
    </script>
@endpush
