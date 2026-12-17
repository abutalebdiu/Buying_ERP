@extends('admin.layouts.app', ['title' => 'Factory Evaluation Details'])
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
                        <h5 class="erp-title">@lang('Factory Evaluation Details')</h5>
                        <div class="erp-sub">#{{ $factoryevaluation->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.factoryevaluation.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Factory Evaluations')</a>
                    @if (adminCan('admin.factoryevaluation.edit'))
                        <a href="{{ route('admin.factoryevaluation.edit', $factoryevaluation->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.factoryevaluation.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.factoryevaluation.destroy', $factoryevaluation->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($factoryevaluation->factory)->code, optional($factoryevaluation->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Evaluated On')</dt>
                        <dd>{{ optional($factoryevaluation->evaluated_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Evaluation Type')</dt>
                        <dd>{{ ['initial' => 'Initial (new factory)', 'periodic' => 'Periodic review', 'capacity' => 'Capacity check', 'technical' => 'Technical audit'][$factoryevaluation->type ?? ''] ?? $factoryevaluation->type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Score (out of 100)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($factoryevaluation->score, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Grade')</dt>
                        <dd>{{ ['A' => 'A - preferred', 'B' => 'B - approved', 'C' => 'C - approved with conditions', 'D' => 'D - not approved'][$factoryevaluation->grade ?? ''] ?? $factoryevaluation->grade }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Capacity (pcs / month)')</dt>
                        <dd>{{ $factoryevaluation->capacity_pcs_month }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sewing Lines')</dt>
                        <dd>{{ $factoryevaluation->lines }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Valid Until')</dt>
                        <dd>{{ optional($factoryevaluation->valid_until)->format('d M Y') }}</dd>
                    </div>
                    @isset($factoryevaluation->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($factoryevaluation->status) }}">{{ $factoryevaluation->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($factoryevaluation->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($factoryevaluation, 'entryuser')) @lang('by') {{ optional($factoryevaluation->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($factoryevaluation->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($factoryevaluation, 'edituser') && $factoryevaluation->edit_id) @lang('by') {{ optional($factoryevaluation->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
