@extends('admin.layouts.app', ['title' => 'Tracking Event Details'])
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
                        <h5 class="erp-title">@lang('Tracking Event Details')</h5>
                        <div class="erp-sub">#{{ $shipmentevent->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.shipmentevent.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Tracking Events')</a>
                    @if (adminCan('admin.shipmentevent.edit') && ! $shipmentevent->record_locked)
                        <a href="{{ route('admin.shipmentevent.edit', $shipmentevent->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.shipmentevent.destroy') && ! $shipmentevent->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.shipmentevent.destroy', $shipmentevent->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $shipmentevent->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Event')</dt>
                        <dd>{{ $shipmentevent->event_label }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Date & Time')</dt>
                        <dd>{{ optional($shipmentevent->happened_at)->format('d M Y h:i A') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Place')</dt>
                        <dd>{{ $shipmentevent->location }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Note')</dt>
                        <dd>{{ $shipmentevent->note }}</dd>
                    </div>
                    @isset($shipmentevent->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($shipmentevent->status) }}">{{ $shipmentevent->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($shipmentevent->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($shipmentevent, 'entryuser')) @lang('by') {{ optional($shipmentevent->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($shipmentevent->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($shipmentevent, 'edituser') && $shipmentevent->edit_id) @lang('by') {{ optional($shipmentevent->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
