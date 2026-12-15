@extends('admin.layouts.app', ['title' => 'Stock on Hand'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @include('report.inc.print_frame', ['title' => 'Stock on Hand', 'period' => \App\Lib\ReportFormat::period(null, now()->toDateString())])
    @php
        use App\Support\Inventory;
        $byProduct = $rows->groupBy(fn ($r) => $r->product_id . '|' . $r->warehouse_id)->map(fn ($g) => (float) $g->sum('qty'));
        $value = $rows->sum(fn ($r) => (float) $r->qty * (float) $r->avg_cost);
        $heldTotal = $reserved->filter(fn ($q, $k) => $byProduct->has($k))->sum();
        $cards = [
            ['Items Held', number_format($rows->pluck('product_id')->unique()->count()), __(':n stock lines', ['n' => $rows->count()]), 'bi-box-seam', 'primary'],
            ['Warehouses', number_format($rows->pluck('warehouse_id')->unique()->count()), __('with stock'), 'bi-building', 'secondary'],
            ['Value (BDT)', number_format($value, 2), __('At received cost'), 'bi-cash-stack', 'primary'],
            ['Reserved', Inventory::qty($heldTotal), __('Held for orders'), 'bi-lock', $heldTotal > 0 ? 'warning' : 'secondary'],
        ];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.inventory.partials.cards')
        <div class="card mt-3">
            @include('admin.inventory.partials.head', ['printable' => true, 'icon' => 'bi-boxes', 'title' => 'Stock on Hand', 'sub' => 'What each warehouse holds now, by lot and bin, from posted GRNs, transfers and counts.'])
            <div class="card-body border-bottom">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label class="form-label" for="search">@lang('Search')</label>
                        <input type="text" name="search" id="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="@lang('Product, code or lot')" maxlength="100">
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
                        <a href="{{ route('admin.inventory.stock') }}" class="btn btn-outline-secondary btn-sm" title="@lang('Clear')"><i class="bi bi-x-lg"></i></a>
                    </div>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr>
                            <th>@lang('Product')</th><th>@lang('Warehouse')</th><th>@lang('Lot')</th><th>@lang('Bin')</th>
                            <th class="text-end">@lang('Qty')</th><th class="text-end">@lang('Avg Cost')</th><th class="text-end">@lang('Value')</th><th class="text-end">@lang('Free (whole warehouse)')</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($rows as $r)
                            @php
                                $key = $r->product_id . '|' . $r->warehouse_id;
                                $free = $byProduct[$key] - ($reserved[$key] ?? 0);
                                $expired = $r->expires_on && $r->expires_on < now()->toDateString();
                            @endphp
                            <tr>
                                <td><div class="fw-semibold">{{ $r->product }}</div><div class="small text-muted">{{ $r->product_code }}</div></td>
                                <td>@if (adminCan('admin.inventory.warehouse'))<a href="{{ route('admin.inventory.warehouse', $r->warehouse_id) }}">{{ $r->warehouse }}</a>@else{{ $r->warehouse }}@endif</td>
                                <td>{{ $r->lot ?? '-' }} @if ($expired)<span class="badge bg-danger">@lang('Expired')</span>@endif</td>
                                <td>{{ $r->bin ?? '-' }}</td>
                                <td class="text-end fw-semibold {{ $r->qty < 0 ? 'text-danger' : '' }}">{{ Inventory::qty($r->qty) }}</td>
                                <td class="text-end">{{ number_format((float) $r->avg_cost, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $r->qty * (float) $r->avg_cost, 2) }}</td>
                                <td class="text-end">
                                    {{ Inventory::qty($free) }}
                                    @if (($reserved[$key] ?? 0) > 0)<div class="small text-warning">{{ __(':q reserved', ['q' => Inventory::qty($reserved[$key])]) }}</div>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-inbox fs-3 d-block mb-2"></i>@lang('No stock yet. Stock comes in when a GRN is posted.')</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer small text-muted"><i class="bi bi-info-circle"></i> @lang('This is the physical stock in each warehouse. Book stock and stock value in accounts still come from purchases and sales, as before.')</div>
        </div>
    </div>
@endsection
