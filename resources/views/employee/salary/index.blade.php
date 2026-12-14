@extends('employee.layouts.app')

@section('content')
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('Salary Sheets')</h6></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead><tr><th>@lang('Month')</th><th class="text-end">@lang('Salary')</th><th class="text-end">@lang('Additions')</th><th class="text-end">@lang('Deductions')</th><th class="text-end">@lang('Net')</th><th class="text-end">@lang('Paid')</th><th></th></tr></thead>
                            <tbody>
                                @forelse ($sheets as $sheet)
                                    <tr>
                                        <td class="text-nowrap">{{ $sheet->month?->name }} {{ $sheet->year?->name }}</td>
                                        <td class="text-end">{{ number_format($sheet->salary_amount, 2) }}</td>
                                        <td class="text-end">{{ number_format($sheet->bonus_amount + $sheet->arrear_amount + $sheet->overtime_amount, 2) }}</td>
                                        <td class="text-end">{{ number_format($sheet->advance_salary_amount + $sheet->fine_amount + $sheet->loan_amount + $sheet->pf_amount, 2) }}</td>
                                        <td class="text-end fw-bold">{{ number_format($sheet->payable_amount, 2) }}</td>
                                        <td class="text-end">{{ number_format($sheet->payments->sum('amount'), 2) }}</td>
                                        <td><a href="{{ route('employee.salary.payslip', $sheet->id) }}" target="_blank" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-file-earmark-pdf"></i> @lang('Payslip')</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-3">@lang('No salary has been generated yet')</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $sheets->links() }}
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between"><h6 class="mb-0">@lang('Provident Fund')</h6><strong>{{ number_format($balance, 2) }}</strong></div>
                <ul class="list-group list-group-flush">
                    @forelse ($fund as $row)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>{{ $row->date instanceof \Carbon\Carbon ? $row->date->format('Y-m-d') : $row->date }} · {{ __(ucfirst($row->type)) }}</span>
                            <span class="{{ $row->type === 'withdrawal' ? 'text-danger' : '' }}">{{ $row->type === 'withdrawal' ? '−' : '' }}{{ number_format($row->amount, 2) }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">@lang('No provident fund entry')</li>
                    @endforelse
                </ul>
                <div class="px-3 pt-2">{{ $fund->links() }}</div>
            </div>
        </div>
    </div>
@endsection
