<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\PartyAddressRequest;
use App\Models\Crm\PartyAddress;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Party Addresses — made by `php artisan erp:make-crud party_addresses --module=Crm`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PartyAddressController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Party' => 'user.code',
            'Type' => 'type',
            'Address' => 'address',
            'Country' => 'country.name',
            'Port' => 'port.code',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = PartyAddress::query()
            ->with(['entryuser:id,name', 'user', 'country', 'port'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Party Address List')) {
            return $file;
        }

        $data['partyaddresses'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.partyaddresses.inc.table', $data)) {
            return $response;
        }

        $data['total'] = PartyAddress::count();

        return view('admin.crm.partyaddresses.view', $data);
    }

    public function create()
    {
        return view('admin.crm.partyaddresses.create', $this->lookups());
    }

    public function store(PartyAddressRequest $request)
    {
        PartyAddress::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Party Address successfully added'];

        return $this->backTo('admin.partyaddress.index')->withNotify($notify);
    }

    public function show(PartyAddress $partyaddress)
    {
        $related = [];

        return view('admin.crm.partyaddresses.show', compact('partyaddress', 'related'));
    }

    public function edit(PartyAddress $partyaddress)
    {
        return view('admin.crm.partyaddresses.edit', array_merge(compact('partyaddress'), $this->lookups($partyaddress)));
    }

    public function update(PartyAddressRequest $request, PartyAddress $partyaddress)
    {
        $partyaddress->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Party Address successfully updated'];

        return $this->backTo('admin.partyaddress.index')->withNotify($notify);
    }

    public function destroy(PartyAddress $partyaddress)
    {
        try {
            $partyaddress->update(['deleted_id' => auth('admin')->id()]);
            $partyaddress->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Party Address is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Party Address deleted successfully'];

        return $this->backTo('admin.partyaddress.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?PartyAddress $item = null): array
    {
        return [
            'userOptions' => DB::table('users')
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->user_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'countryOptions' => DB::table('countries')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->country_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
            'portOptions' => DB::table('ports')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->port_id))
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
