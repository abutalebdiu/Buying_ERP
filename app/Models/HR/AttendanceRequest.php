<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Model;

/** "I forgot to check in" — a correction an employee asks for. */
class AttendanceRequest extends Model
{
    protected $guarded = ['id'];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
