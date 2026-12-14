@extends('employee.layouts.app')

@section('content')
    <form action="{{ route('employee.expense.store') }}" method="POST">
        @csrf

        <div class="card mb-3">
            <div class="card-header"><h6 class="mb-0">@lang('New Expense Claim')</h6></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="category_id">@lang('Category') <span class="text-danger">*</span></label>
                        <select id="category_id" name="category_id" class="form-control select2" required data-placeholder="Select category">
                            <option value="">@lang('Select category')</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="date">@lang('Date') <span class="text-danger">*</span></label>
                        <input id="date" type="date" name="date" class="form-control" value="{{ old('date', date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="voucher_no">@lang('Voucher No')</label>
                        <input id="voucher_no" type="text" name="voucher_no" class="form-control" value="{{ old('voucher_no') }}">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label" for="note">@lang('Note')</label>
                        <input id="note" type="text" name="note" class="form-control" value="{{ old('note') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">@lang('Items')</h6>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addRow">
                    <i class="fa fa-plus"></i> @lang('Add row')
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="lineItems">
                        <thead>
                            <tr>
                                <th>@lang('Description')</th>
                                <th style="width:120px">@lang('Qty')</th>
                                <th style="width:160px">@lang('Amount')</th>
                                <th style="width:60px"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="text-end">@lang('Total')</th>
                                <th id="totalCell">0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <input type="hidden" name="total_amount" id="totalAmount" value="0">
            </div>
        </div>

        <button type="submit" class="btn btn-primary" id="submitBtn" disabled>@lang('Submit for Approval')</button>
        <a href="{{ route('employee.expense.index') }}" class="btn btn-outline-secondary">@lang('Cancel')</a>
    </form>
@endsection

@push('script')
    <script>
        "use strict";

        // The claim total is the sum of its lines; the server validates the same
        // arrays this builds (name[], qty[], amount[]).
        (function () {
            var $body = $('#lineItems tbody');

            function recalculate() {
                var total = 0;
                $body.find('tr').each(function () {
                    total += parseFloat($(this).find('.amount').val()) || 0;
                });
                $('#totalCell').text((Math.round(total * 100) / 100).toFixed(2));
                $('#totalAmount').val(total);
                $('#submitBtn').prop('disabled', $body.find('tr').length === 0);
            }

            function addRow() {
                $body.append(
                    '<tr>' +
                    '<td><input type="text" class="form-control form-control-sm" name="name[]" required></td>' +
                    '<td><input type="number" step="any" min="0" class="form-control form-control-sm" name="qty[]" value="1"></td>' +
                    '<td><input type="number" step="any" min="0" class="form-control form-control-sm amount" name="amount[]" value="0"></td>' +
                    '<td><button type="button" class="btn btn-sm btn-outline-danger remove">&times;</button></td>' +
                    '</tr>'
                );
                recalculate();
            }

            $('#addRow').on('click', addRow);
            $body.on('input', '.amount', recalculate);
            $body.on('click', '.remove', function () {
                $(this).closest('tr').remove();
                recalculate();
            });

            addRow();
        })();
    </script>
@endpush
