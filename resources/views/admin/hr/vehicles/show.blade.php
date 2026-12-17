@extends('admin.layouts.app', ['title' => 'Vehicle Details'])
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
                        <h5 class="erp-title">@lang('Vehicle Details')</h5>
                        <div class="erp-sub">#{{ $vehicle->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.vehicle.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Vehicles')</a>
                    @if (adminCan('admin.vehicle.edit') && ! $vehicle->record_locked)
                        <a href="{{ route('admin.vehicle.edit', $vehicle->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.vehicle.destroy') && ! $vehicle->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.vehicle.destroy', $vehicle->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Registration No.')</dt>
                        <dd>{{ $vehicle->reg_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Make & Model')</dt>
                        <dd>{{ $vehicle->model }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Fuel')</dt>
                        <dd>{{ ['octane' => 'Octane', 'petrol' => 'Petrol', 'diesel' => 'Diesel', 'cng' => 'CNG', 'lpg' => 'LPG', 'hybrid' => 'Hybrid', 'electric' => 'Electric'][$vehicle->fuel_type ?? ''] ?? $vehicle->fuel_type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Branch')</dt>
                        <dd>{{ collect([optional($vehicle->branch)->code, optional($vehicle->branch)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Fixed Asset (optional)')</dt>
                        <dd>{{ collect([optional($vehicle->asset)->code, optional($vehicle->asset)->title])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Driver')</dt>
                        <dd>{{ collect([optional($vehicle->driver)->emp_id, optional($vehicle->driver)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Fitness Expires On')</dt>
                        <dd>{{ optional($vehicle->fitness_expires_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Tax Token Expires On')</dt>
                        <dd>{{ optional($vehicle->tax_token_expires_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Insurance Expires On')</dt>
                        <dd>{{ optional($vehicle->insurance_expires_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Route Permit Expires On')</dt>
                        <dd>{{ optional($vehicle->route_permit_expires_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($vehicle->remarks)) !!}</dd>
                    </div>
                    @isset($vehicle->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($vehicle->status) }}">{{ $vehicle->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($vehicle->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($vehicle, 'entryuser')) @lang('by') {{ optional($vehicle->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($vehicle->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($vehicle, 'edituser') && $vehicle->edit_id) @lang('by') {{ optional($vehicle->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.hr.partials.vehicle-papers', ['item' => $vehicle])
    </div>
    @include('admin.partials.attachments', ['type' => 'vehicle', 'record' => $vehicle])
@endsection
