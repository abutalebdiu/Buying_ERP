@extends('admin.layouts.app', ['title' => 'Supplier Statement'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $name = $supplier->company_name ?: $supplier->name;
        $self = ['party' => $supplier->id, 'view' => 'detail'];
    @endphp
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-journal-text"></i></span><div><h5 class="erp-title">@lang('Statement') — {{ $name }}</h5></div></div>
            <a href="{{ route('admin.reports.supplierledger', ['party' => $supplier->id]) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-list-columns"></i> @lang('Simple Ledger')
            </a>
            @if (adminCan('admin.suppliers.statement'))
                <a href="{{ route('admin.suppliers.statement', $supplier->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-person-lines-fill"></i> @lang('Supplier Overview')
                </a>
            @endif
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reports.supplierledger') }}" class="row g-2 align-items-end">
                <input type="hidden" name="party" value="{{ $supplier->id }}">
                <input type="hidden" name="view" value="detail">
                <div class="col-6 col-md-3">
                    <label class="form-label" for="start_date">@lang('From')</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="{{ $ledger['from'] }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="end_date">@lang('To')</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="{{ $ledger['to'] }}">
                </div>
                <div class="col-md-6 d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> @lang('Show')</button>
                    <button type="submit" name="pdf" value="1" class="btn btn-info"><i class="bi bi-file-earmark-pdf"></i> PDF</button>
                    <button type="submit" name="excel" value="1" class="btn btn-success"><i class="bi bi-file-earmark-excel"></i> Excel</button>
                    <a href="{{ route('admin.reports.supplierledger', $self) }}" class="btn btn-outline-secondary">@lang('All Time')</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @php
            $cards = [
                ['Opening Balance', $ledger['opening'], 'secondary'],
                ['Purchased', $ledger['byType']['Purchase'] ?? 0, 'primary'],
                ['Cash / Bank Paid', $ledger['totals']['cash'], 'success'],
                ['VAT + AIT Deducted', $ledger['totals']['vat'] + $ledger['totals']['ait'], 'info'],
                ['Advance Adjusted', $ledger['totals']['advance'], 'info'],
                [$ledger['closing'] < 0 ? 'Supplier Owes Us' : 'Closing Payable', abs($ledger['closing']), $ledger['closing'] > 0 ? 'danger' : 'success'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $tone])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body py-3">
                        <small class="text-muted d-block">{{ __($label) }}</small>
                        <strong class="fs-5">{{ number_format($value, 2) }}</strong>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <p class="small text-muted mb-2">
                @lang('Credit raises the amount we owe, debit lowers it.')
                @if ($ledger['advance'] > 0)
                    <strong class="text-success">@lang('Unused advance with the supplier'): {{ number_format($ledger['advance'], 2) }}</strong>
                    (@lang('not yet adjusted, so not in the balance'))
                @endif
            </p>
            <div class="table-responsive">
                {{-- The columns are the same on both sides of the books. --}}
                @include('admin.customers.ledger_table', ['linked' => true])
            </div>
        </div>
    </div>
    </div>
@endsection

@push('style')
    <style>
        .ledger .num { text-align: right; }
        .ledger { font-size: .8rem; }
        .ledger th, .ledger td { padding: .4rem .35rem !important; }
        .ledger th { white-space: normal; font-size: .72rem; }
        .ledger td.details { white-space: normal; min-width: 130px; text-align: left; }
    </style>
@endpush
