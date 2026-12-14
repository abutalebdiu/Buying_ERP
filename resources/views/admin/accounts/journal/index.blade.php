@extends('admin.layouts.app', ['title' => 'Journal'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/table-sort.css') }}">
    <script src="{{ assetv('assets/admin/js/table-sort.js') }}" defer></script>
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @include('admin.orders.documents.errors')

    <div class="row g-3 mb-3">
        @foreach ([
            ['Entries', number_format($totals['entries']), 'primary', 'bi-journal-text', __('in the journal')],
            ['Total Debit', $money($totals['debit']), 'info', 'bi-arrow-down-left', __('every debit line')],
            ['Total Credit', $money($totals['credit']), 'info', 'bi-arrow-up-right', __('every credit line')],
            ['Out of Balance', $money(abs($totals['off'])), $totals['off'] == 0 ? 'success' : 'danger', 'bi-scales',
                $totals['off'] == 0 ? __('debits equal credits') : __('the books do not balance')],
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

    @if ($totals['broken'])
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-octagon"></i>
            <strong>{{ $totals['broken'] }}</strong> @lang('entry(ies) do not balance on their own. That should be impossible — report it.')
        </div>
    @endif

    @if ($totals['unposted'])
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            <strong>{{ $totals['unposted'] }}</strong>
            @lang('cash book row(s) have no journal entry or disagree with theirs. Run') <code>php docs/tools/verify_journal.php</code>.
        </div>
    @endif

    @if ($totals['unmapped'])
        <div class="alert alert-warning">
            <i class="bi bi-question-circle"></i>
            @lang('Cash module(s)') <strong>{{ implode(', ', $totals['unmapped']) }}</strong>
            @lang('have no account in the mapping, so their movements are not journalised.')
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-journal-text"></i></span><div><h5 class="erp-title">@lang('Journal')</h5></div></div>
            @if (\App\Models\Role::hasPermission('admin.journal.create'))
                <a href="{{ route('admin.journal.create') }}" class="btn btn-sm btn-success">
                    <i class="bi bi-plus-lg"></i> @lang('Manual Entry')
                </a>
            @endif
        </div>

        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="f_from">@lang('From')</label>
                    <input type="date" name="from" id="f_from" class="form-control form-control-sm" value="{{ $filters['from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="f_to">@lang('To')</label>
                    <input type="date" name="to" id="f_to" class="form-control form-control-sm" value="{{ $filters['to'] ?? '' }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="f_account">@lang('Account')</label>
                    <select name="account" id="f_account" class="form-select form-select-sm">
                        <option value="">@lang('Any account')</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected(($filters['account'] ?? null) == $account->id)>
                                {{ $account->code }} — {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1" for="f_status">@lang('Status')</label>
                    <select name="status" id="f_status" class="form-select form-select-sm">
                        <option value="">@lang('All')</option>
                        @foreach (['Posted', 'Reversed', 'Reversal'] as $option)
                            <option value="{{ $option }}" @selected(($filters['status'] ?? null) === $option)>{{ __($option) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-8 col-md-2">
                    <label class="form-label small mb-1" for="f_search">@lang('Search')</label>
                    <input type="search" name="search" id="f_search" class="form-control form-control-sm"
                           value="{{ $filters['search'] ?? '' }}" placeholder="@lang('Number or narration')">
                </div>
                <div class="col-4 col-md-1 d-flex align-items-end">
                    <button class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel"></i></button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle journal">
                    <thead>
                        <tr>
                            <th class="text-end">@lang('Action')</th>
                            <th>@lang('Entry')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Narration')</th>
                            <th>@lang('Accounts')</th>
                            <th class="text-end">@lang('Amount')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $entry)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.journal.show', $entry->id) }}" class="dropdown-item"><i class="bi bi-eye"></i> @lang('View')</a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <a href="{{ route('admin.journal.show', $entry->id) }}"><code>{{ $entry->entry_no }}</code></a>
                                    @if ($entry->is_manual)
                                        <span class="badge bg-info-subtle text-info-emphasis border">@lang('Manual')</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $entry->date->format('d M Y') }}</td>
                                <td style="white-space: normal; min-width: 220px">
                                    {{ $entry->narration }}
                                    @if ($entry->moduletype)
                                        <small class="d-block text-muted">{{ $entry->moduletype->name }}</small>
                                    @endif
                                </td>
                                <td style="white-space: normal; min-width: 200px">
                                    @foreach ($entry->lines as $line)
                                        <div class="small">
                                            <code>{{ $line->account?->code }}</code>
                                            {{ $line->account?->name }}
                                            <span class="text-{{ $line->debit > 0 ? 'primary' : 'warning' }}">
                                                {{ $line->debit > 0 ? __('Dr') : __('Cr') }}
                                                {{ $money($line->debit > 0 ? $line->debit : $line->credit) }}
                                            </span>
                                        </div>
                                    @endforeach
                                </td>
                                <td class="text-end">{{ $money($entry->total) }}</td>
                                <td>
                                    <span class="badge bg-{{ ['Posted' => 'success', 'Reversed' => 'secondary', 'Reversal' => 'warning'][$entry->status] ?? 'secondary' }}">
                                        {{ __($entry->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">@lang('No journal entry matches')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ paginateLinks($entries) }}

            <div class="alert alert-light border mb-0 mt-3">
                <i class="bi bi-info-circle"></i>
                @lang('Every entry here balances — debits equal credits — because the engine refuses anything that does not. A cash movement writes its entry automatically; a wrong entry is reversed, never edited or deleted, so both halves stay on record.')
            </div>
        </div>
    </div>
    </div>
@endsection

@push('style')
    <style>
        .journal code { font-size: .85rem; }
    </style>
@endpush
