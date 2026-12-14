<?php

namespace App\Http\Controllers\Admin\Account;

use App\Models\Account\OfficialLoan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Lib\Funds;
use App\Rules\OpenFinancialYear;
use Illuminate\Validation\ValidationException;
use App\Models\Account\Account;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use App\Models\Account\TransactionHistory;
use App\Models\Account\OfficialLoanPayment;
use PDF;

class OfficialLoanPaymentController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;

    use \App\Traits\SyncsLedger;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Date'           => 'date',
            'Title'          => 'officialloan.title',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($p) => number_format($p->amount, 2),
            'Note'           => 'note',
            'Entry User'     => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = OfficialLoanPayment::query()
            ->with(['officialloan:id,title', 'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'officialloan.title', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        static::$pdfRecordsAs = 'officialloanpayments';

        if ($file = $this->exportResponse(
            $request, clone $query, $this->exportColumns(), 'Official Loan Payment List', [],
            'admin.accounts.officialloanpayments.view_pdf'
        )) {
            return $file;
        }

        $data['totalAmount']          = (clone $query)->reorder()->sum('amount');
        $data['officialloanpayments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.officialloanpayments.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.officialloanpayments.view', $data);
    }


    public function create()
    {
        // Gate::authorize('admin.officialloanpayment.create');

        // Pointed at admin.OfficialLoanPayment.create — a directory that does
        // not exist — while the real form sat unused under accounts/.
        // The form picks the LOAN this payment settles; without this list the
        // select was empty and the payment was saved unlinked.
        $data['officialloans'] = OfficialLoan::latest()->get(['id', 'title']);

        return view('admin.accounts.officialloanpayments.create', $data);
    }

    public function store(Request $request)
    {
        $this->save(new OfficialLoanPayment, $request);

        $notify[] = ['success', 'Official Loan Payment successfully Added'];
        return redirect()->back()->withNotify($notify);
    }
    public function show(OfficialLoanPayment $officialloanpayment)
    {
        // Gate::authorize('admin.officialloanpayment.show');

        return view('admin.OfficialLoanPayment.show', compact('officialloanpayment'));
    }

    public function edit(OfficialLoanPayment $officialloanpayment)
    {
        // Gate::authorize('admin.officialloanpayment.edit');
        $data['officialloans'] = OfficialLoan::latest()->get(['id', 'title']);

        return view('admin.accounts.officialloanpayments.edit', compact('officialloanpayment'), $data);
    }

    public function update(Request $request, OfficialLoanPayment $officialloanpayment)
    {
        $this->save($officialloanpayment, $request);

        $notify[] = ['success', 'Official Loan Payment successfully Updated'];
        return to_route('admin.officialloanpayment.index')->withNotify($notify);
    }

    public function destroy(OfficialLoanPayment $officialloanpayment)
    {
        DB::transaction(fn () => $officialloanpayment->delete());

        $notify[] = ['success', "Official Loan Payment deleted successfully"];
        return back()->withNotify($notify);
    }

    /**
     * One path for add and edit. The repayment must name a real loan, be
     * greater than zero, and fit inside what is still outstanding on that loan
     * (its principal less every other repayment).
     */
    private function save(OfficialLoanPayment $payment, Request $request): void
    {
        $request->validate([
            'official_loan_id' => 'required|integer|exists:official_loans,id',
            'amount' => 'required|numeric|gt:0',
            'date'   => ['required', 'date', new OpenFinancialYear],
            'note'   => 'nullable|string|max:1000',
        ] + Funds::rules($request), [], Funds::names());

        DB::transaction(function () use ($payment, $request) {
            Account::lockForUpdate()->find($request->account_id);

            // Locking the loan serialises two repayments aimed at the same loan.
            $loan   = OfficialLoan::lockForUpdate()->findOrFail($request->official_loan_id);
            $amount = round((float) $request->amount, 2);

            $others = (float) OfficialLoanPayment::where('official_loan_id', $loan->id)
                ->when($payment->exists, fn ($q) => $q->where('id', '!=', $payment->id))
                ->sum('amount');
            $room = round((float) $loan->amount - $others, 2);

            if ($amount > $room) {
                throw ValidationException::withMessages(['amount' => 'Only ' . number_format(max($room, 0), 2) . ' is still outstanding on this loan.']);
            }

            $payment->fill($request->only(['official_loan_id', 'payment_method_id', 'account_id', 'date', 'note']) + ['amount' => $amount]);

            if ($payment->exists) {
                $payment->edit_id = auth('admin')->id();
                $payment->edit_at = now();
            } else {
                $payment->entry_id = auth('admin')->id();
                $payment->status   = 'Active';
            }

            $payment->save();
        });
    }
}
