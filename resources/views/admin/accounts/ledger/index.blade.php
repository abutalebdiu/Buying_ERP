@extends('admin.layouts.app', ['title' => 'Chart of Accounts'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @include('admin.orders.documents.errors')

    <div class="row g-3 mb-3">
        @foreach ([
            ['Accounts', $totals['accounts'], 'primary', 'bi-diagram-3', __('in the chart')],
            ['Opening Debit', $money($totals['debit']), 'info', 'bi-arrow-down-left', __('assets and expenses')],
            ['Opening Credit', $money($totals['credit']), 'info', 'bi-arrow-up-right', __('liabilities, equity and income')],
            ['Difference', $money(abs($totals['difference'])), $totals['difference'] == 0 ? 'success' : 'danger', 'bi-scales', $totals['difference'] == 0 ? __('opening balances agree') : __('opening balances do not agree')],
        ] as [$label, $value, $tone, $icon, $hint])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted small">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $tone }}"></i></div>
                        <div class="fs-4 fw-bold text-{{ $tone }}">{{ $value }}</div>
                        <small class="text-muted">{{ $hint }}</small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($totals['difference'] != 0)
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            @lang('Opening debits and credits differ by') <strong>{{ $money(abs($totals['difference'])) }}</strong>.
            @lang('Every taka of asset was either put in by the owner or is owed to someone, so until the two sides match the balance sheet cannot be right.')
            @lang('Set the opening balance of') <strong>3100 {{ __("Owner's Capital") }}</strong> @lang('or the matching liability.')
        </div>
    @endif

    @if ($totals['unlinked'])
        <div class="alert alert-danger">
            <i class="bi bi-link-45deg"></i>
            {{ $totals['unlinked'] }} @lang('cash or bank account(s) are not filed under the chart yet. Open each one and choose its ledger account.')
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-diagram-3"></i></span><div><h5 class="erp-title">@lang('Chart of Accounts')</h5></div></div>
            <form method="GET" class="d-flex gap-2">
                @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
                <input type="search" name="search" class="form-control form-control-sm" style="min-width: 190px"
                       value="{{ $search }}" placeholder="@lang('Code or name')" aria-label="@lang('Search')">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
            </form>
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#ledgerModal" id="addAccount">
                <i class="bi bi-plus-lg"></i> @lang('Add Account')
            </button>
        </div>

        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="{{ route('admin.ledger.index', ['search' => $search]) }}"
                   class="btn btn-sm {{ $type ? 'btn-outline-secondary' : 'btn-primary' }}">@lang('All')</a>
                @foreach (\App\Models\Account\LedgerAccount::TYPES as $option)
                    <a href="{{ route('admin.ledger.index', ['type' => $option, 'search' => $search]) }}"
                       class="btn btn-sm {{ $type === $option ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __($option) }}</a>
                @endforeach
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle chart">
                    <thead>
                        <tr>
                            <th class="text-end">@lang('Action')</th>
                            <th style="width:90px">@lang('Code')</th>
                            <th>@lang('Account')</th>
                            <th>@lang('Type')</th>
                            <th class="text-end">@lang('Opening Dr')</th>
                            <th class="text-end">@lang('Opening Cr')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            @php $opening = $row->is_group ? 0 : $row->openingBalance(); @endphp
                            <tr class="{{ $row->is_group ? 'table-active fw-semibold' : '' }}">
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <button type="button" class="dropdown-item js-edit"
                                                    data-id="{{ $row->id }}" data-code="{{ $row->code }}" data-name="{{ $row->name }}"
                                                    data-type="{{ $row->type }}" data-subtype="{{ $row->subtype }}" data-parent="{{ $row->parent_id }}"
                                                    data-group="{{ (int) $row->is_group }}" data-system="{{ (int) $row->is_system }}"
                                                    data-linked="{{ (int) $row->accounts->isNotEmpty() }}"
                                                    data-opening="{{ number_format($row->opening_balance, 2, '.', '') }}"
                                                    data-date="{{ optional($row->opening_date)->format('Y-m-d') }}"
                                                    data-status="{{ $row->status }}" data-note="{{ $row->note }}"
                                                    data-action="{{ route('admin.ledger.update', $row->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</button>
                                            </li>
                                            @unless ($row->is_system)
                                                <li>
                                                    <button type="button" class="dropdown-item text-danger confirmationBtn"
                                                        data-question="@lang('Remove this account from the chart?')"
                                                        data-action="{{ route('admin.ledger.destroy', $row->id) }}"><i class="bi bi-trash"></i> @lang('Remove')</button>
                                                </li>
                                            @endunless
                                        </ul>
                                    </div>
                                </td>
                                <td><code>{{ $row->code }}</code></td>
                                <td style="padding-left: {{ 12 + $row->depth * 22 }}px; white-space: normal">
                                    <i class="bi {{ $row->is_group ? 'bi-folder2' : 'bi-dot' }}"></i>
                                    {{ $row->name }}
                                    @if ($row->is_system)
                                        <i class="bi bi-lock-fill text-muted small" title="@lang('Needed by the journal engine')"></i>
                                    @endif
                                    @foreach ($row->accounts as $linked)
                                        <span class="badge bg-light text-dark border" title="@lang('Linked cash, bank or tax account')">
                                            <i class="bi bi-link-45deg"></i> {{ $linked->title }}
                                        </span>
                                    @endforeach
                                    @if ($row->note)
                                        <small class="d-block text-muted">{{ $row->note }}</small>
                                    @endif
                                </td>
                                <td class="text-nowrap"><small>{{ __($row->subtype ?: $row->type) }}</small></td>
                                <td class="text-end">{{ $opening && $row->debitNormal() ? $money($opening) : '' }}</td>
                                <td class="text-end">{{ $opening && !$row->debitNormal() ? $money($opening) : '' }}</td>
                                <td><span class="badge bg-{{ $row->status === 'Active' ? 'success' : 'secondary' }}">{{ __($row->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">@lang('No account matches')</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th></th>
                            <th colspan="3" class="text-end">@lang('Total')</th>
                            <th class="text-end">{{ $money($totals['debit']) }}</th>
                            <th class="text-end">{{ $money($totals['credit']) }}</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="mt-3">{{ $rows->links() }}</div>
        </div>
    </div>

    {{-- One form for adding and editing; the buttons above fill it in. --}}
    <div class="modal fade" id="ledgerModal" tabindex="-1" aria-labelledby="ledgerModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form method="POST" id="ledgerForm" action="{{ route('admin.ledger.store') }}">
                @csrf
                <input type="hidden" name="_method" value="POST" id="ledgerMethod">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title" id="ledgerModalTitle">@lang('Add Account')</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="f_code">@lang('Code') <span class="text-danger">*</span></label>
                                <input type="text" name="code" id="f_code" class="form-control" required maxlength="20" pattern="[A-Za-z0-9\-\.]+">
                                <small class="text-muted">@lang('Sorted by this. Never reused.')</small>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="f_name">@lang('Account Name') <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="f_name" class="form-control" required minlength="2" maxlength="100">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="f_type">@lang('Type') <span class="text-danger">*</span></label>
                                <select name="type" id="f_type" class="form-select" required>
                                    @foreach (\App\Models\Account\LedgerAccount::TYPES as $option)
                                        <option value="{{ $option }}">{{ __($option) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="f_subtype">@lang('Group Under')</label>
                                <select name="subtype" id="f_subtype" class="form-select"></select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="f_parent">@lang('Parent Account')</label>
                                <select name="parent_id" id="f_parent" class="form-select">
                                    <option value="">@lang('None (top level)')</option>
                                    @foreach ($groups as $group)
                                        <option value="{{ $group->id }}" data-type="{{ $group->type }}"
                                            data-next="{{ $nextCodes[$group->id] ?? '' }}">{{ $group->code }} — {{ $group->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <div class="form-check form-switch mt-4">
                                    <input class="form-check-input" type="checkbox" name="is_group" value="1" id="f_group">
                                    <label class="form-check-label" for="f_group">@lang('This is a group')</label>
                                </div>
                                <small class="text-muted">@lang('A group holds other accounts and takes no entries.')</small>
                            </div>
                            <div class="col-md-4" id="openingWrap">
                                <label class="form-label" for="f_opening">@lang('Opening Balance')</label>
                                <input type="number" step="0.01" min="0" name="opening_balance" id="f_opening" class="form-control" value="0">
                                <small class="text-muted" id="openingHint">@lang('A positive number on its normal side.')</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="f_date">@lang('Opening Date')</label>
                                <input type="date" name="opening_date" id="f_date" class="form-control" value="2026-01-01">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="f_status">@lang('Status')</label>
                                <select name="status" id="f_status" class="form-select">
                                    <option value="Active">@lang('Active')</option>
                                    <option value="Inactive">@lang('Inactive')</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="f_note">@lang('Note')</label>
                                <input type="text" name="note" id="f_note" class="form-control" maxlength="500">
                            </div>

                            <div class="col-12 d-none" id="systemHint">
                                <div class="alert alert-info mb-0 py-2">
                                    <i class="bi bi-lock-fill"></i>
                                    @lang('The journal engine looks this account up by code, so its type and group setting are fixed. The name, note and opening balance can still change.')
                                </div>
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

    <x-destroy-confirmation-modal />
    </div>
@endsection

@push('style')
    <style>
        .chart code { font-size: .85rem; }
        .chart tfoot th { background: rgba(127, 127, 127, .1); }
    </style>
@endpush

@push('script')
    <script>
        (function () {
            'use strict';

            var subtypes = @json($subtypes);
            var storeUrl = @json(route('admin.ledger.store'));
            var form = document.getElementById('ledgerForm');
            var el = function (id) { return document.getElementById(id); };

            function fillSubtypes(type, chosen) {
                var list = subtypes[type] || [];
                el('f_subtype').innerHTML = list.map(function (s) {
                    return '<option value="' + s + '"' + (s === chosen ? ' selected' : '') + '>' + s + '</option>';
                }).join('');
            }

            // Only groups of the same type may be the parent.
            function filterParents(type, chosen) {
                Array.prototype.forEach.call(el('f_parent').options, function (option) {
                    if (!option.value) return;
                    var ok = option.dataset.type === type;
                    option.hidden = !ok;
                    option.disabled = !ok;
                });

                el('f_parent').value = chosen && !el('f_parent').querySelector('option[value="' + chosen + '"][hidden]') ? chosen : '';
            }

            function openingVisible() {
                var hide = el('f_group').checked || form.dataset.linked === '1';
                el('openingWrap').classList.toggle('d-none', hide);
                el('openingHint').textContent = form.dataset.linked === '1'
                    ? @json(__('Set on the bank account itself, so the two can never disagree.'))
                    : @json(__('A positive number on its normal side.'));
            }

            function reset(mode) {
                form.action = mode.action;
                el('ledgerMethod').value = mode.method;
                el('ledgerModalTitle').textContent = mode.title;
                form.dataset.linked = mode.linked || '0';
                el('systemHint').classList.toggle('d-none', mode.system !== '1');
                el('f_type').disabled = mode.system === '1';
                el('f_group').disabled = mode.system === '1';
            }

            document.getElementById('addAccount').addEventListener('click', function () {
                reset({ action: storeUrl, method: 'POST', title: @json(__('Add Account')) });
                form.reset();
                el('f_opening').value = '0';
                el('f_date').value = '2026-01-01';
                fillSubtypes(el('f_type').value, null);
                filterParents(el('f_type').value, null);
                openingVisible();
            });

            document.querySelectorAll('.js-edit').forEach(function (button) {
                button.addEventListener('click', function () {
                    var d = button.dataset;
                    reset({ action: d.action, method: 'PUT', title: @json(__('Edit Account')) + ' — ' + d.code, linked: d.linked, system: d.system });

                    el('f_code').value = d.code;
                    el('f_name').value = d.name;
                    el('f_type').value = d.type;
                    el('f_group').checked = d.group === '1';
                    el('f_opening').value = d.opening;
                    el('f_date').value = d.date || '';
                    el('f_status').value = d.status;
                    el('f_note').value = d.note || '';
                    fillSubtypes(d.type, d.subtype);
                    filterParents(d.type, d.parent);
                    openingVisible();

                    new bootstrap.Modal(document.getElementById('ledgerModal')).show();
                });
            });

            el('f_type').addEventListener('change', function () {
                fillSubtypes(this.value, null);
                filterParents(this.value, null);
            });

            // Choosing a parent suggests the next free code under it.
            el('f_parent').addEventListener('change', function () {
                var next = this.options[this.selectedIndex].dataset.next;
                if (next && el('ledgerMethod').value === 'POST') el('f_code').value = next;
            });

            el('f_group').addEventListener('change', openingVisible);

            // A disabled select posts nothing, so send the saved value instead.
            form.addEventListener('submit', function () {
                ['f_type', 'f_group'].forEach(function (id) {
                    if (el(id).disabled) {
                        el(id).disabled = false;
                        setTimeout(function () { el(id).disabled = true; }, 0);
                    }
                });
            });

            fillSubtypes(el('f_type').value, null);
            filterParents(el('f_type').value, null);
        })();
    </script>
@endpush
