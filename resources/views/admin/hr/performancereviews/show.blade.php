@extends('admin.layouts.app', ['title' => 'Performance Review Details'])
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
                        <h5 class="erp-title">@lang('Performance Review Details')</h5>
                        <div class="erp-sub">#{{ $performancereview->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.performancereview.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Performance Reviews')</a>
                    @if (adminCan('admin.performancereview.edit') && ! $performancereview->record_locked)
                        <a href="{{ route('admin.performancereview.edit', $performancereview->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.performancereview.destroy') && ! $performancereview->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.performancereview.destroy', $performancereview->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Employee')</dt>
                        <dd>{{ collect([optional($performancereview->employee)->emp_id, optional($performancereview->employee)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Period (2026, 2026-H1, 2026-Q2)')</dt>
                        <dd>{{ $performancereview->period }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Reviewer')</dt>
                        <dd>{{ collect([optional($performancereview->reviewer)->emp_id, optional($performancereview->reviewer)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Reviewed On')</dt>
                        <dd>{{ optional($performancereview->reviewed_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Score (%)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($performancereview->score, 4, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Overall Comment')</dt>
                        <dd>{!! nl2br(e($performancereview->comment)) !!}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Strengths')</dt>
                        <dd>{!! nl2br(e($performancereview->strengths)) !!}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('To Improve')</dt>
                        <dd>{!! nl2br(e($performancereview->improvements)) !!}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Goals for Next Period')</dt>
                        <dd>{!! nl2br(e($performancereview->goals)) !!}</dd>
                    </div>
                    @isset($performancereview->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($performancereview->status) }}">{{ $performancereview->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($performancereview->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($performancereview, 'entryuser')) @lang('by') {{ optional($performancereview->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($performancereview->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($performancereview, 'edituser') && $performancereview->edit_id) @lang('by') {{ optional($performancereview->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.hr.partials.review-actions', ['item' => $performancereview])
    </div>
@endsection
