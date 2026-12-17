@extends('admin.layouts.app', ['title' => 'Holiday Details'])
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
                        <h5 class="erp-title">@lang('Holiday Details')</h5>
                        <div class="erp-sub">#{{ $holiday->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.holiday.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Holidays')</a>
                    @if (adminCan('admin.holiday.edit') && ! $holiday->record_locked)
                        <a href="{{ route('admin.holiday.edit', $holiday->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.holiday.destroy') && ! $holiday->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.holiday.destroy', $holiday->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Date')</dt>
                        <dd>{{ optional($holiday->holiday_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Holiday')</dt>
                        <dd>{{ $holiday->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Type')</dt>
                        <dd>{{ ['public' => 'Public holiday', 'festival' => 'Festival', 'weekly' => 'Weekly off', 'company' => 'Company holiday'][$holiday->type ?? ''] ?? $holiday->type }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($holiday->remarks)) !!}</dd>
                    </div>
                    @isset($holiday->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($holiday->status) }}">{{ $holiday->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($holiday->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($holiday, 'entryuser')) @lang('by') {{ optional($holiday->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($holiday->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($holiday, 'edituser') && $holiday->edit_id) @lang('by') {{ optional($holiday->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
