<?php

namespace App\Http\Controllers\Admin\Order;

use App\Exports\ListExport;
use App\Http\Controllers\Admin\Report\PartyLedgerController;
use App\Http\Controllers\Controller;
use App\Lib\CustomerLedger;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/** The customer statement that can be sent to the customer: screen, PDF and Excel. */
class CustomerLedgerController extends Controller
{
    public function show(Request $request, $id)
    {
        // The ledger sent to the customer is the default; the wide breakdown is ?view=detail.
        if ($request->query('view') !== 'detail') {
            return app(PartyLedgerController::class)->render($request, 'customer', $id);
        }

        $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
        ]);

        $customer = User::where('type', 'customer')->findOrFail($id);
        $ledger   = CustomerLedger::build($customer, $request->start_date ?: null, $request->end_date ?: null);
        $file     = 'statement-' . $customer->id;

        if ($request->has('pdf')) {
            return Pdf::loadView('admin.customers.ledger_pdf', compact('customer', 'ledger'))
                ->setPaper('a4', 'landscape')
                ->download($file . '.pdf');
        }

        if ($request->has('excel')) {
            return Excel::download($this->sheet($ledger), $file . '.xlsx');
        }

        return view('admin.customers.ledger', compact('customer', 'ledger'));
    }

    private function sheet(array $ledger): ListExport
    {
        $money   = fn (string $key) => fn ($r) => number_format($r[$key], 2);
        $columns = ['Date' => 'date', 'Type' => 'type', 'Reference' => 'ref', 'Particulars' => 'details'];

        foreach (CustomerLedger::PARTS as $key => $heading) {
            $columns[$heading] = $money($key);
        }

        $columns += ['Debit' => $money('debit'), 'Credit' => $money('credit'), 'Balance' => $money('balance')];

        $opening = ['date' => $ledger['from'] ?? '', 'type' => '', 'ref' => '', 'details' => 'Opening balance', 'debit' => 0, 'credit' => 0, 'balance' => $ledger['opening']]
            + array_fill_keys(array_keys(CustomerLedger::PARTS), 0);

        $footer = ['Particulars' => 'Total / Closing balance', 'Balance' => number_format($ledger['closing'], 2)];

        foreach (CustomerLedger::PARTS + ['debit' => 'Debit', 'credit' => 'Credit'] as $key => $heading) {
            $footer[$heading] = number_format($ledger['totals'][$key], 2);
        }

        return new ListExport(collect([$opening])->concat($ledger['lines']), $columns, $footer);
    }
}
