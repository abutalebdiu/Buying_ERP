@extends('admin.layouts.app', ['title' => 'Parties'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php $current = array_key_exists((string) request('type'), $types) ? request('type') : null; @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-people"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Parties')</h5>
                        <div class="erp-sub">{{ $counts->sum() }} @lang('records in total') · @lang('buyers, factories, suppliers, forwarders, banks and more')</div>
                    </div>
                </div>
                @if (adminCan('admin.party.create'))
                    <a href="{{ route('admin.party.create', array_filter(['type' => $current])) }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg"></i> @lang('Add Party')
                    </a>
                @endif
            </div>
            <div class="card-body">
                <ul class="nav nav-pills erp-type-tabs flex-wrap gap-1 mb-3">
                    <li class="nav-item">
                        <a class="nav-link {{ $current ? '' : 'active' }}" href="{{ route('admin.party.index') }}">@lang('All') <span class="badge bg-light text-dark">{{ $counts->sum() }}</span></a>
                    </li>
                    @foreach ($types as $key => $label)
                        @if (($counts[$key] ?? 0) > 0 || in_array($key, \App\Http\Requests\Admin\Crm\PartyRequest::NEW_TYPES))
                            <li class="nav-item">
                                <a class="nav-link {{ $current === $key ? 'active' : '' }}" href="{{ route('admin.party.index', ['type' => $key]) }}">
                                    @lang($label) <span class="badge bg-light text-dark">{{ $counts[$key] ?? 0 }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
                <x-ajax-table :url="route('admin.party.index', array_filter(['type' => $current]))" id="partyTable" exports
                              placeholder="Code, Company, Contact, Mobile, Email">
                </x-ajax-table>
            </div>
        </div>
    </div>
@endsection
