<?php

namespace App\Models\HR;

use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A bonus occasion — "Eid-ul-Fitr 2026, 50% of basic".
 *
 * The occasion carries the rate; the per-employee figures live in
 * FestivalBonusDetail, generated from it.
 */
class FestivalBonus extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable, SoftDeletes;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function details()
    {
        return $this->hasMany(FestivalBonusDetail::class, 'festival_bonus_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class, 'edit_id');
    }
}
