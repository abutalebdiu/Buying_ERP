@extends('admin.layouts.app', ['title' => 'Add New Expense'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @push('breadcrumb-plugins')
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.expense.index') }}" class="btn btn-sm btn-outline-primary">@lang('Expense List')</a>
        </div>
    @endpush

    <form action="{{ route('admin.expense.store') }}" method="POST" enctype="multipart/form-data" id="expenseForm">
        @csrf
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-plus-square"></i></span><div><h5 class="erp-title">@lang('Add New Expense')</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.expense.index') }}"
                        class="btn btn-sm btn-outline-primary ">@lang('Expense List')</a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="pb-3 col-md-3">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="voucher_no">@lang('voucher no')</label>
                            <input id="voucher_no" class="form-control" type="text" name="voucher_no" required
                                value="{{ old('voucher_no') }}">
                        </div>
                    </div>
                    <div class="pb-3 col-12 col-md-3">
                        <label class="form-label" for="category_id">@lang('Category')</label>
                        <select id="category_id" class="form-select select2" name="category_id" data-placeholder="@lang('Select Category')">
                            <option value="">@lang('Select Category')</option>
                            @foreach ($expensecategories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>
                                    {{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pb-3 col-12 col-md-2">
                        <label class="form-label" for="expense_by">@lang('Expense By')</label>
                        <select id="expense_by" class="form-select select2" name="expense_by" data-placeholder="@lang('Select Employee')">
                            <option value="">@lang('Select Employee')</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected(old('expense_by') == $employee->id)>
                                    {{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pb-3 col-12 col-md-2">
                        <label class="form-label" for="order_id">@lang('Order')</label>
                        <select id="order_id" class="form-select select2" name="order_id" data-placeholder="@lang('Select Order')">
                            <option value="">@lang('Select Order')</option>
                            @foreach ($orders as $order)
                                <option value="{{ $order->id }}" @selected(old('order_id') == $order->id)>
                                    {{ $order->invoice_no }} - {{ optional($order->customer)->company_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pb-3 col-md-2">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="date">@lang('Expense Date')</label>
                            <input id="date" type="date" class="form-control" name="date" required
                                value="{{ old('date') ? old('date') : date('Y-m-d') }}">
                        </div>
                    </div>
                </div>

                @include('admin.budget.fields.expense-scope')

                <div class="row mt-4">
                    <div class="col-12">
                        <h6>@lang('Item Detail')</h6>
                    </div>
                </div>

                <div class="showmorerow">
                    <div class="row mt-2 parent_remove">
                        <div class="col-12 offset-md-6 col-md-3">
                            <div class="form-group">
                                <label class="form-label">@lang('Item')</label>
                                <input type="text" name="name[]" value="" class="form-control name" required aria-label="{{ __('Item name') }}">
                            </div>
                        </div>
                        <div class="col-12 col-md-1">
                            <div class="form-group">
                                <label class="form-label">@lang('Qty')</label>
                                <input type="text" name="qty[]" value="" onkeypress="return validateNumber(event)"
                                    class="form-control qty" required aria-label="{{ __('Quantity') }}">
                            </div>
                        </div>
                        <div class="col-12 col-md-1">
                            <div class="form-group">
                                <label class="form-label">@lang('Amount')</label>
                                <input type="text" name="amount[]" value="" onkeypress="return validateNumber(event)"
                                    class="form-control amount" required aria-label="{{ __('Amount') }}">
                            </div>
                        </div>
                        <div class="col-12 col-md-1 text-center">
                            <i class="bi bi-x-lg btn btn-danger btn-sm text-white mt-4 remove_btn"></i>
                        </div>
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-12 offset-md-9 col-md-3">
                        <button type="button" class="btn btn-primary btn-sm addnewrow">
                            <i class="bi bi-plus"></i> @lang('Add Item')
                        </button>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12 col-md-2 offset-md-9">
                        <div class="form-group py-2">
                            <label class="form-label" for="sumResult">@lang('Total Amount')</label>
                            <input type="text" name="total_amount" onkeypress="return validateNumber(event)"
                                value="{{ old('total_amount') }}" id="sumResult" class="form-control">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-group">
                            <label class="form-label" for="note">@lang('Note')</label>
                            <textarea id="note" name="note" class="form-control" rows="3">{{ old('note') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">@lang('Payment')</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-2">
                        <div class="form-group py-2">
                            <label class="form-label" for="payment_type">@lang('Payment Type')</label>
                            <select name="payment_type" id="payment_type" class="form-select payment_type">
                                <option value="Account" @selected(old('payment_type', 'Account') === 'Account')>@lang('Account')</option>
                                <option value="Advanced" @selected(old('payment_type') === 'Advanced')>@lang('Advanced')</option>
                                <option value="Both" @selected(old('payment_type') === 'Both')>@lang('Both')</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-2 cashadvancedaccount">
                        <div class="form-group py-2">
                            <label class="form-label" for="cash_advance_id">@lang('Advanced Account')</label>
                            <select name="cash_advance_id" id="cash_advance_id" class="form-select select2 cash_advance_id"
                                data-placeholder="@lang('Select Advanced Account')">
                                <option value="">@lang('Select Advanced Account')</option>
                                @foreach ($cashadvances as $cashadvance)
                                    <option data-availablebalance="{{ $cashadvance->balance($cashadvance->id) }}"
                                        value="{{ $cashadvance->id }}" @selected(old('cash_advance_id') == $cashadvance->id)>
                                        {{ $cashadvance->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-2 available_balance_div">
                        <div class="form-group py-2">
                            <label class="form-label" for="available_balance">@lang('Available Balance')</label>
                            <input id="available_balance" type="text" name="available_balance" value="{{ old('available_balance') }}"
                                class="form-control" readonly>
                        </div>
                    </div>
                    <div class="col-12 col-md-2 payment_method_div">
                        <div class="form-group py-2">
                            <label class="form-label" for="payment_method_id">@lang('Payment Method')</label>
                            <select name="payment_method_id" id="payment_method_id" class="form-select select2"
                                data-placeholder="@lang('Select Method')">
                                <option value="">@lang('Select Method')</option>
                                @foreach (App\Models\Account\PaymentMethod::with('accounts')->get() as $method)
                                    <option value="{{ $method->id }}" data-accounts="{{ $method->accounts }}"
                                        @selected((string) old('payment_method_id') === (string) $method->id)>
                                        {{ $method->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-2 account_div">
                        <div class="form-group py-2">
                            <label class="form-label" for="account_id">@lang('Account')</label>
                            {{-- Options are rebuilt by JS from the selected method's
                                 data-accounts, so this one is re-initialised after
                                 every rebuild — see accountsFor() below. --}}
                            <select name="account_id" id="account_id" class="form-select select2 account_id"
                                data-placeholder="@lang('Select Account')">
                                <option value="">@lang('Select Account')</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-2 amount_div">
                        <div class="form-group py-2">
                            <label class="form-label" for="payamount">@lang('Amount')</label>
                            <input id="payamount" type="text" name="payamount" value="{{ old('payamount') }}" class="form-control">
                        </div>
                    </div>
                    <div class="col-12"></div>
                    <div class="col-12 col-md-3 mt-3">
                        {{-- No onClick="this.form.submit()" here: that fires a NATIVE
                             submit, which does not raise jQuery's submit event, so
                             every check in the handler below was skipped. The handler
                             disables the button itself once the form is valid. --}}
                        <button type="submit" class="btn btn-primary w-100 mt-4">@lang('Submit')</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    @push('script')
        <script>
            $(document).ready(function() {
                var wrapper = $('.showmorerow');
                var FieldHTML =
                    '<div class="row mt-2 parent_remove">' +
                    '  <div class="col-12 offset-md-6 col-md-3"><div class="form-group">' +
                    '    <input type="text" name="name[]" value="" class="form-control name" required aria-label="{{ __('Item name') }}">' +
                    '  </div></div>' +
                    '  <div class="col-12 col-md-1"><div class="form-group">' +
                    '    <input type="text" name="qty[]" value="" onkeypress="return validateNumber(event)" class="form-control qty" required aria-label="{{ __('Quantity') }}">' +
                    '  </div></div>' +
                    '  <div class="col-12 col-md-1"><div class="form-group">' +
                    '    <input type="text" name="amount[]" value="" onkeypress="return validateNumber(event)" class="form-control amount" required aria-label="{{ __('Amount') }}">' +
                    '  </div></div>' +
                    '  <div class="col-12 col-md-1 text-center">' +
                    '    <i class="bi bi-x-lg btn btn-danger btn-sm text-white remove_btn"></i>' +
                    '  </div>' +
                    '</div>';

                $(document).on('click', '.addnewrow', function() {
                    wrapper.append(FieldHTML);
                });

                $(document).on('click', '.remove_btn', function(e) {
                    e.preventDefault();
                    if ($('.parent_remove').length > 1) {
                        $(this).closest('.parent_remove').remove();
                        calculateSum();
                    }
                });

                $(document).on('input', '.amount', function() {
                    calculateSum();
                });

                function calculateSum() {
                    var sum = 0;
                    $('.amount').each(function() {
                        sum += parseFloat($(this).val()) || 0;
                    });
                    $('#sumResult').val(sum.toFixed(2));
                }

                /* ------------------------------------------------------------
                   Payment method -> accounts

                   The account list is rebuilt from the selected method's
                   data-accounts. Replacing the options of a select2 leaves the
                   rendered box showing the old value, so it is re-initialised
                   after every rebuild.
                   ------------------------------------------------------------ */
                function accountsFor($method) {
                    var accounts = $method.find('option:selected').data('accounts');
                    var option = '<option value="">{{ __('Select Account') }}</option>';

                    if (accounts && accounts.length > 0) {
                        $.each(accounts, function(index, value) {
                            var name = value.title || value.name;
                            option += '<option value="' + value.id + '">' + name + '</option>';
                        });
                    }

                    $('select[name=account_id]').html(option);

                    if (window.initSelect2) {
                        window.initSelect2('select[name=account_id]');
                    }
                }

                $(document).on('change', '[name=payment_method_id]', function() {
                    accountsFor($(this));
                });
                accountsFor($('[name=payment_method_id]'));

                /* Payment type -> which blocks are relevant */
                function applyPaymentType() {
                    var paymentType = $('[name=payment_type]').val();

                    if (paymentType === 'Account') {
                        $('.cashadvancedaccount, .available_balance_div').hide();
                        $('.account_div, .payment_method_div, .amount_div').show();
                    } else if (paymentType === 'Advanced') {
                        $('.cashadvancedaccount, .available_balance_div').show();
                        $('.account_div, .payment_method_div, .amount_div').hide();
                    } else if (paymentType === 'Both') {
                        $('.cashadvancedaccount, .available_balance_div, .account_div, .payment_method_div, .amount_div')
                            .show();
                    } else {
                        $('.cashadvancedaccount, .available_balance_div, .account_div, .payment_method_div, .amount_div')
                            .hide();
                    }
                }

                $(document).on('change', '[name=payment_type]', function() {
                    // A select2's value has to be cleared with .trigger('change'),
                    // or the box keeps showing what was picked before.
                    $('select[name=payment_method_id], select[name=account_id], select[name=cash_advance_id]')
                        .val('').trigger('change.select2');
                    $('input[name=available_balance], input[name=payamount]').val('');

                    applyPaymentType();
                });
                applyPaymentType();

                $(document).on('change', '[name=cash_advance_id]', function() {
                    var availablebalance = $(this).find('option:selected').data('availablebalance') || 0;
                    $('input[name=available_balance]').val(availablebalance);
                });

                /* Validation. This only runs because the submit button no longer
                   calls form.submit() itself. */
                $('#expenseForm').on('submit', function(e) {
                    var paymentType = $('[name=payment_type]').val();
                    var totalAmount = parseFloat($('[name=total_amount]').val()) || 0;
                    var payAmount = parseFloat($('[name=payamount]').val()) || 0;
                    var availableBalance = parseFloat($('[name=available_balance]').val()) || 0;
                    var errors = [];

                    $('#expenseForm input, #expenseForm select').removeClass('is-invalid');

                    if (totalAmount <= 0) {
                        errors.push('{{ __('Total Amount must be greater than 0') }}');
                        $('[name=total_amount]').addClass('is-invalid');
                    }

                    if (paymentType === 'Account') {
                        if (!$('[name=payment_method_id]').val()) {
                            errors.push('{{ __('Payment Method is required') }}');
                            $('[name=payment_method_id]').addClass('is-invalid');
                        }
                        if (!$('[name=account_id]').val()) {
                            errors.push('{{ __('Account is required') }}');
                            $('[name=account_id]').addClass('is-invalid');
                        }
                        if (payAmount <= 0) {
                            errors.push('{{ __('Pay Amount must be greater than 0') }}');
                            $('[name=payamount]').addClass('is-invalid');
                        }
                        if (payAmount.toFixed(2) !== totalAmount.toFixed(2)) {
                            errors.push('{{ __('Pay Amount must equal Total Amount for Account payment') }}');
                            $('[name=payamount]').addClass('is-invalid');
                        }
                    } else if (paymentType === 'Advanced') {
                        if (!$('[name=cash_advance_id]').val()) {
                            errors.push('{{ __('Cash Advanced Account is required') }}');
                            $('[name=cash_advance_id]').addClass('is-invalid');
                        }
                        if (availableBalance < totalAmount) {
                            errors.push('{{ __('Available balance is insufficient for this expense') }}');
                            $('[name=available_balance]').addClass('is-invalid');
                        }
                    } else if (paymentType === 'Both') {
                        if (!$('[name=cash_advance_id]').val()) {
                            errors.push('{{ __('Cash Advanced Account is required') }}');
                            $('[name=cash_advance_id]').addClass('is-invalid');
                        }
                        if (!$('[name=payment_method_id]').val()) {
                            errors.push('{{ __('Payment Method is required') }}');
                            $('[name=payment_method_id]').addClass('is-invalid');
                        }
                        if (!$('[name=account_id]').val()) {
                            errors.push('{{ __('Account is required') }}');
                            $('[name=account_id]').addClass('is-invalid');
                        }
                        if (payAmount <= 0) {
                            errors.push('{{ __('Pay Amount must be greater than 0') }}');
                            $('[name=payamount]').addClass('is-invalid');
                        }
                        if ((availableBalance + payAmount).toFixed(2) !== totalAmount.toFixed(2)) {
                            errors.push('{{ __('Sum of Available Balance and Pay Amount must equal Total Amount') }}');
                            $('[name=payamount], [name=available_balance]').addClass('is-invalid');
                        }
                    }

                    if (errors.length > 0) {
                        e.preventDefault();
                        if (typeof window.notify === 'function') {
                            window.notify('error', errors.join(' '));
                        } else {
                            alert(errors.join('\n'));
                        }
                        return false;
                    }

                    $(this).find('button[type=submit]').prop('disabled', true).text('{{ __('Submitting...') }}');
                });
            });
        </script>
    @endpush
    </div>
@endsection

@include('admin.partials.select2_init')
