@extends('admin.layouts.app', ['title' => 'Provident Fund Contribution Register'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.orders.documents.errors')

    @if (abs($register['difference']) > 0.004)
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            @lang('The register and the salary sheets differ by') <strong>{{ number_format(abs($register['difference']), 2) }}</strong>.
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-calendar3"></i></span><div><h5 class="erp-title">@lang('Contribution Register') — {{ $register['year'] }}</h5></div></div>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label" for="year">@lang('Year')</label>
                    <select name="year" id="year" class="form-select">
                        @foreach ($years->push($register['year'])->map(fn ($y) => (int) $y)->unique()->sortDesc() as $option)
                            <option value="{{ $option }}" @selected($register['year'] === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-9 d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> @lang('Show')</button>
                    <button type="submit" name="pdf" value="1" class="btn btn-info"><i class="bi bi-file-earmark-pdf"></i> PDF</button>
                    <button type="submit" name="excel" value="1" class="btn btn-success"><i class="bi bi-file-earmark-excel"></i> Excel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include($table)
            </div>
        </div>
    </div>
    </div>
@endsection

@include('admin.hr.providentfunds.inc.report_style')
