@extends('employee.layouts.app')

@section('content')
    @include('employee.partials.errors')

    <div class="row g-3 mb-3">
        @foreach ([['Waiting', $totals['waiting'], 'warning'], ['Approved', $totals['approved'], 'primary'], ['Paid', $totals['paid'], 'success']] as [$label, $value, $tone])
            <div class="col-4">
                <div class="card mb-0 border-start border-3 border-{{ $tone }}"><div class="card-body py-3">
                    <small class="text-muted d-block">{{ __($label) }}</small><strong class="fs-5">{{ number_format($value, 2) }}</strong>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('New Conveyance Claim')</h6></div>
                <div class="card-body">
                    <form action="{{ route('employee.conveyance.store') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-6"><label class="form-label" for="date">@lang('Date')</label>
                            <input id="date" type="date" name="date" class="form-control" max="{{ date('Y-m-d') }}" value="{{ old('date', date('Y-m-d')) }}" required></div>
                        <div class="col-6"><label class="form-label" for="transport">@lang('Transport')</label>
                            <select id="transport" name="transport" class="form-select" required>
                                @foreach ($transport as $option)
                                    <option value="{{ $option }}" @selected(old('transport') === $option)>{{ __($option) }}</option>
                                @endforeach
                            </select></div>
                        <div class="col-6"><label class="form-label" for="from_place">@lang('From')</label>
                            <input id="from_place" type="text" name="from_place" class="form-control" value="{{ old('from_place') }}" required></div>
                        <div class="col-6"><label class="form-label" for="to_place">@lang('To')</label>
                            <input id="to_place" type="text" name="to_place" class="form-control" value="{{ old('to_place') }}" required></div>
                        <div class="col-12"><label class="form-label" for="amount">@lang('Amount')</label>
                            <input id="amount" type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
                        <div class="col-12"><label class="form-label" for="note">@lang('Purpose')</label>
                            <textarea id="note" name="note" class="form-control" rows="2" maxlength="500" required>{{ old('note') }}</textarea></div>
                        <div class="col-12"><button class="btn btn-primary w-100">@lang('Send for Approval')</button></div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('My Claims')</h6></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead><tr><th>@lang('Date')</th><th>@lang('Journey')</th><th class="text-end">@lang('Amount')</th><th class="text-end">@lang('Paid')</th><th>@lang('Status')</th><th></th></tr></thead>
                            <tbody>
                                @forelse ($rows as $row)
                                    <tr>
                                        <td class="text-nowrap">{{ $row->date }}</td>
                                        <td style="white-space: normal">{{ $row->from_place ? $row->from_place . ' → ' . $row->to_place : '—' }}
                                            <small class="d-block text-muted">{{ trim($row->transport . ' · ' . $row->note, ' ·') }}</small></td>
                                        <td class="text-end">{{ number_format($row->amount, 2) }}
                                            @if ($row->claimed_amount && abs($row->claimed_amount - $row->amount) > 0.009)
                                                <small class="d-block text-muted">@lang('claimed') {{ number_format($row->claimed_amount, 2) }}</small>
                                            @endif
                                        </td>
                                        <td class="text-end">{{ number_format($row->paidAmount(), 2) }}</td>
                                        <td>@include('employee.partials.state', ['state' => $row->approval_status, 'note' => $row->admin_note])
                                            @if ($row->approval_status === 'Approved')<small class="d-block text-muted">{{ __($row->status) }}</small>@endif</td>
                                        <td>@if ($row->approval_status === 'Pending') @include('employee.partials.withdraw', ['action' => route('employee.conveyance.destroy', $row->id)]) @endif</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-3">@lang('Nothing submitted yet')</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $rows->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
