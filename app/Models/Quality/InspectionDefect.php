<?php

namespace App\Models\Quality;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class InspectionDefect extends Model
{
    use Searchable, \App\Traits\InspectionDefectCounts;

    protected $table = 'inspection_defects';

    protected $guarded = ['id'];

    public function inspection()
    {
        return $this->belongsTo(\App\Models\Quality\Inspection::class, 'inspection_id');
    }

    public function defectCode()
    {
        return $this->belongsTo(\App\Models\Quality\DefectCode::class, 'defect_code_id');
    }
}
