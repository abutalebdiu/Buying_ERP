@extends('user.layouts.app')
@section('content')
    <h5 class="mb-3">@lang('QC Results')</h5>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>@lang('Inspection')</th><th>@lang('Order')</th><th>@lang('Type')</th><th>@lang('Date')</th><th class="text-end">@lang('Lot')</th><th class="text-end">@lang('Checked')</th><th class="text-end">@lang('Critical')</th><th class="text-end">@lang('Major')</th><th class="text-end">@lang('Minor')</th><th>@lang('Result')</th></tr></thead>
                <tbody>
                    @forelse ($inspections as $i)
                        <tr>
                            <td>{{ $i->code }}</td><td>{{ $i->oid }}</td><td>{{ __(ucfirst(str_replace('_', ' ', $i->type))) }}</td>
                            <td>{{ showDateTime($i->inspected_on, 'd M Y') }}</td>
                            <td class="text-end">{{ number_format((float) $i->lot_qty) }}</td><td class="text-end">{{ number_format((float) $i->sample_qty) }}</td>
                            <td class="text-end">{{ (int) $i->critical }}</td><td class="text-end">{{ (int) $i->major }}</td><td class="text-end">{{ (int) $i->minor }}</td>
                            <td>@include('user.portal.status', ['value' => $i->result])</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">@lang('No inspection finished yet.')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($inspections->hasPages())<div class="card-footer">{{ $inspections->links() }}</div>@endif
    </div>
@endsection
