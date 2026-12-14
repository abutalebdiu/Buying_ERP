@extends('admin.layouts.app', ['title' => 'Service Invoice List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <!--breadcrumb-->
    <!--breadcrumb-->

    @if ($waiting)
        <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center">
            <i class="bi bi-hourglass-split"></i>
            <span>
                {{ $waiting }} @lang('employee bill(s) are waiting for review. Nothing is billed until you approve.')
            </span>
            <a href="{{ route('admin.serviceinvoice.index', ['approval_status' => 'Pending']) }}"
               class="btn btn-sm btn-warning ms-auto">@lang('Show them')</a>
        </div>
    @endif

    <div class="row g-3 mb-3">
        @foreach ([['Billed', $totalAmount, 'primary'], ['Still due', $totalDue, 'danger']] as [$label, $value, $tone])
            <div class="col-6 col-md-3">
                <div class="card border-{{ $tone }}">
                    <div class="card-body py-2">
                        <div class="text-muted small">{{ __($label) }}</div>
                        <div class="fs-5 fw-semibold">{{ number_format((float) $value, 2) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">Service Invoice List</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.serviceinvoice.create') }}" type="button" class="btn btn-primary btn-sm"> <i
                    class="bi bi-plus-circle"></i> Make Invoice </a>

            <a href="{{ route('admin.serviceinvoice.create') }}?type=onecall" type="button" class="btn btn-info btn-sm"> <i
                    class="bi bi-plus-circle"></i> Make One Call Invoice </a>
                </div>
            </div>
            <div class="card-body">
            <x-ajax-table :url="route('admin.serviceinvoice.index')" id="serviceInvoiceTable" exports date-range
                          placeholder="Invoice no, customer or note">
                <div class="col">
                    <select name="approval_status" class="form-control" aria-label="@lang('Approval status')">
                        <option value="">@lang('Any approval status')</option>
                        @foreach (['Pending', 'Approved', 'Rejected'] as $option)
                            <option value="{{ $option }}" @selected(request('approval_status') === $option)>
                                {{ __($option) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
