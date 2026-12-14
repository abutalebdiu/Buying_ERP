@extends('admin.layouts.app', ['title' => 'Subscriber Manager'])

@section('panel')
    <div class="row">

        <div class="col-lg-12">
            <div class="card">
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
@endsection

@push('breadcrumb-plugins')
    <a href="{{ route('admin.subscriber.send.email') }}" class="btn btn-outline-primary"><i
            class="las la-paper-plane me-2"></i>@lang('Send Email')</a>
@endpush
