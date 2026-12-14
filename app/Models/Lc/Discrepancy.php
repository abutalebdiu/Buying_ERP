<?php

namespace App\Models\Lc;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class Discrepancy extends Model
{
    use Searchable, \App\Traits\LcRecord;

    protected $table = 'discrepancies';

    protected $guarded = ['id'];

    protected $casts = [
        'is_auto' => 'boolean',
        'fee' => 'decimal:4',
        'resolved_on' => 'date',
    ];

    public function lcDocumentSubmission()
    {
        return $this->belongsTo(\App\Models\Lc\LcDocumentSubmission::class, 'lc_document_submission_id');
    }
}
