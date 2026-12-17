@extends('admin.layouts.app', ['title' => 'Employee Requests'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.employeerequest.index') }}" class="btn btn-sm {{ $type ? 'btn-outline-secondary' : 'btn-primary' }}">
                    @lang('All') <span class="badge bg-light text-dark">{{ array_sum($counts) }}</span>
                </a>
                @foreach (\App\Lib\EmployeeRequests::TYPES as $key => $config)
                    <a href="{{ route('admin.employeerequest.index', ['type' => $key]) }}"
                       class="btn btn-sm {{ $type === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                        <i class="bi {{ $config['icon'] }}"></i> {{ __($config['label']) }}
                        @if ($counts[$key])
                            <span class="badge bg-danger">{{ $counts[$key] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Waiting for a decision')</h5></div></div></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th class="text-end">@lang('Action')</th><th>@lang('Submitted')</th><th>@lang('Employee')</th>
                            <th>@lang('Type')</th><th>@lang('Request')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $item)
                            @php
                                ['type' => $kind, 'config' => $config, 'row' => $row] = $item;
                                $who = $employees[$row->employee_id ?? ''] ?? null;
                            @endphp
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @if ($config['review'])
                                                <li>
                                                    <a href="{{ route('admin.employeerequest.show', [$kind, $row->id]) }}" class="dropdown-item"><i class="bi bi-check2-square"></i> @lang('Review')</a>
                                                </li>
                                            @else
                                                @if ($kind === 'serviceinvoice')
                                                    {{-- The money is set on the review screen, not here. --}}
                                                    <li>
                                                        <a href="{{ route('admin.serviceinvoice.review', $row->id) }}" class="dropdown-item"><i class="bi bi-check2-square"></i> @lang('Review')</a>
                                                    </li>
                                                @else
                                                    <li>
                                                        <a href="{{ route('admin.' . $kind . '.show', $row->id) }}" class="dropdown-item"><i class="bi bi-eye"></i> @lang('View')</a>
                                                    </li>
                                                @endif
                                                @if (in_array($kind, ['requisition', 'quotation', 'expense']))
                                                    <li>
                                                        <a href="{{ route('admin.' . $kind . '.edit', $row->id) }}" class="dropdown-item"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                                                    </li>
                                                @endif
                                                <li>
                                                    <form action="{{ route('admin.' . $kind . '.approve', $row->id) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="dropdown-item text-success"><i class="bi bi-check-lg"></i> @lang('Approve')</button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form action="{{ route('admin.' . $kind . '.reject', $row->id) }}" method="POST"
                                                        onsubmit="return confirm('{{ __('Reject this request?') }}')">
                                                        @csrf
                                                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-x-lg"></i> @lang('Reject')</button>
                                                    </form>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                                <td class="text-nowrap">{{ $row->created_at?->format('d M Y, h:i A') }}</td>
                                <td>{{ $who?->name ?: '—' }}<small class="d-block text-muted">{{ $who?->emp_id }}</small></td>
                                <td><i class="bi {{ $config['icon'] }}"></i> {{ __($config['label']) }}</td>
                                <td style="white-space: normal">{{ \App\Lib\EmployeeRequests::describe($kind, $row) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">@lang('Nothing is waiting')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $rows->links() }}</div>
        </div>
    </div>
    </div>
@endsection
