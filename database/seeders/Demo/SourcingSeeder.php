<?php

namespace Database\Seeders\Demo;

use App\Http\Controllers\Admin\Sourcing\SourcingFlowController;
use App\Lib\Audit;
use App\Models\Crm\Communication;
use App\Models\Sourcing\ComparativeStatement;
use App\Models\Sourcing\ComplianceAudit;
use App\Models\Sourcing\FactoryEvaluation;
use App\Models\Sourcing\FactoryPo;
use App\Models\Sourcing\Nomination;
use App\Models\Sourcing\ProductionUpdate;
use App\Models\Sourcing\Rfq;
use App\Models\Sourcing\RfqQuote;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sourcing: factory evaluations and compliance audits, RFQs with quotes and comparative statements, nominations,
 * factory POs through their stages, and the factory's weekly production reports.
 *
 * Direct material bookings live in InventorySeeder (they feed the GRNs).
 */
class SourcingSeeder
{
    /** Quote ids of the winning quote per order key (filled by rfqs(), used by pos()). */
    private array $winner = [];

    /** Approval date of the statement per order key. */
    private array $approvedOn = [];

    public function handle(): void
    {
        $this->evaluations();
        $this->audits();
        $this->rfqs();
        $this->nominations();
        $this->pos();
        $this->production();
    }

    // ------------------------------------------------------------------ evaluations and audits

    private function evaluations(): void
    {
        // [factory, evaluated on, type, score, grade, capacity pcs / month, sewing lines, valid until, status, entered on]
        $rows = [
            ['PADMA', '2025-11-04', 'initial', 90.5, 'A', 420000, 38, '2026-11-03', 'Inactive', '2026-10-16'],
            ['MEGHNA', '2025-12-09', 'initial', 79.0, 'B', 220000, 24, '2026-12-08', 'Inactive', '2026-10-16'],
            ['JAMUNA', '2026-03-10', 'initial', 80.0, 'B', 120000, 30, '2027-03-09', 'Active', '2026-10-16'],
            ['KARNA', '2026-04-22', 'initial', 76.5, 'B', 180000, 20, '2027-04-21', 'Active', '2026-10-17'],
            ['SURMA', '2026-05-18', 'initial', 88.0, 'A', 260000, 30, '2027-05-17', 'Active', '2026-10-17'],
            ['BRAHMA', '2026-09-15', 'initial', 64.5, 'C', 150000, 16, '2027-03-14', 'Active', '2026-10-17'],
            ['PADMA', '2026-10-19', 'periodic', 92.0, 'A', 450000, 40, '2027-10-18', 'Active', '2026-10-20'],
            ['MEGHNA', '2026-11-23', 'periodic', 82.5, 'B', 240000, 26, '2027-11-22', 'Active', '2026-11-24'],
        ];
        foreach ($rows as [$f, $on, $type, $score, $grade, $cap, $lines, $until, $status, $entered]) {
            SqData::doAs('sabbir', $entered . ' 11:20:00', fn () => FactoryEvaluation::create([
                'factory_id' => SqData::user($f), 'evaluated_on' => $on, 'type' => $type, 'score' => $score, 'grade' => $grade, 'capacity_pcs_month' => $cap,
                'lines' => $lines, 'valid_until' => $until, 'status' => $status, 'entry_id' => SqData::admin('sabbir'),
            ]));
        }
    }

    private function audits(): void
    {
        // [factory, type, audit firm, audited on, result, valid until (for a conditional result: the corrective action date)]
        $rows = [
            ['PADMA', 'bsci', 'Apex Social Audit Ltd', '2026-02-10', 'pass', '2027-02-09'],
            ['PADMA', 'fire', 'Delta Safety Assurance (BD)', '2026-06-15', 'pass', '2027-06-14'],
            ['MEGHNA', 'smeta', 'Meridian Compliance Services', '2026-03-24', 'pass', '2027-03-23'],
            ['MEGHNA', 'rsc', 'Delta Safety Assurance (BD)', '2026-05-12', 'pass', '2027-05-11'],
            ['JAMUNA', 'wrap', 'Apex Social Audit Ltd', '2026-01-28', 'pass', '2027-01-27'],
            ['JAMUNA', 'buyer_coc', 'Buyer audit team (Bellavita)', '2026-08-04', 'pass', '2027-08-03'],
            ['KARNA', 'bsci', 'Meridian Compliance Services', '2026-04-14', 'pass', '2027-04-13'],
            ['KARNA', 'chemical', 'GreenChem Assurance', '2026-07-21', 'pass', '2027-07-20'],
            ['SURMA', 'smeta', 'Meridian Compliance Services', '2026-08-19', 'conditional', '2026-11-30'],
            ['SURMA', 'fire', 'Delta Safety Assurance (BD)', '2026-10-05', 'pass', '2027-10-04'],
            ['BRAHMA', 'bsci', 'Apex Social Audit Ltd', '2026-01-14', 'pass', '2027-01-13'],
            ['BRAHMA', 'rsc', 'Delta Safety Assurance (BD)', '2026-09-10', 'conditional', '2027-01-31'],
        ];
        foreach ($rows as [$f, $type, $firm, $on, $result, $until]) {
            $entered = max($on, '2026-10-18');
            SqData::doAs('sabbir', $entered . ' 14:10:00', fn () => ComplianceAudit::create([
                'factory_id' => SqData::user($f), 'audit_type' => $type, 'auditor' => $firm, 'audited_on' => $on, 'result' => $result, 'valid_until' => $until,
                'status' => 'Active', 'entry_id' => SqData::admin('sabbir'),
            ]));
        }

        // The audit tables hold no findings text; the findings and the corrective plans are kept as notes on the factory (Party page).
        $notes = [
            ['SURMA', 'visit', '2026-08-19 15:30:00', 'SMETA social audit: 4 findings, corrective action plan agreed',
                "Findings: overtime records not signed by workers (2 lines); one fire-exit sign missing on the second floor; 3 first-aid boxes expired; wage slips not given in Bangla.\nPlan: all four closed by 30 Nov 2026, evidence photos to be sent to the sourcing desk.", '2026-11-30', 'EMP-007'],
            ['SURMA', 'email', '2026-12-02 11:05:00', 'Corrective action overdue: evidence for 2 of 4 findings not received',
                "30 Nov deadline passed. Fire-exit sign and first-aid boxes done (photos received). Overtime sign-off and Bangla wage slips still open. Factory promised evidence by 18 Dec; no new SURMA orders to be nominated until closed.", '2026-12-18', 'EMP-007'],
            ['BRAHMA', 'meeting', '2026-09-15 16:00:00', 'Evaluation grade C: approved with conditions',
                "Score 64.5. Conditions: second staircase to be completed, sewing floor capacity limited to 16 lines until the RSC findings are closed, quarterly follow-up visit by QC.\nRSC building safety audit (10 Sep): conditional, corrective plan due 31 Jan 2027.", '2027-01-31', 'EMP-008'],
        ];
        foreach ($notes as [$f, $type, $at, $subject, $body, $next, $owner]) {
            SqData::doAs('sabbir', max($at, '2026-10-18 10:00:00'), fn () => Communication::create([
                'related_type' => 'App\\Models\\User', 'related_id' => SqData::user($f), 'type' => $type, 'subject' => $subject, 'body' => $body,
                'happened_at' => $at, 'next_action_on' => $next, 'owner_id' => SqData::emp($owner), 'status' => 'Active', 'entry_id' => SqData::admin('sabbir'),
            ]));
        }
    }

    // ------------------------------------------------------------------ RFQ, quotes, comparative statement

    private function rfqs(): void
    {
        // order key => [[factory, price factor, lead days]..., reason, pending (statement not yet approved)]
        $specs = [
            'O07' => [[['MEGHNA', 1.0, 42], ['KARNA', 1.018, 46], ['BRAHMA', 1.034, 38]],
                'Meghna is the lowest price, grade B, and has run this chino for Iberia for three seasons. Karnaphuli is 1.8% higher and its 46-day lead time misses the 22 Dec ex-factory; Brahmaputra is 3.4% higher and its woven lines are full until January.', false],
            'O09' => [[['JAMUNA', 1.0, 48], ['PADMA', 0.972, 52], ['SURMA', 1.041, 50]],
                'Jamuna has 12gg flat-knit machines in-house and made the Bellavita sweater sample. Padma quoted 2.8% less but would outsource the knitting (no 12gg machines), so the lead time and the quality risk are higher. Surma is 4.1% above.', false],
            'O10' => [[['SURMA', 1.0, 45], ['JAMUNA', 1.019, 50], ['PADMA', 1.036, 44]],
                'Surma is the lowest price, grade A, and already runs fleece hoodies for another buyer, so the brushed-back fabric is on their mill list. Jamuna is 1.9% higher, Padma 3.6% higher.', false],
            'O13' => [[['BRAHMA', 1.0, 40], ['SURMA', 1.012, 42], ['MEGHNA', 1.026, 44]],
                'Brahmaputra is the lowest price and the best fit for the workwear shirt (woven specialist). Grade C means the follow-up visit in January stays on the plan; Surma and Meghna are 1.2% and 2.6% higher.', false],
            'O16' => [[['PADMA', 1.0, 50], ['JAMUNA', 1.031, 55], ['BRAHMA', 0.985, 62]],
                'Padma: grade A, jersey dress is their core product, 50 days fits the 5 Feb ex-factory. Brahmaputra is 1.5% cheaper but its 62-day lead time and grade C do not fit; Jamuna is 3.1% higher.', false],
            'O17' => [[['BRAHMA', 1.0, 45], ['MEGHNA', 1.021, 47], ['PADMA', 1.064, 44]],
                'Brahmaputra is the lowest price for the voile blouse and sampled it well. Choice waits for the order to be confirmed and for a second person to approve.', true],
        ];
        $n = 0;
        // RFQs are numbered in the order they were sent.
        $keys = array_keys($specs);
        usort($keys, fn ($a, $b) => SqData::o($a)['date'] <=> SqData::o($b)['date']);
        foreach ($keys as $key) {
            [$quotes, $reason, $pending] = $specs[$key];
            $o = SqData::o($key);
            $n++;
            $rfqDate = $o['date'];
            $statementDate = $pending ? SqData::addDays($rfqDate, 4) : Demo::day($o['conf'], -1);
            $approveDate = $pending ? null : $o['conf'];
            $rfq = SqData::doAs('sabbir', $rfqDate . ' 10:05:00', fn () => Rfq::create([
                'code' => sprintf('RFQ-2026-%04d', $n), 'style_id' => $o['style_id'], 'order_id' => $o['id'], 'qty' => $o['qty'], 'due_on' => SqData::addDays($rfqDate, 3),
                'status' => 'Active', 'entry_id' => SqData::admin('sabbir'),
            ]));
            $ids = [];
            foreach ($quotes as $i => [$short, $factor, $lead]) {
                $price = round($o['fprice'] * $factor, 4);
                $ids[$short] = Demo::at(SqData::addDays($rfqDate, 1 + $i % 2) . ' 1' . (2 + $i) . ':30:00', fn () => RfqQuote::create([
                    'rfq_id' => $rfq->id, 'factory_id' => SqData::user($short), 'price' => $price, 'currency_id' => $o['cur_id'], 'exchange_rate' => $o['rate'],
                    'base_amount' => round($price * $o['rate'], 2), 'lead_days' => $lead, 'valid_until' => SqData::addDays($statementDate, 21),
                ])->id);
            }
            $winnerShort = $quotes[0][0];
            $statement = SqData::doAs('sabbir', $statementDate . ' 16:10:00', fn () => ComparativeStatement::create([
                'rfq_id' => $rfq->id, 'selected_quote_id' => $ids[$winnerShort], 'reason' => $reason, 'status' => 'Active', 'entry_id' => SqData::admin('sabbir'),
            ]));
            if (! $pending) {
                // What "Approve" does: someone other than the maker signs it off.
                SqData::doAs('farhana', $approveDate . ' 11:40:00', function () use ($statement) {
                    $statement->forceFill(['approved_by' => SqData::admin('farhana'), 'approved_at' => now(), 'edit_id' => SqData::admin('farhana')])->save();
                    Audit::record('updated', $statement, ['approved_at' => null], ['approved_at' => (string) $statement->approved_at, 'approved_by' => SqData::admin('farhana')]);
                });
                $this->winner[$key] = $ids[$winnerShort];
                $this->approvedOn[$key] = $approveDate;
            }
        }
    }

    // ------------------------------------------------------------------ nominations

    private function nominations(): void
    {
        foreach (SqData::$orders as $key => $o) {
            if (! in_array($o['status'], SqData::CONFIRMED, true)) {
                continue;
            }
            foreach ($o['rows'] as $line) {
                $price = (float) $line->factory_price;
                $nom = SqData::doAs('sabbir', $o['conf'] . ' 16:20:00', fn () => Nomination::create([
                    'order_detail_id' => $line->id, 'factory_id' => (int) $line->factory_id, 'qty' => $line->qty, 'factory_price' => $price,
                    'currency_id' => $o['cur_id'], 'exchange_rate' => $o['rate'], 'base_amount' => round((float) $line->qty * $price * $o['rate'], 2),
                    'status' => 'Active', 'entry_id' => SqData::admin('sabbir'),
                ]));
                if ($o['status'] === 'Cancelled') {
                    // The buyer cancelled the order: the nomination is set aside, with the reason.
                    SqData::doAs('sabbir', $o['cancelled'] . ' 12:10:00', function () use ($nom) {
                        $nom->update(['status' => 'Inactive', 'edit_id' => SqData::admin('sabbir')]);
                        Audit::record('updated', $nom, ['status' => 'Active'], ['status' => 'Inactive', 'reason' => 'Buyer cancelled LS-PO-77251: nomination withdrawn']);
                    });
                }
            }
        }
    }

    // ------------------------------------------------------------------ factory POs

    private function pos(): void
    {
        // Open the POs in the order they were placed so the numbers run with the dates.
        $plan = [];
        foreach (SqData::$orders as $key => $o) {
            if (! in_array($o['status'], SqData::CONFIRMED, true)) {
                continue;
            }
            $poDate = isset($this->approvedOn[$key]) ? SqData::addDays($this->approvedOn[$key], 1) : SqData::addDays($o['conf'], 1);
            $plan[] = [$poDate, $key];
        }
        usort($plan, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        foreach ($plan as [$poDate, $key]) {
            $o = SqData::o($key);
            $sab = SqData::admin('sabbir');
            $po = SqData::doAs('sabbir', $poDate . ' 10:40:00', function () use ($o, $key, $poDate, $sab) {
                $po = FactoryPo::create([
                    'code' => SourcingFlowController::nextCode(), 'order_id' => $o['id'], 'factory_id' => $o['factory_id'], 'rfq_quote_id' => $this->winner[$key] ?? null,
                    'po_date' => $poDate, 'currency_id' => $o['cur_id'], 'exchange_rate' => $o['rate'], 'ship_on' => $o['ex'], 'stage' => 'draft',
                    'status' => 'Active', 'entry_id' => $sab,
                ]);
                foreach ($o['rows'] as $line) {
                    $po->lines()->create(['order_detail_id' => $line->id, 'qty' => $line->qty, 'price' => $line->factory_price]);
                }

                return $po->refresh();
            });

            // O16: the PO was made from the approved quote on 1 Dec and went out on 14 Dec, after the factory confirmed its price.
            $issueOn = $key === 'O16' ? '2026-12-14' : $poDate;
            SqData::doAs('sabbir', $issueOn . ' 15:10:00', function () use ($po, $sab) {
                $po->forceFill(['stage' => 'issued', 'issued_by' => $sab, 'issued_at' => now(), 'edit_id' => $sab])->save();
                Audit::record('updated', $po, ['stage' => 'draft'], ['stage' => 'issued', 'reason' => null]);
            });

            // The factory answers on the portal the next day; the PO that went out on 14 Dec has no answer yet.
            $answerOn = SqData::addDays($issueOn, 1);
            if ($answerOn <= Demo::TODAY && $key !== 'O16') {
                Demo::at($answerOn . ' 10:15:00', fn () => $po->forceFill(['factory_answer' => 'accepted', 'factory_answer_at' => now(), 'factory_answer_note' => null])->save());
            }

            if (in_array($o['status'], ['Shipped', 'Closed'], true)) {
                $closeOn = SqData::cap(SqData::addDays($o['ship'], 2));
                SqData::doAs('sabbir', $closeOn . ' 12:00:00', function () use ($po, $sab) {
                    $po->forceFill(['stage' => 'closed', 'edit_id' => $sab])->save();
                    Audit::record('updated', $po, ['stage' => 'issued'], ['stage' => 'closed', 'reason' => null]);
                });
            } elseif ($o['status'] === 'Cancelled') {
                SqData::doAs('sabbir', $o['cancelled'] . ' 12:05:00', function () use ($po, $sab) {
                    $reason = 'Buyer cancelled the programme (LS-PO-77251) on 30 Nov. Fabric not yet cut; the factory has been told in writing.';
                    $po->forceFill(['stage' => 'cancelled', 'edit_id' => $sab])->save();
                    Audit::record('updated', $po, ['stage' => 'issued'], ['stage' => 'cancelled', 'reason' => $reason]);
                });
            }
        }
    }

    // ------------------------------------------------------------------ production reports

    /** @var array<string, array{cut: array, sew: array, fin: array, pack: array}> */
    private array $windows = [];

    private function production(): void
    {
        $this->shippedWindows();
        foreach (['O01', 'O02', 'O03', 'O04', 'O05', 'O06'] as $key) {
            $this->weekly($key, $this->windows[$key]);
        }

        // Orders in production: what the factory reported up to today, by report date: [date, cut %, sew %, finish %, pack %, who, extra remark].
        $running = [
            'O07' => [
                ['2026-12-03', 33, 0, 0, 0, 'portal', 'First cutting day on time (T&A cutting start 3 Dec).'],
                ['2026-12-10', 83, 30, 7, 0, 'portal', 'Sewing started on 5 lines only; fabric lot 2 reached the factory on 26 Nov, 3 days late.'],
                ['2026-12-14', 100, 55, 25, 8, 'sabbir', 'BEHIND PLAN: sewing 55% against 75% planned. Fabric lot 2 arrived 3 days late (T&A in-house 26 Nov) and 2 sewing lines stopped for 2 days to rework the waist measurement found at the inline inspection of 5 Dec. Factory has agreed overtime; ex-factory 22 Dec is at risk.'],
            ],
            'O08' => [
                ['2026-12-10', 29, 4, 0, 0, 'portal', 'Cutting started 6 Dec (on time). Denim lot passed shrinkage test.'],
                ['2026-12-14', 64, 23, 5, 0, 'portal', 'Inline inspection on 11 Dec found shade variation in indigo; panels re-sorted by shade. CAPA open.'],
            ],
            'O09' => [
                ['2026-12-10', 12, 0, 0, 0, 'portal', 'Knitting of body and sleeve panels started 9 Dec.'],
                ['2026-12-14', 35, 6, 0, 0, 'portal', 'Linking started; yarn lot 2 due on 17 Dec.'],
            ],
            'O10' => [
                ['2026-12-15', 11, 0, 0, 0, 'sabbir', 'Cutting started 14 Dec, one day late (fleece lot cleared at the mill on 13 Dec). Phone report, no portal entry.'],
            ],
            'O11' => [
                ['2026-12-03', 30, 5, 0, 0, 'portal', 'Cutting started 2 Dec; first drop of 15,000 pcs goes on 20 Dec.'],
                ['2026-12-10', 80, 37, 10, 0, 'portal', '24 sewing lines running, absenteeism 4%.'],
                ['2026-12-14', 100, 75, 47, 22, 'portal', 'All colours cut. Packing of the first drop started; final inspection fixed for 17 Dec.'],
            ],
        ];
        foreach ($running as $key => $reports) {
            $this->reports($key, $reports);
        }
    }

    /** Stage windows of finished orders from their T&A inspection dates: the factory cut first, finished packing just before the final inspection. */
    private function shippedWindows(): void
    {
        foreach (['O01', 'O02', 'O03', 'O04', 'O05', 'O06'] as $key) {
            $o = SqData::o($key);
            $inline = SqData::taDate($o['id'], 'Inline inspection');
            $final = SqData::taDate($o['id'], 'Final inspection');
            $start = SqData::addDays($inline, -9);
            if ($key === 'O05') {
                $start = '2026-11-03'; // the denim and trims reach the factory on 2 and 4 Nov (see InventorySeeder)
            }
            $this->windows[$key] = [
                'cut' => [$start, SqData::addDays($inline, 6)],
                'sew' => [SqData::addDays($start, 4), SqData::addDays($final, -5)],
                'fin' => [SqData::addDays($inline, 3), SqData::addDays($final, -2)],
                'pack' => [SqData::addDays($final, -8), SqData::addDays($final, 1)],
            ];
        }
    }

    /** Weekly (Thursday) reports for a finished order, plus a closing report on the day packing ended. */
    private function weekly(string $key, array $w): void
    {
        $o = SqData::o($key);
        $start = $w['cut'][0];
        $end = max(array_map(fn ($x) => $x[1], $w));
        $dates = SqData::thursdays($start, $end);
        $dates[] = $end;
        $dates = array_values(array_unique(array_filter($dates, fn ($d) => $d >= SqData::addDays($start, 2))));
        sort($dates);
        $reports = [];
        $prev = array_fill_keys(['cut', 'sew', 'fin', 'pack'], 0);
        foreach ($dates as $i => $d) {
            $cum = [];
            foreach ($w as $stage => [$a, $b]) {
                $cum[$stage] = $d <= $a ? 0 : ($d >= $b ? 100 : (int) round(100 * Carbon::parse($a)->diffInDays($d) / max(1, Carbon::parse($a)->diffInDays($b))));
            }
            // A stage cannot be further on than the one before it (the factory finishes what it sewed).
            $cum['sew'] = min($cum['sew'], $cum['cut']);
            $cum['fin'] = min($cum['fin'], $cum['sew']);
            $cum['pack'] = min($cum['pack'], $cum['fin']);
            $extra = $i === count($dates) - 1 ? 'All stages complete; goods packed and ready for the final inspection / ex-factory.' : ($i === 0 ? 'Cutting started.' : '');
            $reports[] = [$d, $cum['cut'], $cum['sew'], $cum['fin'], $cum['pack'], $i % 4 === 3 ? 'sabbir' : 'portal', $extra];
        }
        $this->reports($key, $reports);
    }

    /** Writes the reports of one order: each row is the pieces done since the last report, in whole hundreds, the last report closing at the exact percentage. */
    private function reports(string $key, array $reports): void
    {
        $o = SqData::o($key);
        $total = (int) $o['qty'];
        $done = ['cut' => 0, 'sew' => 0, 'fin' => 0, 'pack' => 0];
        $label = ['cut' => 'Cutting', 'sew' => 'Sewing', 'fin' => 'Finishing', 'pack' => 'Packing'];
        $stageKey = ['cut' => 'cutting', 'sew' => 'sewing', 'fin' => 'finishing', 'pack' => 'packing'];
        $defectRate = ['cut' => 0.004, 'sew' => 0.018, 'fin' => 0.009, 'pack' => 0.003];
        foreach ($reports as [$date, $cut, $sew, $fin, $pack, $who, $extra]) {
            if ($date > Demo::TODAY) {
                continue;
            }
            $pct = ['cut' => $cut, 'sew' => $sew, 'fin' => $fin, 'pack' => $pack];
            $summary = "{$label['cut']} {$cut}%, {$label['sew']} {$sew}%, {$label['fin']} {$fin}%, {$label['pack']} {$pack}% of " . number_format($total) . ' pcs.';
            $remarks = trim($summary . ' ' . $extra);
            $first = true;
            foreach ($pct as $stage => $p) {
                $target = $p >= 100 ? $total : (int) (round($total * $p / 100 / 100) * 100);
                $qty = $target - $done[$stage];
                if ($qty < 1) {
                    continue;
                }
                $done[$stage] = $target;
                $defects = (int) round($qty * $defectRate[$stage] * (0.7 + (crc32($key . $date . $stage) % 60) / 100));
                $row = [
                    'order_id' => $o['id'], 'factory_id' => $o['factory_id'], 'report_on' => $date, 'stage' => $stageKey[$stage], 'color_id' => null, 'qty' => $qty,
                    'defect_qty' => min($defects, $qty), 'remarks' => $first ? $remarks : null, 'status' => 'Active',
                ];
                $first = false;
                $row +=$who === 'portal' ? ['party_id' => $o['factory_id']] : ['entry_id' => SqData::admin('sabbir')];
                $at = $date . ' ' . ($who === 'portal' ? '17:40:00' : '11:15:00');
                $who === 'portal' ? Demo::at($at, fn () => ProductionUpdate::create($row)) : SqData::doAs('sabbir', $at, fn () => ProductionUpdate::create($row));
            }
        }
    }
}
