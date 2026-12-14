{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table">
                            <thead class="table-light">
                                <tr>
                                    <th>@lang('Action')</th>
                                    <th>@lang('Email')</th>
                                    <th>@lang('Subscribe At')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($subscribers as $subscriber)
                                    <tr>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <button class=" confirmationBtn" data-question="@lang('Are you sure to remove this subscriber?')"
                                                            data-action="{{ route('admin.subscriber.remove', $subscriber->id) }}">
                                                            <i class="las la-trash"></i> @lang('Remove')
                                                        </button>
                                                    </li>

                                                </ul>
                                            </div>



                                        </td>
                                        <td>{{ $subscriber->email }}</td>
                                        <td>{{ showDateTime($subscriber->created_at) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
                                    </tr>
                                @endforelse

                            </tbody>
                        </table>

{{ $subscribers->links() }}
