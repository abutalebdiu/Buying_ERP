{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>                           
                            <th>@lang('Method')</th>
                            <th>@lang('Account Name')</th>                           
                            <th>@lang('Account Number')</th>
                            <th>@lang('Amount')</th>
                            <th>@lang('From Account')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Entry User')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($accounttransfers as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.accounttransfer.edit', $item->id) }}">
                                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                                </a>
                                            </li>                                             
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $accounttransfers->firstItem() + $loop->index }} </td>                             
                                <td> {{ optional($item->paymentmethod)->name }} </td>
                                <td> {{ optional($item->account)->title }}</td>                              
                                <td> {{ optional($item->account)->account_number }}</td>                               
                                <td> {{ number_format($item->amount,2) }}</td>
                                <td> {{ optional($item->fromaccount)->title }}</td>
                                <td> {{ $item->created_at }}</td>
                                <td> {{ optional($item->entryuser)->name }}</td>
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

{{ $accounttransfers->links() }}
