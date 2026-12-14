{{--
    Add / edit form for a customer or a supplier. The rules shown here mirror
    App\Http\Requests\PartyRequest, which is what actually enforces them.

    Expects: $party ('customer'|'supplier'), $user (null when adding)
--}}
@php
    $isCustomer = $party === 'customer';
    $label = $isCustomer ? 'Customer' : 'Supplier';
    $routes = $isCustomer ? 'admin.customers' : 'admin.suppliers';
    $value = fn (string $field, $default = '') => old($field, $user?->$field ?? $default);
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // A saved number that would not pass today stays acceptable until it is changed.
    $pattern = '\+?[0-9 \-()]{7,20}';
    $legacyMobile = $user && !preg_match('/^\+?\d{7,15}$/', (string) $user->mobile);
@endphp

<x-form-card :title="($user ? 'Edit ' : 'Add New ') . $label"
             :action="$user ? route($routes . '.update', $user->id) : route($routes . '.store')"
             :back="route($routes . '.all')"
             :back-label="$label . ' List'"
             :submit="$user ? 'Update' : 'Save'"
             id="partyForm" novalidate>

    @if ($errors->any())
        <div class="col-12">
            <div class="alert alert-danger mb-0" role="alert">
                <i class="bi bi-exclamation-triangle"></i> @lang('Please correct the highlighted fields.')
            </div>
        </div>
    @endif

    <div class="col-12">
        <small class="text-muted">@lang('Fields marked') <span class="text-danger">*</span> @lang('are required.')</small>
    </div>

    <x-form-field label="Company Name" name="company_name" width="col-12 col-md-6" required>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-building"></i></span>
            <input type="text" id="company_name" name="company_name" class="form-control {{ $invalid('company_name') }}"
                value="{{ $value('company_name') }}" required minlength="2" maxlength="100" autocomplete="organization"
                placeholder="@lang('Company name')">
        </div>
    </x-form-field>

    <x-form-field label="Contact Name" name="name" width="col-12 col-md-6" required>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
                value="{{ $value('name') }}" required minlength="2" maxlength="100" autocomplete="name"
                placeholder="@lang('Person to contact')">
        </div>
    </x-form-field>

    @if ($isCustomer)
        <x-form-field label="Company Short Form" name="short_company_name" width="col-12 col-md-6"
                      hint="Used in order and quotation numbers, e.g. APIL.">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-tag"></i></span>
                <input type="text" id="short_company_name" name="short_company_name"
                    class="form-control {{ $invalid('short_company_name') }}" value="{{ $value('short_company_name') }}"
                    maxlength="50" placeholder="@lang('Short form')">
            </div>
        </x-form-field>
    @endif

    <x-form-field label="Mobile Number" name="mobile" width="col-12 col-md-6" required
                  :hint="$legacyMobile ? 'The saved number is not a valid mobile number. Please correct it when you can.' : null">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
            <input type="tel" id="mobile" name="mobile" class="form-control {{ $invalid('mobile') }}"
                value="{{ $value('mobile') }}" required maxlength="20" inputmode="tel" autocomplete="tel"
                data-pattern="{{ $pattern }}" data-saved="{{ $user?->mobile }}"
                placeholder="01XXXXXXXXX">
        </div>
    </x-form-field>

    <x-form-field label="Email" name="email" width="col-12 col-md-6">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" id="email" name="email" class="form-control {{ $invalid('email') }}"
                value="{{ $value('email') }}" maxlength="100" autocomplete="email" placeholder="name@company.com">
        </div>
    </x-form-field>

    @unless ($user)
        <x-form-field label="Password" name="password" width="col-12 col-md-6"
                      hint="Optional, at least 6 characters. Left blank, a random one is set.">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" id="password" name="password" class="form-control {{ $invalid('password') }}"
                    minlength="6" maxlength="100" autocomplete="new-password">
                <button type="button" class="btn btn-outline-secondary" id="showPassword" aria-label="@lang('Show password')">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </x-form-field>
    @endunless

    <x-form-field label="Address" name="address" width="col-12">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
            <textarea id="address" name="address" class="form-control {{ $invalid('address') }}" rows="2"
                maxlength="500" placeholder="@lang('Printed on invoices and challans')">{{ $value('address') }}</textarea>
        </div>
    </x-form-field>

    <x-form-field :label="$isCustomer ? 'Opening Due Amount' : 'Opening Payable Amount'" name="opening" width="col-12 col-md-6"
                  :hint="$isCustomer ? 'What the customer already owed before using this system.' : 'What we already owed the supplier before using this system.'">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-cash-stack"></i></span>
            <input type="number" step="0.01" id="opening" name="opening" class="form-control {{ $invalid('opening') }}"
                value="{{ old('opening', $user ? (float) $user->opening : '') }}" min="-999999999" max="999999999" placeholder="0.00">
        </div>
    </x-form-field>

    @if ($isCustomer)
        <div class="col-12">
            <h6 class="border-bottom pb-2 mb-0"><i class="bi bi-bell"></i> @lang('Subscription')</h6>
        </div>

        <x-form-field label="Subscribe" name="subscribe" width="col-12 col-md-4">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-toggle-on"></i></span>
                <select id="subscribe" name="subscribe" class="form-select {{ $invalid('subscribe') }}">
                    @foreach (['No', 'Yes'] as $option)
                        <option value="{{ $option }}" @selected($value('subscribe', 'No') === $option)>{{ __($option) }}</option>
                    @endforeach
                </select>
            </div>
        </x-form-field>

        <x-form-field label="Term" name="term" width="col-12 col-md-4">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                <select id="term" name="term" class="form-select {{ $invalid('term') }}">
                    @foreach (['NA' => 'Not Applicable', 'Monthly' => 'Monthly', 'Yearly' => 'Yearly'] as $option => $text)
                        <option value="{{ $option }}" @selected($value('term', 'NA') === $option)>{{ __($text) }}</option>
                    @endforeach
                </select>
            </div>
        </x-form-field>

        <x-form-field label="Subscription Amount" name="amount" width="col-12 col-md-4">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-wallet2"></i></span>
                <input type="number" step="0.01" min="0" max="999999999" id="amount" name="amount"
                    class="form-control {{ $invalid('amount') }}" value="{{ $value('amount') }}" placeholder="0.00">
            </div>
        </x-form-field>

        {{-- The rates the monthly service bill is raised with, so nobody
             retypes them twelve times a year. --}}
        <x-form-field label="Service VAT %" name="service_vat" width="col-12 col-md-4"
                      hint="Applied to the subscription amount on every monthly bill.">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-percent"></i></span>
                <input type="number" step="0.01" min="0" max="100" id="service_vat" name="service_vat"
                    class="form-control {{ $invalid('service_vat') }}" value="{{ $value('service_vat', 0) }}">
            </div>
        </x-form-field>

        <x-form-field label="Service AIT %" name="service_ait" width="col-12 col-md-4"
                      hint="The customer may withhold this when they pay.">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-percent"></i></span>
                <input type="number" step="0.01" min="0" max="99.99" id="service_ait" name="service_ait"
                    class="form-control {{ $invalid('service_ait') }}" value="{{ $value('service_ait', 0) }}">
            </div>
        </x-form-field>
    @endif
</x-form-card>

@push('script')
    <script>
        // Quick feedback while typing; the server validates everything again.
        (function () {
            'use strict';

            var form = document.getElementById('partyForm');
            var button = form.querySelector('button[type=submit]');
            var mobile = form.querySelector('#mobile');
            var subscribe = form.querySelector('#subscribe');
            var term = form.querySelector('#term');

            function check(field) {
                // The mobile rule applies to a new or changed number only.
                if (field === mobile) {
                    var typed = field.value.trim();
                    var ok = typed === '' || typed === field.dataset.saved || (
                        new RegExp('^' + field.dataset.pattern + '$').test(typed)
                        && /^\+?\d{7,15}$/.test(typed.replace(/[\s\-()]/g, ''))
                    );
                    field.setCustomValidity(ok ? '' : @json(__('Enter a valid mobile number: 7 to 15 digits, with an optional + in front.')));
                }

                if (field === term && subscribe) {
                    var missing = subscribe.value === 'Yes' && term.value === 'NA';
                    term.setCustomValidity(missing ? @json(__('Choose Monthly or Yearly for a subscribed customer.')) : '');
                }

                // A required box holding only spaces is empty.
                if (field.required && field !== mobile && field.value !== '' && field.value.trim() === '') {
                    field.value = '';
                }

                var holder = field.closest('.input-group').parentElement;
                var message = holder.querySelector('.client-error');

                if (!message) {
                    message = document.createElement('div');
                    message.className = 'invalid-feedback client-error';
                    holder.appendChild(message);
                }

                var valid = field.checkValidity();
                field.classList.toggle('is-invalid', !valid);
                message.textContent = valid ? '' : field.validationMessage;
                message.classList.toggle('d-block', !valid);

                return valid;
            }

            function fields() {
                return Array.prototype.slice.call(form.querySelectorAll('.input-group input, .input-group select, .input-group textarea'));
            }

            form.addEventListener('input', function (e) {
                // Server messages are stale once the field is being corrected.
                var holder = e.target.closest('.input-group');
                if (!holder) return;
                holder.parentElement.querySelectorAll('.invalid-feedback:not(.client-error)').forEach(function (m) { m.remove(); });
                check(e.target);
            });

            form.addEventListener('focusout', function (e) {
                if (e.target.closest('.input-group') && e.target.matches('input, select, textarea') && e.target.value !== '') check(e.target);
            });

            if (subscribe) {
                subscribe.addEventListener('change', function () { check(term); });
            }

            var toggle = document.getElementById('showPassword');
            if (toggle) {
                toggle.addEventListener('click', function () {
                    var box = document.getElementById('password');
                    var show = box.type === 'password';
                    box.type = show ? 'text' : 'password';
                    toggle.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                });
            }

            form.addEventListener('submit', function (e) {
                var bad = fields().filter(function (field) { return !check(field); });

                if (bad.length) {
                    e.preventDefault();
                    bad[0].focus();
                    return;
                }

                button.disabled = true;
            });

            window.addEventListener('pageshow', function () { button.disabled = false; });
        })();
    </script>
@endpush
