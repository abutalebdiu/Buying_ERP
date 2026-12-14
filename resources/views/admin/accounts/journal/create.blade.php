@extends('admin.layouts.app', ['title' => 'Manual Journal Entry'])
@section('panel')
    @include('admin.orders.documents.errors')

    <form method="POST" action="{{ route('admin.journal.store') }}" id="manualForm">
        @csrf
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                <h6 class="mb-0 me-auto"><i class="bi bi-pencil-square"></i> @lang('Manual Journal Entry')</h6>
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
                    <div class="col-md-9">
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
                                <th>@lang('Note')</th>
                                <th class="text-end" style="width:160px">@lang('Debit')</th>
                                <th class="text-end" style="width:160px">@lang('Credit')</th>
                                <th style="width:50px"></th>
                            </tr>
                        </thead>
                        <tbody id="lineRows"></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="text-end">@lang('Total')</th>
                                <th class="text-end" id="totalDebit">0.00</th>
                                <th class="text-end" id="totalCredit">0.00</th>
                                <th></th>
                            </tr>
                            <tr>
                                <th colspan="2" class="text-end">@lang('Difference')</th>
                                <th colspan="2" class="text-end" id="difference">0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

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

            var accounts = @json($accounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->code . ' — ' . $a->name])->values());
            var body = document.getElementById('lineRows');
            var tpl = accounts.map(function (a) {
                return '<option value="' + a.id + '">' + a.label + '</option>';
            }).join('');
            var row = 0;

            function money(v) {
                return (Math.round((v || 0) * 100) / 100).toFixed(2);
            }

            function addRow() {
                var i = row++;
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td><select name="lines[' + i + '][account]" aria-label="@lang('Account')" class="form-select form-select-sm">' +
                    '<option value="">@lang('Choose an account')</option>' + tpl + '</select></td>' +
                    '<td><input type="text" aria-label="@lang('Line note')" name="lines[' + i + '][note]" class="form-control form-control-sm" maxlength="255"></td>' +
                    '<td><input type="number" aria-label="@lang('Debit')" step="0.01" min="0" name="lines[' + i + '][debit]" class="form-control form-control-sm text-end js-amount"></td>' +
                    '<td><input type="number" aria-label="@lang('Credit')" step="0.01" min="0" name="lines[' + i + '][credit]" class="form-control form-control-sm text-end js-amount"></td>' +
                    '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger js-drop" aria-label="@lang('Remove line')"><i class="bi bi-x-lg"></i></button></td>';
                body.appendChild(tr);
                return tr;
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

                var ok = off === 0 && filled >= 2 && debit > 0;
                document.getElementById('submitEntry').disabled = !ok;
                document.getElementById('difference').className = 'text-end text-' + (off === 0 ? 'success' : 'danger');
                document.getElementById('balanceNote').textContent = ok
                    ? @json(__('Debits equal credits — ready to post.'))
                    : (filled < 2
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

            addRow();
            addRow();
            recalc();
        })();
    </script>
@endpush
