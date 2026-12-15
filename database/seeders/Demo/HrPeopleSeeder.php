<?php

namespace Database\Seeders\Demo;

use App\Models\HR\Applicant;
use App\Models\HR\JobPost;
use App\Models\HR\PerformanceReview;
use App\Models\HR\TravelRequest;
use Illuminate\Support\Facades\DB;

/**
 * People side of the HR stage: the third-quarter performance reviews (every employee, entered by the reviewer's
 * desk and finalised by someone else), two open job posts with six applicants, and three business trips.
 * Nobody is hired in the window, so the head count stays at 15.
 */
class HrPeopleSeeder
{
    use HrKit;

    /**
     * [employee, reviewer, entered by, finalised by, reviewed on, finalised on, score, comment, strengths, improvements, goals]
     */
    private const REVIEWS = [
        ['EMP-001', 'EMP-002', 'farhana', 'admin', '2026-10-19', '2026-10-27', 88, 'A steady quarter. The new buyers are on board and the export-only model is working.', 'Clear priorities; buyer relationships; quick decisions on credit and pricing.', 'Delegate more of the day-to-day follow-up to the managers.', 'Close the year with 20 confirmed orders and review the Bangladesh Bank reporting pack monthly.'],
        ['EMP-002', 'EMP-001', 'karim', 'admin', '2026-10-19', '2026-10-27', 91, 'Led the merchandising team through the busiest quarter; shipments went out on time.', 'Calm with buyers; strong costing sense; develops her team well.', 'Write the weekly order status note so the other departments see it earlier.', 'Raise on-time shipment to 95 percent and bring two new buyer programmes in the first half of 2027.'],
        ['EMP-003', 'EMP-002', 'farhana', 'karim', '2026-10-21', '2026-10-28', 84, 'Handles four live orders alone and keeps buyers informed without being chased.', 'Owns problems end to end; accurate TNA follow-up; good with factories.', 'Costing sheets sometimes go to the buyer before a second check.', 'Take one new buyer account and train the assistant merchandiser on costing.'],
        ['EMP-004', 'EMP-002', 'farhana', 'karim', '2026-10-21', '2026-10-28', 79, 'Reliable on samples and approvals; two late trims reminders this quarter.', 'Neat records; polite and quick with buyer emails.', 'Plan trims and accessories earlier in the order cycle.', 'Run her own order from sample to shipment with no escalation by March.'],
        ['EMP-005', 'EMP-002', 'farhana', 'karim', '2026-10-22', '2026-10-29', 72, 'Meets targets but needs reminders on deadlines.', 'Good eye for fabric and wash quality.', 'Keep the TNA calendar updated every Sunday; reply to buyer queries the same day.', 'No overdue TNA milestone for two months in a row.'],
        ['EMP-006', 'EMP-002', 'farhana', 'karim', '2026-10-22', '2026-10-29', 52, 'Below what is expected at this level. Missed PP sample deadline on one order and was late several times.', 'Willing to learn; good with Excel.', 'Punctuality, follow-up discipline, checking buyer comments before sending samples.', 'Development plan for six months: weekly one-to-one with the General Manager, shadow a senior merchandiser on one order, no late arrival.'],
        ['EMP-007', 'EMP-001', 'karim', 'admin', '2026-10-23', '2026-10-30', 86, 'Secured better fabric prices on three orders; supplier panel is stronger than in July.', 'Negotiation; supplier knowledge; honest cost reporting.', 'Document supplier approvals so the merchandisers can find them.', 'Bring two new certified fabric mills into the panel by June 2027.'],
        ['EMP-008', 'EMP-001', 'karim', 'admin', '2026-10-23', '2026-10-30', 93, 'The best quarter for quality: no buyer claim and every inline inspection on schedule.', 'Thorough, firm with factories, trains inspectors well.', 'Share the inspection summary with merchandisers within one day.', 'Start a monthly defect-trend report by factory.'],
        ['EMP-009', 'EMP-008', 'jahangir', 'karim', '2026-10-26', '2026-10-30', 77, 'Spends most days at factories; reports are accurate but sometimes a day late.', 'Sharp eye on measurements; good with factory QC staff.', 'Submit the inspection report on the day of the visit.', 'Complete the AQL training and run final inspections without a senior present.'],
        ['EMP-010', 'EMP-001', 'karim', 'admin', '2026-10-26', '2026-10-30', 89, 'Shipments and documents went through clean; no discrepancy in the last LC presentation.', 'Careful with documents; good rapport with bank officers and freight agents.', 'Train the shipping executive to prepare the draft set alone.', 'Keep document-discrepancy at zero through the first half of 2027.'],
        ['EMP-011', 'EMP-010', 'shamima', 'karim', '2026-10-27', '2026-10-31', 69, 'Learning fast, but two booking confirmations were sent late.', 'Willing to go to the port and ICD himself.', 'Check cut-off dates the day the booking is made.', 'Handle a full shipment from booking to bill of lading with only a final check.'],
        ['EMP-012', 'EMP-001', 'karim', 'admin', '2026-10-27', '2026-10-31', 82, 'Books are up to date; month-end close done in six working days.', 'Accurate; good control over payments; clear with the auditors.', 'Move the bank reconciliation earlier in the month.', 'Close the month in four working days and keep the cash forecast weekly.'],
        ['EMP-013', 'EMP-012', 'rubel', 'karim', '2026-10-28', '2026-10-31', 74, 'Dependable on vouchers and filing; slower on reconciliations.', 'Neat vouchers; good with the payroll sheet.', 'Reconcile the bank statement every week, not every month.', 'Prepare the payroll and PF sheets without review comments.'],
        ['EMP-014', 'EMP-001', 'karim', 'admin', '2026-10-28', '2026-10-31', 81, 'Keeps the people records, attendance and asset register in good shape.', 'Organised; patient with staff queries; quick on joining formalities.', 'Send the leave balance note to managers before month-end.', 'Complete the staff handbook and run the first fire drill.'],
        ['EMP-015', 'EMP-014', 'admin', 'karim', '2026-10-29', '2026-10-31', 48, 'Below expectation: errors on courier records and slow on bank runs.', 'Polite; always available for urgent runs.', 'Write every courier and bank run in the register at once; ask when unsure.', 'Development plan for six months: daily register check by the HR executive and a short training on courier and bank paperwork.'],
    ];

    private const POSTS = [
        'JP-1' => ['2026-11-01', 'Merchandiser', 234, 4, 'full_time', 'Head Office, Dhaka', 1, '2026-11-02', '2026-12-20', 55000, 70000,
            'We need a merchandiser with at least three years in knit or woven buying-house merchandising: costing, sampling, TNA follow-up and buyer communication in English.'],
        'JP-2' => ['2026-11-09', 'QC Inspector', 236, 8, 'full_time', 'Head Office, Dhaka (factory visits)', 2, '2026-11-10', '2026-12-31', 38000, 50000,
            'Two inspectors for inline and final inspections at our factories in and around Dhaka and Chattogram. AQL knowledge and a diploma or degree in textiles are needed.'],
    ];

    /**
     * [post, applied on, name, email, mobile, source, company, years, expected, stage, interview at, score, offered, joining, rejection reason, remarks, moved to that stage on]
     */
    private const APPLICANTS = [
        ['JP-1', '2026-11-06', 'Tahmid Hasan', 'tahmid.hasan@mailbox.test', '01711483920', 'job_portal', 'Zaman Garments Buying Ltd', 4.5, 65000, 'offered', '2026-12-08 11:00:00', 82, 62000, '2027-01-10', null, 'Strong costing; notice period ends 31 December. Offer sent by email on 10 December.', '2026-12-10'],
        ['JP-1', '2026-11-12', 'Sadia Afrin', 'sadia.afrin@mailbox.test', '01819556217', 'referral', 'Rainbow Sourcing Services', 3.0, 60000, 'interview', '2026-12-17 11:00:00', null, null, null, null, 'Referred by Imran Hossain. Interview with the General Manager.', '2026-12-12'],
        ['JP-1', '2026-11-09', 'Rezaul Karim', 'rezaul.karim@mailbox.test', '01915302774', 'website', 'Delta Apparels', 2.0, 58000, 'rejected', '2026-12-03 10:30:00', 48, null, null, 'Interview score below the bar; weak on costing and TNA.', null, '2026-12-04'],
        ['JP-1', '2026-11-18', 'Mahfuza Akter', 'mahfuza.akter@mailbox.test', '01674821590', 'job_portal', 'Eastern Knitwear Ltd', 3.5, 62000, 'shortlisted', null, null, null, null, null, 'Good CV; call to fix an interview date.', '2026-12-02'],
        ['JP-2', '2026-12-02', 'Nazmul Hossain', 'nazmul.hossain@mailbox.test', '01788649031', 'walk_in', null, 1.5, 40000, 'applied', null, null, null, null, null, 'Walked in with CV; diploma in textiles.', null],
        ['JP-2', '2026-11-20', 'Arifur Rahman', 'arifur.rahman@mailbox.test', '01832075516', 'agency', 'Standard Quality Services', 5.0, 48000, 'interview', '2026-12-14 15:00:00', 71, null, null, null, 'Interviewed on 14 December by the QC Manager; second round pending.', '2026-12-14'],
    ];

    /**
     * [key, employee, entered on, from, to, purpose, destination, mode, vehicle reg no, estimated cost, advance, remarks, decision, decided by, decided on, actual cost, settled on]
     * Only one trip is left waiting or approved ahead of today on purpose: the HR desk page of the app stops short on a second one (Hr::desk, see the stage report).
     */
    private const TRIPS = [
        ['TR-1', 'EMP-003', '2026-11-01', '2026-11-08', '2026-11-10', 'Factory visit: fabric wash approval and inline inspection for the denim order', 'Chattogram', 'office_vehicle', 'DHAKA METRO-CHA 11-2096', 21500, 15000, 'Goes with the QC inspector in the microbus.', 'approved', 'farhana', '2026-11-05', 19850, '2026-11-12'],
        ['TR-2', 'EMP-002', '2026-12-04', '2027-01-19', '2027-01-24', 'Buyer meeting: Spring 2028 range review and price negotiation with Nordlys Retail', 'Gothenburg, Sweden', 'air', null, 420000, 250000, 'Visa appointment on 22 December. Waiting for the MD to approve the budget.', null, null, null, null, null],
        ['TR-3', 'EMP-007', '2026-12-07', '2027-01-26', '2027-01-30', 'Trade fair: Munich Fabric Start, to meet European mills and see the new season fabrics', 'Munich, Germany', 'air', null, 380000, 200000, 'Schengen visa already in hand from the last trip.', 'rejected', 'karim', '2026-12-09', null, null],
    ];

    public function __construct(private HrTimeline $tl)
    {
    }

    public function plan(): void
    {
        $this->reviews();
        $this->recruitment();
        $this->trips();
    }

    private function reviews(): void
    {
        foreach (self::REVIEWS as [$eid, $rid, $by, $final, $on, $finalOn, $score, $comment, $strengths, $improve, $goals]) {
            $this->tl->add($on . ' 16:00:00', $by, function () use ($eid, $rid, $by, $on, $score, $comment, $strengths, $improve, $goals) {
                PerformanceReview::create([
                    'employee_id' => $this->emp($eid), 'period' => '2026-Q3', 'reviewer_id' => $this->emp($rid), 'reviewed_on' => $on,
                    'score' => $score, 'comment' => $comment, 'strengths' => $strengths, 'improvements' => $improve, 'goals' => $goals,
                    'status' => 'Active', 'entry_id' => $this->adminId($by),
                ]);
            });
            $this->tl->add($finalOn . ' 11:30:00', $final, function () use ($eid) {
                $r = PerformanceReview::where('employee_id', $this->emp($eid))->where('period', '2026-Q3')->firstOrFail();
                $r->forceFill(['stage' => 'final', 'finalised_at' => now(), 'edit_id' => auth('admin')->id()])->save();
            });
        }
    }

    private function recruitment(): void
    {
        foreach (self::POSTS as $key => [$on, $title, $dept, $desig, $type, $where, $vacancies, $opens, $closes, $from, $to, $text]) {
            $this->tl->add($on . ' 10:30:00', 'admin', function () use ($title, $dept, $desig, $type, $where, $vacancies, $opens, $closes, $from, $to, $text) {
                JobPost::create([
                    'title' => $title, 'department_id' => $dept, 'designation_id' => $desig, 'employment_type' => $type, 'location' => $where,
                    'vacancies' => $vacancies, 'opens_on' => $opens, 'closes_on' => $closes, 'salary_from' => $from, 'salary_to' => $to,
                    'description' => $text, 'stage' => 'open', 'status' => 'Active', 'entry_id' => auth('admin')->id(),
                ]);
            });
        }

        foreach (self::APPLICANTS as [$post, $applied, $name, $email, $phone, $source, $company, $years, $expected, $stage, $interviewAt, $score, $offered, $joining, $reason, $remarks, $movedOn]) {
            $find = fn () => Applicant::where('email', $email)->firstOrFail();
            $this->tl->add($applied . ' 14:00:00', 'admin', function () use ($post, $applied, $name, $email, $phone, $source, $company, $years, $expected, $remarks) {
                Applicant::create([
                    'job_post_id' => $this->postId($post), 'applied_on' => $applied, 'name' => $name, 'email' => $email, 'phone' => $phone,
                    'source' => $source, 'current_company' => $company, 'experience_years' => $years, 'expected_salary' => $expected,
                    'stage' => 'applied', 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => auth('admin')->id(),
                ]);
            });
            if ($stage !== 'applied') {
                $this->tl->add(($movedOn ?: $applied) . ' 15:30:00', 'admin', function () use ($find, $stage, $interviewAt, $score, $offered, $joining, $reason) {
                    $find()->update(array_filter([
                        'stage' => $stage, 'interview_at' => $interviewAt, 'interview_score' => $score, 'offered_salary' => $offered,
                        'joining_on' => $joining, 'rejection_reason' => $reason, 'edit_id' => auth('admin')->id(),
                    ], fn ($v) => $v !== null));
                });
            }
        }
    }

    private function postId(string $key): int
    {
        // JP-1 and JP-2 are the first and second post of the stage; the system numbers them JP-<year>-0001 and -0002.
        return (int) DB::table('job_posts')->where('code', 'JP-2026-000' . substr($key, 3))->value('id');
    }

    private function trips(): void
    {
        foreach (self::TRIPS as [$key, $eid, $entered, $from, $to, $purpose, $destination, $mode, $reg, $estimate, $advance, $remarks, $decision, $decider, $decidedOn, $actual, $settledOn]) {
            $this->tl->add($entered . ' 12:00:00', 'admin', function () use ($eid, $from, $to, $purpose, $destination, $mode, $reg, $estimate, $advance, $remarks) {
                TravelRequest::create([
                    'employee_id' => $this->emp($eid), 'purpose' => $purpose, 'destination' => $destination, 'from_on' => $from, 'to_on' => $to,
                    'travel_mode' => $mode, 'vehicle_id' => $reg ? (int) DB::table('vehicles')->where('reg_no', $reg)->value('id') : null,
                    'estimated_cost' => $estimate, 'advance' => $advance, 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => auth('admin')->id(),
                ]);
            });
            if ($decision === 'approved') {
                $this->tl->add($decidedOn . ' 11:00:00', $decider, function () use ($eid, $from) {
                    $this->trip($eid, $from)->forceFill(['stage' => 'approved', 'approved_by' => auth('admin')->id(), 'approved_at' => now(), 'edit_id' => auth('admin')->id()])->save();
                });
            } elseif ($decision === 'rejected') {
                $this->tl->add($decidedOn . ' 11:00:00', $decider, function () use ($eid, $from) {
                    $this->trip($eid, $from)->forceFill(['stage' => 'rejected', 'reject_reason' => 'The fair is not in this year\'s budget. Apply again in January with the list of mills to meet.', 'edit_id' => auth('admin')->id()])->save();
                });
            }
            if ($actual) {
                $this->tl->add($settledOn . ' 16:30:00', 'admin', function () use ($eid, $from, $actual, $settledOn) {
                    $this->trip($eid, $from)->forceFill(['stage' => 'settled', 'actual_cost' => $actual, 'settled_on' => $settledOn, 'edit_id' => auth('admin')->id()])->save();
                });
            }
        }
    }

    private function trip(string $eid, string $from): TravelRequest
    {
        return TravelRequest::where('employee_id', $this->emp($eid))->whereDate('from_on', $from)->firstOrFail();
    }
}
