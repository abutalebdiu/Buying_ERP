@extends('admin.layouts.app', ['title' => 'Website Leads'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="row row-cols-2 row-cols-md-4 g-3 mb-3">
        @foreach (\App\Models\Website\WebsiteLead::STATUSES as $status)
            <div class="col">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <div class="text-muted small">@lang($status)</div>
                        <div class="fs-4 fw-bold">{{ $statusCounts[$status] ?? 0 }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <div class="small text-muted mb-2">@lang('Website clicks in the last 30 days')</div>
            <div class="d-flex flex-wrap gap-4">
                @foreach (\App\Models\Website\WebsiteClick::TYPES as $type => $label)
                    <div><span class="fw-bold fs-5">{{ $clickCounts[$type] ?? 0 }}</span> @lang($label)</div>
                @endforeach
            </div>
        </div>
    </div>

    @if (adminCan('admin.websitelead.settings'))
        <div class="card">
            <div class="card-body">
                @if (!$recipients)
                    <div class="alert alert-warning py-2">@lang('No notification email is set, so new leads are not emailed to anyone.')</div>
                @endif
                <form action="{{ route('admin.websitelead.settings') }}" method="POST" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-8">
                        <label class="form-label" for="lead_email">@lang('Email new leads to')</label>
                        <input type="text" id="lead_email" name="lead_email" class="form-control" maxlength="500"
                               value="{{ old('lead_email', implode(', ', $recipients)) }}"
                               placeholder="sales@example.com, manager@example.com">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">@lang('Save')</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <x-ajax-table :url="route('admin.websitelead.index')" id="leadTable" exports date-range
                          placeholder="Name, phone, email, product">
                <div class="col">
                    <select name="status" class="form-control" aria-label="@lang('Status')">
                        <option value="">@lang('All statuses')</option>
                        @foreach (\App\Models\Website\WebsiteLead::STATUSES as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>@lang($status)</option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <select name="type" class="form-control" aria-label="@lang('Type')">
                        <option value="">@lang('All types')</option>
                        @foreach (\App\Models\Website\WebsiteLead::TYPES as $type => $label)
                            <option value="{{ $type }}" @selected(request('type') === $type)>@lang($label)</option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>
    </div>
@endsection
