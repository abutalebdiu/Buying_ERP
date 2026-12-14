{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Method')</th>
                            <th>@lang('Title')</th>
                            <th>@lang('Account Name')</th>
                            <th>@lang('Account Number')</th>
                            <th>@lang('Branch')</th>
                            <th>@lang('Routing')</th>
                            <th>@lang('Opening Balance')</th>
                            <th>@lang('Main Balance')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($accounts as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.account.edit', $item->id) }}">
                                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.account.show', $item->id) }}">
                                                    <i class="bi bi-eye"></i> @lang('Show')
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $accounts->firstItem() + $loop->index }} </td>
                                <td> {{ optional($item->paymentmethod)->name }} </td>
                                <td> {{ $item->title }}</td>
                                <td> {{ $item->account_name }}</td>
                                <td> {{ $item->account_number }}</td>
                                <td> {{ $item->branch }}</td>
                                <td> {{ $item->routing }}</td>
                                <td> {{ number_format($item->opening_balance,2) }}</td>
                                <td> {{ number_format($balanceMap[$item->id] ?? $item->balance($item->id), 2) }}</td>
                                <td> <span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span> </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        @if ($holdingBalance !== null)
                            <tr>
                                <th></th>
                                <th colspan="8" class="text-end">@lang('Cash & Bank')</th>
                                <th> {{ number_format($totalBalance - $holdingBalance, 2) }}</th>
                                <th></th>
                            </tr>
                            <tr>
                                <th></th>
                                <th colspan="8" class="text-end">@lang('VAT / AIT held at source (not cash)')</th>
                                <th> {{ number_format($holdingBalance, 2) }}</th>
                                <th></th>
                            </tr>
                        @endif
                        <tr>
                            <th></th>
                            <th colspan="7" class="text-end">@lang('Total')</th>
                            <th> {{ number_format($totalOpening, 2) }}</th>
                            <th> {{ number_format($totalBalance, 2) }}</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>

{{ $accounts->links() }}
