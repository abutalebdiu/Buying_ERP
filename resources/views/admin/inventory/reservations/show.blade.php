@extends('admin.layouts.app', ['title' => 'Reservation Details'])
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
                        <h5 class="erp-title">@lang('Reservation Details')</h5>
                        <div class="erp-sub">#{{ $reservation->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.reservation.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Reservations')</a>
                    @if (adminCan('admin.reservation.edit') && ! $reservation->record_locked)
                        <a href="{{ route('admin.reservation.edit', $reservation->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.reservation.destroy') && ! $reservation->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.reservation.destroy', $reservation->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Product')</dt>
                        <dd>{{ collect([optional($reservation->product)->code, optional($reservation->product)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Warehouse')</dt>
                        <dd>{{ collect([optional($reservation->warehouse)->code, optional($reservation->warehouse)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('For Order')</dt>
                        <dd>{{ $reservation->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($reservation->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($reservation->remarks)) !!}</dd>
                    </div>
                    @isset($reservation->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($reservation->status) }}">{{ $reservation->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($reservation->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($reservation, 'entryuser')) @lang('by') {{ optional($reservation->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($reservation->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($reservation, 'edituser') && $reservation->edit_id) @lang('by') {{ optional($reservation->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.inventory.partials.reservation-summary', ['item' => $reservation])
    </div>
@endsection
