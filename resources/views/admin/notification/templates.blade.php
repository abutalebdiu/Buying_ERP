@extends('admin.layouts.app',['title'=> 'Notification Templates'])
@section('panel')
<div class="row">
	<div class="col-lg-12">
        <div class="card">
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
@endsection
