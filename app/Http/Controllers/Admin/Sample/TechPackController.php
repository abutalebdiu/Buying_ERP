<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\TechPackRequest;
use App\Models\Sample\TechPack;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Tech Packs — made by `php artisan erp:make-crud tech_packs --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class TechPackController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Style' => 'style.style_no',
            'Version' => 'version',
            'Received On' => 'received_on',
            'Note' => 'note',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = TechPack::query()
            ->with(['entryuser:id,name', 'style'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Tech Pack List')) {
            return $file;
        }

        $data['techpacks'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.techpacks.inc.table', $data)) {
            return $response;
        }

        $data['total'] = TechPack::count();

        return view('admin.sample.techpacks.view', $data);
    }

    public function create()
    {
        return view('admin.sample.techpacks.create', $this->lookups());
    }

    public function store(TechPackRequest $request)
    {
        TechPack::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Tech Pack successfully added'];

        return $this->backTo('admin.techpack.index')->withNotify($notify);
    }

    public function show(TechPack $techpack)
    {
        $related = [];

        return view('admin.sample.techpacks.show', compact('techpack', 'related'));
    }

    public function edit(TechPack $techpack)
    {
        return view('admin.sample.techpacks.edit', array_merge(compact('techpack'), $this->lookups($techpack)));
    }

    public function update(TechPackRequest $request, TechPack $techpack)
    {
        $techpack->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Tech Pack successfully updated'];

        return $this->backTo('admin.techpack.index')->withNotify($notify);
    }

    public function destroy(TechPack $techpack)
    {
        try {
            $techpack->update(['deleted_id' => auth('admin')->id()]);
            $techpack->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Tech Pack is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Tech Pack deleted successfully'];

        return $this->backTo('admin.techpack.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?TechPack $item = null): array
    {
        return [
            'styleOptions' => DB::table('styles')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->style_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(style_no, ifnull(concat(\' - \', (select code from users where users.id = styles.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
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
