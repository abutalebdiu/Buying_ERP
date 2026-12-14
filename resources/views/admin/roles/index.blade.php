@extends('admin.layouts.app')
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>@lang('Action')</th>
                                    <th>@lang('SL')</th>
                                    <th>@lang('Name')</th>
                                    <th>@lang('Created At')</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($roles as $role)
                                    <tr>
                                        <td>

                                            <div class="btn-group">
                                                <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <a href="{{ route('admin.roles.edit', $role->id) }}"><i
                                                                class="la la-pencil"></i>@lang('Edit')</a>
                                                    </li>

                                                </ul>
                                            </div>


                                        </td>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $role->name }}</td>
                                        <td>{{ showDateTime($role->created_at) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="text-muted text-center" colspan="100%">{{ __($emptyMessage) }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection

{{-- @can() needs a Gate, and this application defines none — it authorises
     through Role::hasPermission(), the same check AdminPermissionMiddleware
     runs. So this was false for everybody, including the super admin, and the
     Add New button had never once appeared. --}}
@if (\App\Models\Role::hasPermission('admin.roles.add'))
    @push('breadcrumb-plugins')
        <a href="{{ route('admin.roles.add') }}" class="btn btn-outline-primary"><i class="la la-plus"></i>
            @lang('Add New')</a>
    @endpush
@endif
