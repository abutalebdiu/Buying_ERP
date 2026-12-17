@extends('admin.layouts.app', ['title' => 'Sample Details'])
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
                        <h5 class="erp-title">@lang('Sample Details')</h5>
                        <div class="erp-sub">#{{ $sample->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.sample.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Samples')</a>
                    @if (adminCan('admin.sample.edit'))
                        <a href="{{ route('admin.sample.edit', $sample->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.sample.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.sample.destroy', $sample->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $sample->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style')</dt>
                        <dd>{{ optional($sample->style)->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sample Type')</dt>
                        <dd>{{ collect([optional($sample->sampleType)->code, optional($sample->sampleType)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($sample->factory)->code, optional($sample->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($sample->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Required On')</dt>
                        <dd>{{ optional($sample->required_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sent On')</dt>
                        <dd>{{ optional($sample->sent_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Courier')</dt>
                        <dd>{{ $sample->courier }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Awb No')</dt>
                        <dd>{{ $sample->awb_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Merchandiser')</dt>
                        <dd>{{ collect([optional($sample->merchandiser)->emp_id, optional($sample->merchandiser)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Result')</dt>
                        <dd>{{ ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'][$sample->result ?? ''] ?? $sample->result }}</dd>
                    </div>
                    @isset($sample->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($sample->status) }}">{{ $sample->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($sample->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($sample, 'entryuser')) @lang('by') {{ optional($sample->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($sample->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($sample, 'edituser') && $sample->edit_id) @lang('by') {{ optional($sample->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.partials.erp-related', [
            'title' => 'Sample Comments',
            'route' => 'samplecomment',
            'rows' => $related['sample_comments'] ?? collect(),
            'addQuery' => ['sample_id' => $sample->id],
            'columns' => [
                'Commented On' => fn ($r) => optional($r->commented_on)->format('d M Y'),
                'Comment' => fn ($r) => \Illuminate\Support\Str::limit($r->comment, 80),
                'Result' => fn ($r) => ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'][$r->result ?? ''] ?? $r->result,
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'sample', 'record' => $sample])
@endsection
