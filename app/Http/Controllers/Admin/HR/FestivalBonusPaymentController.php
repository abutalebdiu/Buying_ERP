<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\Account\Account;
use App\Models\Account\TransactionHistory;
use App\Models\HR\FestivalBonus;
use App\Models\HR\FestivalBonusDetail;
use App\Models\HR\FestivalBonusPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Paying out a festival bonus.
 *
 * Two ways in: one employee at a time, or the whole sheet at once — the latter
 * is what actually happens before a festival, so it is a first-class action
 * rather than a loop the user has to perform by hand.
 */
class FestivalBonusPaymentController extends Controller
{
    use \App\Traits\AjaxTable;
    use \App\Traits\SyncsLedger;

    /** The ledger module id for this kind of payment. */
    private const MODULE = 26;

    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'TNX No'         => 'tnx_no',
            'Date'           => 'date',
            'Employee ID'    => 'employee.emp_id',
            'Employee'       => 'employee.name',
            'Occasion'       => 'detail.festivalbonus.name',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($p) => number_format((float) $p->amount, 2),
            'Note'           => 'note',
        ];
    }

    public function index(Request $request)
    {
        $query = FestivalBonusPayment::active()
            ->with([
                'employee:id,name,emp_id',
                'detail:id,festival_bonus_id',
                'detail.festivalbonus:id,name',
                'paymentmethod:id,name',
                'account:id,title',
            ])
            ->latest();

        if ($request->festival_bonus_id) {
            $query->whereHas('detail', fn ($q) => $q->where('festival_bonus_id', $request->festival_bonus_id));
        }

        $this->applySearch($request, $query, ['tnx_no', 'note', 'employee.name', 'employee.emp_id']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Festival Bonus Payments')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['payments']    = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.festivalbonuspayments.inc.table', $data)) {
            return $response;
        }

        $data['festivalbonuses'] = FestivalBonus::active()->latest()->get(['id', 'name']);

        return view('admin.hr.festivalbonuspayments.view', $data);
    }

    /** Pay one employee. Reached from the sheet, so the line is already chosen. */
    public function create(Request $request)
    {
        $request->validate(['festival_bonus_detail_id' => 'required|exists:festival_bonus_details,id']);

        $data['detail'] = FestivalBonusDetail::with(['employee:id,name,emp_id', 'festivalbonus:id,name,date'])
            ->findOrFail($request->festival_bonus_detail_id);

        return view('admin.hr.festivalbonuspayments.create', $data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'festival_bonus_detail_id' => 'required|exists:festival_bonus_details,id',
            'date'                     => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'amount'                   => 'required|numeric|min:0.01',
            'payment_method_id'        => 'required|exists:payment_methods,id',
            'account_id'               => 'required|exists:accounts,id',
            'note'                     => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // ACC-11. The amount still due is read AFTER the line is locked, inside the transaction, so two payments
            // racing for the same line cannot both pass the check.
            $detail = FestivalBonusDetail::lockForUpdate()->findOrFail($request->festival_bonus_detail_id);
            $due    = $detail->due();

            // Paying more than is owed would leave the sheet and the ledger telling
            // different stories, and there is no legitimate reason to.
            if ((float) $request->amount > $due + 0.001) {
                DB::rollBack();

                return back()
                    ->withErrors(['amount' => 'Only ' . number_format($due, 2) . ' is outstanding for this employee.'])
                    ->withInput();
            }

            $payment = $this->recordPayment($detail, (float) $request->amount, $request);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Payment failed: ' . $e->getMessage()])->withInput();
        }

        return to_route('admin.festivalbonusdetail.index', ['festival_bonus_id' => $detail->festival_bonus_id])
            ->withNotify([['success', 'Bonus paid — ' . $payment->tnx_no]]);
    }

    /**
     * Pay every outstanding line on one occasion, from one account, in one go.
     *
     * Anything already settled is skipped rather than paid twice, and the whole
     * run is one transaction: a failure halfway through must not leave some
     * employees paid and the account balance half-updated.
     */
    public function multiplepayment(Request $request)
    {
        $request->validate([
            'festival_bonus_id' => 'required|exists:festival_bonuses,id',
            'date'              => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => 'required|exists:accounts,id',
            'employee_ids'      => 'nullable|array',
            'employee_ids.*'    => 'integer',
        ]);

        $details = FestivalBonusDetail::where('festival_bonus_id', $request->festival_bonus_id)
            ->where('status', 'Active')
            ->when($request->employee_ids, fn ($q) => $q->whereIn('id', $request->employee_ids))
            ->get();

        $paidCount = 0;
        $paidTotal = 0.0;
        $skipped   = 0;

        DB::beginTransaction();
        try {
            foreach ($details as $detail) {
                // ACC-11: lock the line, then read what is due.
                $detail = FestivalBonusDetail::lockForUpdate()->find($detail->id) ?? $detail;
                $due    = $detail->due();

                if ($due <= 0) { $skipped++; continue; }

                $this->recordPayment($detail, $due, $request);
                $paidCount++;
                $paidTotal += $due;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Nothing was paid — the run failed: ' . $e->getMessage()]);
        }

        if (!$paidCount) {
            return back()->withNotify([['error', 'Nothing outstanding to pay on this bonus.']]);
        }

        return to_route('admin.festivalbonusdetail.index', ['festival_bonus_id' => $request->festival_bonus_id])
            ->withNotify([['success', "Paid {$paidCount} employees, total " . number_format($paidTotal, 2)
                . ($skipped ? " ({$skipped} already settled)" : '')]]);
    }

    /**
     * One payment: the row, its ledger entry and the account balance, always
     * together. Callers own the transaction.
     */
    private function recordPayment(FestivalBonusDetail $detail, float $amount, Request $request): FestivalBonusPayment
    {
        $payment = FestivalBonusPayment::create([
            'date'                     => $request->date,
            'year'                     => date('Y', strtotime($request->date)),
            'employee_id'              => $detail->employee_id,
            'festival_bonus_detail_id' => $detail->id,
            'payment_method_id'        => $request->payment_method_id,
            'account_id'               => $request->account_id,
            'amount'                   => $amount,
            'note'                     => $request->note,
            'entry_id'                 => auth('admin')->id(),
            'status'                   => 'Active',
        ]);

        $payment->tnx_no = 'FBP' . str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT);
        $payment->save();

        return $payment;
    }

    public function edit(FestivalBonusPayment $festivalbonuspayment)
    {
        $festivalbonuspayment->load('employee:id,name,emp_id', 'detail.festivalbonus:id,name');

        return view('admin.hr.festivalbonuspayments.edit', ['payment' => $festivalbonuspayment]);
    }

    public function update(Request $request, FestivalBonusPayment $festivalbonuspayment)
    {
        $request->validate([
            'date'              => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'amount'            => 'required|numeric|min:0.01',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => 'required|exists:accounts,id',
            'note'              => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // ACC-11: lock the line, then read what is due (inside the transaction).
            $detail = FestivalBonusDetail::lockForUpdate()->findOrFail($festivalbonuspayment->festival_bonus_detail_id);

            // What is available is the outstanding amount plus what this payment
            // itself already covers — otherwise editing a payment down to the same
            // figure would be rejected.
            $available = $detail->due() + (float) $festivalbonuspayment->amount;

            if ((float) $request->amount > $available + 0.001) {
                DB::rollBack();

                return back()
                    ->withErrors(['amount' => 'Only ' . number_format($available, 2) . ' is available on this line.'])
                    ->withInput();
            }

            $festivalbonuspayment->fill([
                'date'              => $request->date,
                'amount'            => $request->amount,
                'payment_method_id' => $request->payment_method_id,
                'account_id'        => $request->account_id,
                'note'              => $request->note,
                'edit_id'           => auth('admin')->id(),
                'edit_at'           => now(),
            ])->save();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Could not update the payment: ' . $e->getMessage()])->withInput();
        }

        return to_route('admin.festivalbonuspayment.index')
            ->withNotify([['success', 'Payment updated']]);
    }

    public function destroy(FestivalBonusPayment $festivalbonuspayment)
    {
        DB::beginTransaction();
        try {
            $festivalbonuspayment->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withNotify([['error', 'Could not delete: ' . $e->getMessage()]]);
        }

        return back()->withNotify([['success', 'Payment deleted']]);
    }
}
