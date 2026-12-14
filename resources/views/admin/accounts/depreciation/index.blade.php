@extends('admin.layouts.app', ['title' => 'Depreciation'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @include('admin.orders.documents.errors')

    <div class="row g-3 mb-3">
        @foreach ([
            ['Cost of Assets', $totals['cost'], 'primary', 'bi-building'],
            ['Depreciated So Far', $totals['charged'], 'warning', 'bi-graph-down'],
            ['Written Down Value', $totals['book'], 'info', 'bi-clipboard-data'],
            ['Due Up To This Date', $totals['due'], $totals['due'] > 0 ? 'danger' : 'success', 'bi-calendar-check'],
        ] as [$label, $value, $tone, $icon])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted small">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $tone }}"></i></div>
                        <div class="fs-5 fw-bold text-{{ $tone }}">{{ $money($value) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-buildings"></i></span><div><h5 class="erp-title">@lang('Fixed Assets &amp; Depreciation')</h5></div></div>
            <form method="GET" class="d-flex gap-2 align-items-center">
                <label class="small text-muted mb-0" for="up_to">@lang('Up to')</label>
                <input type="date" name="up_to" id="up_to" class="form-control form-control-sm" value="{{ $upTo }}">
                <button class="btn btn-sm btn-outline-primary">@lang('Recalculate')</button>
            </form>
            @if ($totals['due'] > 0)
                <form method="POST" action="{{ route('admin.depreciation.run') }}"
                      onsubmit="return confirm('@lang('Post depreciation for every asset that owes it?')')">
                    @csrf
                    <input type="hidden" name="up_to" value="{{ $upTo }}">
                    <button class="btn btn-sm btn-success"><i class="bi bi-play-fill"></i> @lang('Run Depreciation')</button>
                </form>
            @endif
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle dep">
                    <thead>
                        <tr>
                            <th class="text-end">@lang('Action')</th>
                            <th>@lang('Asset')</th>
                            <th>@lang('Method')</th>
                            <th class="text-end">@lang('Cost')</th>
                            <th class="text-end">@lang('Depreciated')</th>
                            <th class="text-end">@lang('Written Down')</th>
                            <th class="text-end">@lang('Due Now')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pageRows as $row)
                            @php $asset = $row['asset']; @endphp
                            <tr class="{{ $asset->disposed_at ? 'text-muted' : '' }}">
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <button type="button" class="dropdown-item js-setup"
                                                    data-id="{{ $asset->id }}" data-title="{{ $asset->title }}"
                                                    data-method="{{ $asset->depreciation_method }}" data-rate="{{ $asset->rate }}"
                                                    data-life="{{ $asset->useful_life }}" data-salvage="{{ $asset->salvage_value }}"
                                                    data-account="{{ $asset->ledger_account_id }}"
                                                    data-action="{{ route('admin.depreciation.update', $asset->id) }}"><i class="bi bi-gear"></i> @lang('Set up')</button>
                                            </li>
                                            @unless ($asset->disposed_at)
                                                <li>
                                                    <button type="button" class="dropdown-item text-danger js-dispose"
                                                        data-title="{{ $asset->title }}" data-book="{{ $money($row['book']) }}"
                                                        data-action="{{ route('admin.depreciation.dispose', $asset->id) }}"><i class="bi bi-box-arrow-right"></i> @lang('Dispose')</button>
                                                </li>
                                            @endunless
                                        </ul>
                                    </div>
                                </td>
                                <td style="white-space: normal">
                                    {{ $asset->title }}
                                    @if ($asset->disposed_at)
                                        <span class="badge bg-secondary">@lang('Disposed') {{ $asset->disposed_at }}</span>
                                    @endif
                                    <small class="d-block text-muted">
                                        @lang('Bought') {{ $asset->purchase_date ?: '—' }}
                                        @if ($asset->depreciated_to) · @lang('charged to') {{ $asset->depreciated_to }} @endif
                                    </small>
                                </td>
                                <td class="text-nowrap">
                                    <small>
                                        {{ __($asset->depreciation_method ?: 'None') }}
                                        @if ($asset->depreciation_method === 'Straight Line')
                                            <span class="d-block text-muted">{{ $asset->useful_life }} @lang('years')</span>
                                        @elseif ($asset->depreciation_method === 'Reducing Balance')
                                            <span class="d-block text-muted">{{ rtrim(rtrim(number_format($asset->rate, 2), '0'), '.') }}% @lang('a year')</span>
                                        @endif
                                    </small>
                                </td>
                                <td class="text-end">{{ $money($row['cost']) }}</td>
                                <td class="text-end">{{ $money($row['charged']) }}</td>
                                <td class="text-end">{{ $money($row['book']) }}</td>
                                <td class="text-end">
                                    {{ $row['due']['amount'] > 0 ? $money($row['due']['amount']) : '' }}
                                    @if ($row['due']['amount'] > 0)
                                        <small class="d-block text-muted">{{ $row['due']['months'] }} @lang('month(s)')</small>
                                    @else
                                        <small class="text-muted">{{ __($row['due']['why']) }}</small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">@lang('No fixed asset recorded yet')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mb-3">{{ $pageRows->links() }}</div>

            <div class="alert alert-light border mb-0">
                <i class="bi bi-info-circle"></i>
                @lang('Depreciation is charged for whole months and posts Dr 6410 Depreciation / Cr 1290 Accumulated Depreciation. A month already charged is never charged twice, and nothing is written below its salvage value.')
            </div>
        </div>
    </div>

    <div class="card">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-clock-history"></i> @lang('Recent Charges')</h6></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>@lang('Period')</th><th>@lang('Asset')</th><th>@lang('Note')</th><th class="text-end">@lang('Amount')</th></tr></thead>
                        <tbody>
                            @forelse ($runs as $run)
                                <tr>
                                    <td class="text-nowrap">{{ $run->from_date }} — {{ $run->to_date }}</td>
                                    <td>{{ optional($rows->firstWhere('asset.id', $run->asset_id))['asset']->title ?? '#' . $run->asset_id }}</td>
                                    <td><small class="text-muted">{{ $run->note }}</small></td>
                                    <td class="text-end">{{ $money($run->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">@lang('No depreciation charged yet')</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
    </div>

    <div class="modal fade" id="setupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="setupForm" action="">
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title" id="setupTitle">@lang('Depreciation')</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="d_account">@lang('Asset Account')</label>
                                <select name="ledger_account_id" id="d_account" class="form-select">
                                    <option value="">@lang('Not filed yet')</option>
                                    @foreach ($accounts as $account)
                                        <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="d_method">@lang('Method') <span class="text-danger">*</span></label>
                                <select name="depreciation_method" id="d_method" class="form-select" required>
                                    @foreach ($methods as $method)
                                        <option value="{{ $method }}">{{ __($method) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6" id="lifeWrap">
                                <label class="form-label" for="d_life">@lang('Useful Life (years)')</label>
                                <input type="number" min="1" max="100" name="useful_life" id="d_life" class="form-control">
                            </div>
                            <div class="col-md-6" id="rateWrap">
                                <label class="form-label" for="d_rate">@lang('Rate (% a year)')</label>
                                <input type="number" step="0.01" min="0" max="100" name="rate" id="d_rate" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="d_salvage">@lang('Salvage Value')</label>
                                <input type="number" step="0.01" min="0" name="salvage_value" id="d_salvage" class="form-control">
                                <small class="text-muted">@lang('Never written below this.')</small>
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

    <div class="modal fade" id="disposeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="disposeForm" action="">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title" id="disposeTitle">@lang('Dispose')</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted" id="disposeNote"></p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="p_date">@lang('Date') <span class="text-danger">*</span></label>
                                <input type="date" name="date" id="p_date" class="form-control" required value="{{ date('Y-m-d') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="p_received">@lang('Amount Received') <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="received" id="p_received" class="form-control" required value="0">
                                <small class="text-muted">@lang('Zero for a write-off.')</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="p_account">@lang('Money Received Into')</label>
                                <select name="account_id" id="p_account" class="form-select">
                                    <option value="">@lang('Nothing received, or not into an account')</option>
                                    @foreach (\App\Models\Account\Account::where('status', 'Active')->orderBy('title')->get() as $account)
                                        <option value="{{ $account->id }}">{{ $account->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-box-arrow-right"></i> @lang('Dispose')</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    </div>
@endsection

@push('style')
    <style>
        .dep tfoot th { background: rgba(127, 127, 127, .1); }
    </style>
@endpush

@push('script')
    <script>
        (function () {
            'use strict';
            var el = function (id) { return document.getElementById(id); };

            function showFields() {
                var method = el('d_method').value;
                el('lifeWrap').classList.toggle('d-none', method !== 'Straight Line');
                el('rateWrap').classList.toggle('d-none', method !== 'Reducing Balance');
            }

            el('d_method').addEventListener('change', showFields);

            document.querySelectorAll('.js-setup').forEach(function (button) {
                button.addEventListener('click', function () {
                    var d = button.dataset;
                    el('setupForm').action = d.action;
                    el('setupTitle').textContent = @json(__('Depreciation')) + ' — ' + d.title;
                    el('d_method').value = d.method || 'None';
                    el('d_rate').value = d.rate || '';
                    el('d_life').value = d.life || '';
                    el('d_salvage').value = d.salvage || '';
                    el('d_account').value = d.account || '';
                    showFields();
                    new bootstrap.Modal(el('setupModal')).show();
                });
            });

            document.querySelectorAll('.js-dispose').forEach(function (button) {
                button.addEventListener('click', function () {
                    var d = button.dataset;
                    el('disposeForm').action = d.action;
                    el('disposeTitle').textContent = @json(__('Dispose')) + ' — ' + d.title;
                    el('disposeNote').textContent = @json(__('Written down value')) + ': ' + d.book + '. '
                        + @json(__('Anything received above that is a gain, below it a loss.'));
                    new bootstrap.Modal(el('disposeModal')).show();
                });
            });

            showFields();
        })();
    </script>
@endpush
