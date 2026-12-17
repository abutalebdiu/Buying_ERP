@extends('admin.layouts.app', ['title' => 'Trip Details'])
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
                        <h5 class="erp-title">@lang('Trip Details')</h5>
                        <div class="erp-sub">#{{ $travelrequest->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.travelrequest.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Office Travel')</a>
                    @if (adminCan('admin.travelrequest.edit') && ! $travelrequest->record_locked)
                        <a href="{{ route('admin.travelrequest.edit', $travelrequest->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.travelrequest.destroy') && ! $travelrequest->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.travelrequest.destroy', $travelrequest->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Employee')</dt>
                        <dd>{{ collect([optional($travelrequest->employee)->emp_id, optional($travelrequest->employee)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Purpose')</dt>
                        <dd>{{ $travelrequest->purpose }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Destination')</dt>
                        <dd>{{ $travelrequest->destination }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Leaving On')</dt>
                        <dd>{{ optional($travelrequest->from_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Back On')</dt>
                        <dd>{{ optional($travelrequest->to_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Travel By')</dt>
                        <dd>{{ ['air' => 'Air', 'train' => 'Train', 'bus' => 'Bus', 'launch' => 'Launch / ship', 'car' => 'Hired car', 'office_vehicle' => 'Office vehicle', 'other' => 'Other'][$travelrequest->travel_mode ?? ''] ?? $travelrequest->travel_mode }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Office Vehicle')</dt>
                        <dd>{{ optional($travelrequest->vehicle)->reg_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expected Cost (BDT)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($travelrequest->estimated_cost, 2, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Advance (BDT)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($travelrequest->advance, 2, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($travelrequest->remarks)) !!}</dd>
                    </div>
                    @isset($travelrequest->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($travelrequest->status) }}">{{ $travelrequest->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($travelrequest->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($travelrequest, 'entryuser')) @lang('by') {{ optional($travelrequest->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($travelrequest->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($travelrequest, 'edituser') && $travelrequest->edit_id) @lang('by') {{ optional($travelrequest->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.hr.partials.trip-actions', ['item' => $travelrequest])
    </div>
@endsection
