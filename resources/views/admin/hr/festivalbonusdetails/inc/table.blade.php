{{-- The generated sheet. Paid and Due come from the payment rows, not a
     column, so they cannot drift out of step with the money. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Employee ID')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Department')</th>
            <th>@lang('Join Date')</th>
            <th>@lang('Salary')</th>
            <th>@lang('Rate')</th>
            <th>@lang('Bonus')</th>
            <th>@lang('Paid')</th>
            <th>@lang('Due')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($details as $item)
            @php
                $paid = 0 + $item->payments_sum_amount;
                $due  = (float) $item->amount - $paid;
            @endphp
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @if ($due > 0)
                                <li>
                                    <a href="{{ route('admin.festivalbonuspayment.create', ['festival_bonus_detail_id' => $item->id]) }}"
                                        class="dropdown-item text-success"><i class="bi bi-cash-coin"></i> {{ __('Pay') }}</a>
                                </li>
                            @endif
                            <li>
                                <a href="{{ route('admin.festivalbonusdetail.edit', $item->id) }}"
                                    class="dropdown-item"><i class="bi bi-pencil"></i> {{ __('Adjust') }}</a>
                            </li>
                            @if ($paid <= 0)
                                <li>
                                    <button type="button" class="dropdown-item text-danger confirmationBtn"
                                        data-question="@lang('Remove this employee from the sheet?')"
                                        data-action="{{ route('admin.festivalbonusdetail.destroy', $item->id) }}"><i class="bi bi-trash"></i> {{ __('Remove') }}</button>
                                </li>
                            @endif
                        </ul>
                    </div>
                </td>
                <td>{{ $details->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->employee)->emp_id }}</td>
                <td>{{ optional($item->employee)->name }}</td>
                <td>{{ optional(optional($item->employee)->department)->name }}</td>
                <td>{{ $item->join_date }}</td>
                <td class="num">{{ number_format((float) $item->salary_amount, 2) }}</td>
                <td class="num">{{ $item->bonus_percentage }}%</td>
                <td class="num">{{ number_format((float) $item->amount, 2) }}</td>
                <td class="num text-success">{{ number_format($paid, 2) }}</td>
                <td class="num {{ $due > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                    {{ number_format($due, 2) }}
                </td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">
                    @lang('Nothing generated yet — open an occasion and press Generate.')
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="8" class="text-end">@lang('Total')</td>
            <td class="num">{{ number_format((float) $totalAmount, 2) }}</td>
            <td colspan="2"></td>
        </tr>
    </tfoot>
</table>

{{ $details->links() }}
