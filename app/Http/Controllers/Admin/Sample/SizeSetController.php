<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\SizeSetRequest;
use App\Models\Sample\SizeSet;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Size Sets — made by `php artisan erp:make-crud size_sets --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class SizeSetController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Name' => 'name',
            'Buyer' => 'buyer.code',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = SizeSet::query()
            ->with(['entryuser:id,name', 'buyer'])
            ->latest();

        $this->applySearch($request, $query, ['name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Size Set List')) {
            return $file;
        }

        $data['sizesets'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.sizesets.inc.table', $data)) {
            return $response;
        }

        $data['total'] = SizeSet::count();

        return view('admin.sample.sizesets.view', $data);
    }

    public function create()
    {
        return view('admin.sample.sizesets.create', $this->lookups());
    }

    public function store(SizeSetRequest $request)
    {
        SizeSet::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Size Set successfully added'];

        return $this->backTo('admin.sizeset.index')->withNotify($notify);
    }

    public function show(SizeSet $sizeset)
    {
        $related = [
            'size_set_items' => \App\Models\Sample\SizeSetItem::query()->where('size_set_id', $sizeset->id)->latest('id')->get(),
        ];

        return view('admin.sample.sizesets.show', compact('sizeset', 'related'));
    }

    public function edit(SizeSet $sizeset)
    {
        return view('admin.sample.sizesets.edit', array_merge(compact('sizeset'), $this->lookups($sizeset)));
    }

    public function update(SizeSetRequest $request, SizeSet $sizeset)
    {
        $sizeset->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Size Set successfully updated'];

        return $this->backTo('admin.sizeset.index')->withNotify($notify);
    }

    public function destroy(SizeSet $sizeset)
    {
        try {
            $sizeset->update(['deleted_id' => auth('admin')->id()]);
            $sizeset->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Size Set is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Size Set deleted successfully'];

        return $this->backTo('admin.sizeset.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?SizeSet $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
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
