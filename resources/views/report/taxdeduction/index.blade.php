@extends('admin.layouts.app', ['title' => 'Tax Deducted at Source'])
@section('panel')

    @include('report.layouts.default', [
        'title' => 'Tax Deducted at Source',
        'url' => 'admin.reports.taxdeduction',
        ['range_date' => $range_date ? $range_date : null],
    ])

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('VAT')</small>
                    <h5 class="mb-0">{{ number_format($vatTotal, 2) }}</h5>
                    <small class="text-muted">
                        {{ $direction === 'sales' ? __('withheld from us') : __('withheld by us') }}
                    </small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('AIT')</small>
                    <h5 class="mb-0">{{ number_format($aitTotal, 2) }}</h5>
                    <small class="text-muted">
                        {{ $direction === 'sales' ? __('withheld from us') : __('withheld by us') }}
                    </small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100 border-primary">
                <div class="card-body py-3">
                    <small class="text-muted d-block">
                        {{ $direction === 'sales' ? __('Total Receivable') : __('Total Payable') }}
                    </small>
                    <h5 class="mb-0">{{ number_format($grandTotal, 2) }}</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100 {{ $missingChallan->count() ? 'border-danger' : '' }}">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('Missing Challan')</small>
                    <h5 class="mb-0 {{ $missingChallan->count() ? 'text-danger' : 'text-success' }}">
                        {{ $missingChallan->count() }}
                    </h5>
                    <small class="text-muted">@lang('cannot be claimed without one')</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="mb-0">
                {{ $direction === 'sales' ? __('Deducted from us (Receivable)') : __('Withheld by us (Payable)') }}
                <small class="text-muted ms-2">{{ $from }} — {{ $to }}</small>
            </h6>

            <form method="GET" action="{{ route('admin.reports.taxdeduction') }}" class="d-flex gap-2 flex-wrap">
                <input type="hidden" name="start_date" value="{{ $from }}">
                <input type="hidden" name="end_date" value="{{ $to }}">

                <select name="direction" class="form-select form-select-sm select2" onchange="this.form.submit()">
                    <option value="sales" @selected($direction === 'sales')>@lang('Deducted from us (Sales)')</option>
                    <option value="purchase" @selected($direction === 'purchase')>@lang('Withheld by us (Purchase)')</option>
                </select>

                <select name="tax_type" class="form-select form-select-sm select2"
                        data-placeholder="@lang('VAT and AIT')" onchange="this.form.submit()">
                    <option value="">@lang('VAT and AIT')</option>
                    <option value="VAT" @selected(request('tax_type') === 'VAT')>@lang('VAT only')</option>
                    <option value="AIT" @selected(request('tax_type') === 'AIT')>@lang('AIT only')</option>
                </select>
            </form>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('SL')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Tax')</th>
                            <th>{{ $direction === 'sales' ? __('Customer') : __('Supplier') }}</th>
                            <th class="text-end">@lang('Amount')</th>
                            <th>@lang('Challan / Certificate No')</th>
                            <th>@lang('Holding Account')</th>
                            <th>@lang('Entry By')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ optional($row->date)->format('d-m-Y') }}</td>
                                <td>
                                    <span class="badge bg-{{ $row->tax_type === 'VAT' ? 'info' : 'secondary' }}">
                                        {{ $row->tax_type }}
                                    </span>
                                </td>
                                <td class="text-wrap">
                                    {{ optional($row->party)->company_name ?: optional($row->party)->name ?: '—' }}
                                </td>
                                <td class="text-end">{{ number_format($row->amount, 2) }}</td>
                                <td>
                                    @if (filled($row->challan_no))
                                        {{ $row->challan_no }}
                                    @else
                                        <span class="badge bg-danger">@lang('missing')</span>
                                    @endif
                                </td>
                                <td class="text-wrap">{{ optional($row->account)->title ?: '—' }}</td>
                                <td>{{ optional($row->entryuser)->name ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="8">
                                    @lang('No tax was deducted at source in this period.')
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="table-secondary">
                            <th colspan="4" class="text-end">@lang('Total')</th>
                            <th class="text-end">{{ number_format($grandTotal, 2) }}</th>
                            <th colspan="3"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="row justify-content-end mt-3">
                <div class="col-12 col-md-5">
                    <table class="table table-bordered table-sm mb-0">
                        <tr>
                            <td>@lang('VAT')</td>
                            <td class="text-end">{{ number_format($vatTotal, 2) }}</td>
                        </tr>
                        <tr>
                            <td>@lang('AIT')</td>
                            <td class="text-end">{{ number_format($aitTotal, 2) }}</td>
                        </tr>
                        <tr class="table-light">
                            <th>{{ $direction === 'sales' ? __('Total Receivable') : __('Total Payable') }}</th>
                            <th class="text-end">{{ number_format($grandTotal, 2) }}</th>
                        </tr>
                    </table>
                </div>
            </div>

            @if ($missingChallan->count())
                <div class="alert alert-danger mt-3 mb-0 py-2 small">
                    <strong>{{ $missingChallan->count() }}</strong>
                    @lang('deduction(s) have no challan or certificate number recorded. Neither VAT nor AIT can be claimed without one — collect them before filing.')
                </div>
            @endif
        </div>
    </div>
@endsection

@include('admin.partials.select2_init')
