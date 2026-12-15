<?php

namespace Database\Seeders\Demo;

use App\Models\Account\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Small helpers shared by the finance stage: who signs in for a step, the story's cash / bank / mobile accounts by a
 * short key, forms sent to the screens' own controllers, and the "never overdraw" guard.
 */
trait FinanceKit
{
    /** Short key => the title of the account (AccountSeeder). */
    protected const ACCOUNTS = [
        'cash' => 'Cash in Hand',
        'dtb' => 'DTB Current A/C (BDT)',
        'bcb' => 'BCB Export Proceeds A/C (USD)',
        'erq' => 'RVB ERQ A/C (USD)',
        'btbm' => 'BCB BTB Margin A/C (BDT)',
        'bkash' => 'bKash Corporate',
    ];

    /** Short key => payment method name. */
    protected const METHODS = ['bank' => 'Bank', 'mobile' => 'Mobile Banking', 'cash' => 'Cash'];

    protected function adminId(string $user): int
    {
        return $user === 'admin' ? 1 : (int) Demo::id('admins', 'username', $user);
    }

    /** Runs $fn signed in as that admin (the maker or the approver of a step), then signs the previous one back in. */
    protected function asAdmin(string $user, callable $fn)
    {
        $guard = Auth::guard('admin');
        $before = $guard->id() ?: 1;
        $guard->loginUsingId($this->adminId($user));
        try {
            return $fn();
        } finally {
            $guard->loginUsingId($before);
        }
    }

    /** Runs $fn as that admin at that moment of the story. */
    protected function on(string $when, string $user, callable $fn)
    {
        return Demo::at($when, fn () => $this->asAdmin($user, $fn));
    }

    protected function acct(string $key): int
    {
        return Demo::id('accounts', 'title', self::ACCOUNTS[$key]);
    }

    protected function method(string $key): int
    {
        return Demo::id('payment_methods', 'name', self::METHODS[$key]);
    }

    /** payment_method_id + account_id of a cash / bank / mobile account, as the money forms ask for them. */
    protected function fund(string $key): array
    {
        $method = match ($key) {
            'cash' => 'cash', 'bkash' => 'mobile', default => 'bank',
        };

        return ['payment_method_id' => $this->method($method), 'account_id' => $this->acct($key)];
    }

    protected function ledger(string $code): int
    {
        return Demo::id('ledger_accounts', 'code', $code);
    }

    /** What the cheque block of a money form posts (see App\Lib\Cheques). */
    protected function chequeFields(?array $cheque): array
    {
        if (! $cheque) {
            return [];
        }

        return ['cheque_block' => 1, 'by_cheque' => 1, 'cheque_no' => $cheque[0], 'cheque_date' => $cheque[1], 'bank_name' => $cheque[2] ?? null];
    }

    /**
     * Sends a form to a screen's own controller: the request is the current one while it runs, because the cheque
     * hook on the cash book reads request(), exactly as it does when somebody submits the form.
     */
    protected function submit(string $controller, string $method, array $data, ...$args)
    {
        $request = Request::create('/', 'POST', $data);
        $previous = app('request');
        app()->instance('request', $request);
        try {
            return app($controller)->{$method}($request, ...$args);
        } catch (ValidationException $e) {
            throw new \RuntimeException(class_basename($controller) . '::' . $method . ' refused: ' . json_encode($e->errors()) . ' for ' . json_encode($data), 0, $e);
        } finally {
            app()->instance('request', $previous);
        }
    }

    /** Books of an account two ways: the cash book (what the screens guard against) and the ledger; the lower is what can be paid. */
    protected function funds(string $key): float
    {
        $account = Account::findOrFail($this->acct($key));
        $book = round((float) $account->balance($account->id), 2);
        $ledger = round((float) DB::table('journal_lines')->where('ledger_account_id', $account->ledger_account_id)->sum(DB::raw('debit - credit')), 2);

        return min($book, $ledger);
    }
}
