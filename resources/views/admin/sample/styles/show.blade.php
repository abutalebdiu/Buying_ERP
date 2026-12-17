@extends('admin.layouts.app', ['title' => 'Style Details'])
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
                        <h5 class="erp-title">@lang('Style Details')</h5>
                        <div class="erp-sub">#{{ $style->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.style.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Styles')</a>
                    @if (adminCan('admin.style.edit'))
                        <a href="{{ route('admin.style.edit', $style->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.style.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.style.destroy', $style->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style No')</dt>
                        <dd>{{ $style->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($style->buyer)->code, optional($style->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer Brand')</dt>
                        <dd>{{ collect([optional($style->buyerBrand)->code, optional($style->buyerBrand)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Season')</dt>
                        <dd>{{ collect([optional($style->season)->code, optional($style->season)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Product Category')</dt>
                        <dd>{{ optional($style->productCategory)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Product')</dt>
                        <dd>{{ collect([optional($style->product)->code, optional($style->product)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Description')</dt>
                        <dd>{{ $style->description }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Gender')</dt>
                        <dd>{{ ['men' => 'Men', 'women' => 'Women', 'boys' => 'Boys', 'girls' => 'Girls', 'unisex' => 'Unisex', 'kids' => 'Kids', 'baby' => 'Baby'][$style->gender ?? ''] ?? $style->gender }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Composition')</dt>
                        <dd>{{ $style->composition }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Gsm')</dt>
                        <dd>{{ $style->gsm }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Size Set')</dt>
                        <dd>{{ optional($style->sizeSet)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('HS Code')</dt>
                        <dd>{{ optional($style->hsCode)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('UOM')</dt>
                        <dd>{{ collect([optional($style->uom)->code, optional($style->uom)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Image')</dt>
                        <dd>@if ($style->image)<img src="{{ asset('assets/images/style/' . $style->image) }}" alt="" class="img-thumbnail erp-thumb-lg">@else - @endif</dd>
                    </div>
                    @isset($style->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($style->status) }}">{{ $style->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($style->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($style, 'entryuser')) @lang('by') {{ optional($style->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($style->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($style, 'edituser') && $style->edit_id) @lang('by') {{ optional($style->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.partials.erp-related', [
            'title' => 'Style Colors',
            'route' => 'stylecolor',
            'rows' => $related['style_colors'] ?? collect(),
            'addQuery' => ['style_id' => $style->id],
            'columns' => [
                'Color' => fn ($r) => collect([optional($r->color)->code, optional($r->color)->name])->filter()->implode(' - '),
                'Buyer Color Code' => fn ($r) => $r->buyer_color_code,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Tech Packs',
            'route' => 'techpack',
            'rows' => $related['tech_packs'] ?? collect(),
            'addQuery' => ['style_id' => $style->id],
            'columns' => [
                'Version' => fn ($r) => $r->version,
                'Received On' => fn ($r) => optional($r->received_on)->format('d M Y'),
                'Note' => fn ($r) => \Illuminate\Support\Str::limit($r->note, 80),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'BOMs',
            'route' => 'bom',
            'rows' => $related['boms'] ?? collect(),
            'addQuery' => ['style_id' => $style->id],
            'columns' => [
                'Version' => fn ($r) => $r->version,
                'Is Active' => fn ($r) => $r->is_active ? __('Yes') : __('No'),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Samples',
            'route' => 'sample',
            'rows' => $related['samples'] ?? collect(),
            'addQuery' => ['style_id' => $style->id],
            'columns' => [
                'Code' => fn ($r) => $r->code,
                'Sample Type' => fn ($r) => collect([optional($r->sampleType)->code, optional($r->sampleType)->name])->filter()->implode(' - '),
                'Factory' => fn ($r) => collect([optional($r->factory)->code, optional($r->factory)->company_name])->filter()->implode(' - '),
                'Qty' => fn ($r) => \App\Lib\ErpFormat::number($r->qty, 3, 2),
                'Required On' => fn ($r) => optional($r->required_on)->format('d M Y'),
                'Sent On' => fn ($r) => optional($r->sent_on)->format('d M Y'),
                'Result' => fn ($r) => ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'][$r->result ?? ''] ?? $r->result,
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Lab Dips',
            'route' => 'labdip',
            'rows' => $related['lab_dips'] ?? collect(),
            'addQuery' => ['style_id' => $style->id],
            'columns' => [
                'Color' => fn ($r) => collect([optional($r->color)->code, optional($r->color)->name])->filter()->implode(' - '),
                'Submit No' => fn ($r) => $r->submit_no,
                'Submitted On' => fn ($r) => optional($r->submitted_on)->format('d M Y'),
                'Result' => fn ($r) => ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'][$r->result ?? ''] ?? $r->result,
                'Result On' => fn ($r) => optional($r->result_on)->format('d M Y'),
                'Factory' => fn ($r) => collect([optional($r->factory)->code, optional($r->factory)->company_name])->filter()->implode(' - '),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Trims Approvals',
            'route' => 'trimsapproval',
            'rows' => $related['trims_approvals'] ?? collect(),
            'addQuery' => ['style_id' => $style->id],
            'columns' => [
                'Product' => fn ($r) => collect([optional($r->product)->code, optional($r->product)->name])->filter()->implode(' - '),
                'Submitted On' => fn ($r) => optional($r->submitted_on)->format('d M Y'),
                'Result' => fn ($r) => ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'][$r->result ?? ''] ?? $r->result,
                'Result On' => fn ($r) => optional($r->result_on)->format('d M Y'),
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'style', 'record' => $style])
@endsection
