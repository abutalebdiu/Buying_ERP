@extends('admin.layouts.app', ['title' => 'Subscriber Manager'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="row">

        <div class="col-lg-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Subscriber Manager')</h5></div></div>
            </div>
            <div class="card-body">
                    <div class="table-responsive--sm table-responsive">
                        <x-ajax-table :url="route('admin.subscriber.index')" id="subscriberTable"
                          placeholder="Email">
            </x-ajax-table><!-- table end -->
                    </div>
                </div>
            </div><!-- card end -->
        </div>


    </div>

    <x-confirmation-modal />
    </div>
@endsection

@push('breadcrumb-plugins')
    <a href="{{ route('admin.subscriber.send.email') }}" class="btn btn-outline-primary"><i
            class="las la-paper-plane me-2"></i>@lang('Send Email')</a>
@endpush
