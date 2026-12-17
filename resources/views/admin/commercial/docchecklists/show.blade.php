@extends('admin.layouts.app', ['title' => 'Checklist Item Details'])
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
                        <h5 class="erp-title">@lang('Checklist Item Details')</h5>
                        <div class="erp-sub">#{{ $docchecklist->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.docchecklist.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Document Checklist')</a>
                    @if (adminCan('admin.docchecklist.edit') && ! $docchecklist->record_locked)
                        <a href="{{ route('admin.docchecklist.edit', $docchecklist->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.docchecklist.destroy') && ! $docchecklist->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.docchecklist.destroy', $docchecklist->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $docchecklist->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Document')</dt>
                        <dd>{{ __(\App\Support\Export::DOC_TYPES[$docchecklist->doc_type ?? ''] ?? (string) $docchecklist->doc_type) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Required by Bank')</dt>
                        <dd>{{ $docchecklist->required ? __('Yes') : __('No') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Ready On')</dt>
                        <dd>{{ optional($docchecklist->ready_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Remarks')</dt>
                        <dd>{{ $docchecklist->remarks }}</dd>
                    </div>
                    @isset($docchecklist->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($docchecklist->status) }}">{{ $docchecklist->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($docchecklist->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($docchecklist, 'entryuser')) @lang('by') {{ optional($docchecklist->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($docchecklist->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($docchecklist, 'edituser') && $docchecklist->edit_id) @lang('by') {{ optional($docchecklist->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
