@extends('admin.layouts.app', ['title' => 'System Health'])

@section('panel')
    @php
        $icons = ['ok' => ['bi-check-circle-fill', 'success', 'OK'], 'warn' => ['bi-exclamation-circle-fill', 'warning', 'Check'], 'fail' => ['bi-x-circle-fill', 'danger', 'Fix']];
    @endphp
    <div class="row g-3 mb-3">
        @foreach (['ok' => 'Ready', 'warn' => 'To check', 'fail' => 'To fix'] as $state => $label)
            <div class="col-12 col-md-4">
                <div class="card h-100 border-{{ $icons[$state][1] }}">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="bi {{ $icons[$state][0] }} fs-2 text-{{ $icons[$state][1] }}"></i>
                        <div>
                            <div class="fs-4 fw-semibold">{{ $count[$state] }}</div>
                            <div class="text-muted small">@lang($label)</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="alert alert-info small">
        <i class="bi bi-info-circle"></i>
        @lang('This page only reads the server; it changes nothing. The same check runs on the server with:')
        <code>php artisan erp:go-live-check</code>
        @if (! $hostMatches)
            <br><i class="bi bi-exclamation-triangle"></i> @lang('APP_URL in .env does not match the address you opened this page at.')
        @endif
    </div>

    @foreach ($groups as $group => $checks)
        <div class="card mb-3">
            <div class="card-header fw-semibold">@lang($group)</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th style="width:110px">@lang('State')</th><th>@lang('Item')</th><th>@lang('Found')</th><th>@lang('How to fix')</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($checks as $c)
                            <tr>
                                <td><span class="badge bg-{{ $icons[$c['state']][1] }}"><i class="bi {{ $icons[$c['state']][0] }}"></i> @lang($icons[$c['state']][2])</span></td>
                                <td>@lang($c['label'])</td>
                                <td class="text-break">{{ $c['found'] }}</td>
                                <td class="small text-muted">{{ $c['state'] === 'ok' ? '' : $c['fix'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
@endsection
