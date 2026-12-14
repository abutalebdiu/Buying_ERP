<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\SampleRequest;
use App\Models\Sample\Sample;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Samples — made by `php artisan erp:make-crud samples --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class SampleController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Style' => 'style.style_no',
            'Sample Type' => 'sampleType.code',
            'Factory' => 'factory.code',
            'Qty' => 'qty',
            'Required On' => 'required_on',
            'Sent On' => 'sent_on',
            'Courier' => 'courier',
            'Awb No' => 'awb_no',
            'Merchandiser' => 'merchandiser.emp_id',
            'Result' => 'result',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Sample::query()
            ->with(['entryuser:id,name', 'style', 'sampleType', 'factory', 'merchandiser'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'courier', 'awb_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Sample List')) {
            return $file;
        }

        $data['samples'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.samples.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Sample::count();

        return view('admin.sample.samples.view', $data);
    }

    public function create()
    {
        return view('admin.sample.samples.create', $this->lookups());
    }

    public function store(SampleRequest $request)
    {
        Sample::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Sample successfully added'];

        return $this->backTo('admin.sample.index')->withNotify($notify);
    }

    public function show(Sample $sample)
    {
        $related = [
            'sample_comments' => \App\Models\Sample\SampleComment::query()->where('sample_id', $sample->id)->latest('id')->get(),
        ];

        return view('admin.sample.samples.show', compact('sample', 'related'));
    }

    public function edit(Sample $sample)
    {
        return view('admin.sample.samples.edit', array_merge(compact('sample'), $this->lookups($sample)));
    }

    public function update(SampleRequest $request, Sample $sample)
    {
        $sample->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Sample successfully updated'];

        return $this->backTo('admin.sample.index')->withNotify($notify);
    }

    public function destroy(Sample $sample)
    {
        try {
            $sample->update(['deleted_id' => auth('admin')->id()]);
            $sample->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Sample is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Sample deleted successfully'];

        return $this->backTo('admin.sample.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Sample $item = null): array
    {
        return [
            'styleOptions' => DB::table('styles')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->style_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(style_no, ifnull(concat(\' - \', (select code from users where users.id = styles.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'sampleTypeOptions' => DB::table('sample_types')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->sample_type_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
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
