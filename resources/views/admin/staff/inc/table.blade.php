{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-strip">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('Username')</th>
                            <th>@lang('Name')</th>
                            <th>@lang('Email')</th>
                            <th>@lang('Mobile')</th>
                            <th>@lang('Role')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allStaff as $staff)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <button type="button" class="cuModalBtn"
                                                    data-resource="{{ $staff }}"
                                                    data-modal_title="@lang('Update Staff')">
                                                    <i class="la la-pencil"></i>@lang('Edit')
                                                </button>
                                            </li>

                                            @if ($staff->status)
                                                <li>
                                                    <button class="dropdown-item text-danger confirmationBtn"
                                                        data-action="{{ route('admin.staff.status', $staff->id) }}"
                                                        data-question="@lang('Are you sure to ban this staff?')" type="button">
                                                        <i class="las la-user-alt-slash"></i>@lang('Ban')
                                                    </button>
                                                </li>
                                            @else
                                                <li>
                                                    <button class="dropdown-item text-success confirmationBtn"
                                                        data-action="{{ route('admin.staff.status', $staff->id) }}"
                                                        data-question="@lang('Are you sure to unban this staff?')" type="button">
                                                        <i class="las la-user-check"></i>@lang('Unban')
                                                    </button>
                                                </li>
                                            @endif
                                            {{-- Signing in as somebody else is a POST now, and only the
                                                 super admin may do it: the GET version was a one-click
                                                 takeover of any account for anyone who held the permission. --}}
                                            @if (auth()->guard('admin')->id() == \App\Http\Controllers\Admin\Auth\StaffController::SUPER_ADMIN && $staff->id != auth()->guard('admin')->id())
                                                <li>
                                                    <button class="dropdown-item confirmationBtn"
                                                        data-action="{{ route('admin.staff.login', $staff->id) }}"
                                                        data-question="@lang('Sign in as') {{ $staff->username }}? @lang('You will have to log out to return to your own account.')" type="button">
                                                        <i class="las la-sign-in-alt"></i>@lang('Sign in as')
                                                    </button>
                                                </li>
                                            @endif


                                        </ul>
                                    </div>
                                </td>
                                <td>{{ $staff->username }}</td>
                                <td>{{ $staff->name }}</td>
                                <td>{{ $staff->email }}</td>
                                <td>{{ $staff->mobile }}</td>

                                <td>
                                    @if ($staff->role)
                                        {{ $staff->role->name }}
                                    @else
                                        @lang('Super Admin')
                                    @endif
                                </td>
                                <td>
                                    @php
                                        echo $staff->statusBadge;
                                    @endphp
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-muted text-center" colspan="100%">@lang('No Data Found')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

{{ $allStaff->links() }}
