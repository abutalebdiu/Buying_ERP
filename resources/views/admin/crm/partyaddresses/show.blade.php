@extends('admin.layouts.app', ['title' => 'Party Address Details'])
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
                        <h5 class="erp-title">@lang('Party Address Details')</h5>
                        <div class="erp-sub">#{{ $partyaddress->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.partyaddress.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Party Addresses')</a>
                    @if (adminCan('admin.partyaddress.edit'))
                        <a href="{{ route('admin.partyaddress.edit', $partyaddress->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.partyaddress.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.partyaddress.destroy', $partyaddress->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Party')</dt>
                        <dd>{{ collect([optional($partyaddress->user)->code, optional($partyaddress->user)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Type')</dt>
                        <dd>{{ ['bill_to' => 'Bill to', 'ship_to' => 'Ship to', 'notify' => 'Notify party', 'office' => 'Office', 'factory' => 'Factory', 'warehouse' => 'Warehouse'][$partyaddress->type ?? ''] ?? $partyaddress->type }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Address')</dt>
                        <dd>{!! nl2br(e($partyaddress->address)) !!}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Country')</dt>
                        <dd>{{ optional($partyaddress->country)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Port')</dt>
                        <dd>{{ collect([optional($partyaddress->port)->code, optional($partyaddress->port)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    @isset($partyaddress->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($partyaddress->status) }}">{{ $partyaddress->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($partyaddress->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($partyaddress, 'entryuser')) @lang('by') {{ optional($partyaddress->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($partyaddress->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($partyaddress, 'edituser') && $partyaddress->edit_id) @lang('by') {{ optional($partyaddress->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
