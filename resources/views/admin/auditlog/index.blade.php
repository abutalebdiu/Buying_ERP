@extends('admin.layouts.app', ['title' => 'Audit Log'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Who changed what')</h5></div></div>
            <div class="d-flex gap-2">
                @include('admin.board.partials.views', ['code' => 'auditlog.index'])
                <a href="{{ route('admin.auditlog.logins') }}" class="btn btn-outline-primary btn-sm">@lang('Login History')</a>
            </div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.auditlog.index')" id="auditTable" exports dateRange
                placeholder="Name, record type or screen">
                <div class="col">
                    <select name="event" class="form-select" aria-label="@lang('Action')">
                        <option value="">@lang('All actions')</option>
                        @foreach (['created', 'updated', 'restated', 'deleted'] as $event)
                            <option value="{{ $event }}" @selected(request('event') === $event)>{{ __(ucfirst($event)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <input type="number" name="record_id" class="form-control" min="1" value="{{ request('record_id') }}"
                        placeholder="@lang('Record no.')" aria-label="@lang('Record no.')">
                </div>
            </x-ajax-table>
        </div>
    </div>
    </div>
@endsection
