@extends('user.layouts.app', ['title' => 'Statement'])
@section('content')

    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('user.statement') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="start_date">@lang('From')</label>
                    <input id="start_date" type="date" name="start_date" class="form-control form-control-sm" value="{{ $from }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="end_date">@lang('To')</label>
                    <input id="end_date" type="date" name="end_date" class="form-control form-control-sm" value="{{ $to }}">
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button class="btn btn-primary btn-sm">@lang('Show')</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        @lang('Print')
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header py-2">
            <strong>{{ $user->company_name ?: $user->name }}</strong>
            <span class="text-muted small ms-2">{{ $from }} — {{ $to }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>@lang('Date')</th>
                        <th>@lang('Reference')</th>
                        <th>@lang('Type')</th>
                        <th class="text-end">@lang('Debit')</th>
                        <th class="text-end">@lang('Credit')</th>
                        <th class="text-end">@lang('Balance')</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-light">
                        <td colspan="5"><strong>@lang('Opening Balance')</strong></td>
                        <td class="text-end"><strong>{{ number_format($opening, 2) }}</strong></td>
                    </tr>
                    @forelse ($lines as $l)
                        <tr>
                            <td>{{ $l['date'] }}</td>
                            <td>{{ $l['ref'] }}</td>
                            <td>{{ $l['type'] }}</td>
                            <td class="text-end">{{ $l['debit'] ? number_format($l['debit'], 2) : '' }}</td>
                            <td class="text-end">{{ $l['credit'] ? number_format($l['credit'], 2) : '' }}</td>
                            <td class="text-end">{{ number_format($l['balance'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                @lang('Nothing happened in this period.')
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="table-secondary">
                        <th colspan="5">@lang('Closing Balance')</th>
                        <th class="text-end">{{ number_format($closing, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <p class="text-muted small mt-2">
        @lang('A positive balance is what you owe. The opening balance carries everything before') {{ $from }}.
    </p>
@endsection
