<?php

namespace Database\Seeders\Demo;

use App\Models\Lc\BankFacility;
use App\Models\Lc\BtbAcceptance;
use App\Models\Lc\BtbLc;
use App\Models\Lc\Discrepancy;
use App\Models\Lc\ExportLoan;
use App\Models\Lc\Lc;
use App\Models\Lc\LcAmendment;
use App\Models\Lc\LcDocumentSubmission;
use App\Models\Lc\LcOrder;
use Illuminate\Support\Facades\DB;

/**
 * The banking side of the stage (planned onto ExportLcSeeder's timeline): bank limits, the buyers' LCs with their orders and
 * amendments, back-to-back LCs with the supplier bills accepted under them, documents handed to the bank with their
 * discrepancies, and one packing credit.
 *
 * Own LCs (pass-through and direct orders) carry our bank account as lien; the commission-only orders' LCs are the factory's,
 * kept for tracking. The company is not a bonded exporter (setting lc.bonded_exporter = 0), so the screens would refuse a new own
 * back-to-back LC or packing credit; the two own BTB LCs and the packing credit are written through the models and stay editable.
 */
class LcSeeder
{
    /** Limits sanctioned by the banks before the period: [bank code, type, currency, limit, account id, valid until, remarks]. */
    private const FACILITIES = [
        'F1' => ['BNK-BCB', 'pc', 'USD', 400000, 3, '2027-09-30', 'Packing credit against export LCs, 120 days, interest 6.5%.'],
        'F2' => ['BNK-BCB', 'edf', 'USD', 250000, 3, '2027-06-30', 'Export Development Fund line for imported inputs (Bangladesh Bank scheme).'],
        'F3' => ['BNK-BCB', 'btb', 'BDT', 60000000, 5, '2027-03-31', 'Back-to-back LC limit, 10% cash margin kept in the BTB margin account.'],
        'F4' => ['BNK-BCB', 'fbp', 'USD', 500000, 3, '2027-09-30', 'Foreign bill purchase against accepted export documents.'],
        'F5' => ['BNK-DTB', 'od', 'BDT', 15000000, 2, '2027-04-30', 'Overdraft on the current account, renewed each April.'],
        'F6' => ['BNK-DTB', 'cc', 'BDT', 25000000, 2, '2027-12-31', 'Cash credit against the export receivables.'],
        'F7' => ['BNK-RVB', 'edf', 'USD', 200000, 4, '2027-03-31', 'Second EDF line, ERQ account bank.'],
    ];

    /**
     * The LCs. orders = order keys on the LC; own = in our books (lien account 3) or tracked for the factory.
     * 'amount' is the LC amount where it differs from the orders; 'bank' the issuing bank (abroad).
     */
    private const LCS = [
        'L1' => ['no' => 'ANG-LC-26-30871', 'orders' => ['O01'], 'own' => true, 'kind' => 'export', 'type' => 'sight', 'issued' => '2026-10-22', 'ship' => '2026-11-22', 'exp' => '2026-12-15',
            'bank' => 'Anadolu Ticaret Bankasi A.S., Istanbul', 'partial' => 0, 'trans' => 1, 'remarks' => 'Advised through Bangla Commerce Bank PLC. Documents within 21 days of B/L, transport documents to show the notify party.'],
        'L2' => ['no' => 'THC/ILC/26/118204', 'orders' => ['O02'], 'own' => false, 'kind' => 'export', 'type' => 'sight', 'issued' => '2026-10-23', 'ship' => '2026-11-25', 'exp' => '2026-12-18', 'factory' => 'FAC-PKC',
            'bank' => 'Thames Mercantile Bank PLC, London', 'partial' => 0, 'trans' => 1, 'remarks' => 'Padma Knit Composite Ltd is the beneficiary; the LC is advised to its own bank. Commission-only order: we keep a copy to track shipment and our commission.'],
        'L3' => ['no' => 'NF-DC-2026-004417', 'orders' => ['O04'], 'own' => true, 'kind' => 'export', 'type' => 'sight', 'issued' => '2026-10-26', 'ship' => '2026-11-30', 'exp' => '2026-12-23',
            'bank' => 'Nordlys Handelsbank AB, Gothenburg', 'partial' => 0, 'trans' => 1, 'remarks' => 'Advised through Bangla Commerce Bank PLC. Needs a beneficiary certificate and a GSP-free origin statement.'],
        'L4' => ['no' => 'RHK-LC-26-5520', 'orders' => ['O06'], 'own' => true, 'kind' => 'export', 'type' => 'usance', 'usance' => 90, 'issued' => '2026-10-30', 'ship' => '2026-12-05', 'exp' => '2026-12-31',
            'bank' => 'Rheinische Handelsbank AG, Cologne', 'partial' => 0, 'trans' => 1, 'remarks' => 'Usance 90 days from B/L date, accepted by the issuing bank. Last shipment 5 December.'],
        'L5' => ['no' => 'LC-0032-26-0457', 'orders' => ['O07'], 'own' => true, 'kind' => 'export', 'type' => 'usance', 'usance' => 60, 'issued' => '2026-11-03', 'ship' => '2026-12-31', 'exp' => '2027-01-21',
            'bank' => 'Banco Iberia Comercial S.A., Madrid', 'partial' => 0, 'trans' => 1, 'remarks' => 'Usance 60 days from B/L date. Advised through Bangla Commerce Bank PLC.'],
        'L6' => ['no' => 'LC-0032-26-0463', 'orders' => ['O08'], 'own' => true, 'kind' => 'export', 'type' => 'usance', 'usance' => 60, 'issued' => '2026-11-06', 'ship' => '2027-01-20', 'exp' => '2027-02-10',
            'amount' => 151200, 'bank' => 'Banco Iberia Comercial S.A., Madrid', 'partial' => 0, 'trans' => 1, 'remarks' => 'Opened at the first agreed price (EUR 151,200); amended on 10 Nov for the stone-wash price change.'],
        'L7' => ['no' => 'THC/ILC/26/118977', 'orders' => ['O10'], 'own' => false, 'kind' => 'transferred', 'type' => 'sight', 'issued' => '2026-11-10', 'ship' => '2027-01-20', 'exp' => '2027-02-12', 'factory' => 'FAC-SAL',
            'bank' => 'Thames Mercantile Bank PLC, London', 'partial' => 0, 'trans' => 1, 'tol' => 7, 'remarks' => 'Transferred to Surma Apparels Ltd, the factory. Tolerance 7% (buyer\'s wording: "about"). Tracked only.'],
        'L8' => ['no' => 'NF-DC-2026-004602', 'orders' => ['O11'], 'own' => true, 'kind' => 'transferable', 'type' => 'sight', 'issued' => '2026-11-14', 'ship' => '2027-01-20', 'exp' => '2027-02-10',
            'bank' => 'Nordlys Handelsbank AB, Gothenburg', 'partial' => 1, 'trans' => 1, 'remarks' => 'Transferable; partial shipments allowed because the order goes in two drops (20 Dec and 5 Jan ex-factory).'],
        'L9' => ['no' => 'ANG-LC-26-31204', 'orders' => ['O12'], 'own' => true, 'kind' => 'export', 'type' => 'sight', 'issued' => '2026-11-17', 'ship' => '2027-01-25', 'exp' => '2027-02-15',
            'bank' => 'Anadolu Ticaret Bankasi A.S., Istanbul', 'partial' => 0, 'trans' => 1, 'remarks' => 'Direct export: the company is the exporter and beneficiary.'],
        'L10' => ['no' => 'RHK-LC-26-5688', 'orders' => ['O13', 'O14'], 'own' => true, 'kind' => 'export', 'type' => 'usance', 'usance' => 90, 'issued' => '2026-12-08', 'ship' => '2027-02-05', 'exp' => '2027-02-26',
            'bank' => 'Rheinische Handelsbank AG, Cologne', 'partial' => 1, 'trans' => 1, 'remarks' => 'One LC for the two January orders (RK-B-88390 and RK-B-88402); partial shipment allowed, usance 90 days.'],
        'L11' => ['no' => 'LC-0032-26-0521', 'orders' => ['O16'], 'own' => true, 'kind' => 'export', 'type' => 'usance', 'usance' => 60, 'issued' => '2026-12-11', 'ship' => '2027-02-20', 'exp' => '2027-03-13',
            'bank' => 'Banco Iberia Comercial S.A., Madrid', 'partial' => 0, 'trans' => 1, 'remarks' => 'Usance 60 days from B/L date.'],
    ];

    public function register(ExportLcSeeder $s): void
    {
        $this->facilities($s);
        foreach (array_keys(self::LCS) as $k) {
            $this->lc($s, $k);
        }
        $this->amendments($s);
        $this->btb($s);
        $this->submissions($s);
        $this->loan($s);
    }

    // ------------------------------------------------------------------ bank limits

    private function facilities(ExportLcSeeder $s): void
    {
        foreach (self::FACILITIES as $fk => [$bank, $type, $cur, $limit, $account, $until, $remarks]) {
            $s->at(Demo::FROM, 5, function () use ($s, $fk, $bank, $type, $cur, $limit, $account, $until, $remarks) {
                $rate = $s->rate($cur, Demo::FROM);
                $f = BankFacility::create(['bank_name' => DB::table('users')->where('code', $bank)->value('company_name'), 'account_id' => $account, 'facility_type' => $type, 'limit_amount' => $limit,
                    'currency_id' => $s->cur($cur), 'exchange_rate' => $rate, 'base_amount' => round($limit * $rate, 2), 'valid_until' => $until, 'remarks' => $remarks,
                    'status' => 'Active', 'entry_id' => $s->admin('rubel')]);
                $s->id['facility'][$fk] = $f->id;
            });
        }
    }

    // ------------------------------------------------------------------ the LCs

    private function lc(ExportLcSeeder $s, string $k): void
    {
        $c = self::LCS[$k];
        $s->at(Demo::day($c['issued'], 1), 8, function () use ($s, $k, $c) {
            $first = $c['orders'][0];
            $o = $s->o[$first];
            $cur = $s->currencyOf($first);
            $worth = array_sum(array_map(fn ($ok) => $s->orderValue($ok), $c['orders']));
            $amount = (float) ($c['amount'] ?? $worth);
            $commission = round(array_sum(array_map(fn ($ok) => $s->commissionOf($ok), $c['orders'])) * $amount / $worth, 2);
            $rate = $s->rate($cur, $c['issued']);
            $lc = Lc::create(['lc_no' => $c['no'], 'kind' => $c['kind'], 'is_own' => $c['own'] ? 1 : 0, 'buyer_id' => $o->customer_id,
                'beneficiary_id' => $c['own'] ? null : $s->party($c['factory']), 'issuing_bank' => $c['bank'], 'account_id' => $c['own'] ? 3 : null,
                'lc_type' => $c['type'], 'currency_id' => $o->currency_id, 'exchange_rate' => $rate, 'base_amount' => round($amount * $rate, 2), 'amount' => $amount,
                'freight_amount' => 0, 'insurance_amount' => 0, 'commission_amount' => $commission, 'tolerance_pct' => $c['tol'] ?? 5,
                'issued_on' => $c['issued'], 'expires_on' => $c['exp'], 'last_ship_on' => $c['ship'], 'presentation_days' => 21,
                'partial_allowed' => $c['partial'], 'transship_allowed' => $c['trans'], 'payment_term_id' => $o->payment_term_id, 'usance_days' => $c['usance'] ?? null,
                'remarks' => $c['remarks'], 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            $s->id['lc'][$k] = $lc->id;
            foreach ($c['orders'] as $ok) {
                LcOrder::create(['lc_id' => $lc->id, 'order_id' => $s->o[$ok]->id, 'value' => $c['amount'] ?? $s->orderValue($ok)]);
                $s->id['lcOf'][$ok] = $lc->id;
            }
        });
    }

    private function amendments(ExportLcSeeder $s): void
    {
        // L6: the buyer raised the price of the stone-washed lot, so the LC grows from EUR 151,200 to 153,930.
        $s->at('2026-11-10', 9, fn () => $s->id['amend']['L6'] = LcAmendment::create(['lc_id' => $s->id['lc']['L6'], 'amended_on' => '2026-11-10', 'new_amount' => 153930, 'new_expires_on' => null,
            'new_last_ship_on' => null, 'changes' => 'Amount increased from EUR 151,200.00 to EUR 153,930.00 for the stone-wash price change (+EUR 0.30 per piece on 9,100 pieces).'])->id);
        $s->at('2026-11-12', 9, function () use ($s) {
            LcAmendment::find($s->id['amend']['L6'])->update(['accepted_on' => '2026-11-12']);
            LcOrder::where('lc_id', $s->id['lc']['L6'])->first()->update(['value' => 153930]);
            $lc = Lc::find($s->id['lc']['L6']);
            $lc->update(['commission_amount' => $s->commissionOf('O08'), 'edit_id' => $s->admin('shamima'), 'remarks' => $lc->remarks . ' Amendment 1 accepted on 12 Nov 2026; the order now stands at the new price.']);
        });

        // L5: the vessel for the December shipment is tight, so the buyer extends the shipment and expiry dates (accepted).
        $s->at('2026-12-12', 9, fn () => $s->id['amend']['L5'] = LcAmendment::create(['lc_id' => $s->id['lc']['L5'], 'amended_on' => '2026-12-12', 'new_amount' => 0, 'new_expires_on' => '2027-02-05',
            'new_last_ship_on' => '2027-01-15', 'changes' => 'Latest shipment date extended from 31 Dec 2026 to 15 Jan 2027 and expiry from 21 Jan 2027 to 5 Feb 2027, at our request: space on the December vessels is short.'])->id);
        $s->at('2026-12-14', 9, fn () => LcAmendment::find($s->id['amend']['L5'])->update(['accepted_on' => '2026-12-14']));

        // L11: another extension is asked for and still waiting for the bank's reply (open).
        $s->at('2026-12-14', 9, fn () => $s->id['amend']['L11'] = LcAmendment::create(['lc_id' => $s->id['lc']['L11'], 'amended_on' => '2026-12-14', 'new_amount' => 0, 'new_expires_on' => '2027-03-18',
            'new_last_ship_on' => '2027-02-25', 'changes' => 'Buyer asked for the shipment date to move from 20 Feb to 25 Feb 2027 and expiry from 13 Mar to 18 Mar 2027 (fabric lead time). Not accepted yet; we have not agreed to it.'])->id);
    }

    // ------------------------------------------------------------------ back-to-back LCs and bills

    /** [btb no, master LC, supplier code, own, currency, amount, margin %, issued, usance days, expires, remarks, [bill, docs, accepted, amount, paid on, remarks]...] */
    private function btbDefs(): array
    {
        return [
            ['BTB-BCB-26-0115', 'L3', 'SUP-SUN', true, 'BDT', 5400000, 10, '2026-10-29', 40, '2027-01-31', 'Local fabric from Sundarban Fabrics Ltd for the Nordlys order (deemed-export back-to-back), usance 40 days.', [
                ['SFL/26/0891', '2026-11-02', '2026-11-03', 2700000, '2026-12-13', 'First lot of denim-look knit fabric. Paid on maturity from the BTB margin account.'],
                ['SFL/26/0934', '2026-11-09', '2026-11-10', 2700000, null, 'Second lot; matures on 20 Dec.'],
            ]],
            ['BTB-BCB-26-0121', 'L5', 'SUP-DHZ', true, 'BDT', 1850000, 10, '2026-11-12', 60, '2027-02-10', 'Zippers and buttons from Dhanshiri for the Iberia order, usance 60 days.', [
                ['DZB/26/0412', '2026-12-04', '2026-12-10', 1100000, null, 'Zippers; accepted by the bank on 10 Dec.'],
                ['DZB/26/0431', '2026-12-14', null, 750000, null, 'Buttons and rivets; documents received yesterday, bank acceptance awaited.'],
            ]],
            ['PKC-BTB-26-0042', 'L2', 'SUP-SUN', false, 'USD', 38500, 10, '2026-10-27', 90, '2027-01-26', 'The factory\'s back-to-back LC for fabric from Sundarban Fabrics, tracked only (the factory carries it).', [
                ['SFL/26/0875', '2026-11-10', '2026-11-12', 21000, null, 'First drawing, accepted.'],
                ['SFL/26/0928', '2026-11-24', '2026-11-26', 17500, null, 'Second drawing, accepted.'],
            ]],
            ['SAL-BTB-26-0017', 'L7', 'SUP-KUS', false, 'USD', 52000, 10, '2026-11-18', 90, '2027-02-17', 'The factory\'s back-to-back LC for thread and yarn from Kushiara, tracked only.', [
                ['KTY/26/0210', '2026-12-01', '2026-12-05', 30000, null, 'First drawing, accepted on 5 Dec.'],
            ]],
        ];
    }

    private function btb(ExportLcSeeder $s): void
    {
        foreach ($this->btbDefs() as $n => [$no, $master, $supplier, $own, $cur, $amount, $margin, $issued, $usance, $expires, $remarks, $bills]) {
            $s->at($issued, 9, function () use ($s, $no, $master, $supplier, $own, $cur, $amount, $margin, $issued, $usance, $expires, $remarks, $n) {
                $rate = $s->rate($cur, $issued);
                $b = BtbLc::create(['btb_no' => $no, 'master_lc_id' => $s->id['lc'][$master], 'supplier_id' => $s->party($supplier), 'account_id' => $own ? 5 : null,
                    'currency_id' => $s->cur($cur), 'exchange_rate' => $rate, 'base_amount' => round($amount * $rate, 2), 'amount' => $amount, 'margin_pct' => $margin,
                    'issued_on' => $issued, 'expires_on' => $expires, 'usance_days' => $usance, 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => $s->admin($own ? 'rubel' : 'shamima')]);
                $s->id['btb'][$n] = $b->id;
            });
            foreach ($bills as $i => [$bill, $docs, $accepted, $value, $paid, $note]) {
                $by = $own ? 'rubel' : 'shamima';
                $s->at($docs, 20, fn () => $s->as($by, function () use ($s, $n, $i, $bill, $docs, $accepted, $value, $note) {
                    $a = BtbAcceptance::create(['btb_lc_id' => $s->id['btb'][$n], 'bill_no' => $bill, 'docs_received_on' => $docs, 'accepted_on' => $accepted === $docs ? $accepted : null,
                        'amount' => $value, 'remarks' => $note]);
                    $s->id['acc'][$n][$i] = $a->id;
                }));
                if ($accepted && $accepted !== $docs) {
                    $s->at($accepted, 21, fn () => $s->as($by, fn () => BtbAcceptance::find($s->id['acc'][$n][$i])->update(['accepted_on' => $accepted])));
                }
                if ($paid) {
                    $s->at($paid, 22, fn () => $s->as($by, fn () => BtbAcceptance::find($s->id['acc'][$n][$i])->update(['paid_on' => $paid])));
                }
            }
        }
    }

    // ------------------------------------------------------------------ documents handed to the bank

    private function submissions(ExportLcSeeder $s): void
    {
        $subs = [
            'O01' => ['L1', 'FDBC-26-0412', '2026-11-20', '2026-11-23', 'Negotiated at sight under LC ANG-LC-26-30871; no discrepancy. Proceeds due in the export proceeds account.'],
            'O02' => ['L2', 'THC-FDB-26-0107', '2026-11-24', '2026-11-26', 'Presented by the factory\'s bank; copy kept for tracking. Clean.'],
            'O04' => ['L3', 'FDBC-26-0457', '2026-12-03', '2026-12-08', 'Bank found one wording difference on the invoice; the buyer waived it and the bank accepted the documents on 8 Dec.'],
            'O06' => ['L4', 'FDBC-26-0489', '2026-12-11', null, 'Sent with a discrepancy (shipped after the last shipment date). Acceptance by the issuing bank is awaited; the buyer has been asked to waive.'],
        ];
        foreach ($subs as $key => [$lk, $bill, $on, $accepted, $note]) {
            $s->at($on, 85, fn () => $s->as('shamima', function () use ($s, $key, $lk, $bill, $on, $note) {
                $ci = DB::table('commercial_invoices')->where('id', $s->id['ci'][$key])->first(['total', 'exchange_rate']);
                $own = (bool) DB::table('lcs')->where('id', $s->id['lc'][$lk])->value('is_own');
                $d = LcDocumentSubmission::create(['lc_id' => $s->id['lc'][$lk], 'commercial_invoice_id' => $s->id['ci'][$key], 'account_id' => $own ? 3 : null, 'submitted_on' => $on,
                    'bill_no' => $bill, 'amount' => $ci->total, 'exchange_rate' => $ci->exchange_rate, 'remarks' => $note, 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
                $s->id['sub'][$key] = $d->id;
            }));
            if ($accepted) {
                $s->at($accepted, 86, fn () => LcDocumentSubmission::find($s->id['sub'][$key])->update(['accepted_on' => $accepted, 'edit_id' => $s->admin('shamima')]));
            }
        }

        // O04: a wording difference found by the bank, waived by the buyer before acceptance.
        $s->at('2026-12-04', 87, fn () => Discrepancy::create(['lc_document_submission_id' => $s->id['sub']['O04'], 'kind' => 'other', 'is_auto' => 0, 'fee' => 75,
            'description' => 'Invoice describes the goods as "Pullover hoodie"; the LC says "Hooded sweatshirt". Bank fee USD 75.']));
        $s->at('2026-12-07', 88, fn () => Discrepancy::where('lc_document_submission_id', $s->id['sub']['O04'])->where('kind', 'other')->first()
            ->update(['resolved_on' => '2026-12-07', 'description' => 'Invoice describes the goods as "Pullover hoodie"; the LC says "Hooded sweatshirt". Bank fee USD 75. Waived by the buyer on 7 Dec.']));

        // O06: the system flagged late shipment when the documents were entered; the bank adds its fee and the item stays open.
        $s->at('2026-12-12', 88, fn () => Discrepancy::where('lc_document_submission_id', $s->id['sub']['O06'])->where('kind', 'late_shipment')->firstOrFail()->update(['fee' => 100]));
    }

    // ------------------------------------------------------------------ packing credit

    private function loan(ExportLcSeeder $s): void
    {
        $s->at('2026-11-25', 30, fn () => $s->as('rubel', function () use ($s) {
            $rate = $s->rate('USD', '2026-11-25');
            $amount = 60000;
            $loan = ExportLoan::create(['bank_facility_id' => $s->id['facility']['F1'], 'lc_id' => $s->id['lc']['L4'], 'disbursed_on' => '2026-11-25', 'amount' => $amount,
                'currency_id' => $s->cur('USD'), 'exchange_rate' => $rate, 'base_amount' => round($amount * $rate, 2), 'interest_rate' => 6.5, 'due_on' => '2027-03-12', 'adjusted_amount' => 0,
                'remarks' => 'Packing credit against LC RHK-LC-26-5520 (the Rhein jackets): used to pay the factory\'s material suppliers. Repaid out of the export proceeds.',
                'status' => 'Active', 'entry_id' => $s->admin('rubel')]);
            $s->id['loan'] = $loan->id;
        }));
    }
}
