@php
    $email = (string) $statement['party']->email;
    $asAt = date('d M Y', strtotime($statement['to'] ?: date('Y-m-d')));
@endphp
<div class="modal fade" id="ledgerEmail" tabindex="-1" aria-labelledby="ledgerEmailTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('admin.reports.ledgeremail') }}"
            onsubmit="this.querySelector('[type=submit]').disabled = true">
            @csrf
            <input type="hidden" name="side" value="{{ $side }}">
            <input type="hidden" name="party" value="{{ $statement['party']->id }}">
            <input type="hidden" name="start_date" value="{{ $statement['from'] }}">
            <input type="hidden" name="end_date" value="{{ $statement['to'] }}">
            <input type="hidden" name="balance" value="{{ $withBalance ? 1 : 0 }}">

            <div class="modal-header">
                <h5 class="modal-title" id="ledgerEmailTitle">@lang('Email this ledger')</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="mailTo">@lang('To')</label>
                    <input type="email" class="form-control" id="mailTo" name="to" maxlength="150" required
                        value="{{ old('to', filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '') }}">
                    @unless (filter_var($email, FILTER_VALIDATE_EMAIL))
                        <small class="text-muted">{{ $statement['name'] }}: @lang('no email address is saved')</small>
                    @endunless
                </div>
                <div class="mb-3">
                    <label class="form-label" for="mailSubject">@lang('Subject')</label>
                    <input type="text" class="form-control" id="mailSubject" name="subject" maxlength="150" required
                        value="{{ old('subject', 'Ledger statement as of ' . $asAt . ' - ' . gs('site_name')) }}">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="mailMessage">@lang('Message') (@lang('optional'))</label>
                    <textarea class="form-control" id="mailMessage" name="message" rows="3" maxlength="2000">{{ old('message') }}</textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="mailExcel" name="attach_excel" value="1">
                    <label class="form-check-label" for="mailExcel">@lang('Attach the Excel file too (the PDF is always attached)')</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> @lang('Send')</button>
            </div>
        </form>
    </div>
</div>
