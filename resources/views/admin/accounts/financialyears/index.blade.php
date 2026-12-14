@extends('admin.layouts.app', ['title' => 'Financial Years'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @include('admin.orders.documents.errors')

    <div class="row g-3 mb-3">
        @foreach ([
            ['Current Year', $current?->name ?? __('None'), $current ? 'primary' : 'danger', 'bi-calendar-check', $current ? $current->range() : __('today falls outside every year')],
            ['Open Years', $openCount, $openCount ? 'success' : 'secondary', 'bi-unlock', __('accepting entries')],
            ['Closed Years', $rows->count() - $openCount, 'secondary', 'bi-lock-fill', __('locked against posting')],
            ['Books Open On', $opening ? date('d M Y', strtotime($opening)) : '—', 'info', 'bi-flag', __('nothing may be dated earlier')],
        ] as [$label, $value, $tone, $icon, $hint])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted small">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $tone }}"></i></div>
                        <div class="fs-5 fw-bold text-{{ $tone }}">{{ $value }}</div>
                        <small class="text-muted">{{ $hint }}</small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if (!$current)
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-octagon"></i>
            @lang("Today's date falls outside every financial year, so new transactions will be refused. Add the year that covers today.")
        </div>
    @endif

    @if ($orphans)
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            <strong>{{ $orphans }}</strong>
            @lang('recorded transaction(s) are dated outside every financial year, so no report will include them. Widen a year or add the missing one.')
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-calendar-range"></i></span><div><h5 class="erp-title">@lang('Financial Years')</h5></div></div>
            <button type="button" class="btn btn-sm btn-success" id="addYear"
                    data-bs-toggle="modal" data-bs-target="#yearModal">
                <i class="bi bi-plus-lg"></i> @lang('Add Year')
            </button>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle years">
                    <thead>
                        <tr>
                            <th class="text-end">@lang('Action')</th>
                            <th>@lang('Year')</th>
                            <th>@lang('Period')</th>
                            <th>@lang('Status')</th>
                            <th class="text-end">@lang('Money In')</th>
                            <th class="text-end">@lang('Money Out')</th>
                            <th class="text-center">@lang('Records')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            @php $year = $row['year']; $sum = $row['summary']; @endphp
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @if ($year->isClosed())
                                                <li>
                                                    <button type="button" class="dropdown-item js-year-action"
                                                        data-action="{{ route('admin.financialyear.reopen', $year->id) }}"
                                                        data-title="@lang('Reopen') {{ $year->name }}"
                                                        data-body="@lang('Entries may be dated inside this year again, and its closing entry is removed. Super admin only — do this only to correct something; a year that has been reported on should stay closed.')"
                                                        data-confirm="@lang('Reopen Year')" data-tone="success"><i class="bi bi-unlock"></i> @lang('Reopen')</button>
                                                </li>
                                            @else
                                                <li>
                                                    <button type="button" class="dropdown-item js-edit"
                                                        data-name="{{ $year->name }}" data-start="{{ $year->start_date->format('Y-m-d') }}"
                                                        data-end="{{ $year->end_date->format('Y-m-d') }}" data-note="{{ $year->note }}"
                                                        data-action="{{ route('admin.financialyear.update', $year->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</button>
                                                </li>
                                                <li>
                                                    <button type="button" class="dropdown-item js-year-action"
                                                        data-action="{{ route('admin.financialyear.close', $year->id) }}"
                                                        data-title="@lang('Close') {{ $year->name }}"
                                                        data-body="@lang('Closing runs the year-end checklist and moves the year\'s profit into retained earnings. Nothing can be dated inside this year once it is closed — no payment, expense, salary or correction. It holds') {{ $sum['rows'] }} @lang('ledger rows,') {{ $money($sum['credit']) }} @lang('in and') {{ $money($sum['debit']) }} @lang('out.')"
                                                        data-confirm="@lang('Close Year')" data-tone="warning"><i class="bi bi-lock"></i> @lang('Close')</button>
                                                </li>
                                                @if (!$sum['rows'] && !$sum['orders'] && !$sum['purchases'] && !$sum['expenses'])
                                                    <li>
                                                        <button type="button" class="dropdown-item text-danger confirmationBtn"
                                                            data-question="@lang('Remove this financial year?')"
                                                            data-action="{{ route('admin.financialyear.destroy', $year->id) }}"><i class="bi bi-trash"></i> @lang('Remove')</button>
                                                    </li>
                                                @endif
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $year->name }}</strong>
                                    @if ($year->isCurrent())
                                        <span class="badge bg-primary">@lang('Current')</span>
                                    @endif
                                    @if ($year->note)
                                        <small class="d-block text-muted">{{ $year->note }}</small>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $year->range() }}</td>
                                <td>
                                    <span class="badge bg-{{ $year->isClosed() ? 'secondary' : 'success' }}">
                                        <i class="bi {{ $year->isClosed() ? 'bi-lock-fill' : 'bi-unlock' }}"></i> {{ __($year->status) }}
                                    </span>
                                    @if ($year->isClosed() && $year->closed_at)
                                        <small class="d-block text-muted">
                                            {{ $year->closed_at->format('d M Y') }}
                                            @if ($year->closedBy)— {{ $year->closedBy->name ?? $year->closedBy->username }}@endif
                                        </small>
                                    @endif
                                </td>
                                <td class="text-end">{{ $money($sum['credit']) }}</td>
                                <td class="text-end">{{ $money($sum['debit']) }}</td>
                                <td class="text-center text-nowrap">
                                    <small class="text-muted">
                                        {{ $sum['rows'] }} @lang('ledger')
                                        @if ($sum['orders']) · {{ $sum['orders'] }} @lang('sales') @endif
                                        @if ($sum['purchases']) · {{ $sum['purchases'] }} @lang('purchases') @endif
                                        @if ($sum['expenses']) · {{ $sum['expenses'] }} @lang('expenses') @endif
                                    </small>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">@lang('No financial year yet')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mb-3">{{ $pager->links() }}</div>

            <div class="alert alert-light border mb-0">
                <i class="bi bi-info-circle"></i>
                @lang('A date in a closed year is refused everywhere money is recorded. A date past the last year creates the next one automatically, following the same pattern; a date before the books open is refused, because that money belongs in the opening balances.')
            </div>
        </div>
    </div>

    {{-- One form for adding and editing. --}}
    <div class="modal fade" id="yearModal" tabindex="-1" aria-labelledby="yearModalTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="yearForm" action="{{ route('admin.financialyear.store') }}">
                @csrf
                <input type="hidden" name="_method" value="POST" id="yearMethod">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title" id="yearModalTitle">@lang('Add Year')</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="y_name">@lang('Name') <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="y_name" class="form-control" required maxlength="60">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="y_start">@lang('Start Date') <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" id="y_start" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="y_end">@lang('End Date') <span class="text-danger">*</span></label>
                                <input type="date" name="end_date" id="y_end" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="y_note">@lang('Note')</label>
                                <input type="text" name="note" id="y_note" class="form-control" maxlength="500">
                            </div>
                            <div class="col-12">
                                <small class="text-muted">@lang('Years may not overlap, and one may not run longer than 18 months.')</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> @lang('Save')</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Closing and reopening both run through here, so the consequence is always spelled out. --}}
    <div class="modal fade" id="yearActionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="yearActionForm" action="">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title" id="yearActionTitle"></h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                    </div>
                    <div class="modal-body"><p class="mb-0" id="yearActionBody"></p></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                        <button type="submit" class="btn btn-warning" id="yearActionConfirm"></button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection

@push('script')
    <script>
        (function () {
            'use strict';

            var el = function (id) { return document.getElementById(id); };
            var form = el('yearForm');
            var storeUrl = @json(route('admin.financialyear.store'));
            var next = @json(['name' => $nextName, 'start' => $nextStart, 'end' => $nextEnd]);

            el('addYear').addEventListener('click', function () {
                form.reset();
                form.action = storeUrl;
                el('yearMethod').value = 'POST';
                el('yearModalTitle').textContent = @json(__('Add Year'));
                el('y_name').value = next.name;
                el('y_start').value = next.start;
                el('y_end').value = next.end;
            });

            document.querySelectorAll('.js-edit').forEach(function (button) {
                button.addEventListener('click', function () {
                    var d = button.dataset;
                    form.action = d.action;
                    el('yearMethod').value = 'PUT';
                    el('yearModalTitle').textContent = @json(__('Edit Year')) + ' — ' + d.name;
                    el('y_name').value = d.name;
                    el('y_start').value = d.start;
                    el('y_end').value = d.end;
                    el('y_note').value = d.note || '';

                    new bootstrap.Modal(el('yearModal')).show();
                });
            });

            document.querySelectorAll('.js-year-action').forEach(function (button) {
                button.addEventListener('click', function () {
                    var d = button.dataset;
                    el('yearActionForm').action = d.action;
                    el('yearActionTitle').textContent = d.title;
                    el('yearActionBody').textContent = d.body;
                    el('yearActionConfirm').textContent = d.confirm;
                    el('yearActionConfirm').className = 'btn btn-' + (d.tone || 'warning');

                    new bootstrap.Modal(el('yearActionModal')).show();
                });
            });
        })();
    </script>
@endpush
