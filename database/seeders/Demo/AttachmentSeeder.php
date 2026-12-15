<?php

namespace Database\Seeders\Demo;

use Illuminate\Support\Facades\DB;

/**
 * Files on records: real (tiny) PDFs and PNGs are written to storage/app/attachments/{type}/{id}/ and listed in `attachments`,
 * so the file lists on orders, styles, samples and parties open and download. Files that the buyer put in through the portal carry
 * the party id and "show in portal"; staff files are shown in the portal only where the story says so.
 * Records of the later stages (LCs, inspections, shipments, factory POs) get files only if those rows exist when this runs.
 */
class AttachmentSeeder
{
    private function ts(string $date, int $hour): string
    {
        return sprintf('%s %02d:%02d:%02d', $date, $hour, mt_rand(0, 59), mt_rand(0, 59));
    }

    public function run(): void
    {
        $this->styles();
        $this->orders();
        $this->samples();
        $this->costing();
        $this->parties();
        $this->laterStages();
    }

    private function styles(): void
    {
        $day = 15;
        foreach (DB::table('tech_packs as t')->join('styles as s', 's.id', '=', 't.style_id')->whereNull('t.deleted_at')->orderBy('t.id')->limit(10)
            ->get(['t.id', 't.version', 's.style_no', 's.description', 's.gsm', 's.composition']) as $t) {
            $name = $t->style_no . '-techpack-v' . $t->version . '.pdf';
            $pdf = CrmSystemKit::pdf('Tech pack ' . $t->style_no . ' (version ' . $t->version . ')', [
                'Style: ' . $t->style_no, 'Description: ' . ($t->description ?: '-'), 'Fabric: ' . ($t->composition ?: '-') . ', ' . ($t->gsm ?: '-') . ' gsm',
                'Received from the buyer; measurements, construction and label placement on the next pages.', 'Demo file.',
            ]);
            CrmSystemKit::attach('techpack', (int) $t->id, $name, 'Document', $pdf, $this->ts('2026-10-' . sprintf('%02d', min(20, $day++ % 6 + 15)), 14), 'farhana');
        }
        $palette = [[40, 54, 91], [168, 62, 58], [78, 112, 84], [196, 170, 120]];
        foreach (DB::table('styles')->whereNull('deleted_at')->orderBy('id')->limit(4)->get(['id', 'style_no']) as $i => $s) {
            CrmSystemKit::attach('style', (int) $s->id, $s->style_no . '-front.png', 'Photo', CrmSystemKit::png($s->style_no, $palette[$i % 4], 'front view, sample photo'),
                $this->ts('2026-10-' . sprintf('%02d', 16 + $i), 11), 'farhana');
        }
    }

    private function orders(): void
    {
        // Buyers who sent their PO through the portal themselves.
        $portalPo = ['O04', 'O11', 'O14', 'O18'];
        $confirmed = ['O04', 'O05', 'O06', 'O07', 'O08', 'O09', 'O10', 'O11', 'O12'];
        foreach (Story::ORDERS as $key => $o) {
            $id = CrmSystemKit::orderId($o['po']);
            $buyer = CrmSystemKit::buyer($o['buyer']);
            $pdf = CrmSystemKit::pdf('Purchase order ' . $o['po'], ['Buyer: ' . $o['buyer'], 'PO date: ' . $o['date'], 'Currency: ' . $o['cur'], 'Demo file.']);
            if (in_array($key, $portalPo, true)) {
                CrmSystemKit::attach('ordermerch', $id, 'PO-' . $o['po'] . '.pdf', 'Document', $pdf, $this->ts($o['date'], 9), null, ['portal' => true, 'party_id' => $buyer]);
            } else {
                CrmSystemKit::attach('ordermerch', $id, 'PO-' . $o['po'] . '.pdf', 'Document', $pdf, $this->ts($o['date'], 10), 'farhana');
            }
            if (in_array($key, $confirmed, true)) {
                $conf = CrmSystemKit::pdf('Order confirmation ' . $o['po'], ['Confirmed on ' . $o['conf'], 'Planned ex-factory: ' . $o['ex'], 'Signed by Md. Abdul Karim, Managing Director.', 'Demo file.']);
                CrmSystemKit::attach('ordermerch', $id, 'Confirmation-' . $o['po'] . '.pdf', 'Approval', $conf, $this->ts($o['conf'], 15), 'farhana', ['portal' => true]);
            }
        }
        // The Lonestar cancellation (O20), the Rhein ship-mode change (O14).
        $lso = Story::ORDERS['O20'];
        CrmSystemKit::attach('ordermerch', CrmSystemKit::orderId($lso['po']), 'Cancellation-notice-' . $lso['po'] . '.pdf', 'Document',
            CrmSystemKit::pdf('Cancellation notice ' . $lso['po'], ['Lonestar Outfitters cancels the order after the retailer dropped the programme.', 'Received 30 Nov 2026.', 'Demo file.']),
            $this->ts('2026-11-30', 10), null, ['portal' => true, 'party_id' => CrmSystemKit::buyer('LONESTAR')]);
        $rk = Story::ORDERS['O14'];
        $rkId = CrmSystemKit::orderId($rk['po']);
        CrmSystemKit::attach('ordermerch', $rkId, 'Request-sea-air-' . $rk['po'] . '.pdf', 'Approval',
            CrmSystemKit::pdf('Ship-mode change request ' . $rk['po'], ['Rheinland Kleidung asks to move from sea to sea-air through Dubai.', 'Reason: retail launch moved two weeks earlier.', 'Demo file.']),
            $this->ts('2026-12-07', 9), null, ['portal' => true, 'party_id' => CrmSystemKit::buyer('RHEIN')]);
        CrmSystemKit::attach('ordermerch', $rkId, 'Sea-air-freight-comparison-' . $rk['po'] . '.pdf', 'Document',
            CrmSystemKit::pdf('Freight comparison ' . $rk['po'], ['Sea: 28 days, sea-air via Dubai: 14 days.', 'Extra freight is paid by the buyer.', 'Demo file.']),
            $this->ts('2026-12-07', 12), 'farhana');
    }

    private function samples(): void
    {
        $rows = DB::table('samples as m')->join('styles as s', 's.id', '=', 'm.style_id')->whereNull('m.deleted_at')->orderBy('m.id')->limit(6)->get(['m.id', 'm.code', 's.buyer_id']);
        foreach ($rows as $i => $s) {
            $date = '2026-11-' . sprintf('%02d', 2 + $i * 3);
            if ($i % 2 === 0) {
                CrmSystemKit::attach('sample', (int) $s->id, 'Buyer-comments-' . $s->code . '.pdf', 'Approval',
                    CrmSystemKit::pdf('Comments on sample ' . $s->code, ['Fit and workmanship checked by the buyer.', 'Approved with comments: sleeve length +1 cm.', 'Demo file.']),
                    $this->ts($date, 16), null, ['portal' => true, 'party_id' => (int) $s->buyer_id]);
            } else {
                CrmSystemKit::attach('sample', (int) $s->id, 'Photo-' . $s->code . '.png', 'Photo', CrmSystemKit::png($s->code, [90 + $i * 20, 100, 130], 'sample photo before dispatch'),
                    $this->ts($date, 11), 'farhana', ['portal' => true]);
            }
        }
        $dyes = [[52, 73, 94], [155, 89, 82], [100, 130, 90], [210, 180, 140]];
        foreach (DB::table('lab_dips')->whereNull('deleted_at')->orderBy('id')->limit(4)->get(['id']) as $i => $d) {
            CrmSystemKit::attach('labdip', (int) $d->id, 'Labdip-' . $d->id . '.png', 'Photo', CrmSystemKit::png('Lab dip ' . $d->id, $dyes[$i], 'submitted to the buyer'),
                $this->ts('2026-10-' . sprintf('%02d', 22 + $i), 15), 'farhana');
        }
        foreach (DB::table('trims_approvals')->whereNull('deleted_at')->orderBy('id')->limit(2)->get(['id']) as $i => $t) {
            CrmSystemKit::attach('trimsapproval', (int) $t->id, 'Trims-approval-' . $t->id . '.pdf', 'Approval',
                CrmSystemKit::pdf('Trims approval ' . $t->id, ['Buttons, zipper and main label approved by the buyer.', 'Demo file.']),
                $this->ts('2026-11-' . sprintf('%02d', 6 + $i), 14), 'farhana');
        }
    }

    private function costing(): void
    {
        foreach (DB::table('cost_sheets')->whereNull('deleted_at')->orderBy('id')->limit(3)->get(['id', 'code']) as $i => $c) {
            CrmSystemKit::attach('costsheet', (int) $c->id, 'Fabric-quote-' . $c->code . '.pdf', 'Document',
                CrmSystemKit::pdf('Fabric quotation for ' . $c->code, ['Mill quotation, valid 30 days.', 'Price per kg and minimum order as discussed.', 'Demo file.']),
                $this->ts('2026-10-' . sprintf('%02d', 19 + $i * 4), 13), 'farhana');
        }
    }

    private function parties(): void
    {
        $karna = CrmSystemKit::party('FAC-KDM');
        $meghna = CrmSystemKit::party('FAC-MWG');
        $padma = CrmSystemKit::party('FAC-PKC');
        CrmSystemKit::attach('party', $karna, 'BGMEA-membership-2026.pdf', 'Certificate',
            CrmSystemKit::pdf('BGMEA membership certificate', ['Karnaphuli Denim Mills Ltd', 'Certificate no BGMEA-4033, valid to 31 Dec 2026.', 'Demo file.']), $this->ts('2026-10-20', 11), 'sabbir');
        CrmSystemKit::attach('party', $meghna, 'BSCI-audit-certificate.pdf', 'Certificate',
            CrmSystemKit::pdf('BSCI audit certificate', ['Meghna Woven Garments Ltd', 'Certificate no BSCI-23017, valid to 8 Jan 2027.', 'A new audit is to be booked.', 'Demo file.']), $this->ts('2026-10-20', 12), 'sabbir');
        CrmSystemKit::attach('party', $padma, 'Bonded-warehouse-licence.pdf', 'Certificate',
            CrmSystemKit::pdf('Bonded warehouse licence', ['Padma Knit Composite Ltd', 'Valid to 30 Jun 2027.', 'Demo file.']), $this->ts('2026-10-21', 10), 'sabbir');
        CrmSystemKit::attach('party', CrmSystemKit::party('BNK-BCB'), 'Facility-letter-2026.pdf', 'Bank Paper',
            CrmSystemKit::pdf('Bank facility letter 2026', ['Bangladesh Commerce Bank, Gulshan branch.', 'Back-to-back LC facility and EXP discounting limit; renewal due in January.', 'Demo file.']), $this->ts('2026-10-22', 15), 'rubel');
    }

    private function laterStages(): void
    {
        foreach (CrmSystemKit::firstIds('lcs', 2) as $id) {
            CrmSystemKit::attach('lc', $id, 'LC-copy-' . $id . '.pdf', 'Bank Paper', CrmSystemKit::pdf('Export LC copy', ['Advised through the bank by SWIFT.', 'Demo file.']), $this->ts('2026-11-02', 14), 'shamima');
        }
        foreach (CrmSystemKit::firstIds('inspections', 2) as $id) {
            CrmSystemKit::attach('inspection', $id, 'Inspection-report-' . $id . '.pdf', 'Test Report', CrmSystemKit::pdf('Inspection report', ['Final random inspection, AQL 2.5.', 'Demo file.']), $this->ts('2026-11-10', 17), 'jahangir');
        }
        foreach (CrmSystemKit::firstIds('shipments', 2) as $id) {
            CrmSystemKit::attach('shipment', $id, 'Packing-list-' . $id . '.pdf', 'Document', CrmSystemKit::pdf('Packing list', ['Cartons, weights and measurements.', 'Demo file.']), $this->ts('2026-11-14', 16), 'shamima', ['portal' => true]);
        }
        foreach (CrmSystemKit::firstIds('factory_pos', 2) as $id) {
            CrmSystemKit::attach('factorypo', $id, 'Factory-PO-' . $id . '.pdf', 'Document', CrmSystemKit::pdf('Factory purchase order', ['As issued to the factory.', 'Demo file.']), $this->ts('2026-11-04', 12), 'sabbir');
        }
    }
}
