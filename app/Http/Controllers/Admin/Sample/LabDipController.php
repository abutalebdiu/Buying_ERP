<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\LabDipRequest;
use App\Models\Sample\LabDip;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Lab Dips — made by `php artisan erp:make-crud lab_dips --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class LabDipController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Style' => 'style.style_no',
            'Color' => 'color.code',
            'Factory' => 'factory.code',
            'Submit No' => 'submit_no',
            'Submitted On' => 'submitted_on',
            'Result' => 'result',
            'Result On' => 'result_on',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = LabDip::query()
            ->with(['entryuser:id,name', 'style', 'color', 'factory'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Lab Dip List')) {
            return $file;
        }

        $data['labdips'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.labdips.inc.table', $data)) {
            return $response;
        }

        $data['total'] = LabDip::count();

        return view('admin.sample.labdips.view', $data);
    }

    public function create()
    {
        return view('admin.sample.labdips.create', $this->lookups());
    }

    public function store(LabDipRequest $request)
    {
        LabDip::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Lab Dip successfully added'];

        return $this->backTo('admin.labdip.index')->withNotify($notify);
    }

    public function show(LabDip $labdip)
    {
        $related = [];

        return view('admin.sample.labdips.show', compact('labdip', 'related'));
    }

    public function edit(LabDip $labdip)
    {
        return view('admin.sample.labdips.edit', array_merge(compact('labdip'), $this->lookups($labdip)));
    }

    public function update(LabDipRequest $request, LabDip $labdip)
    {
        $labdip->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Lab Dip successfully updated'];

        return $this->backTo('admin.labdip.index')->withNotify($notify);
    }

    public function destroy(LabDip $labdip)
    {
        try {
            $labdip->update(['deleted_id' => auth('admin')->id()]);
            $labdip->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Lab Dip is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Lab Dip deleted successfully'];

        return $this->backTo('admin.labdip.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?LabDip $item = null): array
    {
        return [
            'styleOptions' => DB::table('styles')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->style_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(style_no, ifnull(concat(\' - \', (select code from users where users.id = styles.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'colorOptions' => DB::table('colors')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->color_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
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
