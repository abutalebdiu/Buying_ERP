<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\ShippingInstructionRequest;
use App\Models\Commercial\ShippingInstruction;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Shipping Instructions — made by `php artisan erp:make-crud shipping_instructions --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ShippingInstructionController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Sent On' => 'sent_on',
            'Notify Party' => 'notify_party',
            'Consignee' => 'consignee',
            'Shipping Marks' => 'marks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ShippingInstruction::query()
            ->with(['entryuser:id,name', 'shipment'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Shipping Instruction List')) {
            return $file;
        }

        $data['shippinginstructions'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.shippinginstructions.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ShippingInstruction::count();

        return view('admin.commercial.shippinginstructions.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.shippinginstructions.create', $this->lookups());
    }

    public function store(ShippingInstructionRequest $request)
    {
        ShippingInstruction::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Shipping Instruction successfully added'];

        return $this->backTo('admin.shippinginstruction.index')->withNotify($notify);
    }

    public function show(ShippingInstruction $shippinginstruction)
    {
        $related = [];

        return view('admin.commercial.shippinginstructions.show', compact('shippinginstruction', 'related'));
    }

    public function edit(ShippingInstruction $shippinginstruction)
    {
        return view('admin.commercial.shippinginstructions.edit', array_merge(compact('shippinginstruction'), $this->lookups($shippinginstruction)));
    }

    public function update(ShippingInstructionRequest $request, ShippingInstruction $shippinginstruction)
    {
        $shippinginstruction->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Shipping Instruction successfully updated'];

        return $this->backTo('admin.shippinginstruction.index')->withNotify($notify);
    }

    public function destroy(ShippingInstruction $shippinginstruction)
    {
        try {
            $shippinginstruction->update(['deleted_id' => auth('admin')->id()]);
            $shippinginstruction->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Shipping Instruction is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Shipping Instruction deleted successfully'];

        return $this->backTo('admin.shippinginstruction.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ShippingInstruction $item = null): array
    {
        return [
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
