@extends('admin.layouts.app', ['title' => 'Salary Increment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- A raise round is decided department by department, so the department is
         chosen first and the sheet is built from it. --}}
    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-plus-square"></i></span><div><h5 class="erp-title">@lang('Choose a Department')</h5></div></div>

            <a href="{{ route('admin.salaryincrement.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-clock-history"></i> @lang('Increment History')
            </a>
        </div>

        <div class="card-body">
            <form action="{{ route('admin.salaryincrement.create') }}" method="GET" class="row g-2">
                <div class="col-12 col-md-5">
                    <select name="department_id" class="form-select" aria-label="{{ __('Department') }}" onchange="this.form.submit()">
                        <option value="">@lang('Select Department')</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected($department_id == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-people"></i> @lang('Load Employees')
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($department_id && $employees->isEmpty())
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i> @lang('No active employee in that department.')
        </div>
    @endif

    @if ($employees->isNotEmpty())
        <form action="{{ route('admin.salaryincrement.store') }}" method="POST">
            @csrf

            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">@lang('Salary Review Sheet')</h6>

                    <div class="ms-auto d-flex align-items-center gap-2">
                        <input type="number" step="0.01" min="0" max="100" id="bulkPercent"
                               class="form-control form-control-sm" style="width: 110px"
                               placeholder="{{ __('% for all') }}">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="applyPercent">
                            <i class="bi bi-magic"></i> @lang('Apply to all')
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <x-form-field label="Decision Date" name="date" width="col-12 col-md-4" required>
                            <input type="date" name="date" id="date" class="form-control"
                                   value="{{ old('date', date('Y-m-d')) }}" required>
                        </x-form-field>

                        <x-form-field label="Effective Month" name="effective_month_id" width="col-12 col-md-4" required
                                      hint="The payroll month the new salary first applies to.">
                            <select name="effective_month_id" id="effective_month_id" class="form-select" required>
                                <option value="">@lang('Select Month')</option>
                                @foreach ($months as $month)
                                    <option value="{{ $month->id }}"
                                        @selected((string) old('effective_month_id', date('n')) === (string) $month->id)>
                                        {{ $month->name }}
                                    </option>
                                @endforeach
                            </select>
                        </x-form-field>

                        <x-form-field label="Effective Year" name="effective_year_id" width="col-12 col-md-4" required>
                            <select name="effective_year_id" id="effective_year_id" class="form-select" required>
                                <option value="">@lang('Select Year')</option>
                                @foreach ($years as $year)
                                    <option value="{{ $year->id }}"
                                        @selected((string) old('effective_year_id') === (string) $year->id
                                                  || (! old('effective_year_id') && $year->name == date('Y')))>
                                        {{ $year->name }}
                                    </option>
                                @endforeach
                            </select>
                        </x-form-field>

                        <x-form-field label="Note" name="note" width="col-12">
                            <input type="text" name="note" id="note" class="form-control"
                                   value="{{ old('note') }}" placeholder="{{ __('e.g. Annual review 2026') }}">
                        </x-form-field>
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        @lang('Enter a percentage, or type the new salary directly — a typed figure wins. Rows left blank are skipped.')
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-striped" id="incrementSheet">
                            <thead>
                                <tr>
                                    <th>@lang('SL')</th>
                                    <th>@lang('Employee ID')</th>
                                    <th>@lang('Employee')</th>
                                    <th>@lang('Designation')</th>
                                    <th class="text-end">@lang('Current Salary')</th>
                                    <th style="width: 120px">@lang('Increase %')</th>
                                    <th style="width: 170px">@lang('New Salary')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($employees as $employee)
                                    <tr data-current="{{ (float) $employee->salary_amount }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $employee->emp_id }}</td>
                                        <td>
                                            {{ $employee->name }}
                                            <input type="hidden" name="employee_id[]" value="{{ $employee->id }}">
                                        </td>
                                        <td>{{ $employee->designation }}</td>
                                        <td class="num">{{ number_format((float) $employee->salary_amount, 2) }}</td>
                                        <td>
                                            <input type="number" step="0.01" min="0" max="100"
                                                   class="form-control text-end js-percent" name="percent[]"
                                                   value="{{ old('percent.' . $loop->index) }}" placeholder="0">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0"
                                                   class="form-control text-end js-new" name="new_amount[]"
                                                   value="{{ old('new_amount.' . $loop->index) }}"
                                                   placeholder="{{ number_format((float) $employee->salary_amount, 2, '.', '') }}">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2"></i> @lang('Apply Increments')
                    </button>
                    <a href="{{ route('admin.salaryincrement.index') }}" class="btn btn-outline-secondary">
                        @lang('Cancel')
                    </a>
                </div>
            </div>
        </form>
    @endif
    </div>
@endsection

@push('script')
    <script>
        (function () {
            'use strict';

            var sheet = document.getElementById('incrementSheet');
            if (!sheet) return;

            // Typing a percentage fills in the money it works out to, so the
            // reviewer sees the actual figure before committing to it. The
            // server recomputes both regardless — this is only a preview.
            function fillFromPercent(row) {
                var pct = parseFloat(row.querySelector('.js-percent').value);
                var current = parseFloat(row.dataset.current || '0');
                var target = row.querySelector('.js-new');

                if (isNaN(pct) || pct <= 0) { target.value = ''; return; }

                target.value = (current * (1 + pct / 100)).toFixed(2);
            }

            sheet.addEventListener('input', function (e) {
                if (e.target.classList.contains('js-percent')) {
                    fillFromPercent(e.target.closest('tr'));
                }
            });

            var apply = document.getElementById('applyPercent');
            if (apply) {
                apply.addEventListener('click', function () {
                    var pct = document.getElementById('bulkPercent').value;
                    sheet.querySelectorAll('tbody tr').forEach(function (row) {
                        row.querySelector('.js-percent').value = pct;
                        fillFromPercent(row);
                    });
                });
            }
        })();
    </script>
@endpush
