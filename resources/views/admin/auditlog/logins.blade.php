@extends('admin.layouts.app', ['title' => 'Login History'])
@section('panel')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">@lang('Sign-ins, failures and sign-outs')</h6>
            <div class="d-flex gap-2">
                @include('admin.board.partials.views', ['code' => 'auditlog.logins'])
                <a href="{{ route('admin.auditlog.index') }}" class="btn btn-outline-primary btn-sm">@lang('Audit Log')</a>
            </div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.auditlog.logins')" id="loginTable" exports dateRange
                placeholder="User, IP or result">
            </x-ajax-table>
        </div>
    </div>
@endsection
