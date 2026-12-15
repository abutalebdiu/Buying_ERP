<?php

namespace App\Http\Middleware;

use App\Support\OldSales;
use Closure;
use Illuminate\Http\Request;

/**
 * Closes the old local-sale screens for new entries and changes under the export flow (App\Support\OldSales).
 * The old order form goes to the Order Board's own form; every other screen goes back to its list.
 */
class OldSalesScreen
{
    public function handle(Request $request, Closure $next, string $back)
    {
        $method = $request->route()?->getActionMethod();
        // Under the export flow the old order list is the Order Board; an old order itself still opens.
        if ($back === 'order' && $method === 'index' && ! OldSales::open() && ! $request->ajax() && ! $request->filled('export')) {
            return to_route('admin.ordermerch.index');
        }
        if (OldSales::open() || in_array($method, OldSales::READ, true)) {
            return $next($request);
        }

        if ($back === 'order') {
            $order = $request->route('order');
            $id = is_object($order) ? $order->getKey() : $order;
            if ($method === 'create') {
                return to_route('admin.ordermerch.create', array_filter(['copy_from' => $request->query('copy_from')]));
            }
            if ($method === 'edit' && $id) {
                return to_route('admin.ordermerch.editorder', $id);
            }
            if ($id && $method !== 'destroy') {
                return to_route('admin.ordermerch.show', $id)->withNotify([['error', OldSales::message()]]);
            }
        }

        $message = str_starts_with($back, 'employee.') ? OldSales::staffMessage() : OldSales::message();
        $notify = [['error', $message]];
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return \Illuminate\Support\Facades\Route::has($back) ? to_route($back)->withNotify($notify) : back()->withNotify($notify);
    }
}
