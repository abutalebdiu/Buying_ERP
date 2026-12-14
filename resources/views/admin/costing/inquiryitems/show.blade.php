@extends('admin.layouts.app', ['title' => 'Inquiry Item Details'])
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
                        <h5 class="erp-title">@lang('Inquiry Item Details')</h5>
                        <div class="erp-sub">#{{ $inquiryitem->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.inquiryitem.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Inquiry Items')</a>
                    @if (adminCan('admin.inquiryitem.edit'))
                        <a href="{{ route('admin.inquiryitem.edit', $inquiryitem->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.inquiryitem.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.inquiryitem.destroy', $inquiryitem->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Inquiry')</dt>
                        <dd>{{ optional($inquiryitem->inquiry)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style')</dt>
                        <dd>{{ optional($inquiryitem->style)->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($inquiryitem->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('UOM')</dt>
                        <dd>{{ collect([optional($inquiryitem->uom)->code, optional($inquiryitem->uom)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Target Price')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($inquiryitem->target_price, 4, 2) }}</dd>
                    </div>
                    @isset($inquiryitem->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($inquiryitem->status) }}">{{ $inquiryitem->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($inquiryitem->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($inquiryitem, 'entryuser')) @lang('by') {{ optional($inquiryitem->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($inquiryitem->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($inquiryitem, 'edituser') && $inquiryitem->edit_id) @lang('by') {{ optional($inquiryitem->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
