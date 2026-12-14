@extends('admin.layouts.app')
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $isSuperAdmin = auth()->guard('admin')->id() == \App\Http\Controllers\Admin\Auth\StaffController::SUPER_ADMIN;
    @endphp
    <form action="{{ route('admin.roles.save', @$role->id) }}" method="post">
        @csrf
        <div class="row gy-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group">
                            <label for="name">@lang('Name')</label>
                            <input type="text" id="name" name="name" class="form-control" value="{{ old('name', @$role->name) }}">
                        </div>

                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-plus-square"></i></span><div><h5 class="erp-title">@lang('Set Permissions')</h5></div></div>
                    </div>
                    <div class="card-body">
                        <div class="row gy-4">
                            @foreach ($permissionGroups as $key => $permissionGroup)
                                <div class="col-12">
                                    <div class="permission-item">
                                        <div class="row gy-2 justify-content-center align-items-center">
                                            <div class="col-sm-3">
                                                <span>{{ Str::replaceLast('Controller', '', $key) }}</span>
                                            </div>
                                            <div class="col-sm-9">
                                                <div class="d-flex flex-wrap gap-3">
                                                    @foreach ($permissionGroup as $permission)
                                                        @php
                                                            // Restricted means the super admin's to grant — see
                                                            // App\Lib\PermissionPolicy. Shown, with the reason on hover,
                                                            // rather than hidden: somebody has to be able to read the
                                                            // policy off the screen it applies to.
                                                            $restrictedBecause = \App\Lib\PermissionPolicy::reason($permission->code);
                                                            $locked = $restrictedBecause && !$isSuperAdmin;
                                                        @endphp
                                                        <div class="custom-control custom-checkbox form-check-primary">
                                                            <input type="checkbox" class="custom-control-input"
                                                                name="permissions[]" value="{{ $permission->id }}"
                                                                @disabled($locked)
                                                                id="customCheck{{ $permission->id }}">
                                                            <label class="custom-control-label @if($restrictedBecause) text-muted @endif"
                                                                @if ($restrictedBecause) title="{{ $restrictedBecause }}" @endif
                                                                for="customCheck{{ $permission->id }}">{{ $permission->name }}@if ($restrictedBecause)
                                                                    <i class="las la-lock ms-1" aria-hidden="true"></i><span class="visually-hidden">@lang('super admin only')</span>
                                                                @endif</label>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary h-45 w-100">@lang('Update Role')</button>
                        </div>
                    </div>
                </div>
            </div>

        

        </div>
    </form>
    </div>
@endsection


    @push('breadcrumb-plugins')
        <x-back route="{{ route('admin.roles.index') }}" />
    @endpush



@push('style')
    <style>
        .permission-item {
            background: #fafafa;
            border: 1px solid #f7f7f7;
            padding: 1rem;
        }
    </style>
@endpush

@push('script')
    @push('script')
        <script>
            (function($) {
                "use strict";
                @isset($permissions)
                    $('input[name="permissions[]"]').val(@json($permissions));
                @endif
            })(jQuery);
        </script>
    @endpush
@endpush
