{{-- Expects: $action --}}
<form action="{{ $action }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Withdraw this request?') }}')">
    @csrf
    <button type="submit" class="btn btn-sm btn-outline-danger">@lang('Withdraw')</button>
</form>
