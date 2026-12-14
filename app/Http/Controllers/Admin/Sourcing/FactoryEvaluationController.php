<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sourcing\FactoryEvaluationRequest;
use App\Models\Sourcing\FactoryEvaluation;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Factory Evaluations — made by `php artisan erp:make-crud factory_evaluations --module=Sourcing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class FactoryEvaluationController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Factory' => 'factory.code',
            'Evaluated On' => 'evaluated_on',
            'Evaluation Type' => 'type',
            'Score (out of 100)' => 'score',
            'Grade' => 'grade',
            'Capacity (pcs / month)' => 'capacity_pcs_month',
            'Sewing Lines' => 'lines',
            'Valid Until' => 'valid_until',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = FactoryEvaluation::query()
            ->with(['entryuser:id,name', 'factory'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Factory Evaluation List')) {
            return $file;
        }

        $data['factoryevaluations'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sourcing.factoryevaluations.inc.table', $data)) {
            return $response;
        }

        $data['total'] = FactoryEvaluation::count();

        return view('admin.sourcing.factoryevaluations.view', $data);
    }

    public function create()
    {
        return view('admin.sourcing.factoryevaluations.create', $this->lookups());
    }

    public function store(FactoryEvaluationRequest $request)
    {
        FactoryEvaluation::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Factory Evaluation successfully added'];

        return $this->backTo('admin.factoryevaluation.index')->withNotify($notify);
    }

    public function show(FactoryEvaluation $factoryevaluation)
    {
        $related = [];

        return view('admin.sourcing.factoryevaluations.show', compact('factoryevaluation', 'related'));
    }

    public function edit(FactoryEvaluation $factoryevaluation)
    {
        return view('admin.sourcing.factoryevaluations.edit', array_merge(compact('factoryevaluation'), $this->lookups($factoryevaluation)));
    }

    public function update(FactoryEvaluationRequest $request, FactoryEvaluation $factoryevaluation)
    {
        $factoryevaluation->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Factory Evaluation successfully updated'];

        return $this->backTo('admin.factoryevaluation.index')->withNotify($notify);
    }

    public function destroy(FactoryEvaluation $factoryevaluation)
    {
        try {
            $factoryevaluation->update(['deleted_id' => auth('admin')->id()]);
            $factoryevaluation->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Factory Evaluation is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Factory Evaluation deleted successfully'];

        return $this->backTo('admin.factoryevaluation.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?FactoryEvaluation $item = null): array
    {
        return [
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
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
