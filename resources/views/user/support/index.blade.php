@extends('user.layouts.app')
@section('content')
    <div class="table-responsive--md table-responsive">
        <div class="text-end pb-3">
            <a href="{{ route('support.open') }}" class="btn btn-sm btn-base mb-2"> <i class="fa fa-plus"></i>
                @lang('New Support')</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>@lang('Action')</th>
                        <th>@lang('Subject')</th>
                        <th>@lang('Status')</th>
                        <th>@lang('Last Reply')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($supports as $support)
                        <tr>
                            <td>
                                <div class="btn-group">
                                    <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a href="{{ route('support.view', $support->ticket) }}" class="dropdown-item"><i class="bi bi-eye"></i> @lang('Details')</a>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                            <td> <span> [#{{ $support->ticket }}]
                                    {{ __($support->subject) }} </span></td>
                            <td>
                                @php echo $support->statusBadge; @endphp
                            </td>

                            <td>{{ diffForHumans($support->last_reply) }} </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="text-center">{{ __($emptyMessage) }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $supports->links() }}

    </div>
@endsection

@push('title')
    <h5>@lang('Supports')</h5>
@endpush
