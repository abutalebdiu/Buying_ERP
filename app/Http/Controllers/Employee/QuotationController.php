<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Lib\DocumentSearch;
use App\Lib\DocumentTerms;
use App\Lib\DocumentTotals;
use App\Models\Order\Quotation;
use App\Models\Product\Product;
use App\Models\User;
use App\Traits\AjaxTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Employee panel — quotations.
 *
 * Scope: an employee only ever sees or touches quotations they submitted
 * themselves (`quotations.employee_id` = the signed-in employee). Ownership is
 * re-checked on every single-record action, never trusted from the URL.
 *
 * Money is calculated by App\Lib\DocumentTotals, the same as the admin screens.
 *
 * The only intentional differences from the admin path:
 *   - approval_status = 'Pending'   (admin-created rows default to 'Approved')
 *   - employee_id     = the submitter
 *   - entry_id        = null        (no admin behind the entry)
 *
 * Editable only while still Pending — once an admin approves it, the submitter
 * can no longer change or delete it.
 */
class QuotationController extends Controller
{
    use AjaxTable;

    private function employeeId(): int
    {
        return (int) auth('employee')->id();
    }

    /** Quotations belonging to the signed-in employee. */
    private function ownQuery()
    {
        return Quotation::where('employee_id', $this->employeeId());
    }

    /** Fetch one of the employee's own quotations, 404 for anyone else's. */
    private function ownQuotation($id): Quotation
    {
        return $this->ownQuery()->findOrFail($id);
    }

    /** A submitter may only change a quotation that has not been acted on. */
    private function isEditable(Quotation $quotation): bool
    {
        return $quotation->approval_status === 'Pending' && is_null($quotation->approved_at);
    }

    public function index(Request $request)
    {
        $query = $this->ownQuery()->with('customer')->latest();

        if ($request->approval_status) {
            $query->where('approval_status', $request->approval_status);
        }

        $data['quotations'] = $this->paginateFor($request, $query);
        $data['pageTitle']  = 'My Quotations';

        if ($response = $this->ajaxTable($request, 'employee.quotations.inc.table', $data)) {
            return $response;
        }

        return view('employee.quotations.index', $data);
    }

    public function create()
    {
        // Line items are built client-side and posted as arrays, so this screen
        // holds no server session state — nothing to collide with the admin
        // cart, and nothing left behind if the employee abandons the form.
        return view('employee.quotations.create', [
            'pageTitle' => 'New Quotation',
            'customers' => User::where('type', 'customer')->where('status', 1)->orderBy('name')->get(['id', 'name', 'company_name']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id'  => ['required', Rule::exists('users', 'id')->where('type', 'customer')->where('status', 1)],
            'date'         => 'nullable|date',
            'media'        => 'nullable|string|max:255',
            'note'         => 'nullable|string|max:2000',
            'product_id'   => 'required|array|min:1',
            'product_id.*' => 'required|distinct|exists:products,id',
            'qty'          => 'required|array',
            'qty.*'        => 'required|numeric|gt:0|max:9999999',
            'price'        => 'required|array',
            'price.*'      => 'required|numeric|min:0|max:999999999',
            'item_note'    => 'nullable|array',
            'item_note.*'  => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request) {
            $products = Product::whereIn('id', $request->product_id)->get()->keyBy('id');
            $lines    = [];

            foreach ($request->product_id as $key => $productId) {
                $qty   = (float) ($request->qty[$key] ?? 0);
                $price = (float) ($request->price[$key] ?? 0);

                $lines[] = [
                    'product_id'     => $productId,
                    'purchase_price' => (float) $products[$productId]->purchase_price,
                    'qty'            => $qty,
                    'price'          => $price,
                    'amount'         => DocumentTotals::line($price, $qty),
                    'note'           => $request->item_note[$key] ?? null,
                    'entry_id'       => 0,   // NOT NULL and points at admins.id; 0 = "no admin"
                ];
            }

            $customer = User::findOrFail($request->customer_id);

            // No discount, VAT or AIT here: an admin adds those on review.
            $quotation = Quotation::create(DocumentTotals::calculate(array_sum(array_column($lines, 'amount')), []) + [
                'date'            => $request->date ?: date('Y-m-d'),
                'customer_id'     => $request->customer_id,
                'previous_due'    => round((float) $customer->receivable($customer->id), 2),
                'media'           => $request->media,
                'note'            => $request->note,
                'terms'           => DocumentTerms::defaults('quotation'),
                'status'          => 'Active',

                // what makes this an employee submission
                'approval_status' => 'Pending',
                'employee_id'     => $this->employeeId(),
                'entry_id'        => null,
            ]);

            $quotation->qid = 'QT000' . $quotation->id;
            $quotation->save();

            $quotation->quotationdetail()->createMany($lines);
        });

        return to_route('employee.quotation.index')
            ->withNotify([['success', 'Quotation submitted. It is now waiting for approval.']]);
    }

    public function show($id)
    {
        return view('employee.quotations.show', [
            'pageTitle' => 'Quotation',
            'quotation' => $this->ownQuotation($id)->load('quotationdetail.product', 'customer'),
        ]);
    }

    public function destroy($id)
    {
        $quotation = $this->ownQuotation($id);

        if (! $this->isEditable($quotation)) {
            return back()->withNotify([['error', 'This quotation has already been reviewed and can no longer be removed.']]);
        }

        DB::transaction(function () use ($quotation) {
            $quotation->quotationdetail()->delete();
            $quotation->delete();
        });

        return back()->withNotify([['success', 'Quotation deleted.']]);
    }

    /* ------------------------------------------------------------------
     | Pickers used by the create screen
     | ---------------------------------------------------------------- */

    public function searchProduct(Request $request)
    {
        return DocumentSearch::products($request);
    }

    public function searchCustomer(Request $request)
    {
        return DocumentSearch::customers($request);
    }

}
