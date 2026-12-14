@extends('admin.layouts.app', ['title' => 'Comparative Statement Details'])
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
                        <h5 class="erp-title">@lang('Comparative Statement Details')</h5>
                        <div class="erp-sub">#{{ $comparativestatement->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.comparativestatement.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Comparative Statements')</a>
                    @if (adminCan('admin.comparativestatement.edit'))
                        <a href="{{ route('admin.comparativestatement.edit', $comparativestatement->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.comparativestatement.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.comparativestatement.destroy', $comparativestatement->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('RFQ')</dt>
                        <dd>{{ optional($comparativestatement->rfq)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Chosen Quote')</dt>
                        <dd>{{ $comparativestatement->choice_label }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Why this factory')</dt>
                        <dd>{!! nl2br(e($comparativestatement->reason)) !!}</dd>
                    </div>
                    @isset($comparativestatement->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($comparativestatement->status) }}">{{ $comparativestatement->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($comparativestatement->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($comparativestatement, 'entryuser')) @lang('by') {{ optional($comparativestatement->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($comparativestatement->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($comparativestatement, 'edituser') && $comparativestatement->edit_id) @lang('by') {{ optional($comparativestatement->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.sourcing.partials.statement-approval', ['item' => $comparativestatement])
    </div>
@endsection
