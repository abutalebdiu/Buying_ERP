<?php

namespace App\Http\Controllers\User\Portal;

use App\Http\Controllers\Admin\Commercial\CommercialFlowController;
use App\Http\Controllers\Controller;
use App\Models\Commercial\CommercialInvoice;
use App\Models\Commercial\PackingList;
use App\Models\Sample\SampleComment;
use App\Support\Export;
use App\Support\Logistics;
use App\Support\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Buyer portal: the buyer's own orders, T&A, samples, shipments, papers and invoices.
 *
 * Read-only apart from one thing: the buyer may answer a sample (comment and approve / ask again /
 * reject). Prices shown are the buyer's own; factory prices, costing and commission rates never are,
 * and the factory's name only when the setting portal.buyer_sees_factory is on.
 */
class BuyerPortalController extends Controller
{
    private function me()
    {
        return auth()->user();
    }

    public function orders(Request $request)
    {
        $q = Portal::buyerOrders($this->me()->id)
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w->where('oid', 'like', '%' . $request->search . '%')
                ->orWhere('po_number', 'like', '%' . $request->search . '%')))
            ->when($request->filled('status'), fn ($q) => $q->where('order_status', $request->status));

        $orders = $q->latest('id')->paginate(20)->withQueryString();
        $ids = $orders->pluck('id')->all();
        $qty = DB::table('order_details')->whereNull('deleted_at')->whereIn('order_id', $ids)->groupBy('order_id')
            ->selectRaw('order_id, sum(qty) q, sum(qty * coalesce(buyer_price, price)) v, min(ship_on) first_ship')->get()->keyBy('order_id');
        $currencies = DB::table('currencies')->pluck('code', 'id');
        $statuses = Portal::buyerOrders($this->me()->id)->distinct()->orderBy('order_status')->pluck('order_status');

        return view('user.portal.buyer.orders', ['title' => 'My Orders'] + compact('orders', 'qty', 'currencies', 'statuses'));
    }

    public function order($id)
    {
        $order = Portal::buyerOrders($this->me()->id)->findOrFail((int) $id);
        $seesFactory = Portal::buyerSeesFactory();

        $lines = DB::table('order_details as d')->whereNull('d.deleted_at')->where('d.order_id', $order->id)
            ->leftJoin('styles as s', 's.id', '=', 'd.style_id')->leftJoin('products as p', 'p.id', '=', 'd.product_id')
            ->leftJoin('colors as c', 'c.id', '=', 'd.color_id')->leftJoin('users as f', 'f.id', '=', 'd.factory_id')
            ->orderBy('d.id')
            ->get(['d.id', 's.style_no', 's.description', 'p.name as product', 'c.name as color', 'd.qty', DB::raw('coalesce(d.buyer_price, d.price) as unit_price'),
                'd.ship_on', DB::raw('coalesce(f.company_name, f.name) as factory')]);
        $sizes = DB::table('order_size_breakdowns as b')->whereIn('b.order_detail_id', $lines->pluck('id'))
            ->leftJoin('colors as c', 'c.id', '=', 'b.color_id')->leftJoin('sizes as z', 'z.id', '=', 'b.size_id')
            ->orderBy('z.id')->get(['b.order_detail_id', 'c.name as color', 'z.name as size', 'b.qty'])->groupBy('order_detail_id');
        $deliveries = DB::table('order_deliveries')->whereNull('deleted_at')->where('order_id', $order->id)->orderBy('ex_factory_on')->get();
        $tasks = DB::table('ta_tasks')->whereNull('deleted_at')->where('order_id', $order->id)->orderBy('planned_on')
            ->get(['name', 'planned_on', 'actual_on']);
        $shipments = Portal::buyerShipments($this->me()->id)
            ->whereIn('id', DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')->where('d.order_id', $order->id)->select('l.shipment_id'))
            ->orderBy('etd')->get(['id', 'code', 'ship_mode', 'etd', 'eta', 'stage']);
        $inspections = DB::table('inspections')->whereNull('deleted_at')->where('order_id', $order->id)->whereNotNull('finished_at')
            ->orderBy('inspected_on')->get(['code', 'type', 'inspected_on', 'lot_qty', 'result']);
        $files = Portal::files('ordermerch', [$order->id]);

        return view('user.portal.buyer.order', [
            'title' => 'Order',
            'currency' => Export::currencyCode($order->currency_id),
            'incoterm' => $order->incoterm_id ? DB::table('incoterms')->where('id', $order->incoterm_id)->value('code') : null,
            'ports' => DB::table('ports')->whereIn('id', array_filter([$order->loading_port_id, $order->destination_port_id]))->pluck('name', 'id'),
        ] + compact('order', 'lines', 'sizes', 'deliveries', 'tasks', 'shipments', 'inspections', 'files', 'seesFactory'));
    }

    public function samples(Request $request)
    {
        $samples = DB::table('samples as m')->whereNull('m.deleted_at')
            ->join('styles as s', 's.id', '=', 'm.style_id')->where('s.buyer_id', $this->me()->id)
            ->leftJoin('sample_types as t', 't.id', '=', 'm.sample_type_id')
            ->when($request->input('show') !== 'all', fn ($q) => $q->whereNotNull('m.sent_on'))
            ->orderByDesc('m.id')
            ->paginate(20, ['m.id', 'm.code', 's.style_no', 's.description', 't.name as type', 'm.qty', 'm.required_on', 'm.sent_on', 'm.courier', 'm.awb_no', 'm.result'])
            ->withQueryString();
        $comments = DB::table('sample_comments')->whereIn('sample_id', collect($samples->items())->pluck('id'))
            ->orderBy('id')->get()->groupBy('sample_id');
        $files = Portal::files('sample', collect($samples->items())->pluck('id')->all())->groupBy('attachable_id');

        return view('user.portal.buyer.samples', ['title' => 'Samples', 'results' => Portal::SAMPLE_RESULTS] + compact('samples', 'comments', 'files'));
    }

    public function answerSample(Request $request, $id)
    {
        $sample = DB::table('samples as m')->whereNull('m.deleted_at')->join('styles as s', 's.id', '=', 'm.style_id')
            ->where('s.buyer_id', $this->me()->id)->where('m.id', (int) $id)->first(['m.id', 'm.code', 'm.sent_on']);
        abort_unless($sample, 404);

        $data = $request->validate([
            'result' => ['required', Rule::in(array_keys(Portal::SAMPLE_RESULTS))],
            'comment' => ['nullable', 'string', 'max:2000', Rule::requiredIf(fn () => $request->input('result') !== 'approved')],
        ], ['comment.required' => 'Please say what to change.'], ['result' => 'Your answer', 'comment' => 'Comment']);

        if (! $sample->sent_on) {
            return back()->withNotify([['error', 'This sample has not been sent yet.']]);
        }

        DB::transaction(function () use ($sample, $data) {
            SampleComment::create(['sample_id' => $sample->id, 'commented_on' => now()->toDateString(), 'comment' => $data['comment'] ?? null,
                'result' => $data['result'], 'party_id' => $this->me()->id]);
            DB::table('samples')->where('id', $sample->id)->update(['result' => $data['result'], 'updated_at' => now()]);
        });
        Portal::tellStaff($this->me()->id, Portal::partyName($this->me()) . ' answered sample ' . $sample->code . ': ' . Portal::SAMPLE_RESULTS[$data['result'] ?? ''],
            urlPath('admin.sample.show', $sample->id));

        return back()->withNotify([['success', 'Thank you, your answer was sent.']]);
    }

    public function shipments()
    {
        $shipments = Portal::buyerShipments($this->me()->id)->orderByDesc('etd')->orderByDesc('id')->paginate(20);
        $ports = DB::table('ports')->pluck('name', 'id');

        return view('user.portal.buyer.shipments', ['title' => 'Shipments'] + compact('shipments', 'ports'));
    }

    public function shipment($id)
    {
        $shipment = Portal::buyerShipments($this->me()->id)->where('id', (int) $id)->first();
        abort_unless($shipment, 404);

        $lines = DB::table('shipment_lines as l')->where('l.shipment_id', $shipment->id)
            ->leftJoin('order_details as d', 'd.id', '=', 'l.order_detail_id')->leftJoin('orders as o', 'o.id', '=', 'd.order_id')
            ->leftJoin('styles as s', 's.id', '=', 'd.style_id')->leftJoin('colors as c', 'c.id', '=', 'd.color_id')
            ->orderBy('l.id')->get(['o.id as order_id', 'o.oid', 'o.po_number', 's.style_no', 'c.name as color', 'l.qty', 'l.cartons']);
        $events = DB::table('shipment_events')->whereNull('deleted_at')->where('shipment_id', $shipment->id)->orderBy('happened_at')->get()
            ->map(fn ($e) => (object) ['label' => Logistics::eventLabel($e->event), 'at' => $e->happened_at, 'location' => $e->location]);
        $cis = CommercialInvoice::query()->where('shipment_id', $shipment->id)->where('buyer_id', $this->me()->id)->where('stage', 'final')->get(['id', 'code', 'ci_date', 'total', 'currency_id']);
        $pls = PackingList::query()->where('shipment_id', $shipment->id)->get(['id', 'code', 'total_cartons', 'gross_kg', 'cbm']);
        $files = Portal::files('shipment', [$shipment->id])->concat(Portal::files('commercialinvoice', $cis->pluck('id')->all()));
        $ports = DB::table('ports')->whereIn('id', array_filter([$shipment->loading_port_id, $shipment->discharge_port_id]))->pluck('name', 'id');

        return view('user.portal.buyer.shipment', ['title' => 'Shipment'] + compact('shipment', 'lines', 'events', 'cis', 'pls', 'files', 'ports'));
    }

    public function invoices()
    {
        $me = $this->me()->id;
        $cis = DB::table('commercial_invoices as i')->whereNull('i.deleted_at')->where('i.buyer_id', $me)->where('i.stage', 'final')
            ->leftJoin('shipments as s', 's.id', '=', 'i.shipment_id')->leftJoin('currencies as c', 'c.id', '=', 'i.currency_id')
            ->orderByDesc('i.ci_date')->limit(200)->get(['i.id', 'i.code', 'i.ci_date', 'i.total', 'c.code as currency', 's.id as shipment_id', 's.code as shipment']);
        $commission = DB::table('commission_invoices as i')->whereNull('i.deleted_at')->where('i.payer_id', $me)
            ->leftJoin('currencies as c', 'c.id', '=', 'i.currency_id')->leftJoin('orders as o', 'o.id', '=', 'i.order_id')
            ->orderByDesc('i.invoice_on')->limit(200)->get(['i.code', 'i.invoice_on', 'i.due_on', 'i.amount', 'i.received_amount', 'c.code as currency', 'o.oid']);

        return view('user.portal.buyer.invoices', ['title' => 'Invoices'] + compact('cis', 'commission'));
    }

    public function printCi($id)
    {
        $ci = CommercialInvoice::query()->where('buyer_id', $this->me()->id)->where('stage', 'final')->findOrFail((int) $id);
        abort_unless(Portal::buyerShipments($this->me()->id)->where('id', $ci->shipment_id)->exists(), 404);

        return app(CommercialFlowController::class)->printCi($ci);
    }

    public function printPl($id)
    {
        $pl = PackingList::query()->findOrFail((int) $id);
        abort_unless(Portal::buyerShipments($this->me()->id)->where('id', $pl->shipment_id)->exists(), 404);

        return app(CommercialFlowController::class)->printPl($pl);
    }
}
