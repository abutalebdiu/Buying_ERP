<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Costing\CostSheetRequest;
use App\Models\Costing\CostSheet;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cost Sheets — made by `php artisan erp:make-crud cost_sheets --module=Costing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CostSheetController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Style' => 'style.style_no',
            'Buyer' => 'buyer.code',
            'Business Model' => 'business_model',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
            'Order Qty' => 'qty',
            'Factory Price' => 'factory_price',
            'Commission Basis' => 'commission_basis',
            'Commission Rate' => 'commission_rate',
            'Buyer Target Price' => 'target_price',
            'Final FOB Price' => 'final_price',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = CostSheet::query()
            ->with(['entryuser:id,name', 'style', 'buyer', 'currency'])
            ->latest();

        $this->applySearch($request, $query, ['code']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Cost Sheet List')) {
            return $file;
        }

        $data['costsheets'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.costing.costsheets.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CostSheet::count();

        return view('admin.costing.costsheets.view', $data);
    }

    public function create()
    {
        return view('admin.costing.costsheets.create', $this->lookups());
    }

    public function store(CostSheetRequest $request)
    {
        CostSheet::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active', 'base_amount' => round((float) $request->input('final_price', 0) * (float) $request->input('qty', 1) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Cost Sheet successfully added'];

        return $this->backTo('admin.costsheet.index')->withNotify($notify);
    }

    public function show(CostSheet $costsheet)
    {
        $related = [
            'cost_sheet_items' => \App\Models\Costing\CostSheetItem::query()->where('cost_sheet_id', $costsheet->id)->latest('id')->get(),
        ];

        return view('admin.costing.costsheets.show', compact('costsheet', 'related'));
    }

    public function edit(CostSheet $costsheet)
    {
        return view('admin.costing.costsheets.edit', array_merge(compact('costsheet'), $this->lookups($costsheet)));
    }

    public function update(CostSheetRequest $request, CostSheet $costsheet)
    {
        $costsheet->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id(), 'base_amount' => round((float) $request->input('final_price', 0) * (float) $request->input('qty', 1) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Cost Sheet successfully updated'];

        return $this->backTo('admin.costsheet.index')->withNotify($notify);
    }

    /**
     * Copy: a new cost sheet with the same build-up and lines, as revision 0, then its edit form opens so the
     * style, quantity or prices can be changed. Revisions and the history of the old sheet stay with the old sheet.
     */
    public function copy(CostSheet $costsheet)
    {
        $code = $this->freeCode($costsheet->code);
        $copy = DB::transaction(function () use ($costsheet, $code) {
            $copy = $costsheet->replicate(['entry_id', 'edit_id', 'deleted_id', 'created_at', 'updated_at', 'deleted_at']);
            $copy->fill(['code' => $code, 'revision' => 0, 'status' => 'Active', 'entry_id' => auth('admin')->id()])->save();
            foreach (\App\Models\Costing\CostSheetItem::where('cost_sheet_id', $costsheet->id)->orderBy('id')->get() as $item) {
                $line = $item->replicate(['created_at', 'updated_at']);
                $line->cost_sheet_id = $copy->id;
                $line->save();
            }
            \App\Lib\Audit::record('copied', $copy, null, ['copied_from' => $costsheet->code]);

            return $copy;
        });

        return to_route('admin.costsheet.edit', $copy->id)
            ->withNotify([['success', __('Copied as :c with its cost lines. Change the style, quantity or prices and save.', ['c' => $code])]]);
    }

    /** "CS-27-001" becomes "CS-27-001-C1", or -C2 when that is taken; kept within the 30 characters of the column. */
    private function freeCode(string $code): string
    {
        $base = preg_replace('/-C\d+$/', '', $code);
        for ($n = 1; ; $n++) {
            $try = mb_substr($base, 0, 30 - strlen('-C' . $n)) . '-C' . $n;
            if (! CostSheet::withTrashed()->where('code', $try)->exists()) {
                return $try;
            }
        }
    }

    public function destroy(CostSheet $costsheet)
    {
        try {
            $costsheet->update(['deleted_id' => auth('admin')->id()]);
            $costsheet->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Cost Sheet is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Cost Sheet deleted successfully'];

        return $this->backTo('admin.costsheet.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CostSheet $item = null): array
    {
        return [
            'styleOptions' => DB::table('styles')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->style_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(style_no, ifnull(concat(\' - \', (select code from users where users.id = styles.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
        ];
    }

    /** After saving, go back to the page the form was opened from, if it is a page of this admin panel. */
    protected function backTo(string $route)
    {
        $to = (string) request('return_to');

        if (str_starts_with($to, '/admin/') && ! str_contains($to, '//')) {
            return redirect($to);
        }

        return to_route($route);
    }
}
