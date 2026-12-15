@extends('admin.layouts.app', ['title' => 'Who Holds Which Asset'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@push('style')
    <style>@media print { .no-print, .navbar-wrapper, .sidebar, .sidebar-menu, footer { display: none !important; } .body-wrapper { margin: 0 !important; padding: 0 !important; } }</style>
@endpush
@section('panel')
    @include('report.inc.print_frame', ['title' => 'Who Holds Which Asset', 'period' => \App\Lib\ReportFormat::period(null, now()->toDateString())])
    @php
        use App\Support\Hr;
        use Carbon\Carbon;
        $leavers = $rows->filter(fn ($r) => $r->employee_status !== 'Active');
        $cards = [
            ['Assets Out', number_format($rows->sum('qty')), __(':n handovers open', ['n' => $rows->count()]), 'bi-box-arrow-right', 'primary'],
            ['Value Out (BDT)', number_format($rows->sum('value'), 2), __('At purchase price'), 'bi-cash-stack', 'info'],
            ['People Holding', $groups->count(), $leavers->count() ? __(':n handovers with people no longer active', ['n' => $leavers->count()]) : __('All are active staff'), 'bi-people', $leavers->count() ? 'danger' : 'success'],
            ['Asset Records', number_format((int) ($inStore->n ?? 0)), __('Active, not disposed: :q units in all', ['q' => number_format((int) ($inStore->q ?? 0))]), 'bi-archive', 'secondary'],
        ];
        $openReturn = old('custody_id');
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')

        <div class="card mt-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-list-check"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Who Holds Which Asset')</h5>
                        <div class="erp-sub">@lang('Assets given out and not yet returned, by person. As of :d.', ['d' => now()->format('d M Y h:i A')])</div>
                    </div>
                </div>
                <div class="d-flex gap-2 no-print">
                    @include('admin.board.partials.views', ['code' => 'hrdesk.custody'])
                    @if (adminCan('admin.assetcustody.create'))<a class="btn btn-outline-primary btn-sm" href="{{ route('admin.assetcustody.create') }}"><i class="bi bi-box-arrow-right"></i> @lang('Give Asset')</a>@endif
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> @lang('Print')</button>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end mb-3 no-print">
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="f-employee">@lang('Employee')</label>
                        <select id="f-employee" name="employee_id" class="form-select form-select-sm @error('employee_id') is-invalid @enderror">
                            <option value="">@lang('All')</option>
                            @foreach ($employees as $e)<option value="{{ $e->id }}" @selected(($filters['employee_id'] ?? '') == $e->id)>{{ $e->name }} ({{ $e->emp_id }}){{ $e->status !== 'Active' ? ' · ' . __($e->status) : '' }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1" for="f-branch">@lang('Branch')</label>
                        <select id="f-branch" name="branch_id" class="form-select form-select-sm">
                            <option value="">@lang('All')</option>
                            @foreach ($branches as $b)<option value="{{ $b->id }}" @selected(($filters['branch_id'] ?? '') == $b->id)>{{ $b->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1" for="f-dept">@lang('Department')</label>
                        <select id="f-dept" name="department_id" class="form-select form-select-sm">
                            <option value="">@lang('All')</option>
                            @foreach ($departments as $d)<option value="{{ $d->id }}" @selected(($filters['department_id'] ?? '') == $d->id)>{{ $d->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1" for="f-cc">@lang('Cost Center')</label>
                        <select id="f-cc" name="cost_center_id" class="form-select form-select-sm">
                            <option value="">@lang('All')</option>
                            @foreach ($costCenters as $c)<option value="{{ $c->id }}" @selected(($filters['cost_center_id'] ?? '') == $c->id)>{{ $c->code }} {{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1" for="f-search">@lang('Asset or person')</label>
                        <input id="f-search" type="text" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="@lang('Code, name, ID')">
                    </div>
                    <div class="col-md-1 d-flex gap-1">
                        <button class="btn btn-primary btn-sm w-100" title="@lang('Filter')"><i class="bi bi-funnel"></i></button>
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.hrdesk.custody') }}" title="@lang('Clear')"><i class="bi bi-x-lg"></i></a>
                    </div>
                </form>

                @if ($rows->isEmpty())
                    <div class="text-center text-muted py-5"><i class="bi bi-inbox fs-2 d-block mb-2"></i>@lang('No asset is with anyone for this filter.')</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle small mb-0">
                            <thead class="table-light">
                            <tr><th>@lang('Asset')</th><th class="text-center">@lang('Qty')</th><th>@lang('Given On')</th><th>@lang('Kept At')</th><th>@lang('Condition')</th><th class="text-end">@lang('Value (BDT)')</th><th class="no-print"></th></tr>
                            </thead>
                            <tbody>
                            @foreach ($groups as $list)
                                @php $p = $list->first(); @endphp
                                <tr class="table-group-divider {{ $p->employee_status !== 'Active' ? 'table-danger' : 'table-light' }}">
                                    <td colspan="7" class="text-start fw-semibold">
                                        <a href="{{ route('admin.employee.show', $p->employee_id) }}">{{ $p->employee_name }}</a>
                                        <span class="text-muted fw-normal">{{ $p->emp_id }} · {{ $p->designation ?: '-' }} · {{ $p->department_name ?: __('No department') }}{{ $p->branch_name ? ' · ' . $p->branch_name : '' }}</span>
                                        @if ($p->employee_status !== 'Active')<span class="badge bg-danger ms-1">@lang($p->employee_status): @lang('take these back')</span>@endif
                                        <span class="float-end fw-normal">{{ trans_choice(':n item|:n items', $list->sum('qty'), ['n' => $list->sum('qty')]) }} · BDT {{ number_format($list->sum('value'), 2) }}</span>
                                    </td>
                                </tr>
                                @foreach ($list as $r)
                                    <tr>
                                        <td class="text-start ps-3"><a href="{{ route('admin.asset.show', $r->asset_id) }}">{{ $r->asset_code }}</a> {{ $r->asset_title }}@if ($r->purpose)<div class="text-muted">{{ $r->purpose }}</div>@endif</td>
                                        <td class="text-center">{{ $r->qty }}</td>
                                        <td class="text-nowrap text-start">{{ Carbon::parse($r->given_on)->format('d M Y') }}<div class="text-muted">{{ trans_choice(':n day|:n days', $r->days, ['n' => $r->days]) }}</div></td>
                                        <td class="text-start">{{ $r->location ?: '-' }}</td>
                                        <td class="text-start">{{ Hr::label(Hr::CONDITIONS, $r->condition_out) }}</td>
                                        <td class="text-end">{{ number_format($r->value, 2) }}</td>
                                        <td class="text-end no-print text-nowrap">
                                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.assetcustody.show', $r->id) }}" title="@lang('View')"><i class="bi bi-eye"></i></a>
                                            @if (adminCan('admin.hrdesk.return'))
                                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#ret-{{ $r->id }}"><i class="bi bi-box-arrow-in-left"></i> @lang('Take Back')</button>
                                            @endif
                                        </td>
                                    </tr>
                                    @if (adminCan('admin.hrdesk.return'))
                                        <tr class="no-print"><td colspan="7" class="p-0 border-0">
                                            <form method="POST" action="{{ route('admin.hrdesk.return', $r->id) }}" id="ret-{{ $r->id }}" class="collapse {{ (string) $openReturn === (string) $r->id ? 'show' : '' }} bg-light p-2 border-bottom">
                                                @csrf
                                                <input type="hidden" name="custody_id" value="{{ $r->id }}">
                                                @php $mine = (string) $openReturn === (string) $r->id; @endphp
                                                <div class="row g-2 align-items-end">
                                                    <div class="col-md-3">
                                                        <label class="form-label small mb-1">@lang('Returned On') <span class="text-danger">*</span></label>
                                                        <input type="date" name="returned_on" required min="{{ substr($r->given_on, 0, 10) }}" max="{{ now()->toDateString() }}" value="{{ $mine ? old('returned_on') : now()->toDateString() }}" class="form-control form-control-sm {{ $mine && $errors->has('returned_on') ? 'is-invalid' : '' }}">
                                                        @if ($mine) @error('returned_on')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label small mb-1">@lang('Condition on Return') <span class="text-danger">*</span></label>
                                                        <select name="condition_in" required class="form-select form-select-sm {{ $mine && $errors->has('condition_in') ? 'is-invalid' : '' }}">
                                                            @foreach (Hr::RETURN_CONDITIONS as $k => $v)<option value="{{ $k }}" @selected(($mine ? old('condition_in') : $r->condition_out) === $k)>@lang($v)</option>@endforeach
                                                        </select>
                                                        @if ($mine) @error('condition_in')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label small mb-1">@lang('Note')</label>
                                                        <input type="text" name="return_note" maxlength="191" value="{{ $mine ? old('return_note') : '' }}" class="form-control form-control-sm" placeholder="@lang('Damage, missing charger, etc.')">
                                                    </div>
                                                    <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">@lang('Save Return')</button></div>
                                                </div>
                                            </form>
                                        </td></tr>
                                    @endif
                                @endforeach
                            @endforeach
                            </tbody>
                            <tfoot class="table-light fw-semibold">
                            <tr><td class="text-start">@lang('Total')</td><td class="text-center">{{ $rows->sum('qty') }}</td><td colspan="3"></td><td class="text-end">{{ number_format($rows->sum('value'), 2) }}</td><td class="no-print"></td></tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
