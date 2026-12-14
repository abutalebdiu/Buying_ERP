@extends('admin.layouts.app', ['title' => 'Provident Fund Members'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
            <x-stat-card label="Fund Balance" :value="$fundTotal" money
                         icon="bi-safe" hint="Held for all members" />
        </div>
        <div class="col-12 col-md-4">
            <x-stat-card label="Contributing Members" :value="$members->where('pf_eligible', true)->count()"
                         tone="info" icon="bi-people" hint="Enrolled and past the qualifying period" />
        </div>
        <div class="col-12 col-md-4">
            <x-stat-card label="Monthly Inflow" money tone="success" icon="bi-arrow-down-circle"
                         :value="$members->where('pf_eligible', true)->sum(fn ($m) => $m->pf_own_share + $m->pf_company)"
                         hint="Both shares together" />
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">@lang('Provident Fund Members')</h5></div></div>

            <a href="{{ route('admin.providentfund.opening') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-box-arrow-in-down"></i> @lang('Opening Balance')
            </a>
            <a href="{{ route('admin.providentfund.profit') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-percent"></i> @lang('Credit Profit')
            </a>
            <a href="{{ route('admin.providentfund.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-journal-text"></i> @lang('Fund Ledger')
            </a>
            <a href="{{ route('admin.providentfund.setting') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-sliders"></i> @lang('Rules')
            </a>
        </div>

        <div class="card-body">
            <form action="{{ route('admin.providentfund.members') }}" method="GET" class="row g-2 mb-3">
                <div class="col-12 col-md-4">
                    <input type="text" name="search" class="form-control" aria-label="{{ __('Search employees') }}" value="{{ request('search') }}"
                           placeholder="{{ __('Employee name or ID') }}">
                </div>
                <div class="col-12 col-md-4">
                    <select name="department_id" class="form-select" aria-label="{{ __('Department') }}">
                        <option value="">@lang('All Departments')</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(request('department_id') == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> @lang('Search')</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Employee ID')</th>
                            <th>@lang('Employee')</th>
                            <th>@lang('Department')</th>
                            <th>@lang('Join Date')</th>
                            <th>@lang('Status')</th>
                            <th>@lang('Own Share / Month')</th>
                            <th>@lang('Company / Month')</th>
                            <th>@lang('Fund Balance')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($members as $member)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.providentfund.statement', $member->id) }}"
                                                    class="dropdown-item"><i class="bi bi-journal-text"></i> {{ __('Statement') }}</a>
                                            </li>
                                            @if ($member->pf_balance > 0)
                                                <li>
                                                    <a href="{{ route('admin.providentfund.withdrawal', ['employee_id' => $member->id]) }}"
                                                        class="dropdown-item text-success"><i class="bi bi-cash-coin"></i> {{ __('Withdraw') }}</a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $member->emp_id }}</td>
                                <td>{{ $member->name }}</td>
                                <td>{{ optional($member->department)->name }}</td>
                                <td>{{ $member->joindate }}</td>
                                <td>
                                    @if ($member->status !== 'Active')
                                        <span class="badge bg-dark">@lang('Left / Inactive')</span>
                                    @elseif ($member->pf_allow !== 'Yes')
                                        <span class="badge bg-secondary">@lang('Not enrolled')</span>
                                    @elseif ($member->pf_eligible)
                                        <span class="badge bg-success">@lang('Contributing')</span>
                                    @else
                                        <span class="badge bg-warning text-dark">@lang('Qualifying')</span>
                                    @endif
                                </td>
                                <td class="num">
                                    {{ $member->pf_eligible ? number_format($member->pf_own_share, 2) : '—' }}
                                </td>
                                <td class="num">
                                    {{ $member->pf_eligible ? number_format($member->pf_company, 2) : '—' }}
                                </td>
                                <td class="num fw-semibold">{{ number_format($member->pf_balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No employee matched.')</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="9" class="text-end">@lang('Total Held')</td>
                            <td class="num">{{ number_format($fundTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="form-text">
                @lang('“Qualifying” means the employee is enrolled but has not yet completed the required service — see Rules.')
            </div>
        </div>
    </div>
    </div>
@endsection
