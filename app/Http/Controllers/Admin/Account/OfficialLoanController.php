<?php

namespace App\Http\Controllers\Admin\Account;

use Carbon\Carbon;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use App\Lib\Funds;
use App\Rules\OpenFinancialYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Setting\Month;
use App\Models\Account\Account;
use App\Http\Controllers\Controller;
use App\Models\Account\OfficialLoan;
use App\Models\Account\TransactionHistory;
use App\Models\Account\OfficialLoanPayment;
use PDF;

class OfficialLoanController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'                 => null,
            'Date'               => fn ($l) => date('d-m-Y', strtotime($l->date)),
            'Title'              => 'title',
            'Month'              => 'month.name',
            'Year'               => 'year.name',
            'Payment Method'     => 'paymentmethod.name',
            'Account'            => 'account.title',
            'Amount'             => fn ($l) => number_format($l->amount, 2),
            'Interest'           => fn ($l) => number_format($l->interest, 2),
            'Total Amount'       => fn ($l) => number_format($l->total_amount, 2),
            'Monthly Settlement' => fn ($l) => number_format($l->monthly_settlement, 2),
            'Paid'               => fn ($l) => number_format(0 + $l->payments_sum_amount, 2),
            'Unpaid'             => fn ($l) => number_format($l->total_amount - (0 + $l->payments_sum_amount), 2),
        ];
    }

    public function index(Request $request)
    {
        // officeloanpayments was summed twice per row; aliased once here.
        $query = OfficialLoan::query()
            ->with(['month:id,name', 'year:id,name', 'paymentmethod:id,name', 'account:id,title'])
            ->withSum('officeloanpayments as payments_sum_amount', 'amount')
            ->latest();

        $this->applySearch($request, $query, ['title', 'note', 'paymentmethod.name', 'account.title']);
        // Replaces where('created_at','>=',Carbon::now()->isCurrentMonth()), which
        // compared against a boolean and so filtered nothing.
        $this->applyDateRange($request, $query, 'date');

        static::$pdfRecordsAs = 'officialloans';

        if ($file = $this->exportResponse(
            $request, clone $query, $this->exportColumns(), 'Official Loan List', [],
            'admin.accounts.officialloans.view_pdf'
        )) {
            return $file;
        }

        $data['totalAmount']   = (clone $query)->reorder()->sum('total_amount');
        $data['officialloans'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.officialloans.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.officialloans.view', $data);
    }


    public function create()
    {
        $data['months']         = Month::get();
        $data['years']          = Year::orderBy('name', 'DESC')->get();
        return view('admin.accounts.officialloans.create', $data);
    }

    public function store(Request $request)
    {
        $this->save(new OfficialLoan, $request);

        $notify[] = ['success', 'Official Loan successfully Added'];
        return to_route('admin.officialloan.index')->withNotify($notify);
    }

    public function show(OfficialLoan $officialloan)
    {
        $data['officialloanpayments'] = OfficialLoanPayment::latest()->where('official_loan_id', $officialloan->id)->get();
        return view('admin.accounts.officialloans.show', compact('officialloan'), $data);
    }

    public function edit(OfficialLoan $officialloan)
    {
        $data['months']         = Month::get();
        $data['years']          = Year::orderBy('name', 'DESC')->get();
        return view('admin.accounts.officialloans.edit', compact('officialloan'), $data);
    }

    public function update(Request $request, OfficialLoan $officialloan)
    {
        $this->save($officialloan, $request);

        $notify[] = ['success', 'Official Loan successfully Updated'];
        return to_route('admin.officialloan.index')->withNotify($notify);
    }

    /**
     * Deleting a loan takes its repayments with it, all or nothing: a refusal
     * part-way (a closed year, a reconciled row) rolls the whole thing back
     * instead of leaving the loan half unwound.
     */
    public function destroy(OfficialLoan $officialloan)
    {
        DB::transaction(function () use ($officialloan) {
            OfficialLoan::lockForUpdate()->find($officialloan->id);

            OfficialLoanPayment::where('official_loan_id', $officialloan->id)->get()->each->delete();

            $officialloan->delete();
        });

        $notify[] = ['success', "Official Loan deleted successfully"];
        return back()->withNotify($notify);
    }

    /** One path for add and edit, so the two cannot drift apart. */
    private function save(OfficialLoan $loan, Request $request): void
    {
        $request->validate([
            'title'              => 'required|string|max:200',
            'date'               => ['required', 'date', new OpenFinancialYear],
            'amount'             => 'required|numeric|gt:0',
            'interest'           => 'nullable|numeric|min:0',
            'total_amount'       => 'nullable|numeric|min:0',
            'monthly_settlement' => 'nullable|numeric|min:0',
            'start_month_id'     => 'nullable|exists:months,id',
            'year_id'            => 'nullable|exists:years,id',
            'note'               => 'nullable|string|max:1000',
        ] + Funds::rules($request), [], Funds::names());

        DB::transaction(function () use ($loan, $request) {
            Account::lockForUpdate()->find($request->account_id);

            $amount = round((float) $request->amount, 2);

            if ($loan->exists) {
                // Lock the loan, then see what has been repaid against it: the
                // principal cannot be cut below that.
                $loan  = OfficialLoan::lockForUpdate()->findOrFail($loan->id);
                $repaid = round((float) OfficialLoanPayment::where('official_loan_id', $loan->id)->sum('amount'), 2);

                if ($amount < $repaid) {
                    throw ValidationException::withMessages(['amount' => 'Already repaid ' . number_format($repaid, 2) . '. The loan cannot be less than that.']);
                }
            }

            $loan->fill($request->only([
                'title', 'date', 'interest', 'total_amount', 'monthly_settlement',
                'start_month_id', 'year_id', 'payment_method_id', 'account_id', 'note',
            ]) + ['amount' => $amount]);

            if ($loan->exists) {
                $loan->edit_id = auth('admin')->id();
                $loan->edit_at = now();
            } else {
                $loan->entry_id = auth('admin')->id();
                $loan->status   = 'Active';
            }

            $loan->save();
        });
    }
}
