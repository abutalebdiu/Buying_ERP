<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\StyleColorRequest;
use App\Models\Sample\StyleColor;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Style Colors — made by `php artisan erp:make-crud style_colors --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class StyleColorController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Style' => 'style.style_no',
            'Color' => 'color.code',
            'Buyer Color Code' => 'buyer_color_code',
        ];
    }

    public function index(Request $request)
    {
        $query = StyleColor::query()
            ->with(['style', 'color'])
            ->latest();

        $this->applySearch($request, $query, ['buyer_color_code']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Style Color List')) {
            return $file;
        }

        $data['stylecolors'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.stylecolors.inc.table', $data)) {
            return $response;
        }

        $data['total'] = StyleColor::count();

        return view('admin.sample.stylecolors.view', $data);
    }

    public function create()
    {
        return view('admin.sample.stylecolors.create', $this->lookups());
    }

    public function store(StyleColorRequest $request)
    {
        StyleColor::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Style Color successfully added'];

        return $this->backTo('admin.stylecolor.index')->withNotify($notify);
    }

    public function show(StyleColor $stylecolor)
    {
        $related = [];

        return view('admin.sample.stylecolors.show', compact('stylecolor', 'related'));
    }

    public function edit(StyleColor $stylecolor)
    {
        return view('admin.sample.stylecolors.edit', array_merge(compact('stylecolor'), $this->lookups($stylecolor)));
    }

    public function update(StyleColorRequest $request, StyleColor $stylecolor)
    {
        $stylecolor->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Style Color successfully updated'];

        return $this->backTo('admin.stylecolor.index')->withNotify($notify);
    }

    public function destroy(StyleColor $stylecolor)
    {
        try {
            $stylecolor->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Style Color is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Style Color deleted successfully'];

        return $this->backTo('admin.stylecolor.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?StyleColor $item = null): array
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
