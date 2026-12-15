<?php

namespace App\Http\Controllers\Admin\Order;

use Illuminate\Http\Request;
use App\Models\Order\Purchse;
use App\Http\Controllers\Controller;
use App\Models\Order\PurchaseReturn;
use App\Lib\InventoryValue;
use App\Lib\PurchaseBalance;
use App\Lib\PurchaseReturnValue;
use App\Lib\SupplierBalance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReturnController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Purchase ID'    => 'purchase.pid',
            'Supplier'       => 'supplier.name',
            'QTY'            => fn ($r) => 0 + $r->purchasereturndetail_sum_qty,
            'Amount'         => fn ($r) => number_format($r->amount, 2),
            'Date'           => fn ($r) => optional($r->created_at)?->format('d-m-Y'),
            'Entry By'       => 'entryuser.name',
            'Payment Status' => 'payment_status',
        ];
    }

    public function index(Request $request)
    {
        $query = PurchaseReturn::query()
            ->with(['purchase:id,pid', 'supplier:id,name,company_name', 'entryuser:id,name'])
            ->withSum('purchasereturndetail as purchasereturndetail_sum_qty', 'qty')
            ->latest();

        $this->applySearch($request, $query, ['purchase.pid', 'supplier.name', 'supplier.company_name']);
        // purchase_returns has no `date` column; the screen shows created_at.
        $this->applyDateRange($request, $query, 'created_at');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Purchase Return List')) {
            return $file;
        }

        $data['totalAmount']     = (clone $query)->reorder()->sum('amount');
        $data['purchasereturns'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.orders.purchasereturns.inc.table', $data)) {
            return $response;
        }

        return view('admin.orders.purchasereturns.view', $data);
    }

    public function create(Request $request)
    {
        // A return is always against one purchase: opened from that purchase's row or page.
        if (! $request->filled('purchase_id')) {
            $notify[] = ['info', 'Open the purchase on the purchase list and choose Return there.'];
            return to_route('admin.purchase.index')->withNotify($notify);
        }

        return $this->form(Purchse::findOrFail($request->purchase_id), new PurchaseReturn());
    }

    public function edit(PurchaseReturn $purchasereturn)
    {
        return $this->form(Purchse::findOrFail($purchasereturn->purchase_id), $purchasereturn);
    }

    private function form(Purchse $purchase, PurchaseReturn $purchasereturn)
    {
        $purchase->load('purchasedetail.product', 'purchasedetail.returndetails', 'purchasereturn', 'supplier');

        return view('admin.orders.purchasereturns.form', compact('purchase', 'purchasereturn'));
    }

    public function store(Request $request)
    {
        $this->validateForm($request);
        $request->validate(['purchase_id' => 'required|exists:purchses,id']);

        $purchasereturn = DB::transaction(function () use ($request) {
            // Locked so two submits cannot both return the same goods.
            $purchase = Purchse::lockForUpdate()->findOrFail($request->purchase_id);

            return $this->save(new PurchaseReturn([
                'purchase_id'    => $purchase->id,
                'supplier_id'    => $purchase->supplier_id,
                'payment_status' => 'Unpaid',
                'entry_id'       => auth('admin')->id(),
            ]), $purchase, $request);
        });

        return to_route('admin.purchasereturn.show', $purchasereturn->id)
            ->withNotify([['success', 'Purchase Return successfully Added']]);
    }

    public function show(PurchaseReturn $purchasereturn)
    {
        $purchasereturn->load('purchasereturndetail.product', 'purchase', 'supplier');
        $purchase = $purchasereturn->purchase;

        // What the supplier may still pay back in cash on this return.
        $refunded   = (float) $purchasereturn->paidamount($purchasereturn->id);
        $credit     = $purchase ? SupplierBalance::refundableCredit($purchase) : 0;
        $refundable = round(max(0, min($purchasereturn->amount - $refunded, $credit)), 2);

        return view('admin.orders.purchasereturns.show', compact('purchasereturn', 'refunded', 'refundable'));
    }

    public function update(Request $request, PurchaseReturn $purchasereturn)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request, $purchasereturn) {
            $purchase = Purchse::lockForUpdate()->findOrFail($purchasereturn->purchase_id);

            $purchasereturn->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($purchasereturn, $purchase, $request);
        });

        return to_route('admin.purchasereturn.show', $purchasereturn->id)
            ->withNotify([['success', 'Purchase Return successfully Updated']]);
    }

    private function validateForm(Request $request): void
    {
        $request->validate([
            'qty'              => 'required|array',
            'qty.*'            => 'nullable|numeric|min:0',
            'discount_amount'  => 'nullable|numeric|min:0',
            'ait_amount'       => 'nullable|numeric|min:0',
            'vat_amount'       => 'nullable|numeric|min:0',
            'transport_amount' => 'nullable|numeric|min:0',
        ], [], ['qty.*' => 'return quantity']);
    }

    /** `qty` is keyed by purchase_details.id. Prices come from the purchase, never the page. */
    private function save(PurchaseReturn $purchasereturn, Purchse $purchase, Request $request): PurchaseReturn
    {
        $others   = $purchase->purchasereturn()->where('id', '!=', $purchasereturn->id ?? 0)->with('purchasereturndetail')->get();
        $returned = $others->flatMap->purchasereturndetail->groupBy('purchase_detail_id')->map->sum('qty');
        $lines    = [];
        $gross    = 0;
        $left     = 0;

        foreach ($purchase->purchasedetail()->with('product')->get() as $detail) {
            $available = round((float) $detail->qty - (float) ($returned[$detail->id] ?? 0), 3);
            $qty       = round((float) ($request->qty[$detail->id] ?? 0), 3);

            if ($qty > $available) {
                throw ValidationException::withMessages([
                    "qty.{$detail->id}" => ($detail->product?->name ?? 'Item') . ": only {$available} can be returned.",
                ]);
            }

            $left += $available - $qty;

            if ($qty <= 0) {
                continue;
            }

            $amount = round((float) $detail->price * $qty, 2);
            $gross += $amount;

            $lines[] = [
                'purchase_detail_id' => $detail->id,
                'product_id'         => $detail->product_id,
                'price'              => (float) $detail->price,
                'qty'                => $qty,
                'amount'             => $amount,
                'entry_id'           => auth('admin')->id(),
            ];
        }

        if (!$lines) {
            throw ValidationException::withMessages(['qty' => 'Enter a return quantity for at least one item.']);
        }

        $value = PurchaseReturnValue::calculate($purchase, $gross, $left < 0.001, [
            'discount'  => (float) $others->sum('discount_amount'),
            'ait'       => (float) $others->sum('ait_amount'),
            'vat'       => (float) $others->sum('vat_amount'),
            'transport' => (float) $others->sum('transport_amount'),
            'total'     => (float) $others->sum('amount'),
        ], $request->only('discount_amount', 'ait_amount', 'vat_amount', 'transport_amount'));

        if ($purchasereturn->exists) {
            $refunded = (float) $purchasereturn->paidamount($purchasereturn->id);

            if ($value['amount'] < $refunded - 0.009) {
                throw ValidationException::withMessages([
                    'total_amount' => number_format($refunded, 2) . ' has already been refunded on this return.',
                ]);
            }
        }

        $uncovered = SupplierBalance::uncoveredRefunds((int) $purchase->supplier_id);

        // ACC-03: what FIFO takes out of the layers for these goods, fixed with the return. Worked out per product (two
        // lines of one product take from the layers one after the other) and without this return's own old lines.
        $except = $purchasereturn->exists ? $purchasereturn->purchasereturndetail()->pluck('id')->map(fn ($id) => 'purchase return:' . $id)->all() : null;
        $taken  = round(collect($lines)->groupBy('product_id')
            ->map(fn ($rows, $productId) => InventoryValue::takeCost((int) $productId, (float) $rows->sum('qty'), $except))->sum(), 2);

        $purchasereturn->fill($value + ['inventory_cost' => $taken])->save();
        $purchasereturn->purchasereturndetail()->delete();
        $purchasereturn->purchasereturndetail()->createMany($lines);

        // The estimate above counted everything on the books first; this is what the replay now takes for the new lines.
        InventoryValue::pin($purchasereturn);

        PurchaseBalance::refresh($purchase);

        if ($purchasereturn->wasChanged('amount')) {
            SupplierBalance::assertRefundsStillCovered((int) $purchase->supplier_id, $uncovered, 'total_amount');
        }

        return $purchasereturn;
    }

    public function destroy(PurchaseReturn $purchasereturn)
    {
        if ($purchasereturn->paidamount($purchasereturn->id) > 0) {
            return back()->withNotify([['error', 'This return has been refunded. Remove the return payment first.']]);
        }

        DB::transaction(function () use ($purchasereturn) {
            $purchase  = Purchse::lockForUpdate()->find($purchasereturn->purchase_id);
            $uncovered = $purchase ? SupplierBalance::uncoveredRefunds((int) $purchase->supplier_id) : [];

            $purchasereturn->purchasereturndetail()->delete();
            $purchasereturn->delete();

            if ($purchase) {
                PurchaseBalance::refresh($purchase);
                SupplierBalance::assertRefundsStillCovered((int) $purchase->supplier_id, $uncovered);
            }
        });

        return to_route('admin.purchasereturn.index')->withNotify([['success', 'Purchase Return deleted successfully']]);
    }
}
