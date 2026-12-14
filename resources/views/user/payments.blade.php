@extends('user.layouts.app', ['title' => 'My Payments'])
@section('content')

    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('user.payments') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="start_date">@lang('From')</label>
                    <input id="start_date" type="date" name="start_date" class="form-control form-control-sm"
                           value="{{ request('start_date') }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="end_date">@lang('To')</label>
                    <input id="end_date" type="date" name="end_date" class="form-control form-control-sm"
                           value="{{ request('end_date') }}">
                </div>
                <div class="col-12 col-md-3">
                    <button class="btn btn-primary btn-sm">@lang('Search')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>@lang('Ref')</th>
                        <th>@lang('Date')</th>
                        <th>@lang('Against Order')</th>
                        <th class="text-end">@lang('Received')</th>
                        <th class="text-end">@lang('Deducted')</th>
                        <th class="text-end">@lang('Adjusted')</th>
                        <th class="text-end">@lang('Total Settled')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $p)
                        <tr>
                            <td>{{ $p->tnx_no }}</td>
                            <td>{{ $p->date }}</td>
                            <td>{{ optional($p->order)->oid ?: optional($p->order)->invoice_no ?: '—' }}</td>
                            <td class="text-end">{{ number_format((float) $p->amount, 2) }}</td>
                            {{-- Tax withheld at source: settles the invoice without cash. --}}
                            <td class="text-end">{{ number_format((float) $p->less_amount, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $p->advance_amount, 2) }}</td>
                            <td class="text-end fw-semibold">
                                {{ number_format((float) $p->amount + (float) $p->less_amount + (float) $p->advance_amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">@lang('No payments found.')</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-muted small mt-2">
        @lang('“Deducted” is VAT or AIT withheld at source. It settles the invoice even though no cash changed hands.')
    </p>

    <div class="mt-3">{{ $payments->links() }}</div>
@endsection
