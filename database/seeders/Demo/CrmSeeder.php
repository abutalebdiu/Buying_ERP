<?php

namespace Database\Seeders\Demo;

use App\Models\Crm\BuyerVisit;
use App\Models\Crm\BuyerVisitExpense;
use App\Models\Crm\BuyerVisitMember;
use App\Models\Crm\Communication;
use App\Models\Crm\Opportunity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * CRM part of the CrmSystem stage: communication log, opportunity pipeline, buyer visits with members and costs,
 * website enquiries (leads) and the website visitor counts.
 */
class CrmSeeder
{
    /** @var array<string, int> visit code => id, for the approval part */
    public static array $visit = [];

    public static array $lead = [];

    public function run(): void
    {
        $this->communications();
        $this->opportunities();
        $this->visits();
        $this->leads();
        $this->analytics();
    }

    /* ------------------------------------------------------------------ communication log */

    private function communications(): void
    {
        // [when, buyer, type, employee no. (owner), entered by, subject, body, next action]
        $rows = [
            ['2026-10-15 10:20', 'ANADOLU', 'email', 4, 'farhana', 'PO AG-PO-26-1187 received: crew neck T-shirts, 18,000 pcs',
                'Emre sent PO AG-PO-26-1187 for AG-TS300 in white, black and navy. It repeats the September order, so there is no new sampling. Prices match the last PO; the confirmation goes out tomorrow.', null],
            ['2026-10-15 10:00', 'IBERIA', 'email', 3, 'farhana', 'Inquiry for chino trousers and denim jeans, AW26',
                'Carlos asked for two quotations: IM-CH220 chino in khaki, navy and olive (18,000 pcs) and IM-DJ330 denim jeans (14,000 pcs). His target prices are attached to the mail.', null],
            ['2026-10-16 15:30', 'THAMES', 'email', 5, 'farhana', 'PO TH-PO-90412 received: stretch leggings, 24,000 pcs',
                'Repeat order for TH-LG820 in black and charcoal, LC at sight. Oliver asked for the same inline inspection plan as last time.', null],
            ['2026-10-17 11:00', 'BELLAVITA', 'email', 3, 'farhana', 'PO BV-ORD-2610-33 received: pique polo shirts, 12,000 pcs',
                'Repeat order for BV-PL710 in bottle green and navy, no sampling. Giulia asked for TT 30 days after B/L as before.', null],
            ['2026-10-18 09:40', 'NORDLYS', 'email', 3, 'farhana', 'PO NF-4500231 received: pullover hoodies, 15,000 pcs',
                'Elin sent PO NF-4500231 for NF-HD520 in black, charcoal and olive, ex-factory 24 November. Same colours as before, but there is a new drawcord detail on the tech pack. Merchandising confirms once the factory has checked the construction.', null],
            ['2026-10-19 17:05', 'IBERIA', 'email', 3, 'farhana', 'Price offers OFR-2026-0001 and OFR-2026-0002 sent',
                'Both offers went out FOB Chattogram, valid 30 days. Carlos will answer after checking the fabric prices with his designer.', null],
            ['2026-10-20 15:15', 'NORDLYS', 'email', 3, 'farhana', 'Order confirmation for NF-4500231 sent',
                'Confirmed the order with Surma Apparels as the factory at USD 9.60 per piece FOB Chattogram, payment by LC at sight.', null],
            ['2026-10-20 09:55', 'LONESTAR', 'email', 4, 'farhana', 'PO LS-PO-77120 received: denim jeans, 20,000 pcs',
                'Direct order for LS-DJ100 in indigo and black with 30% advance by TT. Karnaphuli Denim Mills will make it.', null],
            ['2026-10-21 10:50', 'RHEIN', 'email', 5, 'farhana', 'PO RK-B-88213 received: padded jackets, 8,000 pcs',
                'Order for RK-JK900 in navy and olive, ex-factory 2 December, LC at 90 days. Shell fabric and wadding are booked for Surma Apparels.', null],
            ['2026-10-22 09:30', 'IBERIA', 'call', 3, 'farhana', 'PO IM-26-0457 received',
                'Carlos confirmed the chino order by phone and the PO followed by email. Production is at Meghna Woven Garments.', null],
            ['2026-10-29 11:00', 'NORDLYS', 'video', 3, 'farhana', 'PP sample comments on NF-HD520',
                'Video call with Elin and Anna from QA. The pre-production sample is accepted with comments: hood stitching 1 mm wider and the inside label 2 cm lower. Surma will send a corrected sample.', null],
            ['2026-11-05 10:15', 'NORDLYS', 'email', 6, 'farhana', 'PO NF-4500388 received: kids graphic T-shirts, 30,000 pcs',
                'Two deliveries: 15,000 for the pre-Christmas drop and 15,000 on 5 January. Padma Knit will make both lots and Rakib follows the order.', null],
            ['2026-11-09 12:30', 'IBERIA', 'email', 3, 'farhana', 'Price change on IM-26-0463: stone wash',
                'The wash recipe changed from light to stone wash. The buyer accepted EUR 0.30 more per piece on the indigo line; the order change is recorded and approved.', null],
            ['2026-11-09 11:45', 'ANADOLU', 'email', 4, 'farhana', 'PO AG-PO-26-1342 received: pique polo shirts, 22,000 pcs',
                'Direct-export order for AG-PL310 in navy and white, ex-factory 6 January. Emre wants the same trims as the last polo order. Fabric is being booked with Sundarban Fabrics.', null],
            ['2026-11-12 16:30', 'NORDLYS', 'call', 3, 'farhana', 'Plans for the design team visit, 17 to 21 November',
                'Agreed the programme with Elin: two days at Padma Knit and Surma Apparels and one day of design review at our office. We book the hotel and a car with driver.', null],
            ['2026-11-12 13:10', 'LONESTAR', 'email', 4, 'farhana', 'PO LS-PO-77251 received: kids T-shirts, 14,000 pcs',
                'Order for LS-KS120 in red, royal blue and white, ex-factory 10 January.', null],
            ['2026-11-12 14:20', 'RHEIN', 'email', 5, 'farhana', 'Offer for 10,000 more jackets lost on price',
                'Markus told us another buying house quoted USD 18.20 for the same jacket. We could not match it without giving up the factory margin. We keep the relationship warm for the workwear programme.', null],
            ['2026-11-17 10:10', 'ANADOLU', 'email', 4, 'shamima', 'AG-PO-26-1187 shipped: documents sent for checking',
                'The goods left Chattogram on 16 November. Sent the draft documents to Emre so his bank can check them before presentation.', null],
            ['2026-11-17 19:00', 'NORDLYS', 'visit', 3, 'farhana', 'Visit day 1: arrival and welcome dinner',
                'Anna Lindqvist (QA lead) and Mattias Berg (designer) arrived on the 17th. Welcome dinner at the Lakeview Grand Hotel with Tanvir and Rakib.', null],
            ['2026-11-18 11:10', 'THAMES', 'call', 5, 'shamima', 'TH-PO-90412 shipped, documents presented',
                'Told Oliver that the leggings sailed on 18 November and the documents are with the bank. He will ask his bank to expect them.', null],
            ['2026-11-19 17:30', 'NORDLYS', 'visit', 3, 'farhana', 'Visit day 3: factory walk at Padma Knit and Surma Apparels',
                'QA found the cutting table marking slightly loose on the hoodie line at Surma and the factory fixed it the same day. Mattias approved the print position on the kids T-shirt NF-KT410.', null],
            ['2026-11-21 14:00', 'NORDLYS', 'meeting', 3, 'farhana', 'Visit wrap-up: AW27 hoodie and fleece programme',
                'Elin joined by video. Nordlys plans about 45,000 hoodies for AW27 in three colours. We promised a quotation with two fabric options.', '2026-12-05'],
            ['2026-11-23 09:20', 'BELLAVITA', 'message', 3, 'shamima', 'BV-ORD-2610-33 sailed',
                'Sent Giulia the B/L copy and the vessel name on WhatsApp. ETA Genoa in about four weeks.', null],
            ['2026-11-27 10:25', 'THAMES', 'email', 5, 'farhana', 'Delay notice: fleece for TH-PO-90577 late at the mill',
                'The fabric for the Thames hoodies arrived nine days late. Surma Apparels starts cutting on 3 December, so ex-factory moves to 8 January.', null],
            ['2026-11-30 14:00', 'THAMES', 'video', 5, 'farhana', 'New ex-factory date and 7% tolerance agreed',
                'Oliver accepted the later ex-factory date and a 7% quantity tolerance. The order change is entered and approved.', null],
            ['2026-11-30 10:10', 'IBERIA', 'email', 10, 'shamima', 'LC amendment request for IM-26-0521',
                'Asked Carlos to extend the last shipment date by 10 days and to allow partial shipment on the new dress order. The bank charges are for the buyer\'s account.', '2026-12-18'],
            ['2026-11-30 17:00', 'LONESTAR', 'call', 4, 'farhana', 'Buyer cancels LS-PO-77251',
                'Jason called: Lone Star cut the kids programme after their retail forecast review. The fabric was not yet cut. We list what was already booked and settle any cancellation cost with the buyer.', '2026-12-14'],
            ['2026-12-03 10:45', 'NORDLYS', 'email', 3, 'shamima', 'Shipping documents for NF-4500231 couriered',
                'The documents for the hoodie shipment went by courier to Gothenburg and to the buyer\'s bank. Elin asked for the packing list in Excel as well.', null],
            ['2026-12-03 10:30', 'LONESTAR', 'email', 4, 'shamima', 'LS-PO-77120 shipped',
                'Sent Jason the B/L and invoice drafts. The balance is payable against documents.', null],
            ['2026-12-04 10:20', 'THAMES', 'email', 5, 'farhana', 'Offer for TH-TS810 performance T-shirts, 30,000 pcs',
                'Sent the price offer at GBP 3.10 per piece. Oliver\'s team finds the price high for this volume and will come back with a counter.', '2026-12-09'],
            ['2026-12-07 11:30', 'RHEIN', 'email', 5, 'farhana', 'Request to change RK-B-88402 to sea-air',
                'Rhein needs the trousers a week earlier. We asked Meghna Woven and the forwarder for the extra cost of sea-air through Dubai. The order change waits for approval.', '2026-12-16'],
            ['2026-12-08 18:00', 'IBERIA', 'visit', 3, 'farhana', 'Fabric selection day at our office and the Sundarban showroom',
                'Lucia Navarro went through 14 viscose jersey and poplin swatches and short-listed three for the SS27 dresses. Prices follow after the mill quotes.', '2026-12-16'],
            ['2026-12-08 14:40', 'BELLAVITA', 'email', 4, 'farhana', 'New order BV-ORD-2612-07: cotton voile blouses, 9,000 pcs',
                'The order is entered as a draft. Giulia wants delivery two weeks earlier than our offer; we are checking with Brahmaputra Fashions.', '2026-12-17'],
            ['2026-12-09 15:00', 'RHEIN', 'call', 5, 'farhana', 'Possible claim on RK-B-88213 after the final inspection',
                'Markus said their QA saw uneven zipper pullers in the photos of the final inspection and may raise a claim. We asked for the photos and carton numbers and promised the inspection report.', '2026-12-11'],
            ['2026-12-10 12:00', 'BELLAVITA', 'call', 4, 'shamima', 'Payment due date for BV-ORD-2610-33',
                'Called Giulia\'s accounts team. The TT payment is due 30 days after the B/L, which is 22 December. They confirmed that payment will be released on time.', '2026-12-22'],
            ['2026-12-10 10:40', 'THAMES', 'email', 5, 'farhana', 'New order TH-PO-90690: cotton shorts, 20,000 pcs',
                'The order is entered as a draft on direct-export terms as agreed in the offer. We wait for the signed PO.', '2026-12-17'],
            ['2026-12-11 16:05', 'ANADOLU', 'message', 4, 'farhana', 'New inquiry: SS27 polo shirts, about 40,000 pcs',
                'Emre wrote on WhatsApp that Anadolu wants a quote for SS27 pique polos, 40,000 pieces in three colours, target price USD 4.20. He needs our offer before their buying meeting on 22 December.', '2026-12-18'],
            ['2026-12-12 11:20', 'NORDLYS', 'email', 6, 'farhana', 'New PO NF-4500450 received: basic T-shirts, 25,000 pcs',
                'The order is entered as a draft. Delivery is 20 February. Elin asked us to confirm price and fabric GSM before we confirm the order.', '2026-12-17'],
            ['2026-12-12 15:00', 'IBERIA', 'email', 3, 'farhana', 'Offer for IM-WS110 poplin shirts is with our MD for approval',
                'Told Carlos that the offer for 15,000 poplin shirts waits for approval at our end and goes out next week.', '2026-12-16'],
        ];
        usort($rows, fn ($a, $b) => $a[0] <=> $b[0]);
        foreach ($rows as [$when, $buyer, $type, $emp, $by, $subject, $body, $next]) {
            CrmSystemKit::act($when, $by, fn () => Communication::create([
                'related_type' => User::class, 'related_id' => CrmSystemKit::buyer($buyer), 'type' => $type, 'subject' => $subject, 'body' => $body,
                'happened_at' => $when . ':00', 'next_action_on' => $next, 'owner_id' => CrmSystemKit::emp($emp), 'status' => 'Active', 'entry_id' => CrmSystemKit::admin($by),
            ]));
        }
    }

    /* ------------------------------------------------------------------ opportunities */

    private function opportunities(): void
    {
        // [code, buyer, title, style (for the value), qty, currency, unit price, stages [[stage, date]...], expected close, owner emp, source, entered by]
        $opps = [
            ['OPP-2026-001', 'IBERIA', 'AW26 chino trousers IM-CH220, 18,000 pcs', 'IM-CH220', 18000, 'EUR', null, [['lead', '2026-10-15'], ['quotation', '2026-10-19'], ['negotiation', '2026-10-21'], ['won', '2026-10-24']], '2026-10-24', 3, 'existing_buyer', 'farhana'],
            ['OPP-2026-002', 'IBERIA', 'AW26 denim jeans IM-DJ330, 14,000 pcs', 'IM-DJ330', 14000, 'EUR', null, [['lead', '2026-10-15'], ['quotation', '2026-10-20'], ['won', '2026-10-27']], '2026-10-27', 3, 'existing_buyer', 'farhana'],
            ['OPP-2026-003', 'BELLAVITA', 'AW26 cotton sweaters BV-SW601, 10,000 pcs', 'BV-SW601', 10000, 'EUR', null, [['lead', '2026-10-16'], ['quotation', '2026-10-23'], ['negotiation', '2026-10-27'], ['won', '2026-10-30']], '2026-10-30', 4, 'existing_buyer', 'farhana'],
            ['OPP-2026-004', 'THAMES', 'AW26 fleece hoodies TH-HD840, 16,000 pcs', 'TH-HD840', 16000, 'GBP', null, [['lead', '2026-10-20'], ['quotation', '2026-10-28'], ['won', '2026-11-04']], '2026-11-04', 5, 'email', 'farhana'],
            ['OPP-2026-005', 'NORDLYS', 'AW26 kids graphic T-shirts NF-KT410, 30,000 pcs', 'NF-KT410', 30000, 'USD', null, [['lead', '2026-10-24'], ['quotation', '2026-10-31'], ['won', '2026-11-07']], '2026-11-07', 6, 'existing_buyer', 'farhana'],
            ['OPP-2026-006', 'RHEIN', 'Padded jackets RK-JK900, 10,000 pcs (repeat)', 'RK-JK900', 10000, 'USD', null, [['lead', '2026-10-28'], ['quotation', '2026-11-06'], ['lost', '2026-11-12']], '2026-11-20', 5, 'existing_buyer', 'farhana'],
            ['OPP-2026-007', 'THAMES', 'SS27 performance T-shirts TH-TS810, 30,000 pcs', 'TH-TS810', 30000, 'GBP', null, [['lead', '2026-11-26'], ['quotation', '2026-12-04'], ['negotiation', '2026-12-08']], '2027-01-10', 5, 'email', 'farhana'],
            ['OPP-2026-008', 'IBERIA', 'SS27 poplin shirts IM-WS110, 15,000 pcs', 'IM-WS110', 15000, 'EUR', null, [['lead', '2026-12-05'], ['qualified', '2026-12-08']], '2027-01-15', 3, 'existing_buyer', 'farhana'],
            ['OPP-2026-009', null, 'Elbe Street Wear GmbH (Hamburg): pullover hoodies, 20,000 pcs', null, 20000, 'EUR', 8.40, [['lead', '2026-12-09']], '2027-02-28', 4, 'website', 'farhana'],
            ['OPP-2026-010', 'NORDLYS', 'AW27 hoodie and fleece programme, about 45,000 pcs', 'NF-HD520', 45000, 'USD', null, [['lead', '2026-11-21'], ['qualified', '2026-11-28']], '2027-03-31', 3, 'visit', 'farhana'],
        ];
        foreach ($opps as [$code, $buyer, $title, $style, $qty, $cur, $price, $stages, $close, $emp, $source, $by]) {
            $price ??= Story::buyerPrice($style);
            $value = round($qty * $price, 2);
            $curId = Demo::id('currencies', 'code', $cur);
            $oppId = null;
            foreach ($stages as $i => [$stage, $date]) {
                $when = $date . ' ' . sprintf('%02d:%02d:00', 9 + ($i * 2) % 8, 10 + $i * 7);
                $rate = MerchSeeder::rate($cur, $date);
                $fields = ['stage' => $stage, 'exchange_rate' => $rate, 'base_amount' => round($value * $rate, 2)];
                if ($i === 0) {
                    $oppId = CrmSystemKit::act($when, $by, fn () => Opportunity::create($fields + [
                        'code' => $code, 'buyer_id' => $buyer ? CrmSystemKit::buyer($buyer) : null, 'title' => $title, 'expected_value' => $value, 'currency_id' => $curId,
                        'expected_close' => $close, 'owner_id' => CrmSystemKit::emp($emp), 'source' => $source, 'status' => 'Active', 'entry_id' => CrmSystemKit::admin($by),
                    ])->id);
                } else {
                    CrmSystemKit::act($when, $by, fn () => Opportunity::findOrFail($oppId)->update($fields + ['edit_id' => CrmSystemKit::admin($by)]));
                }
            }
        }
    }

    /* ------------------------------------------------------------------ buyer visits */

    private function visits(): void
    {
        $cat = fn (string $like) => (int) DB::table('expense_categories')->where('name', 'like', $like)->value('id');
        $hotelCat = $cat('Tour & Travels%');
        $carCat = $cat('Transport Bill');
        $mealCat = $cat('Entertainment%');
        $fuelCat = $cat('CNG & Fuel%');
        $miscCat = $cat('Miscellaneous%');
        $hotel = CrmSystemKit::party('HTL-LKV');
        $van = CrmSystemKit::party('TRN-MET');
        $usd = Demo::id('currencies', 'code', 'USD');
        $bdt = Demo::id('currencies', 'code', 'BDT');

        $visits = [
            [
                'code' => 'VIS-2026-001', 'buyer' => 'NORDLYS', 'arrive' => '2026-11-17', 'leave' => '2026-11-21', 'host' => 3, 'recoverable' => 0, 'by' => 'farhana', 'created' => '2026-11-12 17:00:00',
                'purpose' => 'AW27 design review and factory visits (Padma Knit, Surma Apparels); follow-up on hoodie order NF-4500231 and kids order NF-4500388',
                'members' => [['Anna Lindqvist', 'QA Lead, Nordlys Fashion AB (buyer)'], ['Mattias Berg', 'Senior Designer, Nordlys Fashion AB (buyer)'], ['Tanvir Ahmed', 'Senior Merchandiser, host (our team)'],
                    ['Rakib Hasan', 'Assistant Merchandiser (our team)'], ['Jahangir Alam', 'QC Manager, factory visits (our team)']],
                'costs' => [
                    [$hotelCat, $hotel, '2026-11-21', 944.00, $usd, 'Lakeview Grand Hotel: 2 rooms, 4 nights (USD 118 per room per night)'],
                    [$mealCat, $hotel, '2026-11-17', 38400, $bdt, 'Welcome dinner for 5 at the Lakeview Grand Hotel'],
                    [$carCat, $van, '2026-11-21', 47500, $bdt, 'Car with driver for 5 days (BDT 9,500 a day)'],
                    [$carCat, $van, '2026-11-21', 13000, $bdt, 'Airport pick-up and drop (two trips)'],
                    [$fuelCat, null, '2026-11-18', 7800, $bdt, 'Fuel and toll, Gazipur trip to Padma Knit'],
                    [$fuelCat, null, '2026-11-19', 6400, $bdt, 'Fuel and toll, Ashulia trip to Surma Apparels'],
                    [$mealCat, null, '2026-11-18', 9200, $bdt, 'Lunch at Padma Knit canteen guest room'],
                    [$mealCat, null, '2026-11-19', 9200, $bdt, 'Lunch for the team at Surma Apparels'],
                    [$miscCat, null, '2026-11-20', 12000, $bdt, 'Gifts for the buyer team (jute bags and handloom scarves)'],
                ],
            ],
            [
                'code' => 'VIS-2026-002', 'buyer' => 'IBERIA', 'arrive' => '2026-12-07', 'leave' => '2026-12-09', 'host' => 3, 'recoverable' => 1, 'by' => 'farhana', 'created' => '2026-12-03 11:30:00',
                'purpose' => 'Fabric selection for SS27 dresses (IM-DR440) and the AW27 twill range; mill showroom visit',
                'members' => [['Lucia Navarro', 'Head of Fabric Sourcing, Iberia Moda S.L. (buyer)'], ['Tanvir Ahmed', 'Senior Merchandiser, host (our team)']],
                'costs' => [
                    [$hotelCat, $hotel, '2026-12-09', 236.00, $usd, 'Lakeview Grand Hotel: 1 room, 2 nights (USD 118 a night)'],
                    [$carCat, $van, '2026-12-09', 28500, $bdt, 'Car with driver for 3 days'],
                    [$mealCat, $hotel, '2026-12-08', 14300, $bdt, 'Working dinner at the Lakeview Grand Hotel'],
                    [$fuelCat, null, '2026-12-08', 5200, $bdt, 'Fuel and toll for the mill showroom visit'],
                ],
            ],
            [
                'code' => 'VIS-2026-003', 'buyer' => 'BELLAVITA', 'arrive' => '2027-01-18', 'leave' => '2027-01-20', 'host' => 4, 'recoverable' => 0, 'by' => 'farhana', 'created' => '2026-12-10 12:00:00',
                'purpose' => 'Planned: pre-production sample review for the SS27 blouses (BV-BL701) at Brahmaputra Fashions',
                'members' => [['Giulia Rossi', 'Buying Manager, Bellavita Abbigliamento S.p.A. (buyer)'], ['Shirin Akter', 'Merchandiser, host (our team)']],
                'costs' => [],
            ],
        ];
        foreach ($visits as $v) {
            $id = CrmSystemKit::act($v['created'], $v['by'], fn () => BuyerVisit::create([
                'code' => $v['code'], 'buyer_id' => CrmSystemKit::buyer($v['buyer']), 'purpose' => $v['purpose'], 'arrive_on' => $v['arrive'], 'leave_on' => $v['leave'],
                'host_id' => CrmSystemKit::emp($v['host']), 'recoverable' => $v['recoverable'], 'status' => 'Active', 'entry_id' => CrmSystemKit::admin($v['by']),
            ])->id);
            self::$visit[$v['code']] = $id;
            foreach ($v['members'] as [$name, $title]) {
                CrmSystemKit::act($v['created'], $v['by'], fn () => BuyerVisitMember::create(['buyer_visit_id' => $id, 'name' => $name, 'designation' => $title]));
            }
            foreach ($v['costs'] as [$category, $vendor, $on, $amount, $currency, $note]) {
                $rate = MerchSeeder::rate($currency === $usd ? 'USD' : 'BDT', $on);
                // Costs are entered by the accounts team once the bills arrive.
                CrmSystemKit::act($on . ' 16:30:00', 'rubel', fn () => BuyerVisitExpense::create([
                    'buyer_visit_id' => $id, 'expense_category_id' => $category, 'vendor_id' => $vendor, 'spent_on' => $on, 'amount' => $amount, 'currency_id' => $currency,
                    'exchange_rate' => $rate, 'base_amount' => round($amount * $rate, 2),
                ]));
            }
        }
    }

    /* ------------------------------------------------------------------ website leads */

    private function leads(): void
    {
        // [when, type, name, phone, email, company, country, subject, message, product, qty, ship by, target price, source, referrer, landing, status, note, handled by]
        $rows = [
            ['2026-10-19 11:05', 'quote', 'Anna Nowak', '+48 600 555 120', 'anna.nowak@warszawabasics.example', 'Warszawa Basics Sp. z o.o.', 'Poland', 'Quotation request: organic cotton T-shirt',
                'We are a start-up selling basic organic T-shirts online. We need 3,000 pieces in two colours for our spring drop. Can you send a price for 180 GSM, GOTS certified cotton?', 'Organic cotton T-shirt', 3000, '2027-03-01', 3.20, 'Google',
                'https://www.google.com/', '/products', 'Lost', 'Our minimum is 5,000 pieces per colour. We offered a smaller trial quantity through a trading partner but the buyer did not reply.', 'farhana'],
            ['2026-10-27 15:40', 'inquiry', 'Rashid Al Mansoori', '+971 50 555 0142', 'rashid@gulfgarments.example', 'Gulf Garments Trading LLC', 'United Arab Emirates', 'Inquiry: 50,000 pcs polo shirts for United Arab Emirates',
                'We supply uniforms and promotional wear in the Gulf. Looking for 50,000 polo shirts in 4 colours, 220 GSM pique. Please quote FOB and CIF Jebel Ali. We pay by DA 120 days.', 'Pique polo shirt', 50000, '2027-02-15', 3.60, 'LinkedIn',
                'https://www.linkedin.com/', '/inquiry', 'Contacted', 'Asked for a bank reference and LC terms. DA 120 days is not acceptable. Waiting for the buyer\'s bank letter.', 'farhana'],
            ['2026-11-03 09:12', 'inquiry', 'Katrin Vogel', '+49 40 5550 1177', 'katrin.vogel@rheinland-kleidung.example', 'Rheinland Kleidung GmbH', 'Germany', 'Inquiry: 12,000 pcs workwear shirts for Germany',
                'We are starting a workwear line, Rhein Workwear, for AW27. We need 12,000 long-sleeve work shirts, 65/35 polyester cotton twill, in royal blue and charcoal. Target price USD 6.80 FOB.', 'Workwear shirt', 12000, '2027-02-05', 6.80, 'Google',
                'https://www.google.com/', '/products', 'Won', 'Existing buyer; Rhein Workwear is a new line. Inquiry INQ-2026-006 made, offer OFR-2026-0006 approved on 11 Nov and order RK-B-88390 confirmed on 20 Nov.', 'farhana'],
            ['2026-11-08 02:48', 'contact', 'Mark Lee', null, 'seo.service@rankpro.example', null, null, 'Boost your Google ranking now',
                'We can put your website on the first page of Google in 30 days. Special price this week. Reply to get our offer.', null, null, null, null, 'Direct',
                null, null, 'Lost', 'Spam: SEO offer.', 'farhana'],
            ['2026-11-14 10:30', 'inquiry', 'Siobhan Murphy', '+353 21 555 0189', 'siobhan@bluebirdkids.example', 'Bluebird Kidswear Ltd', 'Ireland', 'Inquiry: 12,000 pcs kids hoodies and T-shirts for Ireland',
                'We design kidswear for independent shops in Ireland and the UK. We would like 12,000 pieces across hoodies and graphic T-shirts for autumn 2027. Do you work with GOTS or OEKO-TEX fabrics?', 'Kids hoodie', 12000, '2027-07-20', 4.90, 'Bing',
                'https://www.bing.com/', '/products', 'Contacted', 'Sent the size chart, MOQ sheet and our OEKO-TEX factory list. They decide after their January buying meeting.', 'farhana'],
            ['2026-11-21 13:05', 'quote', 'Henrik Solberg', '+47 900 55 321', 'henrik@nordicoutdoor.example', 'Nordic Outdoor AS', 'Norway', 'Quotation request: padded jacket',
                'We need a light padded jacket, 100 g wadding, water-repellent shell, 6,000 pieces for AW27. Please quote with and without hood.', 'Padded jacket', 6000, '2027-07-30', 17.50, 'Google',
                'https://www.google.com/', '/products', 'Contacted', 'Sent a first range of prices; the jacket needs a tech pack. Shamima asked Surma Apparels for a sample quote.', 'farhana'],
            ['2026-11-29 17:20', 'contact', 'Ben Carter', null, 'invest@quickprofit.example', null, null, 'Invest and double your money',
                'Join our trading group and double your money in two weeks.', null, null, null, null, 'Direct', null, null, 'Lost', 'Spam.', 'farhana'],
            ['2026-12-09 12:35', 'inquiry', 'Jonas Meyer', '+49 40 5550 2231', 'jonas@elbestreetwear.example', 'Elbe Street Wear GmbH', 'Germany', 'Inquiry: 20,000 pcs pullover hoodies for Germany',
                'We are a streetwear retailer in Hamburg with 9 shops. We want 20,000 pullover hoodies in three colours for autumn 2027, 320 GSM brushed fleece, embroidered chest logo. Target around EUR 8.40 FOB.', 'Pullover hoodie', 20000, '2027-03-10', 8.40, 'Google',
                'https://www.google.com/', '/products', 'New', null, null],
            ['2026-12-11 09:50', 'inquiry', 'Maja Karlsson', '+46 70 555 01 87', 'maja@karlssondahl.example', 'Karlsson & Dahl AB', 'Sweden', 'Inquiry: 6,000 pcs organic T-shirts for Sweden',
                'A friend told me to ask ChatGPT for buying houses in Bangladesh and it suggested you. We are a small label and want 6,000 organic cotton T-shirts for spring 2027. Is that possible?', 'Organic cotton T-shirt', 6000, '2027-03-15', 3.40, 'ChatGPT',
                'https://chatgpt.com/', '/aboutus', 'New', null, null],
            ['2026-12-14 16:10', 'quote', 'Daniel Brooks', '+1 647 555 0190', 'daniel@mapleandco.example', 'Maple & Co. Apparel Inc.', 'Canada', 'Quotation request: five-pocket denim jeans',
                'We need 10,000 five-pocket jeans, 10 oz indigo denim, for spring 2027. Please send your price and minimum order per wash.', 'Five-pocket denim jean', 10000, '2027-04-15', 8.80, 'Direct',
                null, '/products', 'New', null, null],
        ];
        foreach ($rows as [$when, $type, $name, $phone, $email, $company, $country, $subject, $message, $product, $qty, $shipBy, $price, $source, $referrer, $landing, $status, $note, $by]) {
            $id = Demo::at($when . ':00', fn () => Demo::put('website_leads', [
                'type' => $type, 'name' => $name, 'phone' => $phone, 'email' => $email, 'company' => $company, 'country' => $country, 'subject' => $subject, 'message' => $message,
                'product_name' => $product, 'quantity' => $qty, 'ship_by' => $shipBy, 'target_price' => $price, 'source' => $source, 'referrer' => $referrer,
                'landing_page' => $landing ? 'https://buyinghouse.example' . $landing : null, 'status' => $status, 'note' => $note,
                'handled_by' => $by ? CrmSystemKit::admin($by) : null,
            ]));
            self::$lead[$email] = [$id, $when, $company ?: $name, $status, $type];
        }

        // The converted lead: the inquiry made from it (INQ-2026-006 for Rhein, received the same day).
        [$leadId] = self::$lead['katrin.vogel@rheinland-kleidung.example'];
        $inq = DB::table('inquiries')->where('buyer_id', CrmSystemKit::buyer('RHEIN'))->where('received_on', '2026-11-03')->whereNull('website_lead_id')->get();
        if ($inq->count() === 1) {
            $notes = implode("\n", [
                'From website inquiry #' . $leadId . ' (03 Nov 2026)', 'Product: Workwear shirt', 'Quantity: 12,000 pcs', 'Target price: 6.80 per piece',
                'Ship by: 05 Feb 2027', 'Country: Germany', "Message:\nWe are starting a workwear line, Rhein Workwear, for AW27. We need 12,000 long-sleeve work shirts, 65/35 polyester cotton twill, in royal blue and charcoal.",
            ]);
            DB::table('inquiries')->where('id', $inq[0]->id)->update(['website_lead_id' => $leadId, 'notes' => $notes . "\n\n" . $inq[0]->notes]);
            DB::table('website_leads')->where('id', $leadId)->update(['inquiry_id' => $inq[0]->id]);
        }
    }

    /* ------------------------------------------------------------------ website visitor counts */

    private function analytics(): void
    {
        $pages = ['home' => '/', 'products' => '/products', 'sourcing' => '/sourcing', 'quality' => '/quality-compliance', 'how.to.order' => '/how-to-order',
            'aboutus' => '/aboutus', 'faq' => '/faq', 'contact' => '/contact', 'inquiry' => '/inquiry'];
        $routes = array_keys($pages);
        $weights = [24, 22, 12, 9, 8, 8, 5, 6, 6];
        $sources = ['Direct' => 38, 'Google' => 30, 'LinkedIn' => 9, 'Bing' => 6, 'Facebook' => 5, 'ChatGPT' => 5, 'Perplexity' => 2, 'DuckDuckGo' => 3, 'Instagram' => 2];
        $pick = function (array $weighted) {
            $t = mt_rand(1, array_sum($weighted));
            foreach ($weighted as $k => $w) {
                if (($t -= $w) <= 0) {
                    return $k;
                }
            }

            return array_key_first($weighted);
        };
        $visits = [];
        for ($d = Carbon::parse(Demo::FROM); $d->lte(Carbon::parse(Demo::TODAY)); $d->addDay()) {
            $people = in_array($d->dayOfWeek, [5, 6], true) ? mt_rand(2, 5) : mt_rand(5, 12);
            for ($p = 0; $p < $people; $p++) {
                $visitor = hash('sha256', 'demo-visitor|' . $d->toDateString() . '|' . $p);
                $source = $pick($sources);
                $device = mt_rand(1, 100) <= 38 ? 'Mobile' : 'Desktop';
                $views = mt_rand(1, 4);
                $route = $pick(array_combine($routes, $weights));
                for ($v = 0; $v < $views; $v++) {
                    $visits[] = ['visit_date' => $d->toDateString(), 'visitor' => $visitor, 'path' => $pages[$route], 'route' => $route, 'item_id' => null, 'source' => $source,
                        'device' => $device, 'created_at' => $d->copy()->setTime(mt_rand(7, 22), mt_rand(0, 59), mt_rand(0, 59))->toDateTimeString()];
                    $route = $pick(array_combine($routes, $weights));
                }
            }
        }
        foreach (array_chunk($visits, 200) as $chunk) {
            DB::table('web_visits')->insert($chunk);
        }

        // What people typed in the product search; the ones with 0 results show in "not found".
        $terms = [['hoodie', 6], ['polo shirt', 5], ['organic cotton', 4], ['denim jeans', 4], ['padded jacket', 3], ['kids t-shirt', 3], ['moq', 2], ['leggings', 2], ['linen shirt', 0], ['recycled polyester', 0], ['workwear', 3], ['cashmere', 0]];
        $searches = [];
        foreach ($terms as $i => [$term, $results]) {
            for ($k = 0; $k < 3 + ($i % 4); $k++) {
                $day = Carbon::parse(Demo::FROM)->addDays(mt_rand(0, 60));
                $searches[] = ['search_date' => $day->toDateString(), 'visitor' => hash('sha256', 'demo-search|' . $term . $k), 'term' => $term, 'results' => $results,
                    'created_at' => $day->setTime(mt_rand(8, 21), mt_rand(0, 59))->toDateTimeString()];
            }
        }
        DB::table('web_searches')->insert($searches);

        $clicks = [];
        for ($i = 0; $i < 46; $i++) {
            $day = Carbon::parse(Demo::FROM)->addDays(mt_rand(0, 60))->setTime(mt_rand(8, 22), mt_rand(0, 59));
            $clicks[] = ['type' => ['whatsapp', 'whatsapp', 'call', 'email', 'map'][mt_rand(0, 4)], 'page' => $pages[$routes[mt_rand(0, 8)]], 'source' => $pick($sources), 'created_at' => $day->toDateTimeString()];
        }
        DB::table('website_clicks')->insert($clicks);

        $bots = [['Googlebot', 'search', 40], ['bingbot', 'search', 18], ['Applebot', 'search', 6], ['facebookexternalhit', 'social', 5], ['LinkedInBot', 'social', 4], ['Amazonbot', 'ai', 7], ['GPTBot', 'ai', 6], ['ClaudeBot', 'ai', 4]];
        $hits = [];
        foreach ($bots as [$bot, $kind, $n]) {
            for ($i = 0; $i < $n; $i++) {
                $day = Carbon::parse(Demo::FROM)->addDays(mt_rand(0, 60))->setTime(mt_rand(0, 23), mt_rand(0, 59));
                $hits[] = ['hit_date' => $day->toDateString(), 'bot' => $bot, 'kind' => $kind, 'path' => ['/', '/products', '/sourcing', '/robots.txt', '/sitemap.xml'][mt_rand(0, 4)],
                    'status' => mt_rand(1, 30) === 1 ? 404 : 200, 'created_at' => $day->toDateTimeString()];
            }
        }
        DB::table('web_bot_hits')->insert($hits);

        // Newsletter sign-ins (the column holds 40 characters).
        foreach (['procurement@elbestreetwear.example', 'maja@karlssondahl.example', 'sourcing@bluebirdkids.example', 'henrik@nordicoutdoor.example', 'info@gulfgarments.example', 'daniel@mapleandco.example'] as $i => $email) {
            Demo::at(Demo::day('2026-11-02', $i * 9) . ' 12:00:00', fn () => Demo::put('subscribers', ['email' => $email]));
        }
    }
}
