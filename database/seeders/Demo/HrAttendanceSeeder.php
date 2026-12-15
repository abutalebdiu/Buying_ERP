<?php

namespace Database\Seeders\Demo;

use App\Http\Controllers\Admin\HR\EmployeeRequestController;
use App\Models\HR\AttendanceApplication;
use App\Models\HR\AttendanceRequest;
use App\Models\HR\Holiday;
use App\Support\Hr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Holidays, a weekly off list, attendance for every working day 15 Oct - 15 Dec, leave applications and
 * correction requests (forgot to punch, on duty at a factory, work from home) with their decisions.
 *
 * Bangladesh week: Sunday to Thursday are working days, Friday and Saturday are the weekly off.
 */
class HrAttendanceSeeder
{
    use HrKit;

    private const OFFICE_OPENS = '09:00';

    /** [date, name, type, remarks] */
    private const HOLIDAYS = [
        ['2026-10-20', 'Durga Puja (Vijaya Dashami)', 'festival', 'Government holiday'],
        ['2026-11-19', 'Company annual picnic', 'company', 'Office closed; staff picnic at Gazipur'],
        ['2026-12-16', 'Victory Day', 'public', 'National holiday'],
        ['2026-12-25', 'Christmas Day', 'public', 'Government holiday'],
        ['2026-12-31', 'Year-end closing day', 'company', 'Bank closing day; office closed'],
        ['2027-01-01', 'English New Year', 'public', 'Office closed'],
        ['2027-02-21', 'International Mother Language Day', 'public', 'Shaheed Dibash'],
        ['2027-03-09', 'Eid-ul-Fitr (expected)', 'festival', 'Date follows the moon; adjust when announced'],
        ['2027-03-10', 'Eid-ul-Fitr (expected)', 'festival', 'Date follows the moon; adjust when announced'],
        ['2027-03-11', 'Eid-ul-Fitr (expected)', 'festival', 'Date follows the moon; adjust when announced'],
    ];

    /**
     * Leave applications: [emp, leave type (1 short, 2 medical, 3 earn, 4 casual), from, to, reason, outcome, decided by, applied on, decided on, note]
     */
    private const LEAVES = [
        ['EMP-004', 4, '2026-10-25', '2026-10-26', 'Sister\'s wedding in Cumilla', 'Approved', 'farhana', '2026-10-21', '2026-10-22', null],
        ['EMP-006', 2, '2026-11-01', '2026-11-03', 'Dengue fever; doctor advised three days of rest', 'Approved', 'farhana', '2026-11-01', '2026-11-01', 'Get well soon. Send the medical paper to HR.'],
        ['EMP-013', 3, '2026-11-08', '2026-11-12', 'Family trip to Cox\'s Bazar', 'Approved', 'rubel', '2026-10-27', '2026-10-28', null],
        ['EMP-014', 1, '2026-11-17', '2026-11-17', 'Bank work for the office lease, leaving at 2 pm', 'Approved', 'karim', '2026-11-16', '2026-11-16', null],
        ['EMP-009', 4, '2026-11-22', '2026-11-22', 'Visiting family in Mymensingh', 'Approved', 'jahangir', '2026-11-18', '2026-11-18', null],
        ['EMP-006', 4, '2026-11-24', '2026-11-25', 'Personal work at the district office', 'Rejected', 'farhana', '2026-11-20', '2026-11-21', 'Inline inspection of O11 is on those days. Please apply again after 3 Dec.'],
        ['EMP-002', 4, '2026-11-29', '2026-11-30', 'Attending a family event', 'Approved', 'karim', '2026-11-24', '2026-11-25', null],
        ['EMP-003', 2, '2026-12-06', '2026-12-07', 'Viral fever; medical certificate attached', 'Approved', 'farhana', '2026-12-06', '2026-12-06', null],
        ['EMP-015', 4, '2026-12-13', '2026-12-13', 'Son\'s school admission test', 'Approved', 'karim', '2026-12-10', '2026-12-11', null],
        ['EMP-005', 3, '2026-12-27', '2026-12-31', 'Year-end holiday with family', 'Pending', 'farhana', '2026-12-14', null, null],
        ['EMP-011', 4, '2026-12-20', '2026-12-21', 'Cousin\'s wedding in Sylhet', 'Pending', 'shamima', '2026-12-15', null, null],
    ];

    /**
     * Corrections an employee asks for: [emp, date, in, out, reason, outcome, decided by, sent on, decided on, status, note]
     */
    private const REQUESTS = [
        ['EMP-004', '2026-10-18', '09:05', '18:10', 'Forgot to punch out; was on a buyer call until late', 'Approved', 'farhana', '2026-10-19', '2026-10-19', 'Present', null],
        ['EMP-005', '2026-10-26', '09:40', '17:00', 'On duty at Brahmaputra Fashions, Kaliakoir: line check for the woven shirt samples', 'Approved', 'farhana', '2026-10-27', '2026-10-27', 'Present', null],
        ['EMP-009', '2026-10-27', '08:30', '17:30', 'On duty at Padma Knit, Mouchak: inline inspection', 'Approved', 'jahangir', '2026-10-28', '2026-10-28', 'Present', null],
        ['EMP-011', '2026-11-02', '10:15', '17:45', 'Forgot to punch in; went straight to the C&F office for documents', 'Approved', 'shamima', '2026-11-03', '2026-11-03', 'Late', 'Documents run confirmed.'],
        ['EMP-003', '2026-11-05', '09:30', '17:30', 'Work from home: fabric approval calls with the buyer, internet repair at office', 'Approved', 'farhana', '2026-11-05', '2026-11-05', 'Present', null],
        ['EMP-013', '2026-11-04', '09:02', '17:50', 'Forgot to punch out; closing the month-end vouchers', 'Approved', 'rubel', '2026-11-05', '2026-11-05', 'Present', null],
        ['EMP-009', '2026-11-17', '08:20', '17:40', 'On duty at Meghna Woven, Fatullah: final inspection', 'Approved', 'jahangir', '2026-11-18', '2026-11-18', 'Present', null],
        ['EMP-006', '2026-11-18', '09:05', '17:35', 'Forgot to punch in; the fingerprint machine was not working', 'Rejected', 'farhana', '2026-11-18', '2026-11-19', 'Present', 'The machine log shows no entry and you were not reachable. Marked absent.'],
        ['EMP-008', '2026-11-23', '09:00', '18:00', 'On duty at Karnaphuli Denim Mills, Chattogram: inline inspection of denim lots', 'Approved', 'karim', '2026-11-24', '2026-11-24', 'Present', null],
        ['EMP-004', '2026-11-25', '09:15', '17:30', 'Work from home: sample comments mail to the buyer (rain and waterlogging)', 'Approved', 'farhana', '2026-11-25', '2026-11-26', 'Present', null],
        ['EMP-010', '2026-12-02', '09:10', '18:05', 'Forgot to punch out', 'Approved', 'karim', '2026-12-03', '2026-12-03', 'Present', null],
        ['EMP-005', '2026-12-03', '09:20', '17:30', 'On duty at Surma Apparels, Ashulia: pre-production meeting', 'Approved', 'farhana', '2026-12-03', '2026-12-04', 'Present', null],
        ['EMP-014', '2026-12-07', '09:50', '17:30', 'Forgot to punch in; waited for the landlord at the lease signing', 'Approved', 'karim', '2026-12-08', '2026-12-08', 'Late', null],
        ['EMP-011', '2026-12-08', '08:40', '17:30', 'On duty at Chattogram port: container stuffing check', 'Approved', 'shamima', '2026-12-09', '2026-12-09', 'Present', null],
        ['EMP-007', '2026-12-09', '09:30', '17:30', 'Work from home: supplier negotiation calls, doctor appointment in the morning', 'Approved', 'karim', '2026-12-10', '2026-12-10', 'Present', null],
        ['EMP-006', '2026-12-14', '09:10', '17:45', 'Forgot to punch out', 'Pending', 'farhana', '2026-12-15', null, 'Present', null],
        ['EMP-009', '2026-12-14', '08:30', '17:30', 'On duty at Surma Apparels, Ashulia: inline inspection', 'Pending', 'jahangir', '2026-12-15', null, 'Present', null],
    ];

    /** Days a person was out at a factory or the port, marked by HR from the visit report: [emp, date, place] */
    private const ON_DUTY = [
        ['EMP-009', '2026-10-15', 'Padma Knit, Mouchak: fabric inspection'], ['EMP-009', '2026-10-21', 'Brahmaputra Fashions, Kaliakoir: inline inspection'],
        ['EMP-009', '2026-11-03', 'Padma Knit, Mouchak: final inspection'], ['EMP-009', '2026-11-08', 'Karnaphuli Denim Mills, Chattogram: wash approval'],
        ['EMP-009', '2026-11-09', 'Karnaphuli Denim Mills, Chattogram: inline inspection'], ['EMP-009', '2026-11-10', 'Karnaphuli Denim Mills, Chattogram'],
        ['EMP-009', '2026-11-24', 'Jamuna Sweater, Savar: inline inspection'], ['EMP-009', '2026-12-01', 'Surma Apparels, Ashulia: inline inspection'],
        ['EMP-009', '2026-12-08', 'Padma Knit, Mouchak: pre-final inspection'], ['EMP-009', '2026-12-10', 'Meghna Woven, Fatullah: pre-final inspection'],
        ['EMP-008', '2026-10-28', 'Karnaphuli Denim Mills, Chattogram'], ['EMP-008', '2026-11-12', 'Chattogram port: stuffing check'],
        ['EMP-008', '2026-12-02', 'Karnaphuli Denim Mills, Chattogram'],
        ['EMP-003', '2026-11-08', 'Karnaphuli Denim Mills, Chattogram: fabric wash and inline check (trip TR-2026-0001)'],
        ['EMP-003', '2026-11-09', 'Karnaphuli Denim Mills, Chattogram: inline inspection (trip TR-2026-0001)'],
        ['EMP-003', '2026-11-10', 'Chattogram port and back to Dhaka (trip TR-2026-0001)'],
        ['EMP-003', '2026-10-29', 'Meghna Woven, Fatullah: fit session'], ['EMP-004', '2026-11-10', 'Brahmaputra Fashions, Kaliakoir: PP sample meeting'],
        ['EMP-004', '2026-12-01', 'Padma Knit, Mouchak: size set review'], ['EMP-005', '2026-11-12', 'Padma Knit, Mouchak: fabric lab dip meeting'],
        ['EMP-006', '2026-11-04', 'Padma Knit, Mouchak: bulk fabric check'], ['EMP-006', '2026-12-09', 'Surma Apparels, Ashulia: sample follow-up'],
        ['EMP-007', '2026-10-27', 'Sundarban Fabrics, Narayanganj: material negotiation'], ['EMP-007', '2026-11-11', 'Rupsha Trims, Gazipur: trims inspection'],
        ['EMP-007', '2026-12-13', 'Brahmaputra Fashions, Kaliakoir'],
        ['EMP-011', '2026-10-27', 'Kamalapur ICD: sample shipment documents'], ['EMP-011', '2026-11-04', 'Chattogram port: stuffing of O01'],
        ['EMP-011', '2026-11-16', 'Chattogram port: sailing of O01'], ['EMP-011', '2026-11-22', 'Chattogram port: O03 stuffing'],
        ['EMP-011', '2026-12-03', 'Chattogram port: O05 stuffing'],
    ];

    /** Days a person was absent without leave: [emp, date] */
    private const ABSENT = [['EMP-006', '2026-11-15'], ['EMP-015', '2026-12-09']];

    /**
     * How each person turns up: [in from, in to (minutes of the day), usual out from, out to, chance of a late arrival, chance of leaving late]
     * Late means after 09:30.
     */
    private const PROFILE = [
        'EMP-001' => [560, 610, 1065, 1140, 0.0, 0.3], 'EMP-002' => [530, 565, 1050, 1170, 0.0, 0.3],
        'EMP-003' => [535, 565, 1060, 1110, 0.03, 0.4], 'EMP-004' => [535, 565, 1060, 1110, 0.03, 0.4],
        'EMP-005' => [535, 565, 1060, 1110, 0.04, 0.35], 'EMP-006' => [545, 565, 1055, 1110, 0.26, 0.2],
        'EMP-007' => [525, 560, 1050, 1105, 0.02, 0.15], 'EMP-008' => [520, 560, 1050, 1110, 0.0, 0.1],
        'EMP-009' => [510, 550, 1040, 1100, 0.04, 0.15], 'EMP-010' => [530, 565, 1050, 1110, 0.0, 0.1],
        'EMP-011' => [530, 565, 1050, 1110, 0.04, 0.2], 'EMP-012' => [525, 560, 1055, 1125, 0.0, 0.25],
        'EMP-013' => [530, 565, 1055, 1115, 0.03, 0.2], 'EMP-014' => [530, 565, 1050, 1105, 0.03, 0.05],
        'EMP-015' => [500, 535, 1040, 1085, 0.07, 0.15],
    ];

    public function __construct(private HrTimeline $tl)
    {
    }

    public function plan(): void
    {
        $this->tl->add('2026-10-15 06:30:00', 'admin', fn () => $this->holidays());
        $this->tl->add('2026-10-15 07:00:00', 'admin', fn () => $this->grid());
        foreach (self::LEAVES as $leave) {
            $this->planLeave($leave);
        }
        foreach (self::REQUESTS as $request) {
            $this->planRequest($request);
        }
    }

    // ------------------------------------------------------------------------------------------------ holidays

    private function holidays(): void
    {
        foreach (self::HOLIDAYS as [$date, $name, $type, $remarks]) {
            Holiday::create(['holiday_on' => $date, 'name' => $name, 'type' => $type, 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => 1]);
        }
        // The Weekly Off button of the HR desk: Friday and Saturday for the year, leaving dates already on the list.
        foreach ([2026, 2027] as $year) {
            $taken = DB::table('holidays')->whereNull('deleted_at')->pluck('holiday_on')->map(fn ($d) => substr((string) $d, 0, 10))->all();
            foreach (array_diff(Hr::weekdaysOf($year, [5, 6]), $taken) as $day) {
                Holiday::create(['holiday_on' => $day, 'name' => (Carbon::parse($day)->dayOfWeek === 5 ? 'Friday' : 'Saturday') . ' (weekly off)', 'type' => 'weekly', 'status' => 'Active', 'entry_id' => 1]);
            }
        }
    }

    // ------------------------------------------------------------------------------------------------ the grid

    private function minutes(int $from, int $to): string
    {
        $m = mt_rand($from, $to);

        return sprintf('%02d:%02d:%02d', intdiv($m, 60), $m % 60, mt_rand(0, 59));
    }

    private function grid(): void
    {
        $employees = DB::table('employees')->orderBy('emp_id')->pluck('id', 'emp_id')->map(fn ($id) => (int) $id);
        $holidays = DB::table('holidays')->whereNull('deleted_at')->where('type', '!=', 'weekly')->whereBetween('holiday_on', [Demo::FROM, Demo::TODAY])->pluck('name', 'holiday_on')
            ->mapWithKeys(fn ($n, $d) => [substr((string) $d, 0, 10) => $n]);

        // Days somebody else writes: approved leave (written when it is approved), on-duty days, absences and requests that leave no row.
        $skip = [];
        foreach (self::LEAVES as [$eid, , $from, $to, , $outcome]) {
            if ($outcome === 'Approved') {
                for ($d = Carbon::parse($from); $d->lte(Carbon::parse($to)); $d->addDay()) {
                    $skip[$eid . $d->toDateString()] = true;
                }
            }
        }
        foreach (self::ON_DUTY as [$eid, $date]) {
            $skip[$eid . $date] = true;
        }
        foreach (self::ABSENT as [$eid, $date]) {
            $skip[$eid . $date] = true;
        }
        $partial = []; // requests whose day starts with a punch in only
        foreach (self::REQUESTS as [$eid, $date, , , $reason, $outcome]) {
            if (str_contains($reason, 'Forgot to punch out')) {
                $partial[$eid . $date] = true;
            } elseif (! str_contains($reason, 'Forgot to punch in') || $outcome !== 'Rejected') {
                $skip[$eid . $date] = true;     // work from home / on duty / forgot to punch in: no row until the request is approved
            }
        }

        $rows = [];
        for ($d = Carbon::parse(Demo::FROM); $d->lte(Carbon::parse(Demo::TODAY)); $d->addDay()) {
            if (in_array($d->dayOfWeek, [5, 6], true)) {
                continue;
            }
            $date = $d->toDateString();
            foreach ($employees as $eid => $id) {
                $stamp = $date . ' 12:00:00';
                if (isset($holidays[$date])) {
                    $rows[] = $this->row($id, $date, null, null, 'Holiday', 'Holiday', $holidays[$date], $stamp);
                    continue;
                }
                if (isset($skip[$eid . $date])) {
                    continue;
                }
                $absent = collect(self::ABSENT)->contains(fn ($a) => $a[0] === $eid && $a[1] === $date);
                if ($absent) {
                    continue;
                }
                $rows[] = $this->punch($id, $eid, $date, isset($partial[$eid . $date]));
            }
        }
        // Absences without leave and rejected corrections: the day stays Absent.
        foreach (self::ABSENT as [$eid, $date]) {
            $rows[] = $this->row($employees[$eid], $date, null, null, 'Absent', 'Admin', 'Absent without leave', $date . ' 10:00:00');
        }
        foreach (self::REQUESTS as [$eid, $date, , , , $outcome]) {
            if ($outcome === 'Rejected') {
                $rows = array_filter($rows, fn ($r) => ! ($r['employee_id'] === $employees[$eid] && $r['date'] === $date));
                $rows[] = $this->row($employees[$eid], $date, null, null, 'Absent', 'Admin', 'Absent: correction request rejected', $date . ' 10:00:00');
            }
        }
        foreach (self::ON_DUTY as [$eid, $date, $place]) {
            $out = $this->minutes(1020, 1130);
            $in = $this->minutes(505, 555);
            $rows[] = $this->row($employees[$eid], $date, $in, $out, 'Present', 'Admin', 'On duty: ' . $place, $date . ' 18:30:00');
        }
        // The short-leave day: the person worked the morning only; the approval then marks the day Short_leave.
        foreach (self::LEAVES as [$eid, , $from, , , $outcome, , , , ]) {
            if ($eid === 'EMP-014' && $outcome === 'Approved') {
                $rows[] = $this->row($employees[$eid], $from, '09:05:11', '14:05:40', 'Present', 'Self', null, $from . ' 09:05:11');
            }
        }

        usort($rows, fn ($a, $b) => [$a['date'], $a['employee_id']] <=> [$b['date'], $b['employee_id']]);
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('attendances')->insert($chunk);
        }
    }

    /** One working day for one person. */
    private function punch(int $id, string $eid, string $date, bool $noOut): array
    {
        [$inFrom, $inTo, $outFrom, $outTo, $lateChance, $lateOutChance] = self::PROFILE[$eid];
        $today = $date === Demo::TODAY;
        $late = $lateChance > 0 && mt_rand(0, 9999) / 10000 < $lateChance;
        $in = $late ? $this->minutes(572, 625) : $this->minutes($inFrom, min($inTo, 568));
        if ($eid === 'EMP-001') {
            $in = $this->minutes($inFrom, $inTo);
            $late = false;
        }
        $status = $late ? 'Late' : 'Present';
        $out = null;
        if (! $today && ! $noOut) {
            $lateOut = mt_rand(0, 9999) / 10000 < $lateOutChance;
            $out = $lateOut ? $this->minutes(1140, 1245) : $this->minutes($outFrom, $outTo);
            // Overtime evenings of the QC inspector and the office assistant (the same days the allowances are paid for).
            if (collect(HrPayrollSeeder::OVERTIME)->contains(fn ($o) => $o[0] === $eid && $o[1] === $date)) {
                $out = $this->minutes(1230, 1290);
            }
        }

        return $this->row($id, $date, $in, $out, $status, 'Self', null, $date . ' ' . $in);
    }

    private function row(int $id, string $date, ?string $in, ?string $out, string $status, string $source, ?string $note, string $stamp): array
    {
        return [
            'employee_id' => $id, 'date' => $date, 'in_time' => $in, 'out_time' => $out,
            'total_hour' => \App\Models\HR\Attendance::hoursBetween($in, $out), 'status' => $status,
            'entry_id' => $source === 'Self' ? null : 1, 'source' => $source, 'note' => $note,
            'created_at' => $stamp, 'updated_at' => $stamp,
        ];
    }

    // ------------------------------------------------------------------------------------------------ leave

    private function planLeave(array $l): void
    {
        [$eid, $type, $from, $to, $reason, $outcome, $by, $applied, $decided, $note] = $l;
        $holder = new \stdClass();
        $this->tl->add($applied . ' 09:25:00', 'admin', function () use ($eid, $type, $from, $to, $reason, $holder) {
            [$days] = Hr::leaveDays($from, $to);
            $holder->row = AttendanceApplication::create([
                'employee_id' => $this->emp($eid), 'leave_type_id' => $type, 'start_date' => $from, 'end_time' => $to,
                'day' => $days, 'reason' => $reason, 'status' => 'Pending',
            ]);
        });
        if ($outcome === 'Pending') {
            return;
        }
        $this->tl->add($decided . ' 15:40:00', $by, function () use ($outcome, $from, $to, $note, $holder) {
            $controller = app(EmployeeRequestController::class);
            if ($outcome === 'Approved') {
                $controller->approve(Request::create('/', 'POST', ['approved_start_date' => $from, 'approved_end_date' => $to, 'admin_note' => $note]), 'leave', $holder->row->id);
            } else {
                $controller->reject(Request::create('/', 'POST', ['admin_note' => $note]), 'leave', $holder->row->id);
            }
        });
    }

    // ------------------------------------------------------------------------------------------------ corrections

    private function planRequest(array $r): void
    {
        [$eid, $date, $in, $out, $reason, $outcome, $by, $sent, $decided, $status, $note] = $r;
        $holder = new \stdClass();
        $this->tl->add($sent . ' 10:05:00', 'admin', function () use ($eid, $date, $in, $out, $reason, $holder) {
            $holder->row = AttendanceRequest::create(['employee_id' => $this->emp($eid), 'date' => $date, 'in_time' => $in, 'out_time' => $out, 'reason' => $reason, 'status' => 'Pending']);
        });
        if ($outcome === 'Pending') {
            return;
        }
        $this->tl->add($decided . ' 11:20:00', $by, function () use ($outcome, $in, $out, $status, $note, $holder) {
            $controller = app(EmployeeRequestController::class);
            if ($outcome === 'Approved') {
                $controller->approve(Request::create('/', 'POST', ['in_time' => $in, 'out_time' => $out, 'status' => $status, 'admin_note' => $note]), 'attendance', $holder->row->id);
            } else {
                $controller->reject(Request::create('/', 'POST', ['admin_note' => $note]), 'attendance', $holder->row->id);
            }
        });
    }
}
