<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\SeasonRequest;
use App\Models\Setting\Season;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Seasons — made by `php artisan erp:make-crud seasons --module=Setting`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class SeasonController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Name' => 'name',
            'Year' => 'year',
            'Starts On' => 'starts_on',
            'Ends On' => 'ends_on',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Season::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Season List')) {
            return $file;
        }

        $data['seasons'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.setting.seasons.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Season::count();

        return view('admin.setting.seasons.view', $data);
    }

    public function create()
    {
        return view('admin.setting.seasons.create', $this->lookups());
    }

    public function store(SeasonRequest $request)
    {
        Season::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Season successfully added'];

        return to_route('admin.season.index')->withNotify($notify);
    }

    public function show(Season $season)
    {
        return view('admin.setting.seasons.show', compact('season'));
    }

    public function edit(Season $season)
    {
        return view('admin.setting.seasons.edit', array_merge(compact('season'), $this->lookups($season)));
    }

    public function update(SeasonRequest $request, Season $season)
    {
        $season->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Season successfully updated'];

        return to_route('admin.season.index')->withNotify($notify);
    }

    public function destroy(Season $season)
    {
        try {
            $season->update(['deleted_id' => auth('admin')->id()]);
            $season->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Season is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Season deleted successfully'];

        return to_route('admin.season.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Season $item = null): array
    {
        return [

        ];
    }
}
