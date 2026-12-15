@extends('admin.layouts.app', ['title' => 'Colour & Size Grid'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $num = fn ($x) => rtrim(rtrim(number_format((float) $x, 3, '.', ''), '0'), '.');
        $keep = ['size_set_id' => $setId, 'add_color' => (array) request('add_color', []), 'add_size' => (array) request('add_size', [])];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-grid-3x3-gap"></i></span>
                    <div><h5 class="erp-title">@lang('Colour & Size Grid') · {{ $order->oid ?: '#' . $order->id }}</h5>
                        <div class="erp-sub">{{ $style->style_no ?? $line->product?->name }} · @lang('Line qty') <b>{{ $num($line->qty) }}</b> · @lang('Buyer Price') {{ $num($line->price) }}</div></div>
                </div>
                <a href="{{ route('admin.ordermerch.show', $order->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> @lang('Back to order')</a>
            </div>
            <div class="card-body">
                {{-- Columns and rows: change the size set or add a colour / size, then fill the boxes. --}}
                <form method="GET" class="row g-2 align-items-end mb-3">
                    <div class="col-md-4">
                        <label class="form-label small mb-1">@lang('Size Set')</label>
                        <select name="size_set_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">@lang('Select one')</option>
                            @foreach ($sets as $id => $name)<option value="{{ $id }}" @selected((int) $setId === (int) $id)>{{ $name }}</option>@endforeach
                        </select>
                    </div>
                    @foreach ($keep['add_color'] as $c)<input type="hidden" name="add_color[]" value="{{ $c }}">@endforeach
                    @foreach ($keep['add_size'] as $c)<input type="hidden" name="add_size[]" value="{{ $c }}">@endforeach
                    <div class="col-md-3">
                        <label class="form-label small mb-1">@lang('Add a colour row')</label>
                        <select name="add_color[]" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">@lang('Select one')</option>
                            @foreach ($allColors as $c)@unless ($colorIds->contains($c->id))<option value="{{ $c->id }}">{{ $c->name }}{{ $c->code ? ' (' . $c->code . ')' : '' }}</option>@endunless @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">@lang('Add a size column')</label>
                        <select name="add_size[]" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">@lang('Select one')</option>
                            @foreach ($allSizes as $s)@unless ($sizeIds->contains($s->id))<option value="{{ $s->id }}">{{ $s->name }}</option>@endunless @endforeach
                        </select>
                    </div>
                </form>

                @if ($colorIds->isEmpty() || $sizeIds->isEmpty())
                    <div class="alert alert-warning mb-0"><i class="bi bi-info-circle"></i>
                        @lang('Choose a size set (or add a size) and at least one colour to see the grid.')</div>
                @else
                    <form method="POST" action="{{ route('admin.ordermerch.savesizegrid', $line->id) }}" id="sizeGrid">
                        @csrf @method('PUT')
                        @if ($errors->any())
                            <div class="alert alert-danger py-2">@foreach (collect($errors->all())->unique()->take(5) as $e)<div>{{ $e }}</div>@endforeach</div>
                        @endif
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle text-center mb-2">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-start">@lang('Colour')</th>
                                        @foreach ($sizeIds as $sid)<th style="min-width:72px">{{ $sizes[$sid]->name }}</th>@endforeach
                                        <th>@lang('Total')</th>
                                        <th style="min-width:100px">@lang('Price')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach ($colorIds as $cid)
                                    <tr data-row>
                                        <th class="text-start fw-semibold">{{ $colors[$cid]->name }}</th>
                                        @foreach ($sizeIds as $sid)
                                            <td class="p-1"><input type="number" min="0" step="any" inputmode="decimal" name="qty[{{ $cid }}][{{ $sid }}]"
                                                value="{{ old("qty.$cid.$sid", isset($cells[$cid][$sid]) ? $num($cells[$cid][$sid]) : '') }}"
                                                class="form-control form-control-sm text-end{{ $errors->has("qty.$cid.$sid") ? ' is-invalid' : '' }}" data-cell data-size="{{ $sid }}"></td>
                                        @endforeach
                                        <td class="fw-semibold" data-rowtotal>0</td>
                                        <td class="p-1"><input type="number" min="0" step="any" name="price[{{ $cid }}]" value="{{ old("price.$cid", $num($prices[$cid] ?? $line->price)) }}"
                                            class="form-control form-control-sm text-end{{ $errors->has("price.$cid") ? ' is-invalid' : '' }}"></td>
                                    </tr>
                                @endforeach
                                </tbody>
                                <tfoot class="table-light fw-semibold">
                                    <tr>
                                        <td class="text-start">@lang('Total')</td>
                                        @foreach ($sizeIds as $sid)<td data-coltotal="{{ $sid }}">0</td>@endforeach
                                        <td data-grand>0</td><td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="small" id="gridLeft" data-limit="{{ (float) $line->qty }}"></div>
                            <button class="btn btn-primary"><i class="bi bi-check2"></i> @lang('Save Grid')</button>
                        </div>
                        <div class="form-text">@lang('Empty boxes and 0 are not saved. Saving replaces this line\'s colour and size breakdown.')</div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
@push('script')
<script>
(function () {
    var form = document.getElementById('sizeGrid');
    if (!form) return;
    var fmt = function (n) { return (Math.round(n * 1000) / 1000).toLocaleString(); };
    function sum() {
        var grand = 0, cols = {};
        form.querySelectorAll('tr[data-row]').forEach(function (tr) {
            var t = 0;
            tr.querySelectorAll('[data-cell]').forEach(function (i) {
                var v = parseFloat(i.value) || 0; t += v;
                cols[i.dataset.size] = (cols[i.dataset.size] || 0) + v;
            });
            tr.querySelector('[data-rowtotal]').textContent = fmt(t); grand += t;
        });
        form.querySelectorAll('[data-coltotal]').forEach(function (td) { td.textContent = fmt(cols[td.dataset.coltotal] || 0); });
        form.querySelector('[data-grand]').textContent = fmt(grand);
        var box = document.getElementById('gridLeft'), limit = parseFloat(box.dataset.limit) || 0, left = limit - grand;
        box.className = 'small fw-semibold ' + (left < -0.0005 ? 'text-danger' : (left > 0.0005 ? 'text-warning' : 'text-success'));
        box.textContent = left < -0.0005 ? @json(__('Over the line qty by')) + ' ' + fmt(-left)
            : (left > 0.0005 ? @json(__('Still to share out')) + ': ' + fmt(left) : @json(__('Matches the line qty')));
    }
    form.addEventListener('input', sum); sum();
})();
</script>
@endpush
