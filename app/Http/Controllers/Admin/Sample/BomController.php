<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\BomRequest;
use App\Models\Sample\Bom;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * BOMs — made by `php artisan erp:make-crud boms --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BomController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Style' => 'style.style_no',
            'Version' => 'version',
            'Is Active' => 'is_active',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Bom::query()
            ->with(['entryuser:id,name', 'style'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'BOM List')) {
            return $file;
        }

        $data['boms'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.boms.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Bom::count();

        return view('admin.sample.boms.view', $data);
    }

    public function create()
    {
        return view('admin.sample.boms.create', $this->lookups());
    }

    public function store(BomRequest $request)
    {
        Bom::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'BOM successfully added'];

        return $this->backTo('admin.bom.index')->withNotify($notify);
    }

    public function show(Bom $bom)
    {
        $related = [
            'bom_items' => \App\Models\Sample\BomItem::query()->where('bom_id', $bom->id)->latest('id')->get(),
        ];

        return view('admin.sample.boms.show', compact('bom', 'related'));
    }

    public function edit(Bom $bom)
    {
        return view('admin.sample.boms.edit', array_merge(compact('bom'), $this->lookups($bom)));
    }

    public function update(BomRequest $request, Bom $bom)
    {
        $bom->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'BOM successfully updated'];

        return $this->backTo('admin.bom.index')->withNotify($notify);
    }

    public function destroy(Bom $bom)
    {
        try {
            $bom->update(['deleted_id' => auth('admin')->id()]);
            $bom->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This BOM is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'BOM deleted successfully'];

        return $this->backTo('admin.bom.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Bom $item = null): array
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
