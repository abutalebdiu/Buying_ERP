{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Party')</th>
            <th>@lang('Bank Name')</th>
            <th>@lang('Branch Name')</th>
            <th>@lang('Account Name')</th>
            <th>@lang('Account No.')</th>
            <th>@lang('SWIFT')</th>
            <th>@lang('Currency')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($partybankaccounts as $item)
            <tr>
                <td>{{ $partybankaccounts->firstItem() + $loop->index }}</td>
                <td>{{ collect([optional($item->user)->code, optional($item->user)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->bank_name }}</td>
                <td>{{ $item->branch_name }}</td>
                <td>{{ $item->account_name }}</td>
                <td>{{ $item->account_no }}</td>
                <td>{{ $item->swift }}</td>
                <td>{{ collect([optional($item->currency)->code, optional($item->currency)->name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.partybankaccount.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.partybankaccount.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.partybankaccount.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.partybankaccount.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.partybankaccount.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Party Bank Accounts found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $partybankaccounts->links() }}</div>
