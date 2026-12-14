@extends('admin.layouts.app', ['title' => 'Requisition Return'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <form action="{{ route('admin.requisition.return.save', $requisition->id) }}" method="POST" id="returnForm">
        @csrf

        @include('admin.orders.documents.errors')

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">{{ $requisition->isClosed() ? __('Edit Return') : __('Enter Return') }} — {{ $requisition->ruid }}</h5></div></div>
                <a href="{{ route('admin.requisition.pending') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-list"></i> @lang('Pending Return')
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Employee')</small>{{ $requisition->employee?->name }}
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Date')</small>{{ $requisition->date }}
                    </div>
                    <div class="col-md-4 text-md-end">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="nothingBack">
                            @lang('Nothing came back (all sold)')
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="allBack">
                            @lang('Everything came back')
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>@lang('Product')</th>
                                <th class="text-end">@lang('Taken')</th>
                                <th style="width:180px">@lang('Returned') <span class="text-danger">*</span></th>
                                <th class="text-end" style="width:140px">@lang('Sold')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requisition->requisitiondetail as $line)
                                <tr class="return-row" data-taken="{{ (float) $line->qty }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        {{ $line->product?->name }}
                                        @if ($line->note)
                                            <small class="d-block text-muted">{{ $line->note }}</small>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ (float) $line->qty }}</td>
                                    <td>
                                        <input type="number" step="any" min="0" max="{{ (float) $line->qty }}"
                                            name="returned[{{ $line->id }}]" required aria-label="@lang('Returned')"
                                            class="form-control returned @error('returned.' . $line->id) is-invalid @enderror"
                                            value="{{ old('returned.' . $line->id, $line->returned_qty === null ? '' : (float) $line->returned_qty) }}">
                                    </td>
                                    <td class="text-end fw-bold sold">—</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="text-end">@lang('Total')</th>
                                <th class="text-end">{{ (float) $requisition->requisitiondetail->sum('qty') }}</th>
                                <th id="totalReturned">0</th>
                                <th class="text-end" id="totalSold">0</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <label class="form-label" for="return_note">@lang('Return Note')</label>
                <textarea name="return_note" id="return_note" class="form-control" rows="2" maxlength="1000">{{ old('return_note', $requisition->return_note) }}</textarea>
            </div>
        </div>

        @include('admin.orders.documents.actions', ['back' => route('admin.requisition.show', $requisition->id)])
    </form>
    </div>
@endsection

@push('script')
    <script>
        (function () {
            'use strict';

            var form = document.getElementById('returnForm');
            var rows = form.querySelectorAll('.return-row');

            function round(v) { return Math.round(v * 1000) / 1000; }

            // Sold is simply what did not come back.
            function refresh() {
                var back = 0, sold = 0;

                rows.forEach(function (row) {
                    var input = row.querySelector('.returned');
                    var cell = row.querySelector('.sold');
                    var taken = parseFloat(row.dataset.taken);
                    var value = parseFloat(input.value);
                    var valid = !isNaN(value) && value >= 0 && value <= taken;

                    input.classList.toggle('is-invalid', input.value !== '' && !valid);
                    cell.textContent = valid ? round(taken - value) : '—';

                    if (valid) { back += value; sold += taken - value; }
                });

                document.getElementById('totalReturned').textContent = round(back);
                document.getElementById('totalSold').textContent = round(sold);
            }

            function fill(everything) {
                rows.forEach(function (row) {
                    row.querySelector('.returned').value = everything ? row.dataset.taken : 0;
                });
                refresh();
            }

            document.getElementById('nothingBack').addEventListener('click', function () { fill(false); });
            document.getElementById('allBack').addEventListener('click', function () { fill(true); });
            form.addEventListener('input', refresh);

            // Enter moves to the next box instead of saving half-filled.
            form.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter' || !e.target.classList.contains('returned')) return;
                e.preventDefault();
                var boxes = Array.prototype.slice.call(form.querySelectorAll('.returned'));
                var next = boxes[boxes.indexOf(e.target) + 1];
                if (next) next.focus();
            });

            form.addEventListener('submit', function () { document.getElementById('documentSubmit').disabled = true; });
            window.addEventListener('pageshow', function () { document.getElementById('documentSubmit').disabled = false; });

            refresh();
        })();
    </script>
@endpush
