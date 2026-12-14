@extends('admin.layouts.app', ['title' => 'Cash Register'])
@section('panel')

    @include('report.layouts.default', [
        'title' => 'Cash Register',
        'url' => 'admin.reports.cashregister',
        ['range_date' => $range_date ? $range_date : null],
    ])

    {{-- The headline the register exists to answer: what was carried in, what
         moved, what is left. Kept above the grid so it reads without scrolling
         the twenty-odd source columns sideways. --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('Opening Balance')</small>
                    <h5 class="mb-0">{{ number_format($openingBalance, 2) }}</h5>
                    <small class="text-muted">@lang('carried in from before') {{ $from }}</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('Total Income')</small>
                    <h5 class="mb-0 text-success">{{ number_format($totals['income_sum'], 2) }}</h5>
                    <small class="text-muted">@lang('received in this period')</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('Total Expense')</small>
                    <h5 class="mb-0 text-danger">{{ number_format($totals['expense_sum'], 2) }}</h5>
                    <small class="text-muted">@lang('paid out in this period')</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100 border-primary">
                <div class="card-body py-3">
                    <small class="text-muted d-block">@lang('Closing Balance')</small>
                    <h5 class="mb-0">{{ number_format($closingBalance, 2) }}</h5>
                    <small class="text-muted">
                        {{ number_format($openingBalance, 2) }}
                        {{ $netMovement < 0 ? '−' : '+' }} {{ number_format(abs($netMovement), 2) }}
                    </small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="mb-0">
                @lang('Cash Register')
                <small class="text-muted ms-2">{{ $from }} — {{ $to }}</small>
                @if ($account)
                    <span class="badge bg-secondary ms-2">{{ $account->title }}</span>
                @endif
            </h6>

            <form method="GET" action="{{ route('admin.reports.cashregister') }}" class="d-flex gap-2">
                {{-- Carried through so picking an account does not throw away the
                     date filter the report was opened with. --}}
                <input type="hidden" name="filter" value="{{ request('filter') }}">
                <input type="hidden" name="range" value="{{ request('range') }}">
                <select name="account_id" class="form-select form-select-sm select2"
                        data-placeholder="@lang('All Accounts')" onchange="this.form.submit()">
                    <option value="">@lang('All Accounts')</option>
                    @foreach ($accounts as $acc)
                        <option value="{{ $acc->id }}" @selected((string) $accountId === (string) $acc->id)>
                            {{ $acc->title }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0" style="white-space:nowrap;">
                    <thead>
                        <tr>
                            <th rowspan="2" class="align-middle">@lang('Date')</th>
                            @if (count($infoColumns))
                                <th colspan="{{ count($infoColumns) }}" class="text-center table-light">
                                    @lang('For information')
                                </th>
                            @endif
                            <th colspan="{{ count($incomeColumns) + 1 }}" class="text-center table-success">@lang('Income')</th>
                            <th colspan="{{ count($expenseColumns) + 1 }}" class="text-center table-danger">@lang('Expense')</th>
                            <th rowspan="2" class="align-middle text-end">@lang('Balance')</th>
                        </tr>
                        <tr>
                            @foreach ($infoColumns as $name)
                                <th class="text-end small table-light">{{ __($name) }}</th>
                            @endforeach

                            @foreach ($incomeColumns as $name)
                                <th class="text-end small">{{ __($name) }}</th>
                            @endforeach
                            <th class="text-end small table-success">@lang('Total In')</th>

                            @foreach ($expenseColumns as $name)
                                <th class="text-end small">{{ __($name) }}</th>
                            @endforeach
                            <th class="text-end small table-danger">@lang('Total Out')</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Last period's closing balance, as this period's line 1. --}}
                        <tr class="table-light">
                            <td colspan="{{ count($infoColumns) + count($incomeColumns) + count($expenseColumns) + 3 }}">
                                <strong>@lang('Opening Balance')</strong>
                                <small class="text-muted">(@lang('everything before') {{ $from }})</small>
                            </td>
                            <td class="text-end"><strong>{{ number_format($openingBalance, 2) }}</strong></td>
                        </tr>

                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ date('d-m-Y', strtotime($row['date'])) }}</td>

                                @foreach ($infoColumns as $name)
                                    <td class="text-end text-muted">{{ number_format($row['info'][$name] ?? 0, 2) }}</td>
                                @endforeach

                                @foreach ($incomeColumns as $name)
                                    <td class="text-end">{{ number_format($row['income'][$name] ?? 0, 2) }}</td>
                                @endforeach
                                <td class="text-end table-success">{{ number_format($row['income_sum'], 2) }}</td>

                                @foreach ($expenseColumns as $name)
                                    <td class="text-end">{{ number_format($row['expense'][$name] ?? 0, 2) }}</td>
                                @endforeach
                                <td class="text-end table-danger">{{ number_format($row['expense_sum'], 2) }}</td>

                                <td class="text-end"><strong>{{ number_format($row['balance'], 2) }}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted"
                                    colspan="{{ count($infoColumns) + count($incomeColumns) + count($expenseColumns) + 4 }}">
                                    @lang('No money moved in this period.')
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="table-secondary">
                            <th>@lang('Total')</th>
                            @foreach ($infoColumns as $name)
                                <th class="text-end">{{ number_format($totals['info'][$name] ?? 0, 2) }}</th>
                            @endforeach

                            @foreach ($incomeColumns as $name)
                                <th class="text-end">{{ number_format($totals['income'][$name] ?? 0, 2) }}</th>
                            @endforeach
                            <th class="text-end">{{ number_format($totals['income_sum'], 2) }}</th>

                            @foreach ($expenseColumns as $name)
                                <th class="text-end">{{ number_format($totals['expense'][$name] ?? 0, 2) }}</th>
                            @endforeach
                            <th class="text-end">{{ number_format($totals['expense_sum'], 2) }}</th>

                            <th class="text-end">{{ number_format($closingBalance, 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if (count($infoColumns))
                <p class="text-muted small mt-2 mb-0">
                    {{-- Stated on the page, because a column inside a cash register
                         that is not cash is exactly the kind of thing that gets
                         added into a total by mistake later. --}}
                    @lang('Sales Value is what was invoiced, not what was collected. It is shown for context and is not part of the income total or the balance.')
                </p>
            @endif

            {{-- The arithmetic spelled out, so the closing balance can be checked
                 by eye against the two totals above. --}}
            <div class="row justify-content-end mt-3">
                <div class="col-12 col-md-5">
                    <table class="table table-bordered table-sm mb-0">
                        <tr>
                            <td>@lang('Opening Balance')</td>
                            <td class="text-end">{{ number_format($openingBalance, 2) }}</td>
                        </tr>
                        <tr>
                            <td>@lang('Total Income')</td>
                            <td class="text-end text-success">+ {{ number_format($totals['income_sum'], 2) }}</td>
                        </tr>
                        <tr>
                            <td>@lang('Total Expense')</td>
                            <td class="text-end text-danger">− {{ number_format($totals['expense_sum'], 2) }}</td>
                        </tr>
                        <tr class="table-light">
                            <th>@lang('Closing Balance')</th>
                            <th class="text-end">{{ number_format($closingBalance, 2) }}</th>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@include('admin.partials.select2_init')
