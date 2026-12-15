@extends('admin.layouts.app', ['title' => 'Price Offers'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-tags"></i></span>
                    <div><h5 class="erp-title">@lang('Price Offers')</h5>
                        <div class="erp-sub">@lang('Prices offered to buyers. Approve an offer before sending it; make the order from it when the buyer accepts.')</div></div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if (($pendingCount ?? 0) > 0 || request('approval_status'))
                        <a href="{{ route('admin.quotation.index', ['approval_status' => 'Pending']) }}"
                           class="btn btn-sm {{ request('approval_status') === 'Pending' ? 'btn-warning' : 'btn-outline-warning' }}">
                            @lang('Waiting Approval') @if ($pendingCount)<span class="badge bg-danger">{{ $pendingCount }}</span>@endif
                        </a>
                        @if (request('approval_status'))
                            <a href="{{ route('admin.quotation.index') }}" class="btn btn-outline-secondary btn-sm">@lang('All')</a>
                        @endif
                    @endif
                    @if (adminCan('admin.quotation.create'))
                        <a href="{{ route('admin.quotation.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> @lang('New Price Offer')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <x-ajax-table :url="route('admin.quotation.index')" id="offerTable" exports date-range placeholder="Offer no or buyer">
                    @if (request('approval_status'))
                        <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                    @endif
                </x-ajax-table>
            </div>
        </div>
    </div>
@endsection
