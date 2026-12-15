<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Models\Costing\CostSheet;
use App\Models\Costing\CostSheetItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Several rows at once, where the one-row form was slow: cost lines of a cost sheet, defects of an inspection.
 * Empty rows are skipped; every filled row is checked by the same rules as the one-row form, and nothing is
 * saved unless all of them pass.
 */
class LineEntryController extends Controller
{
    private const ROWS = 10;

    // ------------------------------------------------------------- cost sheet lines

    public function costLines(CostSheet $costsheet)
    {
        return view('admin.lineentry.costlines', [
            'sheet' => $costsheet,
            'rows' => self::ROWS,
            'saved' => CostSheetItem::where('cost_sheet_id', $costsheet->id)->with(['costHead:id,code,name', 'product:id,code,name'])->orderBy('id')->get(),
            'heads' => DB::table('cost_heads')->whereNull('deleted_at')->where('status', 'Active')->orderBy('code')->get(['id', 'code', 'name']),
            'products' => DB::table('products')->whereNull('deleted_at')->where('status', 'Active')->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function saveCostLines(Request $request, CostSheet $costsheet)
    {
        $rows = collect($request->input('rows', []))->filter(fn ($r) => is_array($r) && collect($r)->filter(fn ($v) => trim((string) $v) !== '')->isNotEmpty());
        if ($rows->isEmpty()) {
            throw ValidationException::withMessages(['rows' => __('Fill at least one row.')]);
        }
        $request->merge(['rows' => $rows->all()]);
        $request->validate([
            'rows' => ['array', 'max:50'],
            'rows.*.cost_head_id' => ['required', 'integer', Rule::exists('cost_heads', 'id')->whereNull('deleted_at')],
            'rows.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'rows.*.consumption' => ['required', 'numeric', 'min:0.001', 'max:9999999'],
            'rows.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ], [], [
            'rows.*.cost_head_id' => __('Cost Head'), 'rows.*.product_id' => __('Product'),
            'rows.*.consumption' => __('Consumption'), 'rows.*.unit_price' => __('Unit Price'),
        ]);

        $added = DB::transaction(function () use ($rows, $costsheet) {
            $n = 0;
            foreach ($rows as $r) {
                $item = CostSheetItem::create([
                    'cost_sheet_id' => $costsheet->id, 'cost_head_id' => (int) $r['cost_head_id'],
                    'product_id' => ($r['product_id'] ?? '') !== '' ? (int) $r['product_id'] : null,
                    'consumption' => (float) $r['consumption'], 'unit_price' => (float) $r['unit_price'],
                    'amount' => round((float) $r['consumption'] * (float) $r['unit_price'], 4),
                ]);
                $n++;
            }
            Audit::record('lines_added', $costsheet, null, ['cost_lines_added' => $n]);

            return $n;
        });

        return to_route('admin.costsheet.show', $costsheet->id)->withNotify([['success', __(':n cost lines added.', ['n' => $added])]]);
    }

    // ------------------------------------------------------------- inspection defects

    public function defects(int $inspection)
    {
        $insp = DB::table('inspections')->whereNull('deleted_at')->where('id', $inspection)->first() ?? abort(404);
        if ($insp->result !== null) {
            return to_route('admin.inspection.show', $inspection)->withNotify([['error', __('This inspection is finished, so its defects are fixed.')]]);
        }

        return view('admin.lineentry.defects', [
            'insp' => $insp,
            'rows' => self::ROWS,
            'saved' => DB::table('inspection_defects as d')->leftJoin('defect_codes as c', 'c.id', '=', 'd.defect_code_id')
                ->where('d.inspection_id', $inspection)->orderBy('d.id')->get(['d.*', 'c.code', 'c.name']),
            'codes' => DB::table('defect_codes')->whereNull('deleted_at')->where('status', 'Active')->orderBy('code')->get(['id', 'code', 'name', 'severity']),
        ]);
    }

    public function saveDefects(Request $request, int $inspection)
    {
        $insp = DB::table('inspections')->whereNull('deleted_at')->where('id', $inspection)->first() ?? abort(404);
        $rows = collect($request->input('rows', []))->filter(fn ($r) => is_array($r) && collect($r)->filter(fn ($v) => trim((string) $v) !== '')->isNotEmpty());
        if ($rows->isEmpty()) {
            throw ValidationException::withMessages(['rows' => __('Fill at least one row.')]);
        }
        $request->merge(['rows' => $rows->all(), 'inspection_id' => $inspection]);
        $request->validate([
            'inspection_id' => [new \App\Rules\InspectionState(false)],
            'rows' => ['array', 'max:50'],
            'rows.*.defect_code_id' => ['required', 'integer', 'distinct', Rule::exists('defect_codes', 'id')->whereNull('deleted_at'),
                Rule::unique('inspection_defects', 'defect_code_id')->where('inspection_id', $inspection)],
            'rows.*.severity' => ['nullable', Rule::in(['critical', 'major', 'minor'])],
            'rows.*.qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'rows.*.remark' => ['nullable', 'string', 'max:191'],
        ], [
            'rows.*.defect_code_id.distinct' => __('The same defect is on two rows. Put it once with the total found.'),
            'rows.*.defect_code_id.unique' => __('This defect is already recorded on this inspection. Edit that row instead.'),
        ], [
            'rows.*.defect_code_id' => __('Defect'), 'rows.*.severity' => __('Severity'), 'rows.*.qty' => __('Found'), 'rows.*.remark' => __('Remark'),
        ]);

        $severity = DB::table('defect_codes')->whereIn('id', $rows->pluck('defect_code_id'))->pluck('severity', 'id');
        $added = DB::transaction(function () use ($rows, $inspection, $severity) {
            foreach ($rows as $r) {
                \App\Models\Quality\InspectionDefect::create([
                    'inspection_id' => $inspection, 'defect_code_id' => (int) $r['defect_code_id'],
                    // A blank severity takes the defect code's own.
                    'severity' => ($r['severity'] ?? '') !== '' ? $r['severity'] : ($severity[(int) $r['defect_code_id']] ?? null),
                    'qty' => (int) $r['qty'], 'remark' => ($r['remark'] ?? '') !== '' ? $r['remark'] : null,
                ]);
            }

            return $rows->count();
        });

        return to_route('admin.inspection.show', $inspection)->withNotify([['success', __(':n defects added.', ['n' => $added])]]);
    }
}
