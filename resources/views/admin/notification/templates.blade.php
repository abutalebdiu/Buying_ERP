@extends('admin.layouts.app',['title'=> 'Notification Templates'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
<div class="row">
	<div class="col-lg-12">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">@lang('Notification Templates')</h5></div></div>
            </div>
            <div class="card-body">
                <div class="table-responsive--sm table-responsive">
                    <table class="table">
                        <thead class="table-light">
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('Name')</th>
                            <th>@lang('Subject')</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($templates as $template)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.setting.notification.template.edit', $template->id) }}"
                                                    class="dropdown-item editGatewayBtn"><i class="la la-pencil"></i> @lang('Edit')</a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td>{{ __($template->name) }}</td>
                                <td>{{ __($template->subj) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">{{ __($emptyMessage) }}</td>
                            </tr>
                        @endforelse

                        </tbody>
                    </table><!-- table end -->
                </div>
            </div>
        </div>
    </div>
</div>
    </div>
@endsection
