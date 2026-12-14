@extends('admin.layouts.app', ['title' => 'Journal Entry'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $money = fn ($v) => number_format((float) $v, 2);
        $canReverse = \App\Models\Role::hasPermission('admin.journal.reverse');
    @endphp

    @include('admin.orders.documents.errors')

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-journal-text"></i></span><div><h5 class="erp-title">{{ $entry->entry_no }}</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-{{ ['Posted' => 'success', 'Reversed' => 'secondary', 'Reversal' => 'warning'][$entry->status] ?? 'secondary' }}">
                    {{ __($entry->status) }}
                </span>
                @if ($entry->is_manual)
                    <span class="badge bg-info-subtle text-info-emphasis border">@lang('Manual')</span>
                @endif
                </div>
            <a href="{{ route('admin.journal.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> @lang('Back')
            </a>
            @if ($canReverse && $entry->status === \App\Models\Account\JournalEntry::POSTED)
                <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#reverseModal">
                    <i class="bi bi-arrow-counterclockwise"></i> @lang('Reverse')
                </button>
            @endif
        </div>

        <div class="card-body">
            <div class="row g-3 mb-3">
                @foreach ([
                    ['Date', $entry->date->format('d M Y')],
                    ['Financial Year', $entry->year?->name ?? __('None')],
                    ['Source', $entry->is_manual ? __('Written by hand') : ($entry->moduletype?->name ?: $entry->source_type)],
                    ['Posted By', $entry->postedBy?->name ?? $entry->postedBy?->username ?? '—'],
                    ['Branch', $branchName ?? '—'],
                ] as [$label, $value])
                    <div class="col-6 col-md">
                        <div class="text-muted small">{{ __($label) }}</div>
                        <div class="fw-semibold">{{ $value }}</div>
                    </div>
                @endforeach
            </div>

            <p class="mb-3"><span class="text-muted">@lang('Narration'):</span> {{ $entry->narration }}</p>

            @if ($entry->reverses)
                <div class="alert alert-warning">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    @lang('This entry reverses')
                    <a href="{{ route('admin.journal.show', $entry->reverses->id) }}">{{ $entry->reverses->entry_no }}</a>.
                </div>
            @endif

            @if ($entry->reversal)
                <div class="alert alert-secondary">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    @lang('This entry was reversed by')
                    <a href="{{ route('admin.journal.show', $entry->reversal->id) }}">{{ $entry->reversal->entry_no }}</a>,
                    @lang('so the two cancel out.')
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered align-middle entry">
                    <thead>
                        <tr>
                            <th style="width:90px">@lang('Code')</th>
                            <th>@lang('Account')</th>
                            <th>@lang('Party')</th>
                            <th>@lang('Department')</th>
                            <th>@lang('Note')</th>
                            <th class="text-end" style="width:140px">@lang('Debit')</th>
                            <th class="text-end" style="width:140px">@lang('Credit')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entry->lines as $line)
                            <tr>
                                <td><code>{{ $line->account?->code }}</code></td>
                                <td style="white-space: normal">
                                    {{ $line->account?->name }}
                                    <small class="d-block text-muted">{{ __($line->account?->subtype ?: $line->account?->type) }}</small>
                                </td>
                                <td class="text-nowrap">
                                    @if ($line->party_type)
                                        <small class="text-muted">{{ __(ucfirst($line->party_type)) }}:</small>
                                        {{ $line->party?->name ?? '#' . $line->party_id }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-nowrap"><small>{{ ($c = $centers->get($line->cost_center_id)) ? trim($c->code . ' ' . $c->name) : '—' }}</small></td>
                                <td style="white-space: normal"><small>{{ $line->note }}</small></td>
                                <td class="text-end">{{ $line->debit > 0 ? $money($line->debit) : '' }}</td>
                                <td class="text-end">{{ $line->credit > 0 ? $money($line->credit) : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5" class="text-end">@lang('Total')</th>
                            <th class="text-end">{{ $money($entry->debit()) }}</th>
                            <th class="text-end">{{ $money($entry->credit()) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if ($entry->balances())
                <div class="alert alert-success mb-0">
                    <i class="bi bi-check-circle"></i> @lang('Debits equal credits.')
                </div>
            @else
                <div class="alert alert-danger mb-0">
                    <i class="bi bi-exclamation-octagon"></i>
                    @lang('This entry does not balance. The engine should have refused it — report this.')
                </div>
            @endif
        </div>
    </div>

    @if ($canReverse && $entry->status === \App\Models\Account\JournalEntry::POSTED)
        <div class="modal fade" id="reverseModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.journal.reverse', $entry->id) }}">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <h6 class="modal-title">@lang('Reverse') {{ $entry->entry_no }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                        </div>
                        <div class="modal-body">
                            <p>@lang('A second, opposite entry will be posted on the same date. Nothing is erased — both entries stay on the books and cancel each other out.')</p>
                            <label class="form-label" for="reason">@lang('Why')</label>
                            <input type="text" name="reason" id="reason" class="form-control" maxlength="200"
                                   placeholder="@lang('Posted to the wrong account')">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-arrow-counterclockwise"></i> @lang('Reverse Entry')
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
    </div>
@endsection

@push('style')
    <style>
        .entry tfoot th { background: rgba(127, 127, 127, .1); }
        .entry code { font-size: .85rem; }
    </style>
@endpush
