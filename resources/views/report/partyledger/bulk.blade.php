@php
    $plural = $side === 'customer' ? 'customers' : 'suppliers';
    $asAt = date('d M Y', strtotime($to ?: date('Y-m-d')));
    $ready = $rows->filter(fn ($row) => $row['email'])->count();
@endphp
@extends('admin.layouts.app', ['title' => 'Email All Ledgers'])
@section('panel')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <h5 class="mb-0">{{ $side === 'customer' ? __('Email customer ledgers') : __('Email supplier ledgers') }}</h5>
        <a href="{{ route("admin.reports.{$side}ledger") }}" class="btn btn-outline-secondary btn-sm">@lang('Back to ledgers')</a>
    </div>

    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.reports.ledgerbulk') }}" class="row g-2 align-items-end">
                <input type="hidden" name="side" value="{{ $side }}">
                <div class="col-6 col-lg-2">
                    <label class="form-label mb-1 small" for="bulkFrom">@lang('From')</label>
                    <input type="date" name="start_date" id="bulkFrom" class="form-control form-control-sm" value="{{ $from }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label mb-1 small" for="bulkTo">@lang('To')</label>
                    <input type="date" name="end_date" id="bulkTo" class="form-control form-control-sm" value="{{ $to }}">
                </div>
                <div class="col-12 col-lg-3">
                    <label class="form-label mb-1 small" for="bulkInclude">@lang('Include')</label>
                    <select name="include" id="bulkInclude" class="form-select form-select-sm">
                        <option value="balance">@lang('Only those with a balance')</option>
                        <option value="active" @selected($include === 'active')>@lang('Any with a balance or a transaction')</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-repeat"></i> @lang('Refresh list')</button>
                </div>
            </form>
        </div>
    </div>

    <form id="bulkForm" data-url="{{ route('admin.reports.ledgerbulksend') }}">
        <div class="card mb-3">
            <div class="card-header">
                <h6 class="mb-0">1. @lang('Check who will receive it')
                    <small class="text-muted">({{ $ready }} @lang('with an email address'), {{ $rows->count() - $ready }} @lang('without'))</small></h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover bulk-table">
                        <thead>
                            <tr>
                                <th class="pick">
                                    <input type="checkbox" class="form-check-input" id="pickAll" aria-label="@lang('Select all')" @checked($ready)>
                                </th>
                                <th>{{ $side === 'customer' ? __('Customer') : __('Supplier') }}</th>
                                <th>@lang('Email')</th>
                                <th class="num">@lang('Balance')</th>
                                <th>@lang('Last emailed')</th>
                                <th>@lang('Result')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                @php
                                    $s = $row['statement'];
                                    $id = $s['party']->id;
                                @endphp
                                <tr data-party="{{ $id }}">
                                    <td class="pick">
                                        <input type="checkbox" class="form-check-input pick-one" value="{{ $id }}"
                                            aria-label="{{ $s['name'] }}" @checked($row['email']) @disabled(!$row['email'])>
                                    </td>
                                    <td class="details">
                                        <a href="{{ route("admin.reports.{$side}ledger", array_filter(['party' => $id, 'start_date' => $from, 'end_date' => $to])) }}"
                                            target="_blank" rel="noopener">{{ $s['name'] }}</a>
                                    </td>
                                    <td class="details">
                                        @if ($row['email'])
                                            {{ $row['email'] }}
                                            @if (isset($shared[mb_strtolower($row['email'])]))
                                                <span class="badge bg-warning text-dark">@lang('same address on') {{ $shared[mb_strtolower($row['email'])] }}</span>
                                            @endif
                                        @elseif (adminCan("admin.{$plural}.detail"))
                                            <a href="{{ route("admin.{$plural}.detail", $id) }}" class="text-danger" target="_blank" rel="noopener">@lang('Add an email address')</a>
                                        @else
                                            <span class="text-danger">@lang('No email address')</span>
                                        @endif
                                    </td>
                                    <td class="num">{{ number_format(abs($s['closing']), 2) }} {{ $s['closingOn'] }}</td>
                                    <td>{{ $row['lastSent'] ? date('d M Y, h:i A', strtotime($row['lastSent'])) : '—' }}</td>
                                    <td class="result details" aria-live="polite"></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center">@lang('Nobody to send to for this period')</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h6 class="mb-0">2. @lang('Write the message and send')</h6></div>
            <div class="card-body">
                <input type="hidden" name="side" value="{{ $side }}">
                <input type="hidden" name="start_date" value="{{ $from }}">
                <input type="hidden" name="end_date" value="{{ $to }}">

                <div class="mb-3">
                    <label class="form-label" for="bulkSubject">@lang('Subject')</label>
                    <input type="text" class="form-control" id="bulkSubject" name="subject" maxlength="150" required
                        value="Ledger statement as of {{ $asAt }} - {{ gs('site_name') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="bulkMessage">@lang('Message') (@lang('optional, the same for everyone'))</label>
                    <textarea class="form-control" id="bulkMessage" name="message" rows="3" maxlength="2000"></textarea>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="bulkExcel" name="attach_excel" value="1">
                    <label class="form-check-label" for="bulkExcel">@lang('Attach the Excel file too (the PDF is always attached)')</label>
                </div>
                <p class="small text-muted">@lang('Each one gets only their own ledger, at their saved address. Keep this page open until it finishes.')</p>

                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <button type="submit" class="btn btn-primary" id="bulkStart" @disabled(!$ready)>
                        <i class="bi bi-send"></i> @lang('Send to') <span id="pickCount">{{ $ready }}</span>…
                    </button>
                    <button type="button" class="btn btn-outline-danger d-none" id="bulkStop">@lang('Stop')</button>
                    <span id="bulkSummary" role="status"></span>
                </div>
                <div class="progress mt-3 d-none" id="bulkProgress">
                    <div class="progress-bar" role="progressbar" style="width: 0%" aria-label="@lang('Sending progress')"></div>
                </div>
            </div>
        </div>
    </form>

    <div class="modal fade" id="bulkConfirm" tabindex="-1" aria-labelledby="bulkConfirmTitle" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bulkConfirmTitle">@lang('Confirm sending')</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <p><strong id="confirmCount"></strong> @lang('emails will be sent. They cannot be called back.')</p>
                    <ul class="small" id="confirmList" style="max-height: 220px; overflow: auto"></ul>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="confirmChecked">
                        <label class="form-check-label" for="confirmChecked">@lang('I have checked this list')</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                    <button type="button" class="btn btn-danger" id="confirmSend" disabled><i class="bi bi-send"></i> @lang('Send now')</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .bulk-table .num { text-align: right; white-space: nowrap; }
        .bulk-table .pick { width: 40px; text-align: center; }
        .bulk-table td.details { white-space: normal; text-align: left; }
    </style>
@endpush

@push('script')
    <script>
        (function () {
            var form = document.getElementById('bulkForm');
            var modal = new bootstrap.Modal(document.getElementById('bulkConfirm'));
            var checked = document.getElementById('confirmChecked');
            var confirmSend = document.getElementById('confirmSend');
            var start = document.getElementById('bulkStart');
            var stop = document.getElementById('bulkStop');
            var summary = document.getElementById('bulkSummary');
            var progress = document.getElementById('bulkProgress');
            var all = document.getElementById('pickAll');
            var token = @json(csrf_token());
            var sending = false;
            var stopped = false;

            var picked = function () {
                return Array.prototype.slice.call(form.querySelectorAll('.pick-one:checked:not(:disabled)'));
            };
            var recount = function () {
                var n = picked().length;
                document.getElementById('pickCount').textContent = n;
                start.disabled = sending || n === 0;
            };
            var wait = function (ms) {
                return new Promise(function (done) { setTimeout(done, ms); });
            };

            all.addEventListener('change', function () {
                form.querySelectorAll('.pick-one:not(:disabled)').forEach(function (box) { box.checked = all.checked; });
                recount();
            });
            form.querySelectorAll('.pick-one').forEach(function (box) { box.addEventListener('change', recount); });

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (sending || !picked().length || !form.reportValidity()) return;

                var list = document.getElementById('confirmList');
                list.textContent = '';
                picked().forEach(function (box) {
                    var cells = box.closest('tr').cells;
                    var item = document.createElement('li');
                    item.textContent = cells[1].textContent.trim() + ' — ' + cells[2].textContent.trim().replace(/\s+/g, ' ');
                    list.appendChild(item);
                });
                document.getElementById('confirmCount').textContent = picked().length;
                checked.checked = false;
                confirmSend.disabled = true;
                modal.show();
            });
            checked.addEventListener('change', function () { confirmSend.disabled = !checked.checked; });
            stop.addEventListener('click', function () { stopped = true; stop.disabled = true; });
            window.addEventListener('beforeunload', function (event) {
                if (sending) { event.preventDefault(); event.returnValue = ''; }
            });

            var show = function (row, text, tone) {
                var cell = row.querySelector('.result');
                cell.textContent = text;
                cell.className = 'result details text-' + tone;
            };

            // one recipient to a request, so a long list cannot time out and each result is known
            async function sendOne(box, values) {
                var data = new FormData();
                values.forEach(function (pair) { data.append(pair[0], pair[1]); });
                data.append('party', box.value);
                data.append('confirmed', '1');

                for (var attempt = 0; attempt < 3; attempt++) {
                    var response = await fetch(form.dataset.url, {
                        method: 'POST',
                        body: data,
                        credentials: 'same-origin',
                        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });

                    if (response.status === 429) {
                        show(box.closest('tr'), @json(__('Waiting for the sending limit…')), 'muted');
                        await wait((parseInt(response.headers.get('Retry-After'), 10) || 30) * 1000);
                        continue;
                    }

                    var body = await response.json().catch(function () { return null; });

                    if (response.ok && body && body.status) return body;

                    return { status: 'failed', message: (body && body.message) || @json(__('The server did not accept it. Reload the page and sign in again.')) };
                }

                return { status: 'failed', message: @json(__('The sending limit did not clear')) };
            }

            confirmSend.addEventListener('click', async function () {
                if (!checked.checked || sending) return;
                modal.hide();

                var queue = picked();
                // read the form once: nothing edited during the run changes what is sent
                var values = Array.from(new FormData(form).entries());
                var count = { sent: 0, failed: 0, skipped: 0 };
                var failedInARow = 0;

                sending = true;
                stopped = false;
                recount();
                stop.disabled = false;
                stop.classList.remove('d-none');
                progress.classList.remove('d-none');
                form.querySelectorAll('.pick-one, #pickAll, textarea, input[type=text], #bulkExcel').forEach(function (el) { el.setAttribute('data-was', el.disabled ? '1' : ''); el.disabled = true; });

                for (var i = 0; i < queue.length && !stopped; i++) {
                    var box = queue[i];
                    var row = box.closest('tr');
                    show(row, @json(__('Sending…')), 'muted');

                    var result;
                    try {
                        result = await sendOne(box, values);
                    } catch (error) {
                        result = { status: 'failed', message: @json(__('Network error')) };
                    }

                    count[result.status]++;
                    show(row, result.message, { sent: 'success', failed: 'danger', skipped: 'muted' }[result.status]);
                    if (result.status !== 'failed') box.setAttribute('data-done', '1');

                    progress.firstElementChild.style.width = Math.round((i + 1) / queue.length * 100) + '%';
                    summary.textContent = count.sent + ' ' + @json(__('sent')) + ', ' + count.failed + ' ' + @json(__('failed')) + ', ' + count.skipped + ' ' + @json(__('skipped'));

                    // the mail server is probably down or refusing: do not run through the whole list
                    failedInARow = result.status === 'failed' ? failedInARow + 1 : 0;
                    if (failedInARow >= 3) {
                        summary.textContent += '. ' + @json(__('Stopped after 3 failures in a row.'));
                        break;
                    }

                    // the server allows 30 a minute
                    if (i < queue.length - 1) await wait(2100);
                }

                if (stopped) summary.textContent += '. ' + @json(__('Stopped.'));

                sending = false;
                stop.classList.add('d-none');
                form.querySelectorAll('[data-was]').forEach(function (el) { el.disabled = el.getAttribute('data-was') === '1'; });
                // what is still ticked is what has not gone: sending again retries only those
                form.querySelectorAll('.pick-one[data-done]').forEach(function (el) { el.checked = false; el.disabled = true; });
                all.checked = false;
                recount();
            });
        })();
    </script>
@endpush
