@extends('admin.layouts.app', ['title' => 'Lab Dip Details'])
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
                        <h5 class="erp-title">@lang('Lab Dip Details')</h5>
                        <div class="erp-sub">#{{ $labdip->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.labdip.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Lab Dips')</a>
                    @if (adminCan('admin.labdip.edit'))
                        <a href="{{ route('admin.labdip.edit', $labdip->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.labdip.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.labdip.destroy', $labdip->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style')</dt>
                        <dd>{{ optional($labdip->style)->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Color')</dt>
                        <dd>{{ collect([optional($labdip->color)->code, optional($labdip->color)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($labdip->factory)->code, optional($labdip->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Submit No')</dt>
                        <dd>{{ $labdip->submit_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Submitted On')</dt>
                        <dd>{{ optional($labdip->submitted_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Result')</dt>
                        <dd>{{ ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'][$labdip->result ?? ''] ?? $labdip->result }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Result On')</dt>
                        <dd>{{ optional($labdip->result_on)->format('d M Y') }}</dd>
                    </div>
                    @isset($labdip->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($labdip->status) }}">{{ $labdip->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($labdip->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($labdip, 'entryuser')) @lang('by') {{ optional($labdip->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($labdip->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($labdip, 'edituser') && $labdip->edit_id) @lang('by') {{ optional($labdip->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'labdip', 'record' => $labdip])
@endsection
