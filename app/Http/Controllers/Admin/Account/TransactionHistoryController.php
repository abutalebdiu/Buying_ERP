<?php


namespace App\Http\Controllers\Admin\Account;

use Illuminate\Http\Request;
use App\Models\Account\ModuleType;
use App\Http\Controllers\Controller;
use App\Models\Account\TransactionHistory;


class TransactionHistoryController extends Controller
{
    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'                => null,
            'Date'              => fn ($t) => date('d-m-Y', strtotime($t->date)),
            'Transaction No'    => 'txt_no',
            'Module'            => 'moduletype.name',
            'Module Invoice No' => 'invoice_no',
            'Payment Method'    => 'paymentmethod.name',
            'Mother Account'    => 'account.title',
            'Pre Balance'       => fn ($t) => number_format($t->pre_balance, 2),
            'Amount'            => fn ($t) => number_format($t->amount, 2),
            'Advance Amount'    => fn ($t) => number_format($t->advance_amount, 2),
            'Main Amount'       => fn ($t) => number_format($t->main_amount, 2),
            'Post Balance'      => fn ($t) => number_format($t->per_balance, 2),
            'CDF Type'          => 'cdf_type',
            'Note'              => 'note',
        ];
    }

    /**
     * Header text => column, for the headers whose cell is a plain column the export map does not name
     * (money held in a closure there). Click-to-sort reads this beside exportColumns(); see App\Lib\ListSort.
     */
    protected function sortableColumns(): array
    {
        return [
            'Date' => 'date',
            'Transaction No' => 'txt_no',
            'Module' => 'moduletype.name',
            'Module Invoice No' => 'invoice_no',
            'Payment Method' => 'paymentmethod.name',
            'Mother Account' => 'account.title',
            'Pre Balance' => 'pre_balance',
            'Main Amount' => 'main_amount',
            'Post Balance' => 'per_balance',
            'Type' => 'cdf_type',
            'Note' => 'note',
            'Entry User' => 'entryuser.name',
            'Entry At' => 'created_at',
        ];
    }

    public function index(Request $request)
    {
        $query = TransactionHistory::query()
            // client and entryuser are read on every row of the table; loading them here is two queries, not two per row.
            ->with(['moduletype:id,name', 'paymentmethod:id,name', 'account:id,title', 'client:id,name,company_name', 'entryuser:id,name'])
            ->latest();

        // The screen sends a multi-select (module_id[]), so several related
        // modules can be read together, but a hand-written ?module_id=7 link
        // has to keep working — both shapes are accepted. Empty strings are
        // dropped, otherwise the blank option the form posts filters the
        // whole ledger away.
        $moduleIds = array_values(array_filter(
            (array) $request->input('module_id'),
            fn ($id) => $id !== '' && $id !== null
        ));

        if ($moduleIds) {
            $query->whereIn('module_id', $moduleIds);
        }

        if ($request->cdf_type) {
            $query->where('cdf_type', $request->cdf_type);
        }

        $this->applySearch($request, $query, ['txt_no', 'invoice_no', 'note', 'moduletype.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        $modules = ModuleType::orderBy('name')->get(['id', 'name']);

        if ($file = $this->exportResponse(
            $request,
            clone $query,
            $this->exportColumns(),
            'Transaction History',
            $this->moduleFilters($request, $modules, $moduleIds)
        )) {
            return $file;
        }

        $data['totalAmount']          = (clone $query)->reorder()->sum('amount');
        $data['transactionhistories'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.transactionhistories.inc.table', $data)) {
            return $response;
        }

        $data['modules'] = $modules;

        return view('admin.accounts.transactionhistories.view', $data);
    }

    /**
     * The module / type filters in plain language, merged into the export
     * header by AjaxTable::exportResponse() so a printed ledger says which
     * modules it was narrowed to rather than silently showing a subset.
     */
    protected function moduleFilters(Request $request, $modules, array $moduleIds): array
    {
        $filters = [];

        if ($moduleIds) {
            $filters['Module'] = $modules->whereIn('id', $moduleIds)->pluck('name')->implode(', ');
        }

        if ($type = $request->cdf_type) {
            $filters['Type'] = ucfirst($type);
        }

        return $filters;
    }


    /*
     * Transaction history is a DERIVED ledger: rows are written by the modules
     * that move money (deposits, payments, transfers) through SyncsLedger, never
     * typed in by hand. Its create/store/show/edit/update/destroy actions were
     * scaffold left-overs and every one of them was broken:
     *
     *   - create/show/edit rendered admin.TransactionHistory.* — views that do
     *     not exist, so each returned 500;
     *   - the only Blade files that looked like its forms
     *     (accounts/transactionhistories/create|edit) were a HOTEL form, posting
     *     to admin.hotel.store — a route that does not exist either;
     *   - store() and update() validated a `name` field that
     *     transaction_histories has no column for, so neither could ever succeed;
     *   - store() used redirect('admin.transactionhistory.index') — a string,
     *     not a route name, so it would 404 on a literal URL of that text.
     *
     * Nothing linked any of them. The route is now index-only.
     */
}
