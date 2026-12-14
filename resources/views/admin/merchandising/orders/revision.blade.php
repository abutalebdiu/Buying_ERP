@extends('admin.layouts.app', ['title' => 'Order Revision'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php $order = $revision->order; @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card col-xl-10">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-clock-history"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Revision') {{ $revision->revision }} · {{ $order?->oid ?: __('Order') . ' #' . $revision->order_id }}
                            @if ($revision->approved_by) <span class="badge bg-success ms-1">@lang('Approved')</span>
                            @else <span class="badge bg-warning text-dark ms-1">@lang('Waiting for approval')</span> @endif
                        </h5>
                        <div class="erp-sub">{{ $revision->reason }} · {{ $revision->entryuser?->name ?? '-' }} · {{ optional($revision->created_at)->format('d M Y h:i A') }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.ordermerch.show', $revision->order_id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> @lang('Back to order')</a>
                    @if (! $revision->approved_by && adminCan('admin.ordermerch.approverevision'))
                        @if ((int) $revision->entry_id === (int) auth('admin')->id())
                            <span class="btn btn-outline-secondary btn-sm disabled" title="@lang('Someone other than the person who made this change has to approve it.')"><i class="bi bi-person-check"></i> @lang('Needs another approver')</span>
                        @else
                            <form method="POST" action="{{ route('admin.ordermerch.approverevision', $revision->id) }}">
                                @csrf
                                <button class="btn btn-success btn-sm"><i class="bi bi-check2-circle"></i> @lang('Approve')</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th>@lang('What')</th><th>@lang('Before')</th><th>@lang('After')</th></tr></thead>
                        <tbody>
                        @forelse ($changes as [$label, $before, $after])
                            <tr>
                                <td class="fw-semibold">{{ $label }}</td>
                                <td class="text-danger"><del>{{ $before === null || $before === '' ? '-' : $before }}</del></td>
                                <td class="text-success">{{ $after === null || $after === '' ? '-' : $after }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-4">@lang('Nothing changed.')</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($revision->approved_by)
                <div class="card-footer small text-muted"><i class="bi bi-person-check"></i> @lang('Approved by') {{ $revision->approver?->name ?? '-' }}</div>
            @endif
        </div>
    </div>
@endsection
