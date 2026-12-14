{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Employee Name')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('In Time')</th>
                            <th>@lang('Out Time')</th>
                            <th>@lang('Total Hour')</th>
                            <th>@lang('Status')</th>
                            <th>@lang('Entry By')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($attendances as $attendance)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.attendance.edit', $attendance->id) }}" class="dropdown-item"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Remove this attendance record?')"
                                                    data-action="{{ route('admin.attendance.destroy', $attendance->id) }}"><i class="bi bi-trash"></i> @lang('Remove')</button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $attendances->firstItem() + $loop->index }} </td>
                                <td> {{ optional($attendance->employee)->name }} </td>
                                <td> {{ $attendance->date }} </td>
                                <td>
                                    @if ($attendance->in_time)
                                        {{ Date('h:i A', strtotime($attendance->in_time)) }}
                                    @endif
                                </td>
                                <td>
                                    @if ($attendance->out_time)
                                        {{ Date('h:i A', strtotime($attendance->out_time)) }}
                                    @endif
                                </td>
                                <td> {{ $attendance->timeDuration }}</td>
                                <td>
                                    <span class="badge bg-{{ ['Present' => 'success', 'Late' => 'warning', 'Absent' => 'danger'][$attendance->status] ?? 'info' }}">{{ __(str_replace('_', ' ', $attendance->status)) }}</span>
                                </td>
                                <td>
                                    {{ $attendance->source === 'Self' ? __('Employee') : $attendance->entryuser?->name }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

{{ $attendances->links() }}
