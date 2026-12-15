<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Models\Order\Quotation;
use App\Models\Order\QuotationDetail;
use App\Support\Commission;
use App\Support\OrderMerch;
use App\Support\PriceOffer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Buyer price offers (the quotations table, route names admin.quotation.* so the granted permissions carry
 * on). An offer is made for a buyer, often from an inquiry or a cost sheet, in the buyer's currency, with
 * the factory price kept inside the company. It is saved waiting for approval; anyone with the approve
 * permission can approve it, its maker too (his decision). Once approved it is locked: a change is a new
 * revision and the earlier one shows as Replaced. An approved offer becomes a Draft order on the Order Board.
 * Old taka quotations made before this screen still open here.
 */
class PriceOfferController extends Controller
{
    use \App\Traits\AjaxTable;

    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Offer No' => 'qid',
            'Date' => 'date',
            'Buyer' => fn ($q) => $q->customer?->company_name ?: $q->customer?->name,
            'Inquiry' => fn ($q) => $q->inquiry_code,
            'Total Qty' => fn ($q) => 0 + $q->quotationdetail_sum_qty,
            'Currency' => fn ($q) => PriceOffer::currencyCode($q->currency_id),
            'Total' => fn ($q) => number_format((float) $q->totalamount, 2),
            'Valid Until' => 'valid_until',
            'Status' => fn ($q) => PriceOffer::state($q)[0],
            'Entry By' => 'entryuser.name',
        ];
    }

    protected function sortableColumns(): array
    {
        return ['Buyer' => 'customer.company_name', 'Total' => 'totalamount'];
    }

    public function index(Request $request)
    {
        $query = Quotation::query()
            ->with(['customer:id,name,company_name,code', 'entryuser:id,name'])
            ->leftJoin('inquiries as i', 'i.id', '=', 'quotations.inquiry_id')
            ->select('quotations.*', 'i.code as inquiry_code')
            ->withSum('quotationdetail as quotationdetail_sum_qty', 'qty')
            ->withCount('orders')
            ->latest('quotations.id');

        if ($request->approval_status) {
            $query->where('quotations.approval_status', $request->approval_status)->where('quotations.status', 'Active');
        }
        if ($request->filled('buyer_id')) {
            $query->where('quotations.customer_id', (int) $request->buyer_id);
        }
        if ($request->filled('inquiry_id')) {
            $query->where('quotations.inquiry_id', (int) $request->inquiry_id);
        }

        $this->applySearch($request, $query, ['qid', 'customer.name', 'customer.company_name']);
        $this->applyDateRange($request, $query, 'quotations.date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Price Offers')) {
            return $file;
        }

        $data['offers'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.costing.offers.inc.table', $data)) {
            return $response;
        }

        $data['pendingCount'] = Quotation::where('approval_status', 'Pending')->where('status', 'Active')->count();

        return view('admin.costing.offers.index', $data);
    }

    public function create(Request $request)
    {
        $offer = new Quotation(['date' => now()->toDateString(), 'business_model' => 'agency', 'exchange_rate' => 1,
            'valid_until' => now()->addDays(30)->toDateString()]);
        $lines = collect();

        if ($request->filled('inquiry_id')) {
            $inquiry = DB::table('inquiries')->whereNull('deleted_at')->where('id', (int) $request->inquiry_id)->first();
            if (! $inquiry) {
                return to_route('admin.quotation.index')->withNotify([['error', __('That inquiry was not found.')]]);
            }
            $offer->fill(['customer_id' => $inquiry->buyer_id, 'inquiry_id' => $inquiry->id]);
            $lines = DB::table('inquiry_items as t')->leftJoin('styles as s', 's.id', '=', 't.style_id')->where('t.inquiry_id', $inquiry->id)->orderBy('t.id')
                ->get(['t.style_id', 's.product_id', DB::raw('coalesce(t.uom_id, s.uom_id) as uom_id'), 't.qty', 't.target_price'])
                ->map(fn ($r) => new QuotationDetail(['style_id' => $r->style_id, 'product_id' => $r->product_id, 'uom_id' => $r->uom_id,
                    'qty' => $r->qty, 'price' => (float) $r->target_price ?: null]));
        } elseif ($request->filled('cost_sheet_id')) {
            $sheet = DB::table('cost_sheets')->whereNull('deleted_at')->where('id', (int) $request->cost_sheet_id)->first();
            if (! $sheet) {
                return to_route('admin.quotation.index')->withNotify([['error', __('That cost sheet was not found.')]]);
            }
            $style = $sheet->style_id ? DB::table('styles')->where('id', $sheet->style_id)->first(['id', 'buyer_id', 'product_id', 'uom_id']) : null;
            $offer->fill([
                'customer_id' => $sheet->buyer_id ?: $style?->buyer_id, 'cost_sheet_id' => $sheet->id,
                'business_model' => $sheet->business_model ?: 'agency', 'currency_id' => $sheet->currency_id,
                'exchange_rate' => (float) $sheet->exchange_rate ?: 1,
            ]);
            $lines = collect([new QuotationDetail([
                'style_id' => $sheet->style_id, 'product_id' => $style?->product_id, 'uom_id' => $style?->uom_id, 'qty' => (float) $sheet->qty ?: null,
                'price' => (float) $sheet->final_price ?: ((float) $sheet->target_price ?: null), 'factory_price' => (float) $sheet->factory_price ?: null,
                'commission_basis' => $sheet->commission_basis, 'commission_rate' => (float) $sheet->commission_rate ?: null,
            ])]);
        }

        return view('admin.costing.offers.form', $this->formData($offer, $lines));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, new Quotation());

        $offer = DB::transaction(function () use ($data) {
            $offer = new Quotation(['status' => 'Active', 'approval_status' => 'Pending', 'revision' => 0, 'entry_id' => auth('admin')->id()]);
            $this->saveOffer($offer, $data);
            $offer->qid = PriceOffer::code($offer);
            $offer->save();
            Audit::record('created', $offer, null, ['qid' => $offer->qid]);

            return $offer;
        });

        return to_route('admin.quotation.show', $offer->id)->withNotify([['success', __('Price offer saved. It waits for approval before it goes to the buyer.')]]);
    }

    public function show(Quotation $quotation)
    {
        $offer = $quotation;
        $orders = DB::table('orders')->where('quotation_id', $offer->id)->whereNull('deleted_at')->get(['id', 'oid', 'order_status', 'date']);
        $lines = DB::table('quotation_details as d')->leftJoin('styles as s', 's.id', '=', 'd.style_id')->leftJoin('products as p', 'p.id', '=', 'd.product_id')
            ->leftJoin('uoms as u', 'u.id', '=', 'd.uom_id')->where('d.quotation_id', $offer->id)->orderBy('d.id')
            ->get(['d.*', 's.style_no', 'p.name as product', 'p.code as product_code', 'u.code as uom']);

        // Every revision of this offer, first one at the top.
        $chain = collect();
        $root = $offer;
        while ($root->revised_from_id && $chain->count() < 50 && ($prev = Quotation::find($root->revised_from_id))) {
            $root = $prev;
            $chain->prepend($prev);
        }
        $chain->push($offer);
        $next = Quotation::where('revised_from_id', $offer->id)->first();
        while ($next && $chain->count() < 60) {
            $chain->push($next);
            $next = Quotation::where('revised_from_id', $next->id)->first();
        }

        return view('admin.costing.offers.show', [
            'offer' => $offer->load('customer', 'entryuser', 'approvedby', 'employee'),
            'lines' => $lines,
            'orders' => $orders,
            'state' => PriceOffer::state($offer, $orders->count()),
            'editable' => PriceOffer::editable($offer, $orders->count()),
            'live' => PriceOffer::live($offer, $orders->count()),
            'currency' => PriceOffer::currencyCode($offer->currency_id),
            'chain' => $chain->count() > 1 ? $chain : collect(),
            'inquiry' => $offer->inquiry_id ? DB::table('inquiries')->where('id', $offer->inquiry_id)->first(['id', 'code']) : null,
            'costSheet' => $offer->cost_sheet_id ? DB::table('cost_sheets')->where('id', $offer->cost_sheet_id)->first(['id', 'code']) : null,
            'incoterm' => $offer->incoterm_id ? DB::table('incoterms')->where('id', $offer->incoterm_id)->value('code') : null,
            'term' => $offer->payment_term_id ? DB::table('payment_terms')->where('id', $offer->payment_term_id)->value('name') : null,
            'isOld' => ! $offer->currency_id && ! $lines->contains(fn ($l) => $l->style_id),
        ]);
    }

    public function edit(Quotation $quotation)
    {
        if ($refusal = $this->refuseUnlessEditable($quotation)) {
            return $refusal;
        }

        return view('admin.costing.offers.form', $this->formData($quotation, $quotation->quotationdetail()->orderBy('id')->get()));
    }

    public function update(Request $request, Quotation $quotation)
    {
        if ($refusal = $this->refuseUnlessEditable($quotation)) {
            return $refusal;
        }
        $data = $this->validated($request, $quotation);
        $wasRejected = $quotation->approval_status === 'Rejected';

        DB::transaction(function () use ($quotation, $data, $wasRejected) {
            $quotation->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            if ($wasRejected) {
                // Changed after being sent back: it goes for approval again.
                $quotation->fill(['approval_status' => 'Pending', 'approved_id' => null, 'approved_at' => null]);
            }
            $this->saveOffer($quotation, $data);
        });

        return to_route('admin.quotation.show', $quotation->id)->withNotify([['success', $wasRejected
            ? __('Price offer changed and sent for approval again.') : __('Price offer updated.')]]);
    }

    public function approve(Request $request, Quotation $quotation)
    {
        if ($quotation->approval_status !== 'Pending' || $quotation->status !== 'Active') {
            return back()->withNotify([['error', __('Only a price offer that waits for approval can be approved.')]]);
        }
        if (! $quotation->quotationdetail()->exists()) {
            return back()->withNotify([['error', __('Add at least one line before approving.')]]);
        }

        $quotation->fill(['approval_status' => 'Approved', 'approved_id' => auth('admin')->id(), 'approved_at' => now()])->save();
        Audit::record('approved', $quotation, ['approval_status' => 'Pending'], ['approval_status' => 'Approved']);

        return to_route('admin.quotation.show', $quotation->id)->withNotify([['success', __('Price offer approved. Print it for the buyer, and make the order when the buyer accepts.')]]);
    }

    public function reject(Request $request, Quotation $quotation)
    {
        $request->validate(['reject_reason' => 'required|string|max:255'], [], ['reject_reason' => __('reason')]);

        if ($quotation->approval_status !== 'Pending' || $quotation->status !== 'Active') {
            return back()->withNotify([['error', __('Only a price offer that waits for approval can be sent back.')]]);
        }

        $quotation->fill([
            'approval_status' => 'Rejected', 'approved_id' => auth('admin')->id(), 'approved_at' => now(),
            'media' => trim(($quotation->media ? $quotation->media . ' | ' : '') . 'Rejected: ' . $request->reject_reason),
        ])->save();
        Audit::record('rejected', $quotation, ['approval_status' => 'Pending'], ['approval_status' => 'Rejected', 'reason' => $request->reject_reason]);

        return to_route('admin.quotation.show', $quotation->id)->withNotify([['success', __('Price offer sent back with your reason. It can be changed and sent again.')]]);
    }

    /** Approved offer changes: a new revision waiting for approval, the old one kept as Replaced. */
    public function revise(Request $request, Quotation $quotation)
    {
        $orders = $quotation->orders()->count();
        if (! PriceOffer::live($quotation, $orders)) {
            return back()->withNotify([['error', __('Only an approved price offer with no order yet can be revised.')]]);
        }

        $new = DB::transaction(function () use ($quotation) {
            $old = Quotation::whereKey($quotation->id)->lockForUpdate()->first();
            if ($old->status !== 'Active' || Quotation::where('revised_from_id', $old->id)->exists()) {
                return null;
            }
            $new = $old->replicate(['qid', 'approval_status', 'approved_id', 'approved_at', 'outcome', 'outcome_note', 'media', 'edit_id', 'edit_at', 'employee_id']);
            $new->fill([
                'revision' => (int) $old->revision + 1, 'revised_from_id' => $old->id, 'status' => 'Active', 'approval_status' => 'Pending',
                'entry_id' => auth('admin')->id(), 'date' => now()->toDateString(),
            ]);
            if ($new->valid_until && $new->valid_until < $new->date) {
                $new->valid_until = now()->addDays(30)->toDateString();
            }
            $new->save();
            $new->qid = PriceOffer::code($new, $old->qid ?: PriceOffer::code($old));
            $new->save();
            foreach ($old->quotationdetail()->orderBy('id')->get() as $line) {
                $copy = $line->replicate(['edit_id', 'edit_at']);
                $copy->quotation_id = $new->id;
                $copy->entry_id = auth('admin')->id();
                $copy->save();
            }
            $old->fill(['status' => 'Inactive', 'edit_id' => auth('admin')->id(), 'edit_at' => now()])->save();
            Audit::record('revised', $old, null, ['new_offer' => $new->qid]);

            return $new;
        });

        if (! $new) {
            return back()->withNotify([['error', __('This price offer already has a newer revision.')]]);
        }

        return to_route('admin.quotation.edit', $new->id)->withNotify([['success', __('Revision :no made. Change it and save; it then waits for approval.', ['no' => $new->qid])]]);
    }

    /** The buyer said no (Lost, with the reason), or it is open again. Won comes from the order. */
    public function outcome(Request $request, Quotation $quotation)
    {
        $data = $request->validate([
            'outcome' => ['required', Rule::in(array_keys(PriceOffer::OUTCOMES))],
            'outcome_note' => ['nullable', 'string', 'max:191', Rule::requiredIf($request->input('outcome') === 'Lost')],
        ], [], ['outcome_note' => __('reason')]);

        if (! PriceOffer::live($quotation, $quotation->orders()->count())) {
            return back()->withNotify([['error', __('Only an approved price offer with no order can be marked.')]]);
        }

        $before = $quotation->only('outcome', 'outcome_note');
        $quotation->fill([
            'outcome' => $data['outcome'] === 'Open' ? null : 'Lost',
            'outcome_note' => $data['outcome'] === 'Open' ? null : $data['outcome_note'],
            'edit_id' => auth('admin')->id(), 'edit_at' => now(),
        ])->save();
        Audit::record('updated', $quotation, $before, $quotation->only('outcome', 'outcome_note'));

        return to_route('admin.quotation.show', $quotation->id)->withNotify([['success', $data['outcome'] === 'Lost' ? __('Marked as lost.') : __('Marked as open again.')]]);
    }

    public function destroy(Quotation $quotation)
    {
        if ($quotation->orders()->exists() || $quotation->approval_status === 'Approved' || $quotation->status !== 'Active') {
            return back()->withNotify([['error', __('Only a price offer that is not approved and has no order can be deleted.')]]);
        }

        DB::transaction(function () use ($quotation) {
            if ($quotation->revised_from_id) {
                // The revision is dropped, so the one it replaced is current again.
                Quotation::whereKey($quotation->revised_from_id)->where('status', 'Inactive')->update(['status' => 'Active']);
            }
            Audit::record('deleted', $quotation, $quotation->only('qid', 'customer_id', 'totalamount'), null);
            $quotation->quotationdetail()->delete();
            $quotation->delete();
        });

        return to_route('admin.quotation.index')->withNotify([['success', __('Price offer deleted.')]]);
    }

    /** English print for the buyer. The factory price and commission stay inside the company. */
    public function printinvoice($id)
    {
        $offer = Quotation::findOrFail($id);
        $gs = gs();
        $buyer = DB::table('users as u')->leftJoin('countries as c', 'c.id', '=', 'u.country_id')->where('u.id', $offer->customer_id)
            ->first(['u.name', 'u.company_name', 'u.address', 'c.name as country']);
        if ($buyer) {
            $address = json_decode((string) $buyer->address, true);
            $buyer->address = is_array($address) ? implode(', ', array_filter(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $address)))
                : (json_last_error() === JSON_ERROR_NONE ? trim((string) $address) : (string) $buyer->address);
        }

        return view('admin.costing.offers.print', [
            'offer' => $offer,
            'company' => (object) ['name' => $gs->site_name ?? config('app.name'), 'address' => $gs->address ?? '', 'phone' => $gs->phone ?? ''],
            'buyer' => $buyer,
            'lines' => DB::table('quotation_details as d')->leftJoin('styles as s', 's.id', '=', 'd.style_id')->leftJoin('products as p', 'p.id', '=', 'd.product_id')
                ->leftJoin('uoms as u', 'u.id', '=', 'd.uom_id')->leftJoin('hs_codes as h', 'h.id', '=', DB::raw('coalesce(s.hs_code_id, p.hs_code_id)'))
                ->where('d.quotation_id', $offer->id)->orderBy('d.id')
                ->get(['s.style_no', 'p.name', 'u.code as uom', 'h.code as hs', 'd.qty', 'd.price', 'd.note']),
            'currency' => PriceOffer::currencyCode($offer->currency_id),
            'incoterm' => $offer->incoterm_id ? DB::table('incoterms')->where('id', $offer->incoterm_id)->value('code') : null,
            'term' => $offer->payment_term_id ? DB::table('payment_terms')->where('id', $offer->payment_term_id)->value('name') : null,
            'final' => $offer->approval_status === 'Approved',
        ]);
    }

    // ------------------------------------------------------------------

    private function refuseUnlessEditable(Quotation $quotation)
    {
        if (PriceOffer::editable($quotation, $quotation->orders()->count())) {
            return null;
        }

        return to_route('admin.quotation.show', $quotation->id)->withNotify([['error', $quotation->approval_status === 'Approved' && $quotation->status === 'Active'
            ? __('This price offer is approved, so it is not changed. Use New Revision to change it.')
            : __('This price offer can no longer be changed.')]]);
    }

    private function validated(Request $request, Quotation $offer): array
    {
        $rows = collect((array) $request->input('rows', []))
            ->filter(fn ($r) => is_array($r) && collect($r)->except(['id', 'commission_basis'])->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty())
            ->all();
        $request->merge(['rows' => $rows]);

        $buyerId = (int) $request->input('customer_id');
        $models = array_keys(OrderMerch::MODELS);
        $baseCurrency = DB::table('currencies')->where('is_base', 1)->value('id');
        $lineIds = $offer->exists ? $offer->quotationdetail()->pluck('id')->all() : [];

        $rules = [
            'customer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer'])],
            'inquiry_id' => ['nullable', 'integer', Rule::exists('inquiries', 'id')->whereNull('deleted_at')->where('buyer_id', $buyerId)],
            'cost_sheet_id' => ['nullable', 'integer', Rule::exists('cost_sheets', 'id')->whereNull('deleted_at')],
            'date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:' . now()->addYear()->toDateString()],
            'valid_until' => ['nullable', 'date', 'after_or_equal:date', 'before_or_equal:' . now()->addYears(2)->toDateString()],
            'business_model' => ['required', Rule::in($models)],
            'currency_id' => ['required', 'integer', Rule::exists('currencies', 'id')->whereNull('deleted_at')],
            'exchange_rate' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'incoterm_id' => ['nullable', 'integer', Rule::exists('incoterms', 'id')->whereNull('deleted_at')],
            'payment_term_id' => ['nullable', 'integer', Rule::exists('payment_terms', 'id')->whereNull('deleted_at')],
            'note' => ['nullable', 'string', 'max:2000'],
            'rows' => ['required', 'array', 'min:1', 'max:60'],
            'rows.*.id' => ['nullable', 'integer', Rule::in($lineIds)],
            'rows.*.style_id' => ['nullable', 'integer', Rule::exists('styles', 'id')->whereNull('deleted_at')->where('buyer_id', $buyerId)],
            'rows.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'rows.*.uom_id' => ['nullable', 'integer', Rule::exists('uoms', 'id')->whereNull('deleted_at')],
            'rows.*.qty' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'rows.*.price' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'rows.*.factory_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'rows.*.commission_basis' => ['nullable', Rule::in(array_keys(Commission::BASES))],
            'rows.*.commission_rate' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'rows.*.note' => ['nullable', 'string', 'max:500'],
        ];

        $messages = [
            'rows.required' => __('Add at least one line with a product, quantity and price.'),
            'rows.max' => __('An offer can have at most 60 lines.'),
            'rows.*.style_id.exists' => __('That style is not this buyer\'s.'),
            'inquiry_id.exists' => __('That inquiry is not this buyer\'s.'),
        ];
        $names = [
            'customer_id' => __('buyer'), 'valid_until' => __('valid until'), 'rows.*.product_id' => __('product'), 'rows.*.qty' => __('quantity'),
            'rows.*.price' => __('offer price'), 'rows.*.factory_price' => __('factory price'), 'rows.*.commission_rate' => __('commission'),
        ];

        $validator = validator($request->all(), $rules, $messages, $names);
        $validator->after(function ($v) use ($request, $baseCurrency) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            if ($baseCurrency && (int) $request->currency_id === (int) $baseCurrency && abs((float) $request->exchange_rate - 1) > 0.0000001) {
                $v->errors()->add('exchange_rate', __('The base currency\'s exchange rate is 1.'));
            }
            $agency = $request->business_model === 'agency';
            $seen = [];
            foreach ((array) $request->input('rows') as $i => $r) {
                $price = (float) ($r['price'] ?? 0);
                if (($r['factory_price'] ?? '') !== '' && (float) $r['factory_price'] > $price) {
                    $v->errors()->add("rows.$i.factory_price", __('The factory price is above the offer price.'));
                }
                $basis = $r['commission_basis'] ?? '';
                $rate = $r['commission_rate'] ?? '';
                if ($agency && $basis !== '' && $rate === '') {
                    $v->errors()->add("rows.$i.commission_rate", __('Give the commission rate, or leave the basis empty.'));
                }
                if ($basis === 'percent' && $rate !== '' && (float) $rate > 100) {
                    $v->errors()->add("rows.$i.commission_rate", __('A percent commission cannot be more than 100.'));
                }
                if (! empty($r['style_id']) && ! empty($r['product_id'])) {
                    $styleProduct = DB::table('styles')->where('id', $r['style_id'])->value('product_id');
                    if ($styleProduct && (int) $styleProduct !== (int) $r['product_id']) {
                        $v->errors()->add("rows.$i.product_id", __('This style is made as another product.'));
                    }
                }
                $key = ($r['product_id'] ?? '') . '|' . ($r['style_id'] ?? '');
                if (isset($seen[$key])) {
                    $v->errors()->add("rows.$i.product_id", __('This product and style are already on line :n.', ['n' => $seen[$key] + 1]));
                }
                $seen[$key] = $i;
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    private function saveOffer(Quotation $offer, array $data): void
    {
        $agency = $data['business_model'] === 'agency';
        $total = collect($data['rows'])->sum(fn ($r) => round((float) $r['qty'] * (float) $r['price'], 2));
        $rate = (float) $data['exchange_rate'];

        $offer->fill(collect($data)->only(['customer_id', 'inquiry_id', 'cost_sheet_id', 'date', 'valid_until', 'business_model', 'currency_id',
            'exchange_rate', 'incoterm_id', 'payment_term_id', 'note'])->all() + [
            'sub_total' => $total, 'totalamount' => $total, 'base_total' => round($total * $rate, 2),
            'discount_type' => 'Fixed', 'vat_type' => 'Fixed', 'ait_type' => 'Fixed', 'discount' => 0, 'discount_amount' => 0,
            'vat' => 0, 'vat_amount' => 0, 'ait' => 0, 'ait_amount' => 0,
        ])->save();

        $existing = $offer->quotationdetail()->get()->keyBy('id');
        $kept = [];
        foreach ($data['rows'] as $r) {
            $line = (! empty($r['id']) ? $existing->get((int) $r['id']) : null) ?? new QuotationDetail(['quotation_id' => $offer->id, 'entry_id' => auth('admin')->id(), 'status' => 'Active', 'purchase_price' => 0]);
            $styleUom = ! empty($r['style_id']) ? DB::table('styles')->where('id', $r['style_id'])->value('uom_id') : null;
            $line->fill([
                'style_id' => $r['style_id'] ?? null, 'product_id' => $r['product_id'],
                'uom_id' => ($r['uom_id'] ?? null) ?: $styleUom ?: DB::table('products')->where('id', $r['product_id'])->value('uom_id'),
                'qty' => $r['qty'], 'price' => $r['price'], 'amount' => round((float) $r['qty'] * (float) $r['price'], 2),
                'factory_price' => (float) ($r['factory_price'] ?? 0),
                'commission_basis' => $agency && ($r['commission_basis'] ?? '') !== '' ? $r['commission_basis'] : null,
                'commission_rate' => $agency && ($r['commission_basis'] ?? '') !== '' ? (float) ($r['commission_rate'] ?? 0) : 0,
                'note' => $r['note'] ?? null,
            ]);
            if ($line->exists) {
                $line->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            }
            $line->save();
            $kept[] = $line->id;
        }
        $offer->quotationdetail()->whereNotIn('id', $kept)->delete();
    }

    private function formData(Quotation $offer, $lines): array
    {
        $buyers = DB::table('users')->whereIn('type', ['buyer', 'customer'])->where('status', 1)->orderBy('company_name')->get(['id', 'code', 'company_name', 'name']);
        if ($offer->customer_id && ! $buyers->contains('id', $offer->customer_id)) {
            $extra = DB::table('users')->where('id', $offer->customer_id)->first(['id', 'code', 'company_name', 'name']);
            $extra && $buyers->push($extra);
        }

        return [
            'offer' => $offer,
            'lines' => $lines,
            'buyers' => $buyers,
            'inquiries' => DB::table('inquiries')->whereNull('deleted_at')->orderByDesc('id')->limit(500)->get(['id', 'code', 'buyer_id']),
            'costSheets' => DB::table('cost_sheets')->whereNull('deleted_at')->orderByDesc('id')->limit(500)->get(['id', 'code', 'buyer_id']),
            'products' => DB::table('products')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'code', 'uom_id']),
            'styles' => DB::table('styles')->whereNull('deleted_at')->orderBy('style_no')->get(['id', 'style_no', 'buyer_id', 'product_id', 'uom_id']),
            'uoms' => DB::table('uoms')->whereNull('deleted_at')->orderBy('code')->get(['id', 'code']),
            'currencies' => DB::table('currencies')->whereNull('deleted_at')->orderBy('sort')->orderBy('code')->get(['id', 'code', 'name', 'is_base']),
            'incoterms' => DB::table('incoterms')->whereNull('deleted_at')->orderBy('code')->get(['id', 'code', 'name']),
            'paymentTerms' => DB::table('payment_terms')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']),
        ];
    }
}
