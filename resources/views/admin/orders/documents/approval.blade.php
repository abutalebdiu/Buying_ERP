{{-- Approve / reject for an employee submission awaiting review. Expects: $record, $route --}}
@if ($record->approval_status === 'Pending')
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center">
        <span class="me-auto">@lang('This submission is waiting for approval.')</span>
        <form action="{{ route($route . '.approve', $record->id) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-check"></i> @lang('Approve')</button>
        </form>
        <form action="{{ route($route . '.reject', $record->id) }}" method="POST" class="d-flex gap-2">
            @csrf
            <input type="text" name="reject_reason" class="form-control form-control-sm" maxlength="255"
                placeholder="@lang('Reason (optional)')" aria-label="@lang('Reason (optional)')">
            <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-times"></i> @lang('Reject')</button>
        </form>
    </div>
@endif
