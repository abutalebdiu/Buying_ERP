@extends('admin.layouts.app', ['title' => 'Stock Movements'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @include('report.inc.print_frame', ['title' => 'Stock Movements', 'period' => \App\Lib\ReportFormat::period(null, now()->toDateString())])
    @php
        use App\Support\Inventory;
        $routes = ['grn' => 'admin.grn.show', 'stock_transfer' => 'admin.stocktransfer.show', 'stocktake' => 'admin.stocktake.show'];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            @include('admin.inventory.partials.head', ['printable' => true, 'icon' => 'bi-arrow-down-up', 'title' => 'Stock Movements', 'sub' => 'Every move in or out of a warehouse, newest first. Only posting writes them.'])
            <div class="card-body border-bottom">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label class="form-label" for="search">@lang('Search')</label>
                        <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="@lang('Product or lot')" maxlength="100">
                    </div>
                    <div class="col-8 col-md-4">
                        <label class="form-label" for="warehouse_id">@lang('Warehouse')</label>
                        <select name="warehouse_id" id="warehouse_id" class="form-select form-select-sm">
                            <option value="">@lang('All warehouses')</option>
                            @foreach ($warehouses as $id => $name)
                                <option value="{{ $id }}" @selected((string) request('warehouse_id') === (string) $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4 col-md-3 d-flex gap-2">
                        <button class="btn btn-primary btn-sm flex-fill"><i class="bi bi-funnel"></i> @lang('Filter')</button>
                        <a href="{{ route('admin.inventory.movements') }}" class="btn btn-outline-secondary btn-sm" title="@lang('Clear')"><i class="bi bi-x-lg"></i></a>
                    </div>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr>
                            <th>@lang('Date')</th><th>@lang('Source')</th><th>@lang('Product')</th><th>@lang('Warehouse')</th><th>@lang('Lot')</th><th>@lang('Bin')</th>
                            <th class="text-end">@lang('In')</th><th class="text-end">@lang('Out')</th><th class="text-end">@lang('Unit Cost')</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($rows as $m)
                            @php($code = $codes[$m->source_type ?? ''][$m->source_id ?? ''] ?? null)
                            <tr>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($m->moved_on)->format('d M Y') }}</td>
                                <td>
                                    <div class="small text-muted">{{ __(Inventory::SOURCE_LABELS[$m->source_type ?? ''] ?? $m->source_type) }}</div>
                                    @if ($code && isset($routes[$m->source_type ?? '']) && adminCan($routes[$m->source_type ?? '']))
                                        <a href="{{ route($routes[$m->source_type ?? ''], $m->source_id) }}" class="fw-semibold">{{ $code }}</a>
                                    @else
                                        <span class="fw-semibold">{{ $code ?? '#' . $m->source_id }}</span>
                                    @endif
                                </td>
                                <td>{{ $m->product }}</td>
                                <td>{{ $m->warehouse }}</td>
                                <td>{{ $m->lot ?? '-' }}</td>
                                <td>{{ $m->bin ?? '-' }}</td>
                                <td class="text-end text-success fw-semibold">{{ $m->direction === 'in' ? Inventory::qty($m->qty) : '' }}</td>
                                <td class="text-end text-danger fw-semibold">{{ $m->direction === 'out' ? Inventory::qty($m->qty) : '' }}</td>
                                <td class="text-end">{{ number_format((float) $m->unit_cost, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-5"><i class="bi bi-inbox fs-3 d-block mb-2"></i>@lang('No movements yet.')</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($rows->hasPages())
                <div class="card-footer">{{ $rows->links() }}</div>
            @endif
        </div>
    </div>
@endsection
