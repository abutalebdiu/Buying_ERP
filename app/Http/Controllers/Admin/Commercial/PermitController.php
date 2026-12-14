<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\PermitRequest;
use App\Models\Commercial\Permit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Permits — made by `php artisan erp:make-crud permits --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PermitController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Permit' => 'permit_type',
            'Permit No.' => 'number',
            'For' => 'related_type',
            'Record' => 'related_id',
            'Issued On' => 'issued_on',
            'Expires On' => 'expires_on',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Permit::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['number']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Permit List')) {
            return $file;
        }

        $data['permits'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.permits.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Permit::count();

        return view('admin.commercial.permits.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.permits.create', $this->lookups());
    }

    public function store(PermitRequest $request)
    {
        Permit::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Permit successfully added'];

        return $this->backTo('admin.permit.index')->withNotify($notify);
    }

    public function show(Permit $permit)
    {
        $related = [];

        return view('admin.commercial.permits.show', compact('permit', 'related'));
    }

    public function edit(Permit $permit)
    {
        return view('admin.commercial.permits.edit', array_merge(compact('permit'), $this->lookups($permit)));
    }

    public function update(PermitRequest $request, Permit $permit)
    {
        $permit->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Permit successfully updated'];

        return $this->backTo('admin.permit.index')->withNotify($notify);
    }

    public function destroy(Permit $permit)
    {
        try {
            $permit->update(['deleted_id' => auth('admin')->id()]);
            $permit->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Permit is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Permit deleted successfully'];

        return $this->backTo('admin.permit.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Permit $item = null): array
    {
        return [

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
