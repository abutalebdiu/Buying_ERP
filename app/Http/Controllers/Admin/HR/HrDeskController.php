<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Models\Asset\AssetCustody;
use App\Models\HR\Applicant;
use App\Models\HR\Employee;
use App\Models\HR\PerformanceReview;
use App\Models\HR\TravelRequest;
use App\Support\Hr;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * HR and admin screens (design 7.15, plan step S51): the HR & Admin Desk, who holds which asset, an applicant's
 * CV and hiring (which makes the employee record), finalising a review, a trip's approval by a second user,
 * rejection, cancellation and settlement, taking an asset back, and weekly offs for a year.
 */
class HrDeskController extends Controller
{
    public const CV_DIR = 'applicants/cv';

    public function desk()
    {
        return view('admin.hr.desk', Hr::desk() + ['settings' => collect(Hr::SETTINGS)->map(fn ($v, $k) => Hr::setting($k))]);
    }

    public function settings(Request $request)
    {
        $fields = collect(Hr::SETTINGS)->mapWithKeys(fn ($v, $k) => [str_replace('.', '_', $k) => $v]);
        $data = $request->validate($fields->map(fn ($v) => $v[1])->all(), [], $fields->map(fn ($v) => __($v[0]))->all());
        foreach (Hr::SETTINGS as $key => [$label, $rules, $type]) {
            $value = (string) $data[str_replace('.', '_', $key)];
            $value = $type === 'number' ? (string) (0 + $value) : $value;
            $row = DB::table('settings')->where('key', $key)->first();
            if ($row && (string) $row->value === $value && ! $row->deleted_at) {
                continue;
            }
            $before = $row?->value;
            if ($row) {
                DB::table('settings')->where('id', $row->id)->update(['value' => $value, 'deleted_at' => null, 'edit_id' => auth('admin')->id(), 'updated_at' => now()]);
            } else {
                $id = DB::table('settings')->insertGetId(['key' => $key, 'group' => 'hr', 'value' => $value, 'type' => $type,
                    'status' => 'Active', 'entry_id' => auth('admin')->id(), 'created_at' => now(), 'updated_at' => now()]);
                $row = DB::table('settings')->where('id', $id)->first();
            }
            Audit::record('updated', $this->model('settings', $row), ['key' => $key, 'value' => $before], ['key' => $key, 'value' => $value]);
        }

        return redirect()->route('admin.hrdesk.index')->withNotify([['success', __('HR and admin settings saved.')]]);
    }

    /** Who holds which asset now, by person, with a filter by branch, department and cost center. */
    public function custody(Request $request)
    {
        $f = $request->validate([
            'employee_id' => 'nullable|integer|exists:employees,id',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'cost_center_id' => 'nullable|integer|exists:cost_centers,id',
            'department_id' => 'nullable|integer|exists:departments,id',
            'search' => 'nullable|string|max:100',
        ]);
        $rows = Hr::custodyReport($f);

        return view('admin.hr.custody-report', [
            'rows' => $rows,
            'groups' => $rows->groupBy('employee_id'),
            'filters' => $f,
            'employees' => DB::table('employees')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'emp_id', 'status']),
            'branches' => DB::table('branches')->whereNull('deleted_at')->orderBy('name')->get(['id', 'code', 'name']),
            'costCenters' => DB::table('cost_centers')->whereNull('deleted_at')->orderBy('code')->get(['id', 'code', 'name']),
            'departments' => DB::table('departments')->orderBy('position')->orderBy('name')->get(['id', 'name']),
            'inStore' => DB::table('assets')->whereNull('deleted_at')->whereNull('disposed_at')->where('status', 'Active')
                ->selectRaw('COUNT(*) n, COALESCE(SUM(qty), 0) q')->first(),
        ]);
    }

    /** Take an asset back: the date and the condition it came back in. */
    public function giveBack(Request $request, $custody)
    {
        $c = AssetCustody::findOrFail($custody);
        if ($c->returned_on) {
            throw ValidationException::withMessages(['returned_on' => __('This asset was already returned on :d.', ['d' => $c->returned_on->format('d M Y')])]);
        }
        $data = $request->validate([
            'returned_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . $c->given_on->toDateString()],
            'condition_in' => ['required', Rule::in(array_keys(Hr::RETURN_CONDITIONS))],
            'return_note' => 'nullable|string|max:191',
        ], ['returned_on.after_or_equal' => __('The asset was given on :d; it cannot come back before that.', ['d' => $c->given_on->format('d M Y')])],
            ['returned_on' => __('return date'), 'condition_in' => __('condition on return')]);
        $c->forceFill($data + ['edit_id' => auth('admin')->id()])->save();

        return back()->withNotify([['success', __(':a taken back from :n.', ['a' => $c->asset?->title, 'n' => $c->employee?->name])]]);
    }

    /* ---------------- Applicants ---------------- */

    public function uploadCv(Request $request, $applicant)
    {
        $a = Applicant::findOrFail($applicant);
        $request->validate(['cv' => 'required|file|mimes:pdf,doc,docx|max:5120'], [], ['cv' => 'CV']);
        $file = $request->file('cv');
        // Kept outside public/, so only a signed-in user with this permission can open it.
        $name = bin2hex(random_bytes(16)) . '.' . ($file->guessExtension() ?: 'pdf');
        Storage::disk('local')->putFileAs(self::CV_DIR, $file, $name);
        $old = $a->cv_path;
        $a->forceFill(['cv_path' => self::CV_DIR . '/' . $name, 'edit_id' => auth('admin')->id()])->save();
        if ($old && str_starts_with($old, self::CV_DIR . '/')) {
            Storage::disk('local')->delete($old);
        }

        return back()->withNotify([['success', __('CV saved.')]]);
    }

    public function cv($applicant)
    {
        $a = Applicant::findOrFail($applicant);
        $stored = (string) $a->cv_path;
        abort_if($stored === '' || str_contains($stored, '..') || ! str_starts_with($stored, self::CV_DIR . '/'), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($stored), 404);

        return response()->file($disk->path($stored), ['X-Content-Type-Options' => 'nosniff']);
    }

    /**
     * Hire an applicant who has an offer: the employee record is made from the application (name, mobile, email,
     * department, designation, joining date and salary offered), with the employee ID given here.
     */
    public function hire(Request $request, $applicant)
    {
        $a = Applicant::with('jobPost')->findOrFail($applicant);
        if ($a->stage !== 'offered') {
            throw ValidationException::withMessages(['stage' => __('Only an applicant with an offer can be hired. Move them to Offered first.')]);
        }
        $post = $a->jobPost;
        if (! $post || in_array($post->stage, ['closed', 'filled'], true)) {
            throw ValidationException::withMessages(['stage' => __('The post is :s, so no one more can be hired for it.', ['s' => strtolower(Hr::label(Hr::POST_STAGES, $post?->stage))])]);
        }
        $hired = Applicant::where('job_post_id', $a->job_post_id)->where('stage', 'hired')->count();
        if ($hired >= (int) $post->vacancies) {
            throw ValidationException::withMessages(['stage' => __('Every vacancy of this post is already filled (:n).', ['n' => $hired])]);
        }
        $live = fn (string $col) => Rule::unique('employees', $col)->whereNull('deleted_at');
        $mobile = preg_replace('/[\s\-()]+/', '', (string) $a->phone);
        $request->merge(['mobile' => $mobile, 'email' => $a->email]);
        $data = $request->validate([
            'emp_id' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_\/]+$/', $live('emp_id')],
            'joining_on' => ['required', 'date', 'after_or_equal:' . ($a->applied_on?->toDateString() ?? '2000-01-01'), 'before_or_equal:' . now()->addYear()->toDateString()],
            'salary' => 'required|numeric|min:0|max:99999999',
            'mobile' => ['nullable', 'regex:/^(\+?88)?01[3-9]\d{8}$/', $live('mobile')],
            'email' => ['nullable', 'email', 'max:150', $live('email')],
        ], [
            'emp_id.regex' => __('The employee ID may use letters, numbers, dash, underscore and slash only.'),
            'mobile.regex' => __('The applicant\'s mobile is not a Bangladesh mobile number (01XXXXXXXXX). Correct it on the application first.'),
            'mobile.unique' => __('An employee already has this mobile number.'),
            'email.unique' => __('An employee already has this email.'),
        ], ['emp_id' => __('employee ID'), 'joining_on' => __('joining date')]);

        $designation = $post->designation_id ? DB::table('designations')->where('id', $post->designation_id)->first() : null;
        $dept = $post->department_id ? DB::table('departments')->where('id', $post->department_id)->first() : null;
        $cc = $dept?->cost_center_id ? DB::table('cost_centers')->whereNull('deleted_at')->where('id', $dept->cost_center_id)->first() : null;

        $employee = DB::transaction(function () use ($a, $data, $post, $designation, $dept, $cc, $mobile) {
            $e = Employee::create([
                'emp_id' => $data['emp_id'],
                'name' => $a->name,
                'mobile' => $mobile ?: null,
                'email' => $a->email,
                'department_id' => $dept?->id,
                'designation_id' => $designation?->id,
                'designation' => $designation?->name ?: $post->title,
                'branch_id' => $cc?->branch_id,
                'cost_center_id' => $cc?->id,
                'joindate' => $data['joining_on'],
                'salary_allow' => 'Yes',
                'salary_amount' => round((float) $data['salary'], 2),
                'bonus_eligibility' => 'No',
                'pf_allow' => 'No',
                'type' => 'Official',
                'status' => 'Active',
                'entry_id' => auth('admin')->id(),
            ]);
            $a->forceFill(['stage' => 'hired', 'employee_id' => $e->id, 'joining_on' => $data['joining_on'], 'offered_salary' => $data['salary'], 'edit_id' => auth('admin')->id()])->save();
            // Every vacancy taken: the post is filled.
            if (Applicant::where('job_post_id', $post->id)->where('stage', 'hired')->count() >= (int) $post->vacancies) {
                $post->forceFill(['stage' => 'filled', 'edit_id' => auth('admin')->id()])->save();
            }

            return $e;
        });

        return redirect()->route('admin.employee.show', $employee->id)
            ->withNotify([['success', __(':n is hired as :i. Complete the rest of the employee record (salary setup, PF, documents).', ['n' => $employee->name, 'i' => $employee->emp_id])]]);
    }

    /* ---------------- Reviews ---------------- */

    public function finalise($review)
    {
        $r = PerformanceReview::findOrFail($review);
        if ($r->stage === 'final') {
            throw ValidationException::withMessages(['stage' => __('This review is already final.')]);
        }
        if ((int) $r->entry_id === (int) auth('admin')->id() && $this->otherAdmins()) {
            // The reviewer's notes are entered by one user and confirmed by another, like other approvals here.
            throw ValidationException::withMessages(['stage' => __('Another user finalises a review that you entered.')]);
        }
        foreach (['score' => __('score'), 'comment' => __('overall comment')] as $f => $what) {
            if ($r->$f === null || $r->$f === '') {
                throw ValidationException::withMessages([$f => __('Fill in the :w before finalising.', ['w' => $what])]);
            }
        }
        $r->forceFill(['stage' => 'final', 'finalised_at' => now(), 'edit_id' => auth('admin')->id()])->save();

        return back()->withNotify([['success', __('Review finalised. It now stays as it is.')]]);
    }

    /* ---------------- Trips ---------------- */

    private function trip($id, array $stages): TravelRequest
    {
        $t = TravelRequest::findOrFail($id);
        if (! in_array($t->stage, $stages, true)) {
            throw ValidationException::withMessages(['stage' => __('This trip is :s.', ['s' => strtolower(Hr::label(Hr::TRAVEL_STAGES, $t->stage))])]);
        }

        return $t;
    }

    public function approve($trip)
    {
        $t = $this->trip($trip, ['pending']);
        if ((int) $t->entry_id === (int) auth('admin')->id()) {
            throw ValidationException::withMessages(['stage' => __('Another user approves a trip that you entered.')]);
        }
        // What was true when it was entered is checked again: papers, other trips, leave.
        $in = ['employee_id' => $t->employee_id, 'from_on' => $t->from_on->toDateString(), 'to_on' => $t->to_on->toDateString(),
            'travel_mode' => $t->travel_mode, 'vehicle_id' => $t->vehicle_id, 'estimated_cost' => $t->estimated_cost];
        validator($in, [
            'employee_id' => [new \App\Rules\HrCheck('trip_employee', $in, $t->id)],
            'vehicle_id' => [new \App\Rules\HrCheck('trip_vehicle', $in, $t->id)],
        ])->validate();
        $t->forceFill(['stage' => 'approved', 'approved_by' => auth('admin')->id(), 'approved_at' => now(), 'edit_id' => auth('admin')->id()])->save();

        return back()->withNotify([['success', __('Trip :c approved.', ['c' => $t->code])]]);
    }

    public function reject(Request $request, $trip)
    {
        $t = $this->trip($trip, ['pending']);
        $data = $request->validate(['reason' => 'required|string|min:5|max:191'], [], ['reason' => __('reason')]);
        $t->forceFill(['stage' => 'rejected', 'reject_reason' => $data['reason'], 'edit_id' => auth('admin')->id()])->save();

        return back()->withNotify([['success', __('Trip :c rejected.', ['c' => $t->code])]]);
    }

    public function cancel(Request $request, $trip)
    {
        $t = $this->trip($trip, ['pending', 'approved']);
        $data = $request->validate(['reason' => 'required|string|min:5|max:191'], [], ['reason' => __('reason')]);
        $t->forceFill(['stage' => 'cancelled', 'reject_reason' => $data['reason'], 'edit_id' => auth('admin')->id()])->save();

        return back()->withNotify([['success', __('Trip :c cancelled.', ['c' => $t->code])]]);
    }

    /** After the trip: what it cost, and so what is still owed either way against the advance. */
    public function settle(Request $request, $trip)
    {
        $t = $this->trip($trip, ['approved']);
        $data = $request->validate([
            'actual_cost' => 'required|numeric|min:0|max:99999999',
            'settled_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . $t->to_on->toDateString()],
        ], ['settled_on.after_or_equal' => __('The trip ends on :d; it is settled after it ends.', ['d' => $t->to_on->format('d M Y')])],
            ['actual_cost' => __('actual cost'), 'settled_on' => __('settlement date')]);
        $t->forceFill($data + ['stage' => 'settled', 'edit_id' => auth('admin')->id()])->save();
        $bal = Hr::tripBalance((object) $t->getAttributes());

        return back()->withNotify([['success', $bal > 0
            ? __('Trip settled. :a is still to be paid to the employee.', ['a' => number_format($bal, 2)])
            : ($bal < 0 ? __('Trip settled. The employee returns :a of the advance.', ['a' => number_format(-$bal, 2)]) : __('Trip settled. The advance covered it exactly.'))]]);
    }

    /* ---------------- Holidays ---------------- */

    /** Add one weekday (or two) as weekly off for every week of a year, leaving dates already on the list. */
    public function weekly(Request $request)
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:' . (now()->year - 1), 'max:' . (now()->year + 2)],
            'weekdays' => 'required|array|min:1|max:2',
            'weekdays.*' => 'integer|between:0,6',
        ], [], ['weekdays' => __('weekly off days')]);
        $names = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];
        $days = Hr::weekdaysOf((int) $data['year'], array_map('intval', $data['weekdays']));
        $taken = DB::table('holidays')->whereNull('deleted_at')->whereIn('holiday_on', $days)->pluck('holiday_on')->map(fn ($d) => substr((string) $d, 0, 10))->all();
        $added = 0;
        DB::transaction(function () use ($days, $taken, $names, &$added) {
            foreach (array_diff($days, $taken) as $d) {
                \App\Models\HR\Holiday::create(['holiday_on' => $d, 'name' => $names[Carbon::parse($d)->dayOfWeek] . ' (weekly off)', 'type' => 'weekly',
                    'status' => 'Active', 'entry_id' => auth('admin')->id()]);
                $added++;
            }
        });

        return back()->withNotify([['success', __(':n weekly off days added for :y; :k dates were already on the list.', ['n' => $added, 'y' => $data['year'], 'k' => count($taken)])]]);
    }

    private function otherAdmins(): bool
    {
        return DB::table('admins')->where('id', '!=', auth('admin')->id())->exists();
    }

    private function model(string $table, object $row): Model
    {
        $m = new class extends Model {};
        $m->setTable($table);

        return $m->newFromBuilder((array) $row)->setTable($table);
    }
}
