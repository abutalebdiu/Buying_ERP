@extends('admin.layouts.app', ['title' => 'Manual Journal Entry'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.orders.documents.errors')

    <form method="POST" action="{{ route('admin.journal.store') }}" id="manualForm">
        @csrf
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-pencil-square"></i></span><div><h5 class="erp-title">@lang('Manual Journal Entry')</h5></div></div>
                <a href="{{ route('admin.journal.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> @lang('Back')
                </a>
            </div>

            <div class="card-body">
                <div class="alert alert-light border">
                    <i class="bi bi-info-circle"></i>
                    @lang('For what the modules cannot say on their own — an opening balance, a correction, an accrual. Debits must equal credits, and the entry cannot be edited afterwards: a wrong one is reversed.')
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label" for="date">@lang('Date') <span class="text-danger">*</span></label>
                        <input type="date" name="date" id="date" class="form-control" required
                               value="{{ old('date', date('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="branch_id">@lang('Branch')</label>
                        <select name="branch_id" id="branch_id" class="form-select">
                            <option value="">@lang('From the departments, or none')</option>
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}" @selected((string) old('branch_id') === (string) $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="narration">@lang('Narration') <span class="text-danger">*</span></label>
                        <input type="text" name="narration" id="narration" class="form-control" required maxlength="255"
                               value="{{ old('narration') }}" placeholder="@lang('What this entry records')">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle lines">
                        <thead>
                            <tr>
                                <th>@lang('Account')</th>
                                <th style="width:220px">@lang('Department')</th>
                                <th>@lang('Note')</th>
                                <th class="text-end" style="width:160px">@lang('Debit')</th>
                                <th class="text-end" style="width:160px">@lang('Credit')</th>
                                <th style="width:50px"></th>
                            </tr>
                        </thead>
                        <tbody id="lineRows"></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">@lang('Total')</th>
                                <th class="text-end" id="totalDebit">0.00</th>
                                <th class="text-end" id="totalCredit">0.00</th>
                                <th></th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">@lang('Difference')</th>
                                <th colspan="2" class="text-end" id="difference">0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <p class="small text-muted mb-2">@lang('Department is the cost center the line counts against in the budget. A ledger marked as needing one cannot be posted without it, and it must be in the branch chosen.')</p>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addLine">
                    <i class="bi bi-plus-lg"></i> @lang('Add Line')
                </button>
            </div>

            <div class="card-footer d-flex flex-wrap gap-2 align-items-center">
                <span id="balanceNote" class="me-auto small text-muted"></span>
                <button type="submit" class="btn btn-primary" id="submitEntry" disabled>
                    <i class="bi bi-check-lg"></i> @lang('Post Entry')
                </button>
            </div>
        </div>
    </form>
    </div>
@endsection

@push('style')
    <style>
        .lines tfoot th { background: rgba(127, 127, 127, .1); }
    </style>
@endpush

@push('script')
    <script>
        (function () {
            'use strict';

            var accounts = @json($accounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->code . ' — ' . $a->name, 'cc' => (bool) $a->cost_center_required])->values());
            var centers = @json($costCenters->map(fn ($c) => ['id' => $c->id, 'label' => trim($c->code . ' ' . $c->name), 'branch' => $c->branch_id])->values());
            var oldLines = @json(array_values((array) old('lines', [])));
            var needs = {};
            accounts.forEach(function (a) { needs[a.id] = a.cc; });
            function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
            var ccTpl = centers.map(function (c) {
                return '<option value="' + c.id + '" data-branch="' + (c.branch || '') + '">' + esc(c.label) + '</option>';
            }).join('');
            var body = document.getElementById('lineRows');
            var tpl = accounts.map(function (a) {
                return '<option value="' + a.id + '">' + esc(a.label) + '</option>';
            }).join('');
            var row = 0;

            function money(v) {
                return (Math.round((v || 0) * 100) / 100).toFixed(2);
            }

            function addRow(from) {
                var i = row++;
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td><select name="lines[' + i + '][account]" aria-label="@lang('Account')" class="form-select form-select-sm">' +
                    '<option value="">@lang('Choose an account')</option>' + tpl + '</select></td>' +
                    '<td><select name="lines[' + i + '][cost_center_id]" aria-label="@lang('Department')" class="form-select form-select-sm js-cc">' +
                    '<option value="">@lang('None')</option>' + ccTpl + '</select></td>' +
                    '<td><input type="text" aria-label="@lang('Line note')" name="lines[' + i + '][note]" class="form-control form-control-sm" maxlength="255"></td>' +
                    '<td><input type="number" aria-label="@lang('Debit')" step="0.01" min="0" name="lines[' + i + '][debit]" class="form-control form-control-sm text-end js-amount"></td>' +
                    '<td><input type="number" aria-label="@lang('Credit')" step="0.01" min="0" name="lines[' + i + '][credit]" class="form-control form-control-sm text-end js-amount"></td>' +
                    '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger js-drop" aria-label="@lang('Remove line')"><i class="bi bi-x-lg"></i></button></td>';
                body.appendChild(tr);
                if (from) {
                    tr.querySelector('select[name$="[account]"]').value = from.account || '';
                    tr.querySelector('.js-cc').value = from.cost_center_id || '';
                    tr.querySelector('input[name$="[note]"]').value = from.note || '';
                    var inputs = tr.querySelectorAll('.js-amount');
                    inputs[0].value = from.debit || '';
                    inputs[1].value = from.credit || '';
                }
                return tr;
            }

            // Departments of the chosen branch only; a ledger that needs a department makes it required.
            function places() {
                var branch = document.getElementById('branch_id').value;
                document.querySelectorAll('#lineRows tr').forEach(function (tr) {
                    var cc = tr.querySelector('.js-cc');
                    Array.prototype.forEach.call(cc.options, function (o) {
                        var b = o.getAttribute('data-branch');
                        o.hidden = !!(o.value && b && branch && b !== branch);
                    });
                    if (cc.selectedOptions[0] && cc.selectedOptions[0].hidden) cc.value = '';
                    cc.required = !!needs[tr.querySelector('select[name$="[account]"]').value];
                    cc.classList.toggle('is-invalid', cc.required && !cc.value);
                });
            }

            function recalc() {
                var debit = 0, credit = 0;

                document.querySelectorAll('#lineRows tr').forEach(function (tr) {
                    var inputs = tr.querySelectorAll('.js-amount');
                    debit += parseFloat(inputs[0].value) || 0;
                    credit += parseFloat(inputs[1].value) || 0;
                });

                var off = Math.round((debit - credit) * 100) / 100;
                document.getElementById('totalDebit').textContent = money(debit);
                document.getElementById('totalCredit').textContent = money(credit);
                document.getElementById('difference').textContent = money(Math.abs(off));

                var filled = Array.prototype.filter.call(document.querySelectorAll('#lineRows tr'), function (tr) {
                    var inputs = tr.querySelectorAll('.js-amount');
                    return tr.querySelector('select').value && ((parseFloat(inputs[0].value) || 0) > 0 || (parseFloat(inputs[1].value) || 0) > 0);
                }).length;

                places();
                var missing = document.querySelectorAll('#lineRows .js-cc.is-invalid').length;
                var ok = off === 0 && filled >= 2 && debit > 0 && !missing;
                document.getElementById('submitEntry').disabled = !ok;
                document.getElementById('difference').className = 'text-end text-' + (off === 0 ? 'success' : 'danger');
                document.getElementById('balanceNote').textContent = ok
                    ? @json(__('Debits equal credits — ready to post.'))
                    : (missing
                        ? @json(__('Choose a department on the lines marked red: their ledger needs one.'))
                        : filled < 2
                        ? @json(__('Fill in at least two lines with an account and an amount.'))
                        : @json(__('Debits and credits must match before this can be posted.')));
            }

            // One side per line: typing in one clears the other.
            document.addEventListener('input', function (e) {
                if (!e.target.classList.contains('js-amount')) return;
                var inputs = e.target.closest('tr').querySelectorAll('.js-amount');
                var other = inputs[0] === e.target ? inputs[1] : inputs[0];
                if (parseFloat(e.target.value) > 0) other.value = '';
                recalc();
            });

            document.addEventListener('change', function (e) {
                if (e.target.tagName === 'SELECT') recalc();
            });

            document.addEventListener('click', function (e) {
                var drop = e.target.closest('.js-drop');
                if (!drop) return;
                if (document.querySelectorAll('#lineRows tr').length > 2) drop.closest('tr').remove();
                recalc();
            });

            document.getElementById('addLine').addEventListener('click', function () {
                addRow();
                recalc();
            });

            if (oldLines.length) {
                oldLines.forEach(function (l) { addRow(l || {}); });
            }
            while (document.querySelectorAll('#lineRows tr').length < 2) addRow();
            recalc();
        })();
    </script>
@endpush
