@props([
    'methodName'  => 'payment_method_id',
    'accountName' => 'account_id',
    'methodLabel' => 'Payment Method',
    'accountLabel'=> 'Account',
    'method'      => null,   // currently saved payment_method_id, on an edit form
    'account'     => null,   // currently saved account_id
    'required'    => true,
    'cheque'      => true,   // false where a cheque makes no sense, or the form has two of these
    'chequeRow'   => null,   // the saved App\Models\Account\Cheque, on an edit form
])

{{--
    Payment method + the accounts belonging to it, as one pair.

    Repeated in ~20 forms, and in every one of them the selected state was
    written as

        @selected(old('payment_method_id', $row->payment_method_id == $method->id))

    — the comparison is INSIDE old(), so old() returns a boolean and the saved
    method was never pre-selected on an edit form. 68 occurrences across the
    admin panel. Written correctly once, here:

        @selected(old($methodName, $method) == $m->id)

    The cascade JS also pre-selects the saved account, which the old copies did
    not do either, so editing a row silently cleared its account.
--}}
@php
    $methods       = \App\Models\Account\PaymentMethod::with('accounts')->get();
    $selectedMethod  = old($methodName, $method);
    $selectedAccount = old($accountName, $account);
@endphp

<x-form-field :label="$methodLabel" :name="$methodName" :required="$required">
    <select name="{{ $methodName }}" id="{{ $methodName }}"
            class="form-select js-method-select" data-account-target="{{ $accountName }}"
            @required($required)>
        <option value="">{{ __('Select Method') }}</option>
        @foreach ($methods as $m)
            <option value="{{ $m->id }}" data-accounts="{{ $m->accounts }}"
                @selected((string) $selectedMethod === (string) $m->id)>
                {{ $m->name }}
            </option>
        @endforeach
    </select>
</x-form-field>

<x-form-field :label="$accountLabel" :name="$accountName" :required="$required">
    <select name="{{ $accountName }}" id="{{ $accountName }}"
            class="form-select js-account-select" data-selected="{{ $selectedAccount }}"
            @required($required)>
        <option value="">{{ __('Select Account') }}</option>
    </select>
</x-form-field>

@if ($cheque && \App\Lib\Cheques::installed())
    {{--
        The cheque block — Step 4 of docs/service-and-banking-plan.md.

        It lives here because every money form already renders this component,
        so the block appears on all 50-odd of them identically without any of
        them being edited. `cheque_block` is the marker `App\Lib\Cheques` looks
        for: no marker, no cheque handling, which is what keeps the backfill and
        every automatic re-save away from a cheque somebody entered.

        A cheque changes no balance. The payment is on the books the day it is
        recorded; this records whether the bank has seen it.
    --}}
    @php
        $chequeMethods = \App\Lib\Cheques::acceptingMethodIds();
        $byCheque      = (bool) old('by_cheque', $chequeRow ? 1 : 0);
        $chequeLocked  = $chequeRow && !$chequeRow->isOpen();
    @endphp

    <input type="hidden" name="{{ \App\Lib\Cheques::MARKER }}" value="1">

    <div class="col-12" id="chequeBlock" data-cheque-methods="{{ json_encode($chequeMethods) }}"
         data-cheque-method-target="{{ $methodName }}" hidden>
        <div class="card border-info mb-0">
            <div class="card-body py-2">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="by_cheque" value="1"
                           id="by_cheque" @checked($byCheque) @disabled($chequeLocked)>
                    <label class="form-check-label" for="by_cheque">
                        <strong>@lang('Paid by cheque')</strong>
                        <small class="text-muted d-block">
                            @lang('The money is recorded today either way; this is so you can see whether the bank has cleared it.')
                        </small>
                    </label>
                </div>

                <div class="row g-2" id="chequeFields">
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="cheque_no">@lang('Cheque no')</label>
                        <input type="text" name="cheque_no" id="cheque_no" class="form-control" maxlength="60"
                               value="{{ old('cheque_no', $chequeRow?->cheque_no) }}" @disabled($chequeLocked)>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="cheque_date">@lang('Cheque date')</label>
                        <input type="date" name="cheque_date" id="cheque_date" class="form-control"
                               value="{{ old('cheque_date', $chequeRow?->cheque_date?->format('Y-m-d')) }}"
                               @disabled($chequeLocked)>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="bank_name">@lang('Bank')</label>
                        <input type="text" name="bank_name" id="bank_name" class="form-control" maxlength="120"
                               value="{{ old('bank_name', $chequeRow?->bank_name) }}" @disabled($chequeLocked)>
                    </div>
                </div>

                @if ($chequeRow)
                    <div class="small mt-2">
                        <span class="badge bg-{{ $chequeRow->statusTone() }}">{{ __($chequeRow->status) }}</span>
                        @if ($chequeLocked)
                            <span class="text-muted">
                                @lang('The bank has already decided on this cheque, so it cannot be changed here.')
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif

@once
    @push('script')
        <script>
            (function () {
                'use strict';

                function fill(select) {
                    var target = document.getElementById(select.dataset.accountTarget);
                    if (!target) return;

                    var opt = select.options[select.selectedIndex];
                    var accounts = [];
                    try { accounts = JSON.parse(opt && opt.dataset.accounts ? opt.dataset.accounts : '[]'); }
                    catch (e) { accounts = []; }

                    // Keep whatever was already chosen selected — the old copies
                    // rebuilt the list and dropped the saved account.
                    var want = target.dataset.selected || '';
                    var html = '<option value="">{{ __('Select Account') }}</option>';

                    accounts.forEach(function (a) {
                        html += '<option value="' + a.id + '"' +
                                (String(a.id) === String(want) ? ' selected' : '') + '>' +
                                (a.title || '') + '</option>';
                    });

                    target.innerHTML = html;
                }

                // The cheque block only makes sense for a payment method that
                // can carry one, and the fields only when the box is ticked.
                function cheques() {
                    var block = document.getElementById('chequeBlock');
                    if (!block) return;

                    var select = document.getElementById(block.dataset.chequeMethodTarget);
                    var allowed = [];
                    try { allowed = JSON.parse(block.dataset.chequeMethods || '[]'); }
                    catch (e) { allowed = []; }

                    var ok = select && allowed.indexOf(parseInt(select.value, 10)) !== -1;
                    block.hidden = !ok;

                    var box = document.getElementById('by_cheque');
                    var fields = document.getElementById('chequeFields');

                    if (!ok && box) box.checked = false;
                    if (fields && box) fields.hidden = !box.checked;
                }

                document.addEventListener('change', function (e) {
                    if (e.target.classList.contains('js-method-select')) { fill(e.target); cheques(); }
                    if (e.target.id === 'by_cheque') cheques();
                });

                document.querySelectorAll('.js-method-select').forEach(fill);
                cheques();
            })();
        </script>
    @endpush
@endonce
