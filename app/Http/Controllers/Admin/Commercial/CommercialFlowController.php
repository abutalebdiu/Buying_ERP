<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Models\Commercial\CommercialInvoice;
use App\Models\Commercial\PackingList;
use App\Models\Commercial\ProformaInvoice;
use App\Models\Commercial\Shipment;
use App\Support\Export;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Export documents, EXP & customs (design 7.9): marking a shipment shipped (the EXP clock starts on
 * the B/L date, D07) or cancelled, making a commercial invoice final, filling a shipment's document
 * checklist, the printed PI, invoice and packing list (in English, D09), and the Export Desk.
 */
class CommercialFlowController extends Controller
{
    protected function run(callable $step, string|\Closure $ok, $record, array $after)
    {
        try {
            $result = $step();
        } catch (ValidationException $e) {
            return back()->withNotify([['error', collect($e->errors())->flatten()->first()]]);
        }
        Audit::record('updated', $record, ['stage' => $record->stage ?? null], $after);

        return back()->withNotify([['success', $ok instanceof \Closure ? $ok($result) : $ok]]);
    }

    public function ship(Shipment $shipment)
    {
        return $this->run(fn () => Export::ship($shipment->id), __('Shipment :code marked shipped. The EXP deadlines now count from the B/L date.', ['code' => $shipment->code]), $shipment, ['stage' => 'shipped']);
    }

    public function cancelShipment(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'min:10', 'max:500']], [], ['cancel_reason' => __('reason')]);

        return $this->run(fn () => Export::cancel($shipment->id, $data['cancel_reason']), __('Shipment :code cancelled.', ['code' => $shipment->code]), $shipment, ['stage' => 'cancelled', 'reason' => $data['cancel_reason']]);
    }

    public function finalizeCi(CommercialInvoice $commercialinvoice)
    {
        return $this->run(fn () => Export::finalizeCi($commercialinvoice->id), __('Invoice :code is final. It is now fixed and can take an EXP form.', ['code' => $commercialinvoice->code]), $commercialinvoice, ['stage' => 'final']);
    }

    public function fillChecklist(Shipment $shipment)
    {
        return $this->run(fn () => Export::fillChecklist($shipment->id), fn ($n) => $n
            ? __(':n documents added to the checklist.', ['n' => $n])
            : __('The checklist already has every standard document for this shipment.'), $shipment, ['checklist' => 'filled']);
    }

    /* ------------------------------------------------------------------ */
    /*  Printed documents (English, D09)                                    */
    /* ------------------------------------------------------------------ */

    protected function company(): object
    {
        $gs = gs();

        return (object) [
            'name' => $gs->site_name ?? config('app.name'),
            'address' => $gs->address ?? '',
            'phone' => $gs->phone ?? '',
        ];
    }

    protected function party($id): ?object
    {
        $party = $id ? DB::table('users as u')->leftJoin('countries as c', 'c.id', '=', 'u.country_id')->where('u.id', $id)
            ->first(['u.id', 'u.name', 'u.company_name', 'u.code', 'u.address', 'c.name as country']) : null;
        if ($party) {
            $party->address = $this->addressText($party->address);
        }

        return $party;
    }

    /** users.address is stored as JSON (the User model casts it to an object); print it as one line. */
    protected function addressText($raw): string
    {
        if ($raw === null || $raw === '') {
            return '';
        }
        $value = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return (string) $raw;
        }
        if (is_array($value)) {
            return implode(', ', array_filter(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $value), fn ($v) => $v !== ''));
        }

        return trim((string) $value);
    }

    public function printPi(ProformaInvoice $proformainvoice)
    {
        $pi = $proformainvoice;
        $lines = DB::table('order_details as d')->leftJoin('styles as s', 's.id', '=', 'd.style_id')
            ->leftJoin('products as p', 'p.id', '=', 'd.product_id')->leftJoin('colors as c', 'c.id', '=', 'd.color_id')
            ->leftJoin('hs_codes as h', 'h.id', '=', DB::raw('coalesce(s.hs_code_id, p.hs_code_id)'))
            ->whereNull('d.deleted_at')->where('d.order_id', $pi->order_id)->orderBy('d.id')
            ->get(['s.style_no', 'p.name', 'c.name as color', 'h.code as hs', 'd.qty', 'd.price']);

        return view('admin.commercial.print.pi', [
            'pi' => $pi, 'lines' => $lines, 'company' => $this->company(), 'buyer' => $this->party($pi->buyer_id),
            'order' => DB::table('orders')->where('id', $pi->order_id)->first(),
            'currency' => Export::currencyCode($pi->currency_id),
            'incoterm' => $pi->incoterm_id ? DB::table('incoterms')->where('id', $pi->incoterm_id)->value('code') : null,
            'term' => $pi->payment_term_id ? DB::table('payment_terms')->where('id', $pi->payment_term_id)->value('name') : null,
        ]);
    }

    public function printCi(CommercialInvoice $commercialinvoice)
    {
        $ci = $commercialinvoice;
        $shipment = DB::table('shipments')->where('id', $ci->shipment_id)->first();

        return view('admin.commercial.print.ci', [
            'ci' => $ci, 'shipment' => $shipment, 'company' => $this->company(), 'buyer' => $this->party($ci->buyer_id),
            'lines' => DB::table('ci_lines as l')->leftJoin('hs_codes as h', 'h.id', '=', 'l.hs_code_id')->leftJoin('uoms as u', 'u.id', '=', 'l.uom_id')
                ->where('l.commercial_invoice_id', $ci->id)->orderBy('l.id')->get(['l.description', 'h.code as hs', 'u.name as uom', 'l.qty', 'l.unit_price', 'l.amount']),
            'currency' => Export::currencyCode($ci->currency_id),
            'ports' => $shipment ? DB::table('ports')->whereIn('id', [$shipment->loading_port_id, $shipment->discharge_port_id])->pluck('name', 'id') : collect(),
            'incoterm' => $shipment?->incoterm_id ? DB::table('incoterms')->where('id', $shipment->incoterm_id)->value('code') : null,
            'lc' => $ci->lc_id ? DB::table('lcs')->where('id', $ci->lc_id)->first() : null,
            'contract' => $ci->sales_contract_id ? DB::table('sales_contracts')->where('id', $ci->sales_contract_id)->first(['code', 'contract_on']) : null,
            'exp' => DB::table('exp_forms')->whereNull('deleted_at')->where('commercial_invoice_id', $ci->id)->first(['exp_no', 'issued_on']),
        ]);
    }

    public function printPl(PackingList $packinglist)
    {
        $pl = $packinglist;
        $shipment = DB::table('shipments')->where('id', $pl->shipment_id)->first();
        $cartons = DB::table('cartons as c')->leftJoin('order_details as d', 'd.id', '=', 'c.order_detail_id')
            ->leftJoin('styles as s', 's.id', '=', 'd.style_id')->leftJoin('products as p', 'p.id', '=', 'd.product_id')
            ->leftJoin('colors as k', 'k.id', '=', 'c.color_id')
            ->where('c.packing_list_id', $pl->id)->orderBy('c.carton_from')
            ->get(['c.*', 's.style_no', 'p.name as product', 'k.name as color']);

        return view('admin.commercial.print.pl', [
            'pl' => $pl, 'shipment' => $shipment, 'cartons' => $cartons, 'company' => $this->company(),
            'buyer' => $this->party($shipment?->buyer_id),
            'ci' => $pl->commercial_invoice_id ? DB::table('commercial_invoices')->where('id', $pl->commercial_invoice_id)->first(['code', 'ci_date']) : null,
            'ports' => $shipment ? DB::table('ports')->whereIn('id', [$shipment->loading_port_id, $shipment->discharge_port_id])->pluck('name', 'id') : collect(),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  Export Desk                                                         */
    /* ------------------------------------------------------------------ */

    /**
     * What needs doing on exports: EXP forms to hand to the bank, export money that is due, permits
     * that run out within 30 days, and shipments still missing documents.
     */
    public function desk()
    {
        $exps = DB::table('exp_forms as e')->whereNull('e.deleted_at')
            ->leftJoin('shipments as s', 's.id', '=', 'e.shipment_id')->leftJoin('commercial_invoices as c', 'c.id', '=', 'e.commercial_invoice_id')
            ->leftJoin('users as b', 'b.id', '=', 's.buyer_id')->leftJoin('currencies as cur', 'cur.id', '=', 'e.currency_id')
            ->orderBy('e.submit_due_on')
            ->get(['e.*', 's.code as shipment_code', 's.business_model', 'c.code as ci_code', DB::raw('coalesce(b.code, b.company_name, b.name) as buyer'), 'cur.code as currency'])
            ->map(function ($e) {
                [$key, $label, $color, $days] = Export::expState($e);
                $e->state = $key;
                $e->state_label = $label;
                $e->state_color = $color;
                $e->days = $days;
                $e->realized = Export::realized($e->commercial_invoice_id);

                return $e;
            });
        $toSubmit = $exps->whereIn('state', ['overdue', 'due_soon', 'open'])->sortBy('days')->values();
        $money = $exps->whereIn('state', ['repatriation_overdue', 'repatriation_due', 'submitted'])->sortBy(fn ($e) => $e->repatriation_due_on)->values();

        $permits = DB::table('permits')->whereNull('deleted_at')->whereNotNull('expires_on')
            ->where('expires_on', '<=', now()->addDays(30)->toDateString())->orderBy('expires_on')->get()
            ->map(function ($p) {
                $p->days = (int) now()->startOfDay()->diffInDays(Carbon::parse($p->expires_on), false);
                $p->target = (new \App\Models\Commercial\Permit())->forceFill(['related_type' => $p->related_type, 'related_id' => $p->related_id])->target_label;

                return $p;
            });

        $shipments = DB::table('shipments as s')->whereNull('s.deleted_at')->where('s.stage', '!=', 'cancelled')
            ->leftJoin('users as b', 'b.id', '=', 's.buyer_id')
            ->orderByDesc('s.id')->limit(200)->get(['s.*', DB::raw('coalesce(b.code, b.company_name, b.name) as buyer')])
            ->map(function ($s) {
                $docs = Export::standardDocs($s);
                $listed = DB::table('doc_checklists')->whereNull('deleted_at')->where('shipment_id', $s->id)->get()->keyBy('doc_type');
                $missing = collect($docs)->merge($listed->where('required', 1)->keys())->unique()
                    ->reject(fn ($t) => Export::docInSystem($s, $t) || ! empty($listed[$t]?->ready_on))->values();
                $s->missing = $missing;
                $s->docs = count($docs);

                return $s;
            })->filter(fn ($s) => $s->missing->isNotEmpty())->values();

        $totals = (object) [
            'overdue' => $exps->where('state', 'overdue')->count(),
            'due_soon' => $exps->where('state', 'due_soon')->count(),
            'money_due' => $exps->whereIn('state', ['repatriation_overdue', 'repatriation_due'])->count(),
            'money_overdue' => $exps->where('state', 'repatriation_overdue')->count(),
            'permits' => $permits->count(),
            'shipments' => $shipments->count(),
            'drafts' => DB::table('shipments')->whereNull('deleted_at')->where('stage', 'draft')->count(),
        ];
        $pageTitle = __('Export Desk');

        return view('admin.commercial.desk', compact('toSubmit', 'money', 'permits', 'shipments', 'totals', 'pageTitle'));
    }
}
