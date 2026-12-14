<?php

namespace App\Http\Controllers\Admin\Order;

use App\Lib\DocumentTotals;
use App\Lib\OrderBalance;
use App\Models\Order\Order;
use App\Models\Order\OrderDetail;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Order line items have no screen of their own — they are created and edited
 * inside the order itself. The only action reachable from the UI is the delete
 * button on the order / product-damage / product-stock show screens, so that is
 * all this controller exposes.
 */
class OrderDetailController extends Controller
{
    public function destroy(OrderDetail $orderdetail)
    {
        $order = $orderdetail->order;

        if ($order?->isLocked()) {
            return back()->withNotify([['error', $order->lockedMessage()]]);
        }

        if ($orderdetail->orderreturndetail()->exists()) {
            return back()->withNotify([['error', 'An item with a recorded return cannot be removed.']]);
        }

        if ($order && $order->orderdetail()->count() <= 1) {
            return back()->withNotify([['error', 'The last item cannot be removed. Delete the order instead.']]);
        }

        // OrderBalance throws, and so rolls the delete back, if the order would
        // drop below what has already been paid.
        DB::transaction(function () use ($orderdetail, $order) {
            $orderdetail->delete();

            if ($order) {
                $order->update(DocumentTotals::calculate(
                    (float) $order->orderdetail()->sum('amount'),
                    $order->only('discount_type', 'discount', 'ait_type', 'ait', 'vat_type', 'vat')
                ));
                OrderBalance::refreshAfterEdit($order);
            }
        });

        return back()->withNotify([['success', 'Order item deleted successfully']]);
    }
}
