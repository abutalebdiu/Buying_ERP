{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('SL')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Product')</th>
            <th class="text-end">@lang('Taken')</th>
            <th class="text-end">@lang('Sold')</th>
            <th class="text-end">@lang('Returned')</th>
            <th class="text-end">@lang('Not Returned Yet')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td>{{ $rows->firstItem() + $loop->index }}</td>
                <td>{{ $employeeNames[$row->employee_id ?? ''] ?? '' }}</td>
                <td>{{ $productNames[$row->product_id ?? ''] ?? '' }}</td>
                <td class="text-end">{{ 0 + $row->issued }}</td>
                <td class="text-end">{{ 0 + $row->sold }}</td>
                <td class="text-end">{{ 0 + $row->returned }}</td>
                <td class="text-end {{ $row->outstanding > 0 ? 'text-danger fw-bold' : '' }}">{{ 0 + $row->outstanding }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="3" class="text-end">@lang('Total')</th>
            <th class="text-end">{{ 0 + $totals['issued'] }}</th>
            <th class="text-end">{{ 0 + $totals['sold'] }}</th>
            <th class="text-end">{{ 0 + $totals['returned'] }}</th>
            <th class="text-end">{{ 0 + $totals['outstanding'] }}</th>
        </tr>
    </tfoot>
</table>

{{ $rows->links() }}
