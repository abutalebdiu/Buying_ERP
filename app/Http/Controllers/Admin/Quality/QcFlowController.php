<?php

namespace App\Http\Controllers\Admin\Quality;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Models\Quality\Inspection;
use App\Support\Qc;
use Illuminate\Support\Facades\DB;

/**
 * Finishing an inspection (design 7.7): the defect counts are set against the AQL plan's accept and
 * reject numbers for the lot (ISO 2859-1), the result is fixed as pass or fail, and from then on the
 * inspection is the record. A failed inspection is followed by corrective actions (CAPA).
 */
class QcFlowController extends Controller
{
    public function finish(Inspection $inspection)
    {
        if ($inspection->result !== null) {
            return back()->withNotify([['info', __('Inspection :code is already finished.', ['code' => $inspection->code])]]);
        }
        $status = DB::table('orders')->where('id', $inspection->order_id)->value('order_status') ?: 'Draft';
        $plan = $inspection->samplingPlan();
        $error = match (true) {
            ! in_array($status, Qc::QC_ORDER_STATUSES, true) => __('This order is :status, so the inspection cannot be finished.', ['status' => strtolower(__($status))]),
            ! $plan => __('Choose an AQL plan and a lot qty before finishing.'),
            default => null,
        };
        if ($error) {
            return back()->withNotify([['error', $error]]);
        }

        $inspection->refreshCounts();
        $inspection->refresh();
        $result = Qc::result($plan, (int) $inspection->critical, (int) $inspection->major, (int) $inspection->minor);

        $inspection->forceFill([
            'sample_qty' => $plan['sample'], 'result' => $result,
            'finished_by' => auth('admin')->id(), 'finished_at' => now(), 'edit_id' => auth('admin')->id(),
        ])->save();
        Audit::record('updated', $inspection, ['result' => null], [
            'result' => $result, 'sample' => $plan['sample'],
            'critical' => $inspection->critical, 'major' => $inspection->major, 'minor' => $inspection->minor,
        ]);

        return back()->withNotify([$result === 'pass'
            ? ['success', __('Inspection :code passed.', ['code' => $inspection->code])]
            : ['warning', __('Inspection :code failed. Write the corrective action (CAPA) below.', ['code' => $inspection->code])]]);
    }
}
