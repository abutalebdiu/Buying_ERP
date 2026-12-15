<?php

namespace Database\Seeders\Demo;

use App\Models\Commercial\Shipment;
use App\Models\Logistics\Booking;
use App\Models\Logistics\Container;
use App\Models\Logistics\FreightBill;
use App\Models\Logistics\ShipmentEvent;
use Illuminate\Support\Facades\DB;

/**
 * The shipping side of the stage (planned onto ExportLcSeeder's timeline): forwarder bookings, containers with seals,
 * tracking events from cargo receipt to arrival, and freight / C&F / haulage bills (some paid, some open) for the six
 * shipped orders; bookings only for the three planned shipments (O07, O08, first drop of O11).
 */
class LogisticsSeeder
{
    /** Where each shipment changes ship and how many days after sailing. */
    private const TRANSSHIP = ['O01' => ['Colombo, Sri Lanka', 4], 'O02' => ['Colombo, Sri Lanka', 4], 'O03' => ['Colombo, Sri Lanka', 4],
        'O04' => ['Colombo, Sri Lanka', 4], 'O05' => ['Singapore', 6], 'O06' => ['Colombo, Sri Lanka', 4]];

    /** Owner codes (invented, ending in U) of the lines each forwarder books with. */
    private const OWNER = ['FWD-BEN' => 'BFKU', 'FWD-OCE' => 'OQLU', 'FWD-SKY' => 'SKYU'];

    /** Booking prefix per forwarder. */
    private const PREFIX = ['FWD-BEN' => 'BFF', 'FWD-OCE' => 'OLB', 'FWD-SKY' => 'SKY'];

    /** Bill number prefixes per vendor code. */
    private const BILLNO = ['FWD-BEN' => 'BFF/INV/26/', 'FWD-OCE' => 'OLB/INV/26/', 'CNF-RAH' => 'RCA/26/', 'CNF-CSC' => 'CSC/CNF/26/', 'TRN-MET' => 'MTC/TR/26/'];

    private static int $billSerial = 4100;

    // ------------------------------------------------------------------ shipped orders

    public function shipped(ExportLcSeeder $s, string $key, array $spec): void
    {
        $d = $s->dates($key);
        $boxes = $s->containersFor($s->pack($key)['cbm']);
        $serial = (int) substr($key, 1);
        $fwd = $s->party($spec['fwd']);

        // Booking with the forwarder, one per container type.
        $groups = [];
        foreach ($boxes as [$size]) {
            $groups[$size] = ($groups[$size] ?? 0) + 1;
        }
        $i = 0;
        foreach ($groups as $size => $count) {
            $i++;
            $s->at($d['book'], 25, function () use ($s, $key, $spec, $d, $size, $count, $i, $fwd) {
                $cutOff = ($d['D'] <= 0)
                    ? $d['S'] . ' 12:00:00'
                    : Demo::day($d['S'], -1) . ' 17:00:00';
                $remarks = match ($key) {
                    'O01', 'O04' => 'Cut-off extended by the line to the sailing day because the cargo left the factory late (see shipment remarks). Late gate-in surcharge billed.',
                    'O06' => 'Space confirmed on ' . $spec['vessel'] . ' ' . $spec['voy'] . ' after one week of waiting for a slot; the later sailing is why loading was 5 days after ex-factory.',
                    default => 'Space confirmed on ' . $spec['vessel'] . ' ' . $spec['voy'] . '.',
                };
                Booking::create(['shipment_id' => $s->id['shipment'][$key], 'forwarder_id' => $fwd,
                    'booking_no' => sprintf('%s-BK-%s-%02d', self::PREFIX[$spec['fwd']], date('ymd', strtotime($d['book'])), $i),
                    'booked_on' => $d['book'], 'cut_off' => $cutOff, 'container_type' => $size, 'container_qty' => $count,
                    'vessel' => $spec['vessel'] . ' ' . $spec['voy'], 'etd' => $d['S'], 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            });
        }

        // Dates of the cargo milestones. D = 0: everything in one day; otherwise received and stuffed in the days after ex-factory.
        $same = $d['D'] <= 0;
        $received = $same ? $d['E'] : Demo::day($d['E'], 1);
        $stuffed = $same ? $d['E'] : min(Demo::day($d['E'], 2), Demo::day($d['S'], -1));
        $t = $same ? ['06:40', '08:55', '12:10', '15:30', '19:20', '23:10'] : ['10:00', '11:30', '14:10', '16:45', '09:40', '21:15'];

        // Containers and seals, entered when the cargo is stuffed.
        $s->at($stuffed, 35, function () use ($s, $key, $spec, $boxes, $serial) {
            foreach ($boxes as $n => [$size, $cbm]) {
                Container::create(['shipment_id' => $s->id['shipment'][$key], 'container_no' => $s->containerNo(self::OWNER[$spec['fwd']], 410000 + $serial * 1371 + $n * 913),
                    'seal_no' => 'BD' . (620000 + $serial * 331 + $n * 17), 'size' => $size, 'cbm' => $cbm, 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            }
        });

        // Tracking events.
        $load = DB::table('ports')->where('id', $s->o[$key]->loading_port_id)->value('name');
        $dest = DB::table('ports as p')->join('countries as c', 'c.id', '=', 'p.country_id')->where('p.id', $s->o[$key]->destination_port_id)->selectRaw("concat(p.name, ', ', c.name) as n")->value('n');
        $ev = fn (string $date, int $prio, string $event, string $time, ?string $place = null, ?string $note = null) => $s->at($date, $prio, fn () => ShipmentEvent::create([
            'shipment_id' => $s->id['shipment'][$key], 'event' => $event, 'happened_at' => $date . ' ' . $time . ':00', 'location' => $place, 'note' => $note,
            'status' => 'Active', 'entry_id' => $s->admin('shamima')]));

        $ev($received, 35, 'cargo_received', $t[0], 'Forwarder CFS, Chattogram');
        $ev($stuffed, 36, 'stuffed', $t[1], 'Forwarder CFS, Chattogram', count($boxes) > 1 ? count($boxes) . ' containers sealed' : null);
        $ev($d['gate'], 50, 'gate_in', $t[2], $load);
        $ev($d['boe'], 52, 'customs_cleared', $t[3], 'Chattogram Customs House');
        $ev($d['S'], 65, 'loaded', $t[4], $load);
        $ev($d['S'], 66, 'departed', $t[5], $load);
        [$via, $after] = self::TRANSSHIP[$key];
        $trans = Demo::day($d['S'], $after);
        if ($trans <= Demo::TODAY) {
            $ev($trans, 65, 'transshipment', '13:20', $via, 'Moved to the mother vessel');
        }
        $eta = Demo::day($d['S'], $spec['transit']);
        if ($key === 'O01') {
            $ev($eta, 65, 'arrived', '10:30', $dest);
            $ev(Demo::day($eta, 2), 65, 'import_cleared', '15:10', $dest);
        }
        if ($key === 'O04') {
            // A missed feeder connection: the ETA moves two days and the buyer is told.
            $s->at('2026-12-09', 65, function () use ($s, $key, $eta) {
                $new = Demo::day($eta, 2);
                ShipmentEvent::create(['shipment_id' => $s->id['shipment'][$key], 'event' => 'delay', 'happened_at' => '2026-12-09 15:20:00', 'location' => null,
                    'note' => 'Feeder connection missed at Colombo (berth wait). New ETA Gothenburg ' . date('d M Y', strtotime($new)) . ', was ' . date('d M', strtotime($eta)) . '.',
                    'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
                Shipment::find($s->id['shipment'][$key])->update(['eta' => $new, 'edit_id' => $s->admin('shamima')]);
            });
        }

        $this->freight($s, $key, $spec, $boxes);
    }

    // ------------------------------------------------------------------ freight, C&F and haulage bills

    private function freight(ExportLcSeeder $s, string $key, array $spec, array $boxes): void
    {
        $d = $s->dates($key);
        $S = $d['S'];
        $n40 = count(array_filter($boxes, fn ($b) => $b[0] !== '20GP'));
        $n20 = count($boxes) - $n40;
        $n = count($boxes);
        $dest = DB::table('ports')->where('id', $s->o[$key]->destination_port_id)->value('name');
        $boxText = ($n40 ? $n40 . ' x 40ft' : '') . ($n40 && $n20 ? ' + ' : '') . ($n20 ? $n20 . ' x 20ft' : '');

        // [vendor code, cost head id, bill days after B/L, due days after bill, amount BDT, remarks, paid fraction (null = open), paid days after bill]
        $bills = [
            [$spec['fwd'], 5, 2, 15, 7500 + 1500 * $n, 'B/L, delivery order and courier, ' . $boxText . '.', $this->paid($key, 'doc'), $this->paidDays($key, 'doc')],
            [$spec['fwd'], 3, 2, 15, 9800 * $n20 + 14200 * $n40, 'Terminal handling at Chattogram, ' . $boxText . '.', $this->paid($key, 'thc'), $this->paidDays($key, 'thc')],
            [$spec['cnf'], 2, 3, 10, 14000 + 6500 * $n, 'Export clearance and C&F commission, bill of export ' . $spec['boe'] . '.', $this->paid($key, 'cnf'), $this->paidDays($key, 'cnf')],
        ];
        if (in_array($key, ['O03', 'O04', 'O05', 'O06'], true)) {
            $bills[] = ['TRN-MET', 4, 1, 10, 34500 * $n40 + 26500 * $n20, 'Covered-van haulage factory to Chattogram, ' . $boxText . '.', $this->paid($key, 'trk'), $this->paidDays($key, 'trk')];
        }
        if ($key === 'O05') {
            $bills[] = [$spec['fwd'], 1, 1, 15, 560000 * $n40 + 330000 * $n20, 'Ocean freight Chattogram to ' . $dest . ', ' . $boxText . '. Prepaid at the buyer\'s request, to be recharged.', 1.0, 6];
        }
        if (in_array($key, ['O01', 'O04'], true)) {
            $bills[] = [$spec['fwd'], 6, 2, 15, $key === 'O01' ? 12000 : 18000, 'Late gate-in surcharge: cargo reached the port on the sailing day.', $this->paid($key, 'oth'), $this->paidDays($key, 'oth')];
        }

        foreach ($bills as [$vendor, $head, $billAfter, $dueAfter, $amount, $remarks, $fraction, $paidAfter]) {
            $billOn = Demo::day($S, $billAfter);
            $no = self::BILLNO[$vendor] . (++self::$billSerial);
            $s->at($billOn, 70, fn () => $s->as('rubel', function () use ($s, $key, $vendor, $head, $billOn, $dueAfter, $amount, $remarks, $no) {
                $bill = FreightBill::create(['shipment_id' => $s->id['shipment'][$key], 'vendor_id' => $s->party($vendor), 'cost_head_id' => $head, 'bill_no' => $no, 'bill_on' => $billOn,
                    'due_on' => Demo::day($billOn, $dueAfter), 'amount' => $amount, 'currency_id' => $s->cur('BDT'), 'exchange_rate' => 1, 'base_amount' => $amount,
                    'paid_amount' => 0, 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => $s->admin('rubel')]);
                $s->id['freight'][$no] = $bill->id;
            }));
            if ($fraction) {
                $paidOn = Demo::day($billOn, $paidAfter);
                $s->at($paidOn, 75, fn () => $s->as('rubel', function () use ($s, $no, $amount, $fraction, $paidOn) {
                    $paid = round($amount * $fraction, 2);
                    FreightBill::find($s->id['freight'][$no])->update(['paid_amount' => $paid, 'paid_on' => $paidOn, 'account_id' => 2, 'edit_id' => $s->admin('rubel'),
                        'remarks' => DB::table('freight_bills')->where('id', $s->id['freight'][$no])->value('remarks') . ($fraction < 1 ? ' Part paid, balance after the agent\'s statement is agreed.' : '')]);
                }));
            }
        }
    }

    /** The share of a bill already paid, by order and kind of charge: 1 = in full, 0.5 = half, null = still open. */
    private function paid(string $key, string $kind): ?float
    {
        return [
            'O01' => ['doc' => 1.0, 'thc' => 1.0, 'cnf' => 1.0, 'oth' => 1.0],
            'O02' => ['doc' => 1.0, 'thc' => 1.0, 'cnf' => 0.5],
            'O03' => ['doc' => 1.0, 'thc' => 1.0, 'cnf' => 1.0],
            'O04' => ['doc' => 1.0, 'thc' => 1.0],
            'O05' => [],
            'O06' => ['doc' => 1.0],
        ][$key][$kind] ?? null;
    }

    private function paidDays(string $key, string $kind): int
    {
        return ['O01' => 9, 'O02' => 10, 'O03' => 12, 'O04' => 14, 'O05' => 6, 'O06' => 2][$key];
    }

    // ------------------------------------------------------------------ planned shipments: bookings only

    public function planned(ExportLcSeeder $s, string $key, array $spec): void
    {
        $s->at($spec['booked'], 25, function () use ($s, $key, $spec) {
            $sh = DB::table('shipments')->where('id', $s->id['shipment'][$key])->first(['etd', 'ex_factory_on']);
            $boxes = $s->containersFor((float) ($s->id['planned_cbm'][$key] ?? 0));
            $groups = [];
            foreach ($boxes as [$size]) {
                $groups[$size] = ($groups[$size] ?? 0) + 1;
            }
            $i = 0;
            foreach ($groups as $size => $count) {
                $i++;
                $confirmed = $spec['confirmed'];
                $no = sprintf('%s-%s-%s-%02d', self::PREFIX[$spec['fwd']], $confirmed ? 'BK' : 'REQ', date('ymd', strtotime($spec['booked'])), $i);
                $remarks = $confirmed
                    ? 'Space confirmed on ' . $spec['vessel'] . ' ' . $spec['voy'] . '. Containers are estimated from the planned cartons; final count after packing.'
                    : 'REQUESTED, not confirmed yet: the forwarder is waiting for the line to release space for the first week of January. Reference is the forwarder\'s request number.';
                Booking::create(['shipment_id' => $s->id['shipment'][$key], 'forwarder_id' => $s->party($spec['fwd']), 'booking_no' => $no, 'booked_on' => $spec['booked'],
                    'cut_off' => Demo::day($sh->etd, -2) . ' 17:00:00', 'container_type' => $size, 'container_qty' => $count,
                    'vessel' => $spec['vessel'] ? $spec['vessel'] . ' ' . $spec['voy'] : null, 'etd' => $sh->etd, 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => $s->admin('shamima')]);
            }
        });
    }
}
