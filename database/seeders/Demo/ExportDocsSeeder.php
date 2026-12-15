<?php

namespace Database\Seeders\Demo;

use App\Models\Commercial\Carton;
use App\Models\Commercial\CiLine;
use App\Models\Commercial\CommercialInvoice;
use App\Models\Commercial\CooRecord;
use App\Models\Commercial\DocChecklist;
use App\Models\Commercial\ExpForm;
use App\Models\Commercial\ExportDeclaration;
use App\Models\Commercial\PackingList;
use App\Models\Commercial\Permit;
use App\Models\Commercial\ProformaInvoice;
use App\Models\Commercial\SalesContract;
use App\Models\Commercial\SalesContractOrder;
use App\Models\Commercial\Shipment;
use App\Models\Commercial\ShipmentLine;
use App\Models\Commercial\ShippingInstruction;
use App\Support\Export;
use Illuminate\Support\Facades\DB;

/**
 * The paper side of the stage (planned onto ExportLcSeeder's timeline): company permits, proforma invoices, sales
 * contracts for the TT orders, and for each of the six shipped orders the shipment with its lines, shipping instruction,
 * final commercial invoice, packing list with cartons, certificates of origin, EXP form, bill of export and document
 * checklist. O07, O08 and O11 (first drop) get a draft shipment, the earliest status, with a forwarder booking.
 */
class ExportDocsSeeder
{
    /** Per shipped order: forwarder, C&F agent, vessel, voyage, house B/L, transit days, EXP and bill of export numbers, EXP days to bank, certificates. */
    public const SHIP = [
        'O01' => ['fwd' => 'FWD-BEN', 'cnf' => 'CNF-RAH', 'vessel' => 'MV Bay Explorer', 'voy' => '047E', 'bl' => 'BFF/CGP/26/04417', 'transit' => 26, 'exp' => 'EXP-BCB-26-004871', 'boe' => 'C-318841/2026',
            'sub' => 4, 'origin' => 0, 'coo' => [['gsp_form_a', 'GSP-A-BD-26-041873', 'Export Promotion Bureau, Dhaka']]],
        'O02' => ['fwd' => 'FWD-OCE', 'cnf' => 'CNF-CSC', 'vessel' => 'MV Harbour Crest', 'voy' => '112E', 'bl' => 'OLB/CGP/26/03802', 'transit' => 29, 'exp' => 'EXP-BCB-26-004902', 'boe' => 'C-319507/2026',
            'sub' => 6, 'origin' => 1, 'coo' => [['rex', 'BDREXA1187045', 'Padma Knit Composite Ltd (registered exporter)']]],
        'O03' => ['fwd' => 'FWD-BEN', 'cnf' => 'CNF-RAH', 'vessel' => 'MV Lagoon Star', 'voy' => '063E', 'bl' => 'BFF/CGP/26/04583', 'transit' => 28, 'exp' => 'EXP-BCB-26-004951', 'boe' => 'C-320118/2026',
            'sub' => 16, 'origin' => 1, 'coo' => [['rex', 'BDREXA1187045', 'Padma Knit Composite Ltd (registered exporter)']]],
        'O04' => ['fwd' => 'FWD-OCE', 'cnf' => 'CNF-CSC', 'vessel' => 'MV Nordic Pioneer', 'voy' => '031E', 'bl' => 'OLB/CGP/26/03957', 'transit' => 38, 'exp' => 'EXP-BCB-26-005108', 'boe' => 'C-322764/2026',
            'sub' => 5, 'origin' => 1, 'coo' => [['rex', 'BDREXA2055612', 'Surma Apparels Ltd (registered exporter)']]],
        'O05' => ['fwd' => 'FWD-BEN', 'cnf' => 'CNF-RAH', 'vessel' => 'MV Atlantic Meridian', 'voy' => '019E', 'bl' => 'BFF/CGP/26/04702', 'transit' => 40, 'exp' => 'EXP-BCB-26-005164', 'boe' => 'C-323410/2026',
            'sub' => 9, 'origin' => 0, 'coo' => []],
        'O06' => ['fwd' => 'FWD-OCE', 'cnf' => 'CNF-CSC', 'vessel' => 'MV Elbe Voyager', 'voy' => '052E', 'bl' => 'OLB/CGP/26/04066', 'transit' => 37, 'exp' => 'EXP-BCB-26-005230', 'boe' => 'C-324096/2026',
            'sub' => 3, 'origin' => 1, 'coo' => [['coo', 'DCCI/CO/26/081447', 'Dhaka Chamber of Commerce & Industry'], ['rex', 'BDREXA2055612', 'Surma Apparels Ltd (registered exporter)']]],
    ];

    /** Shipments that are only planned (draft shipment, forwarder booking): forwarder, transit days, whether the booking is confirmed. */
    public const PLANNED = [
        'O07' => ['fwd' => 'FWD-OCE', 'transit' => 27, 'confirmed' => true, 'vessel' => 'MV Meridian Harmony', 'voy' => '008E', 'booked' => '2026-12-11', 'prep' => '2026-12-10'],
        'O08' => ['fwd' => 'FWD-BEN', 'transit' => 28, 'confirmed' => false, 'vessel' => null, 'voy' => null, 'booked' => '2026-12-14', 'prep' => '2026-12-12'],
        'O11' => ['fwd' => 'FWD-OCE', 'transit' => 40, 'confirmed' => true, 'vessel' => 'MV Nordic Dawn', 'voy' => '044E', 'booked' => '2026-12-08', 'prep' => '2026-12-05'],
    ];

    /** Orders with a sales contract (TT orders): order key => contract key. */
    private const CONTRACT_OF = ['O03' => 'SC1', 'O09' => 'SC1', 'O05' => 'SC2', 'O15' => 'SC3', 'O20' => 'SC4'];

    public function register(ExportLcSeeder $s): void
    {
        $this->permits($s);
        $this->proformas($s);
        $this->contracts($s);
        $logistics = new LogisticsSeeder();
        foreach (array_keys(self::SHIP) as $key) {
            $this->shipped($s, $key);
            $logistics->shipped($s, $key, self::SHIP[$key]);
        }
        foreach (array_keys(self::PLANNED) as $key) {
            $this->planned($s, $key);
            $logistics->planned($s, $key, self::PLANNED[$key]);
        }
    }

    // ------------------------------------------------------------------ company licences

    private function permits(ExportLcSeeder $s): void
    {
        // Company licences. The company is not a bonded exporter, so there is no UD / UP and no bond licence here.
        $rows = [
            ['erc', 'ERC/CTG/0182766', '2026-07-01', '2027-06-30', '2026-10-15'],
            ['irc', 'IRC/DHK/0094411', '2026-01-01', '2026-12-31', '2026-10-15'],
            ['epb', 'DCCI-M-00417', '2025-01-12', '2027-01-11', '2026-10-15'],
        ];
        foreach ($rows as [$type, $no, $from, $to, $on]) {
            $s->at($on, 10, fn () => Permit::create(['permit_type' => $type, 'number' => $no, 'related_type' => 'company', 'related_id' => null, 'issued_on' => $from, 'expires_on' => $to,
                'status' => 'Active', 'entry_id' => $s->admin('shamima')]));
        }
    }

    // ------------------------------------------------------------------ proforma invoices

    private function proformas(ExportLcSeeder $s): void
    {
        $keys = array_keys(Story::ORDERS);
        usort($keys, fn ($a, $b) => [Story::ORDERS[$a]['date'], $a] <=> [Story::ORDERS[$b]['date'], $b]);
        foreach ($keys as $key) {
            $def = Story::ORDERS[$key];
            if ($def['status'] === 'Draft') {
                continue; // a draft order has no documents yet (O17, O18, O19)
            }
            $date = Demo::day($def['date'], 1);
            $s->at($date, 10, function () use ($s, $key, $def, $date) {
                $o = $s->o[$key];
                $total = $s->orderValue($key);
                $note = 'Payment: ' . $s->termName($key) . '. FOB Chattogram. Ex-factory ' . date('d M Y', strtotime($def['ex'])) . '. Buyer PO ' . $def['po'] . '.';
                if ($key === 'O08') {
                    $total = round($total - 9100 * 0.30, 2); // the price the buyer first agreed; raised by 0.30 on 9 Nov (see the LC amendment)
                    $note .= ' Issued before the stone-wash price change.';
                }
                $pi = ProformaInvoice::create(['buyer_id' => $o->customer_id, 'order_id' => $o->id, 'pi_date' => $date, 'valid_until' => Demo::day($date, 30),
                    'currency_id' => $o->currency_id, 'exchange_rate' => $o->exchange_rate, 'total' => $total, 'incoterm_id' => $o->incoterm_id, 'payment_term_id' => $o->payment_term_id,
                    'remarks' => $note, 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
                $s->id['pi'][$key] = $pi->id;
            });
        }
        // The cancelled order's PI is closed with the reason.
        $s->at(Story::ORDERS['O20']['cancelled'], 30, function () use ($s) {
            $pi = ProformaInvoice::find($s->id['pi']['O20']);
            $pi->update(['status' => 'Inactive', 'edit_id' => $s->admin('farhana'), 'remarks' => trim($pi->remarks . ' CLOSED 30 Nov 2026: the buyer cancelled PO LS-PO-77251 after its retail forecast review; no shipment will follow.')]);
        });
    }

    // ------------------------------------------------------------------ sales contracts (TT orders)

    private function contracts(ExportLcSeeder $s): void
    {
        $defs = [
            // key, buyer short, orders [order key => date added], contract date, value, currency, expires, term, remarks
            'SC1' => ['BELLAVITA', ['O03' => '2026-10-19', 'O09' => '2026-10-30'], '2026-10-19', 175000, 'EUR', '2027-01-31', 'TT-30', 'Autumn-Winter 26 programme with Bellavita. TT 30 days after B/L date. Orders O03 and O09 sit on this contract.'],
            'SC2' => ['LONESTAR', ['O05' => '2026-10-22'], '2026-10-22', 178000, 'USD', '2027-01-15', 'TT-ADV30', 'Direct export of denim. 30% advance (USD 53,400) received on 28 Oct 2026; 70% balance against documents by TT.'],
            'SC3' => ['LONESTAR', ['O15' => '2026-11-26'], '2026-11-26', 148800, 'USD', '2027-03-31', 'TT-ADV30', 'Women denim programme, commission-only (the buyer pays the factory). 30% advance (USD 44,640) noted: paid by the buyer to the factory on 8 Dec 2026, for tracking only.'],
            'SC4' => ['LONESTAR', ['O20' => '2026-11-14'], '2026-11-14', 35700, 'USD', '2027-02-28', 'TT-ADV30', 'Kids programme, commission-only.'],
        ];
        foreach ($defs as $ck => [$buyer, $orders, $on, $value, $cur, $exp, $term, $note]) {
            $s->at($on, 12, function () use ($s, $ck, $buyer, $orders, $on, $value, $cur, $exp, $term, $note) {
                $sc = SalesContract::create(['buyer_id' => $s->party('BUY-' . ['BELLAVITA' => 'BVA', 'LONESTAR' => 'LSO'][$buyer]), 'contract_on' => $on, 'currency_id' => $s->cur($cur),
                    'exchange_rate' => $s->rate($cur, $on), 'value' => $value, 'tolerance_pct' => 5, 'payment_term_id' => Demo::id('payment_terms', 'code', $term), 'expires_on' => $exp,
                    'remarks' => $note, 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
                $s->id['sc'][$ck] = $sc->id;
                foreach (array_keys($orders) as $k) {
                    $s->id['scOf'][$k] = $sc->id;
                }
            });
            foreach ($orders as $k => $addedOn) {
                $s->at($addedOn, 13, fn () => SalesContractOrder::create(['sales_contract_id' => $s->id['scOf'][$k], 'order_id' => $s->o[$k]->id, 'value' => $s->orderValue($k)]));
            }
        }
        $s->at(Story::ORDERS['O20']['cancelled'], 31, function () use ($s) {
            $sc = SalesContract::find($s->id['sc']['SC4']);
            $sc->update(['status' => 'Inactive', 'edit_id' => $s->admin('farhana'), 'remarks' => trim($sc->remarks . ' CLOSED 30 Nov 2026: buyer cancelled PO LS-PO-77251; the contract is void and nothing shipped.')]);
        });
    }

    // ------------------------------------------------------------------ a shipped order: shipment and every paper

    private function shipped(ExportLcSeeder $s, string $key): void
    {
        $spec = self::SHIP[$key];
        $d = $s->dates($key);
        $def = Story::ORDERS[$key];
        $pack = $s->pack($key);

        // The shipment (draft) with a line per order line.
        $s->at($d['prep'], 20, function () use ($s, $key, $spec, $d, $def, $pack) {
            $o = $s->o[$key];
            $port = DB::table('ports as p')->leftJoin('countries as c', 'c.id', '=', 'p.country_id')->where('p.id', $o->destination_port_id)->first(['p.name', 'c.name as country']);
            $remarks = match ($key) {
                'O01', 'O04' => 'Ex-factory slipped from ' . date('d M', strtotime($s->dl[$key]->first()->ex_factory_on)) . ' to ' . date('d M', strtotime($d['E'])) . ' (see T&A). Cargo went straight to the port and the line extended its cut-off.',
                'O02' => 'Commission-only order: the factory is the exporter of record; documents prepared by us and tracked here.',
                'O05' => 'Direct export: the company is the exporter. Ocean freight prepaid at the buyer\'s request, to be recharged.',
                'O06' => 'Padded jackets: two containers, loaded 5 days after ex-factory because of the vessel schedule.',
                default => null,
            };
            $sh = Shipment::create(['buyer_id' => $o->customer_id, 'factory_id' => $s->lines[$key]->first()->factory_id, 'business_model' => $o->business_model, 'ship_mode' => 'sea',
                'incoterm_id' => $o->incoterm_id, 'loading_port_id' => $o->loading_port_id, 'discharge_port_id' => $o->destination_port_id, 'destination' => trim($port->name . ', ' . $port->country, ', '),
                'forwarder_id' => $s->party($spec['fwd']), 'vessel' => $spec['vessel'], 'voyage' => $spec['voy'], 'ex_factory_on' => $d['E'], 'etd' => $d['S'],
                'eta' => Demo::day($d['S'], $spec['transit']), 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            $s->id['shipment'][$key] = $sh->id;
            foreach ($s->lines[$key] as $l) {
                ShipmentLine::create(['shipment_id' => $sh->id, 'order_detail_id' => $l->id, 'order_delivery_id' => $s->dl[$key]->firstWhere('order_detail_id', $l->id)?->id,
                    'qty' => $l->qty, 'cartons' => $pack['perLine'][$l->id]]);
            }
        });

        // Shipping instruction to the forwarder.
        $s->at($d['si'], 30, function () use ($s, $key, $pack) {
            $o = $s->o[$key];
            $buyer = DB::table('users')->where('id', $o->customer_id)->first(['company_name', 'address']);
            $addr = json_decode((string) $buyer->address, true);
            $styles = $s->lines[$key]->pluck('style_no')->unique()->implode(', ');
            ShippingInstruction::create(['shipment_id' => $s->id['shipment'][$key], 'sent_on' => $s->dates($key)['si'],
                'consignee' => $buyer->company_name . "\n" . (is_string($addr) ? $addr : implode(', ', (array) $addr)),
                'notify_party' => 'Same as consignee',
                'marks' => 'PO ' . Story::ORDERS[$key]['po'] . "\nSTYLE " . $styles . "\nC/NO. 1-" . $pack['cartons'] . "\nMADE IN BANGLADESH",
                'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
        });

        // Final commercial invoice and packing list with its cartons.
        $s->at($d['ci'], 40, function () use ($s, $key, $spec, $d, $pack) {
            $o = $s->o[$key];
            $cur = Story::ORDERS[$key]['cur'];
            $shId = $s->id['shipment'][$key];
            $lcId = $s->id['lcOf'][$key] ?? null;
            $scId = $s->id['scOf'][$key] ?? null;
            $ci = CommercialInvoice::create(['shipment_id' => $shId, 'lc_id' => $lcId, 'sales_contract_id' => $lcId ? null : $scId, 'ci_date' => $d['ci'], 'currency_id' => $o->currency_id,
                'exchange_rate' => $s->rate($cur, $d['ci']), 'remarks' => $this->ciNote($s, $key, $lcId, $scId), 'origin_statement' => $spec['origin'], 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            foreach ($s->lines[$key] as $l) {
                CiLine::create(['commercial_invoice_id' => $ci->id, 'order_detail_id' => $l->id, 'qty' => $l->qty, 'unit_price' => $l->price]);
            }
            $ci->refresh();
            // Made final by the MD (the maker is the commercial executive). Saved through the model so the journal posts.
            $s->as('karim', fn () => $ci->forceFill(['stage' => 'final', 'finalized_by' => $s->admin('karim'), 'finalized_at' => now()])->save());
            $s->id['ci'][$key] = $ci->id;

            $pl = PackingList::create(['shipment_id' => $shId, 'commercial_invoice_id' => $ci->id, 'remarks' => 'Export cartons 5-ply, ' . $this->poly($key) . ' Carton numbers run in size order per colour.',
                'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            foreach ($pack['rows'] as $r) {
                Carton::create(['packing_list_id' => $pl->id, 'carton_from' => $r['from'], 'carton_to' => $r['to'], 'order_detail_id' => $r['line'], 'size_ratio' => $r['size'] . ':' . $r['pcs'],
                    'pcs_per_carton' => $r['pcs'], 'net_kg' => $r['net'], 'gross_kg' => $r['gross'], 'dims' => $r['dims']]);
            }
            $s->id['pl'][$key] = $pl->id;
        });

        // Certificates of origin, EXP form, bill of export.
        $s->at($d['exp'], 45, function () use ($s, $key, $spec, $d) {
            $shId = $s->id['shipment'][$key];
            foreach ($spec['coo'] as [$type, $no, $by]) {
                CooRecord::create(['shipment_id' => $shId, 'type' => $type, 'number' => $no, 'issued_on' => $d['exp'], 'issued_by' => $by, 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            }
            $exp = ExpForm::create(['exp_no' => $spec['exp'], 'shipment_id' => $shId, 'commercial_invoice_id' => $s->id['ci'][$key], 'account_id' => 3, 'issued_on' => $d['exp'],
                'remarks' => 'Issued by the AD bank on the final invoice; full invoice value, commission not deducted.', 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            $s->id['exp'][$key] = $exp->id;
        });
        $s->at($d['boe'], 47, function () use ($s, $key, $spec, $d) {
            $ci = DB::table('commercial_invoices')->where('id', $s->id['ci'][$key])->first(['total', 'exchange_rate']);
            ExportDeclaration::create(['shipment_id' => $s->id['shipment'][$key], 'number' => $spec['boe'], 'declared_on' => $d['boe'], 'customs_station' => 'ctg_port',
                'cnf_agent_id' => $s->party($spec['cnf']), 'assessed_value' => round((float) $ci->total * (float) $ci->exchange_rate, 4), 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
        });

        // The B/L is out: the shipment is marked shipped and the EXP clock starts.
        $s->at($d['S'], 60, function () use ($s, $key, $spec, $d) {
            $sh = Shipment::find($s->id['shipment'][$key]);
            $sh->update(['bl_no' => $spec['bl'], 'bl_date' => $d['S'], 'edit_id' => $s->admin('shamima')]);
            $s->as('shamima', fn () => Export::ship($sh->id));
        });

        // Document checklist, once the B/L has come back.
        $s->at(Demo::day($d['S'], 1), 55, function () use ($s, $key, $spec, $d) {
            $shId = $s->id['shipment'][$key];
            $lc = ($s->id['lcOf'][$key] ?? null) !== null;
            $ready = ['commercial_invoice' => $d['ci'], 'packing_list' => $d['ci'], 'bill_of_lading' => Demo::day($d['S'], 1), 'certificate_of_origin' => $d['exp'], 'exp_form' => $d['exp'],
                'bill_of_export' => $d['boe'], 'inspection_certificate' => (string) DB::table('ta_tasks')->where('order_id', $s->o[$key]->id)->where('name', 'Final inspection')->value('actual_on')];
            if ($lc) {
                $ready += ['bill_of_exchange' => Demo::day($d['S'], 1), 'beneficiary_certificate' => Demo::day($d['S'], 1)];
            }
            foreach ($ready as $type => $on) {
                $pending = ($key === 'O05' && $type === 'certificate_of_origin');
                DocChecklist::create(['shipment_id' => $shId, 'doc_type' => $type, 'required' => 1, 'ready_on' => $pending ? null : $on,
                    'remarks' => $pending ? 'Chamber stamp awaited: scan emailed to the buyer, original to follow by courier.' : null, 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            }
        });

        // EXP handed to the AD bank with the shipping documents.
        if ($spec['sub'] !== null) {
            $submit = Demo::day($d['S'], $spec['sub']);
            $s->at($submit, 80, function () use ($s, $key, $spec, $d, $submit) {
                $exp = ExpForm::find($s->id['exp'][$key]);
                $late = $submit > $exp->submit_due_on->toDateString();
                $exp->update(['submitted_on' => $submit, 'edit_id' => $s->admin('shamima'), 'remarks' => trim($exp->remarks . ($late
                    ? ' Handed to the bank ' . (int) round((strtotime($submit) - strtotime($exp->submit_due_on->toDateString())) / 86400) . ' days after the 14-day limit: the buyer\'s stamped invoice copy came late; the bank noted it.' : ''))]);
            });
        }
    }

    private function poly(string $key): string
    {
        return in_array($key, ['O04', 'O06'], true) ? 'each piece flat-packed in a polybag.' : 'each piece folded in a polybag.';
    }

    private function ciNote(ExportLcSeeder $s, string $key, ?int $lcId, ?int $scId): string
    {
        $d = $s->dates($key);
        if ($lcId) {
            $lc = DB::table('lcs')->where('id', $lcId)->first();
            $term = DB::table('payment_terms')->where('id', $s->o[$key]->payment_term_id)->first();
            if ($lc->usance_days) {
                return 'Drawn under LC ' . $lc->lc_no . ', usance ' . $lc->usance_days . ' days from B/L date. Payment due ' . date('d M Y', strtotime(Demo::day($d['S'], (int) $lc->usance_days))) . ' (' . $term->code . ').';
            }

            return 'Drawn under LC ' . $lc->lc_no . ', payable at sight against compliant documents (' . $term->code . ').';
        }
        $sc = DB::table('sales_contracts')->where('id', $scId)->first();
        $term = DB::table('payment_terms')->where('id', $s->o[$key]->payment_term_id)->first();
        if ($term->code === 'TT-30') {
            return 'Sales contract ' . $sc->code . '. TT 30 days after B/L date, due ' . date('d M Y', strtotime(Demo::day($d['S'], 30))) . '.';
        }

        return 'Sales contract ' . $sc->code . '. 30% advance received before shipment; 70% balance by TT against documents, due on presentation (' . date('d M Y', strtotime(Demo::day($d['S'], 10))) . ').';
    }

    // ------------------------------------------------------------------ planned shipments (draft, with a booking)

    private function planned(ExportLcSeeder $s, string $key): void
    {
        $spec = self::PLANNED[$key];
        $s->at($spec['prep'], 20, function () use ($s, $key, $spec) {
            $o = $s->o[$key];
            $first = $s->dl[$key]->sortBy('ex_factory_on')->first();
            $drop = $s->dl[$key]->where('ex_factory_on', $first->ex_factory_on)->values();
            $port = DB::table('ports as p')->leftJoin('countries as c', 'c.id', '=', 'p.country_id')->where('p.id', $o->destination_port_id)->first(['p.name', 'c.name as country']);
            $qtyByLine = $drop->pluck('qty', 'order_detail_id')->map(fn ($q) => (float) $q)->all();
            $est = $s->estimate($key, $qtyByLine);
            $sh = Shipment::create(['buyer_id' => $o->customer_id, 'factory_id' => $s->lines[$key]->first()->factory_id, 'business_model' => $o->business_model, 'ship_mode' => 'sea',
                'incoterm_id' => $o->incoterm_id, 'loading_port_id' => $o->loading_port_id, 'discharge_port_id' => $o->destination_port_id, 'destination' => trim($port->name . ', ' . $port->country, ', '),
                'forwarder_id' => $s->party($spec['fwd']), 'ex_factory_on' => $first->ex_factory_on, 'etd' => $first->etd, 'eta' => Demo::day($first->etd, $spec['transit']),
                'remarks' => 'Planned shipment' . ($key === 'O11' ? ' (first drop of two)' : '') . '; lines are as ordered, cartons are estimates until packing. Ex-factory ' . date('d M Y', strtotime($first->ex_factory_on)) . '.',
                'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            $s->id['shipment'][$key] = $sh->id;
            foreach ($drop as $dlv) {
                ShipmentLine::create(['shipment_id' => $sh->id, 'order_detail_id' => $dlv->order_detail_id, 'order_delivery_id' => $dlv->id, 'qty' => $dlv->qty, 'cartons' => $est['perLine'][$dlv->order_detail_id] ?? null]);
            }
            $s->id['planned_cbm'][$key] = $est['cbm'];
            if ($key === 'O07') {
                // The checklist for the documents this shipment will need, none ready yet.
                foreach (['commercial_invoice', 'packing_list', 'bill_of_lading', 'certificate_of_origin', 'exp_form', 'bill_of_export', 'bill_of_exchange', 'beneficiary_certificate', 'inspection_certificate'] as $type) {
                    DocChecklist::create(['shipment_id' => $sh->id, 'doc_type' => $type, 'required' => 1, 'ready_on' => null, 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
                }
            }
        });
    }
}
