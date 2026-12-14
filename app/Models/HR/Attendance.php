<?php

namespace App\Models\HR;

use Carbon\Carbon;
use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use Searchable;

    protected $guarded = [];

    public function getTimeDurationAttribute()
    {
        // Without both ends there is no duration — parsing null means "now".
        if (empty($this->attributes['in_time']) || empty($this->attributes['out_time'])) {
            return '';
        }

        $inTime = Carbon::parse($this->attributes['in_time']);
        $outTime = Carbon::parse($this->attributes['out_time']);

        $differenceInMinutes = $inTime->diffInMinutes($outTime);
        $hours = intdiv($differenceInMinutes, 60);
        $minutes = $differenceInMinutes % 60;

        // Format the result
        $formattedTime = '';
        if ($hours > 0) {
            $formattedTime .= $hours . ' hour' . ($hours > 1 ? 's' : '');
        }

        if ($minutes > 0) {
            $formattedTime .= ($formattedTime ? ' ' : '') . $minutes . ' minute' . ($minutes > 1 ? 's' : '');
        }

        return $formattedTime;
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(Admin::class, 'deleted_id');
    }

    /** "H:MM" between two clock times, or null while one end is missing. */
    public static function hoursBetween(?string $in, ?string $out): ?string
    {
        if (!$in || !$out) {
            return null;
        }

        $minutes = (int) abs(Carbon::parse($in)->diffInMinutes(Carbon::parse($out)));

        return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
