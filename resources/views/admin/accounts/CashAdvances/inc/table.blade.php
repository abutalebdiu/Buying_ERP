{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Name')</th>
                            <th>@lang('Name(Bangla)')</th>
                            <th>@lang('Total Amount')</th>
                            <th>@lang('Expense Amount')</th>
                            <th>@lang('Return Amount')</th>
                            <th>@lang('Available Balance')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($CashAdvances as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.cashadvance.edit', $item->id) }}">
                                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td>{{ $CashAdvances->firstItem() + $loop->index }} </td>
                                <td class="text-start"> {{ $item->name }}</td>
                                <td>{{ $item->name_bn }}</td>
                                <td>{{ (0 + $item->deposit_sum) }}</td>
                                <td>{{ (0 + $item->expense_sum) }}</td>
                                <td>{{ (0 + $item->return_sum) }}</td>

                                <td>{{ (0 + $item->deposit_sum) - (0 + $item->expense_sum) - (0 + $item->return_sum) }}</td>
                                <td> <span
                                        class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>

{{ $CashAdvances->links() }}
