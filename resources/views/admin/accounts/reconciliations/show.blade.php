@extends('admin.layouts.app', ['title' => 'Reconciliation Worksheet'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@push('breadcrumb-plugins')
    <a href="{{ route('admin.reconciliation.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> @lang('All reconciliations')
    </a>
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $money  = fn ($v) => number_format((float) $v, 2);
        $closed = $reconciliation->isClosed();
    @endphp

    @include('admin.orders.documents.errors')

    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-bank"></i></span><div><h5 class="erp-title">{{ $reconciliation->account?->title }}
                — {{ $reconciliation->statement_date->format('d M Y') }}</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-{{ $closed ? 'success' : 'warning text-dark' }}">
                    {{ $closed ? __('Agreed') : __('Open') }}
                </span>
                </div>
            @if ($closed && \App\Models\Role::hasPermission('admin.reconciliation.reopen'))
                <form action="{{ route('admin.reconciliation.reopen', $reconciliation->id) }}" method="POST"
                      onsubmit="return confirm('{{ __('Reopening releases these entries so they can be changed again. Continue?') }}')">
                    @csrf
                    <button class="btn btn-sm btn-outline-warning">
                        <i class="bi bi-unlock"></i> @lang('Reopen')
                    </button>
                </form>
            @endif
        </div>

        <div class="card-body">
            {{-- The sum, in the order a person reads it. --}}
            <div class="row justify-content-center">
                <div class="col-12 col-lg-8">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            <tr>
                                <th>@lang('Books balance to this date')</th>
                                <td class="text-end">{{ $money($sheet['books']) }}</td>
                            </tr>
                            <tr>
                                <th>
                                    @lang('Less: not yet on the statement')
                                    <small class="text-muted d-block">
                                        @lang('money received the bank has not shown, less cheques we wrote that nobody has presented')
                                    </small>
                                </th>
                                <td class="text-end">{{ $money(-$sheet['unticked']) }}</td>
                            </tr>
                            <tr class="table-active">
                                <th>@lang('= Should match the statement')</th>
                                <th class="text-end">{{ $money($sheet['should_match']) }}</th>
                            </tr>
                            <tr>
                                <th>@lang('Statement balance you typed')</th>
                                <td class="text-end">{{ $money($reconciliation->statement_balance) }}</td>
                            </tr>
                            <tr class="table-{{ $sheet['can_close'] ? 'success' : 'danger' }}">
                                <th>@lang('Difference')</th>
                                <th class="text-end fs-5">{{ $money($sheet['difference']) }}</th>
                            </tr>
                        </tbody>
                    </table>

                    @if ($sheet['can_close'])
                        <div class="alert alert-success mt-3 mb-0">
                            <i class="bi bi-check2-circle"></i>
                            @if ($closed)
                                @lang('This statement was agreed on')
                                {{ $reconciliation->closed_at->format('d M Y, h:i A') }}
                                {{ $reconciliation->closedby ? '— ' . $reconciliation->closedby->name : '' }}.
                                @lang('Its entries are frozen.')
                            @else
                                @lang('Everything agrees. Closing freezes these entries.')
                            @endif
                        </div>
                    @else
                        <div class="alert alert-warning mt-3 mb-0">
                            <i class="bi bi-exclamation-triangle"></i>
                            @lang('Keep ticking until the difference is nothing. If it will not come to nothing, the statement shows something the books do not — record it first.')
                        </div>
                    @endif

                    @if (!$closed && abs($sheet['drift']) >= 0.01)
                        <div class="alert alert-danger mt-3 mb-0">
                            <i class="bi bi-exclamation-octagon"></i>
                            @lang('The cash book and the account balance disagree by')
                            <strong>{{ $money($sheet['drift']) }}</strong>.
                            @lang('That is a problem in the books, not with the statement — this figure should be nothing.')
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('admin.reconciliation.update', $reconciliation->id) }}" method="POST" id="sheetForm">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                <h6 class="mb-0 me-auto">
                    @lang('Entries up to') {{ $reconciliation->statement_date->format('d M Y') }}
                    <small class="text-muted">({{ count($sheet['rows']) }})</small>
                </h6>
                @unless ($closed)
                    <div class="d-flex gap-2 align-items-end">
                        <div>
                            <label class="form-label mb-0 small" for="statement_balance">@lang('Statement balance')</label>
                            <input type="number" step="0.01" name="statement_balance" id="statement_balance"
                                   class="form-control form-control-sm text-end"
                                   value="{{ old('statement_balance', $reconciliation->statement_balance) }}" required>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="tickAll">@lang('Tick all')</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="tickNone">@lang('Clear')</button>
                    </div>
                @endunless
            </div>

            <div class="card-body table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead>
                        <tr>
                            <th style="width:3rem">@lang('On it')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Reference')</th>
                            <th>@lang('What it was')</th>
                            <th>@lang('Party')</th>
                            <th class="text-end">@lang('In')</th>
                            <th class="text-end">@lang('Out')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sheet['rows'] as $row)
                            @php $on = (int) $row->reconciliation_id === (int) $reconciliation->id; @endphp
                            <tr @class(['table-success' => $on])>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input js-tick" name="entries[]"
                                           value="{{ $row->id }}" id="entry_{{ $row->id }}"
                                           data-signed="{{ $row->signedAmount() }}"
                                           aria-label="@lang('On the statement')"
                                           @checked($on) @disabled($closed)>
                                </td>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($row->date)->format('d M Y') }}</td>
                                <td>
                                    {{ $row->invoice_no ?: $row->txt_no }}
                                    @if ($row->note)
                                        <small class="text-muted d-block">{{ \Illuminate\Support\Str::limit($row->note, 60) }}</small>
                                    @endif
                                </td>
                                <td><small>{{ $row->moduletype?->name ?: ('module ' . $row->module_id) }}</small></td>
                                <td>{{ $row->client?->company_name ?: $row->client?->name ?: '—' }}</td>
                                <td class="text-end">{{ $row->cdf_type === 'debit' ? '' : $money($row->amount) }}</td>
                                <td class="text-end">{{ $row->cdf_type === 'debit' ? $money($row->amount) : '' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted py-4" colspan="7">
                                    @lang('Nothing moved through this account up to that date')
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="table-active">
                            <th colspan="5" class="text-end">@lang('Ticked')</th>
                            <th class="text-end" id="tickedTotal" colspan="2">{{ $money($sheet['ticked']) }}</th>
                        </tr>
                        <tr>
                            <th colspan="5" class="text-end">@lang('Not ticked')</th>
                            <th class="text-end" id="untickedTotal" colspan="2">{{ $money($sheet['unticked']) }}</th>
                        </tr>
                        <tr>
                            <th colspan="5" class="text-end">@lang('Difference if you save now')</th>
                            <th class="text-end" id="liveDifference" colspan="2">{{ $money($sheet['difference']) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @unless ($closed)
                <div class="card-footer d-flex flex-wrap gap-2 align-items-center">
                    <input type="text" name="note" class="form-control" style="max-width:24rem" maxlength="500"
                           value="{{ old('note', $reconciliation->note) }}" placeholder="@lang('Note')"
                           aria-label="@lang('Note')">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> @lang('Save the ticks')
                    </button>
                </div>
            @endunless
        </div>
    </form>

    @unless ($closed)
        <form action="{{ route('admin.reconciliation.close', $reconciliation->id) }}" method="POST" class="mt-3">
            @csrf
            <button class="btn btn-success" @disabled(!$sheet['can_close'])>
                <i class="bi bi-lock"></i> @lang('Agree and close this statement')
            </button>
            @unless ($sheet['can_close'])
                <small class="text-muted d-block mt-1">
                    @lang('Save your ticks first; closing is only possible when the difference is nothing.')
                </small>
            @endunless
        </form>
    @endunless

    {{-- Statement lines matched to the ledger, export postings included (design 7.13). --}}
    @include('admin.finance.partials.statement-lines', ['reconciliation' => $reconciliation, 'closed' => $closed])
    </div>
@endsection

@push('script')
    @unless ($reconciliation->isClosed())
        <script>
            (function () {
                'use strict';

                // Mirrors App\Lib\Reconciliation. The server does the sum again
                // on save, and again before it will let the statement close.
                var books = {{ (float) $sheet['books'] }};
                var ticks = Array.prototype.slice.call(document.querySelectorAll('.js-tick'));
                var statement = document.getElementById('statement_balance');

                var money = function (v) {
                    return (Math.round((v || 0) * 100) / 100).toFixed(2)
                        .replace(/\B(?=(\d{3})+(?!\d))/, '');
                };

                function refresh() {
                    var ticked = 0, unticked = 0;

                    ticks.forEach(function (box) {
                        var signed = parseFloat(box.dataset.signed) || 0;
                        box.checked ? ticked += signed : unticked += signed;
                        box.closest('tr').classList.toggle('table-success', box.checked);
                    });

                    var shouldMatch = books - unticked;
                    var difference = (parseFloat(statement.value) || 0) - shouldMatch;

                    document.getElementById('tickedTotal').textContent = money(ticked);
                    document.getElementById('untickedTotal').textContent = money(unticked);

                    var cell = document.getElementById('liveDifference');
                    cell.textContent = money(difference);
                    cell.closest('tr').className = Math.abs(difference) < 0.01 ? 'table-success' : 'table-danger';
                }

                document.getElementById('tickAll').addEventListener('click', function () {
                    ticks.forEach(function (box) { box.checked = true; });
                    refresh();
                });
                document.getElementById('tickNone').addEventListener('click', function () {
                    ticks.forEach(function (box) { box.checked = false; });
                    refresh();
                });

                ticks.forEach(function (box) { box.addEventListener('change', refresh); });
                statement.addEventListener('input', refresh);
                refresh();
            })();
        </script>
    @endunless
@endpush
