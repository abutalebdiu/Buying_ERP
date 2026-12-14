@extends('admin.layouts.app', ['title' => 'Provident Fund Opening Balance'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.orders.documents.errors')

    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i>
        @lang('Enter what each employee already had in the provident fund when the books started: their own money and the company share separately. Each is recorded once; later contributions come from payroll. To correct one, delete it from the Fund Ledger and enter it again.')
    </div>

    <form action="{{ route('admin.providentfund.opening.store') }}" method="POST" id="openingForm">
        @csrf

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-box-arrow-in-down"></i></span><div><h5 class="erp-title">@lang('Opening Balances')</h5></div></div>
                <input type="search" id="openingFilter" class="form-control form-control-sm w-auto"
                       aria-label="@lang('Search')" placeholder="@lang('Employee name or ID')">
            </div>

            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="date">@lang('As At')</label>
                        <input type="date" name="date" id="date" class="form-control"
                               value="{{ $date ?: old('date', date('Y-m-d')) }}" @readonly($date) required>
                        @if ($date)
                            <div class="form-text">@lang('The opening date of the books.')</div>
                        @endif
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label" for="note">@lang('Note')</label>
                        <input type="text" name="note" id="note" class="form-control" maxlength="500" value="{{ old('note') }}">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle" id="openingTable">
                        <thead>
                            <tr>
                                <th>@lang('SL')</th>
                                <th>@lang('Employee')</th>
                                <th class="text-end">@lang('Figure on Employee Record')</th>
                                <th style="width: 180px">@lang('Member Share')</th>
                                <th style="width: 180px">@lang('Company Share')</th>
                                <th class="text-end">@lang('Total')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($employees as $employee)
                                @php $done = $existing->get($employee->id, collect()); @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="text-start">
                                        {{ $employee->name }} <small class="text-muted">({{ $employee->emp_id }})</small>
                                        @if ($employee->status !== 'Active')
                                            <span class="badge bg-secondary">{{ __($employee->status) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-muted">
                                        {{ (float) $employee->opening_pf_amount > 0 ? number_format((float) $employee->opening_pf_amount, 2) : '—' }}
                                    </td>
                                    @foreach (['employee' => 'own', 'employer' => 'company'] as $share => $field)
                                        <td>
                                            @if (isset($done[$share]))
                                                <input type="number" class="form-control share" value="{{ round((float) $done[$share], 2) }}"
                                                       disabled aria-label="{{ __($field === 'own' ? 'Member Share' : 'Company Share') }} — {{ $employee->name }}">
                                                <small class="text-success">@lang('Recorded')</small>
                                            @else
                                                <input type="number" step="0.01" min="0" max="999999999" class="form-control share"
                                                       name="rows[{{ $employee->id }}][{{ $field }}]"
                                                       value="{{ old('rows.' . $employee->id . '.' . $field) }}" placeholder="0.00"
                                                       aria-label="{{ __($field === 'own' ? 'Member Share' : 'Company Share') }} — {{ $employee->name }}">
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="text-end fw-semibold row-total">0.00</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th></th>
                                <th class="text-end">@lang('Total')</th>
                                <th class="text-end">{{ number_format((float) $employees->sum('opening_pf_amount'), 2) }}</th>
                                <th class="text-end" id="ownTotal">0.00</th>
                                <th class="text-end" id="companyTotal">0.00</th>
                                <th class="text-end" id="grandTotal">0.00</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="d-flex justify-content-between mt-3">
                    <a href="{{ route('admin.providentfund.members') }}" class="btn btn-outline-primary">@lang('Members')</a>
                    <button type="submit" class="btn btn-primary">@lang('Record Opening Balances')</button>
                </div>
            </div>
        </div>
    </form>
    </div>
@endsection

@push('script')
<script>
    (function () {
        'use strict';

        var rows = Array.prototype.slice.call(document.querySelectorAll('#openingTable tbody tr'));
        var show = function (n) {
            return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };

        function total() {
            var own = 0, company = 0;

            rows.forEach(function (row) {
                var boxes = row.querySelectorAll('.share');
                var a = parseFloat(boxes[0].value) || 0, b = parseFloat(boxes[1].value) || 0;
                own += a;
                company += b;
                row.querySelector('.row-total').textContent = show(a + b);
            });

            document.getElementById('ownTotal').textContent = show(own);
            document.getElementById('companyTotal').textContent = show(company);
            document.getElementById('grandTotal').textContent = show(own + company);
        }

        document.getElementById('openingTable').addEventListener('input', total);

        document.getElementById('openingFilter').addEventListener('input', function () {
            var term = this.value.trim().toLowerCase();

            rows.forEach(function (row) {
                row.classList.toggle('d-none', row.cells[1].textContent.toLowerCase().indexOf(term) === -1);
            });
        });

        // Enter in a box must not save half a list.
        document.getElementById('openingForm').addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); }
        });

        total();
    })();
</script>
@endpush
