<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\ExportDeclarationRequest;
use App\Models\Commercial\ExportDeclaration;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bills of Export — made by `php artisan erp:make-crud export_declarations --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ExportDeclarationController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Bill of Export No.' => 'number',
            'Declared On' => 'declared_on',
            'Customs Station' => 'customs_station',
            'C&F Agent' => 'cnfAgent.code',
            'Assessed Value' => 'assessed_value',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ExportDeclaration::query()
            ->with(['entryuser:id,name', 'shipment', 'cnfAgent'])
            ->latest();

        $this->applySearch($request, $query, ['number']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Bill of Export List')) {
            return $file;
        }

        $data['exportdeclarations'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.exportdeclarations.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ExportDeclaration::count();

        return view('admin.commercial.exportdeclarations.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.exportdeclarations.create', $this->lookups());
    }

    public function store(ExportDeclarationRequest $request)
    {
        ExportDeclaration::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Bill of Export successfully added'];

        return $this->backTo('admin.exportdeclaration.index')->withNotify($notify);
    }

    public function show(ExportDeclaration $exportdeclaration)
    {
        $related = [];

        return view('admin.commercial.exportdeclarations.show', compact('exportdeclaration', 'related'));
    }

    public function edit(ExportDeclaration $exportdeclaration)
    {
        return view('admin.commercial.exportdeclarations.edit', array_merge(compact('exportdeclaration'), $this->lookups($exportdeclaration)));
    }

    public function update(ExportDeclarationRequest $request, ExportDeclaration $exportdeclaration)
    {
        $exportdeclaration->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Bill of Export successfully updated'];

        return $this->backTo('admin.exportdeclaration.index')->withNotify($notify);
    }

    public function destroy(ExportDeclaration $exportdeclaration)
    {
        try {
            $exportdeclaration->update(['deleted_id' => auth('admin')->id()]);
            $exportdeclaration->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Bill of Export is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Bill of Export deleted successfully'];

        return $this->backTo('admin.exportdeclaration.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ExportDeclaration $item = null): array
    {
        return [
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'cnfAgentOptions' => DB::table('users')
                ->whereIn('type', ['cnf'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->cnf_agent_id))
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
