@extends('admin.layouts.app', ['title' => 'Style Color Details'])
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
                        <h5 class="erp-title">@lang('Style Color Details')</h5>
                        <div class="erp-sub">#{{ $stylecolor->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.stylecolor.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Style Colors')</a>
                    @if (adminCan('admin.stylecolor.edit'))
                        <a href="{{ route('admin.stylecolor.edit', $stylecolor->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.stylecolor.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.stylecolor.destroy', $stylecolor->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style')</dt>
                        <dd>{{ optional($stylecolor->style)->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Color')</dt>
                        <dd>{{ collect([optional($stylecolor->color)->code, optional($stylecolor->color)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer Color Code')</dt>
                        <dd>{{ $stylecolor->buyer_color_code }}</dd>
                    </div>
                    @isset($stylecolor->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($stylecolor->status) }}">{{ $stylecolor->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($stylecolor->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($stylecolor, 'entryuser')) @lang('by') {{ optional($stylecolor->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($stylecolor->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($stylecolor, 'edituser') && $stylecolor->edit_id) @lang('by') {{ optional($stylecolor->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
