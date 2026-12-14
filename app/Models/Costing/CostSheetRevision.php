<?php

namespace App\Models\Costing;

use Illuminate\Database\Eloquent\Model;

/** A frozen copy of a cost sheet and its lines, kept when the sheet moves to its next revision. */
class CostSheetRevision extends Model
{
    protected $table = 'cost_sheet_revisions';

    protected $guarded = ['id'];

    protected $casts = ['snapshot' => 'array'];

    public function costSheet()
    {
        return $this->belongsTo(CostSheet::class, 'cost_sheet_id');
    }
}
