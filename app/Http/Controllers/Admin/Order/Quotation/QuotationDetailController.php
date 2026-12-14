<?php

namespace App\Http\Controllers\Admin\Order\Quotation;

use App\Lib\DocumentTotals;
use App\Models\Order\QuotationDetail;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Quotation line items live inside the quotation. Only the delete button on the
 * quotation show screen reaches this controller.
 */
class QuotationDetailController extends Controller
{
    public function destroy(QuotationDetail $quotationdetail)
    {
        $quotation = $quotationdetail->quotation;

        if ($quotation && $quotation->quotationdetail()->count() <= 1) {
            return back()->withNotify([['error', 'The last item cannot be removed. Delete the quotation instead.']]);
        }

        DB::transaction(function () use ($quotationdetail, $quotation) {
            $quotationdetail->delete();

            // The header kept the old totals after a line was removed.
            if ($quotation) {
                $quotation->update(DocumentTotals::calculate(
                    (float) $quotation->quotationdetail()->sum('amount'),
                    $quotation->only('discount_type', 'discount', 'ait_type', 'ait', 'vat_type', 'vat')
                ));
            }
        });

        return back()->withNotify([['success', 'Quotation item deleted successfully']]);
    }
}
