@extends('employee.layouts.app')

@section('content')
    @php
        $badge = ['Pending' => 'warning', 'Approved' => 'success', 'Rejected' => 'danger'][$quotation->approval_status] ?? 'secondary';
    @endphp

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="mb-0">{{ $quotation->qid }}</h6>
            <span class="badge bg-{{ $badge }}">{{ __($quotation->approval_status) }}</span>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <small class="text-muted d-block">@lang('Customer')</small>
                    {{ optional($quotation->customer)->name }}
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">@lang('Date')</small>
                    {{ $quotation->date }}
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">@lang('Submitted')</small>
                    {{ $quotation->created_at }}
                </div>
                @if ($quotation->approved_at)
                    <div class="col-md-4">
                        <small class="text-muted d-block">@lang('Reviewed on')</small>
                        {{ $quotation->approved_at }}
                    </div>
                @endif
                @if ($quotation->media)
                    <div class="col-md-8">
                        <small class="text-muted d-block">@lang('Reference')</small>
                        {{ $quotation->media }}
                    </div>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>@lang('Product')</th>
                            <th>@lang('Qty')</th>
                            <th>@lang('Price')</th>
                            <th>@lang('Amount')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($quotation->quotationdetail as $line)
                            <tr>
                                <td>
                                    {{ optional($line->product)->name }}
                                    @if ($line->note)
                                        <small class="d-block text-muted">{{ $line->note }}</small>
                                    @endif
                                </td>
                                <td>{{ $line->qty }}</td>
                                <td>{{ number_format((float) $line->price, 2) }}</td>
                                <td>{{ number_format((float) $line->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="100%" class="text-center text-muted">@lang('No lines')</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">@lang('Total')</th>
                            <th>{{ number_format((float) $quotation->totalamount, 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if ($quotation->note)
                <h6>@lang('Note')</h6>
                <p style="white-space: pre-line">{{ $quotation->note }}</p>
            @endif
            @if ($quotation->terms)
                <h6>@lang('Terms & Conditions')</h6>
                <ul>
                    @foreach ($quotation->terms as $term)
                        <li><b>{{ $term['title'] }}</b> {{ $term['body'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div class="card-footer">
            <a href="{{ route('employee.quotation.index') }}" class="btn btn-outline-secondary btn-sm">@lang('Back')</a>
        </div>
    </div>
@endsection
