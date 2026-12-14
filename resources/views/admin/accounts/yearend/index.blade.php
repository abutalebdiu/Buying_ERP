@extends('admin.layouts.app', ['title' => 'Year End Closing'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @include('admin.orders.documents.errors')

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-lock"></i></span><div><h5 class="erp-title">@lang('Year End Closing')</h5></div></div>
            <form method="GET" class="d-flex gap-2">
                <label class="visually-hidden" for="year_id">@lang('Financial Year')</label>
                <select name="year_id" id="year_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach ($years as $option)
                        <option value="{{ $option->id }}" @selected($option->id === $year->id)>
                            {{ $option->name }} — {{ __($option->status) }}
                        </option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-sm btn-primary">@lang('Go')</button></noscript>
            </form>
            <a href="{{ route('admin.yearend.statement', $year->id) }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-file-earmark-text"></i> @lang('Closing Statement')
            </a>
        </div>

        <div class="card-body">
            @if ($year->isClosed())
                <div class="alert alert-secondary">
                    <i class="bi bi-lock-fill"></i>
                    <strong>{{ $year->name }}</strong> @lang('was closed on')
                    {{ optional($year->closed_at)->format('d M Y') }}.
                    @if ($closing)
                        @lang('Its closing entry is')
                        <a href="{{ route('admin.journal.show', $closing->id) }}" class="alert-link">{{ $closing->entry_no }}</a>.
                    @endif
                    @lang('Nothing can be dated inside it.')
                </div>
            @endif

            <h6 class="mb-2">@lang('Before closing')</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle checklist">
                    <tbody>
                        @foreach ($checklist as $item)
                            @php $ok = $item['count'] === 0; @endphp
                            <tr class="{{ $ok ? '' : ($item['blocking'] ? 'table-danger' : 'table-warning') }}">
                                <td style="width:36px" class="text-center">
                                    <i class="bi bi-{{ $ok ? 'check-circle-fill text-success' : ($item['blocking'] ? 'x-circle-fill text-danger' : 'exclamation-triangle-fill text-warning') }}"></i>
                                </td>
                                <td style="white-space: normal">
                                    {{ __($item['label']) }}
                                    <small class="d-block text-muted">{{ __($item['detail']) }}</small>
                                </td>
                                <td class="text-end" style="width:90px">
                                    @if (!$ok)<span class="badge bg-{{ $item['blocking'] ? 'danger' : 'warning text-dark' }}">{{ $item['count'] }}</span>@endif
                                </td>
                                <td style="width:110px">
                                    <small class="text-muted">{{ $item['blocking'] ? __('Must fix') : __('Worth knowing') }}</small>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h6 class="mb-0"><i class="bi bi-journal-check"></i>
                @lang('The closing entry') — {{ $year->name }}</h6>
        </div>
        <div class="card-body">
            @if (!$preview['lines'])
                <p class="text-muted mb-0">@lang('There is no income or expense in this year, so there is nothing to close.')</p>
            @else
                <p>
                    @lang('Every income and expense account is emptied into')
                    <strong>3300 @lang('Retained Earnings')</strong>,
                    @lang('leaving') <strong>{{ $money(abs($preview['profit'])) }}</strong>
                    @lang($preview['profit'] >= 0 ? 'of profit' : 'of loss') @lang('for the year.')
                    @lang('Balance sheet accounts are not touched — they carry on by nature.')
                </p>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle closing">
                        <thead>
                            <tr>
                                <th style="width:90px">@lang('Code')</th>
                                <th>@lang('Account')</th>
                                <th class="text-end" style="width:150px">@lang('Debit')</th>
                                <th class="text-end" style="width:150px">@lang('Credit')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lines as $line)
                                <tr class="{{ $line['code'] === '3300' ? 'table-active fw-semibold' : '' }}">
                                    <td><code>{{ $line['code'] }}</code></td>
                                    <td style="white-space: normal">{{ $line['name'] }}</td>
                                    <td class="text-end">{{ $line['debit'] > 0 ? $money($line['debit']) : '' }}</td>
                                    <td class="text-end">{{ $line['credit'] > 0 ? $money($line['credit']) : '' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">@lang('Nothing to close: no income or expense in this year')</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="text-end">@lang('Total')</th>
                                <th class="text-end">{{ $money(array_sum(array_column($preview['lines'], 'debit'))) }}</th>
                                <th class="text-end">{{ $money(array_sum(array_column($preview['lines'], 'credit'))) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>

        <div class="card-footer">
            @if ($year->isClosed())
                @if (auth('admin')->id() === 1)
                    <form method="POST" action="{{ route('admin.yearend.reopen', $year->id) }}"
                          onsubmit="return confirm('@lang('Reopen this year and delete its closing entry?')')">
                        @csrf
                        <button class="btn btn-outline-warning">
                            <i class="bi bi-unlock"></i> @lang('Reopen Year')
                        </button>
                        <small class="text-muted ms-2">
                            @lang('The closing entry is deleted, so a second close cannot count the same profit twice.')
                        </small>
                    </form>
                @else
                    <small class="text-muted">@lang('Only the super admin can reopen a closed year.')</small>
                @endif
            @elseif ($blockers)
                <div class="alert alert-danger mb-0">
                    <i class="bi bi-exclamation-octagon"></i>
                    @lang('This year cannot be closed until these are put right:')
                    <strong>{{ collect($blockers)->map(fn ($b) => __($b['label']))->implode(', ') }}</strong>.
                </div>
            @elseif (!$preview['lines'])
                <small class="text-muted">@lang('Nothing to close.')</small>
            @else
                <form method="POST" action="{{ route('admin.yearend.close', $year->id) }}">
                    @csrf
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="confirm" value="1" id="confirmClose" required>
                        <label class="form-check-label" for="confirmClose">
                            @lang('I understand that after this, nothing can be dated inside') {{ $year->name }}.
                        </label>
                    </div>
                    @if ($warnings)
                        <p class="small text-muted">
                            <i class="bi bi-exclamation-triangle text-warning"></i>
                            @lang('Still outstanding, but not blocking:')
                            {{ collect($warnings)->map(fn ($w) => __($w['label']) . ' (' . $w['count'] . ')')->implode(', ') }}.
                        </p>
                    @endif
                    <button class="btn btn-danger"><i class="bi bi-lock-fill"></i> @lang('Close') {{ $year->name }}</button>
                </form>
            @endif
        </div>
    </div>
    </div>
@endsection

@push('style')
    <style>
        .closing tfoot th { background: rgba(127, 127, 127, .12); }
        .closing code, .checklist code { font-size: .82rem; }
    </style>
@endpush
