@extends('admin.layouts.app', ['title' => 'Warehouse Stock'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Inventory;
        $total = (float) $stock->sum('qty');
        $held = (float) $reserved->sum();
        $cards = [
            ['Items Held', number_format($stock->count()), __(':q units in all', ['q' => Inventory::qty($total)]), 'bi-box-seam', 'primary'],
            ['Reserved', Inventory::qty($held), __('Held for orders'), 'bi-lock', $held > 0 ? 'warning' : 'secondary'],
            ['Bins', number_format($bins->count()), __(':n in use', ['n' => $binQty->filter(fn ($q) => (float) $q != 0)->count()]), 'bi-grid-3x3-gap', 'secondary'],
            ['Open Drafts', number_format(array_sum($open)), __(':g GRN · :t transfer · :c count', ['g' => $open['grns'], 't' => $open['transfers'], 'c' => $open['counts']]), 'bi-pencil-square', array_sum($open) ? 'warning' : 'success'],
        ];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-building"></i></span>
                    <div>
                        <h5 class="erp-title">{{ $warehouse->name }} @if ($warehouse->code)<span class="text-muted fw-normal">· {{ $warehouse->code }}</span>@endif</h5>
                        <div class="erp-sub">{{ __(Inventory::WAREHOUSE_TYPES[$warehouse->type ?? ''] ?? ucfirst((string) $warehouse->type)) }} @if ($warehouse->address) · {{ $warehouse->address }} @endif</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if (adminCan('admin.warehouse.index'))<a href="{{ route('admin.warehouse.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list"></i> @lang('All Warehouses')</a>@endif
                    @if (adminCan('admin.inventory.movements'))<a href="{{ route('admin.inventory.movements', ['warehouse_id' => $warehouse->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-down-up"></i> @lang('Movements')</a>@endif
                </div>
            </div>
        </div>
        @include('admin.inventory.partials.cards')
        <div class="row g-3 mt-0">
            <div class="col-12 col-xl-8">
                <div class="card mb-0 h-100">
                    <div class="card-header d-flex align-items-center gap-2"><span class="erp-icon erp-icon-sm"><i class="bi bi-boxes"></i></span><h6 class="erp-title mb-0">@lang('What it holds')</h6></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light"><tr><th>@lang('Product')</th><th class="text-end">@lang('On Hand')</th><th class="text-end">@lang('Reserved')</th><th class="text-end">@lang('Free')</th></tr></thead>
                                <tbody>
                                @forelse ($stock as $s)
                                    @php($r = (float) ($reserved[$s->product_id ?? ''] ?? 0))
                                    <tr>
                                        <td><div class="fw-semibold">{{ $s->product }}</div><div class="small text-muted">{{ $s->code }}</div></td>
                                        <td class="text-end">{{ Inventory::qty($s->qty) }}</td>
                                        <td class="text-end {{ $r > 0 ? 'text-warning' : 'text-muted' }}">{{ Inventory::qty($r) }}</td>
                                        <td class="text-end fw-semibold">{{ Inventory::qty($s->qty - $r) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">@lang('Nothing here yet.')</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-xl-4">
                <div class="card mb-0 h-100">
                    <div class="card-header d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2"><span class="erp-icon erp-icon-sm"><i class="bi bi-grid-3x3-gap"></i></span><h6 class="erp-title mb-0">@lang('Bins')</h6></div>
                        @if (adminCan('admin.bin.create'))<a href="{{ route('admin.bin.create') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg"></i> @lang('Add')</a>@endif
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($bins as $b)
                            <li class="list-group-item d-flex justify-content-between"><span><span class="fw-semibold">{{ $b->code }}</span> <span class="text-muted small">{{ $b->name }}</span></span><span>{{ Inventory::qty($binQty[$b->id] ?? 0) }}</span></li>
                        @empty
                            <li class="list-group-item text-muted small">@lang('No bins. Stock can still be kept without a bin.')</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-header d-flex align-items-center gap-2"><span class="erp-icon erp-icon-sm"><i class="bi bi-clock-history"></i></span><h6 class="erp-title mb-0">@lang('Latest Movements')</h6></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>@lang('Date')</th><th>@lang('Source')</th><th>@lang('Product')</th><th class="text-end">@lang('In')</th><th class="text-end">@lang('Out')</th></tr></thead>
                        <tbody>
                        @forelse ($last as $m)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($m->moved_on)->format('d M Y') }}</td>
                                <td>{{ __(Inventory::SOURCE_LABELS[$m->source_type ?? ''] ?? $m->source_type) }}</td>
                                <td>{{ $m->product }}</td>
                                <td class="text-end text-success">{{ $m->direction === 'in' ? Inventory::qty($m->qty) : '' }}</td>
                                <td class="text-end text-danger">{{ $m->direction === 'out' ? Inventory::qty($m->qty) : '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">@lang('No movements yet.')</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
