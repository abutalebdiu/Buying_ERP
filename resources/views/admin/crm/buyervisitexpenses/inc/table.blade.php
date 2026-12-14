{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Buyer Visit')</th>
            <th>@lang('Expense Category')</th>
            <th>@lang('Vendor')</th>
            <th>@lang('Spent On')</th>
            <th class="text-end">@lang('Amount')</th>
            <th>@lang('Currency')</th>
            <th class="text-end">@lang('Exchange Rate')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($buyervisitexpenses as $item)
            <tr>
                <td>{{ $buyervisitexpenses->firstItem() + $loop->index }}</td>
                <td>{{ $item->buyer_visit_id }}</td>
                <td>{{ optional($item->expenseCategory)->name }}</td>
                <td>{{ collect([optional($item->vendor)->code, optional($item->vendor)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->spent_on)->format('d M Y') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td>{{ collect([optional($item->currency)->code, optional($item->currency)->name])->filter()->implode(' - ') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->exchange_rate, 6, 2) }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.buyervisitexpense.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.buyervisitexpense.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.buyervisitexpense.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.buyervisitexpense.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.buyervisitexpense.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Buyer Visit Expenses found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $buyervisitexpenses->links() }}</div>
