<?php

namespace App\Http\Controllers\Admin\Claim;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Claim\BuyerClaimRequest;
use App\Models\Claim\BuyerClaim;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Buyer Claims — made by `php artisan erp:make-crud buyer_claims --module=Claim`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BuyerClaimController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Buyer' => 'buyer.code',
            'Order' => 'order.id',
            'Shipment' => 'shipment.code',
            'Claim For' => 'claim_type',
            'Claim Date' => 'claimed_on',
            'Claimed' => 'claimed_amount',
            'Agreed' => 'agreed_amount',
            'Factory Bears' => 'factory_share',
            'We Bear' => 'own_share',
            'Settled By' => 'settle_method',
            'Stage' => 'stage',
            'Settled On' => 'settled_on',
            'What the Buyer Says' => 'description',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = BuyerClaim::query()
            ->with(['entryuser:id,name', 'buyer', 'order', 'shipment'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Buyer Claim List')) {
            return $file;
        }

        $data['buyerclaims'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.claim.buyerclaims.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BuyerClaim::count();

        return view('admin.claim.buyerclaims.view', $data);
    }

    public function create()
    {
        return view('admin.claim.buyerclaims.create', $this->lookups());
    }

    public function store(BuyerClaimRequest $request)
    {
        BuyerClaim::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Buyer Claim successfully added'];

        return $this->backTo('admin.buyerclaim.index')->withNotify($notify);
    }

    public function show(BuyerClaim $buyerclaim)
    {
        $related = [
            'claim_lines' => \App\Models\Claim\ClaimLine::query()->where('buyer_claim_id', $buyerclaim->id)->latest('id')->get(),
            'factory_recoveries' => \App\Models\Claim\FactoryRecovery::query()->where('buyer_claim_id', $buyerclaim->id)->latest('id')->get(),
            'credit_debit_notes' => \App\Models\Claim\CreditDebitNote::query()->where('buyer_claim_id', $buyerclaim->id)->latest('id')->get(),
        ];

        return view('admin.claim.buyerclaims.show', compact('buyerclaim', 'related'));
    }

    public function edit(BuyerClaim $buyerclaim)
    {
        return view('admin.claim.buyerclaims.edit', array_merge(compact('buyerclaim'), $this->lookups($buyerclaim)));
    }

    public function update(BuyerClaimRequest $request, BuyerClaim $buyerclaim)
    {
        $buyerclaim->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Buyer Claim successfully updated'];

        return $this->backTo('admin.buyerclaim.index')->withNotify($notify);
    }

    public function destroy(BuyerClaim $buyerclaim)
    {
        try {
            $buyerclaim->update(['deleted_id' => auth('admin')->id()]);
            $buyerclaim->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Buyer Claim is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Buyer Claim deleted successfully'];

        return $this->backTo('admin.buyerclaim.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BuyerClaim $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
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
