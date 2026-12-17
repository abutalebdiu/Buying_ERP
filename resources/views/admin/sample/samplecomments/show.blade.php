@extends('admin.layouts.app', ['title' => 'Sample Comment Details'])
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
                        <h5 class="erp-title">@lang('Sample Comment Details')</h5>
                        <div class="erp-sub">#{{ $samplecomment->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.samplecomment.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Sample Comments')</a>
                    @if (adminCan('admin.samplecomment.edit'))
                        <a href="{{ route('admin.samplecomment.edit', $samplecomment->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.samplecomment.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.samplecomment.destroy', $samplecomment->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sample')</dt>
                        <dd>{{ optional($samplecomment->sample)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commented On')</dt>
                        <dd>{{ optional($samplecomment->commented_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Comment')</dt>
                        <dd>{!! nl2br(e($samplecomment->comment)) !!}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Result')</dt>
                        <dd>{{ ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'][$samplecomment->result ?? ''] ?? $samplecomment->result }}</dd>
                    </div>
                    @isset($samplecomment->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($samplecomment->status) }}">{{ $samplecomment->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($samplecomment->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($samplecomment, 'entryuser')) @lang('by') {{ optional($samplecomment->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($samplecomment->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($samplecomment, 'edituser') && $samplecomment->edit_id) @lang('by') {{ optional($samplecomment->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
