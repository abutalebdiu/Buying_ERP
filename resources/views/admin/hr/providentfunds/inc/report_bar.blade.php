{{-- Period, then show / PDF / Excel. Expects: $from, $to --}}
<form method="GET" class="row g-2 align-items-end">
    <div class="col-6 col-md-3">
        <label class="form-label" for="from">@lang('From')</label>
        <input type="date" name="from" id="from" class="form-control" value="{{ $from }}">
    </div>
    <div class="col-6 col-md-3">
        <label class="form-label" for="to">@lang('To')</label>
        <input type="date" name="to" id="to" class="form-control" value="{{ $to }}">
    </div>
    <div class="col-md-6 d-flex gap-2 flex-wrap">
        <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> @lang('Show')</button>
        <button type="submit" name="pdf" value="1" class="btn btn-info"><i class="bi bi-file-earmark-pdf"></i> PDF</button>
        <button type="submit" name="excel" value="1" class="btn btn-success"><i class="bi bi-file-earmark-excel"></i> Excel</button>
        <a href="{{ url()->current() }}" class="btn btn-outline-secondary">@lang('All Time')</a>
    </div>
</form>
