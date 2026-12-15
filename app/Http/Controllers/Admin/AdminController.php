<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Admin;
use App\Constants\Status;
use App\Models\HR\Employee;
use App\Models\Order\Order;
use Illuminate\Http\Request;
use App\Models\Order\Quotation;
use App\Rules\FileTypeValidate;
use App\Models\AdminNotification;
use App\Http\Controllers\Controller;
use App\Models\Account\Account;
use App\Models\Account\AccountTransfer;
use App\Models\Account\Deposit;
use App\Models\Account\OrderPayment;
use App\Models\Account\OrderSupplierPayment;
use App\Models\Account\TransactionHistory;
use App\Models\Expense\Expense;
use App\Models\Expense\ExpenseDetail;
use App\Models\Order\QuotationDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    /**
     * Step 6 of docs/service-and-banking-plan.md.
     *
     * Every figure now comes from `App\Lib\Dashboard`, which reads the
     * authority that owns it. The old body computed 21 figures here, several of
     * them a raw `sum('amount')` over a payment table — which is not what
     * `ProfitLoss` or `User::receivable()` mean by sales or by a due, so the
     * dashboard quietly disagreed with every report behind it.
     */
    public function dashboard()
    {
        // The management dashboard opens first when the setting says so; ?classic=1 still shows this one.
        if (! request()->boolean('classic') && \App\Support\Board::setting('dashboard.home') === 'management' && adminCan('admin.board.index')) {
            return to_route('admin.board.index');
        }

        return view('admin.dashboard', ['board' => \App\Lib\Dashboard::build()]);
    }

    public function profile()
    {
        $admin = auth('admin')->user();
        return view('admin.profile', compact('admin'));
    }

    public function profileUpdate(Request $request)
    {
        $this->validate($request, [
            'name' => 'required',
            'email' => ['required', 'email', \Illuminate\Validation\Rule::unique('admins', 'email')->ignore(auth('admin')->id())],
            'image' => ['nullable', 'image', new FileTypeValidate(['jpg', 'jpeg', 'png'])],
        ]);

        $user = auth('admin')->user();

        // SEC-05: the address is where a password reset goes, so changing it
        // needs the current password, not just a live session.
        if (strcasecmp((string) $request->email, (string) $user->email) !== 0) {
            if (!$request->filled('current_password') || !Hash::check($request->current_password, $user->password)) {
                return back()->withInput($request->except('current_password'))
                    ->withErrors(['current_password' => 'Enter your current password to change your email address.']);
            }
        }

        if ($request->hasFile('image')) {
            try {
                $old = $user->image;
                $user->image = fileUploader($request->image, getFilePath('adminProfile'), getFileSize('adminProfile'), $old);
            } catch (\Exception $exp) {
                $notify[] = ['error', 'Couldn\'t upload your image'];
                return back()->withNotify($notify);
            }
        }

        $user->name = $request->name;
        $user->email = $request->email;
        $user->save();
        $notify[] = ['success', 'Profile updated successfully'];
        return to_route('admin.profile')->withNotify($notify);
    }

    public function password()
    {
        $admin = auth('admin')->user();
        return view('admin.password', compact('admin'));
    }

    /** Screen language for the signed-in user only: en (English) or bn (Bangla). */
    public function language(Request $request)
    {
        $request->validate(['lang' => 'required|in:en,bn']);
        $admin = auth('admin')->user();
        $admin->forceFill(['locale' => $request->lang === 'en' ? null : $request->lang])->save();
        return back();
    }

    public function passwordUpdate(Request $request)
    {
        $this->validate($request, [
            'old_password' => 'required',
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults(), \App\Support\Security::notReused(auth('admin')->user())],
        ]);

        $user = auth('admin')->user();
        if (!Hash::check($request->old_password, $user->password)) {
            $notify[] = ['error', 'Password doesn\'t match!!'];
            return back()->withNotify($notify);
        }
        $user->password = bcrypt($request->password);
        // ends every "remember me" cookie; other open sessions are ended by
        // RedirectIfNotAdmin, which compares the password hash
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();
        $request->session()->put('admin_pw_' . $user->id, $user->password);
        $notify[] = ['success', 'Password changed successfully'];
        return to_route('admin.password')->withNotify($notify);
    }

    public function notifications()
    {
        $notifications = AdminNotification::orderBy('id', 'desc')->with('user')->paginate(getPaginate());
        return view('admin.notifications', compact('notifications'));
    }

    public function readAll()
    {
        AdminNotification::where('is_read', Status::NO)->update([
            'is_read' => Status::YES,
        ]);
        $notify[] = ['success', 'Notifications read successfully'];
        return back()->withNotify($notify);
    }

    public function notificationRead($id)
    {
        $notification = AdminNotification::findOrFail($id);
        $notification->is_read = Status::YES;
        $notification->save();
        $url = $notification->click_url;
        if ($url == '#') {
            $url = url()->previous();
        }
        return redirect($url);
    }


    /**
     * Empty the trading documents. Setup only.
     *
     * These two were `truncate()` calls, which is three separate problems:
     * truncate fires no model events, so the journal entries, cheques and
     * reconciliations hanging off those rows were left pointing at nothing and
     * the locks added in steps 3b to 5 of docs/accounting-plan.md and
     * docs/service-and-banking-plan.md were walked straight past; it **commits
     * implicitly**, so there is no transaction to undo it and it resets
     * AUTO_INCREMENT; and `order_details` was not in the list, so every
     * surviving line pointed at a deleted order.
     *
     * Now: refused outright once anything has been signed off, confirmed by
     * typing, and done through the models so everything unwinds with the row.
     */
    public function orderreset(Request $request)
    {
        if ($refusal = $this->resetRefusal($request)) {
            return $refusal;
        }

        DB::transaction(function () {
            // Children before parents (foreign keys, DB-01): refunds, return lines, returns, receipts,
            // order lines, and only then the order or quotation they hang from.
            foreach (\App\Models\Account\OrderReturnPayment::cursor() as $row) {
                $row->delete();
            }

            foreach (OrderPayment::cursor() as $row) {
                $row->delete();
            }

            foreach (\App\Models\Order\OrderReturn::cursor() as $row) {
                $row->orderreturndetail()->delete();
                $row->delete();
            }

            foreach (Order::cursor() as $row) {
                $row->orderdetail()->delete();
                $row->delete();
            }

            foreach (Quotation::cursor() as $row) {
                $row->quotationdetail()->delete();
                $row->delete();
            }

            // Anything left over from an earlier reset that never removed the lines.
            QuotationDetail::whereNotIn('quotation_id', Quotation::select('id'))->delete();
            \App\Models\Order\OrderDetail::whereNotIn('order_id', Order::select('id'))->delete();
        });

        return to_route('admin.dashboard')
            ->withNotify([['success', 'Orders, quotations and their payments have been removed.']]);
    }

    /** Empty the money. Setup only; the same refusals apply. */
    public function accountreset(Request $request)
    {
        if ($refusal = $this->resetRefusal($request)) {
            return $refusal;
        }

        DB::transaction(function () {
            foreach ([OrderPayment::class, OrderSupplierPayment::class, Deposit::class,
                AccountTransfer::class, Expense::class] as $model) {
                foreach ($model::cursor() as $row) {
                    if ($row instanceof Expense) {
                        // The lines go before the expense they belong to (foreign keys, DB-01).
                        ExpenseDetail::where('expense_id', $row->id)->delete();
                    }

                    $row->delete();
                }
            }

            ExpenseDetail::whereNotIn('expense_id', Expense::select('id'))->delete();

            // Whatever is left in the cash book goes through the model, so each
            // row's journal entry is reversed rather than orphaned.
            foreach (TransactionHistory::cursor() as $row) {
                $row->delete();
            }

            foreach (Account::all() as $account) {
                $account->forceFill(['opening_balance' => 0, 'main_balance' => 0])->save();
            }
        });

        return to_route('admin.dashboard')
            ->withNotify([['success', 'Payments, expenses, transfers and the cash book have been removed.']]);
    }

    /**
     * Why a reset may not run — null when it may.
     *
     * Anything that has been signed off cannot be unmade by a setup button: a
     * closed financial year and an agreed bank statement are both somebody's
     * word that the figures were right.
     */
    private function resetRefusal(Request $request)
    {
        if (auth('admin')->id() != 1) {
            abort(403, 'Only the super admin may reset data.');
        }

        if ($request->input('confirm') !== 'RESET') {
            return back()->withNotify([['error',
                'Nothing was removed. Send confirm=RESET to mean it.']]);
        }

        if ($year = \App\Models\Account\FinancialYear::whereNotNull('closed_at')->first()) {
            return back()->withNotify([['error',
                'The financial year to ' . \Carbon\Carbon::parse($year->end_date)->format('d M Y')
                . ' is closed. Reopen it first, or do not reset.']]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('bank_reconciliations')
            && \App\Models\Account\BankReconciliation::whereNotNull('closed_at')->exists()) {
            return back()->withNotify([['error',
                'A bank statement has been agreed on one of these accounts. Reopen that reconciliation first.']]);
        }

        return null;
    }

}
