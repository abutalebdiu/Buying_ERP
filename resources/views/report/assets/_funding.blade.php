{{--
    How an asset was paid for — what decides whether, and where, its cost reaches the books.

    Shared by the add and the edit form. Expects $asset (null when adding) and, on edit,
    $locked: depreciation or a sale has been built on the cost, so these fields are shown but
    cannot change (the controller refuses a change as well).
--}}
@php
    $locked  = $locked ?? false;
    $funding = old('funding', $asset ? ($asset->funded_by_capital ? 'capital' : ($asset->account_id ? 'account' : null)) : 'account');
@endphp

<div class="col-12">
    <div class="form-group mb-2">
        <span class="form-label d-block">@lang('How was it paid for?') <span class="text-danger">*</span></span>

        <div class="form-check">
            <input class="form-check-input js-funding" type="radio" name="funding" id="funding_account" value="account"
                @checked($funding === 'account') @disabled($locked)>
            <label class="form-check-label" for="funding_account">@lang('Paid from a cash or bank account')</label>
        </div>
        <div class="form-check">
            <input class="form-check-input js-funding" type="radio" name="funding" id="funding_capital" value="capital"
                @checked($funding === 'capital') @disabled($locked)>
            <label class="form-check-label" for="funding_capital">
                @lang('The owner put it in, or the business already owned it')
                <small class="d-block text-muted">@lang('No money leaves an account. Its cost is added to the books against the owner\'s capital.')</small>
            </label>
        </div>
        @error('funding') <small class="text-danger">{{ $message }}</small> @enderror
    </div>
</div>

<div class="col-12" id="paidFromFields">
    <div class="row">
        <x-method-account-fields :method="$asset?->payment_method_id" :account="$asset?->account_id"
            :required="false" :cheque="false" />
    </div>
    <small class="text-muted d-block mb-3">@lang('The cost is taken out of this account on the purchase date, and it must hold that much.')</small>
</div>

@if ($locked)
    {{-- Disabled controls are not sent, and the controller compares what it is sent with what is held. --}}
    <input type="hidden" name="funding" value="{{ $funding }}">
    @if ($asset->payment_method_id) <input type="hidden" name="payment_method_id" value="{{ $asset->payment_method_id }}"> @endif
    @if ($asset->account_id) <input type="hidden" name="account_id" value="{{ $asset->account_id }}"> @endif
@endif

@push('script')
    <script>
        (function () {
            var box = document.getElementById('paidFromFields');
            var locked = {{ $locked ? 'true' : 'false' }};

            function refresh() {
                var chosen = document.querySelector('.js-funding:checked');
                var paid = chosen && chosen.value === 'account';
                box.style.display = paid ? '' : 'none';
                box.querySelectorAll('select').forEach(function (el) {
                    el.disabled = locked || !paid;   // an account is only sent when it is the account that pays
                });
            }

            document.querySelectorAll('.js-funding').forEach(function (el) { el.addEventListener('change', refresh); });
            refresh();
        })();
    </script>
@endpush
