@extends('user.layouts.app')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">@lang('Purchase Orders')</h5>
        <form method="GET" class="d-flex gap-2">
            <select name="show" class="form-select form-select-sm" aria-label="@lang('Show')">
                <option value="open" @selected(request('show', 'open') === 'open')>@lang('Open')</option>
                <option value="all" @selected(request('show') === 'all')>@lang('All')</option>
            </select>
            <input type="text" name="search" class="form-control form-control-sm" maxlength="60" placeholder="@lang('PO no or order no')" value="{{ request('search') }}">
            <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>@lang('PO No')</th><th>@lang('Order')</th><th>@lang('Buyer')</th><th class="text-end">@lang('Qty (pcs)')</th>
                        <th class="text-end">@lang('PO Value')</th><th>@lang('Ship Date')</th><th>@lang('Your Answer')</th><th>@lang('Status')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pos as $p)
                        <tr>
                            <td><a href="{{ route('user.factory.po', $p->id) }}">{{ $p->code }}</a></td>
                            <td>{{ $p->oid }}</td>
                            <td>{{ $p->buyer }}</td>
                            <td class="text-end">{{ number_format((float) ($qty[$p->id] ?? 0)) }}</td>
                            <td class="text-end">{{ $p->currency }} {{ number_format((float) $p->total, 2) }}</td>
                            <td>{{ $p->ship_on ? showDateTime($p->ship_on, 'd M Y') : '—' }}</td>
                            <td>
                                @if ($p->factory_answer)
                                    @include('user.portal.status', ['value' => $p->factory_answer])
                                @elseif ($p->stage === 'issued')
                                    <span class="badge bg-warning">@lang('Waiting for you')</span>
                                @else — @endif
                            </td>
                            <td>@include('user.portal.status', ['value' => $p->stage])</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">@lang('No purchase orders.')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pos->hasPages())<div class="card-footer">{{ $pos->links() }}</div>@endif
    </div>
@endsection
