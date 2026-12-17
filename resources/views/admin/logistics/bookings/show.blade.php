@extends('admin.layouts.app', ['title' => 'Booking Details'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-card-text"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Booking Details')</h5>
                        <div class="erp-sub">#{{ $booking->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.booking.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Bookings')</a>
                    @if (adminCan('admin.booking.edit') && ! $booking->record_locked)
                        <a href="{{ route('admin.booking.edit', $booking->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.booking.destroy') && ! $booking->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.booking.destroy', $booking->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $booking->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Forwarder')</dt>
                        <dd>{{ collect([optional($booking->forwarder)->code, optional($booking->forwarder)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Booking No.')</dt>
                        <dd>{{ $booking->booking_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Booked On')</dt>
                        <dd>{{ optional($booking->booked_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Cargo Cut-off')</dt>
                        <dd>{{ optional($booking->cut_off)->format('d M Y h:i A') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Container Type')</dt>
                        <dd>{{ __(\App\Support\Logistics::containerTypes()[$booking->container_type ?? ''] ?? (string) $booking->container_type) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Containers')</dt>
                        <dd>{{ $booking->container_qty }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Vessel / Flight')</dt>
                        <dd>{{ $booking->vessel }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('ETD')</dt>
                        <dd>{{ optional($booking->etd)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($booking->remarks)) !!}</dd>
                    </div>
                    @isset($booking->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($booking->status) }}">{{ $booking->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($booking->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($booking, 'entryuser')) @lang('by') {{ optional($booking->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($booking->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($booking, 'edituser') && $booking->edit_id) @lang('by') {{ optional($booking->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'booking', 'record' => $booking])
@endsection
