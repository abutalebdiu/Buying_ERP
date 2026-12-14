<?php

namespace App\Http\Controllers\Admin\Order;

use App\Exports\ListExport;
use App\Http\Controllers\Controller;
use App\Lib\SupplierLedger;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * The detailed supplier statement: screen, PDF and Excel. Reached through the
 * supplier ledger with ?view=detail, so it shares that screen's permission.
 */
class SupplierLedgerController extends Controller
{
    public function show(Request $request, $id)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
        ]);

        $supplier = User::where('type', 'supplier')->findOrFail($id);
        $ledger   = SupplierLedger::build($supplier, $request->start_date ?: null, $request->end_date ?: null);
        $file     = 'supplier-statement-' . $supplier->id;

        if ($request->has('pdf')) {
            return Pdf::loadView('admin.users.ledger_pdf', compact('supplier', 'ledger'))
                ->setPaper('a4', 'landscape')
                ->download($file . '.pdf');
        }

        if ($request->has('excel')) {
            return Excel::download($this->sheet($ledger), $file . '.xlsx');
        }

        return view('admin.users.ledger', compact('supplier', 'ledger'));
    }

    private function sheet(array $ledger): ListExport
    {
        $money   = fn (string $key) => fn ($r) => number_format($r[$key], 2);
        $columns = ['Date' => 'date', 'Type' => 'type', 'Reference' => 'ref', 'Particulars' => 'details'];

        foreach (SupplierLedger::PARTS as $key => $heading) {
            $columns[$heading] = $money($key);
        }

        $columns += ['Debit' => $money('debit'), 'Credit' => $money('credit'), 'Balance' => $money('balance')];

        $opening = ['date' => $ledger['from'] ?? '', 'type' => '', 'ref' => '', 'details' => 'Opening balance', 'debit' => 0, 'credit' => 0, 'balance' => $ledger['opening']]
            + array_fill_keys(array_keys(SupplierLedger::PARTS), 0);

        $footer = ['Particulars' => 'Total / Closing balance', 'Balance' => number_format($ledger['closing'], 2)];

        foreach (SupplierLedger::PARTS + ['debit' => 'Debit', 'credit' => 'Credit'] as $key => $heading) {
            $footer[$heading] = number_format($ledger['totals'][$key], 2);
        }

        return new ListExport(collect([$opening])->concat($ledger['lines']), $columns, $footer);
    }
}
