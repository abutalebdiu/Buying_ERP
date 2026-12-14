<?php

namespace App\Http\Controllers\Admin\Expense;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Expense\ExpenseCategory;


class ExpenseCategoryController extends Controller
{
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
        $query = ExpenseCategory::query()
            ->latest();

        $this->applySearch($request, $query, ['name']);

        $data['expensecategories'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.expenses.expensecategories.inc.table', $data)) {
            return $response;
        }

        return view('admin.expenses.expensecategories.view', $data);
    }


    public function create()
    {
        return view('admin.expenses.expensecategories.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('expense_categories', 'name')->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        // Only the name. ExpenseCategory has $guarded = [], so $request->all()
        // let any posted field through — status, entry_id, even deleted_at.
        ExpenseCategory::create([
            'name'     => $request->name,
            'entry_id' => auth('admin')->user()->id,
            'status'   => 'Active',
        ]);

        $notify[] = ['success', 'Expense Category successfully Added'];
        return to_route('admin.expensecategory.index')->withNotify($notify);
    }

    public function edit(ExpenseCategory $expensecategory)
    {
        return view('admin.expenses.expensecategories.edit', compact('expensecategory'));
    }

    public function update(Request $request, ExpenseCategory $expensecategory)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('expense_categories', 'name')->ignore($expensecategory->id)->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        $expensecategory->update([
            'name'    => $request->name,
            'edit_id' => auth('admin')->user()->id,
            'edit_at' => now(),
        ]);

        $notify[] = ['success', 'Expense Category successfully Updated'];
        return to_route('admin.expensecategory.index')->withNotify($notify);
    }

    public function destroy(ExpenseCategory $expensecategory)
    {
        $expensecategory->delete();
        $notify[] = ['success', "Expense Category successfully Deleted"];
        return back()->withNotify($notify);
    }


    /*
     * show() is gone: it rendered admin.expenses.expensecategories.show, a view
     * that was never written, so registering the route would have made it a 500.
     * The resource is declared ->except(['show']) and a category is nothing but
     * a name — the edit screen already shows everything there is.
     */
}
