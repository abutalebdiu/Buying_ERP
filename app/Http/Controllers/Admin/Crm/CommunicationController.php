<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\CommunicationRequest;
use App\Models\Crm\Communication;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Communications — made by `php artisan erp:make-crud communications --module=Crm`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CommunicationController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Party Type' => 'related_type',
            'Party' => 'related.code',
            'Type' => 'type',
            'Subject' => 'subject',
            'Body' => 'body',
            'Happened At' => 'happened_at',
            'Next Action On' => 'next_action_on',
            'Owner' => 'owner.name',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Communication::query()
            ->with(['entryuser:id,name', 'related', 'owner'])
            ->latest();

        $this->applySearch($request, $query, ['subject']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Communication List')) {
            return $file;
        }

        $data['communications'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.communications.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Communication::count();

        return view('admin.crm.communications.view', $data);
    }

    public function create()
    {
        return view('admin.crm.communications.create', $this->lookups());
    }

    public function store(CommunicationRequest $request)
    {
        Communication::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Communication successfully added'];

        return $this->backTo('admin.communication.index')->withNotify($notify);
    }

    public function show(Communication $communication)
    {
        $related = [];

        return view('admin.crm.communications.show', compact('communication', 'related'));
    }

    public function edit(Communication $communication)
    {
        return view('admin.crm.communications.edit', array_merge(compact('communication'), $this->lookups($communication)));
    }

    public function update(CommunicationRequest $request, Communication $communication)
    {
        $communication->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Communication successfully updated'];

        return $this->backTo('admin.communication.index')->withNotify($notify);
    }

    public function destroy(Communication $communication)
    {
        try {
            $communication->update(['deleted_id' => auth('admin')->id()]);
            $communication->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Communication is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Communication deleted successfully'];

        return $this->backTo('admin.communication.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Communication $item = null): array
    {
        return [
            'relatedOptions' => DB::table('users')
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->related_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'ownerOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->owner_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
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
