{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>                           
                            <th>@lang('SL')</th>
                            <th>@lang('Supplier Name')</th>                           
                            <th>@lang('Purchase Order No')</th>
                            <th>@lang('Payment Method')</th>   
                            <th>@lang('Account')</th>                          
                            <th>@lang('Amount')</th>
                            <th>@lang('Date')</th>                            
                            <th>@lang('Entry By')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchasereturnpayments as $item)
                            <tr>
                                <td>
                                    {{-- Edit pointed at admin.ordersupplierpayment.edit — a
                                         different module. Clicking it opened somebody else's
                                         payment, or 404'd when no row shared that id. --}}
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('admin.purchasereturnpayment.edit', $item->id) }}">
                                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this purchase return payment?')"
                                                    data-action="{{ route('admin.purchasereturnpayment.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>                                
                                <td> {{ $purchasereturnpayments->firstItem() + $loop->index }} </td>
                                <td> {{ optional($item->supplier)->name }} </td>                               
                                <td> {{ $item->purchasereturn?->purchase?->pid }} </td>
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
                            <th>{{ number_format($purchasereturnpayments->sum('amount'),2) }}</th>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>

{{ $purchasereturnpayments->links() }}
