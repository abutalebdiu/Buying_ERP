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
                    @if (adminCan('admin.vehicle.edit'))
                        <a href="{{ route('admin.vehicle.edit', $vehicle->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.vehicle.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.vehicle.destroy', $vehicle->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Reg. No.')</dt>
                        <dd>{{ $vehicle->reg_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Model')</dt>
                        <dd>{{ $vehicle->model }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Driver')</dt>
                        <dd>{{ optional($vehicle->driver)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Fitness Expires On')</dt>
                        <dd>{{ optional($vehicle->fitness_expires_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Tax Token Expires On')</dt>
                        <dd>{{ optional($vehicle->tax_token_expires_on)->format('d M Y') }}</dd>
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
    </div>
@endsection
