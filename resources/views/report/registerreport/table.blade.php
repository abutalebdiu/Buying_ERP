{{-- Party Register table: shared by the screen, the PDFs and the Excel/CSV files. --}}
<table class="table table-sm table-bordered align-middle rpt-table">
    <thead>
        <tr>
            <th style="width:40px">#</th>
            <th>@lang('Added On')</th>
            <th>@lang('Code')</th>
            <th>@lang('Name')</th>
            <th>@lang('Company')</th>
            <th>@lang('Type')</th>
            <th>@lang('Country')</th>
            <th>@lang('Status')</th>
            <th class="text-end">@lang('Opening Balance')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $i => $party)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $party->created_at?->format('d M Y') }}</td>
                <td>{{ $party->code ?: '—' }}</td>
                <td>{{ $party->name }}</td>
                <td>{{ $party->company_name ?: '—' }}</td>
                <td>{{ __($types[$party->type ?? ''] ?? ucfirst((string) $party->type)) }}</td>
                <td>{{ $party->country?->name ?? '—' }}</td>
                <td>{{ (int) $party->status === 1 ? __('Active') : __('Inactive') }}</td>
                <td class="text-end">{{ number_format((float) $party->opening, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">@lang('No parties were added in this period')</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="rpt-total">
            <th colspan="9">
                {{ $rows->count() }} @lang('parties')@if ($by_type->count()):
                    {{ $by_type->map(fn ($n, $t) => __($types[$t] ?? ucfirst((string) $t)) . ' ' . $n)->implode(', ') }}@endif
            </th>
        </tr>
    </tfoot>
</table>
