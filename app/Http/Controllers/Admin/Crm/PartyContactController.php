<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\PartyContactRequest;
use App\Models\Crm\PartyContact;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Party Contacts — made by `php artisan erp:make-crud party_contacts --module=Crm`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PartyContactController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Party' => 'user.code',
            'Name' => 'name',
            'Designation' => 'designation',
            'Email' => 'email',
            'Phone' => 'phone',
            'Is Primary' => 'is_primary',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = PartyContact::query()
            ->with(['entryuser:id,name', 'user'])
            ->latest();

        $this->applySearch($request, $query, ['name', 'designation', 'email', 'phone']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Party Contact List')) {
            return $file;
        }

        $data['partycontacts'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.partycontacts.inc.table', $data)) {
            return $response;
        }

        $data['total'] = PartyContact::count();

        return view('admin.crm.partycontacts.view', $data);
    }

    public function create()
    {
        return view('admin.crm.partycontacts.create', $this->lookups());
    }

    public function store(PartyContactRequest $request)
    {
        PartyContact::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Party Contact successfully added'];

        return $this->backTo('admin.partycontact.index')->withNotify($notify);
    }

    public function show(PartyContact $partycontact)
    {
        $related = [];

        return view('admin.crm.partycontacts.show', compact('partycontact', 'related'));
    }

    public function edit(PartyContact $partycontact)
    {
        return view('admin.crm.partycontacts.edit', array_merge(compact('partycontact'), $this->lookups($partycontact)));
    }

    public function update(PartyContactRequest $request, PartyContact $partycontact)
    {
        $partycontact->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Party Contact successfully updated'];

        return $this->backTo('admin.partycontact.index')->withNotify($notify);
    }

    public function destroy(PartyContact $partycontact)
    {
        try {
            $partycontact->update(['deleted_id' => auth('admin')->id()]);
            $partycontact->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Party Contact is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Party Contact deleted successfully'];

        return $this->backTo('admin.partycontact.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?PartyContact $item = null): array
    {
        return [
            'userOptions' => DB::table('users')
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->user_id))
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
