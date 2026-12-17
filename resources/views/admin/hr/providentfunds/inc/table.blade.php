@php
    // The type decides the column the amount lands in, and the badge. Declared
    // once so the ledger cannot show a withdrawal as a credit.
    $tone = [
        'opening'    => ['secondary', 'Opening Balance'],
        'employee'   => ['primary',   'Employee Share'],
        'employer'   => ['info',      'Company Share'],
        'profit'     => ['success',   'Profit'],
        'withdrawal' => ['danger',    'Withdrawal'],
    ];
@endphp

<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('Employee ID')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Type')</th>
            <th>@lang('Period')</th>
            <th>@lang('Credit')</th>
            <th>@lang('Debit')</th>
            <th>@lang('Balance')</th>
            <th>@lang('Note')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($transactions as $item)
            @php
                $isCredit = in_array($item->type, \App\Models\HR\ProvidentFundTransaction::CREDIT_TYPES, true);
                [$colour, $label] = $tone[$item->type ?? ''] ?? ['secondary', ucfirst($item->type)];
            @endphp
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('admin.providentfund.statement', $item->employee_id) }}"
                                    class="dropdown-item"><i class="bi bi-journal-text"></i> {{ __('Statement') }}</a>
                            </li>
                            @unless ($item->salary_generate_id)
                                {{-- A contribution written by payroll belongs to that
                                salary run, so it has no delete button here. --}}
                                <li>
                                    <button type="button" class="dropdown-item text-danger confirmationBtn"
                                        data-question="@lang('Remove this entry? A withdrawal will be returned to its account.')"
                                        data-action="{{ route('admin.providentfund.destroy', $item->id) }}"><i class="bi bi-trash"></i> {{ __('Delete') }}</button>
                                </li>
                            @endunless
                        </ul>
                    </div>
                </td>
                <td>{{ $transactions->firstItem() + $loop->index }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ optional($item->employee)->emp_id }}</td>
                <td>{{ optional($item->employee)->name }}</td>
                <td><span class="badge bg-{{ $colour }}">@lang($label)</span></td>
                <td>{{ optional($item->month)->name }} {{ optional($item->year)->name }}</td>
                <td class="num text-success">{{ $isCredit ? number_format((float) $item->amount, 2) : '' }}</td>
                <td class="num text-danger">{{ $isCredit ? '' : number_format((float) $item->amount, 2) }}</td>
                <td class="num fw-semibold">{{ number_format((float) $item->balance_after, 2) }}</td>
                <td>{{ $item->note }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">
                    @lang('Nothing in the fund yet — contributions appear here when salary is generated.')
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="7" class="text-end">@lang('Totals')</td>
            <td class="num text-success">{{ number_format((float) $totalCredit, 2) }}</td>
            <td class="num text-danger">{{ number_format((float) $totalDebit, 2) }}</td>
            <td class="num">{{ number_format((float) $totalCredit - (float) $totalDebit, 2) }}</td>
            <td></td>
        </tr>
    </tfoot>
</table>

{{ $transactions->links() }}
