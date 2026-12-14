<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Costing\InquiryItemRequest;
use App\Models\Costing\InquiryItem;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Inquiry Items — made by `php artisan erp:make-crud inquiry_items --module=Costing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class InquiryItemController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Inquiry' => 'inquiry.code',
            'Style' => 'style.style_no',
            'Qty' => 'qty',
            'UOM' => 'uom.code',
            'Target Price' => 'target_price',
        ];
    }

    public function index(Request $request)
    {
        $query = InquiryItem::query()
            ->with(['inquiry', 'style', 'uom'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Inquiry Item List')) {
            return $file;
        }

        $data['inquiryitems'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.costing.inquiryitems.inc.table', $data)) {
            return $response;
        }

        $data['total'] = InquiryItem::count();

        return view('admin.costing.inquiryitems.view', $data);
    }

    public function create()
    {
        return view('admin.costing.inquiryitems.create', $this->lookups());
    }

    public function store(InquiryItemRequest $request)
    {
        InquiryItem::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Inquiry Item successfully added'];

        return $this->backTo('admin.inquiryitem.index')->withNotify($notify);
    }

    public function show(InquiryItem $inquiryitem)
    {
        $related = [];

        return view('admin.costing.inquiryitems.show', compact('inquiryitem', 'related'));
    }

    public function edit(InquiryItem $inquiryitem)
    {
        return view('admin.costing.inquiryitems.edit', array_merge(compact('inquiryitem'), $this->lookups($inquiryitem)));
    }

    public function update(InquiryItemRequest $request, InquiryItem $inquiryitem)
    {
        $inquiryitem->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Inquiry Item successfully updated'];

        return $this->backTo('admin.inquiryitem.index')->withNotify($notify);
    }

    public function destroy(InquiryItem $inquiryitem)
    {
        try {
            $inquiryitem->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Inquiry Item is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Inquiry Item deleted successfully'];

        return $this->backTo('admin.inquiryitem.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?InquiryItem $item = null): array
    {
        return [
            'inquiryOptions' => DB::table('inquiries')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->inquiry_id))
                ->orderBy('code')->get(['id', 'code'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->code]),
            'styleOptions' => DB::table('styles')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->style_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(style_no, ifnull(concat(\' - \', (select code from users where users.id = styles.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'uomOptions' => DB::table('uoms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->uom_id))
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
