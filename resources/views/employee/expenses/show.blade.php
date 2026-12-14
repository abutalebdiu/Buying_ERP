@extends('employee.layouts.app')

@section('content')
    @php
        $badge = ['Pending' => 'warning', 'Approved' => 'success', 'Rejected' => 'danger'][$expense->approval_status] ?? 'secondary';
    @endphp

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="mb-0">{{ $expense->invoice_no }}</h6>
            <span class="badge bg-{{ $badge }}">{{ __($expense->approval_status) }}</span>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <small class="text-muted d-block">@lang('Category')</small>
                    {{ optional($expense->category)->name }}
                </div>
                <div class="col-md-3">
                    <small class="text-muted d-block">@lang('Date')</small>
                    {{ $expense->date }}
                </div>
                <div class="col-md-3">
                    <small class="text-muted d-block">@lang('Total')</small>
                    {{ number_format((float) $expense->total_amount, 2) }}
                </div>
                @if ($expense->approved_at)
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Reviewed on')</small>
                        {{ $expense->approved_at }}
                    </div>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead><tr><th>@lang('Description')</th><th>@lang('Qty')</th><th>@lang('Amount')</th></tr></thead>
                    <tbody>
                        @forelse ($expense->expensedetail as $line)
                            <tr><td>{{ $line->name }}</td><td>{{ $line->qty }}</td><td>{{ number_format((float) $line->amount, 2) }}</td></tr>
                        @empty
                            <tr><td colspan="100%" class="text-center text-muted">@lang('No lines')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <a href="{{ route('employee.expense.index') }}" class="btn btn-outline-secondary btn-sm">@lang('Back')</a>
        </div>
    </div>
@endsection
