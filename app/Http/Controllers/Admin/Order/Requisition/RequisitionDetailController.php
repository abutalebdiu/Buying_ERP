<?php

namespace App\Http\Controllers\Admin\Order\Requisition;

use App\Models\RequisitionDetail;
use App\Http\Controllers\Controller;

/**
 * Requisition line items live inside the requisition. Only the delete button on
 * the requisition show screen reaches this controller.
 */
class RequisitionDetailController extends Controller
{
    public function destroy(RequisitionDetail $requisitiondetail)
    {
        $lines = RequisitionDetail::where('requisition_id', $requisitiondetail->requisition_id);

        if (\App\Models\Requisition::whereKey($requisitiondetail->requisition_id)->whereNotNull('closed_at')->exists()) {
            return back()->withNotify([['error', 'The return is already recorded. Reopen the requisition first.']]);
        }

        if ((clone $lines)->count() <= 1) {
            return back()->withNotify([['error', 'The last item cannot be removed. Delete the requisition instead.']]);
        }

        $requisitiondetail->delete();

        \App\Models\Requisition::whereKey($requisitiondetail->requisition_id)
            ->update(['total_qty' => $lines->sum('qty')]);

        return back()->withNotify([['success', 'Requisition item deleted successfully']]);
    }
}
