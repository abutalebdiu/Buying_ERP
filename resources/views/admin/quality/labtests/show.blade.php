@extends('admin.layouts.app', ['title' => 'Lab Test Details'])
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
                        <h5 class="erp-title">@lang('Lab Test Details')</h5>
                        <div class="erp-sub">#{{ $labtest->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.labtest.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Lab Tests')</a>
                    @if (adminCan('admin.labtest.edit') && ! $labtest->record_locked)
                        <a href="{{ route('admin.labtest.edit', $labtest->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.labtest.destroy') && ! $labtest->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.labtest.destroy', $labtest->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $labtest->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style')</dt>
                        <dd>{{ optional($labtest->style)->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Lab')</dt>
                        <dd>{{ collect([optional($labtest->lab)->code, optional($labtest->lab)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Test')</dt>
                        <dd>{{ ['composition' => 'Fibre composition', 'color_fastness' => 'Colour fastness', 'shrinkage' => 'Dimensional stability (shrinkage)', 'pilling' => 'Pilling', 'strength' => 'Tensile / seam strength', 'weight' => 'Fabric weight (GSM)', 'ph' => 'pH value', 'azo' => 'Azo dyes / restricted chemicals', 'formaldehyde' => 'Formaldehyde', 'flammability' => 'Flammability', 'other' => 'Other'][$labtest->test_type ?? ''] ?? $labtest->test_type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sent On')</dt>
                        <dd>{{ optional($labtest->sent_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Result On')</dt>
                        <dd>{{ optional($labtest->result_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Result')</dt>
                        <dd>{{ ['pending' => 'Waiting for result', 'pass' => 'Pass', 'fail' => 'Fail'][$labtest->result ?? ''] ?? $labtest->result }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Report No.')</dt>
                        <dd>{{ $labtest->report_no }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($labtest->remarks)) !!}</dd>
                    </div>
                    @isset($labtest->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($labtest->status) }}">{{ $labtest->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($labtest->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($labtest, 'entryuser')) @lang('by') {{ optional($labtest->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($labtest->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($labtest, 'edituser') && $labtest->edit_id) @lang('by') {{ optional($labtest->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'labtest', 'record' => $labtest])
@endsection
