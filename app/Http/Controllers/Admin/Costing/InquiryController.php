<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Costing\InquiryRequest;
use App\Models\Costing\Inquiry;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Inquiries — made by `php artisan erp:make-crud inquiries --module=Costing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class InquiryController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Buyer' => 'buyer.code',
            'Received On' => 'received_on',
            'Due On' => 'due_on',
            'Season' => 'season.code',
            'Merchandiser' => 'merchandiser.emp_id',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Inquiry::query()
            ->with(['entryuser:id,name', 'buyer', 'season', 'merchandiser'])
            ->latest();

        $this->applySearch($request, $query, ['code']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Inquiry List')) {
            return $file;
        }

        $data['inquiries'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.costing.inquiries.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Inquiry::count();

        return view('admin.costing.inquiries.view', $data);
    }

    public function create()
    {
        return view('admin.costing.inquiries.create', $this->lookups());
    }

    public function store(InquiryRequest $request)
    {
        Inquiry::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Inquiry successfully added'];

        return $this->backTo('admin.inquiry.index')->withNotify($notify);
    }

    public function show(Inquiry $inquiry)
    {
        $related = [
            'inquiry_items' => \App\Models\Costing\InquiryItem::query()->where('inquiry_id', $inquiry->id)->latest('id')->get(),
        ];

        return view('admin.costing.inquiries.show', compact('inquiry', 'related'));
    }

    public function edit(Inquiry $inquiry)
    {
        return view('admin.costing.inquiries.edit', array_merge(compact('inquiry'), $this->lookups($inquiry)));
    }

    public function update(InquiryRequest $request, Inquiry $inquiry)
    {
        $inquiry->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Inquiry successfully updated'];

        return $this->backTo('admin.inquiry.index')->withNotify($notify);
    }

    public function destroy(Inquiry $inquiry)
    {
        try {
            $inquiry->update(['deleted_id' => auth('admin')->id()]);
            $inquiry->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Inquiry is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Inquiry deleted successfully'];

        return $this->backTo('admin.inquiry.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Inquiry $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'seasonOptions' => DB::table('seasons')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->season_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'merchandiserOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->merchandiser_id))
                ->orderBy('emp_id')->get(['id', 'emp_id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->emp_id, $r->name])->filter()->implode(' - ')]),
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
