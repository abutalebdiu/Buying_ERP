@extends('admin.layouts.app', ['title' => 'Treasury Desk'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Budget;
        use App\Support\Export;
        use App\Support\Treasury;
        $m = fn ($v) => Export::money($v);
        $w = $forecast['weeks'];
        $next4 = array_slice($w, 1, 4);
        $in4 = array_sum(array_column($next4, 'in'));
        $out4 = array_sum(array_column($next4, 'out'));
        $lateIn = $w[0]->in;
        $lateOut = $w[0]->out;
        $min = $forecast['min'];
        $cards = [
            ['Cash and Bank Now', 'BDT '.$m($opening), __(':n account(s), foreign money at today\'s rate', ['n' => count($positions)]), 'bi-bank', $opening < $min ? 'danger' : 'info'],
            ['Money In, Next 4 Weeks', 'BDT '.$m($in4), $lateIn > 0.005 ? __('Also BDT :a already late', ['a' => $m($lateIn)]) : __('Expected, weighted by chance'), 'bi-box-arrow-in-down', 'success'],
            ['Money Out, Next 4 Weeks', 'BDT '.$m($out4), $lateOut > 0.005 ? __('Also BDT :a already late', ['a' => $m($lateOut)]) : __('Bills and loans falling due'), 'bi-box-arrow-up', 'warning'],
            ['Lowest Balance', 'BDT '.$m($lowest->closing), $lowest->from ? __('Week of :d', ['d' => $lowest->label]) : __('After late items'), 'bi-graph-down', $lowest->low ? 'danger' : 'success'],
        ];
        $kinds = [__('Commission') => 'bi-percent', __('Export bill') => 'bi-ship', __('Factory payable') => 'bi-buildings', __('BTB bill') => 'bi-bank2', __('Packing credit / EDF') => 'bi-cash-stack', __('Freight bill') => 'bi-truck', __('Forecast') => 'bi-pencil-square'];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')

        <div class="row g-3 mt-0">
            <div class="col-xl-8">
                {{-- ------------------------------------------------ weekly forecast --}}
                <div class="card" id="treasury-forecast">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-calendar-week"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Cash Forecast, :n Weeks', ['n' => $weeks])</h5>
                                <div class="erp-sub">@lang('Starts from cash and bank now. Money in and out come from open bills, loans and your forecast lines, each weighted by its chance.')</div>
                            </div>
                        </div>
                        @if (adminCan('admin.cashforecast.create'))
                            <div class="d-flex gap-2">
                                <a class="btn btn-outline-success btn-sm" href="{{ route('admin.cashforecast.create', ['direction' => 'in', 'probability' => 100, 'forecast_on' => now()->toDateString()]) }}"><i class="bi bi-plus-lg"></i> @lang('Money In')</a>
                                <a class="btn btn-outline-danger btn-sm" href="{{ route('admin.cashforecast.create', ['direction' => 'out', 'probability' => 100, 'forecast_on' => now()->toDateString()]) }}"><i class="bi bi-plus-lg"></i> @lang('Money Out')</a>
                            </div>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle small mb-0">
                                <thead class="table-light">
                                <tr><th>@lang('Week')</th><th class="text-end">@lang('Money In')</th><th class="text-end">@lang('Money Out')</th><th class="text-end">@lang('Net')</th><th class="text-end">@lang('Balance at End')</th></tr>
                                </thead>
                                <tbody>
                                <tr class="table-light"><td colspan="4" class="fw-semibold">@lang('Cash and bank now')</td><td class="text-end fw-semibold">{{ $m($opening) }}</td></tr>
                                @foreach ($w as $b)
                                    @php $net = $b->in - $b->out; @endphp
                                    <tr class="{{ $b->low ? 'table-danger' : '' }}">
                                        <td>
                                            @if ($b->from === null)<span class="badge bg-warning text-dark">@lang('Late')</span> <span class="text-muted">@lang('due before today')</span>
                                            @else {{ \Carbon\Carbon::parse($b->from)->format('d M') }} - {{ \Carbon\Carbon::parse($b->to)->format('d M') }}@endif
                                        </td>
                                        <td class="text-end text-success">{{ $b->in > 0.005 ? $m($b->in) : '-' }}</td>
                                        <td class="text-end text-danger">{{ $b->out > 0.005 ? $m($b->out) : '-' }}</td>
                                        <td class="text-end {{ $net < -0.005 ? 'text-danger' : '' }}">{{ abs($net) > 0.005 ? $m($net) : '-' }}</td>
                                        <td class="text-end fw-semibold">{{ $m($b->closing) }} @if ($b->low)<i class="bi bi-exclamation-triangle-fill text-danger" title="@lang('Below the lowest balance to keep')"></i>@endif</td>
                                    </tr>
                                @endforeach
                                @if ($forecast['later']['in'] > 0.005 || $forecast['later']['out'] > 0.005)
                                    <tr class="text-muted"><td>@lang('After :d', ['d' => \Carbon\Carbon::parse($end)->format('d M Y')])</td><td class="text-end">{{ $m($forecast['later']['in']) }}</td><td class="text-end">{{ $m($forecast['later']['out']) }}</td><td colspan="2"></td></tr>
                                @endif
                                </tbody>
                            </table>
                        </div>
                        @if ($min > 0)
                            <div class="form-text">@lang('Rows in red end below the lowest balance to keep: BDT :a.', ['a' => $m($min)])</div>
                        @endif
                    </div>
                </div>

                {{-- ------------------------------------------------ items due soon --}}
                <div class="card mt-3" id="treasury-items">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-list-check"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Due in the Next 4 Weeks')</h5>
                                <div class="erp-sub">@lang('Late items first. :n item(s) in the whole forecast.', ['n' => $items->count()])</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($soon->isEmpty())
                            <div class="text-muted small">@lang('Nothing falls due in the next 4 weeks.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle small mb-0">
                                    <thead class="table-light"><tr><th class="text-start">@lang('Date')</th><th class="text-start">@lang('What')</th><th class="text-start">@lang('Party')</th><th class="text-end">@lang('Amount')</th><th class="text-end">@lang('Chance')</th><th class="text-end">@lang('Expected BDT')</th></tr></thead>
                                    <tbody>
                                    @foreach ($soon as $i)
                                        @php $late = $i->date < now()->toDateString(); @endphp
                                        <tr>
                                            <td class="text-nowrap text-start">{{ \Carbon\Carbon::parse($i->date)->format('d M Y') }} @if ($late)<span class="badge bg-warning text-dark">@lang('Late')</span>@endif</td>
                                            <td class="text-start" style="white-space:normal">
                                                <i class="bi {{ $kinds[$i->kind ?? ''] ?? 'bi-dot' }} {{ $i->dir === 'in' ? 'text-success' : 'text-danger' }}"></i>
                                                {{ $i->kind }}:
                                                @if ($i->url)<a href="{{ $i->url }}">{{ $i->ref }}</a>@else{{ $i->ref }}@endif
                                            </td>
                                            <td class="text-start" style="white-space:normal">{{ $i->party ?: '-' }}</td>
                                            <td class="text-end text-nowrap">{{ $i->currency }} {{ $m($i->amount) }}</td>
                                            <td class="text-end">{{ (float) $i->probability }}%</td>
                                            <td class="text-end fw-semibold {{ $i->dir === 'in' ? 'text-success' : 'text-danger' }}">{{ $i->dir === 'in' ? '+' : '-' }}{{ $m($i->expected) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                {{-- ------------------------------------------------ positions --}}
                <div class="card" id="treasury-positions">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-bank"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Cash and Bank Accounts')</h5>
                                <div class="erp-sub">@lang('Balances from the books today.')</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse ($positions as $p)
                            <div class="d-flex justify-content-between gap-2 py-1 border-bottom small">
                                <div style="min-width:0">
                                    <div class="fw-semibold text-truncate">{{ $p->title }}</div>
                                    <div class="text-muted text-truncate">{{ $p->bank ?: __($p->type) }}@if (! $p->linked) · <span class="text-warning">@lang('no ledger linked')</span>@endif</div>
                                </div>
                                <div class="text-end text-nowrap">
                                    <div class="fw-semibold {{ $p->balance < 0 ? 'text-danger' : '' }}">{{ $p->currency }} {{ $m($p->balance) }}</div>
                                    @if ($p->foreign)<div class="text-muted">BDT {{ $m($p->value) }} @ {{ rtrim(rtrim(number_format($p->rate, 4), '0'), '.') }}</div>@endif
                                </div>
                            </div>
                        @empty
                            <div class="text-muted small">@lang('No active cash or bank account.')</div>
                        @endforelse
                        @if ($byCurrency->count() > 1)
                            <div class="mt-2 small">
                                @foreach ($byCurrency as $cur => $t)
                                    <span class="badge bg-light text-dark border me-1">{{ $cur }} {{ $m($t['balance']) }}</span>
                                @endforeach
                            </div>
                        @endif
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            @if (adminCan('admin.account.index'))<a href="{{ route('admin.account.index') }}" class="btn btn-outline-primary btn-sm">@lang('Accounts')</a>@endif
                            @if (adminCan('admin.accounttransfer.create'))<a href="{{ route('admin.accounttransfer.create') }}" class="btn btn-outline-primary btn-sm">@lang('Move Money Between Accounts')</a>@endif
                            @if (adminCan('admin.cashforecast.index'))<a href="{{ route('admin.cashforecast.index') }}" class="btn btn-outline-secondary btn-sm">@lang('Forecast Lines')</a>@endif
                        </div>
                    </div>
                </div>

                {{-- ------------------------------------------------ settings --}}
                <div class="card mt-3" id="treasury-settings">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-sliders"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Budget and Treasury Settings')</h5>
                                <div class="erp-sub">@lang('Changes are kept in the audit log.')</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (adminCan('admin.treasury.settings'))
                            <form method="POST" action="{{ route('admin.treasury.settings') }}">
                                @csrf
                                @foreach (Budget::SETTINGS as $key => [$label, $rules])
                                    @php $field = str_replace('.', '_', $key); @endphp
                                    <div class="mb-2">
                                        <label class="form-label small mb-1" for="{{ $field }}">{{ __($label) }}</label>
                                        @if ($key === 'budget.control')
                                            <select class="form-select form-select-sm @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}">
                                                @foreach (Budget::CONTROLS as $k => $v)<option value="{{ $k }}" @selected(old($field, $settings[$key]) === $k)>{{ __($v) }}</option>@endforeach
                                            </select>
                                            <div class="form-text">@lang('Checks an expense against approved budgets for its ledger, branch and department, to the end of the expense\'s month.')</div>
                                            <div class="form-text">খরচ সেভ করার সময় অনুমোদিত বাজেটের সাথে মেলানো হয় (লেজার, ব্রাঞ্চ ও ডিপার্টমেন্ট অনুযায়ী, ওই মাস পর্যন্ত)। Warn দিলে খরচ সেভ হবে কিন্তু সতর্কবার্তা দেখাবে; Block দিলে বাজেটের বেশি হলে খরচ সেভ হবে না।</div>
                                        @else
                                            @php
                                                $mn = collect($rules)->first(fn ($r) => str_starts_with($r, 'min:'));
                                                $mx = collect($rules)->first(fn ($r) => str_starts_with($r, 'max:'));
                                            @endphp
                                            <input type="number" step="{{ in_array('integer', $rules) ? 1 : '0.01' }}" min="{{ substr($mn, 4) }}" max="{{ substr($mx, 4) }}" class="form-control form-control-sm @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $settings[$key]) }}">
                                        @endif
                                        @error($field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                @endforeach
                                <button class="btn btn-primary btn-sm mt-2"><i class="bi bi-check2"></i> @lang('Save Settings')</button>
                            </form>
                        @else
                            <ul class="small mb-0 ps-3">
                                @foreach (Budget::SETTINGS as $key => [$label])
                                    <li>{{ __($label) }}: <strong>{{ $key === 'budget.control' ? __(Budget::CONTROLS[$settings[$key]] ?? $settings[$key]) : $settings[$key] }}</strong></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
