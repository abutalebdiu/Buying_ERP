@extends('employee.layouts.app')

@section('content')
    @php
        $badge = ['Pending' => 'warning', 'Approved' => 'success', 'Rejected' => 'danger'][$requisition->approval_status] ?? 'secondary';
    @endphp

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="mb-0">{{ $requisition->ruid }}</h6>
            <span class="badge bg-{{ $badge }}">{{ __($requisition->approval_status) }}</span>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <small class="text-muted d-block">@lang('Date')</small>
                    {{ $requisition->date }}
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">@lang('Submitted')</small>
                    {{ $requisition->created_at }}
                </div>
                @if ($requisition->approved_at)
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Reviewed on')</small>
                        {{ $requisition->approved_at }}
                    </div>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead><tr><th>@lang('Product')</th><th>@lang('Taken')</th><th>@lang('Sold')</th><th>@lang('Returned')</th></tr></thead>
                    <tbody>
                        @forelse ($requisition->requisitiondetail as $line)
                            <tr>
                                <td>
                                    {{ optional($line->product)->name }}
                                    @if ($line->note)
                                        <small class="d-block text-muted">{{ $line->note }}</small>
                                    @endif
                                </td>
                                <td>{{ (float) $line->qty }}</td>
                                <td>{{ $requisition->isClosed() ? (float) $line->sold_qty : '—' }}</td>
                                <td>{{ $requisition->isClosed() ? (float) $line->returned_qty : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="100%" class="text-center text-muted">@lang('No lines')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($requisition->note)
                <h6>@lang('Note')</h6>
                <p style="white-space: pre-line">{{ $requisition->note }}</p>
            @endif
            @if ($requisition->terms)
                <h6>@lang('Terms & Conditions')</h6>
                <ul>
                    @foreach ($requisition->terms as $term)
                        <li><b>{{ $term['title'] }}</b> {{ $term['body'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div class="card-footer">
            <a href="{{ route('employee.requisition.index') }}" class="btn btn-outline-secondary btn-sm">@lang('Back')</a>
        </div>
    </div>
@endsection
