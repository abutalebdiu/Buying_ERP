<?php

namespace App\Http\Controllers\Admin\Website;

use App\Exports\WebsiteLeadExport;
use App\Http\Controllers\Controller;
use App\Lib\LeadNotifier;
use App\Models\Setting\GeneralSetting;
use App\Models\Website\WebsiteClick;
use App\Models\Website\WebsiteLead;
use App\Traits\AjaxTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class WebsiteLeadController extends Controller
{
    use AjaxTable;

    /** Header text => column for click-to-sort (App\Lib\ListSort); this list has no export map to derive them from. */
    protected function sortableColumns(): array
    {
        return [
            'Date' => 'created_at',
            'Name' => 'name',
            'Source' => 'source',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = WebsiteLead::query()->latest('id');

        $this->applySearch($request, $query, ['name', 'phone', 'email', 'company', 'subject', 'product_name', 'source']);

        // created_at holds a time, so compare whole days or the end date loses its day.
        $query->when($request->filled('start_date'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('start_date')))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('end_date')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')));

        $columns = [
            'SL'      => null,
            'Date'    => fn ($r) => showDateTime($r->created_at),
            'Type'    => fn ($r) => WebsiteLead::TYPES[$r->type] ?? $r->type,
            'Name'    => 'name',
            'Phone'   => 'phone',
            'Email'   => 'email',
            'Company' => 'company',
            'Product' => 'product_name',
            'Subject' => 'subject',
            'Message' => 'message',
            'Source'  => 'source',
            'Status'  => 'status',
            'Note'    => 'note',
        ];

        if ($request->has('excel')) {
            return Excel::download(new WebsiteLeadExport($query->take(static::$exportCap)->get(), $columns), 'website_leads.xlsx');
        }

        if ($file = $this->exportResponse($request, $query, $columns, 'Website Leads')) {
            return $file;
        }

        $data['leads'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.website_lead.inc.table', $data)) {
            return $response;
        }

        $data['statusCounts'] = WebsiteLead::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $data['clickCounts'] = WebsiteClick::where('created_at', '>=', now()->subDays(30))
            ->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');
        $data['recipients'] = LeadNotifier::recipients();

        return view('admin.website_lead.index', $data);
    }

    public function show($id)
    {
        return view('admin.website_lead.show', ['lead' => WebsiteLead::with('handler')->findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $lead = WebsiteLead::findOrFail($id);

        $data = $request->validate([
            'status' => ['required', Rule::in(WebsiteLead::STATUSES)],
            'note'   => 'nullable|string|max:3000',
        ]);

        $lead->status = $data['status'];
        $lead->note = $data['note'] ?? null;
        $lead->handled_by = auth('admin')->id();
        $lead->save();

        return back()->withNotify([['success', 'Lead updated']]);
    }

    public function destroy($id)
    {
        WebsiteLead::findOrFail($id)->delete();

        return to_route('admin.websitelead.index')->withNotify([['success', 'Lead deleted']]);
    }

    public function settings(Request $request)
    {
        $request->validate(['lead_email' => 'nullable|string|max:500']);

        $emails = array_values(array_filter(array_map('trim', explode(',', (string) $request->input('lead_email')))));

        foreach ($emails as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return back()->withInput()->withErrors(['lead_email' => 'Please enter valid email addresses, separated by commas.']);
            }
        }

        $general = GeneralSetting::firstOrFail();
        $general->lead_email = implode(', ', $emails) ?: null;
        $general->save();
        Cache::forget('GeneralSetting');

        return back()->withNotify([['success', 'Notification email saved']]);
    }
}
