<?php

namespace App\Models\HR;

use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One employee's entitlement under one bonus occasion.
 *
 * `amount` is what they are owed; what has actually been handed over is the sum
 * of the payments, which is why paid()/due() live here rather than on a column
 * that could drift out of step with the payment rows.
 */
class FestivalBonusDetail extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    use Searchable, SoftDeletes;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function festivalbonus()
    {
        return $this->belongsTo(FestivalBonus::class, 'festival_bonus_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function payments()
    {
        return $this->hasMany(FestivalBonusPayment::class, 'festival_bonus_detail_id');
    }

    public function paid(): float
    {
        return (float) $this->payments()->where('status', 'Active')->sum('amount');
    }

    public function due(): float
    {
        return round((float) $this->amount - $this->paid(), 2);
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }
}
