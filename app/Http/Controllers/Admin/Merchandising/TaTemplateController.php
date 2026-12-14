<?php

namespace App\Http\Controllers\Admin\Merchandising;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Merchandising\TaTemplateRequest;
use App\Models\Merchandising\TaTemplate;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * T&A Templates — made by `php artisan erp:make-crud ta_templates --module=Merchandising`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class TaTemplateController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Name' => 'name',
            'Business Model' => 'business_model',
            'Lead Time (days)' => 'lead_days',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = TaTemplate::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'T&A Template List')) {
            return $file;
        }

        $data['tatemplates'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.merchandising.tatemplates.inc.table', $data)) {
            return $response;
        }

        $data['total'] = TaTemplate::count();

        return view('admin.merchandising.tatemplates.view', $data);
    }

    public function create()
    {
        return view('admin.merchandising.tatemplates.create', $this->lookups());
    }

    public function store(TaTemplateRequest $request)
    {
        TaTemplate::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'T&A Template successfully added'];

        return $this->backTo('admin.tatemplate.index')->withNotify($notify);
    }

    public function show(TaTemplate $tatemplate)
    {
        $related = [
            'ta_template_tasks' => \App\Models\Merchandising\TaTemplateTask::query()->where('ta_template_id', $tatemplate->id)->latest('id')->get(),
        ];

        return view('admin.merchandising.tatemplates.show', compact('tatemplate', 'related'));
    }

    public function edit(TaTemplate $tatemplate)
    {
        return view('admin.merchandising.tatemplates.edit', array_merge(compact('tatemplate'), $this->lookups($tatemplate)));
    }

    public function update(TaTemplateRequest $request, TaTemplate $tatemplate)
    {
        $tatemplate->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'T&A Template successfully updated'];

        return $this->backTo('admin.tatemplate.index')->withNotify($notify);
    }

    public function destroy(TaTemplate $tatemplate)
    {
        try {
            $tatemplate->update(['deleted_id' => auth('admin')->id()]);
            $tatemplate->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This T&A Template is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'T&A Template deleted successfully'];

        return $this->backTo('admin.tatemplate.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?TaTemplate $item = null): array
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
