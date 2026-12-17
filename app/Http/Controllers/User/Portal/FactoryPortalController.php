<?php

namespace App\Http\Controllers\User\Portal;

use App\Http\Controllers\Controller;
use App\Models\Sourcing\ProductionUpdate;
use App\Rules\ProductionWithinOrder;
use App\Support\Attachments;
use App\Support\Export;
use App\Support\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Factory portal: the POs issued to this factory, with the PO price only.
 *
 * The factory may accept or decline an issued PO (once, with a reason when declining), report
 * production by stage with photos, and send its invoice or other papers. Buyer prices, costing
 * and commission never show here.
 */
class FactoryPortalController extends Controller
{
    public const STAGES = ['cutting' => 'Cutting', 'sewing' => 'Sewing', 'finishing' => 'Finishing', 'packing' => 'Packing'];

    private function me()
    {
        return auth()->user();
    }

    private function findPo($id)
    {
        return Portal::factoryPos($this->me()->id)->findOrFail((int) $id);
    }

    public function pos(Request $request)
    {
        $pos = Portal::factoryPos($this->me()->id)
            ->when($request->input('show', 'open') === 'open', fn ($q) => $q->where('stage', 'issued'))
            ->leftJoin('orders as o', 'o.id', '=', 'factory_pos.order_id')->leftJoin('users as b', 'b.id', '=', 'o.customer_id')
            ->leftJoin('currencies as c', 'c.id', '=', 'factory_pos.currency_id')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w->where('factory_pos.code', 'like', '%' . $request->search . '%')
                ->orWhere('o.oid', 'like', '%' . $request->search . '%')))
            ->orderByDesc('factory_pos.id')
            ->select(['factory_pos.*', 'o.oid', DB::raw('coalesce(b.company_name, b.name) as buyer'), 'c.code as currency'])
            ->paginate(20)->withQueryString();
        $qty = DB::table('factory_po_lines')->whereIn('factory_po_id', collect($pos->items())->pluck('id'))->groupBy('factory_po_id')
            ->selectRaw('factory_po_id, sum(qty) q')->pluck('q', 'factory_po_id');

        return view('user.portal.factory.pos', ['title' => 'Purchase Orders'] + compact('pos', 'qty'));
    }

    public function po($id)
    {
        $po = $this->findPo($id);
        $order = DB::table('orders as o')->leftJoin('users as b', 'b.id', '=', 'o.customer_id')->where('o.id', $po->order_id)
            ->first(['o.id', 'o.oid', 'o.po_number', 'o.order_status', DB::raw('coalesce(b.company_name, b.name) as buyer')]);
        $lines = DB::table('factory_po_lines as l')->where('l.factory_po_id', $po->id)
            ->leftJoin('order_details as d', 'd.id', '=', 'l.order_detail_id')->leftJoin('styles as s', 's.id', '=', 'd.style_id')
            ->leftJoin('products as p', 'p.id', '=', 'd.product_id')->leftJoin('colors as c', 'c.id', '=', 'd.color_id')
            ->orderBy('l.id')->get(['l.id', 'd.id as order_detail_id', 's.style_no', 's.description', 'p.name as product', 'c.name as color', 'd.color_id', 'l.qty', 'l.price', 'l.amount', 'd.ship_on']);
        $sizes = DB::table('order_size_breakdowns as b')->whereIn('b.order_detail_id', $lines->pluck('order_detail_id'))
            ->leftJoin('colors as c', 'c.id', '=', 'b.color_id')->leftJoin('sizes as z', 'z.id', '=', 'b.size_id')
            ->orderBy('z.id')->get(['b.order_detail_id', 'c.name as color', 'z.name as size', 'b.qty'])->groupBy('order_detail_id');
        $deliveries = DB::table('order_deliveries')->whereNull('deleted_at')->where('order_id', $po->order_id)
            ->whereIn('order_detail_id', $lines->pluck('order_detail_id'))->orderBy('ex_factory_on')->get(['delivery_no', 'ex_factory_on', 'qty']);
        $updates = DB::table('production_updates as u')->whereNull('u.deleted_at')->where('u.order_id', $po->order_id)->where('u.factory_id', $this->me()->id)
            ->leftJoin('colors as c', 'c.id', '=', 'u.color_id')->orderByDesc('u.report_on')->orderByDesc('u.id')
            ->get(['u.id', 'u.report_on', 'u.stage', 'c.name as color', 'u.qty', 'u.defect_qty', 'u.remarks', 'u.party_id']);
        $done = $updates->groupBy('stage')->map(fn ($g) => (float) $g->sum('qty'));
        $photos = Portal::files('productionupdate', $updates->pluck('id')->all(), $this->me()->id)->groupBy('attachable_id');
        $files = Portal::files('factorypo', [$po->id], $this->me()->id);
        $inspections = DB::table('inspections')->whereNull('deleted_at')->where('order_id', $po->order_id)->where('factory_id', $this->me()->id)
            ->whereNotNull('finished_at')->orderByDesc('inspected_on')->get(['code', 'type', 'inspected_on', 'lot_qty', 'sample_qty', 'critical', 'major', 'minor', 'result']);
        $colors = $lines->filter(fn ($l) => $l->color_id)->pluck('color', 'color_id');

        return view('user.portal.factory.po', [
            'title' => 'Purchase Order',
            'currency' => Export::currencyCode($po->currency_id),
            'stages' => self::STAGES,
            'canAnswer' => $po->stage === 'issued' && ! $po->factory_answer,
            'canReport' => $po->stage === 'issued' && $po->factory_answer !== 'declined' && in_array($order?->order_status, ['Confirmed', 'In production'], true),
            'canUpload' => $po->stage !== 'cancelled',
            'maxMb' => Attachments::maxMb(),
        ] + compact('po', 'order', 'lines', 'sizes', 'deliveries', 'updates', 'done', 'photos', 'files', 'inspections', 'colors'));
    }

    public function answer(Request $request, $id)
    {
        $po = $this->findPo($id);
        $data = $request->validate([
            'answer' => ['required', Rule::in(['accepted', 'declined'])],
            'note' => ['nullable', 'string', 'max:500', 'required_if:answer,declined'],
        ], ['note.required_if' => 'Please give the reason for declining.'], ['answer' => 'Answer', 'note' => 'Reason']);

        if ($po->stage !== 'issued' || $po->factory_answer) {
            return back()->withNotify([['error', 'This PO has already been answered or is no longer open.']]);
        }

        $po->forceFill(['factory_answer' => $data['answer'], 'factory_answer_at' => now(), 'factory_answer_note' => $data['note'] ?? null])->save();
        Portal::tellStaff($this->me()->id, Portal::partyName($this->me()) . ' ' . ($data['answer'] === 'accepted' ? 'accepted' : 'declined') . ' PO ' . $po->code
            . ($data['answer'] === 'declined' ? ': ' . $data['note'] : ''), urlPath('admin.factorypo.show', $po->id));

        return back()->withNotify([['success', $data['answer'] === 'accepted' ? 'Thank you, the PO is accepted.' : 'Your answer was sent to us.']]);
    }

    public function report(Request $request, $id)
    {
        $po = $this->findPo($id);
        $order = DB::table('orders')->where('id', $po->order_id)->first(['id', 'oid', 'order_status']);
        $colorIds = DB::table('factory_po_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
            ->where('l.factory_po_id', $po->id)->whereNotNull('d.color_id')->pluck('d.color_id')->all();

        $data = $request->validate([
            'report_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . ($po->po_date ? \Carbon\Carbon::parse($po->po_date)->format('Y-m-d') : '2000-01-01')],
            'stage' => ['required', Rule::in(array_keys(self::STAGES))],
            'color_id' => ['nullable', 'integer', Rule::in($colorIds)],
            'qty' => ['required', 'integer', 'min:1', 'max:10000000', new ProductionWithinOrder($po->order_id, $request->input('stage'))],
            'defect_qty' => ['required', 'integer', 'min:0', 'lte:qty'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ] + Attachments::uploadRules(false), Attachments::uploadMessages(), [
            'report_on' => 'Date', 'stage' => 'Stage', 'color_id' => 'Colour', 'qty' => 'Qty (pcs)', 'defect_qty' => 'Defects (pcs)', 'remarks' => 'Remarks',
        ]);

        if ($po->stage !== 'issued' || $po->factory_answer === 'declined' || ! in_array($order?->order_status, ['Confirmed', 'In production'], true)) {
            return back()->withNotify([['error', 'Production can be reported only on an open PO of a running order.']]);
        }

        $update = DB::transaction(function () use ($data, $po, $request) {
            $u = ProductionUpdate::create([
                'order_id' => $po->order_id, 'factory_id' => $this->me()->id, 'report_on' => $data['report_on'], 'stage' => $data['stage'],
                'color_id' => $data['color_id'] ?? null, 'qty' => $data['qty'], 'defect_qty' => $data['defect_qty'], 'remarks' => $data['remarks'] ?? null,
                'status' => 'Active', 'party_id' => $this->me()->id,
            ]);
            if ($request->hasFile('files')) {
                Attachments::save($request->file('files'), 'productionupdate', $u->id, 'Photo', null, $this->me()->id);
            }

            return $u;
        });
        Portal::tellStaff($this->me()->id, Portal::partyName($this->me()) . ' reported ' . (int) $data['qty'] . ' pcs ' . strtolower(self::STAGES[$data['stage'] ?? ''])
            . ' for ' . ($order->oid ?? 'order'), urlPath('admin.productionupdate.show', $update->id));

        return back()->withNotify([['success', 'Production update saved.']]);
    }

    public function upload(Request $request, $id)
    {
        $po = $this->findPo($id);
        $request->validate(Attachments::uploadRules() + ['category' => ['required', Rule::in(['Invoice', 'Document', 'Photo', 'Certificate', 'Test Report'])]],
            Attachments::uploadMessages(), ['category' => 'Kind']);

        if ($po->stage === 'cancelled') {
            return back()->withNotify([['error', 'This PO is cancelled.']]);
        }

        $n = Attachments::save($request->file('files'), 'factorypo', $po->id, $request->input('category'), null, $this->me()->id);
        Portal::tellStaff($this->me()->id, Portal::partyName($this->me()) . ' sent ' . $n . ' ' . strtolower($request->input('category')) . ' file(s) for PO ' . $po->code,
            urlPath('admin.factorypo.show', $po->id) . '#attachments');

        return back()->withNotify([[$n ? 'success' : 'error', $n ? 'File sent.' : 'No file was taken.']]);
    }

    public function inspections()
    {
        $inspections = DB::table('inspections as i')->whereNull('i.deleted_at')->where('i.factory_id', $this->me()->id)->whereNotNull('i.finished_at')
            ->leftJoin('orders as o', 'o.id', '=', 'i.order_id')->orderByDesc('i.inspected_on')
            ->paginate(20, ['i.code', 'o.oid', 'i.type', 'i.inspected_on', 'i.lot_qty', 'i.sample_qty', 'i.critical', 'i.major', 'i.minor', 'i.result']);

        return view('user.portal.factory.inspections', ['title' => 'QC Results'] + compact('inspections'));
    }
}
