{{-- Page header for the hand-written inventory pages: $icon, $title, $sub, optional $actions (html), $printable (adds a Print button). --}}
<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-3">
        <span class="erp-icon"><i class="bi {{ $icon }}"></i></span>
        <div>
            <h5 class="erp-title">{{ __($title) }}</h5>
            <div class="erp-sub">{{ __($sub) }}</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if (!empty($printable))<button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> @lang('Print')</button>@endif
        @if (adminCan('admin.grn.create'))<a href="{{ route('admin.grn.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-down"></i> @lang('Receive Goods')</a>@endif
        @if (adminCan('admin.stocktransfer.create'))<a href="{{ route('admin.stocktransfer.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left-right"></i> @lang('Transfer')</a>@endif
        @if (adminCan('admin.stocktake.create'))<a href="{{ route('admin.stocktake.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-clipboard2-data"></i> @lang('Count Stock')</a>@endif
    </div>
</div>
