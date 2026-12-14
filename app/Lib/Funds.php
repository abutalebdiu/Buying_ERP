<?php

namespace App\Lib;

use App\Models\Account\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** What every form that moves money through an account has to ask for. */
class Funds
{
    public static function rules(Request $request): array
    {
        return [
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => ['required', Rule::exists('accounts', 'id')->where('payment_method_id', $request->payment_method_id)],
            // A form carrying the cheque block validates it here, up front.
            // Forms that do not reach this are caught by `Cheques::sync()`
            // instead, which refuses the save from inside the cash book hook.
        ] + Cheques::rules($request);
    }

    public static function names(): array
    {
        return ['payment_method_id' => 'payment method', 'account_id' => 'account'] + Cheques::names();
    }

    /**
     * Wait for any other transaction holding this account row, and hold it until ours ends. Outside a transaction the
     * lock is released at once, which is harmless: there is then no window between the check and the write to protect.
     */
    public static function lockAccount(int $accountId): void
    {
        if (DB::transactionLevel() > 0) {
            Account::whereKey($accountId)->lockForUpdate()->value('id');
        }
    }

    public static function available(int $accountId): float
    {
        $account = Account::find($accountId);

        return $account ? round((float) $account->balance($account->id), 2) : 0.0;
    }
}
