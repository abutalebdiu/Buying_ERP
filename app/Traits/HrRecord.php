<?php

namespace App\Traits;

use App\Support\Hr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * HR and admin records (design 7.15).
 *
 * Job posts and trips are numbered by the system (JP-2026-0001, TR-2026-0001). An applicant's email is kept in
 * small letters and the mobile without spaces; a review's rating comes from its score; a vehicle's registration is
 * kept in capitals. A deleted holiday or vehicle frees its date or registration for a new row.
 *
 * What stays for the record: a final review, a returned custody, a hired applicant, a post with applicants, a trip
 * past approval, a vehicle with trips ahead.
 */
trait HrRecord
{
    public static function bootHrRecord(): void
    {
        static::creating(function ($row) {
            $table = $row->getTable();
            if (isset(Hr::PREFIXES[$table])) {
                $row->code = $row->code ?: Hr::nextCode($table);
            }
            if ($table === 'travel_requests') {
                $row->stage = 'pending';
            }
            if ($table === 'performance_reviews') {
                $row->stage = $row->stage ?: 'draft';
            }
            // The unique index also counts deleted rows; a deleted one gives way.
            if ($table === 'holidays' && $row->holiday_on) {
                DB::table('holidays')->whereNotNull('deleted_at')->whereDate('holiday_on', substr((string) $row->holiday_on, 0, 10))->delete();
            }
            if ($table === 'vehicles' && $row->reg_no) {
                DB::table('vehicles')->whereNotNull('deleted_at')->where('reg_no', self::cleanRegNo($row->reg_no))->delete();
            }
        });

        static::saving(function ($row) {
            switch ($row->getTable()) {
                case 'job_posts':
                    $row->stage = $row->stage ?: 'open';
                    if ($row->stage !== 'closed') {
                        $row->closed_reason = null;
                    }
                    break;
                case 'applicants':
                    $row->email = $row->email !== null ? strtolower(trim($row->email)) : null;
                    $row->phone = $row->phone !== null ? preg_replace('/[\s\-()]+/', '', $row->phone) : null;
                    $row->applied_on = $row->applied_on ?: now()->toDateString();
                    $row->stage = $row->stage ?: 'applied';
                    if ($row->stage !== 'rejected') {
                        $row->rejection_reason = null;
                    }
                    break;
                case 'performance_reviews':
                    $row->period = strtoupper(trim((string) $row->period));
                    $row->rating = Hr::rating($row->score);
                    break;
                case 'asset_custodies':
                    $row->qty = max(1, (int) $row->qty);
                    break;
                case 'vehicles':
                    $row->reg_no = self::cleanRegNo($row->reg_no);
                    break;
            }
        });

        static::updating(function ($row) {
            $table = $row->getTable();
            if ($table === 'performance_reviews' && $row->getOriginal('stage') === 'final' && $row->isDirty(['employee_id', 'reviewer_id', 'period', 'score', 'comment', 'strengths', 'improvements', 'goals', 'reviewed_on'])) {
                throw ValidationException::withMessages(['stage' => __('This review is final, so it stays as it was finalised.')]);
            }
            if ($table === 'asset_custodies' && $row->getOriginal('returned_on') !== null && $row->isDirty()) {
                throw ValidationException::withMessages(['returned_on' => __('This asset was returned, so the record stays as the asset\'s history.')]);
            }
            if ($table === 'applicants' && $row->getOriginal('stage') === 'hired' && $row->isDirty(['job_post_id', 'stage', 'name', 'offered_salary', 'joining_on'])) {
                throw ValidationException::withMessages(['stage' => __('This applicant is hired and has an employee record, so the application stays as it is.')]);
            }
        });

        static::deleting(function ($row) {
            $table = $row->getTable();
            $stop = fn (string $msg) => throw ValidationException::withMessages(['record' => $msg]);
            if ($table === 'performance_reviews' && $row->stage === 'final') {
                $stop(__('A final review stays for the record.'));
            }
            if ($table === 'applicants' && $row->stage === 'hired') {
                $stop(__('A hired applicant stays for the record; the employee record was made from it.'));
            }
            if ($table === 'job_posts' && DB::table('applicants')->whereNull('deleted_at')->where('job_post_id', $row->id)->exists()) {
                $stop(__('This post has applicants, so it stays. Close it instead.'));
            }
            if ($table === 'asset_custodies' && $row->returned_on) {
                $stop(__('A returned custody stays as the asset\'s history.'));
            }
            if ($table === 'travel_requests' && in_array($row->stage, ['approved', 'settled'], true)) {
                $stop(__('An approved or settled trip stays. Cancel an approved trip instead.'));
            }
            if ($table === 'vehicles' && DB::table('travel_requests')->whereNull('deleted_at')->where('vehicle_id', $row->id)->whereIn('stage', ['pending', 'approved'])->exists()) {
                $stop(__('Trips are booked on this vehicle. Settle or cancel them first.'));
            }
            if ($table === 'assets' && DB::table('asset_custodies')->whereNull('deleted_at')->where('asset_id', $row->id)->whereNull('returned_on')->exists()) {
                $stop(__('Someone holds this asset now. Take it back first.'));
            }
        });
    }

    /** Hides Edit and Delete on a record that stays as it is. */
    public function getRecordLockedAttribute(): bool
    {
        return match ($this->getTable()) {
            'performance_reviews' => $this->stage === 'final',
            'applicants' => $this->stage === 'hired',
            'travel_requests' => ($this->stage ?: 'pending') !== 'pending',
            'asset_custodies' => $this->returned_on !== null,
            default => false,
        };
    }

    public static function cleanRegNo(?string $v): ?string
    {
        return $v === null ? null : preg_replace('/\s+/', ' ', strtoupper(trim($v)));
    }
}
