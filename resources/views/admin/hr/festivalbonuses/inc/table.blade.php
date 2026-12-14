{{-- The occasion list. "Generate" is the action that turns a rate into a sheet. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Name')</th>
            <th>@lang('Date')</th>
            <th>@lang('Rate')</th>
            <th>@lang('Year')</th>
            <th>@lang('Employees')</th>
            <th>@lang('Total Bonus')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($festivalbonuses as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <button type="submit" form="generate-{{ $item->id }}"
                                    class="dropdown-item text-success"><i class="bi bi-calculator"></i> {{ __('Generate the sheet') }}</button>
                            </li>
                            <li>
                                <a href="{{ route('admin.festivalbonusdetail.index', ['festival_bonus_id' => $item->id]) }}"
                                    class="dropdown-item"><i class="bi bi-list-ul"></i> {{ __('Sheet') }}</a>
                            </li>
                            <li>
                                <a href="{{ route('admin.festivalbonus.edit', $item->id) }}"
                                    class="dropdown-item"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Are you sure to remove this bonus?')"
                                    data-action="{{ route('admin.festivalbonus.destroy', $item->id) }}"><i class="bi bi-trash"></i> {{ __('Remove') }}</button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $festivalbonuses->firstItem() + $loop->index }}</td>
                <td>{{ $item->name }}</td>
                <td>{{ $item->date }}</td>
                <td class="num">{{ $item->percentage }}%</td>
                <td>{{ $item->year }}</td>
                <td class="num">{{ 0 + $item->details_count }}</td>
                <td class="num">{{ number_format((float) $item->details_sum_amount, 2) }}</td>
                <td><span class="badge bg-{{ statusButton($item->status) }}">{{ $item->status }}</span></td>
            </tr>

            {{-- Kept outside the row: a form cannot be nested in a table cell
                 and still submit reliably. --}}
            <form id="generate-{{ $item->id }}" method="POST" class="d-none"
                  action="{{ route('admin.festivalbonus.generate', $item->id) }}">@csrf</form>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="7" class="text-end">@lang('Total')</td>
            <td class="num">{{ number_format((float) $totalAmount, 2) }}</td>
            <td></td>
        </tr>
    </tfoot>
</table>

{{ $festivalbonuses->links() }}
