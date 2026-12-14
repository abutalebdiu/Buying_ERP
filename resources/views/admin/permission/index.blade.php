@extends('admin.layouts.app')
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <form action="{{ route('admin.permissions.update') }}" method="POST">
        @csrf
        <div class="row gy-4">
            @php
                $i = 0;
            @endphp
            @foreach ($permissions as $key => $permissionGroups)
                <div class="col-12">
                    <div class="card b-radius--10">
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">{{ $key }}</h5></div></div>
                        </div>
                        <div class="card-body">
                            <div class="row gx-5">

                                @foreach ($permissionGroups as $permission)
                                    @php
                                        $route = $routes->where('name', $permission->code)->first();
                                        $lastCharacter = substr($permission->code, -1);
                                    @endphp
                                    <div class="col-lg-4">
                                        <div class="form-group mb-3">
                                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                                <label
                                                    class="form-label {{ $lastCharacter == '.' ? 'bg-danger' : 'text-cyan' }}">{{ $permission->code }}</label>
                                                <span
                                                    class="badge @if (@$route['method'] == 'GET') bg--success @else bg--warning @endif">
                                                    {{ @$route['method'] }}
                                                </span>
                                            </div>
                                            <input type="hidden" name="permission[{{ $i }}][id]"
                                                value="{{ $permission->id }}">
                                            <div class="input-group w-auto">
                                                <span class="input-group-text">@lang('Name')</span>
                                                {{-- One row per permission, so a visible label each would be
                                                     698 of them; the route code beside it is the name. --}}
                                                <input type="text" name="permission[{{ $i }}][name]"
                                                    id="permission-name-{{ $i }}"
                                                    aria-label="{{ __('Name for') }} {{ $permission->code }}"
                                                    placeholder="Name" class="form-control"
                                                    value="{{ ucwords($permission->name) }}">
                                            </div>
                                        </div>
                                    </div>
                                    @php
                                        $i++;
                                    @endphp
                                @endforeach
                            </div>
                        </div>
                    </div>

                </div>

                @php
                    $i++;
                @endphp
            @endforeach
        </div>

        <button type="submit" class="btn btn-primary w-100 mt-3">@lang('Update permission')</button>

    </form>
    </div>
@endsection
