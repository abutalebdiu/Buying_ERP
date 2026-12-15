<?php

namespace App\Http\Controllers\Admin\Website;

use App\Exports\WebsiteLeadExport;
use App\Http\Controllers\Controller;
use App\Lib\LeadNotifier;
use App\Models\Costing\Inquiry;
use App\Models\Setting\GeneralSetting;
use App\Models\User;
use App\Support\Income;
use App\Models\Website\WebsiteClick;
use App\Models\Website\WebsiteLead;
use App\Traits\AjaxTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        $lead = WebsiteLead::with(['handler', 'inquiry'])->findOrFail($id);
        $data = ['lead' => $lead];

        if (! $lead->inquiry_id) {
            $data['buyerOptions'] = DB::table('users')->whereIn('type', ['buyer', 'customer'])->where('status', 1)
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]);
            // A buyer who already has this email or company name is offered first.
            $data['matchedBuyer'] = DB::table('users')->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->when($lead->email, fn ($q) => $q->orWhere('email', $lead->email))
                    ->when($lead->company, fn ($q) => $q->orWhere('company_name', $lead->company)))
                ->when(! $lead->email && ! $lead->company, fn ($q) => $q->whereRaw('0 = 1'))
                ->value('id');
            $data['matchedCountry'] = $lead->country
                ? DB::table('countries')->where('name', $lead->country)->value('id')
                : null;
            $data['countryOptions'] = DB::table('countries')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $data['matchedCountry']))
                ->orderBy('name')->pluck('name', 'id');
        }

        return view('admin.website_lead.show', $data);
    }

    /**
     * Turns a website inquiry into an ERP inquiry, for a buyer already in the ERP
     * or a new buyer party made from the lead. A lead can do this once.
     */
    public function makeInquiry(Request $request, $id)
    {
        $lead = WebsiteLead::findOrFail($id);
        if ($lead->inquiry_id) {
            return back()->withNotify([['error', 'This lead already has an ERP inquiry']]);
        }

        $data = $request->validate([
            'buyer_mode'   => ['required', Rule::in(['existing', 'new'])],
            'buyer_id'     => ['required_if:buyer_mode,existing', 'nullable', 'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('type', ['buyer', 'customer']))],
            'code'         => ['required_if:buyer_mode,new', 'nullable', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9\-\/_.]*$/', 'unique:users,code'],
            'company_name' => ['required_if:buyer_mode,new', 'nullable', 'string', 'min:2', 'max:191'],
            'country_id'   => ['nullable', 'integer', 'exists:countries,id'],
            'due_on'       => ['nullable', 'date', 'after_or_equal:today'],
        ], [], [
            'buyer_id' => 'buyer', 'code' => 'buyer code', 'company_name' => 'company name', 'country_id' => 'country', 'due_on' => 'reply by',
        ]);

        $inquiry = DB::transaction(function () use ($data, $lead) {
            $lead = WebsiteLead::lockForUpdate()->findOrFail($lead->id);
            if ($lead->inquiry_id) {
                return null;
            }

            if ($data['buyer_mode'] === 'new') {
                $buyer = new User();
                $buyer->type = 'buyer';
                $buyer->code = $data['code'];
                $buyer->company_name = $data['company_name'];
                $buyer->name = $lead->name;
                // Email and mobile are unique among parties; one already used by another party is left off.
                $buyer->email = $lead->email && ! User::where('email', $lead->email)->exists() ? $lead->email : null;
                $mobile = $lead->phone ? preg_replace('/[^0-9+]/', '', $lead->phone) : null;
                $buyer->mobile = $mobile && preg_match('/^\+?\d{7,15}$/', $mobile) && ! User::where('mobile', $mobile)->exists() ? $mobile : null;
                $buyer->country_id = $data['country_id'] ?? null;
                $buyer->credit_limit = 0;
                // Parties do not sign in from here; nobody gets a guessable password.
                $buyer->password = bcrypt(Str::random(32));
                $buyer->save();
                $buyerId = $buyer->id;
            } else {
                $buyerId = (int) $data['buyer_id'];
            }

            $notes = collect([
                'From website inquiry #' . $lead->id . ' (' . $lead->created_at->format('d M Y') . ')',
                $lead->product_name ? 'Product: ' . $lead->product_name : null,
                $lead->quantity ? 'Quantity: ' . number_format($lead->quantity) . ' pcs' : null,
                $lead->target_price !== null ? 'Target price: ' . $lead->target_price . ' per piece' : null,
                $lead->ship_by ? 'Ship by: ' . $lead->ship_by->format('d M Y') : null,
                $lead->country ? 'Country: ' . $lead->country : null,
                $lead->message ? "Message:\n" . $lead->message : null,
            ])->filter()->implode("\n");

            $inquiry = Inquiry::create([
                'code' => Income::nextCode('inquiries', 'INQ'),
                'buyer_id' => $buyerId,
                'received_on' => $lead->created_at->toDateString(),
                'due_on' => $data['due_on'] ?? null,
                'website_lead_id' => $lead->id,
                'notes' => mb_substr($notes, 0, 60000),
                'status' => 'Active',
                'entry_id' => auth('admin')->id(),
            ]);

            $lead->inquiry_id = $inquiry->id;
            if ($lead->status === 'New') {
                $lead->status = 'Contacted';
            }
            $lead->handled_by = auth('admin')->id();
            $lead->save();

            return $inquiry;
        });

        if (! $inquiry) {
            return back()->withNotify([['error', 'This lead already has an ERP inquiry']]);
        }

        return to_route('admin.inquiry.show', $inquiry->id)->withNotify([['success', 'ERP inquiry ' . $inquiry->code . ' made from the website lead']]);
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
