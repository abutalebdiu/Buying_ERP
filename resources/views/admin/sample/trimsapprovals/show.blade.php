@extends('admin.layouts.app', ['title' => 'Trims Approval Details'])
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
                        <h5 class="erp-title">@lang('Trims Approval Details')</h5>
                        <div class="erp-sub">#{{ $trimsapproval->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.trimsapproval.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Trims Approvals')</a>
                    @if (adminCan('admin.trimsapproval.edit'))
                        <a href="{{ route('admin.trimsapproval.edit', $trimsapproval->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.trimsapproval.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.trimsapproval.destroy', $trimsapproval->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style')</dt>
                        <dd>{{ optional($trimsapproval->style)->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Product')</dt>
                        <dd>{{ collect([optional($trimsapproval->product)->code, optional($trimsapproval->product)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Submitted On')</dt>
                        <dd>{{ optional($trimsapproval->submitted_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Result')</dt>
                        <dd>{{ ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'][$trimsapproval->result ?? ''] ?? $trimsapproval->result }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Result On')</dt>
                        <dd>{{ optional($trimsapproval->result_on)->format('d M Y') }}</dd>
                    </div>
                    @isset($trimsapproval->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($trimsapproval->status) }}">{{ $trimsapproval->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($trimsapproval->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($trimsapproval, 'entryuser')) @lang('by') {{ optional($trimsapproval->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($trimsapproval->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($trimsapproval, 'edituser') && $trimsapproval->edit_id) @lang('by') {{ optional($trimsapproval->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'trimsapproval', 'record' => $trimsapproval])
@endsection
