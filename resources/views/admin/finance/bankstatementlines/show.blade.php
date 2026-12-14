@extends('admin.layouts.app', ['title' => 'Bank Statement Line Details'])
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
                        <h5 class="erp-title">@lang('Bank Statement Line Details')</h5>
                        <div class="erp-sub">#{{ $bankstatementline->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.bankstatementline.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Bank Statement Lines')</a>
                    @if (adminCan('admin.bankstatementline.edit') && ! $bankstatementline->record_locked)
                        <a href="{{ route('admin.bankstatementline.edit', $bankstatementline->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.bankstatementline.destroy') && ! $bankstatementline->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.bankstatementline.destroy', $bankstatementline->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Reconciliation')</dt>
                        <dd>{{ optional($bankstatementline->bankReconciliation)->id }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Date')</dt>
                        <dd>{{ optional($bankstatementline->line_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Narration')</dt>
                        <dd>{{ $bankstatementline->description }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Money Out')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($bankstatementline->debit, 2, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Money In')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($bankstatementline->credit, 2, 2) }}</dd>
                    </div>
                    @isset($bankstatementline->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($bankstatementline->status) }}">{{ $bankstatementline->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($bankstatementline->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($bankstatementline, 'entryuser')) @lang('by') {{ optional($bankstatementline->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($bankstatementline->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($bankstatementline, 'edituser') && $bankstatementline->edit_id) @lang('by') {{ optional($bankstatementline->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
