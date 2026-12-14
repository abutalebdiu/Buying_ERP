<?php

namespace App\Http\Controllers\Admin\Account;

use App\Models\User;
use Illuminate\Http\Request;

use App\Models\Account\Account;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Account\SupplierAdvance;
use App\Models\Account\TransactionHistory;

class SupplierAdvanceController extends Controller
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
            'Supplier'       => 'supplier.name',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Amount'         => fn ($a) => number_format($a->amount, 2),
            'Note'           => 'note',
            'Entry User'     => 'entryuser.name',
        ];
    }

    public function index(Request $request)
    {
        $query = SupplierAdvance::query()
            ->with(['supplier:id,name', 'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['note', 'supplier.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Supplier Advance List')) {
            return $file;
        }

        $data['totalAmount']      = (clone $query)->reorder()->sum('amount');
        $data['supplieradvances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.supplieradvances.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.supplieradvances.view', $data);
    }

    public function create()
    {
        $data['suppliers'] =  User::where('type', 'supplier')->get(['id', 'name']);
        return view('admin.accounts.supplieradvances.create',$data);
    }

    public function store(Request $request)
    {
        $this->save(new SupplierAdvance(['entry_id' => auth('admin')->id()]), $request);

        return to_route('admin.supplieradvance.index')->withNotify([['success', 'Supplier Advance successfully Added']]);
    }

    public function show(SupplierAdvance $supplieradvance)
    {
         return view('admin.accounts.supplieradvances.show',compact('supplieradvance'));
    }

    public function edit(SupplierAdvance $supplieradvance)
    {
        $data['suppliers'] =  User::where('type', 'supplier')->get(['id', 'name']);
        return view('admin.accounts.supplieradvances.edit',compact('supplieradvance'),$data);
    }

    public function update(Request $request, SupplierAdvance $supplieradvance)
    {
        $supplieradvance->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $this->save($supplieradvance, $request);

        return to_route('admin.supplieradvance.index')->withNotify([['success', 'Supplier Advance successfully Updated']]);
    }

    public function destroy(SupplierAdvance $supplieradvance)
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($supplieradvance) {
            $supplier = (int) $supplieradvance->supplier_id;
            User::lockForUpdate()->find($supplier);

            $supplieradvance->delete();
            $this->assertNotOverdrawn($supplier);
        });

        return back()->withNotify([['success', 'Supplier Advance deleted successfully']]);
    }

    private function save(SupplierAdvance $advance, Request $request): void
    {
        $request->validate([
            'supplier_id' => ['required', \Illuminate\Validation\Rule::exists('users', 'id')->where('type', 'supplier')],
            'date'        => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'amount'      => 'required|numeric|gt:0|max:999999999',
            'note'        => 'nullable|string|max:1000',
        ] + \App\Lib\Funds::rules($request), [], \App\Lib\Funds::names() + ['supplier_id' => 'supplier']);

        \Illuminate\Support\Facades\DB::transaction(function () use ($advance, $request) {
            $supplier = User::lockForUpdate()->findOrFail($request->supplier_id);
            $previous = $advance->exists ? (int) $advance->supplier_id : (int) $supplier->id;

            $advance->fill($request->only(['payment_method_id', 'account_id', 'date', 'note']) + [
                'supplier_id' => $supplier->id,
                'amount'      => round((float) $request->amount, 2),
                'year'        => date('Y', strtotime($request->date)),
            ])->save();

            if (!$advance->tnx_no) {
                $advance->tnx_no = 'SAA000' . $advance->id;
                $advance->save();
            }

            // Money already set against purchases cannot be taken away again.
            $this->assertNotOverdrawn($previous);
        });
    }

    private function assertNotOverdrawn(int $supplierId): void
    {
        $balance = (float) User::find($supplierId)?->supplieradvancebalance($supplierId);

        if ($balance < -0.009) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'amount' => number_format(-$balance, 2) . ' of this advance is already used against purchases. Remove or reduce those payments first.',
            ]);
        }
    }
}
