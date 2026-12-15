@extends('admin.layouts.app', ['title' => 'Add Cost Lines'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $num = fn ($x, $d = 4) => rtrim(rtrim(number_format((float) $x, $d, '.', ''), '0'), '.');
        $count = max($rows, count((array) old('rows', [])) ? max(array_keys((array) old('rows', []))) + 1 : 0);
        $bad = fn ($f) => $errors->has($f) ? ' is-invalid' : '';
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-calculator"></i></span>
                    <div><h5 class="erp-title">@lang('Add Cost Lines') · {{ $sheet->code }}</h5>
                        <div class="erp-sub">@lang('Several lines at once. Rows left empty are skipped; nothing is saved unless every filled row is right.')
                            · @lang('already on the sheet') {{ $saved->count() }} ({{ $num($saved->sum('amount')) }})</div></div>
                </div>
                <a href="{{ route('admin.costsheet.show', $sheet->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> @lang('Back to cost sheet')</a>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2">@foreach (collect($errors->all())->unique()->take(6) as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <form method="POST" action="{{ route('admin.costsheet.savelines', $sheet->id) }}">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-sm align-middle" id="costRows">
                            <thead class="table-light"><tr>
                                <th style="width:40px">#</th><th>@lang('Cost Head') <span class="text-danger">*</span></th><th>@lang('Product')</th>
                                <th style="width:140px">@lang('Consumption') <span class="text-danger">*</span></th><th style="width:140px">@lang('Unit Price') <span class="text-danger">*</span></th>
                                <th style="width:140px" class="text-end">@lang('Amount')</th>
                            </tr></thead>
                            <tbody>
                            @for ($i = 0; $i < $count; $i++)
                                @php $f = fn ($k) => "rows.$i.$k"; $o = fn ($k) => old("rows.$i.$k"); @endphp
                                <tr>
                                    <td class="text-muted">{{ $i + 1 }}</td>
                                    <td><select name="rows[{{ $i }}][cost_head_id]" class="form-select form-select-sm{{ $bad($f('cost_head_id')) }}">
                                        <option value="">@lang('Select one')</option>
                                        @foreach ($heads as $h)<option value="{{ $h->id }}" @selected((string) $o('cost_head_id') === (string) $h->id)>{{ collect([$h->code, $h->name])->filter()->implode(' - ') }}</option>@endforeach
                                    </select></td>
                                    <td><select name="rows[{{ $i }}][product_id]" class="form-select form-select-sm{{ $bad($f('product_id')) }}">
                                        <option value="">—</option>
                                        @foreach ($products as $p)<option value="{{ $p->id }}" @selected((string) $o('product_id') === (string) $p->id)>{{ collect([$p->code, $p->name])->filter()->implode(' - ') }}</option>@endforeach
                                    </select></td>
                                    <td><input type="number" min="0" step="any" name="rows[{{ $i }}][consumption]" value="{{ $o('consumption') }}" class="form-control form-control-sm text-end js-c{{ $bad($f('consumption')) }}"></td>
                                    <td><input type="number" min="0" step="any" name="rows[{{ $i }}][unit_price]" value="{{ $o('unit_price') }}" class="form-control form-control-sm text-end js-p{{ $bad($f('unit_price')) }}"></td>
                                    <td class="text-end js-a">—</td>
                                </tr>
                            @endfor
                            </tbody>
                            <tfoot><tr class="fw-semibold"><td colspan="5" class="text-end">@lang('Total of these rows')</td><td class="text-end" id="costTotal">0</td></tr></tfoot>
                        </table>
                    </div>
                    <div class="form-text mb-2">@lang('Amount = consumption × unit price, worked out again when saved.')</div>
                    <button class="btn btn-primary"><i class="bi bi-check2"></i> @lang('Save Lines')</button>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('script')
<script>
(function () {
    const t = document.getElementById('costRows');
    const fmt = n => (Math.round(n * 10000) / 10000).toLocaleString(undefined, {maximumFractionDigits: 4});
    function sum() {
        let total = 0;
        t.querySelectorAll('tbody tr').forEach(r => {
            const c = parseFloat(r.querySelector('.js-c').value), p = parseFloat(r.querySelector('.js-p').value);
            const a = (isNaN(c) || isNaN(p)) ? null : c * p;
            r.querySelector('.js-a').textContent = a === null ? '—' : fmt(a);
            total += a || 0;
        });
        document.getElementById('costTotal').textContent = fmt(total);
    }
    t.addEventListener('input', sum); sum();
})();
</script>
@endpush
