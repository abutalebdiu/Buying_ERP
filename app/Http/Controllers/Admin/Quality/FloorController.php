<?php

namespace App\Http\Controllers\Admin\Quality;

use App\Http\Controllers\Controller;
use App\Models\Quality\Inspection;
use App\Models\Quality\InspectionDefect;
use App\Models\Sourcing\ProductionUpdate;
use App\Rules\FactoryHasPo;
use App\Rules\OrderReadyForSourcing;
use App\Rules\ProductionWithinOrder;
use App\Support\Attachments;
use App\Support\Qc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Phone pages for people on the factory floor: count defects with big + / - buttons while
 * inspecting, take photos with the phone camera, finish the inspection; and report a day's
 * production in a few taps. Same rules as the full screens; nothing here skips a check.
 */
class FloorController extends Controller
{
    public const STAGES = ['cutting' => 'Cutting', 'sewing' => 'Sewing', 'finishing' => 'Finishing', 'packing' => 'Packing'];

    public function index()
    {
        $open = DB::table('inspections as i')->whereNull('i.deleted_at')->whereNull('i.result')
            ->leftJoin('orders as o', 'o.id', '=', 'i.order_id')->leftJoin('users as f', 'f.id', '=', 'i.factory_id')
            ->orderByDesc('i.inspected_on')->orderByDesc('i.id')->limit(50)
            ->get(['i.id', 'i.code', 'i.type', 'i.inspected_on', 'i.lot_qty', 'i.critical', 'i.major', 'i.minor', 'i.aql_plan_id', 'o.oid',
                DB::raw('coalesce(f.company_name, f.name) as factory')]);
        $done = DB::table('inspections as i')->whereNull('i.deleted_at')->whereNotNull('i.result')
            ->leftJoin('orders as o', 'o.id', '=', 'i.order_id')->orderByDesc('i.finished_at')->limit(10)
            ->get(['i.id', 'i.code', 'i.type', 'i.result', 'i.finished_at', 'o.oid']);

        return view('admin.quality.floor.index', ['title' => 'On the Floor', 'types' => Qc::TYPES] + compact('open', 'done'));
    }

    public function inspection(Inspection $inspection)
    {
        $defects = DB::table('defect_codes')->whereNull('deleted_at')->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'Active'))
            ->orderByRaw("field(severity, 'critical', 'major', 'minor')")->orderBy('code')->get(['id', 'code', 'name', 'name_bn', 'severity']);
        $found = DB::table('inspection_defects')->where('inspection_id', $inspection->id)->groupBy('defect_code_id')
            ->selectRaw('defect_code_id, sum(qty) q')->pluck('q', 'defect_code_id');
        $order = DB::table('orders as o')->leftJoin('users as b', 'b.id', '=', 'o.customer_id')->where('o.id', $inspection->order_id)
            ->first(['o.oid', 'o.order_status', DB::raw('coalesce(b.company_name, b.name) as buyer')]);
        $photos = \App\Models\System\Attachment::for('inspection', $inspection->id)->latest('id')->get();

        return view('admin.quality.floor.inspection', [
            'title' => 'Count Defects',
            'item' => $inspection,
            'plan' => $inspection->samplingPlan(),
            'finished' => $inspection->result !== null,
            'canTap' => adminCan('admin.floor.tap'),
            'canFinish' => adminCan('admin.quality.finishinspection'),
            'canPhoto' => Attachments::canChange('inspection'),
            'factory' => DB::table('users')->where('id', $inspection->factory_id)->value(DB::raw('coalesce(company_name, name)')),
            'severities' => Qc::SEVERITIES,
            'types' => Qc::TYPES,
            'maxMb' => Attachments::maxMb(),
        ] + compact('defects', 'found', 'order', 'photos'));
    }

    /** One tap: add or take away one piece of a defect. Answers with the new counts (JSON). */
    public function tap(Request $request, Inspection $inspection)
    {
        $data = $request->validate([
            'defect_code_id' => ['required', 'integer', Rule::exists('defect_codes', 'id')->whereNull('deleted_at')],
            'delta' => ['required', 'integer', Rule::in([1, -1])],
        ]);

        $answer = DB::transaction(function () use ($inspection, $data) {
            $locked = Inspection::query()->whereKey($inspection->id)->lockForUpdate()->first();
            if ($locked->result !== null) {
                return ['error' => __('This inspection is finished, so its defects are fixed.')];
            }
            $status = DB::table('orders')->where('id', $locked->order_id)->value('order_status');
            if (! in_array($status, Qc::QC_ORDER_STATUSES, true)) {
                return ['error' => __('This order is :status, so defects cannot be counted.', ['status' => strtolower(__((string) ($status ?: 'Draft')))])];
            }

            $row = InspectionDefect::query()->where('inspection_id', $locked->id)->where('defect_code_id', $data['defect_code_id'])->orderBy('id')->first();
            if ($data['delta'] > 0) {
                if ($row) {
                    $row->forceFill(['qty' => (int) $row->qty + 1])->save();
                } else {
                    InspectionDefect::create(['inspection_id' => $locked->id, 'defect_code_id' => $data['defect_code_id'],
                        'severity' => DB::table('defect_codes')->where('id', $data['defect_code_id'])->value('severity'), 'qty' => 1]);
                }
            } elseif ($row) {
                (int) $row->qty > 1 ? $row->forceFill(['qty' => (int) $row->qty - 1])->save() : $row->delete();
            }
            $locked->refreshCounts();

            return ['ok' => true];
        });

        if (isset($answer['error'])) {
            return response()->json(['message' => $answer['error']], 422);
        }

        $inspection->refresh();
        $plan = $inspection->samplingPlan();

        return response()->json([
            'qty' => (int) DB::table('inspection_defects')->where('inspection_id', $inspection->id)->where('defect_code_id', $data['defect_code_id'])->sum('qty'),
            'counts' => ['critical' => (int) $inspection->critical, 'major' => (int) $inspection->major, 'minor' => (int) $inspection->minor],
            'result' => $plan ? Qc::result($plan, (int) $inspection->critical, (int) $inspection->major, (int) $inspection->minor) : null,
        ]);
    }

    public function production(Request $request)
    {
        $pos = DB::table('factory_pos as p')->whereNull('p.deleted_at')->where('p.stage', 'issued')
            ->join('orders as o', 'o.id', '=', 'p.order_id')->whereIn('o.order_status', ['Confirmed', 'In production'])
            ->leftJoin('users as f', 'f.id', '=', 'p.factory_id')->orderBy('p.ship_on')
            ->get(['p.id', 'p.code', 'p.order_id', 'p.factory_id', 'p.ship_on', 'o.oid', DB::raw('coalesce(f.company_name, f.name) as factory')]);
        $colors = DB::table('factory_po_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')->join('colors as c', 'c.id', '=', 'd.color_id')
            ->whereIn('l.factory_po_id', $pos->pluck('id'))->select('l.factory_po_id', 'c.id', 'c.name')->distinct()->get()->groupBy('factory_po_id');
        $today = DB::table('production_updates as u')->whereNull('u.deleted_at')->where('u.report_on', now()->toDateString())
            ->leftJoin('orders as o', 'o.id', '=', 'u.order_id')->leftJoin('users as f', 'f.id', '=', 'u.factory_id')->orderByDesc('u.id')->limit(20)
            ->get(['u.id', 'o.oid', 'u.stage', 'u.qty', 'u.defect_qty', DB::raw('coalesce(f.company_name, f.name) as factory')]);

        return view('admin.quality.floor.production', [
            'title' => 'Production on Phone', 'stages' => self::STAGES, 'maxMb' => Attachments::maxMb(),
            'canPhoto' => Attachments::canChange('productionupdate'),
        ] + compact('pos', 'colors', 'today'));
    }

    public function saveProduction(Request $request)
    {
        $po = DB::table('factory_pos')->whereNull('deleted_at')->where('stage', 'issued')->where('id', (int) $request->input('factory_po_id'))->first();
        $request->merge(['order_id' => $po?->order_id, 'factory_id' => $po?->factory_id]);
        $colorIds = $po ? DB::table('factory_po_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
            ->where('l.factory_po_id', $po->id)->whereNotNull('d.color_id')->pluck('d.color_id')->all() : [];

        $rules = [
            'factory_po_id' => ['required', 'integer', Rule::exists('factory_pos', 'id')->where('stage', 'issued')->whereNull('deleted_at')],
            'report_on' => ['required', 'date', 'before_or_equal:today'],
            'stage' => ['required', Rule::in(array_keys(self::STAGES))],
            'color_id' => ['nullable', 'integer', Rule::in($colorIds)],
            'qty' => ['required', 'integer', 'min:1', 'max:10000000'],
            'defect_qty' => ['required', 'integer', 'min:0', 'lte:qty'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
        if ($po) {
            $rules['order_id'] = ['required', new OrderReadyForSourcing];
            $rules['factory_id'] = ['required', new FactoryHasPo($po->order_id)];
            $rules['qty'][] = new ProductionWithinOrder($po->order_id, $request->input('stage'));
        }
        $photos = $request->hasFile('files') && Attachments::canChange('productionupdate');
        $data = $request->validate($rules + ($photos ? Attachments::uploadRules(false) : []), Attachments::uploadMessages(), [
            'factory_po_id' => 'Factory PO', 'report_on' => 'Report Date', 'stage' => 'Stage', 'color_id' => 'Colour',
            'qty' => 'Qty (pcs)', 'defect_qty' => 'Defects (pcs)', 'remarks' => 'Remarks', 'order_id' => 'Order', 'factory_id' => 'Factory',
        ]);

        $update = DB::transaction(function () use ($data, $po, $request, $photos) {
            $u = ProductionUpdate::create([
                'order_id' => $po->order_id, 'factory_id' => $po->factory_id, 'report_on' => $data['report_on'], 'stage' => $data['stage'],
                'color_id' => $data['color_id'] ?? null, 'qty' => $data['qty'], 'defect_qty' => $data['defect_qty'],
                'remarks' => $data['remarks'] ?? null, 'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            if ($photos) {
                Attachments::save($request->file('files'), 'productionupdate', $u->id, 'Photo', auth('admin')->id());
            }

            return $u;
        });

        return to_route('admin.floor.production')->withInput($request->only('factory_po_id', 'stage'))
            ->withNotify([['success', __(':qty pcs saved for :order.', ['qty' => (int) $data['qty'], 'order' => DB::table('orders')->where('id', $update->order_id)->value('oid')])]]);
    }
}
