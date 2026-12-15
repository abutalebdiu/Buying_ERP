<?php

namespace Database\Seeders\Demo;

use App\Lib\Audit;
use App\Models\Quality\AqlPlan;
use App\Models\Quality\Capa;
use App\Models\Quality\DefectCode;
use App\Models\Quality\Inspection;
use App\Models\Quality\InspectionDefect;
use App\Models\Quality\LabTest;
use App\Support\Qc;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Quality: AQL plans, defect codes, inspections with their defect lines (finished the way the Finish button does, so the
 * result follows the plan's accept / reject numbers), corrective actions, and lab tests.
 *
 * Dates follow each order's T&A tasks (inline / pre-final / final inspection). Inspections still to come are booked with a
 * future date and stay open (the app has no "planned" status: an open inspection is "In progress").
 */
class QcSeeder
{
    private array $plan = [];

    private array $code = [];

    /** Defect code groups for picking realistic defects. */
    private const MAJOR = ['STI-01', 'STI-02', 'FAB-01', 'FAB-02', 'MEA-01', 'FIN-01', 'FIN-02', 'PKG-01'];

    private const MINOR = ['STI-03', 'STI-04', 'STI-05', 'FAB-03', 'FAB-04', 'FIN-03', 'FIN-04', 'MEA-02', 'PKG-02', 'PKG-03'];

    /** Which plan a buyer's orders are inspected to. */
    private const PLAN_OF = ['NORDLYS' => 'strict', 'BELLAVITA' => 'strict', 'RHEIN' => 'outer', 'IBERIA' => 'std', 'THAMES' => 'std', 'LONESTAR' => 'std', 'ANADOLU' => 'std'];

    /** Third-party inspection company of a buyer's finals (users.short_company_name); none = own staff only. */
    private const THIRD = ['NORDLYS' => 'PROCHECK', 'BELLAVITA' => 'GLOBALINSPECT', 'RHEIN' => 'GLOBALINSPECT', 'IBERIA' => 'PROCHECK', 'LONESTAR' => 'PROCHECK', 'ANADOLU' => 'GLOBALINSPECT', 'THAMES' => null];

    public function handle(): void
    {
        $this->plansAndCodes();
        $this->inspections();
        $this->labTests();
    }

    // ------------------------------------------------------------------ plans and codes

    private function plansAndCodes(): void
    {
        $plans = [
            'strict' => ['General II, major 1.5 / minor 2.5 (kids and premium programmes)', 0, 1.5, 2.5],
            'std' => ['General II, major 2.5 / minor 4.0 (standard garments)', 0, 2.5, 4.0],
            'outer' => ['General II, major 1.5 / minor 4.0 (outerwear and workwear)', 0, 1.5, 4.0],
        ];
        SqData::doAs('jahangir', '2026-10-15 15:00:00', function () use ($plans) {
            foreach ($plans as $k => [$name, $c, $maj, $min]) {
                $this->plan[$k] = AqlPlan::create(['name' => $name, 'inspection_level' => 'II', 'aql_critical' => $c, 'aql_major' => $maj, 'aql_minor' => $min,
                    'status' => 'Active', 'entry_id' => SqData::admin('jahangir')])->id;
            }
        });

        // code => [English, Bangla, severity]
        $codes = [
            'MEA-01' => ['Measurement out of tolerance (chest, waist, length)', 'মাপ সহনসীমার বাইরে (বুক, কোমর, দৈর্ঘ্য)', 'major'],
            'MEA-02' => ['Measurement near the tolerance limit', 'মাপ সহনসীমার কিনারায়', 'minor'],
            'STI-01' => ['Open or broken seam', 'সেলাই খোলা বা ছেঁড়া', 'major'],
            'STI-02' => ['Skipped or broken stitches', 'সেলাইয়ে ফোঁড় বাদ বা ছেঁড়া', 'major'],
            'STI-03' => ['Uneven or wavy stitching', 'অসমান বা ঢেউ-খেলানো সেলাই', 'minor'],
            'STI-04' => ['Loose threads not trimmed', 'সুতা না কাটা', 'minor'],
            'STI-05' => ['Seam puckering', 'সেলাই কুঁচকে যাওয়া', 'minor'],
            'FAB-01' => ['Hole, cut or run in the fabric', 'কাপড়ে ফুটো, কাটা বা রান', 'major'],
            'FAB-02' => ['Shade variation between panels', 'প্যানেলে রঙের তারতম্য', 'major'],
            'FAB-03' => ['Slubs, neps or knots', 'কাপড়ে গিঁট বা মোটা সুতা', 'minor'],
            'FAB-04' => ['Needle line or mark on the fabric', 'কাপড়ে সুঁইয়ের দাগ', 'minor'],
            'PRT-01' => ['Print misplaced or off register', 'প্রিন্ট জায়গামতো নেই বা সরে গেছে', 'major'],
            'PRT-02' => ['Print cracking or peeling', 'প্রিন্ট ফাটা বা উঠে যাওয়া', 'major'],
            'PRT-03' => ['Print smudge or small ink spot', 'প্রিন্টে কালির দাগ', 'minor'],
            'FIN-01' => ['Stain, oil or dirt mark visible', 'দাগ, তেল বা ময়লা দেখা যাচ্ছে', 'major'],
            'FIN-02' => ['Missing or wrong label', 'লেবেল নেই বা ভুল', 'major'],
            'FIN-03' => ['Poor pressing, creases', 'ইস্ত্রি ভালো না, ভাঁজ', 'minor'],
            'FIN-04' => ['Label or hangtag crooked', 'লেবেল বা হ্যাংট্যাগ বাঁকা', 'minor'],
            'FIN-05' => ['Zipper or button faulty', 'জিপার বা বোতাম ত্রুটিপূর্ণ', 'major'],
            'PKG-01' => ['Wrong packing ratio or assortment', 'প্যাকিং অনুপাত বা অ্যাসর্টমেন্ট ভুল', 'major'],
            'PKG-02' => ['Polybag torn or warning sticker missing', 'পলিব্যাগ ছেঁড়া বা সতর্কতা স্টিকার নেই', 'minor'],
            'PKG-03' => ['Carton marking unclear or wrong', 'কার্টনের মার্কিং অস্পষ্ট বা ভুল', 'minor'],
            'CRI-01' => ['Broken needle or metal contamination', 'ভাঙা সুঁই বা ধাতব কণা', 'critical'],
            'CRI-02' => ['Restricted chemical above the limit', 'নিষিদ্ধ রাসায়নিক সীমার বেশি', 'critical'],
            'CRI-03' => ['Sharp point or small part that can come off (kids)', 'ধারালো অংশ বা খুলে যাওয়া ছোট অংশ (শিশু)', 'critical'],
        ];
        SqData::doAs('jahangir', '2026-10-15 15:20:00', function () use ($codes) {
            foreach ($codes as $c => [$en, $bn, $sev]) {
                $this->code[$c] = DefectCode::create(['code' => $c, 'name' => $en, 'name_bn' => $bn, 'severity' => $sev, 'status' => 'Active', 'entry_id' => SqData::admin('jahangir')])->id;
            }
        });
    }

    // ------------------------------------------------------------------ inspections

    private function inspections(): void
    {
        $specs = [];
        // Orders already shipped or closed: inline, pre-final and final, all done.
        foreach (['O01', 'O02', 'O03', 'O04', 'O05', 'O06'] as $key) {
            $o = SqData::o($key);
            $inline = SqData::taDate($o['id'], 'Inline inspection');
            $final = SqData::taDate($o['id'], 'Final inspection');
            $pre = SqData::addDays($final, -5);
            [$planned, $actual] = SqData::ta($o['id'], 'Pre-final inspection');
            foreach ([$actual, $planned] as $c) {
                if ($c && $c < $final && $c > $inline) {
                    $pre = $c;
                    break;
                }
            }
            $specs[] = ['key' => $key, 'type' => 'inline', 'on' => $inline, 'lot' => $this->share($o['qty'], 0.4), 'want' => 'pass'];
            $specs[] = ['key' => $key, 'type' => 'pre_final', 'on' => $pre, 'lot' => $this->share($o['qty'], 0.85), 'want' => 'pass'];
            $specs[] = ['key' => $key, 'type' => 'final', 'on' => $final, 'lot' => $o['qty'], 'want' => 'pass', 'third' => true];
        }
        $this->story($specs);

        // Orders in production.
        $o7 = SqData::o('O07');
        $o8 = SqData::o('O08');
        $o11 = SqData::o('O11');
        $specs[] = ['key' => 'O07', 'type' => 'inline', 'on' => '2026-12-05', 'lot' => $this->share($o7['qty'], 0.4), 'want' => 'fail', 'capa' => 'O07',
            'defects' => [['MEA-01', 8], ['STI-01', 4], ['STI-04', 6], ['FIN-03', 3]], 'remarks' => 'Waist measurement drifting out of tolerance on sizes 34 to 38; 20 pcs measured per bundle.'];
        $specs[] = ['key' => 'O07', 'type' => 'inline', 'on' => '2026-12-10', 'lot' => $this->share($o7['qty'], 0.55), 'want' => 'pass', 'defects' => [['MEA-02', 4], ['STI-04', 5], ['STI-03', 3]],
            'remarks' => 'Re-check after the pattern was corrected and the affected bundles re-cut: measurements back in tolerance.'];
        $specs[] = ['key' => 'O07', 'type' => 'pre_final', 'on' => '2026-12-15', 'lot' => $this->share($o7['qty'], 0.8), 'want' => 'open', 'defects' => [['MEA-02', 3], ['STI-04', 5]],
            'remarks' => 'Started today; 140 of the 200 sample pieces checked, rest tomorrow.'];
        $specs[] = ['key' => 'O07', 'type' => 'final', 'on' => '2026-12-19', 'lot' => $o7['qty'], 'want' => 'planned', 'third' => true];
        $specs[] = ['key' => 'O08', 'type' => 'inline', 'on' => '2026-12-11', 'lot' => $this->share($o8['qty'], 0.4), 'want' => 'fail', 'capa' => 'O08',
            'defects' => [['FAB-02', 7], ['STI-02', 5], ['STI-04', 8], ['FIN-04', 3]], 'remarks' => 'Indigo shade variation between panels of the same garment; skipped stitches on back-pocket attach.'];
        $specs[] = ['key' => 'O08', 'type' => 'final', 'on' => '2026-12-25', 'lot' => $o8['qty'], 'want' => 'planned', 'third' => true];
        $specs[] = ['key' => 'O09', 'type' => 'inline', 'on' => SqData::taDate(SqData::o('O09')['id'], 'Inline inspection'), 'lot' => $this->share(SqData::o('O09')['qty'], 0.4), 'want' => 'planned'];
        $specs[] = ['key' => 'O09', 'type' => 'final', 'on' => SqData::taDate(SqData::o('O09')['id'], 'Final inspection'), 'lot' => SqData::o('O09')['qty'], 'want' => 'planned', 'third' => true];
        $specs[] = ['key' => 'O10', 'type' => 'inline', 'on' => SqData::taDate(SqData::o('O10')['id'], 'Inline inspection'), 'lot' => $this->share(SqData::o('O10')['qty'], 0.4), 'want' => 'planned'];
        $specs[] = ['key' => 'O10', 'type' => 'final', 'on' => SqData::taDate(SqData::o('O10')['id'], 'Final inspection'), 'lot' => SqData::o('O10')['qty'], 'want' => 'planned'];
        $specs[] = ['key' => 'O11', 'type' => 'inline', 'on' => '2026-12-05', 'lot' => $this->share($o11['qty'], 0.3), 'want' => 'pass'];
        $specs[] = ['key' => 'O11', 'type' => 'pre_final', 'on' => '2026-12-16', 'lot' => 15000, 'want' => 'planned', 'remarks' => 'First drop of 15,000 pcs (ex-factory 20 Dec).'];
        $specs[] = ['key' => 'O11', 'type' => 'final', 'on' => '2026-12-17', 'lot' => 15000, 'want' => 'planned', 'third' => true, 'remarks' => 'First drop of 15,000 pcs (ex-factory 20 Dec).'];
        $specs[] = ['key' => 'O12', 'type' => 'inline', 'on' => SqData::taDate(SqData::o('O12')['id'], 'Inline inspection'), 'lot' => $this->share(SqData::o('O12')['qty'], 0.4), 'want' => 'planned'];
        $specs[] = ['key' => 'O12', 'type' => 'final', 'on' => SqData::taDate(SqData::o('O12')['id'], 'Final inspection'), 'lot' => SqData::o('O12')['qty'], 'want' => 'planned', 'third' => true];

        // Everything is entered in date order, so the inspection numbers follow the calendar.
        $order = ['inline' => 1, 'pre_final' => 2, 'final' => 3];
        usort($specs, fn ($a, $b) => [$a['on'], $a['key'], $order[$a['type']]] <=> [$b['on'], $b['key'], $order[$b['type']]]);
        $n = 0;
        foreach ($specs as $spec) {
            $this->inspect($spec, $n++);
        }
    }

    /** The shipped orders' special cases: O04 passes with one minor re-work, O06 fails its final and passes the re-inspection. */
    private function story(array &$specs): void
    {
        foreach ($specs as &$s) {
            if ($s['key'] === 'O04' && $s['type'] === 'final') {
                $s['defects'] = [['STI-02', 3], ['STI-04', 7], ['FIN-04', 3], ['PKG-02', 2]];
                $s['capa'] = 'O04';
                $s['remarks'] = 'Passed. Loose threads and a few crooked hangtags found in the sample; factory re-works the affected cartons before sealing.';
            }
            if ($s['key'] === 'O06' && $s['type'] === 'final') {
                $s['want'] = 'fail';
                $s['defects'] = [['STI-01', 6], ['FIN-05', 4], ['STI-04', 8], ['FIN-04', 3]];
                $s['capa'] = 'O06';
                $s['remarks'] = 'Failed: open pocket seams and faulty zipper pullers above the accept number. Goods held; corrective action required before re-inspection.';
            }
        }
        unset($s);
        $o = SqData::o('O06');
        $specs[] = ['key' => 'O06', 'type' => 'final', 'on' => '2026-12-02', 'lot' => $o['qty'], 'want' => 'pass', 'third' => true,
            'defects' => [['STI-01', 2], ['FIN-05', 1], ['STI-04', 6]], 'remarks' => 'Re-inspection after 100% re-check of pockets and zippers: passed.'];
    }

    private function share(float $qty, float $part): float
    {
        return (float) (round($qty * $part / 100) * 100);
    }

    /** Creates one inspection and takes it as far as the story says: planned (open, future), in progress, passed or failed. */
    private function inspect(array $s, int $n): void
    {
        $o = SqData::o($s['key']);
        $buyerPlan = $this->plan[self::PLAN_OF[$o['buyer']]];
        $third = ! empty($s['third']) && self::THIRD[$o['buyer']] ? SqData::user(self::THIRD[$o['buyer']]) : null;
        $inspector = SqData::emp($n % 2 === 0 ? 'EMP-008' : 'EMP-009');
        $future = $s['on'] > Demo::TODAY;
        $createdOn = $future ? ($s['want'] === 'planned' ? SqData::addDays(Demo::TODAY, -(1 + $n % 4)) : Demo::TODAY) : $s['on'];
        $jah = SqData::admin('jahangir');

        $ins = SqData::doAs('jahangir', $createdOn . ' 08:40:00', fn () => Inspection::create([
            'order_id' => $o['id'], 'order_delivery_id' => null, 'factory_id' => $o['factory_id'], 'type' => $s['type'], 'inspected_on' => $s['on'], 'inspector_id' => $inspector,
            'third_party_id' => $third, 'aql_plan_id' => $buyerPlan, 'lot_qty' => $s['lot'], 'remarks' => $s['remarks'] ?? ($s['want'] === 'planned' ? 'Booked for ' . Carbon::parse($s['on'])->format('d M') . '; planned, not yet carried out.' : null),
            'status' => 'Active', 'entry_id' => $jah,
        ]));
        if ($s['want'] === 'planned') {
            return;
        }

        $plan = Qc::plan((float) $s['lot'], DB::table('aql_plans')->where('id', $buyerPlan)->first());
        $defects = $s['defects'] ?? $this->autoDefects($o, $plan, $s['want']);
        SqData::doAs('jahangir', $s['on'] . ' 11:30:00', function () use ($ins, $defects) {
            foreach ($defects as [$code, $qty]) {
                InspectionDefect::create(['inspection_id' => $ins->id, 'defect_code_id' => $this->code[$code], 'qty' => $qty, 'remark' => null]);
            }
        });
        if ($s['want'] === 'open') {
            return;
        }

        // What Finish does: counts from the defect lines, result from the plan, then the record is fixed.
        SqData::doAs('jahangir', $s['on'] . ' 17:10:00', function () use ($ins, $s, $jah) {
            $ins->refreshCounts();
            $ins->refresh();
            $plan = $ins->samplingPlan();
            $result = Qc::result($plan, (int) $ins->critical, (int) $ins->major, (int) $ins->minor);
            if ($result !== $s['want']) {
                throw new \RuntimeException("QC seed: {$s['key']} {$s['type']} {$s['on']} was meant to {$s['want']} but the plan says {$result} (major {$ins->major}, minor {$ins->minor}, accept " . ($plan['major']['ac'] ?? '?') . '/' . ($plan['minor']['ac'] ?? '?') . ')');
            }
            $ins->forceFill(['sample_qty' => $plan['sample'], 'result' => $result, 'finished_by' => $jah, 'finished_at' => now(), 'edit_id' => $jah])->save();
            Audit::record('updated', $ins, ['result' => null], ['result' => $result, 'sample' => $plan['sample'], 'critical' => $ins->critical, 'major' => $ins->major, 'minor' => $ins->minor]);
        });

        if (! empty($s['capa'])) {
            $this->capa($s['capa'], $ins, $s['on']);
        }
    }

    /** Defects that fit the plan: a passing inspection stays at or below the accept numbers; a failing one goes over the major accept number. */
    private function autoDefects(array $o, array $plan, string $want): array
    {
        $acMajor = $plan['major']['ac'];
        $acMinor = $plan['minor']['ac'];
        $major = $want === 'pass' ? mt_rand(1, max(1, (int) floor($acMajor * 0.5))) : $acMajor + mt_rand(2, 4);
        $minor = $want === 'pass' ? mt_rand((int) floor($acMinor * 0.3), (int) floor($acMinor * 0.7)) : mt_rand(2, 6);

        return array_merge($this->spread(self::MAJOR, $major), $this->spread(self::MINOR, $minor));
    }

    /** $total pieces split across 2 to 4 different defect codes. */
    private function spread(array $pool, int $total): array
    {
        if ($total < 1) {
            return [];
        }
        $k = min($total, mt_rand(2, 4));
        $keys = (array) array_rand($pool, $k);
        $left = $total;
        $out = [];
        foreach ($keys as $i => $key) {
            $q = $i === count($keys) - 1 ? $left : mt_rand(1, max(1, $left - (count($keys) - 1 - $i)));
            $q = max(1, min($q, $left - (count($keys) - 1 - $i)));
            $left -= $q;
            $out[] = [$pool[$key], $q];
        }

        return $out;
    }

    // ------------------------------------------------------------------ corrective actions

    private function capa(string $which, Inspection $ins, string $on): void
    {
        $specs = [
            'O04' => ['Packing line rushed in the last two days: loose threads left and hangtags attached crooked.', 'Re-work 240 pcs (trim threads, re-attach hangtags) before the cartons are sealed; briefing for the packing supervisor.', 'EMP-008', 1, 1],
            'O06' => ['Bartack program not reset on two machines after the pocket-bag change, and zipper tape of lot 2 was cut short.', 'Re-sew every affected pocket, 100% check of zipper pullers by QC before re-inspection, reset the bartack program and keep a first-piece check each shift.', 'EMP-005', 2, 2],
            'O07' => ['Grading error on the waist for sizes 34 to 38 (cutting table 2) and shrinkage allowance taken from the older twill.', 'Re-cut the affected bundles, correct the grading file, measure 20 pcs of every bundle for the next three days.', 'EMP-003', 4, 4],
            'O08' => ['Indigo lot 2 drifts in shade towards the selvedge; panels from the roll edge were mixed with centre panels.', 'Sort cut panels into shade bands and re-issue by band; ask the mill for a shade report on lot 2; QC re-inspects inline on 18 Dec.', 'EMP-003', 7, null],
        ];
        [$root, $action, $owner, $dueDays, $closeDays] = $specs[$which];
        $close = $closeDays === null ? null : SqData::cap(SqData::addDays($on, $closeDays));
        SqData::doAs('jahangir', SqData::addDays($on, 0) . ' 17:40:00', function () use ($ins, $root, $action, $owner, $dueDays, $on, $close) {
            $capa = Capa::create(['inspection_id' => $ins->id, 'root_cause' => $root, 'action' => $action, 'owner_id' => SqData::emp($owner), 'due_on' => SqData::addDays($on, $dueDays),
                'closed_on' => null, 'status' => 'Active', 'entry_id' => SqData::admin('jahangir')]);
            $this->closing = $capa;
        });
        if ($close) {
            SqData::doAs('jahangir', $close . ' 15:20:00', fn () => $this->closing->update(['closed_on' => $close, 'edit_id' => SqData::admin('jahangir')]));
        }
    }

    private ?Capa $closing = null;

    // ------------------------------------------------------------------ lab tests

    private function labTests(): void
    {
        $knit = ['AG-TS300', 'TH-LG820', 'BV-PL710', 'NF-HD520', 'BV-SW601', 'TH-HD840', 'NF-KT410', 'AG-PL310', 'IM-DR440'];
        $kids = ['NF-KT410', 'LS-KS120'];
        $names = ['WHT' => 'White', 'BLK' => 'Black', 'NVY' => 'Navy', 'CHA' => 'Charcoal', 'BGN' => 'Burgundy', 'OLV' => 'Olive', 'IND' => 'Indigo', 'KHK' => 'Khaki', 'HGR' => 'Heather grey',
            'BRG' => 'Bottle green', 'ECR' => 'Ecru', 'SKY' => 'Sky blue', 'MUS' => 'Mustard', 'RBL' => 'Royal blue', 'PNK' => 'Pink', 'RED' => 'Red'];
        $labs = ['knit' => SqData::user('TEXCHECK'), 'woven' => SqData::user('QUALIASSURE')];
        $report = ['knit' => 410, 'woven' => 120];
        $tests = [];
        foreach (SqData::$orders as $key => $o) {
            if (! in_array($o['status'], ['Confirmed', 'In production', 'Shipped', 'Closed'], true)) {
                continue;
            }
            $isKnit = in_array($o['style_no'], $knit, true);
            $lab = $isKnit ? 'knit' : 'woven';
            $colours = array_values(array_unique($o['rows']->pluck('color')->all()));
            $sent = SqData::addDays($o['conf'], 3 + crc32($key) % 3);
            $rows = [['weight', 'Fabric weight ' . ($isKnit ? '161 against 160 GSM' : 'within ±5% of the spec GSM'), 3, null],
                ['shrinkage', 'After 3 washes at 40 C: length -3.1%, width -2.2% (limit ±5%)', 7, null]];
            foreach (array_slice($colours, 0, 2) as $c) {
                $rows[] = ['color_fastness', ($names[$c] ?? $c) . ' (' . $c . '): colour fastness to washing 4-5, perspiration acid/alkali 4', 6, $c];
            }
            $dark = $colours[0];
            $rows[] = ['color_fastness', ($names[$dark] ?? $dark) . ' (' . $dark . '): rubbing dry 4-5, wet 3-4', 5, $dark];
            if ($isKnit) {
                $rows[] = ['pilling', 'Pilling grade 4 after 2,000 revolutions (min 3-4)', 6, null];
            }
            if (in_array($o['style_no'], $kids, true)) {
                $rows[] = ['formaldehyde', 'Formaldehyde below 20 mg/kg (children\'s limit)', 8, null];
                $rows[] = ['azo', 'No banned azo amines detected', 8, null];
            }
            if (in_array($o['style_no'], ['LS-DJ100', 'RK-JK900', 'IM-DJ330', 'LS-WJ110'], true)) {
                $rows[] = ['strength', 'Seam strength (side seam) above the 140 N minimum', 6, null];
            }
            if ($key === 'O16') {
                $sent = '2026-12-10'; // samples went out this week: results still to come
            }
            foreach ($rows as $i => [$type, $note, $days, $colour]) {
                $s = SqData::addDays($sent, $i % 2);
                $tests[] = ['key' => $key, 'type' => $type, 'note' => $note, 'sent' => $s, 'result_on' => SqData::addDays($s, $days), 'lab' => $lab, 'result' => 'pass', 'colour' => $colour];
            }
        }

        // O08: wet rubbing failed on the indigo; retest after the new wash recipe passed.
        foreach ($tests as &$t) {
            if ($t['key'] === 'O08' && $t['type'] === 'color_fastness' && str_contains($t['note'], 'rubbing')) {
                $t['result'] = 'fail';
                $t['note'] = 'Indigo (IND): wet rubbing grade 2 (minimum 3). Dry rubbing 4. Wash recipe to be changed.';
                $retest = ['key' => 'O08', 'type' => 'color_fastness', 'note' => 'Retest after the revised stone-wash recipe: wet rubbing grade 3, dry 4. Passed.', 'sent' => SqData::addDays($t['result_on'], 2),
                    'result_on' => SqData::addDays($t['result_on'], 8), 'lab' => 'woven', 'result' => 'pass'];
            }
        }
        unset($t);
        if (isset($retest)) {
            $tests[] = $retest;
        }

        usort($tests, fn ($a, $b) => [$a['sent'], $a['key'], $a['type']] <=> [$b['sent'], $b['key'], $b['type']]);
        foreach ($tests as $t) {
            if ($t['sent'] > Demo::TODAY) {
                continue;
            }
            $o = SqData::o($t['key']);
            $pending = $t['result_on'] > Demo::TODAY;
            $test = SqData::doAs('jahangir', $t['sent'] . ' 10:00:00', fn () => LabTest::create([
                'order_id' => $o['id'], 'style_id' => $o['style_id'], 'lab_id' => $labs[$t['lab']], 'test_type' => $t['type'], 'sent_on' => $t['sent'], 'result_on' => null, 'result' => 'pending',
                'report_no' => null, 'remarks' => 'Sample sent' . (! empty($t['colour']) ? ' (colour ' . $t['colour'] . ')' : '') . ($pending ? '; result awaited.' : '.'), 'status' => 'Active', 'entry_id' => SqData::admin('jahangir'),
            ]));
            if ($pending) {
                continue;
            }
            $no = $report[$t['lab']]++;
            $reportNo = ($t['lab'] === 'knit' ? 'TXC/' : 'QAT-') . date('ym', strtotime($t['result_on'])) . '-' . $no;
            SqData::doAs('jahangir', $t['result_on'] . ' 14:30:00', fn () => $test->update(['result_on' => $t['result_on'], 'result' => $t['result'], 'report_no' => $reportNo,
                'remarks' => $t['note'], 'edit_id' => SqData::admin('jahangir')]));
        }
    }
}
