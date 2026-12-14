<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Models\Costing\CostSheet;
use App\Models\Costing\CostSheetItem;
use App\Models\Costing\CostSheetRevision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * "Save as revision": before a cost sheet is changed for the buyer's next round, its current
 * figures and lines are frozen as revision N and the sheet moves on to N + 1.
 */
class CostSheetRevisionController extends Controller
{
    public function store(Request $request, CostSheet $costsheet)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:191']], [], ['reason' => __('Reason')]);

        DB::transaction(function () use ($costsheet, $data) {
            // Locked so two people saving at once cannot both take the same number.
            $sheet = CostSheet::whereKey($costsheet->id)->lockForUpdate()->firstOrFail();
            $items = CostSheetItem::with(['costHead', 'product'])->where('cost_sheet_id', $sheet->id)->orderBy('id')->get();

            CostSheetRevision::create([
                'cost_sheet_id' => $sheet->id,
                'revision' => (int) $sheet->revision,
                'reason' => $data['reason'],
                'snapshot' => [
                    'sheet' => $sheet->only(['code', 'business_model', 'qty', 'factory_price', 'commission_basis', 'commission_rate', 'target_price', 'final_price', 'exchange_rate', 'base_amount']),
                    'currency' => optional($sheet->currency)->code,
                    'items' => $items->map(fn ($i) => [
                        'cost_head' => trim(optional($i->costHead)->code . ' - ' . optional($i->costHead)->name, ' -'),
                        'product' => $i->product ? trim($i->product->code . ' - ' . $i->product->name, ' -') : null,
                        'consumption' => (string) $i->consumption,
                        'unit_price' => (string) $i->unit_price,
                        'amount' => (string) $i->amount,
                    ])->all(),
                ],
            ]);

            $sheet->revision = (int) $sheet->revision + 1;
            $sheet->edit_id = auth('admin')->id();
            $sheet->save();
        });

        $notify[] = ['success', __('Revision saved. The sheet is now at revision :n.', ['n' => $costsheet->fresh()->revision])];

        return redirect()->route('admin.costsheet.show', $costsheet->id)->withNotify($notify);
    }

    public function show(CostSheetRevision $revision)
    {
        $revision->load('costSheet');

        return view('admin.costing.costsheets.revision', compact('revision'));
    }
}
