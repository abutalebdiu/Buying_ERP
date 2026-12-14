<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Lib\DocumentSearch;
use App\Lib\DocumentTerms;
use App\Models\Requisition;
use App\Traits\AjaxTable;
use App\Traits\EmployeeSubmits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Employee panel — requisitions (asking for stock/items).
 *
 * Mirrors Admin\Order\Requisition\RequisitionController::store(): same columns,
 * same `RUID000{id}` format. Requisitions carry no prices, so there is no money
 * maths to keep in step here — just quantities.
 *
 * `requisitions.employee_id` already meant "the employee this is for", and for a
 * self-service submission that is the same person as the submitter, so the
 * column does double duty rather than adding a second one.
 */
class RequisitionController extends Controller
{
    use AjaxTable, EmployeeSubmits;

    protected string $model = Requisition::class;

    public function index(Request $request)
    {
        // Today and yesterday unless a date is chosen, as on the admin list.
        if (!$request->filled('start_date') && !$request->filled('end_date') && !$request->approval_status) {
            $request->merge(['start_date' => Requisition::defaultFrom(), 'end_date' => now()->toDateString()]);
        }

        $query = $this->ownQuery()->latest('date')->latest('id');
        $this->applyDateRange($request, $query, 'date');

        if ($request->approval_status) {
            $query->where('approval_status', $request->approval_status);
        }

        $data['requisitions'] = $this->paginateFor($request, $query);
        $data['pageTitle']    = 'My Requisitions';

        if ($response = $this->ajaxTable($request, 'employee.requisitions.inc.table', $data)) {
            return $response;
        }

        return view('employee.requisitions.index', $data);
    }

    public function create()
    {
        return view('employee.requisitions.create', ['pageTitle' => 'New Requisition']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'date'         => 'nullable|date',
            'media'        => 'nullable|string|max:255',
            'note'         => 'nullable|string|max:2000',
            'product_id'   => 'required|array|min:1',
            'product_id.*' => 'required|distinct|exists:products,id',
            'qty'          => 'required|array',
            'qty.*'        => 'required|numeric|gt:0|max:9999999',
            'item_note'    => 'nullable|array',
            'item_note.*'  => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $requisition = Requisition::create(array_merge([
                'date'  => $request->date ?: date('Y-m-d'),
                'media' => $request->media,
                'note'  => $request->note,
                'terms' => DocumentTerms::defaults('requisition'),
                'total_qty' => array_sum($request->qty),
                'status' => 'Active',
            ], $this->submissionAttributes()));

            $requisition->ruid = 'RUID000' . $requisition->id;
            $requisition->save();

            foreach ($request->product_id as $key => $value) {
                $requisition->requisitiondetail()->create([
                    'product_id' => $request->product_id[$key],
                    'qty'        => $request->qty[$key],
                    'note'       => $request->item_note[$key] ?? null,
                    'entry_id'   => 0,   // NOT NULL, points at admins.id; 0 = no admin
                ]);
            }

            DB::commit();

            return to_route('employee.requisition.index')
                ->withNotify([['success', 'Requisition submitted. It is now waiting for approval.']]);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()
                ->withNotify([['error', 'Could not submit the requisition: ' . $e->getMessage()]]);
        }
    }

    public function show($id)
    {
        return view('employee.requisitions.show', [
            'pageTitle'   => 'Requisition',
            'requisition' => $this->ownRecord($id)->load('requisitiondetail.product'),
        ]);
    }

    public function destroy($id)
    {
        $requisition = $this->ownRecord($id);

        if (! $this->isEditable($requisition)) {
            return back()->withNotify([['error', 'This requisition has already been reviewed and can no longer be removed.']]);
        }

        DB::transaction(function () use ($requisition) {
            $requisition->requisitiondetail()->delete();
            $requisition->delete();
        });

        return back()->withNotify([['success', 'Requisition withdrawn.']]);
    }

    public function searchProduct(Request $request)
    {
        return DocumentSearch::products($request);
    }
}
