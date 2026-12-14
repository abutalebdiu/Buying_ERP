<?php

namespace App\Http\Middleware;

use App\Models\Account\Account;
use Closure;
use Illuminate\Http\Request;

/**
 * Tells the admin when a change left an account in the red.
 *
 * Paying out more than an account holds is refused where the payment is made.
 * Removing or reducing money that came in is allowed — a wrong entry has to be
 * correctable — but if that money has already been spent the balance goes below
 * zero, and this says so. Comparing balances around the request covers every
 * screen that can do it, including ones added later.
 */
class WarnOverdrawnAccounts
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethodSafe() || !$request->is('admin/*') || !auth('admin')->check()) {
            return $next($request);
        }

        $before   = $this->balances();
        $response = $next($request);
        $after    = $this->balances();

        // Only accounts this request pushed below zero, or further below it.
        $worse = array_filter(
            $after,
            fn ($balance, $id) => $balance < -0.009 && $balance < ($before[$id] ?? 0) - 0.009,
            ARRAY_FILTER_USE_BOTH
        );

        if ($worse && $request->hasSession()) {
            $notify = $request->session()->get('notify', []);

            foreach (Account::whereIn('id', array_keys($worse))->pluck('title', 'id') as $id => $title) {
                $notify[] = ['warning', "Warning: {$title} is now below zero (" . number_format($worse[$id], 2)
                    . '). Money already spent from it was removed or reduced.'];
            }

            $request->session()->flash('notify', $notify);
        }

        return $response;
    }

    /** @return array<int, float> */
    private function balances(): array
    {
        return array_map('floatval', Account::balanceMapFor(Account::pluck('id')->all()));
    }
}
