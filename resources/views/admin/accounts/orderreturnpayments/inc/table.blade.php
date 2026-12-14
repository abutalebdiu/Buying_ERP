{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>                           
                            <th>@lang('SL')</th>
                            <th>@lang('Customer Name')</th>                           
                            <th>@lang('Sales Order No')</th>
                            <th>@lang('Payment Method')</th>   
                            <th>@lang('Account')</th>                          
                            <th>@lang('Amount')</th>
                            <th>@lang('Date')</th>
                            {{-- There was no Action column at all, so edit and delete were
                                 unreachable — and the tfoot already spanned 9 columns
                                 against an 8-column header. Adding it squares both. --}}
                            <th>@lang('Entry By')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orderreturnpayments as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('admin.orderreturnpayment.edit', $item->id) }}">
                                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this sales return payment?')"
                                                    data-action="{{ route('admin.orderreturnpayment.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>                                
                                <td> {{ $orderreturnpayments->firstItem() + $loop->index }} </td>
                                {{-- optional() only guards the OUTER call: if orderreturn is
                                     null this was null->order, a 500. --}}
                                <td> {{ optional($item->customer)->name }} </td>
                                <td> {{ optional(optional($item->orderreturn)->order)->oid }} </td>
                                <td> {{ optional($item->paymentmethod)->name }}</td>      
                                <td> {{ optional($item->account)->title }}</td>                          
                                <td> {{ number_format($item->amount,2) }}</td>
                                <td> {{ $item->date }}</td>
                                <td>{{ optional($item->entryuser)->name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td></td>
                            <th colspan="4"></th>
                            <th>Total</th>
                            <th>{{ number_format($orderreturnpayments->sum('amount'),2) }}</th>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>

{{ $orderreturnpayments->links() }}
