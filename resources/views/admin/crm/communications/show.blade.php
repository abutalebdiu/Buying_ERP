@extends('admin.layouts.app', ['title' => 'Communication Details'])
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
                        <h5 class="erp-title">@lang('Communication Details')</h5>
                        <div class="erp-sub">#{{ $communication->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.communication.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Communications')</a>
                    @if (adminCan('admin.communication.edit'))
                        <a href="{{ route('admin.communication.edit', $communication->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.communication.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.communication.destroy', $communication->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Party Type')</dt>
                        <dd>{{ ['App\\Models\\User' => 'Party'][$communication->related_type ?? ''] ?? $communication->related_type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Party')</dt>
                        <dd>{{ collect([optional($communication->related)->code, optional($communication->related)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Type')</dt>
                        <dd>{{ ['call' => 'Phone call', 'meeting' => 'Meeting', 'email' => 'Email', 'visit' => 'Visit', 'video' => 'Video call', 'message' => 'Message'][$communication->type ?? ''] ?? $communication->type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Subject')</dt>
                        <dd>{{ $communication->subject }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Body')</dt>
                        <dd>{!! nl2br(e($communication->body)) !!}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Happened At')</dt>
                        <dd>{{ optional($communication->happened_at)->format('d M Y h:i A') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Next Action On')</dt>
                        <dd>{{ optional($communication->next_action_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Owner')</dt>
                        <dd>{{ optional($communication->owner)->name }}</dd>
                    </div>
                    @isset($communication->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($communication->status) }}">{{ $communication->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($communication->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($communication, 'entryuser')) @lang('by') {{ optional($communication->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($communication->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($communication, 'edituser') && $communication->edit_id) @lang('by') {{ optional($communication->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
