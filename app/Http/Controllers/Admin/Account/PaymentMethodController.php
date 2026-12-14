<?php


namespace App\Http\Controllers\Admin\Account;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Account\PaymentMethod;


class PaymentMethodController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /**
     * Lookup table: ajax, search and pagination only.
     *
     * No PDF/Excel and no date range — this table has neither a business date
     * column nor the row count to make either worth the routes and permissions.
     * Say the word and both are four lines away.
     */
    /** Header text => column for click-to-sort (App\Lib\ListSort); this list has no export map to derive them from. */
    protected function sortableColumns(): array
    {
        return [
            'Name' => 'name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = PaymentMethod::query()
            ->latest();

        $this->applySearch($request, $query, ['name']);

        $data['paymentmethods'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.paymentmethods.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.paymentmethods.view', $data);
    }


    public function create()
    {
        return view('admin.accounts.paymentmethods.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('payment_methods', 'name')->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        PaymentMethod::create(array_merge($this->safeInput($request), [
            'entry_id' => auth('admin')->user()->id,
            'status' => 'Active'
        ]));

        $notify[] = ['success', 'PaymentMethod successfully Added'];
        return to_route('admin.paymentmethod.index')->withNotify($notify);
    }

    public function show(PaymentMethod $paymentMethod)
    {
        return view('admin.PaymentMethod.show', compact('paymentMethod'));
    }

    public function edit(PaymentMethod $paymentmethod)
    {
        return view('admin.accounts.paymentmethods.edit',compact('paymentmethod'));
    }

    public function update(Request $request, PaymentMethod $paymentmethod)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('payment_methods', 'name')->ignore($paymentmethod->id)->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        $paymentmethod->update(array_merge($this->safeInput($request), [
            'edit_id' => auth('admin')->user()->id,
            'edit_at' => now(),
        ]));

        $notify[] = ['success', 'Payment Method successfully Updated'];
        return to_route('admin.paymentmethod.index')->withNotify($notify);
    }

    public function destroy(PaymentMethod $paymentmethod)
    {
        // Accounts and cash book rows name a method; deleting it under them would leave them pointing at nothing.
        $held = [
            'account' => \Illuminate\Support\Facades\DB::table('accounts')->where('payment_method_id', $paymentmethod->id)->count(),
            'cash book row' => \Illuminate\Support\Facades\DB::table('transaction_histories')->where('payment_method_id', $paymentmethod->id)->count(),
        ];
        $held = array_filter($held);

        if ($held) {
            $parts = [];
            foreach ($held as $what => $count) {
                $parts[] = $count . ' ' . $what . ($count > 1 ? 's' : '');
            }

            return back()->withNotify([['error', 'This payment method is in use by ' . implode(' and ', $parts) . ', so it cannot be deleted.']]);
        }

        $paymentmethod->delete();
        $notify[] = ['success', "Payment Method deleted successfully"];
        return back()->withNotify($notify);
    }
}
