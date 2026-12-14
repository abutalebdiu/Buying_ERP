@extends('admin.layouts.app', ['title' => 'Party Contact Details'])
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
                        <h5 class="erp-title">@lang('Party Contact Details')</h5>
                        <div class="erp-sub">#{{ $partycontact->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.partycontact.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Party Contacts')</a>
                    @if (adminCan('admin.partycontact.edit'))
                        <a href="{{ route('admin.partycontact.edit', $partycontact->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.partycontact.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.partycontact.destroy', $partycontact->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Party')</dt>
                        <dd>{{ collect([optional($partycontact->user)->code, optional($partycontact->user)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $partycontact->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Designation')</dt>
                        <dd>{{ $partycontact->designation }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Email')</dt>
                        <dd>{{ $partycontact->email }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Phone')</dt>
                        <dd>{{ $partycontact->phone }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Is Primary')</dt>
                        <dd>{{ $partycontact->is_primary ? __('Yes') : __('No') }}</dd>
                    </div>
                    @isset($partycontact->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($partycontact->status) }}">{{ $partycontact->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($partycontact->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($partycontact, 'entryuser')) @lang('by') {{ optional($partycontact->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($partycontact->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($partycontact, 'edituser') && $partycontact->edit_id) @lang('by') {{ optional($partycontact->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
