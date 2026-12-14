<?php

namespace App\Http\Controllers\Admin\Setting;

use Illuminate\Http\Request;
use App\Models\Setting\Country;
use App\Http\Controllers\Controller;


class CountryController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /**
     * Lookup table: ajax, search and pagination only.
     *
     * No PDF/Excel and no date range — this table has neither a business date
     * column nor the row count to make either worth the routes and permissions.
     * Say the word and both are four lines away.
     */
    /** Header text => column for click-to-sort (App\Lib\ListSort); this list has no export map to derive them from. */
    protected function sortableColumns(): array
    {
        return [
            'Name' => 'name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Country::query()
            ->latest();

        $this->applySearch($request, $query, ['name']);

        $data['countries'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.countries.inc.table', $data)) {
            return $response;
        }

        return view('admin.countries.view', $data);
    }


    public function create()
    {
        return view('admin.countries.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('countries', 'name')->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        Country::create(array_merge($this->safeInput($request), [
            'entry_id'  => auth('admin')->user()->id,
            'status'    => 'Active'
        ]));

        $notify[] = ['success', 'Country successfully Added'];
        return to_route('admin.country.index')->withNotify($notify);
    }

    public function show(Country $country)
    {
         return view('admin.countries.show',compact('country'));
    }

    public function edit(Country $country)
    {
        return view('admin.countries.edit',compact('country'));
    }

    public function update(Request $request, Country $country)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('countries', 'name')->ignore($country->id)->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        $country->update(array_merge($this->safeInput($request), [
            'edit_id'  => auth('admin')->user()->id,
            'edit_at'  => now(),
        ]));

        $notify[] = ['success', 'Country successfully Updated'];
        return to_route('admin.country.index')->withNotify($notify);
    }

    public function destroy(Country $country)
    {
        $country->delete();
        $notify[] = ['success', "Country deleted successfully"];
        return back()->withNotify($notify);
    }
}
